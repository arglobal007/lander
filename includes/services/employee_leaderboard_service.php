<?php
declare(strict_types=1);

/**
 * Employee Leaderboard & Gamification Ranking Engine
 * Computes ranked leaderboards, delivery success ratios, and medals.
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 *
 * @version 2.0.0
 */

class EmployeeLeaderboardService
{
    public static function getLeaderboard(PDO $pdo, int $limit = 5, ?int $tenantId = null): array
    {
        EmployeePerformanceService::ensureSchema($pdo);
        $tid = EmployeePerformanceService::resolveTenantId($pdo, 0, $tenantId);
        $leaderboard = [];

        try {
            $sql = "SELECT e.id, e.name,
                           COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') 
                                AND DATE(CONVERT_TZ(COALESCE(o.confirmed_at, o.order_date), '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')) THEN o.id END) AS today_confirmed,
                           COUNT(DISTINCT CASE WHEN LOWER(o.status) = 'delivered' THEN o.id END) AS delivered_count,
                           COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('delivered', 'canceled', 'cancelled', 'returned') THEN o.id END) AS total_resolved
                    FROM employees e LEFT JOIN orders o ON (o.confirmed_by_employee_id = e.id OR o.assigned_employee_id = e.id) AND " . EmployeePerformanceService::getTenantClause('o', $tid) . "
                    WHERE e.is_active = 1 AND " . EmployeePerformanceService::getTenantClause('e', $tid) . " GROUP BY e.id, e.name
                    ORDER BY today_confirmed DESC, delivered_count DESC LIMIT " . max(1, (int)$limit);

            $stmt = $pdo->query($sql);
            $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            $rank = 1;
            foreach ($rows as $r) {
                $confirmed = (int)($r['today_confirmed'] ?? 0);
                $delivered = (int)($r['delivered_count'] ?? 0);
                $resolved  = (int)($r['total_resolved'] ?? 0);
                $ratio = ($resolved > 0) ? (int)round(($delivered / $resolved) * 100) : 100;
                $medal = match ($rank) { 1 => '🥇', 2 => '🥈', 3 => '🥉', default => '#' . $rank };

                $leaderboard[] = [
                    'rank' => $rank, 'medal' => $medal, 'employee_id' => (int)$r['id'],
                    'employee_name' => (string)$r['name'], 'today_confirmed' => $confirmed, 'delivery_ratio' => $ratio,
                ];
                $rank++;
            }
        } catch (Throwable $e) { error_log('[EmployeeLeaderboardService::getLeaderboard] ' . $e->getMessage()); }

        return $leaderboard;
    }
}
