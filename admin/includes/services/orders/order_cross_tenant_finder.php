<?php
declare(strict_types=1);

/**
 * Cross-Tenant Order Discovery Service
 * When superadmin/multi-store owner searches for an order not in active store,
 * quickly locates which store contains it.
 *
 * FAANG Rule 3 (< 100 lines)
 * 
 * @package Khajurabazar
 * @version 1.0.0
 */

require_once dirname(__DIR__, 4) . '/includes/services/order_search_sanitizer.php';
require_once dirname(__DIR__, 4) . '/includes/services/tenant_service.php';

final class OrderCrossTenantFinder
{
    /**
     * Locate order across other tenants if not found in current tenant.
     *
     * @return array<string, mixed>|null
     */
    public static function find(PDO $pdo, string $searchQuery, int $currentTenantId): ?array
    {
        // Hard-lock: Cross-tenant order discovery is strictly reserved for Master Hubs (Tenant 1 & 2)
        if ($currentTenantId > 2) {
            return null;
        }

        $sanitized = OrderSearchSanitizer::parse($searchQuery);
        if (!$sanitized['has_specific_target']) {
            return null;
        }

        $clauses = [];
        $params = [];

        // Check order_number
        $clauses[] = 'o.order_number LIKE :s_clean';
        $params['s_clean'] = '%' . $sanitized['clean'] . '%';

        // Check numeric ID
        if ($sanitized['id'] > 0) {
            $clauses[] = 'o.id = :s_id';
            $params['s_id'] = $sanitized['id'];
        }

        // Check Phone
        if ($sanitized['phone'] !== '') {
            $clauses[] = 'o.customer_phone LIKE :s_phone';
            $params['s_phone'] = '%' . $sanitized['phone'] . '%';
        }

        // Check consignment / tracking
        if (strlen($sanitized['clean']) >= 4) {
            $clauses[] = 'o.consignment_id = :s_cons OR o.courier_tracking_code = :s_trk';
            $params['s_cons'] = $sanitized['clean'];
            $params['s_trk'] = $sanitized['clean'];
        }

        $tenantInt = (int)$currentTenantId;
        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.status, o.order_date, o.tenant_id,
                       COALESCE(e.name, '') AS assigned_employee_name 
                FROM orders o 
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE (" . implode(' OR ', $clauses) . ") 
                  AND (o.tenant_id != :current_tenant_id OR (o.tenant_id IS NULL AND {$tenantInt} != 1))
                  AND (o.deleted_at IS NULL)
                  AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                ORDER BY o.id DESC LIMIT 1";

        $params['current_tenant_id'] = $currentTenantId;

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }

            $foundTenantId = (int)($row['tenant_id'] ?: 1);
            $t = TenantService::getTenantById($pdo, $foundTenantId);
            $tenantName = $t['name'] ?? ($foundTenantId === 1 ? 'BebshaBD' : "Store #{$foundTenantId}");

            $targetSearch = $row['order_number'] ?: (string)$row['id'];
            $cleanP = preg_replace('/\D+/', '', (string)$row['customer_phone']);
            if (str_starts_with($cleanP, '8801') && strlen($cleanP) === 13) {
                $cleanP = substr($cleanP, 2);
            }
            $waP = str_starts_with($cleanP, '88') ? $cleanP : ('88' . $cleanP);
            $baseTrackUrl = function_exists('baby_katha_tenant_base_url')
                ? baby_katha_tenant_base_url($pdo, $foundTenantId, $t ?: null)
                : ('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $trackUrl = $baseTrackUrl . '/track.php?order=' . urlencode((string)$targetSearch);

            return [
                'order_id'               => (int)$row['id'],
                'order_number'           => (string)$row['order_number'],
                'customer_name'          => (string)$row['customer_name'],
                'customer_phone'         => (string)$row['customer_phone'],
                'total_amount'           => (string)$row['total_amount'],
                'status'                 => (string)$row['status'],
                'tenant_id'              => $foundTenantId,
                'tenant_name'            => $tenantName,
                'assigned_employee_name' => (string)($row['assigned_employee_name'] ?? ''),
                'track_url'              => $trackUrl,
                'wa_url'                 => "https://api.whatsapp.com/send?phone={$waP}&text=" . urlencode("আসসালামু আলাইকুম " . $row['customer_name'] . ", আপনার অর্ডার #" . $row['order_number'] . " এর লাইভ স্ট্যাটাস: " . $trackUrl),
                'switch_url'             => "switch_store.php?tenant_id={$foundTenantId}&redirect=" . urlencode("orders.php?search=" . urlencode($targetSearch)),
            ];
        } catch (Throwable $e) {
            error_log('[OrderCrossTenantFinder] ' . $e->getMessage());
            return null;
        }
    }
}
