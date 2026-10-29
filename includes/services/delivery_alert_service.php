<?php
declare(strict_types=1);

/**
 * delivery_alert_service.php - Delivery-Day Smart Alert & Live RTO WhatsApp Dispatcher
 * Prevents customer rejection and courier RTO losses via proactive day-of-delivery alerts.
 * Multi-Tenant Isolated & Strict Courier Invariant Compliant
 * 
 * Strict Line Limit: < 175 lines (FAANG Modular Rule 3)
 * @version 2.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/delivery_alert_sync_service.php';

class DeliveryAlertService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function ensureSchema(PDO $pdo): void
    {
        DeliveryAlertSyncService::ensureSchema($pdo);
    }

    public static function syncEligibleOrders(PDO $pdo, ?int $activeTenantId = null): int
    {
        return DeliveryAlertSyncService::syncEligibleOrders($pdo, $activeTenantId);
    }

    public static function getAlerts(PDO $pdo, string $status = 'all', string $search = '', int $limit = 60, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($activeTenantId);
        self::syncEligibleOrders($pdo, $tenantId);

        $clause = self::getTenantClause('', $tenantId);
        $sql = "SELECT * FROM `delivery_day_alerts` WHERE {$clause}";
        $params = [];

        if ($status !== 'all' && in_array($status, ['pending', 'sent', 'confirmed', 'rescheduled', 'rto_risk'], true)) {
            $sql .= " AND alert_status = ?";
            $params[] = $status;
        }

        if ($search !== '') {
            $sql .= " AND (`customer_name` LIKE ? OR `customer_phone` LIKE ? OR `order_number` LIKE ? OR `consignment_id` LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $sql .= " ORDER BY id DESC LIMIT " . (int)$limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($alerts as &$a) {
            $rawPhone = preg_replace('/\D+/', '', (string)$a['customer_phone']);
            if (str_starts_with($rawPhone, '880')) {
                $waPhone = $rawPhone;
            } elseif (str_starts_with($rawPhone, '0')) {
                $waPhone = '880' . substr($rawPhone, 1);
            } elseif (str_starts_with($rawPhone, '1')) {
                $waPhone = '880' . $rawPhone;
            } else {
                $waPhone = '880' . $rawPhone;
            }
            $pitch = self::buildWhatsAppPitch($a);
            $a['wa_url'] = "https://wa.me/{$waPhone}?text=" . rawurlencode($pitch);
            $a['pitch_text'] = $pitch;
        }
        unset($a);

        return $alerts;
    }

    public static function markAlertSent(PDO $pdo, int $alertId, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        try {
            $tenantId = self::resolveTenantId($activeTenantId);
            $clause = self::getTenantClause('', $tenantId);
            $stmt = $pdo->prepare("UPDATE `delivery_day_alerts` SET `alert_status` = 'sent', `whatsapp_sent_at` = NOW() WHERE `id` = ? AND {$clause}");
            $stmt->execute([$alertId]);
            return ['success' => true, 'message' => 'ডেলিভারি অ্যালার্ট প্রেরিত হিসেবে মার্ক করা হয়েছে।'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function updateStatus(PDO $pdo, int $alertId, string $newStatus, string $notes = '', ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        if (!in_array($newStatus, ['pending', 'sent', 'confirmed', 'rescheduled', 'rto_risk'], true)) {
            return ['success' => false, 'message' => 'অবৈধ স্ট্যাটাস।'];
        }

        try {
            $tenantId = self::resolveTenantId($activeTenantId);
            $clause = self::getTenantClause('', $tenantId);
            $stmt = $pdo->prepare("UPDATE `delivery_day_alerts` SET `alert_status` = ?, `customer_notes` = ? WHERE `id` = ? AND {$clause}");
            $stmt->execute([$newStatus, $notes ?: null, $alertId]);
            return ['success' => true, 'message' => 'স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে।'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function getMetrics(PDO $pdo, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($activeTenantId);
        $clause = self::getTenantClause('', $tenantId);

        $totalPending = (int)$pdo->query("SELECT COUNT(*) FROM `delivery_day_alerts` WHERE alert_status = 'pending' AND {$clause}")->fetchColumn();
        $totalSent = (int)$pdo->query("SELECT COUNT(*) FROM `delivery_day_alerts` WHERE alert_status = 'sent' AND {$clause}")->fetchColumn();
        $totalConfirmed = (int)$pdo->query("SELECT COUNT(*) FROM `delivery_day_alerts` WHERE alert_status = 'confirmed' AND {$clause}")->fetchColumn();
        $totalRtoRisk = (int)$pdo->query("SELECT COUNT(*) FROM `delivery_day_alerts` WHERE alert_status = 'rto_risk' AND {$clause}")->fetchColumn();
        $totalQueue = (int)$pdo->query("SELECT COUNT(*) FROM `delivery_day_alerts` WHERE {$clause}")->fetchColumn();

        return [
            'pending_alerts'   => $totalPending,
            'alerts_sent'      => $totalSent,
            'confirmed_count'  => $totalConfirmed,
            'rto_risk_count'   => $totalRtoRisk,
            'total_queue'      => $totalQueue,
            'tenant_id'        => $tenantId
        ];
    }

    public static function buildWhatsAppPitch(array $a): string
    {
        $tid = (int)($a['tenant_id'] ?? 1);
        $shopName = 'খজুরা বাজার (Khajurabazar.store)';
        if (function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tid);
            if (!empty($gs['site_name'])) $shopName = (string)$gs['site_name'];
        }
        $name = trim((string)($a['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        $orderNum = trim((string)($a['order_number'] ?? 'অর্ডার'));
        $courier = trim((string)($a['courier_name'] ?? 'Steadfast'));
        $tracking = trim((string)($a['consignment_id'] ?? 'N/A'));
        $cod = number_format((float)($a['cod_amount'] ?? 0.0), 2);

        return "আসসালামু আলাইকুম {$name}! 🚚\n\n"
             . "{$shopName} থেকে আপনার অর্ডারকৃত পার্সেলটি ({$orderNum}) আজ ডেলিভারির জন্য প্রস্তুত রয়েছে।\n\n"
             . "📦 কুরিয়ার সার্ভিস: {$courier}\n"
             . ($tracking !== 'N/A' && $tracking !== '' ? "🔖 ট্র্যাকিং কোড: {$tracking}\n" : '')
             . "💵 প্রদেয় ক্যাশ অন ডেলিভারি বিল: ৳{$cod}\n\n"
             . "ডেলিভারি রাইডার আজ আপনাকে ফোন করবেন। অনুগ্রহ করে আপনার মোবাইল নম্বরটি সচল রাখুন এবং ক্যাশ টাকা সাথে রাখুন।\n\n"
             . "আপনি কি আজ পার্সেলটি গ্রহণ করতে পারবেন? অনুগ্রহ করে 'হ্যাঁ' লিখে কনফার্ম করুন। ধন্যবাদ!";
    }
}
