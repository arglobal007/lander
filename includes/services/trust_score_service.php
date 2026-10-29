<?php
declare(strict_types=1);

/**
 * Centralized Nationwide Courier & Store Order Trust Radar
 * Merges internal shop purchase history with Steadfast & Pathao APIs.
 * Strictly under 165 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/trust_score_schema.php';
require_once __DIR__ . '/trust_score_evaluator.php';

if (!function_exists('baby_katha_ensure_trust_schema')) {
    function baby_katha_ensure_trust_schema(PDO $pdo): void
    {
        TrustScoreSchema::ensure($pdo);
    }
}

class TrustScoreService
{
    public static function normalize_phone(?string $phone): string
    {
        $clean = preg_replace('/\D+/', '', (string)$phone);
        return (str_starts_with($clean, '880') && strlen($clean) === 13) ? substr($clean, 2) : $clean;
    }

    public static function fetch_store_history(string $phone, ?PDO $pdo, ?int $tenantId = null): array
    {
        $fallback = ['total' => 0, 'delivered' => 0, 'cancelled' => 0, 'active' => 0, 'spent' => 0.0, 'name' => '', 'address' => ''];
        if (!$pdo instanceof PDO) return $fallback;
        $clean = self::normalize_phone($phone);
        if (strlen($clean) < 10) return $fallback;
        $tail = substr($clean, -10);

        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }

        try {
            $sql = "SELECT COUNT(*) as tot,
                COALESCE(SUM(CASE WHEN LOWER(status) IN ('delivered','complete','completed','shipped') THEN 1 ELSE 0 END), 0) as del,
                COALESCE(SUM(CASE WHEN LOWER(status) IN ('canceled','cancelled','returned') THEN 1 ELSE 0 END), 0) as can,
                COALESCE(SUM(CASE WHEN LOWER(status) IN ('pending','processing','courier','confirmed') THEN 1 ELSE 0 END), 0) as act,
                COALESCE(SUM(total_amount), 0) as spent,
                MAX(customer_name) as last_name,
                MAX(COALESCE(NULLIF(billing_address, ''), shipping_address)) as last_addr
                FROM orders WHERE (customer_phone LIKE :p1 OR customer_phone LIKE :p2)";
            $params = ['p1' => "%{$tail}%", 'p2' => "%0{$tail}%"];
            if ($tenantId !== null && $tenantId > 0) {
                if ($tenantId === 1) {
                    $sql .= " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
                } else {
                    $sql .= " AND tenant_id = :tenant_id";
                    $params['tenant_id'] = $tenantId;
                }
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $rawAddr = trim((string)($r['last_addr'] ?? ''));
                $firstLine = trim(explode("\n", $rawAddr)[0] ?? $rawAddr);
                return [
                    'total'     => (int)$r['tot'],
                    'delivered' => (int)$r['del'],
                    'cancelled' => (int)$r['can'],
                    'active'    => (int)$r['act'],
                    'spent'     => (float)$r['spent'],
                    'name'      => trim((string)($r['last_name'] ?? '')),
                    'address'   => $firstLine
                ];
            }
        } catch (Throwable $e) {}
        return $fallback;
    }

    public static function evaluate_rate(int $cTot, int $cDel, int $cCan, array $store = []): array
    {
        return TrustScoreEvaluator::evaluate($cTot, $cDel, $cCan, $store);
    }

    public static function get_or_fetch(string $rawPhone, bool $forceRefresh = false, ?int $tenantId = null): array
    {
        $phone = self::normalize_phone($rawPhone);
        if (strlen($phone) < 11) return self::evaluate_rate(0, 0, 0);

        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }

        $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
        if ($pdo instanceof PDO) {
            TrustScoreSchema::ensure($pdo);
            if (!$forceRefresh) {
                $stmt = $pdo->prepare('SELECT * FROM customer_trust_cache WHERE phone = :phone LIMIT 1');
                $stmt->execute(['phone' => $phone]);
                $c = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($c && !empty($c['trust_badge'])) {
                    $json = json_decode((string)($c['breakdown_json'] ?? ''), true) ?: [];
                    if (!empty($json['aladdin_v2'])) {
                        $b = (string)$c['trust_badge'];
                        $lbl = match ($b) { 'vip' => 'VIP Customer', 'trusted' => 'Trusted Buyer', 'warning' => 'Medium Risk', 'danger' => 'High Risk', default => 'New Customer' };
                        $storeStats = self::fetch_store_history($phone, $pdo, $tenantId);
                        $json['store'] = $storeStats;
                        $ptProfile = $json['customer_profile'] ?? ['name' => '', 'address' => ''];
                        $json['customer_profile'] = ['name' => $storeStats['name'] ?: ($ptProfile['name'] ?? ''), 'address' => $storeStats['address'] ?: ($ptProfile['address'] ?? '')];
                        return ['badge' => $b, 'label' => $lbl, 'rate' => (string)($c['success_rate'] ?: 'New'), 'guide' => (string)($c['trust_guide'] ?? ''), 'total' => (int)($c['courier_total'] ?? 0), 'delivered' => (int)($c['courier_delivered'] ?? 0), 'cancelled' => (int)($c['courier_cancelled'] ?? 0), 'store' => $storeStats, 'breakdown' => $json, 'from_cache' => true];
                    }
                }
            }
        }
        return self::fetch_and_cache_live($phone, $pdo, $tenantId);
    }

    private static function fetch_and_cache_live(string $phone, ?PDO $pdo, ?int $tenantId = null): array
    {
        $storeStats = self::fetch_store_history($phone, $pdo, $tenantId);
        $cDel = 0; $cCan = 0; $cTot = 0;
        $breakdown = ['store' => $storeStats];
        $root = dirname(__DIR__, 2);
        $courierDir = $root . '/admin/includes/courier';

        if (file_exists($courierDir . '/CourierHelper.php')) {
            require_once $courierDir . '/CourierHelper.php';
        }

        $effectiveTenantId = ($tenantId !== null && $tenantId > 0) ? $tenantId : 1;
        if (class_exists('CourierHelper')) {
            CourierHelper::set_tenant_override($effectiveTenantId);
        }

        $ptProfile = ['name' => '', 'address' => ''];
        try {
            // Steadfast lookup
            if (file_exists($courierDir . '/Steadfast.php')) {
                require_once $courierDir . '/Steadfast.php';
                try {
                    $sf = SteadfastCourier::get_customer_history($phone);
                    if (empty($sf['error'])) {
                        $del = (int)($sf['success'] ?? 0);
                        $can = (int)($sf['cancel'] ?? 0);
                        $cDel += $del; $cCan += $can; $cTot += (int)($sf['total'] ?? ($del + $can));
                        $breakdown['steadfast'] = ['delivered' => $del, 'cancelled' => $can, 'total' => (int)($sf['total'] ?? ($del + $can))];
                    }
                } catch (Throwable $e) {}
            }

            // Pathao Aladdin lookup
            if (file_exists($courierDir . '/Pathao.php')) {
                require_once $courierDir . '/Pathao.php';
                try {
                    $pt = PathaoCourier::get_customer_history($phone);
                    if (empty($pt['error'])) {
                        $del = (int)($pt['success'] ?? 0);
                        $can = (int)($pt['cancel'] ?? 0);
                        $cDel += $del; $cCan += $can; $cTot += (int)($pt['total'] ?? ($del + $can));
                        $breakdown['pathao'] = ['delivered' => $del, 'cancelled' => $can, 'total' => (int)($pt['total'] ?? ($del + $can)), 'rating' => (string)($pt['rating'] ?? '')];
                        if (!empty($pt['address_book']) && is_array($pt['address_book'])) {
                            $latestAddr = end($pt['address_book']) ?: $pt['address_book'][0];
                            $ptProfile['name'] = trim((string)($latestAddr['customer_name'] ?? ''));
                            $rawPtAddr = trim((string)($latestAddr['customer_address'] ?? ''));
                            $cityZone = implode(', ', array_filter([trim((string)($latestAddr['customer_zone_name'] ?? '')), trim((string)($latestAddr['customer_city_name'] ?? ''))]));
                            $ptProfile['address'] = $rawPtAddr !== '' ? $rawPtAddr : $cityZone;
                        }
                        $breakdown['aladdin_v2'] = true;
                    }
                } catch (Throwable $e) {}
            }
        } finally {
            if (class_exists('CourierHelper')) {
                CourierHelper::set_tenant_override(null);
            }
        }

        $courierStats = ['total' => $cTot, 'delivered' => $cDel, 'cancelled' => $cCan];
        $breakdown['courier'] = $courierStats;
        $breakdown['customer_profile'] = ['name' => $storeStats['name'] ?: $ptProfile['name'], 'address' => $storeStats['address'] ?: $ptProfile['address']];
        $eval = self::evaluate_rate($cTot, $cDel, $cCan, $storeStats);
        $result = array_merge($eval, ['total' => $cTot, 'delivered' => $cDel, 'cancelled' => $cCan, 'courier' => $courierStats, 'store' => $storeStats, 'breakdown' => $breakdown, 'from_cache' => false]);

        if ($pdo instanceof PDO) {
            try {
                $pdo->prepare('REPLACE INTO customer_trust_cache (phone, courier_total, courier_delivered, courier_cancelled, success_rate, trust_badge, trust_guide, breakdown_json) VALUES (:phone, :tot, :del, :can, :rate, :badge, :guide, :json)')
                    ->execute(['phone' => $phone, 'tot' => $cTot, 'del' => $cDel, 'can' => $cCan, 'rate' => $result['rate'], 'badge' => $result['badge'], 'guide' => $result['guide'], 'json' => json_encode($breakdown, JSON_UNESCAPED_UNICODE)]);

                $tail = substr($phone, -10);
                if (strlen($tail) === 10) {
                    $uSql = 'UPDATE orders SET courier_total = :tot, courier_delivered = :del, courier_cancelled = :can, courier_rate = :rate, trust_badge = :badge, trust_guide = :guide, trust_checked_at = NOW() WHERE (customer_phone LIKE :p1 OR customer_phone LIKE :p2)';
                    $uParams = ['tot' => $cTot, 'del' => $cDel, 'can' => $cCan, 'rate' => $result['rate'], 'badge' => $result['badge'], 'guide' => $result['guide'], 'p1' => "%{$tail}%", 'p2' => "%0{$tail}%"];
                    if ($tenantId !== null && $tenantId > 0) {
                        $uSql .= ($tenantId === 1) ? ' AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : ' AND tenant_id = :tenant_id';
                        if ($tenantId !== 1) $uParams['tenant_id'] = $tenantId;
                    }
                    $pdo->prepare($uSql)->execute($uParams);
                }
            } catch (Throwable $e) {}
        }
        return $result;
    }
}
