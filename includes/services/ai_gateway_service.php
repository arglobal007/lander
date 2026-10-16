<?php
declare(strict_types=1);

/**
 * AI Gateway & Model Invocation Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

require_once __DIR__ . '/ai_config_service.php';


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
