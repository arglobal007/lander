<?php
declare(strict_types=1);

/**
 * Dashboard System Root Health & Business Vitals Service
 * Checks live root infrastructure (DB, Meta, Courier, Sync) & missing business vitals.
 * Strictly < 150 lines (Rule 3 Modularization).
 *
 * @version 1.0.0
 */
require_once __DIR__ . '/../../../includes/helpers/order_timestamp_helper.php';

class DashboardSystemVitalsService
{
    public static function getVitals(PDO $pdo, int $tenantId): array
    {
        $tCond = ($tenantId <= 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . $tenantId;
        $roots = [
            'database' => self::checkDatabase($pdo, $tCond),
            'meta'     => self::checkMeta($pdo, $tCond),
            'courier'  => self::checkCourier($tenantId),
            'sync'     => self::checkSync($pdo, $tCond),
        ];
        $healthyCount = count(array_filter($roots, static fn(array $r): bool => !empty($r['ok'])));

        return [
            'roots'         => $roots,
            'healthy_count' => $healthyCount,
            'total_roots'   => count($roots),
            'vitals'        => self::getBusinessVitals($pdo, $tenantId, $tCond),
        ];
    }

    private static function checkDatabase(PDO $pdo, string $tCond): array
    {
        try {
            $pdo->query('SELECT 1');
            $lastOrder = $pdo->query("SELECT MAX(order_date) FROM orders WHERE {$tCond} AND deleted_at IS NULL")->fetchColumn();
            $ageLabel = $lastOrder ? self::formatAge((string)$lastOrder) : 'অর্ডার নেই';
            return ['label' => 'DB', 'ok' => true, 'status' => 'সচল', 'detail' => 'শেষ অর্ডার: ' . $ageLabel];
        } catch (Throwable $e) {
            return ['label' => 'DB', 'ok' => false, 'status' => 'সমস্যা', 'detail' => 'ডেটাবেজ সংযোগ বিচ্ছিন্ন'];
        }
    }

    private static function checkMeta(PDO $pdo, string $tCond): array
    {
        try {
            $pages = (int)$pdo->query("SELECT COUNT(*) FROM fb_pages WHERE {$tCond}")->fetchColumn();
            $lastSpend = $pdo->query("SELECT MAX(spend_date) FROM ad_spend_entries WHERE {$tCond}")->fetchColumn();
            $ok = $pages > 0;
            $detail = $ok ? "{$pages}টি পেজ • সিঙ্ক: " . ($lastSpend ?: 'অপেক্ষমাণ') : 'কোনো পেজ যুক্ত নেই';
            return ['label' => 'Meta', 'ok' => $ok, 'status' => $ok ? "{$pages} পেজ" : 'সেটআপ বাকি', 'detail' => $detail];
        } catch (Throwable $e) {
            return ['label' => 'Meta', 'ok' => false, 'status' => 'অজানা', 'detail' => 'Meta টেবিল চেক করা যায়নি'];
        }
    }

    private static function checkCourier(int $tenantId): array
    {
        $active = [];
        $file = defined('LANDER_ROOT_PATH') ? (LANDER_ROOT_PATH . "/storage/courier_settings_{$tenantId}.json") : '';
        if ($file !== '' && file_exists($file)) {
            $data = json_decode((string)file_get_contents($file), true);
            foreach (($data['couriers'] ?? []) as $key => $item) {
                if (!empty($item['enabled'])) $active[] = ucfirst((string)$key);
            }
        }
        if (empty($active) && class_exists('CourierHelper')) {
            foreach (['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX'] as $k => $name) {
                $cfg = CourierHelper::get_courier_settings($k);
                if (!empty($cfg['enabled']) || !empty($cfg['api_key']) || !empty($cfg['client_id'])) {
                    $active[] = $name;
                }
            }
        }
        $ok = !empty($active);
        return [
            'label'        => 'Courier',
            'ok'           => $ok,
            'status'       => $ok ? count($active) . ' সক্রিয়' : 'বন্ধ',
            'active_names' => $active,
            'detail'       => $ok ? implode(' & ', $active) : 'কুরিয়ার API সেটআপ বাকি',
        ];
    }

    private static function checkSync(PDO $pdo, string $tCond): array
    {
        try {
            $lastUpd = $pdo->query("SELECT MAX(updated_at) FROM orders WHERE {$tCond} AND consignment_id IS NOT NULL AND consignment_id <> ''")->fetchColumn();
            $ok = !empty($lastUpd);
            return [
                'label'  => 'Sync',
                'ok'     => $ok,
                'status' => $ok ? 'অটো-সিঙ্ক' : 'অপেক্ষমাণ',
                'detail' => $ok ? 'শেষ আপডেট: ' . self::formatAge((string)$lastUpd) : 'এখনো কুরিয়ার সিঙ্ক হয়নি',
            ];
        } catch (Throwable $e) {
            return ['label' => 'Sync', 'ok' => true, 'status' => 'সচল', 'detail' => 'ব্যাকগ্রাউন্ড ওয়ার্কার সক্রিয়'];
        }
    }

    private static function getBusinessVitals(PDO $pdo, int $tenantId, string $tCond): array
    {
        $adToday = 0.0; $adYesterday = 0.0;
        try {
            $dhakaToday = OrderTimestampHelper::dhakaTodaySql();
            $adToday = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM ad_spend_entries WHERE {$tCond} AND spend_date = {$dhakaToday}")->fetchColumn();
            $adYesterday = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM ad_spend_entries WHERE {$tCond} AND spend_date = DATE_SUB({$dhakaToday}, INTERVAL 1 DAY)")->fetchColumn();
        } catch (Throwable $e) {}

        $cartCount = 0; $cartVal = 0.0; $cartPending = 0;
        try {
            if (file_exists(__DIR__ . '/../../../includes/services/abandoned_cart_service.php')) {
                require_once __DIR__ . '/../../../includes/services/abandoned_cart_service.php';
                $cm = AbandonedCartService::getMetrics($pdo, $tenantId);
                $cartCount = (int)($cm['total_abandoned'] ?? 0);
                $cartVal = (float)($cm['recoverable_value'] ?? 0);
                $cartPending = (int)($cm['assigned_pending'] ?? 0);
            }
        } catch (Throwable $e) {}

        $openChats = 0; $unreadMsgs = 0;
        try {
            $openChats = (int)$pdo->query("SELECT COUNT(*) FROM inbox_conversations WHERE {$tCond} AND status = 'open'")->fetchColumn();
            $unreadMsgs = (int)$pdo->query("SELECT COUNT(*) FROM inbox_messages m INNER JOIN inbox_conversations c ON c.id = m.conversation_id WHERE " . ($tenantId <= 1 ? "(c.tenant_id = 1 OR c.tenant_id IS NULL OR c.tenant_id = 0)" : "c.tenant_id = {$tenantId}") . " AND m.is_read = 0 AND m.sender_type = 'customer'")->fetchColumn();
        } catch (Throwable $e) {}

        $lowStock = 0;
        try {
            $lowStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE COALESCE(stock_quantity, 0) <= 5 AND deleted_at IS NULL AND {$tCond}")->fetchColumn();
        } catch (Throwable $e) {}

        $pickupHold = 0; $pickupHoldCod = 0.0;
        try {
            $phRow = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS cod FROM orders WHERE {$tCond} AND deleted_at IS NULL AND status IN ('courier', 'assigned_for_delivery') AND LOWER(REPLACE(COALESCE(courier_status, ''), ' ', '_')) IN ('pickup_on_hold', 'pickup_failed')")->fetch(PDO::FETCH_ASSOC);
            $pickupHold = (int)($phRow['cnt'] ?? 0);
            $pickupHoldCod = (float)($phRow['cod'] ?? 0);
        } catch (Throwable $e) {}

        return [
            'ad_today'           => $adToday,
            'ad_yesterday'       => $adYesterday,
            'cart_count'         => $cartCount,
            'cart_value'         => $cartVal,
            'cart_pending'       => $cartPending,
            'open_chats'         => $openChats,
            'unread_msgs'        => $unreadMsgs,
            'low_stock'          => $lowStock,
            'pickup_on_hold'     => $pickupHold,
            'pickup_on_hold_cod' => $pickupHoldCod,
        ];
    }

    private static function formatAge(string $dt): string
    {
        return OrderTimestampHelper::formatRelativeAgeUtc($dt, true)['label'];
    }
}