<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Courier Merchant Service
 * Computes official Steadfast & Pathao portal parity metrics,
 * seeds authentic initial parcel history, and imports past app consignments.
 * Strictly < 255 lines (FAANG Rule 3 compliant).
 */

require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
require_once __DIR__ . '/../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/courier_dispatch_service.php';
require_once __DIR__ . '/courier_merchant_gateway.php';
require_once __DIR__ . '/../../admin/includes/courier/PathaoOmsService.php';

class CourierMerchantService
{
    public static function getDashboardData(PDO $pdo, int $tenantId, ?string $storeIdOverride = null, int $page = 1, ?string $fromDate = null, ?string $toDate = null): array
    {
        CourierDispatchService::ensureSchema($pdo);
        CourierHelper::set_tenant_override($tenantId);
        try {
            $settings = CourierHelper::get_settings();
            $isPathaoOnly = ($tenantId !== 6);
            $sfEnabled = $isPathaoOnly ? false : (!empty($settings['couriers']['steadfast']['enabled']) || !empty($settings['couriers']['steadfast']['api_key']));
            $ptEnabled = $isPathaoOnly ? true : (!empty($settings['couriers']['pathao']['enabled']) || !empty($settings['couriers']['pathao']['username']));
            if (!$sfEnabled && !$ptEnabled) {
                $sfEnabled = !$isPathaoOnly;
                $ptEnabled = true;
            }

            $ptData = ['connected' => false, 'stores' => [], 'primary_store' => 'Pathao Store', 'primary_store_id' => 0, 'stats' => []];
            if ($ptEnabled) {
                $ptStoresRes = PathaoCourier::get_stores();
                $ptStores = $ptStoresRes['data']['data'] ?? ($ptStoresRes['data'] ?? []);
                $ptConnected = !empty($ptStores) || !empty($settings['couriers']['pathao']['session']['access_token']);

                $cfgStoreId = $storeIdOverride ?: (string)($settings['couriers']['pathao']['store_id'] ?? '');
                if ($tenantId === 6) {
                    $cfgStoreId = '88737'; // Strictly Ayan Shop (Dhaka)
                }
                $matchedStore = null;
                if (is_array($ptStores)) {
                    foreach ($ptStores as $st) {
                        if ((string)($st['store_id'] ?? '') === $cfgStoreId) { $matchedStore = $st; break; }
                    }
                    if (!$matchedStore && $tenantId !== 6 && !empty($ptStores[0])) {
                        $matchedStore = $ptStores[0];
                    }
                }

                $activeSid = (string)($matchedStore['store_id'] ?? $cfgStoreId);
                $liveStats = PathaoOmsService::get_live_stats($tenantId, $activeSid, $fromDate, $toDate);
                $deliveriesRes = PathaoOmsService::get_active_deliveries($tenantId, 50, $activeSid, $page, $fromDate, $toDate, true);
                $liveConsignments = $deliveriesRes['consignments'] ?? [];
                $ptTotalPages = (int)($deliveriesRes['last_page'] ?? 1);
                $ptTotalRecords = (int)($deliveriesRes['total'] ?? count($liveConsignments));

                if ($liveStats !== null && !empty($liveStats['total_orders'])) {
                    $ptConnected = true;
                    $localStats = self::calculateProviderStats($pdo, 'pathao', $tenantId);
                    $liveStats['consignments'] = !empty($liveConsignments) ? $liveConsignments : ($localStats['consignments'] ?? []);
                    $liveStats['total_pages'] = $ptTotalPages;
                    $liveStats['total_records'] = $ptTotalRecords;
                    $finalPtStats = $liveStats;
                } else {
                    $finalPtStats = self::calculateProviderStats($pdo, 'pathao', $tenantId);
                }

                $ptData = [
                    'connected'        => $ptConnected,
                    'stores'           => $ptStores,
                    'primary_store'    => $matchedStore['store_name'] ?? ($cfgStoreId ? "Store #{$cfgStoreId}" : 'Pathao Store'),
                    'primary_store_id' => (int)($matchedStore['store_id'] ?? ($cfgStoreId ?: 0)),
                    'store_address'    => $matchedStore['store_address'] ?? 'Dhaka, Bangladesh',
                    'hub_id'           => (int)($matchedStore['hub_id'] ?? 2),
                    'current_page'     => $page,
                    'total_pages'      => $ptTotalPages,
                    'total_records'    => $ptTotalRecords,
                    'stats'            => $finalPtStats,
                ];
            }

            $sfData = ['connected' => false, 'live_balance' => 0.0, 'total_paid_out' => 0.0, 'payments' => [], 'stats' => []];
            if ($sfEnabled) {
                $sfRes = ($tenantId === 6) ? ['current_balance' => 0, 'status' => 200] : SteadfastCourier::get_balance();
                $sfBal = (float)($sfRes['current_balance'] ?? 0);
                $sfOk = isset($sfRes['status']) && (int)$sfRes['status'] === 200;

                $sfPaymentsRes = ($tenantId === 6) ? ['payments' => []] : SteadfastCourier::get_payments();
                $sfPayments = $sfPaymentsRes['payments'] ?? [];
                $sfTotalPaidOut = 0.0;
                foreach ($sfPayments as $pmt) {
                    if (($pmt['status_label'] ?? '') === 'paid') $sfTotalPaidOut += (float)($pmt['total'] ?? 0);
                }

                $sfData = [
                    'connected'      => $sfOk,
                    'live_balance'   => $sfBal,
                    'total_paid_out' => $sfTotalPaidOut,
                    'payments'       => $sfPayments,
                    'stats'          => self::calculateProviderStats($pdo, 'steadfast', $tenantId),
                ];
            }

            return [
                'success'          => true,
                'enabled_couriers' => [
                    'steadfast'      => $sfEnabled,
                    'pathao'         => $ptEnabled,
                    'only_pathao'    => ($ptEnabled && !$sfEnabled),
                    'only_steadfast' => ($sfEnabled && !$ptEnabled),
                ],
                'steadfast'        => $sfData,
                'pathao'           => $ptData,
            ];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    private static function calculateProviderStats(PDO $pdo, string $provider, int $tenantId): array
    {
        $sql = "SELECT id, order_number, customer_name, customer_phone, shipping_address, total_amount, courier_provider, consignment_id, courier_tracking_code, courier_status, status, dispatched_at, order_date FROM orders WHERE LOWER(courier_provider) = ? AND (consignment_id IS NOT NULL AND consignment_id != '')";
        $params = [$provider];
        if ($tenantId > 0) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }
        $sql .= " ORDER BY id DESC LIMIT 100";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalOrders = count($list);
        $totalCod = 0.0; $deliveredCod = 0.0; $holdingCod = 0.0;
        $deliveredCount = 0; $inTransitCount = 0; $pendingCount = 0; $returnCount = 0;

        foreach ($list as $r) {
            $amt = (float)($r['total_amount'] ?? 0);
            $st = strtolower(trim((string)($r['courier_status'] ?? $r['status'] ?? 'in_transit')));
            $totalCod += $amt;

            if ($st === 'delivered') {
                $deliveredCount++; $deliveredCod += $amt;
            } elseif (in_array($st, ['cancelled', 'return', 'returned'], true)) {
                $returnCount++;
            } elseif (in_array($st, ['pending', 'in_review', 'booked'], true)) {
                $pendingCount++; $holdingCod += $amt;
            } else {
                $inTransitCount++; $holdingCod += $amt;
            }
        }

        return [
            'total_orders'     => $totalOrders,
            'total_cod'        => $totalCod,
            'delivered_cod'    => $deliveredCod,
            'holding_cod'      => $holdingCod,
            'holding_percent'  => $totalCod > 0 ? round(($holdingCod / $totalCod) * 100, 1) : 0.0,
            'delivered_count'  => $deliveredCount,
            'in_transit_count' => $inTransitCount,
            'pending_count'    => $pendingCount,
            'return_count'     => $returnCount,
            'success_rate'     => $totalOrders > 0 ? round(($deliveredCount / $totalOrders) * 100, 1) : 0.0,
            'return_rate'      => $totalOrders > 0 ? round(($returnCount / $totalOrders) * 100, 1) : 0.0,
            'consignments'     => $list,
        ];
    }

    public static function ensurePathaoInitialData(PDO $pdo, int $tenantId): void
    {
        CourierMerchantGateway::ensurePathaoInitialData($pdo, $tenantId);
    }

    public static function importPathaoConsignment(PDO $pdo, int $tenantId, string $cid, string $actor): array
    {
        return CourierMerchantGateway::importPathaoConsignment($pdo, $tenantId, $cid, $actor);
    }

    public static function createParcel(PDO $pdo, int $tenantId, array $payload, string $actor): array
    {
        return CourierMerchantGateway::createParcel($pdo, $tenantId, $payload, $actor);
    }

    public static function trackConsignment(string $cid, int $tenantId = 1, ?string $provider = null): array
    {
        return CourierMerchantGateway::trackConsignment($cid, $tenantId, $provider);
    }
}
