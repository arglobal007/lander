<?php
declare(strict_types=1);

/**
 * AI Configuration & Provider Resolver Service
 * Extracted from includes/services/ai_gateway_service.php (Rule 3 Modularization: < 100 lines).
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
