<?php
declare(strict_types=1);

/**
 * Settings Form Submission Action Handler
 * Processes POST requests for general settings, integrations, AI engine, roles, and password policies.
 */

function settings_handle_post_actions(
    string $action,
    PDO $pdo,
    int $activeTenantId,
    int $adminId,
    string $adminName,
    array &$generalSettings,
    array &$aiSettings,
    array &$rolePermissionsMap,
    array &$messages,
    array $currencyOptions,
    array $timezoneOptions,
    array $integrationFieldIndex,
    array $rolesById,
    array $availablePermissionKeys,
    array &$passwordPolicy
): void {
    switch ($action) {
        case 'save_general_settings':
            $siteName = trim((string)($_POST['site_name'] ?? ''));
            $supportPhone = trim((string)($_POST['support_phone'] ?? ''));
            $supportWhatsApp = trim((string)($_POST['support_whatsapp'] ?? ''));
            $currency = (string)($_POST['default_currency'] ?? $generalSettings['default_currency']);
            $timezone = (string)($_POST['default_timezone'] ?? $generalSettings['default_timezone']);
            $siteLogoPath = (string)($generalSettings['site_logo'] ?? '');

            if ($siteName === '') {
                $messages['general']['errors'][] = 'Site Name is required.';
            }
            if (!array_key_exists($currency, $currencyOptions)) {
                $messages['general']['errors'][] = 'Select a valid default currency.';
            }
            if (!array_key_exists($timezone, $timezoneOptions)) {
                $messages['general']['errors'][] = 'Select a valid timezone.';
            }

            if (isset($_FILES['site_logo']) && is_array($_FILES['site_logo']) && ($_FILES['site_logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $uploadedLogoPath = baby_katha_handle_site_logo_upload($_FILES['site_logo']);
                    if ($uploadedLogoPath !== '') {
                        if ($siteLogoPath !== '' && $siteLogoPath !== $uploadedLogoPath) {
                            baby_katha_delete_site_logo($siteLogoPath);
                        }
                        $siteLogoPath = $uploadedLogoPath;
                    }
                } catch (Throwable $e) {
                    $messages['general']['errors'][] = 'Site logo upload failed: ' . $e->getMessage();
                }
            }

            if ($messages['general']['errors'] === []) {
                $generalSettings['site_name'] = $siteName;
                $generalSettings['site_logo'] = $siteLogoPath;
                $generalSettings['support_phone'] = $supportPhone;
                $generalSettings['support_whatsapp'] = $supportWhatsApp;
                $generalSettings['default_currency'] = $currency;
                $generalSettings['default_timezone'] = $timezone;
                $generalSettings['updated_by'] = $adminName;
                $generalSettings['updated_at'] = date(DATE_ATOM);

                try {
                    TenantSettingsService::saveSettings($activeTenantId, $generalSettings, $pdo);
                    $messages['general']['success'] = 'General settings saved successfully.';
                    log_admin_activity($pdo, $adminId, $adminName, 'Updated general platform settings.');
                } catch (Throwable $e) {
                    $messages['general']['errors'][] = 'Unable to save settings: ' . $e->getMessage();
                }
            }
            break;

        case 'save_integrations':
            try {
                foreach ($integrationFieldIndex as $fieldKey => $meta) {
                    $value = trim((string)($_POST[$fieldKey] ?? ''));
                    set_env_variable($meta['env'], $value);
                }
                $messages['integrations']['success'] = 'Integration credentials updated.';
                log_admin_activity($pdo, $adminId, $adminName, 'Updated integration credentials.');
            } catch (Throwable $e) {
                $messages['integrations']['errors'][] = 'Unable to update .env file: ' . $e->getMessage();
            }
            break;

        case 'save_ai_engine':
            require_once __DIR__ . '/settings_ai_role_helper.php';
            settings_handle_ai_engine($pdo, $adminId, $adminName, $aiSettings, $messages);
            break;

        case 'save_role_permissions':
            require_once __DIR__ . '/settings_ai_role_helper.php';
            settings_handle_role_permissions($pdo, $adminId, $adminName, $rolePermissionsMap, $messages, $rolesById, $availablePermissionKeys);
            break;

        case 'save_password_policy':
            $minLength = (int)($_POST['min_password_length'] ?? $passwordPolicy['min_length']);
            if ($minLength < 4) {
                $messages['security']['errors'][] = 'Minimum length must be at least 4 characters.';
            }
            $requireSpecial = isset($_POST['require_special_character']);

            if ($messages['security']['errors'] === []) {
                $passwordPolicy = [
                    'min_length' => $minLength,
                    'require_special' => $requireSpecial,
                ];
                $generalSettings['password_policy'] = $passwordPolicy;
                $generalSettings['security_updated_by'] = $adminName;
                $generalSettings['security_updated_at'] = date(DATE_ATOM);

                try {
                    TenantSettingsService::saveSettings($activeTenantId, $generalSettings, $pdo);
                    $messages['security']['success'] = 'Password policy updated.';
                    log_admin_activity($pdo, $adminId, $adminName, 'Updated password policy.');
                } catch (Throwable $e) {
                    $messages['security']['errors'][] = 'Unable to save password policy: ' . $e->getMessage();
                }
            }
            break;
    }
}
