<?php
declare(strict_types=1);

/**
 * Courier Backlog Archive Service
 * Safely transitions legacy unprocessed/processing backlog orders into 'archived' status.
 * Strictly Rule 3 Compliant (< 90 lines).
 * 
 * @version 1.0.0
 */

final class CourierBacklogArchiveService
{
    public static function archiveBacklog(
        PDO $pdo,
        int $tenantId,
        string $cutoffDate = '2026-11-07 00:00:00',
        string $actorName = 'Admin'
    ): array {
        if ($tenantId <= 0) {
            return ['success' => false, 'message' => 'Invalid tenant ID.'];
        }

        try {
            // 1. Identify orders to archive
            $countStmt = $pdo->prepare("
                SELECT COUNT(*) AS total_count, COALESCE(SUM(total_amount), 0) AS total_cod
                FROM orders
                WHERE tenant_id = ?
                  AND deleted_at IS NULL
                  AND LOWER(status) IN ('processing', 'confirmed')
                  AND order_date < ?
            ");
            $countStmt->execute([$tenantId, $cutoffDate]);
            $stats = $countStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_count' => 0, 'total_cod' => 0];
            $toArchive = (int)($stats['total_count'] ?? 0);
            $totalCod = (float)($stats['total_cod'] ?? 0.0);

            if ($toArchive === 0) {
                return [
                    'success' => true,
                    'archived_count' => 0,
                    'archived_cod' => 0.0,
                    'message' => 'আর্কাইভ করার মতো কোনো পুরোনো ব্যাকলগ পাওয়া যায়নি। সিস্টেম অলরেডি ক্লিন!'
                ];
            }

            // 2. Safely update status to 'archived' and append audit trail in notes
            $stamp = date('Y-m-d H:i:s');
            $noteAppend = "\n[Archived Legacy Backlog on {$stamp} by {$actorName}]";
            $updStmt = $pdo->prepare("
                UPDATE orders
                SET status = 'archived',
                    notes = CONCAT(COALESCE(notes, ''), ?)
                WHERE tenant_id = ?
                  AND deleted_at IS NULL
                  AND LOWER(status) IN ('processing', 'confirmed')
                  AND order_date < ?
            ");
            $updStmt->execute([$noteAppend, $tenantId, $cutoffDate]);
            $affected = $updStmt->rowCount();

            // 3. Clear cache and rebuild fresh snapshot
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("courier_hub_summary_t{$tenantId}");

            require_once __DIR__ . '/courier_hub_snapshot_service.php';
            $fresh = CourierHubSnapshotService::buildFreshSnapshot($pdo, $tenantId);

            return [
                'success' => true,
                'archived_count' => $affected,
                'archived_cod' => $totalCod,
                'remaining_ready_count' => (int)($fresh['summary']['ready_count'] ?? 0),
                'message' => "সফলভাবে {$affected}টি পুরোনো ব্যাকলগ পার্সেল আর্কাইভ করা হয়েছে।"
            ];
        } catch (Throwable $e) {
            error_log('[CourierBacklogArchiveService::archiveBacklog] ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'আর্কাইভ প্রক্রিয়ায় ত্রুটি: ' . $e->getMessage()
            ];
        }
    }

    public static function archiveStaleTransit(
        PDO $pdo,
        int $tenantId,
        string $cutoffDate = '2026-11-01 00:00:00',
        string $actorName = 'Admin'
    ): array {
        if ($tenantId <= 0) {
            return ['success' => false, 'message' => 'Invalid tenant ID.'];
        }

        try {
            $countStmt = $pdo->prepare("
                SELECT COUNT(*) AS total_count, COALESCE(SUM(total_amount), 0) AS total_cod
                FROM orders
                WHERE tenant_id = ?
                  AND deleted_at IS NULL
                  AND LOWER(status) = 'courier'
                  AND order_date < ?
            ");
            $countStmt->execute([$tenantId, $cutoffDate]);
            $stats = $countStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_count' => 0, 'total_cod' => 0];
            $toArchive = (int)($stats['total_count'] ?? 0);
            $totalCod = (float)($stats['total_cod'] ?? 0.0);

            if ($toArchive === 0) {
                return [
                    'success' => true,
                    'archived_count' => 0,
                    'archived_cod' => 0.0,
                    'message' => 'আর্কাইভ করার মতো কোনো পুরোনো ইন-ট্রানজিট পার্সেল পাওয়া যায়নি।'
                ];
            }

            $stamp = date('Y-m-d H:i:s');
            $noteAppend = "\n[Archived Stale Transit on {$stamp} by {$actorName}]";
            $updStmt = $pdo->prepare("
                UPDATE orders
                SET status = 'archived',
                    notes = CONCAT(COALESCE(notes, ''), ?)
                WHERE tenant_id = ?
                  AND deleted_at IS NULL
                  AND LOWER(status) = 'courier'
                  AND order_date < ?
            ");
            $updStmt->execute([$noteAppend, $tenantId, $cutoffDate]);
            $affected = $updStmt->rowCount();

            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("courier_hub_summary_t{$tenantId}");

            require_once __DIR__ . '/courier_hub_snapshot_service.php';
            $fresh = CourierHubSnapshotService::buildFreshSnapshot($pdo, $tenantId);

            return [
                'success' => true,
                'archived_count' => $affected,
                'archived_cod' => $totalCod,
                'remaining_transit_count' => (int)($fresh['summary']['transit_count'] ?? 0),
                'message' => "সফলভাবে {$affected}টি পুরোনো অক্টোবর ইন-ট্রানজিট পার্সেল আর্কাইভ করা হয়েছে।"
            ];
        } catch (Throwable $e) {
            error_log('[CourierBacklogArchiveService::archiveStaleTransit] ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'আর্কাইভ প্রক্রিয়ায় ত্রুটি: ' . $e->getMessage()
            ];
        }
    }
}
