<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Hub Self-Healing & Health Diagnostic Service
 * Automatically detects and repairs ghost parcels, zombie cancelled orders,
 * and maintains queue integrity. Strictly Rule 3 Compliant (< 120 lines).
 * 
 * @version 1.0.0
 */

final class CourierHubHealthService
{
    public static function healInvariants(PDO $pdo, int $tenantId, string $actorName = 'System'): array
    {
        $tenantClause = ($tenantId > 1) ? "tenant_id = {$tenantId}" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
        $now = date('Y-m-d H:i:s');
        $healedZombies = 0;
        $healedGhosts = 0;

        try {
            // 1. Repair Zombie Cancelled Orders in Dispatch Queue
            // Orders still in 'processing' whose Pathao booking was cancelled and has no valid CID
            $zombieStmt = $pdo->prepare("
                UPDATE orders
                SET courier_provider = NULL,
                    courier_status = NULL,
                    consignment_id = NULL,
                    notes = CONCAT(COALESCE(notes, ''), '\n[Auto-Healed: Reset cancelled booking on {$now} by {$actorName}]')
                WHERE {$tenantClause}
                  AND deleted_at IS NULL
                  AND LOWER(status) = 'processing'
                  AND LOWER(COALESCE(courier_status, '')) = 'cancelled'
                  AND (consignment_id IS NULL OR consignment_id = '')
            ");
            $zombieStmt->execute();
            $healedZombies = $zombieStmt->rowCount();

            // 2. Repair Ghost Parcels in In-Transit
            // Orders marked 'courier' without ANY consignment ID or tracking code
            $ghostStmt = $pdo->prepare("
                UPDATE orders
                SET status = 'processing',
                    courier_provider = NULL,
                    courier_status = NULL,
                    notes = CONCAT(COALESCE(notes, ''), '\n[Auto-Healed: Restored untracked transit order to processing on {$now} by {$actorName}]')
                WHERE {$tenantClause}
                  AND deleted_at IS NULL
                  AND LOWER(status) = 'courier'
                  AND (consignment_id IS NULL OR consignment_id = '')
                  AND (courier_tracking_code IS NULL OR courier_tracking_code = '')
            ");
            $ghostStmt->execute();
            $healedGhosts = $ghostStmt->rowCount();

            // 3. Repair duplicate active orders sharing the same consignment_id
            require_once __DIR__ . '/courier_duplicate_cid_healer.php';
            $dupRes = CourierDuplicateCidHealer::heal($pdo, $tenantId, $actorName);
            $healedDups = (int)($dupRes['healed_duplicates'] ?? 0);

            // 4. Invalidate caches and prewarm snapshot
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId);
            FastTransientCache::forget("courier_hub_summary_t{$tenantId}");

            if ($healedDups > 0 && file_exists(__DIR__ . '/order_materialized_state_engine.php')) {
                require_once __DIR__ . '/order_materialized_state_engine.php';
                OrderMaterializedStateEngine::rebuildMaterializedState($pdo, $tenantId);
            }

            require_once __DIR__ . '/courier_hub_snapshot_service.php';
            CourierHubSnapshotService::prewarm($pdo, $tenantId);

            return [
                'success'           => true,
                'healed_zombies'    => $healedZombies,
                'healed_ghosts'     => $healedGhosts,
                'healed_duplicates' => $healedDups,
                'duplicate_details' => $dupRes['details'] ?? [],
                'message'           => "সিস্টেম হেলথ রিপেয়ার সম্পন্ন: {$healedZombies}টি বাতিল বুকিং রিসেট, {$healedGhosts}টি ট্র্যাকিংহীন পার্সেল পুনরুদ্ধার এবং {$healedDups}টি ডুপ্লিকেট CID ক্লিন হয়েছে।"
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }

    public static function getDiagnostics(PDO $pdo, int $tenantId): array
    {
        $tenantClause = ($tenantId > 1) ? "tenant_id = {$tenantId}" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
        try {
            $stmt = $pdo->query("
                SELECT
                    SUM(CASE WHEN LOWER(status) = 'processing' AND LOWER(COALESCE(courier_status,'')) = 'cancelled' AND (consignment_id IS NULL OR consignment_id = '') THEN 1 ELSE 0 END) AS zombie_cancelled,
                    SUM(CASE WHEN LOWER(status) = 'courier' AND (consignment_id IS NULL OR consignment_id = '') AND (courier_tracking_code IS NULL OR courier_tracking_code = '') THEN 1 ELSE 0 END) AS ghost_transit,
                    SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') AND order_date < DATE_SUB(NOW(), INTERVAL 72 HOUR) THEN 1 ELSE 0 END) AS stale_backlog,
                    SUM(CASE WHEN LOWER(status) IN ('courier','shipped') AND LOWER(COALESCE(courier_status,'')) LIKE '%hold%' THEN 1 ELSE 0 END) AS on_hold_parcels
                FROM orders
                WHERE deleted_at IS NULL AND {$tenantClause}
            ");
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }
}
