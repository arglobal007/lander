<?php
declare(strict_types=1);

/**
 * Pathao Store Catalog Helper
 * Fetches and caches active Pathao pickup stores for Single & Bulk Entry selectors.
 * Strictly < 50 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/fast_transient_cache.php';

class PathaoStoreCatalogHelper
{
    public static function getActiveStores(int $tenantId = 1): array
    {
        $tid = $tenantId > 0 ? $tenantId : 1;
        return FastTransientCache::remember("pathao_store_catalog_t{$tid}", 300, static function () use ($tid): array {
            $chFile = __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
            $ptFile = __DIR__ . '/../../admin/includes/courier/Pathao.php';
            if (!file_exists($chFile) || !file_exists($ptFile)) {
                return [];
            }
            require_once $chFile;
            require_once $ptFile;

            $out = [];
            CourierHelper::set_tenant_override($tid);
            try {
                $res = PathaoCourier::get_stores();
                $list = $res['data']['data'] ?? ($res['data'] ?? []);
                if (is_array($list)) {
                    foreach ($list as $s) {
                        $sid = (int)($s['store_id'] ?? 0);
                        if ($sid <= 0) continue;
                        $out[] = [
                            'store_id'         => $sid,
                            'store_name'       => trim((string)($s['store_name'] ?? ('Store #' . $sid))),
                            'is_default_store' => !empty($s['is_default_store']),
                        ];
                    }
                }
            } catch (Throwable) {
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            return $out;
        });
    }
}
