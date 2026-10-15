<?php
declare(strict_types=1);

/**
 * AI Gateway & Model Invocation Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_current_ai_settings')) {
    function baby_katha_current_ai_settings(): array
    {
        $customRaw = function_exists('get_env_variable') ? (string)get_env_variable('CUSTOM_AI_MODELS', '[]') : '[]';
        $customModels = json_decode($customRaw, true);
        if (!is_array($customModels)) {
            $customModels = [];
        }

        $normalizedCustomModels = [];
        foreach ($customModels as $model) {
            $name = trim((string)($model['name'] ?? ''));
            $endpoint = trim((string)($model['endpoint'] ?? ''));
            $apiKey = trim((string)($model['api_key'] ?? ''));
            if ($name === '' || $endpoint === '') {
                continue;
            }
            $normalizedCustomModels[] = [
                'name' => $name,
                'endpoint' => $endpoint,
                'api_key' => $apiKey,
            ];
        }

        $defaultProvider = function_exists('get_env_variable') ? (string)get_env_variable('DEFAULT_AI_PROVIDER', 'openai') : 'openai';
        $openaiKey = function_exists('get_env_variable') ? (string)get_env_variable('OPENAI_API_KEY', '') : '';
        $openaiModel = function_exists('get_env_variable') ? (string)get_env_variable('OPENAI_DEFAULT_MODEL', 'gpt-4o-mini') : 'gpt-4o-mini';
        $geminiKey = function_exists('get_env_variable') ? (string)get_env_variable('GEMINI_API_KEY', '') : '';
        $geminiModel = function_exists('get_env_variable') ? (string)get_env_variable('GEMINI_DEFAULT_MODEL', 'gemini-pro') : 'gemini-pro';

        return [
            'default_provider' => strtolower($defaultProvider),
            'openai_api_key' => $openaiKey,
            'openai_default_model' => $openaiModel,
            'gemini_api_key' => $geminiKey,
            'gemini_default_model' => $geminiModel,
            'custom_models' => $normalizedCustomModels,
        ];
    }
}

if (!function_exists('get_ai_config')) {
    function get_ai_config(string $modelName = 'default'): array
    {
        $settings = baby_katha_current_ai_settings();
        $targetProvider = $settings['default_provider'] ?: 'openai';
        $targetModel = null;

        if ($modelName !== 'default' && $modelName !== '') {
            if (str_contains($modelName, ':')) {
                [$providerHint, $modelHint] = array_map('trim', explode(':', $modelName, 2));
                if ($providerHint !== '') {
                    $targetProvider = strtolower($providerHint);
                }
                if ($modelHint !== '') {
                    $targetModel = $modelHint;
                }
            } else {
                foreach ($settings['custom_models'] as $customModel) {
                    if (strcasecmp($customModel['name'], $modelName) === 0) {
                        return [
                            'provider' => 'custom',
                            'model' => $customModel['name'],
                            'endpoint' => $customModel['endpoint'],
                            'api_key' => $customModel['api_key'],
                        ];
                    }
                }
                $targetModel = $modelName;
            }
        }

        switch ($targetProvider) {
            case 'gemini':
                $model = $targetModel ?: $settings['gemini_default_model'];
                return [
                    'provider' => 'gemini',
                    'model' => $model,
                    'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models:' . $model . ':generateContent',
                    'api_key' => $settings['gemini_api_key'],
                ];
            case 'openai':
            default:
                $model = $targetModel ?: $settings['openai_default_model'];
                return [
                    'provider' => 'openai',
                    'model' => $model,
                    'endpoint' => 'https://api.openai.com/v1/chat/completions',
                    'api_key' => $settings['openai_api_key'],
                ];
        }
    }
}

if (!function_exists('baby_katha_http_post_json')) {
    function baby_katha_http_post_json(string $url, array $payload, array $headers = []): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL extension is required to call external APIs.');
        }

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('Failed to encode payload as JSON.');
        }

        $ch = curl_init($url);
        $requestHeaders = array_merge([
            'Content-Type: application/json',
            'Accept: application/json',
        ], $headers);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 45,
        ]);

        $responseBody = curl_exec($ch);
        if ($responseBody === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('cURL error while calling AI provider: ' . $error);
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string)$responseBody, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Unexpected response from AI provider: ' . $responseBody);
        }

        if ($statusCode >= 400) {
            $message = $decoded['error']['message'] ?? ('HTTP ' . $statusCode);
            throw new RuntimeException('AI provider responded with an error: ' . $message);
        }

        return $decoded;
    }
}

if (!function_exists('call_ai_model')) {
    function call_ai_model(string $prompt, string $modelName = 'default'): array
    {
        $prompt = trim($prompt);
        if ($prompt === '') {
            throw new InvalidArgumentException('Prompt cannot be empty.');
        }

        $config = get_ai_config($modelName);
        $provider = $config['provider'];

        switch ($provider) {
            case 'openai':
            default:
                $apiKey = (string)($config['api_key'] ?? '');
                if ($apiKey === '') {
                    throw new RuntimeException('OpenAI API key is not configured.');
                }

                $payload = [
                    'model' => $config['model'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a helpful assistant for the Lander platform.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.3,
                ];

                $response = baby_katha_http_post_json(
                    $config['endpoint'],
                    $payload,
                    ['Authorization: Bearer ' . $apiKey]
                );

                $content = $response['choices'][0]['message']['content'] ?? '';

                return [
                    'provider' => 'openai',
                    'model' => $config['model'],
                    'response' => is_string($content) ? trim($content) : '',
                    'raw' => $response,
                ];
        }
    }
}
