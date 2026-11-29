<?php
declare(strict_types=1);

/**
 * CentralAiGatewayService - Master Platform AI Resilience & Auto-Failover Gateway
 * Provides zero-downtime AI cascade with Adaptive Circuit Breaker & Auto-Healing Recovery.
 * 
 * @version 1.1.0 (SemVer 2.0.0)
 * Strict Rule 3 Compliant: < 260 lines (FAANG Safe Buffer)
 */

require_once __DIR__ . '/platform_settings_service.php';
require_once __DIR__ . '/ai_circuit_breaker_helper.php';

class CentralAiGatewayService
{
    private static ?array $cachedConfig = null;

    public static function getConfig(?PDO $pdo = null): array
    {
        if (self::$cachedConfig !== null) {
            return self::$cachedConfig;
        }

        if (!defined('BABY_KATHA_ENV_LOADED') && file_exists(__DIR__ . '/../helpers/env_loader_helper.php')) {
            require_once __DIR__ . '/../helpers/env_loader_helper.php';
            if (function_exists('baby_katha_bootstrap_env')) {
                baby_katha_bootstrap_env();
            }
        }

        $pdo = $pdo ?? (function_exists('baby_katha_db') ? baby_katha_db() : null);
        $dbSettings = $pdo ? PlatformSettingsService::getAll($pdo) : [];

        $geminiKeys = [];
        $rawGeminiPool = trim((string)($dbSettings['ai_gemini_keys_pool'] ?? ''));
        if ($rawGeminiPool !== '') {
            $splits = preg_split('/[\r\n,;]+/', $rawGeminiPool);
            foreach ($splits as $k) {
                $k = trim($k);
                if ($k !== '' && !in_array($k, $geminiKeys, true)) {
                    $geminiKeys[] = $k;
                }
            }
        }
        $envGemini = trim((string)($_ENV['GEMINI_API_KEY'] ?? (getenv('GEMINI_API_KEY') ?: '')));
        if ($envGemini !== '' && !in_array($envGemini, $geminiKeys, true)) {
            $geminiKeys[] = $envGemini;
        }

        $openaiKey = trim((string)($dbSettings['ai_openai_key'] ?? ''));
        if ($openaiKey === '') {
            $openaiKey = trim((string)($_ENV['OPENAI_API_KEY'] ?? (getenv('OPENAI_API_KEY') ?: '')));
        }

        $openaiModel = trim((string)($dbSettings['ai_openai_model'] ?? ''));
        if ($openaiModel === '') {
            $openaiModel = trim((string)($_ENV['OPENAI_DEFAULT_MODEL'] ?? (getenv('OPENAI_DEFAULT_MODEL') ?: 'gpt-4o-mini')));
        }

        $geminiModel = trim((string)($dbSettings['ai_gemini_model'] ?? ''));
        if ($geminiModel === '') {
            $geminiModel = trim((string)($_ENV['GEMINI_DEFAULT_MODEL'] ?? (getenv('GEMINI_DEFAULT_MODEL') ?: 'gemini-1.5-flash')));
        }

        $failoverEnabled = ($dbSettings['ai_failover_enabled'] ?? '1') !== '0';

        self::$cachedConfig = [
            'gemini_keys'      => $geminiKeys,
            'gemini_model'     => $geminiModel ?: 'gemini-1.5-flash',
            'openai_key'       => $openaiKey,
            'openai_model'     => $openaiModel ?: 'gpt-4o-mini',
            'failover_enabled' => $failoverEnabled,
            'last_failover_at' => (string)($dbSettings['ai_last_failover_at'] ?? ''),
            'last_reason'      => (string)($dbSettings['ai_last_failover_reason'] ?? ''),
        ];

        return self::$cachedConfig;
    }

