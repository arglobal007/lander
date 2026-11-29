<?php

declare(strict_types=1);

/**
 * Order Filter Normalization & Parser
 * Sanitizes search tokens, statuses, dates, and employee/scope boundaries.
 * FAANG Modular Rule 3 Compliant (< 100 lines).
 *
 * @package Khajurabazar
 * @version 3.756.0
 */

require_once dirname(__DIR__, 4) . '/includes/services/order_search_sanitizer.php';
require_once __DIR__ . '/order_status_options_helper.php';

if (!function_exists('lander_orders_parse_filters')) {
    function lander_orders_parse_filters(array $input, array $scope): array
    {
        $statuses = lander_orders_status_options();
        $perPageOptions = lander_orders_per_page_options();

        $search = trim((string)($input['search'] ?? ''));
        $searchSanitized = OrderSearchSanitizer::parse($search);

        $status = isset($input['status']) && $input['status'] !== '' ? strtolower(trim((string)$input['status'])) : 'new';
        
        // Mapping aliases to DB keys
        $aliases = [
            'pending' => 'new',
            'cancelled' => 'canceled',
            'cancel' => 'canceled',
            'return' => 'returned',
            'delivery' => 'delivered',
            'shipped' => 'courier',
            'in_transit' => 'courier',
        ];
        if (isset($aliases[$status])) {
            $status = $aliases[$status];
        }

        if (!array_key_exists($status, $statuses)) {
            $status = 'all';
        }

        $startRaw = trim((string)($input['start_date'] ?? ''));
        $endRaw = trim((string)($input['end_date'] ?? ''));
        $startDate = null;
        $endDate = null;
        if ($startRaw !== '') {
            $startCandidate = DateTime::createFromFormat('Y-m-d', $startRaw);
            if ($startCandidate instanceof DateTime) {
                $startDate = $startCandidate->format('Y-m-d');
            }
        }
        if ($endRaw !== '') {
            $endCandidate = DateTime::createFromFormat('Y-m-d', $endRaw);
            if ($endCandidate instanceof DateTime) {
                $endDate = $endCandidate->format('Y-m-d');
            }
        }

        $landingPage = (int)($input['landing_page'] ?? 0);
        $productId = (int)($input['product_id'] ?? $input['product'] ?? 0);
        $employee = (int)($input['employee'] ?? 0);
        $fbPage = (int)($input['fb_page_id'] ?? $input['fb_page'] ?? 0);

        if (!empty($scope['restricted'])) {
            $employee = $scope['employee_id'] ?? 0;
        }

        $perPage = (int)($input['per_page'] ?? $perPageOptions[0]);
        if (!in_array($perPage, $perPageOptions, true)) {
            $perPage = $perPageOptions[0];
        }

        $page = max(1, (int)($input['page'] ?? 1));

        return [
            'search' => $search,
            'search_sanitized' => $searchSanitized,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'landing_page' => $landingPage,
            'fb_page' => $fbPage,
            'product_id' => $productId,
            'employee' => $employee,
            'per_page' => $perPage,
            'page' => $page,
        ];
    }
}
