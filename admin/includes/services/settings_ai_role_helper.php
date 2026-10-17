<?php
declare(strict_types=1);

/**
 * AI Engine & Role Permissions Settings Action Helper
 * FAANG Modular Architecture (< 100 lines)
 */

function settings_handle_ai_engine(
    PDO $pdo,
    int $adminId,
    string $adminName,
    array &$aiSettings,
    array &$messages
): void {
    $allowedProviders = ['openai', 'gemini'];
    $defaultProvider = strtolower(trim((string)($_POST['default_ai_provider'] ?? $aiSettings['default_provider'])));
    if (!in_array($defaultProvider, $allowedProviders, true)) {
        $messages['ai']['errors'][] = 'Select a valid AI provider.';
    }

    $openaiApiKey = trim((string)($_POST['openai_api_key'] ?? ''));
    $openaiModel = trim((string)($_POST['openai_default_model'] ?? $aiSettings['openai_default_model']));
    $geminiApiKey = trim((string)($_POST['gemini_api_key'] ?? ''));
    $geminiModel = trim((string)($_POST['gemini_default_model'] ?? $aiSettings['gemini_default_model']));
    $customModelsRaw = trim((string)($_POST['custom_models_payload'] ?? ''));

    $customModels = [];
    if ($customModelsRaw !== '') {
        $decoded = json_decode($customModelsRaw, true);
        if (!is_array($decoded)) {
            $messages['ai']['errors'][] = 'Custom model payload is invalid.';
        } else {
            foreach ($decoded as $model) {
                $name = trim((string)($model['name'] ?? ''));
                $endpoint = trim((string)($model['endpoint'] ?? ''));
                $apiKey = trim((string)($model['api_key'] ?? ''));
                if ($name === '' || $endpoint === '') {
                    continue;
                }
                $customModels[] = [
                    'name' => $name,
                    'endpoint' => $endpoint,
                    'api_key' => $apiKey,
                ];
            }
        }
    }

    if ($messages['ai']['errors'] === []) {
        try {
            set_env_variable('DEFAULT_AI_PROVIDER', $defaultProvider);
            set_env_variable('OPENAI_API_KEY', $openaiApiKey);
            set_env_variable('OPENAI_DEFAULT_MODEL', $openaiModel);
            set_env_variable('GEMINI_API_KEY', $geminiApiKey);
            set_env_variable('GEMINI_DEFAULT_MODEL', $geminiModel);

            $encodedCustomModels = json_encode($customModels, JSON_UNESCAPED_SLASHES);
            if ($encodedCustomModels === false) {
                throw new RuntimeException('Unable to encode custom models payload.');
            }
            set_env_variable('CUSTOM_AI_MODELS', $encodedCustomModels);

            $messages['ai']['success'] = 'AI engine configuration updated.';
            log_admin_activity($pdo, $adminId, $adminName, 'Updated AI engine configuration.');
            $aiSettings = baby_katha_current_ai_settings();
        } catch (Throwable $e) {
            $messages['ai']['errors'][] = 'Unable to save AI engine configuration: ' . $e->getMessage();
        }
    }
}

function settings_handle_role_permissions(
    PDO $pdo,
    int $adminId,
    string $adminName,
    array &$rolePermissionsMap,
    array &$messages,
    array $rolesById,
    array $availablePermissionKeys
): void {
    $selectedRoleId = (int)($_POST['role_id'] ?? 0);
    if (!isset($rolesById[$selectedRoleId])) {
        $messages['roles']['errors'][] = 'The selected role could not be found.';
        return;
    }

    $incomingPermissions = $_POST['permissions'] ?? [];
    if (!is_array($incomingPermissions)) {
        $incomingPermissions = [];
    }
    $sanitizedPermissions = [];
    foreach ($incomingPermissions as $permKey) {
        $permKey = (string)$permKey;
        if (in_array($permKey, $availablePermissionKeys, true)) {
            $sanitizedPermissions[] = $permKey;
        }
    }

    try {
        sync_role_permissions($pdo, $selectedRoleId, $sanitizedPermissions);
        $rolePermissionsMap = fetch_role_permissions($pdo);
        $messages['roles']['success'] = 'Permissions updated for ' . $rolesById[$selectedRoleId]['name'] . '.';
        log_admin_activity($pdo, $adminId, $adminName, 'Updated permissions for ' . $rolesById[$selectedRoleId]['name'] . '.');
    } catch (Throwable $e) {
        $messages['roles']['errors'][] = 'Unable to sync permissions: ' . $e->getMessage();
    }
}
