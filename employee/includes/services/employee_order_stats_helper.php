<?php
declare(strict_types=1);

/**
 * Employee Order Stats Helper
 * Computes dashboard KPI counts, order stats and today's COD volume with trash safety.
 *
 * @version 1.0.0
 */
class EmployeeOrderStatsHelper
{
    public static function getTodayUtcRange(): array
    {
        $tzD = new DateTimeZone('Asia/Dhaka');
        $tzU = new DateTimeZone('UTC');
        $t = (new DateTime('now', $tzD))->format('Y-m-d');
        return [
            (new DateTime("$t 00:00:00", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s'),
            (new DateTime("$t 23:59:59", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s')
        ];
    }

    public static function computeStats(PDO $pdo, string $scopeSql, array $scopeParams, string $join): array
    {
        $stats = ['all' => 0, 'today_new' => 0, 'new' => 0, 'pending' => 0, 'on_hold' => 0, 'processing' => 0, 'canceled' => 0, 'in_transit' => 0, 'transit' => 0, 'agent_handover' => 0, 'today_cod' => 0.0, 'total_cod' => 0.0];
        try {
            $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
            require_once $root . '/includes/services/trash_service.php';
            $del = (TrashService::hasDeletedAtColumn($pdo) ? ' AND o.deleted_at IS NULL ' : '') . ' AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) ';

            $stmt = $pdo->prepare("SELECT LOWER(o.status) as st, COUNT(DISTINCT o.id) as cnt, COALESCE(SUM(o.total_amount), 0) as cod FROM orders o {$join} WHERE {$scopeSql} {$del} GROUP BY LOWER(o.status)");
            $stmt->execute($scopeParams);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $st = strtolower($row['st'] ?? '');
                $cnt = (int)$row['cnt'];
                $stats['total_cod'] += (float)($row['cod'] ?? 0);
                $stats['all'] += $cnt;
                if ($st === 'pending' || $st === 'new') { $stats['new'] += $cnt; $stats['pending'] += $cnt; }
                elseif ($st === 'hold' || $st === 'on_hold') $stats['on_hold'] += $cnt;
                elseif ($st === 'confirmed' || $st === 'processing') $stats['processing'] += $cnt;
                elseif ($st === 'cancelled' || $st === 'canceled') $stats['canceled'] += $cnt;
            }

            $tc = "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')))";
            $tStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} WHERE {$scopeSql} {$del} AND {$tc}");
            $tStmt->execute($scopeParams);
            $stats['in_transit'] = (int)$tStmt->fetchColumn();
            $stats['transit'] = $stats['in_transit'];

            $hoStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} WHERE {$scopeSql} {$del} AND o.wa_verification_status = 'agent_handover'");
            $hoStmt->execute($scopeParams);
            $stats['agent_handover'] = (int)$hoStmt->fetchColumn();

            $pushTodayCond = "(o.consignment_id IS NOT NULL AND o.consignment_id != '' AND (DATE(o.dispatched_at) = CURDATE() OR (o.dispatched_at IS NULL AND DATE(o.order_date) = CURDATE() AND o.status IN ('courier', 'shipped'))))";
            $pushStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} WHERE {$scopeSql} {$del} AND {$pushTodayCond}");
            $pushStmt->execute($scopeParams);
            $stats['pushed_today'] = (int)$pushStmt->fetchColumn();

            [$tStart, $tEnd] = self::getTodayUtcRange();
            $todayStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) as cnt, COALESCE(SUM(o.total_amount), 0) as cod FROM orders o {$join} WHERE {$scopeSql} {$del} AND o.order_date >= ? AND o.order_date <= ?");
            $todayStmt->execute(array_merge($scopeParams, [$tStart, $tEnd]));
            $tRow = $todayStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $stats['today_new'] = (int)($tRow['cnt'] ?? 0);
            $stats['today_cod'] = (float)($tRow['cod'] ?? 0);
        } catch (Throwable $e) {}
        return $stats;
    }
}
