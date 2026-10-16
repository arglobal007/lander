<?php
declare(strict_types=1);

require_once __DIR__ . '/CourierHelper.php';

/**
 * Pathao Authentication & Credential Resolver Helper
 * Extracted from Pathao.php (Global Rule 3: < 80 lines).
 */
class PathaoAuthHelper {
    public static function resolve_credentials(): array {
        $settings = CourierHelper::get_courier_settings('pathao');
        $envVars = [];
        if (CourierHelper::get_current_tenant_id() <= 1) {
            $envFile = __DIR__ . '/../../../.env';
            if (is_readable($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
                    [$k, $v] = explode('=', $line, 2);
                    $envVars[trim($k)] = trim(trim($v), "\"'");
                }
            }
        }
        return [
            'client_id'     => trim((string)($settings['client_id'] ?? ($envVars['PATHAO_CLIENT_ID'] ?? ($_ENV['PATHAO_CLIENT_ID'] ?? '')))),
            'client_secret' => trim((string)($settings['client_secret'] ?? ($envVars['PATHAO_CLIENT_SECRET'] ?? ($_ENV['PATHAO_CLIENT_SECRET'] ?? '')))),
            'username'      => trim((string)($settings['username'] ?? ($envVars['PATHAO_USERNAME'] ?? ($_ENV['PATHAO_USERNAME'] ?? ($settings['api_key'] ?? ''))))),
            'password'      => trim((string)($settings['password'] ?? ($envVars['PATHAO_PASSWORD'] ?? ($_ENV['PATHAO_PASSWORD'] ?? ($settings['api_secret'] ?? ''))))),
            'store_id'      => trim((string)($settings['store_id'] ?? ($envVars['PATHAO_STORE_ID'] ?? ($_ENV['PATHAO_STORE_ID'] ?? '')))),
        ];
    }

    public static function update_session(string $accessToken, string $refreshToken = ''): void {
        CourierHelper::update_courier_setting('pathao', 'session', [
            'access_token'  => trim($accessToken),
            'refresh_token' => trim($refreshToken),
            'last_login'    => time(),
        ]);
    }

    public static function login_and_store_session(callable $requestCaller, callable $stringifyError, string $loginEndpoint): array {
        $creds = self::resolve_credentials();
        if (!$creds['username'] || !$creds['password']) {
            return ['error' => true, 'error_message' => 'Pathao username or password not configured', 'error_type' => 'configuration'];
        }
        $payload = ['username' => $creds['username'], 'password' => $creds['password'], 'grant_type' => 'password'];
        if ($creds['client_id'] && $creds['client_secret']) {
            $payload['client_id'] = $creds['client_id'];
            $payload['client_secret'] = $creds['client_secret'];
        }
        $api_response = $requestCaller($loginEndpoint, $payload);
        if (isset($api_response['error'])) {
            return ['error' => true, 'error_message' => $stringifyError($api_response['error']), 'error_type' => 'api_request'];
        }
        if (empty($api_response['access_token'])) {
            return ['error' => true, 'error_message' => $api_response['message'] ?? 'Access token not received from Pathao', 'error_type' => 'api_response'];
        }
        self::update_session((string)$api_response['access_token'], (string)($api_response['refresh_token'] ?? ''));
        return [];
    }
}
