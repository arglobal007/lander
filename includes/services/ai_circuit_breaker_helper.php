<?php
declare(strict_types=1);

/**
 * AiCircuitBreakerHelper - Adaptive Health & Auto-Healing Recovery Tracker
 * Strict Rule 3 Compliant (< 70 lines).
 */

class AiCircuitBreakerHelper
{
    private static function getPath(): string
    {
        $dir = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 2);
        return $dir . '/storage/cache/ai_circuit_breaker.json';
    }

    public static function getState(): array
    {
        $file = self::getPath();
        if (file_exists($file)) {
            $data = json_decode((string)@file_get_contents($file), true);
            if (is_array($data)) {
                return $data;
            }
        }
        return ['status' => 'healthy', 'cooldown_until' => 0, 'reason' => ''];
    }

    public static function trip(string $reason, int $cooldownSec = 120): void
    {
        $file = self::getPath();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $data = [
            'status'         => 'cooldown',
            'cooldown_until' => time() + $cooldownSec,
            'reason'         => $reason,
            'tripped_at'     => date('Y-m-d H:i:s'),
        ];
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    public static function reset(): void
    {
        $file = self::getPath();
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
