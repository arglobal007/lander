<?php
declare(strict_types=1);

/**
 * GitOps Manifest Sync Helper
 * Shared atomic synchronizer from staging (_git_sync) to live document root.
 * Reads allowlisted relative paths from system/sync_manifest.json and never touches .env/storage.
 */
final class GitopsManifestSyncHelper
{
    public static function detectStageRoot(string $liveRoot): ?string
    {
        $candidates = [
            $liveRoot . '/_git_sync',
            dirname($liveRoot) . '/_git_sync',
        ];
        foreach ($candidates as $dir) {
            if (is_dir($dir) && is_file($dir . '/system/sync_manifest.json')) {
                return $dir;
            }
        }
        return null;
    }

    /**
     * @return array<int, string>
     */
    public static function loadManifest(string $stageRoot): array
    {
        $path = $stageRoot . '/system/sync_manifest.json';
        if (!is_file($path)) {
            return [];
        }
        $items = json_decode((string) file_get_contents($path), true);
        if (!is_array($items)) {
            return [];
        }
        return array_values(array_filter($items, static function ($rel): bool {
            if (!is_string($rel) || $rel === '' || str_contains($rel, '..') || $rel[0] === '/') {
                return false;
            }
            if (preg_match('#^(\.env|storage/|logs/|uploads/|backups?/|vendor/|\.htaccess$)#i', $rel)) {
                return false;
            }
            return true;
        }));
    }

    /**
     * @return array{synced: array<int, string>, unchanged: array<int, string>, missing: array<int, string>, failed: array<int, string>}
     */
    public static function syncFromStage(string $stageRoot, string $liveRoot): array
    {
        $result = ['synced' => [], 'unchanged' => [], 'missing' => [], 'failed' => []];
        if (realpath($stageRoot) === realpath($liveRoot)) {
            return $result;
        }
        $manifest = self::loadManifest($stageRoot);
        if (empty($manifest)) {
            return $result;
        }

        $canExec = function_exists('exec');
        foreach ($manifest as $rel) {
            $src = $stageRoot . '/' . $rel;
            if ($canExec && is_file($src) && str_ends_with($rel, '.php')) {
                $out = [];
                $rc = 0;
                @exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($src) . ' 2>&1', $out, $rc);
                if ($rc !== 0) {
                    $result['failed'][] = $rel . ': ' . implode(' ', $out);
                    return $result;
                }
            }
        }

        foreach ($manifest as $rel) {
            $src = $stageRoot . '/' . $rel;
            $dst = $liveRoot . '/' . $rel;
            if (!is_file($src)) {
                $result['missing'][] = $rel;
                continue;
            }
            $srcHash = (string) @hash_file('sha256', $src);
            $dstHash = is_file($dst) ? (string) @hash_file('sha256', $dst) : '';
            if ($srcHash !== '' && $srcHash === $dstHash) {
                $result['unchanged'][] = $rel;
                continue;
            }
            $dstDir = dirname($dst);
            if (!is_dir($dstDir) && !@mkdir($dstDir, 0755, true) && !is_dir($dstDir)) {
                $result['failed'][] = $rel . ': mkdir failed';
                continue;
            }
            $tmp = $dst . '.sync_tmp';
            if (!@copy($src, $tmp) || !@rename($tmp, $dst)) {
                @unlink($tmp);
                $result['failed'][] = $rel . ': write failed';
                continue;
            }
            $result['synced'][] = $rel;
        }
        return $result;
    }
}
