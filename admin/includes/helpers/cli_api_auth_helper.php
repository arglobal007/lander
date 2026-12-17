<?php
declare(strict_types=1);

/**
 * Authenticates server-approved CLI/HTTPS automation requests via X-CLI-API-Key.
 * Key is read exclusively from .env (CLI_API_KEY) and verified with hash_equals().
 */
function baby_katha_try_cli_api_auth(): ?array
{
    $expected = (string)($_ENV['CLI_API_KEY'] ?? getenv('CLI_API_KEY') ?: '');
    if (strlen($expected) < 32) {
        return null;
    }
    $provided = trim((string)($_SERVER['HTTP_X_CLI_API_KEY'] ?? ''));
    if ($provided === '' || !hash_equals($expected, $provided)) {
        return null;
    }
    $tenantId = function_exists('baby_katha_current_tenant_id')
        ? (int)baby_katha_current_tenant_id()
        : 1;
    return [
        'id'        => 1,
        'name'      => 'API Automation',
        'email'     => 'api@bebshabd.com',
        'role'      => 'super_admin',
        'tenant_id' => $tenantId > 0 ? $tenantId : 1,
    ];
}
