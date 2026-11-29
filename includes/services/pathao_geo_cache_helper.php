<?php
declare(strict_types=1);

/**
 * Pathao Geolocation Cache & Zone Matcher Helper
 * Handles persistent cache read/writes and fuzzy Bengali/transliterated zone matching.
 * FAANG Modular Rule 3 Compliant (< 115 lines).
 * 
 * @version 2.0.0
 */
class PathaoGeoCacheHelper
{
    public static function matchZone(array $zones, string $thana, string $fullAddress): ?array
    {
        if (empty($zones)) return null;

        $norm = static function (string $s): string {
            $s = str_replace(['য়', 'ড়', 'ঢ়', 'িয়', 'উপজেলা', 'থানা'], ['য়', 'ড়', 'ঢ়', 'িয়', '', ''], $s);
            $s = preg_replace('/[^a-zA-Z0-9\x{0980}-\x{09FF}\s]/u', ' ', $s);
            return mb_strtolower(trim($s), 'UTF-8');
        };

        $cleanThana = $norm($thana);
        $cleanAddress = $norm($fullAddress);

        $translit = static function (string $s): string {
            $map = [
                'অ'=>'o','আ'=>'a','ই'=>'i','ঈ'=>'i','উ'=>'u','ঊ'=>'u','ঋ'=>'ri','এ'=>'e','ঐ'=>'oi','ও'=>'o','ঔ'=>'ou',
                'ক'=>'k','খ'=>'kh','গ'=>'g','ঘ'=>'gh','ঙ'=>'ng','চ'=>'ch','ছ'=>'chh','জ'=>'j','ঝ'=>'jh','ঞ'=>'n',
                'ট'=>'t','ঠ'=>'th','ড'=>'d','ঢ'=>'dh','ণ'=>'n','ত'=>'t','থ'=>'th','দ'=>'d','ধ'=>'dh','ন'=>'n',
                'প'=>'p','ফ'=>'f','ব'=>'b','ভ'=>'bh','ম'=>'m','য'=>'j','র'=>'r','ল'=>'l','শ'=>'sh','ষ'=>'sh',
                'স'=>'s','হ'=>'h','ড়'=>'r','ড়'=>'r','ঢ়'=>'rh','ঢ়'=>'rh','য়'=>'y','য়'=>'y','ৎ'=>'t','ং'=>'ng',
                'া'=>'a','ি'=>'i','ী'=>'i','ু'=>'u','ূ'=>'u','ৃ'=>'ri','ে'=>'e','ৈ'=>'oi','ো'=>'o','ৌ'=>'au','্'=>''
            ];
            return strtolower(preg_replace('/[^a-z0-9]/', '', strtr($s, $map)));
        };

        $tTranslit = $translit($cleanThana);

        // 0. Hardcoded Critical Hub Overrides from 100% Zero-Defect Automation Spec
        if (preg_match('/(?:mathbaria|মঠবাড়িয়া|মঠবাড়ীয়া)/iu', $fullAddress)) {
            foreach ($zones as $z) { if ((int)$z['zone_id'] === 907 || stripos($z['zone_name'], 'mathbaria') !== false) return $z; }
        }
        if (preg_match('/(?:মিরপুর|mirpur)/iu', $fullAddress)) {
            foreach ($zones as $z) { if ((int)$z['zone_id'] === 14 || stripos($z['zone_name'], 'mirpur') !== false) return $z; }
        }

        // 1. Direct Thana Match against zone_name
        if ($cleanThana !== '' && $cleanThana !== 'সদর' && $cleanThana !== 'sadar') {
            foreach ($zones as $z) {
                $zName = $norm($z['zone_name']);
                $zClean = strtolower(preg_replace('/[^a-z0-9]/', '', $z['zone_name']));
                if ($zName === $cleanThana || mb_strpos($zName, $cleanThana) !== false || mb_strpos($cleanThana, $zName) !== false) {
                    return $z;
                }
                if ($tTranslit !== '' && strlen($tTranslit) >= 3 && strlen($zClean) >= 3 && (str_contains($zClean, $tTranslit) || str_contains($tTranslit, $zClean))) {
                    return $z;
                }
                if ($tTranslit !== '' && strlen($tTranslit) >= 4 && strlen($zClean) >= 4) {
                    $sT = str_replace(['sh', 'kh', 'gh', 'bh', 'ch', 'jh', 'a', 'o', 'e', 'i', 'u'], ['s', 'k', 'g', 'b', 'c', 'j', '', '', '', '', ''], $tTranslit);
                    $sZ = str_replace(['sh', 'kh', 'gh', 'bh', 'ch', 'jh', 'a', 'o', 'e', 'i', 'u'], ['s', 'k', 'g', 'b', 'c', 'j', '', '', '', '', ''], $zClean);
                    if ($sT === $sZ || levenshtein($tTranslit, $zClean) <= 2 || levenshtein($sT, $sZ) <= 1) {
                        return $z;
                    }
                }
            }
        }

        // 2. Full address keyword matching against all zones
        $addrTranslit = $translit($cleanAddress);
        $bestMatch = null;
        $maxLen = 0;
        foreach ($zones as $z) {
            $zNorm = $norm($z['zone_name']);
            $zClean = strtolower(preg_replace('/[^a-z0-9]/', '', $z['zone_name']));
            if (strlen($zClean) >= 3) {
                if (($zNorm !== '' && mb_strpos($cleanAddress, $zNorm) !== false) || str_contains($addrTranslit, $zClean)) {
                    if (strlen($zClean) > $maxLen) {
                        $maxLen = strlen($zClean);
                        $bestMatch = $z;
                    }
                }
            }
        }
        if ($bestMatch !== null) return $bestMatch;

        // 3. District Sadar Fallback
        foreach ($zones as $z) {
            $zName = mb_strtolower($z['zone_name'], 'UTF-8');
            if (str_contains($zName, 'sadar') || str_contains($zName, 'সদর')) return $z;
        }

        // 4. Fallback to first zone
        return $zones[0] ?? null;
    }

    public static function loadCache(string $path): array
    {
        if (file_exists($path)) {
            $content = file_get_contents($path);
            $decoded = json_decode((string)$content, true);
            if (is_array($decoded)) return $decoded;
        }
        return [];
    }

    public static function saveCache(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