    public static function generateText(string $prompt, string $systemInstruction = '', array $options = []): array
    {
        $config = self::getConfig();
        $temperature = (float)($options['temperature'] ?? 0.5);
        $maxTokens = (int)($options['max_tokens'] ?? 1200);
        $geminiModel = trim((string)($options['gemini_model'] ?? $config['gemini_model']));
        $openaiModel = trim((string)($options['openai_model'] ?? $config['openai_model']));

        $circuit = AiCircuitBreakerHelper::getState();
        $inCooldown = ($circuit['status'] === 'cooldown' && time() < (int)$circuit['cooldown_until']);
        $geminiErrors = [];

        // Tier 1: Try Gemini Keys Pool (Auto-Heals once cooldown passes)
        if (!$inCooldown && !empty($config['gemini_keys'])) {
            foreach ($config['gemini_keys'] as $idx => $apiKey) {
                $res = self::callGeminiDirect($apiKey, $prompt, $systemInstruction, $geminiModel, $temperature, $maxTokens);
                if ($res['ok']) {
                    AiCircuitBreakerHelper::reset(); // Auto-heal: Gemini recovered, clear cooldown!
                    return [
                        'ok'       => true,
                        'text'     => $res['text'],
                        'provider' => 'gemini',
                        'model'    => $geminiModel,
                        'key_idx'  => $idx,
                        'failover' => false,
                    ];
                }
                $errMsg = $res['error'] ?? 'Unknown error';
                $geminiErrors[] = "Key#{$idx}: {$errMsg}";

                if (($res['http_code'] ?? 0) === 429 || ($res['http_code'] ?? 0) === 400 || stripos($errMsg, 'quota') !== false || stripos($errMsg, 'not valid') !== false) {
                    AiCircuitBreakerHelper::trip("Gemini Unavailable ({$res['http_code']}): {$errMsg}", 120);
                }
            }
        } elseif ($inCooldown) {
            $remSec = (int)$circuit['cooldown_until'] - time();
            $geminiErrors[] = "Gemini Quota Cooldown Active ({$remSec}s remaining). Fast-routing to OpenAI.";
        } else {
            $geminiErrors[] = 'No Gemini API keys configured in pool.';
        }

        // Tier 2: Automatic Failover to Paid OpenAI Key
        if ($config['failover_enabled'] && !empty($config['openai_key'])) {
            $oRes = self::callOpenAiDirect($config['openai_key'], $prompt, $systemInstruction, $openaiModel, $temperature, $maxTokens);
            if ($oRes['ok']) {
                self::recordFailoverEvent('Gemini failed [' . implode('; ', array_slice($geminiErrors, 0, 2)) . ']');
                return [
                    'ok'          => true,
                    'text'        => $oRes['text'],
                    'provider'    => 'openai',
                    'model'       => $openaiModel,
                    'failover'    => true,
                    'circuit_open'=> $inCooldown,
                    'note'        => 'Auto-rescued by Paid OpenAI Gateway',
                ];
            }
            $openAiError = $oRes['error'] ?? 'OpenAI invocation failed';
        } else {
            $openAiError = $config['failover_enabled'] ? 'OpenAI key missing' : 'Failover disabled';
        }

        return [
            'ok'            => false,
            'error'         => 'All AI Providers Failed. ' . $openAiError,
            'gemini_errors' => $geminiErrors,
            'openai_error'  => $openAiError,
        ];
    }

    public static function callGeminiDirect(string $apiKey, string $prompt, string $systemInstruction, string $model, float $temperature = 0.5, int $maxTokens = 1200): array
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $payload = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => $temperature, 'maxOutputTokens' => $maxTokens]
        ];
        if ($systemInstruction !== '') {
            $payload['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $res = self::postJson($url, $payload, ['Content-Type: application/json'], 8);
        if (!$res['ok']) {
            return $res;
        }

        $data = $res['data'];
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ($text === '') {
            return ['ok' => false, 'error' => $data['error']['message'] ?? 'Empty response from Gemini', 'http_code' => 500];
        }

        return ['ok' => true, 'text' => trim((string)$text)];
    }

    public static function callOpenAiDirect(string $apiKey, string $prompt, string $systemInstruction, string $model, float $temperature = 0.5, int $maxTokens = 1200): array
    {
        $url = 'https://api.openai.com/v1/chat/completions';
        $messages = [];
        if ($systemInstruction !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemInstruction];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => $temperature,
            'max_tokens'  => $maxTokens,
        ];

        $res = self::postJson($url, $payload, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ], 18);

        if (!$res['ok']) {
            return $res;
        }

        $data = $res['data'];
        $text = $data['choices'][0]['message']['content'] ?? '';
        if ($text === '') {
            return ['ok' => false, 'error' => $data['error']['message'] ?? 'Empty response from OpenAI', 'http_code' => 500];
        }

        return ['ok' => true, 'text' => trim((string)$text)];
    }

    private static function postJson(string $url, array $payload, array $headers, int $timeoutSec = 15): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL PHP extension missing'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            return ['ok' => false, 'error' => "Network error: {$curlErr}", 'http_code' => 0];
        }
        $json = json_decode((string)$response, true);
        if ($httpCode >= 400) {
            $msg = $json['error']['message'] ?? "HTTP {$httpCode} error";
            return ['ok' => false, 'error' => $msg, 'http_code' => $httpCode];
        }
        return ['ok' => true, 'data' => is_array($json) ? $json : []];
    }

    public static function recordFailoverEvent(string $reason): void
    {
        try {
            $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
            if ($pdo) {
                PlatformSettingsService::set($pdo, 'ai_last_failover_at', date('Y-m-d H:i:s'));
                PlatformSettingsService::set($pdo, 'ai_last_failover_reason', $reason);
            }
        } catch (Throwable $e) {
            error_log('[CentralAiGatewayService::recordFailoverEvent] ' . $e->getMessage());
        }
    }

    public static function testPing(string $provider, ?string $key = null, ?string $model = null): array
    {
        $start = microtime(true);
        $prompt = 'Ping test. Reply with PONG only.';
        if ($provider === 'openai') {
            $key = $key ?: (self::getConfig()['openai_key'] ?? '');
            $model = $model ?: (self::getConfig()['openai_model'] ?? 'gpt-4o-mini');
            $res = self::callOpenAiDirect($key, $prompt, '', $model, 0.2, 20);
        } else {
            $key = $key ?: (self::getConfig()['gemini_keys'][0] ?? '');
            $model = $model ?: (self::getConfig()['gemini_model'] ?? 'gemini-1.5-flash');
            $res = self::callGeminiDirect($key, $prompt, '', $model, 0.2, 20);
            if ($res['ok']) {
                AiCircuitBreakerHelper::reset(); // Manual test success auto-resets circuit!
            }
        }
        $elapsedMs = (int)round((microtime(true) - $start) * 1000);
        $res['latency_ms'] = $elapsedMs;
        return $res;
    }
}
