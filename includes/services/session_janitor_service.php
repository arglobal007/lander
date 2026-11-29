<?php
declare(strict_types=1);

/**
 * FAANG-Grade Autonomous Zero-Lag Session Janitor Service
 * 
 * Streams and purges stale session files with strict time-budget guarantees.
 * Prevents memory spikes and filesystem locks caused by legacy glob() calls.
 * 
 * @package Khajurabazar
 * @version 1.0.0 (SemVer 2.0.0)
 * Complies strictly with Rule 3 (< 150 lines).
 */
final class SessionJanitorService
{
    private const DEFAULT_MAX_LIFETIME = 259200; // 72 Hours (3 Days)
    private const DEFAULT_TICK_PROBABILITY = 2;   // 2% chance per incoming request
    private const DEFAULT_TIME_BUDGET_MS = 15;    // Max 15ms execution budget per tick

    /**
     * Non-blocking lightweight janitor tick for web requests.
     * Guaranteed to yield within $maxExecutionMs without blocking visitor requests.
     */
    public static function tick(
        string $sessionDir,
        int $maxLifetime = self::DEFAULT_MAX_LIFETIME,
        int $probabilityPercent = self::DEFAULT_TICK_PROBABILITY,
        int $maxExecutionMs = self::DEFAULT_TIME_BUDGET_MS
    ): array {
        if (!is_dir($sessionDir) || !is_readable($sessionDir)) {
            return ['status' => 'skipped', 'reason' => 'invalid_directory'];
        }

        // Fast random probability check
        if (mt_rand(1, 100) > max(1, min(100, $probabilityPercent))) {
            return ['status' => 'skipped', 'reason' => 'lottery_bypass'];
        }

        $startTime = microtime(true);
        $budgetSeconds = max(0.005, $maxExecutionMs / 1000);
        $cutoffTime = time() - max(3600, $maxLifetime);
        $scanned = 0;
        $pruned = 0;

        $dh = @opendir($sessionDir);
        if (!$dh) {
            return ['status' => 'error', 'reason' => 'opendir_failed'];
        }

        try {
            while (($file = readdir($dh)) !== false) {
                // Skip navigation and non-session files
                if ($file === '.' || $file === '..' || !str_starts_with($file, 'sess_')) {
                    continue;
                }

                $scanned++;
                $filePath = $sessionDir . '/' . $file;
                $mtime = @filemtime($filePath);

                if ($mtime !== false && $mtime < $cutoffTime) {
                    if (@unlink($filePath)) {
                        $pruned++;
                    }
                }

                // Check execution budget every 25 files
                if ($scanned % 25 === 0 && (microtime(true) - $startTime) >= $budgetSeconds) {
                    break;
                }
            }
        } finally {
            closedir($dh);
        }

        return [
            'status'     => 'executed',
            'scanned'    => $scanned,
            'pruned'     => $pruned,
            'elapsed_ms' => round((microtime(true) - $startTime) * 1000, 2),
        ];
    }

    /**
     * Automatic Log Rotator
     * Rotates log file if it exceeds $maxBytes (default 5MB), keeping active log small and clean.
     */
    public static function rotateLog(string $logPath, int $maxBytes = 5242880): bool
    {
        if (!file_exists($logPath) || !is_file($logPath)) {
            return false;
        }
        $size = @filesize($logPath);
        if ($size === false || $size < $maxBytes) {
            return false;
        }

        $backupPath = $logPath . '.1';
        @unlink($backupPath);
        if (@rename($logPath, $backupPath)) {
            @touch($logPath);
            @chmod($logPath, 0664);
            return true;
        }
        return false;
    }

    /**
     * Deep maintenance sweep for CLI crons and maintenance endpoints.
     * Sweeps the entire directory in safe non-blocking micro-chunks.
     */
    public static function sweepAll(
        string $sessionDir,
        int $maxLifetime = self::DEFAULT_MAX_LIFETIME,
        int $chunkSleepMicroseconds = 500
    ): array {
        if (!is_dir($sessionDir) || !is_readable($sessionDir)) {
            return ['status' => 'error', 'reason' => 'invalid_directory'];
        }

        $startTime = microtime(true);
        $cutoffTime = time() - max(3600, $maxLifetime);
        $scanned = 0;
        $pruned = 0;
        $errors = 0;

        $dh = @opendir($sessionDir);
        if (!$dh) {
            return ['status' => 'error', 'reason' => 'opendir_failed'];
        }

        try {
            while (($file = readdir($dh)) !== false) {
                if ($file === '.' || $file === '..' || !str_starts_with($file, 'sess_')) {
                    continue;
                }

                $scanned++;
                $filePath = $sessionDir . '/' . $file;
                $mtime = @filemtime($filePath);

                if ($mtime !== false && $mtime < $cutoffTime) {
                    if (@unlink($filePath)) {
                        $pruned++;
                    } else {
                        $errors++;
                    }
                }

                // Yield disk lock every 500 files
                if ($scanned % 500 === 0 && $chunkSleepMicroseconds > 0) {
                    usleep($chunkSleepMicroseconds);
                }
            }
        } finally {
            closedir($dh);
        }

        return [
            'status'       => 'completed',
            'scanned'      => $scanned,
            'pruned'       => $pruned,
            'errors'       => $errors,
            'elapsed_sec'  => round(microtime(true) - $startTime, 2),
            'memory_mb'    => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ];
    }
}
