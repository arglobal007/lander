<?php
declare(strict_types=1);

/**
 * Pathao Endpoint Operations Helper
 * Handles store listings, geo-hierarchy lookups, and consignment lifecycle queries.
 * Extracted from Pathao.php (Global Rule 3: < 60 lines).
 */
class PathaoEndpointHelper {
    public static function get_stores(callable $req, string $baseUrl, string $token): array {
        return $req($baseUrl . '/stores', [], $token, 'GET');
    }

    public static function get_cities(callable $req, string $baseUrl, string $token): array {
        return $req($baseUrl . '/city-list', [], $token, 'GET');
    }

    public static function get_zones(callable $req, string $baseUrl, string $token, int $cityId): array {
        return $req($baseUrl . "/cities/{$cityId}/zone-list", [], $token, 'GET');
    }

    public static function get_order_status(callable $req, string $baseUrl, string $token, string $consignmentId): array {
        return $req($baseUrl . "/orders/{$consignmentId}/info", [], $token, 'GET');
    }

    public static function cancel_order(callable $req, string $baseUrl, string $token, string $consignmentId): array {
        return $req($baseUrl . "/orders/{$consignmentId}/cancel", [], $token, 'PUT');
    }
}
