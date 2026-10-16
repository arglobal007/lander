<?php
declare(strict_types=1);

/**
 * Gemini Multimodal REST API Client
 * Modular HTTP client for Gemini 1.5/2.0 Flash audio/photo inference.
 * Extracted from includes/services/inbox_multimodal_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class GeminiMultimodalClient
{
    public static function getApiKey(): ?string
    {
        if (!empty($_ENV['GEMINI_API_KEY'])) return $_ENV['GEMINI_API_KEY'];
        if (!empty(getenv('GEMINI_API_KEY'))) return getenv('GEMINI_API_KEY');
        return null;
    }

    public static function callGeminiMultimodal(array $inlineData, string $prompt, string $systemPrompt = ''): array
    {
        $apiKey = self::getApiKey();
        if (!$apiKey) {
            return ['ok' => false, 'error' => 'API Key not configured'];
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($apiKey);

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['inlineData' => $inlineData],
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature'       => 0.2,
                'maxOutputTokens'   => 1000,
                'responseMimeType'  => 'application/json'
            ]
        ];

        if ($systemPrompt !== '') {
            $payload['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 25
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$response || $httpCode >= 400) {
            return ['ok' => false, 'error' => 'Gemini call failed: HTTP ' . $httpCode];
        }

        $json = json_decode($response, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($text, true);

        return ['ok' => true, 'data' => is_array($parsed) ? $parsed : ['raw' => $text]];
    }
}
