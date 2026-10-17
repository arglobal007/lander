<?php
declare(strict_types=1);

/**
 * Fast Transient Micro-Cache Service
 * FAANG-Grade Sub-Millisecond In-Memory & File Transient Cache.
 * Provides micro-caching for expensive aggregations (KPIs, Employee Desks, Dashboard Stats).
 * Multi-Tenant Isolated & Strictly < 160 lines (Rule 3).
 * 
 * @package Khajurabazar
 * @version 1.0.0
 */
final class FastTransientCache
{
    private static array $requestMemory = [];
    private static ?string $cacheDir = null;

    private static function getCacheDir(): string
    {
        if (self::$cacheDir !== null) {
            return self::$cacheDir;
        }
        $dir = dirname(__DIR__, 2) . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        self::$cacheDir = $dir;
        return self::$cacheDir;
    }

    /**
     * Retrieve or compute cached data with short TTL.
     *
     * @param string   $key        Unique cache key (e.g. kpi_tenant_2)
     * @param int      $ttlSeconds Time to live in seconds (e.g. 15-30s)
     * @param callable $callback   Expensive calculation callback
     * @return mixed
     */
    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $now = time();
        $safeKey = preg_replace('/[^A-Za-z0-9_\-]/', '_', $key);

        // 1. Process Memory Hit (0.0001ms)
        if (isset(self::$requestMemory[$safeKey])) {
            $item = self::$requestMemory[$safeKey];
            if ($item['exp'] > $now) {
                return $item['val'];
            }
        }

        // 2. APCu Shared Memory Hit (0.05ms)
        if (function_exists('apcu_fetch')) {
            $success = false;
            $apcVal = apcu_fetch("kb_cache_{$safeKey}", $success);
            if ($success && is_array($apcVal) && isset($apcVal['exp']) && $apcVal['exp'] > $now) {
                self::$requestMemory[$safeKey] = $apcVal;
                return $apcVal['val'];
            }
        }

        // 3. Fast File Transient Hit (0.2ms)
        $filePath = self::getCacheDir() . "/{$safeKey}.json";
        if (file_exists($filePath)) {
            $raw = @file_get_contents($filePath);
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['exp']) && $decoded['exp'] > $now) {
                    $val = $decoded['val'] ?? null;
                    self::$requestMemory[$safeKey] = ['val' => $val, 'exp' => $decoded['exp']];
                    return $val;
                }
            }
        }

        // 4. Compute Fresh Data
        $computed = $callback();
        $payload = ['val' => $computed, 'exp' => $now + max(1, $ttlSeconds)];

        // Save to Process Memory
        self::$requestMemory[$safeKey] = $payload;

        // Save to APCu
        if (function_exists('apcu_store')) {
            @apcu_store("kb_cache_{$safeKey}", $payload, $ttlSeconds);
        }

        // Save to File Transient
        @file_put_contents($filePath, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

        return $computed;
    }

    /**
     * Invalidate a specific cache key.
     */
    public static function forget(string $key): void
    {
        $safeKey = preg_replace('/[^A-Za-z0-9_\-]/', '_', $key);
        unset(self::$requestMemory[$safeKey]);

        if (function_exists('apcu_delete')) {
            @apcu_delete("kb_cache_{$safeKey}");
        }

        $filePath = self::getCacheDir() . "/{$safeKey}.json";
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    /**
     * Invalidate all cache keys belonging to a specific tenant.
     * E.g. FastTransientCache::forgetTenant(2);
     */
    public static function forgetTenant(int $tenantId): void
    {
        $dir = self::getCacheDir();
        $pattern = "*_t{$tenantId}*.json";
        $files = glob("{$dir}/{$pattern}") ?: [];
        foreach ($files as $f) {
            @unlink($f);
        }

        // Also check "tenant_{$tenantId}"
        $pattern2 = "*tenant_{$tenantId}*.json";
        $files2 = glob("{$dir}/{$pattern2}") ?: [];
        foreach ($files2 as $f) {
            @unlink($f);
        }

        // Clear process memory matching tenant
        foreach (array_keys(self::$requestMemory) as $k) {
            if (str_contains($k, "_t{$tenantId}") || str_contains($k, "tenant_{$tenantId}")) {
                unset(self::$requestMemory[$k]);
            }
        }
    }
}
