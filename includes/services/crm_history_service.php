<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM History & Activity Audit Trail Service
 * Manages Lead 360° timeline, notes history, past order lookups & workload assignment
 * 
 * Strict Line Limit: < 170 lines (FAANG Modular Rule)
 */

class CrmHistoryService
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
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `crm_lead_activities` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `lead_id` INT NOT NULL,
                `actor_type` VARCHAR(20) NOT NULL DEFAULT 'staff',
                `actor_name` VARCHAR(100) NOT NULL DEFAULT 'System',
                `activity_type` VARCHAR(50) NOT NULL,
                `details` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_lead_tenant` (`tenant_id`, `lead_id`),
                INDEX `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $cols = $pdo->query("SHOW COLUMNS FROM `crm_lead_activities` LIKE 'tenant_id'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `crm_lead_activities` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_lead_tenant` (`tenant_id`, `lead_id`)");
        }
    }

    public static function log(PDO $pdo, int $tenantId, int $leadId, string $actorType, string $actorName, string $type, string $details): void
    {
        try {
            $tenantId = self::resolveTenantId($tenantId);
            self::ensureSchema($pdo);
            $stmt = $pdo->prepare("
                INSERT INTO `crm_lead_activities` 
                (`tenant_id`, `lead_id`, `actor_type`, `actor_name`, `activity_type`, `details`, `created_at`)
                VALUES (:tenant_id, :lead_id, :actor_type, :actor_name, :type, :details, NOW())
            ");
            $stmt->execute([
                ':tenant_id' => $tenantId,
                ':lead_id' => $leadId,
                ':actor_type' => $actorType,
                ':actor_name' => $actorName,
                ':type' => $type,
                ':details' => $details
            ]);
        } catch (Throwable $e) {
            error_log("CRM activity log error: " . $e->getMessage());
        }
    }

    public static function getLeadDetails(PDO $pdo, int $tenantId, int $leadId): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);

        $tSql = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `crm_leads` WHERE id = :id AND {$tSql} LIMIT 1");
        $stmt->execute([':id' => $leadId]);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$lead) {
            throw new InvalidArgumentException("লিডটি খুঁজে পাওয়া যায়নি।");
        }

        // 1. Fetch Timeline Activities
        $actStmt = $pdo->prepare("SELECT * FROM `crm_lead_activities` WHERE lead_id = :lead_id AND {$tSql} ORDER BY id DESC LIMIT 40");
        $actStmt->execute([':lead_id' => $leadId]);
        $activities = $actStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Fetch Customer Lifetime Order History
        $phone = preg_replace('/\D+/', '', (string)$lead['customer_phone']);
        $orderHistory = ['count' => 0, 'total_spent' => 0.00, 'orders' => []];

        if (strlen($phone) >= 11) {
            $last10 = substr($phone, -10);
            $tOrdSql = self::getTenantClause('', $tenantId);

            $ordStmt = $pdo->prepare("SELECT id, order_number, total_amount, status, source_filename, COALESCE(order_date, NOW()) as date_time FROM `orders` WHERE {$tOrdSql} AND customer_phone LIKE :phone ORDER BY id DESC LIMIT 5");
            $ordStmt->execute([':phone' => '%' . $last10]);
            $orders = $ordStmt->fetchAll(PDO::FETCH_ASSOC);

            $totStmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total FROM `orders` WHERE {$tOrdSql} AND customer_phone LIKE :phone");
            $totStmt->execute([':phone' => '%' . $last10]);
            $totRow = $totStmt->fetch(PDO::FETCH_ASSOC);

            $orderHistory['count'] = (int)($totRow['cnt'] ?? 0);
            $orderHistory['total_spent'] = (float)($totRow['total'] ?? 0.00);
            $orderHistory['orders'] = $orders;
        }

        // 3. Fetch Active Employees for Workload Assignment
        $employees = [];
        try {
            $empStmt = $pdo->query("SELECT id, name FROM `employees` ORDER BY name ASC LIMIT 30");
            $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        return [
            'lead' => $lead,
            'activities' => $activities,
            'order_history' => $orderHistory,
            'employees' => $employees,
        ];
    }

    public static function addNote(PDO $pdo, int $tenantId, int $leadId, string $actorType, string $actorName, string $note): bool
    {
        $note = trim($note);
        if ($note === '') return false;

        $tenantId = self::resolveTenantId($tenantId);
        $tSql = self::getTenantClause('', $tenantId);

        $stmt = $pdo->prepare("UPDATE `crm_leads` SET `notes` = CONCAT(COALESCE(`notes`, ''), '\n[', :author, ']: ', :note), `last_activity_at` = NOW() WHERE `id` = :id AND {$tSql}");
        $stmt->execute([':id' => $leadId, ':author' => $actorName, ':note' => $note]);
        if ($stmt->rowCount() <= 0) return false;

        self::log($pdo, $tenantId, $leadId, $actorType, $actorName, 'note_added', $note);
        return true;
    }

    public static function assignLead(PDO $pdo, int $tenantId, int $leadId, int $employeeId, string $actorType, string $actorName): bool
    {
        $tenantId = self::resolveTenantId($tenantId);
        $empName = 'Unassigned';
        if ($employeeId > 0) {
            $stmt = $pdo->prepare("SELECT name FROM `employees` WHERE id = ? LIMIT 1");
            $stmt->execute([$employeeId]);
            $empName = (string)($stmt->fetchColumn() ?: "Employee #{$employeeId}");
        }

        $tSql = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `crm_leads` SET `assigned_employee_id` = :emp_id, `last_activity_at` = NOW() WHERE `id` = :id AND {$tSql}");
        $ok = $stmt->execute([':emp_id' => $employeeId > 0 ? $employeeId : null, ':id' => $leadId]);
        if ($ok && $stmt->rowCount() > 0) {
            self::log($pdo, $tenantId, $leadId, $actorType, $actorName, 'assigned', "লিডের দায়িত্ব দেওয়া হয়েছে: {$empName}");
            return true;
        }
        return false;
    }
}
