<?php
declare(strict_types=1);

/**
 * Enterprise Pathao Geolocation & Deterministic Zone Mapping Service
 * Automatically resolves BD 64 Districts, Thanas, and Addresses to Pathao City & Zone IDs.
 * Features persistent local JSON caching and Sadar fallbacks (< 230 lines, Rule 3 compliant).
 */

require_once __DIR__ . '/../helpers/bd_locations_helper.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/pathao_geo_cache_helper.php';

class PathaoGeoService
{
    private static ?array $fileCache = null;
    private static string $cachePath = __DIR__ . '/../../storage/pathao_zones_cache.json';

    public static function resolve(string $shippingAddress, ?string $district = '', ?string $thana = ''): array
    {
        $rawCombined = trim($shippingAddress . ' ' . ($district ?? '') . ' ' . ($thana ?? ''));
        $loc = resolve_bd_location($rawCombined);

        $resolvedDistrict = !empty($loc['district']) ? $loc['district'] : (!empty($district) ? trim($district) : 'ঢাকা');
        $resolvedThana = (!empty($loc['thana']) && $loc['thana'] !== 'সদর') ? $loc['thana'] : (!empty($thana) ? trim($thana) : 'সদর');

        $cityId = self::resolveCityId($resolvedDistrict, $loc['district'] ?: '');
        if ($cityId <= 0) {
            $cityId = 1;
        }

        $zones = self::getZonesForCity($cityId);
        $matchedZone = self::matchZone($zones, $resolvedThana, $rawCombined);

        return [
            'city_id'   => $cityId,
            'zone_id'   => $matchedZone['zone_id'] ?? 1,
            'city_name' => $resolvedDistrict,
            'zone_name' => $matchedZone['zone_name'] ?? 'Sadar',
            'thana'     => $resolvedThana
        ];
    }

    public static function resolveCityId(string $name, string $fallback = ''): int
    {
        $norm = static function (string $s): string {
            return str_replace(['য়', 'ড়', 'ঢ়', 'িয়', 'উপজেলা', 'থানা', 'জেলা'], ['য়', 'ড়', 'ঢ়', 'িয়', '', '', ''], mb_strtolower(trim($s), 'UTF-8'));
        };
        $clean = $norm($name);
        $map = bd_district_to_pathao_city_map();
        foreach ($map as $k => $id) {
            $normK = $norm($k);
            if ($clean !== '' && ($clean === $normK || mb_strpos($clean, $normK) !== false || mb_strpos($normK, $clean) !== false)) {
                return $id;
            }
        }
        if ($fallback !== '') {
            $cleanFb = $norm($fallback);
            foreach ($map as $k => $id) {
                $normK = $norm($k);
                if ($cleanFb !== '' && ($cleanFb === $normK || mb_strpos($cleanFb, $normK) !== false || mb_strpos($normK, $cleanFb) !== false)) {
                    return $id;
                }
            }
        }
        return 1;
    }

    public static function getZonesForCity(int $cityId): array
    {
        if ($cityId <= 0) {
            return [];
        }

        self::loadFileCache();
        if (isset(self::$fileCache[(string)$cityId])) {
            return self::$fileCache[(string)$cityId];
        }

        try {
            $resp = PathaoCourier::get_zones($cityId);
            $rawList = $resp['data']['data'] ?? ($resp['data'] ?? []);
            $cleaned = [];
            if (is_array($rawList)) {
                foreach ($rawList as $z) {
                    if (!empty($z['zone_id']) && !empty($z['zone_name'])) {
                        $cleaned[] = [
                            'zone_id'   => (int)$z['zone_id'],
                            'zone_name' => trim((string)$z['zone_name'])
                        ];
                    }
                }
            }

            if (!empty($cleaned)) {
                self::$fileCache[(string)$cityId] = $cleaned;
                self::saveFileCache();
                return $cleaned;
            }
        } catch (Throwable $e) {
            error_log('[PathaoGeoService] Error fetching zones for city ' . $cityId . ': ' . $e->getMessage());
        }

        return self::$fileCache[(string)$cityId] ?? [];
    }

    private static function matchZone(array $zones, string $thana, string $fullAddress): ?array
    {
        return PathaoGeoCacheHelper::matchZone($zones, $thana, $fullAddress);
    }

    private static function loadFileCache(): void
    {
        if (self::$fileCache === null) {
            self::$fileCache = PathaoGeoCacheHelper::loadCache(self::$cachePath);
        }
    }

    private static function saveFileCache(): void
    {
        if (self::$fileCache !== null) {
            PathaoGeoCacheHelper::saveCache(self::$cachePath, self::$fileCache);
        }
    }
}
