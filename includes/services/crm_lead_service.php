<?php
declare(strict_types=1);

/**
 * KhajuraBazar Visual Kanban CRM Pipeline & "To Chase" Hot Leads Service
 * Manages 5-stage lead progression, priority drop-off chasing, and scheduled callbacks
 * 
 * Strict Line Limit: < 185 lines (FAANG Rule 3 Safe Buffer)
 * @version 3.376.0
 */

require_once __DIR__ . '/inbox_service.php';
require_once __DIR__ . '/crm_lead_schema.php';

class CrmLeadService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) {
            return $tenantId;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tenantId = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        CrmLeadSchema::ensureSchema($pdo);
    }

    public static function seedDemoLeads(PDO $pdo, int $tenantId): void
    {
        CrmLeadSchema::seedDemoLeads($pdo, $tenantId);
    }

    public static function getPipelineData(PDO $pdo, int $tenantId, string $filter = 'all', int $employeeId = 0): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);
        self::seedDemoLeads($pdo, $tenantId);

        $stages = ['new', 'contacted', 'hot_followup', 'won', 'lost'];
        $columns = [];
        foreach ($stages as $st) {
            $columns[$st] = ['leads' => [], 'count' => 0, 'total_value' => 0.00];
        }

        $tCond = self::getTenantClause('', $tenantId);
        $whereClause = "WHERE {$tCond}";
        $params = [];

        if ($employeeId > 0) {
            $whereClause .= " AND (assigned_employee_id = :emp_id OR assigned_employee_id IS NULL)";
            $params[':emp_id'] = $employeeId;
        }

        if ($filter === 'to_chase') {
            $whereClause .= " AND to_chase = 1";
        } elseif ($filter === 'callbacks') {
            $whereClause .= " AND callback_scheduled_at IS NOT NULL";
        }

        $stmt = $pdo->prepare("SELECT * FROM `crm_leads` {$whereClause} ORDER BY CASE WHEN callback_scheduled_at IS NOT NULL THEN 0 ELSE 1 END, callback_scheduled_at ASC, updated_at DESC");
        $stmt->execute($params);
        $allLeads = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalPipelineValue = 0.00;
        $totalToChase = 0;
        $totalUpcomingCallbacks = 0;

        foreach ($allLeads as $lead) {
            $st = $lead['stage'];
            if (isset($columns[$st])) {
                $columns[$st]['leads'][] = $lead;
                $columns[$st]['count']++;
                $val = (float)$lead['deal_value'];
                $columns[$st]['total_value'] += $val;
                if ($st !== 'lost') $totalPipelineValue += $val;
            }
            if ((int)$lead['to_chase'] === 1) $totalToChase++;
            if (!empty($lead['callback_scheduled_at'])) $totalUpcomingCallbacks++;
        }

        return [
            'columns' => $columns,
            'summary' => [
                'total_leads' => count($allLeads),
                'total_pipeline_value' => $totalPipelineValue,
                'to_chase_count' => $totalToChase,
                'upcoming_callbacks' => $totalUpcomingCallbacks,
            ]
        ];
    }

    public static function updateLeadStage(PDO $pdo, int $tenantId, int $leadId, string $newStage): bool
    {
        self::ensureSchema($pdo);
        $allowed = ['new', 'contacted', 'hot_followup', 'won', 'lost'];
        if (!in_array($newStage, $allowed, true)) return false;

        $tenantId = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tenantId);
        $toChaseVal = ($newStage === 'won' || $newStage === 'lost') ? 0 : null;

        if ($toChaseVal !== null) {
            $stmt = $pdo->prepare("UPDATE `crm_leads` SET `stage` = :stage, `to_chase` = :to_chase, `last_activity_at` = NOW() WHERE `id` = :id AND {$tCond}");
            $stmt->execute([':stage' => $newStage, ':to_chase' => $toChaseVal, ':id' => $leadId]);
            return $stmt->rowCount() > 0;
        }

        $stmt = $pdo->prepare("UPDATE `crm_leads` SET `stage` = :stage, `last_activity_at` = NOW() WHERE `id` = :id AND {$tCond}");
        $stmt->execute([':stage' => $newStage, ':id' => $leadId]);
        return $stmt->rowCount() > 0;
    }

    public static function scheduleCallback(PDO $pdo, int $tenantId, int $leadId, ?string $callbackAt, ?string $note): bool
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tenantId);
        $noteClause = "";
        $params = [':cb' => $callbackAt ?: null, ':id' => $leadId];
        if ($note !== null && $note !== '') {
            $noteClause = ", `notes` = CONCAT(COALESCE(`notes`, ''), '\n[Callback Note: ', :note, ']')";
            $params[':note'] = $note;
        }
        $stmt = $pdo->prepare("UPDATE `crm_leads` SET `callback_scheduled_at` = :cb{$noteClause}, `last_activity_at` = NOW() WHERE `id` = :id AND {$tCond}");
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public static function quickAddLead(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $stmt = $pdo->prepare("INSERT INTO `crm_leads` (`tenant_id`, `customer_name`, `customer_phone`, `channel`, `stage`, `interested_product`, `deal_value`, `to_chase`, `notes`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $tenantId, trim($data['customer_name'] ?? 'গ্রাহক'), trim($data['customer_phone'] ?? ''),
            $data['channel'] ?? 'messenger', $data['stage'] ?? 'new',
            trim($data['interested_product'] ?? 'অনির্দিষ্ট পণ্য'), (float)($data['deal_value'] ?? 890.00),
            !empty($data['to_chase']) ? 1 : 0, trim($data['notes'] ?? '')
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function broadcastFlashOffer(PDO $pdo, int $tenantId, string $targetStage, string $offerText): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tenantId);
        $sql = "SELECT id, customer_name, conversation_id, channel FROM `crm_leads` WHERE {$tCond} AND " . ($targetStage === 'to_chase' ? "to_chase = 1" : "stage = ?");
        $stmt = $pdo->prepare($sql);
        $stmt->execute($targetStage === 'to_chase' ? [] : [$targetStage]);
        $targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sentCount = 0;
        foreach ($targets as $lead) {
            if (!empty($lead['conversation_id'])) {
                InboxService::sendMessage($pdo, $tenantId, (int)$lead['conversation_id'], 'agent', "⚡ " . trim($offerText), ['source' => 'broadcast']);
            }
            $sentCount++;
        }
        return ['success' => true, 'sent_count' => $sentCount, 'target_count' => count($targets), 'message' => $offerText];
    }

    public static function generateWhatsAppMessage(array $lead, ?int $tenantId = null): string
    {
        $name = trim((string)($lead['customer_name'] ?? 'গ্রাহক'));
        $prod = trim((string)($lead['interested_product'] ?? 'আমাদের পণ্য'));
        $tid = $tenantId ?? (int)($lead['tenant_id'] ?? 1);
        $storeName = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $settings = baby_katha_general_settings($tid);
            $storeName = !empty($settings['site_name']) ? (string)$settings['site_name'] : 'আমাদের শপ';
        }
        return "আসসালামু আলাইকুম {$name} আপু/ভাইয়া, আপনি আমাদের {$prod} পছন্দ করেছিলেন। আজ অর্ডার কনফার্ম করলে ফ্রি ডেলিভারি পাচ্ছেন! আপনার নাম ও ঠিকানা দিলে আমরা পার্সেল রেডি করে দিব। ধন্যবাদ - {$storeName}";
    }
}
