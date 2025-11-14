<?php
declare(strict_types=1);

/**
 * Helper utilities for rendering tracking assets sourced from config.php.
 */

require_once __DIR__ . '/../config.php';

if (!function_exists('baby_katha_tracking_csrf_token')) {
    /**
     * Returns (and lazily seeds) the CSRF token used by the tracking hub endpoints.
     */
    function baby_katha_tracking_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['tracking_hub_csrf'])) {
            $_SESSION['tracking_hub_csrf'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['tracking_hub_csrf'];
    }
}

if (!function_exists('baby_katha_validate_tracking_csrf')) {
    function baby_katha_validate_tracking_csrf(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        $sessionToken = $_SESSION['tracking_hub_csrf'] ?? '';
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('baby_katha_tracking_override_store')) {
    /**
     * Internal storage for per-request tracking overrides.
     */
    function baby_katha_tracking_override_store(?array $overrides = null): array
    {
        static $context = [];

        if ($overrides === null) {
            return $context;
        }

        if ($overrides === []) {
            $context = [];
            return $context;
        }

        $allowed = [
            'tracking_plan',
            'tracking_level',
            'business_model',
            'gtm_id',
            'analytics_measurement_id',
            'pixel_id',
            'pixel_access_token',
            'ads_conv_id',
            'ads_conv_label',
        ];

        $filtered = [];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $overrides)) {
                continue;
            }

            $value = $overrides[$key];
            if ($value === null) {
                continue;
            }

            $value = is_string($value) ? trim($value) : $value;
            if ($value === '' || $value === false) {
                continue;
            }

            $filtered[$key] = $value;
        }

        $context = $filtered;
        return $context;
    }
}

if (!function_exists('baby_katha_set_tracking_override')) {
    function baby_katha_set_tracking_override(?array $overrides): void
    {
        if ($overrides === null || $overrides === []) {
            baby_katha_tracking_override_store([]);
            return;
        }

        baby_katha_tracking_override_store($overrides);
    }
}

if (!function_exists('baby_katha_tracking_override')) {
    function baby_katha_tracking_override(): array
    {
        return baby_katha_tracking_override_store();
    }
}

if (!function_exists('baby_katha_landing_tracking_overrides')) {
    /**
     * Extract overrides from a landing page record.
     */
    function baby_katha_landing_tracking_overrides(array $landing): array
    {
        $keys = [
            'tracking_plan',
            'pixel_id',
            'pixel_access_token',
            'gtm_id',
            'analytics_measurement_id',
            'ads_conv_id',
            'ads_conv_label',
        ];

        $overrides = [];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $landing)) {
                continue;
            }
            $value = $landing[$key];
            if (is_string($value)) {
                $value = trim($value);
            }
            if ($value === null || $value === '' || $value === false) {
                continue;
            }
            $overrides[$key] = $value;
        }

        return $overrides;
    }
}

if (!function_exists('baby_katha_effective_landing_tracking')) {
    function baby_katha_effective_landing_tracking(array $landing): array
    {
        return array_merge(
            baby_katha_read_tracking_settings(),
            baby_katha_landing_tracking_overrides($landing)
        );
    }
}

if (!function_exists('baby_katha_sanitize_tracking_config_for_client')) {
    function baby_katha_sanitize_tracking_config_for_client(array $config): array
    {
        $plan = strtolower((string)($config['tracking_plan'] ?? $config['plan'] ?? 'essential'));
        $sanitized = $config;

        if ($plan === 'essential') {
            unset($sanitized['gtm_id'], $sanitized['analytics_measurement_id'], $sanitized['ga4'], $sanitized['gtm'], $sanitized['capi']);
        } elseif ($plan === 'robust') {
            unset($sanitized['gtm_id'], $sanitized['analytics_measurement_id'], $sanitized['ga4'], $sanitized['gtm']);
        }

        if (isset($sanitized['pixel_access_token'])) {
            unset($sanitized['pixel_access_token']);
        }
        if (isset($sanitized['capi']['access_token'])) {
            unset($sanitized['capi']['access_token']);
        }

        return $sanitized;
    }
}

if (!function_exists('baby_katha_generate_tracking_event_id')) {
    /**
     * Generate a cryptographically secure event_id for browser/server deduplication.
     */
    function baby_katha_generate_tracking_event_id(string $context = 'evt'): string
    {
        $prefix = preg_replace('/[^a-z0-9]+/i', '', strtolower($context)) ?: 'evt';
        try {
            $random = bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            $random = bin2hex(random_bytes(4));
        }
        return $prefix . '_' . $random;
    }
}

if (!function_exists('baby_katha_tracking_store_event_id')) {
    function baby_katha_tracking_store_event_id(string $context, string $eventId): void
    {
        baby_katha_start_session();
        $_SESSION['_tracking_event_ids'][$context] = $eventId;
    }
}

if (!function_exists('baby_katha_tracking_get_event_id')) {
    function baby_katha_tracking_get_event_id(string $context, bool $forget = false): ?string
    {
        baby_katha_start_session();
        if (empty($_SESSION['_tracking_event_ids'][$context])) {
            return null;
        }
        $eventId = (string)$_SESSION['_tracking_event_ids'][$context];
        if ($forget) {
            unset($_SESSION['_tracking_event_ids'][$context]);
        }
        return $eventId;
    }
}

if (!function_exists('baby_katha_dispatch_tracking_server_event')) {
    /**
     * Proxy a tracking payload through the unified CAPI endpoint.
     */
    function baby_katha_dispatch_tracking_server_event(array $payload): ?array
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        if ($baseUrl === '') {
            $scheme = function_exists('baby_katha_request_is_https') && baby_katha_request_is_https() ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseUrl = $scheme . $host;
        }

        $endpoint = $baseUrl . '/tracking/capi.php';
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('Unable to encode tracking payload.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL extension is required to dispatch tracking events.');
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 10,
        ]);

        $responseBody = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('Tracking endpoint request failed: ' . $errno);
        }

        $decoded = json_decode($responseBody, true);
        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['error'] ?? 'HTTP ' . $status) : ('HTTP ' . $status);
            throw new RuntimeException('Tracking endpoint responded with an error: ' . $message);
        }

        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('baby_katha_get_effective_tracking_config_for_page')) {
    /**
     * Hydrate the final tracking configuration for a landing page by
     * layering per-page overrides on top of the global JSON settings.
     */
    function baby_katha_get_effective_tracking_config_for_page(string $filename): array
    {
        $filename = basename(trim($filename));
        $global = baby_katha_read_tracking_settings();
        $effective = $global;
        $effective['page_filename'] = $filename;
        $effective['landing_page'] = null;

        try {
            $pdo = baby_katha_db();
            $page = baby_katha_fetch_landing_page($pdo, $filename);
        } catch (\Throwable $e) {
            $page = null;
        }

        if (is_array($page) && !empty($page)) {
            $effective['landing_page'] = $page;
            $overrides = [
                'tracking_plan' => $page['tracking_plan'] ?? null,
                'pixel_id' => $page['pixel_id'] ?? null,
                'pixel_access_token' => $page['pixel_access_token'] ?? null,
                'gtm_id' => $page['gtm_id'] ?? null,
                'analytics_measurement_id' => $page['analytics_measurement_id'] ?? null,
                'ads_conv_id' => $page['ads_conv_id'] ?? null,
                'ads_conv_label' => $page['ads_conv_label'] ?? null,
            ];

            foreach ($overrides as $key => $value) {
                if ($value === null) {
                    continue;
                }
                if (is_string($value) && trim($value) === '') {
                    continue;
                }
                $effective[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $effective;
    }
}

if (!function_exists('baby_katha_tracking_config')) {
    /**
     * Return the normalized tracking configuration array merged with overrides.
     */
    function baby_katha_tracking_config(): array
    {
        $config = defined('TRACKING_CONFIG') && is_array(TRACKING_CONFIG) ? TRACKING_CONFIG : [];
        $overrides = baby_katha_tracking_override();

        if ($overrides === []) {
            return $config;
        }

        $map = [
            'tracking_plan' => 'tracking_plan',
            'tracking_level' => 'tracking_level',
            'business_model' => 'business_model',
            'gtm_id' => 'gtm_id',
            'analytics_measurement_id' => 'analytics_measurement_id',
            'pixel_id' => 'pixel_id',
            'pixel_access_token' => 'pixel_access_token',
            'ads_conv_id' => 'ads_conv_id',
            'ads_conv_label' => 'ads_conv_label',
        ];

        foreach ($map as $overrideKey => $configKey) {
            if (!array_key_exists($overrideKey, $overrides)) {
                continue;
            }

            $config[$configKey] = $overrides[$overrideKey];
        }

        if (isset($config['tracking_plan']) && !isset($config['tracking_level'])) {
            $config['tracking_level'] = $config['tracking_plan'];
        }

        return $config;
    }
}

if (!function_exists('baby_katha_tracking_plan')) {
    function baby_katha_tracking_plan(): string
    {
        $config = baby_katha_tracking_config();
        return $config['tracking_plan'] ?? (defined('TRACKING_PLAN') ? TRACKING_PLAN : 'Robust');
    }
}

if (!function_exists('baby_katha_tracking_level')) {
    /**
     * Legacy helper preserved for backwards compatibility. Mirrors tracking_plan.
     */
    function baby_katha_tracking_level(): string
    {
        return baby_katha_tracking_plan();
    }
}

if (!function_exists('baby_katha_business_model')) {
    function baby_katha_business_model(): string
    {
        $config = baby_katha_tracking_config();
        return $config['business_model'] ?? (defined('BUSINESS_MODEL') ? BUSINESS_MODEL : 'E-commerce');
    }
}

if (!function_exists('baby_katha_tracking_currency')) {
    function baby_katha_tracking_currency(): string
    {
        $config = baby_katha_tracking_config();
        return $config['currency_code'] ?? (defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT');
    }
}

if (!function_exists('baby_katha_gtm_id')) {
    function baby_katha_gtm_id(): string
    {
        $config = baby_katha_tracking_config();
        $id = $config['gtm_id'] ?? (defined('GTM_ID') ? GTM_ID : '');
        return trim((string)$id);
    }
}

if (!function_exists('baby_katha_meta_pixel_id')) {
    function baby_katha_meta_pixel_id(): string
    {
        $config = baby_katha_tracking_config();
        $id = $config['pixel_id'] ?? (defined('FB_PIXEL_ID') ? FB_PIXEL_ID : '');
        return trim((string)$id);
    }
}

if (!function_exists('baby_katha_meta_capi_token')) {
    function baby_katha_meta_capi_token(): string
    {
        $config = baby_katha_tracking_config();
        $token = $config['pixel_access_token'] ?? (defined('FB_CAPI_ACCESS_TOKEN') ? FB_CAPI_ACCESS_TOKEN : '');
        return trim((string)$token);
    }
}

if (!function_exists('baby_katha_tracking_requires_gtm')) {
    function baby_katha_tracking_requires_gtm(): bool
    {
        return strcasecmp(baby_katha_tracking_plan(), 'Elite') === 0 && baby_katha_gtm_id() !== '';
    }
}

if (!function_exists('baby_katha_tracking_requires_meta_pixel')) {
    function baby_katha_tracking_requires_meta_pixel(): bool
    {
        if (baby_katha_tracking_requires_gtm()) {
            return false;
        }

        return in_array(baby_katha_tracking_plan(), ['Essential', 'Robust'], true) && baby_katha_meta_pixel_id() !== '';
    }
}

if (!function_exists('baby_katha_tracking_requires_capi')) {
    function baby_katha_tracking_requires_capi(): bool
    {
        return in_array(baby_katha_tracking_plan(), ['Robust', 'Elite'], true)
            && baby_katha_meta_pixel_id() !== ''
            && baby_katha_meta_capi_token() !== ''
            && function_exists('curl_init');
    }
}

if (!function_exists('baby_katha_render_meta_pixel_base')) {
    function baby_katha_render_meta_pixel_base(): void
    {
        static $rendered = false;

        if ($rendered) {
            return;
        }

        $pixelId = baby_katha_meta_pixel_id();
        if ($pixelId === '') {
            return;
        }

        $escapedId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');
        $rendered = true;

        $pixelAsset = __DIR__ . '/pixel.js';
        if (is_readable($pixelAsset)) {
            $version = (int)@filemtime($pixelAsset);
            $src = htmlspecialchars(BASE_URL . '/tracking/pixel.js?v=' . $version, ENT_QUOTES, 'UTF-8');
            echo <<<HTML
<!-- Meta Pixel Code -->
<script src="{$src}" defer></script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={$escapedId}&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
HTML;
            return;
        }

        echo <<<HTML
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$escapedId}');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={$escapedId}&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
HTML;
    }
}

if (!function_exists('baby_katha_render_tracking_head_assets')) {
    function baby_katha_render_tracking_head_assets(): void
    {
        if (baby_katha_tracking_requires_gtm()) {
            baby_katha_render_gtm_head();
            return;
        }

        if (baby_katha_tracking_requires_meta_pixel()) {
            baby_katha_render_meta_pixel_base();
        }
    }
}

if (!function_exists('baby_katha_render_tracking_body_assets')) {
    function baby_katha_render_tracking_body_assets(): void
    {
        if (baby_katha_tracking_requires_gtm()) {
            baby_katha_render_gtm_body();
        }
    }
}

if (!function_exists('baby_katha_render_gtm_head')) {
    function baby_katha_render_gtm_head(): void
    {
        $gtmId = baby_katha_gtm_id();
        if ($gtmId === '') {
            return;
        }

        $escapedId = htmlspecialchars($gtmId, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$escapedId}');</script>
<!-- End Google Tag Manager -->
HTML;
    }
}

if (!function_exists('baby_katha_render_gtm_body')) {
    function baby_katha_render_gtm_body(): void
    {
        $gtmId = baby_katha_gtm_id();
        if ($gtmId === '') {
            return;
        }

        $escapedId = htmlspecialchars($gtmId, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$escapedId}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;
    }
}

if (!function_exists('baby_katha_tracking_artifact_targets')) {
    function baby_katha_tracking_artifact_targets(): array
    {
        return [
            'pixel.js' => __DIR__ . '/pixel.js',
            'capi.php' => __DIR__ . '/capi.php',
            'datalayer.js' => __DIR__ . '/datalayer.js',
            'gtm_container.json' => __DIR__ . '/gtm_container.json',
            'verification_report.json' => __DIR__ . '/verification_report.json',
        ];
    }
}

if (!function_exists('baby_katha_tracking_template_matrix')) {
    function baby_katha_tracking_template_matrix(): array
    {
        $base = realpath(__DIR__ . '/../core/templates') ?: (__DIR__ . '/../core/templates');

        return [
            'Essential' => [
                'pixel.js' => $base . '/essential/pixel.js.tpl',
            ],
            'Robust' => [
                'pixel.js' => $base . '/robust/pixel.js.tpl',
                'capi.php' => $base . '/robust/capi.php.tpl',
            ],
            'Elite' => [
                'pixel.js' => $base . '/elite/pixel.js.tpl',
                'capi.php' => $base . '/elite/capi.php.tpl',
                'datalayer.js' => $base . '/elite/datalayer.js.tpl',
                'gtm_container.json' => $base . '/elite/gtm_container.json.tpl',
            ],
        ];
    }
}

if (!function_exists('baby_katha_tracking_template_variables')) {
    function baby_katha_tracking_template_variables(): array
    {
        $settings = baby_katha_tracking_settings();
        $config = baby_katha_tracking_config();
        return [
            'PROJECT_NAME' => $settings['project_name'] ?? PROJECT_NAME,
            'LEVEL' => baby_katha_tracking_plan(),
            'PIXEL_ID' => baby_katha_meta_pixel_id(),
            'PIXEL_ACCESS_TOKEN' => baby_katha_meta_capi_token(),
            'CAPI_ENDPOINT' => rtrim(BASE_URL, '/') . '/tracking/capi.php',
            'GENERATED_AT' => gmdate('c'),
            'CURRENCY_CODE' => baby_katha_tracking_currency(),
            'GTM_ID' => baby_katha_gtm_id(),
            'GA4_MEASUREMENT_ID' => $config['analytics_measurement_id']
                ?? (defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : ''),
        ];
    }
}

if (!function_exists('baby_katha_generate_tracking_artifacts')) {
    function baby_katha_generate_tracking_artifacts(): array
    {
        $plan = baby_katha_tracking_plan();
        $templates = baby_katha_tracking_template_matrix();
        $targets = baby_katha_tracking_artifact_targets();
        $vars = baby_katha_tracking_template_variables();

        if (!isset($templates[$plan])) {
            return [];
        }

        $results = [];

        foreach ($templates[$plan] as $artifact => $templatePath) {
            if (!isset($targets[$artifact])) {
                continue;
            }

            if (!is_readable($templatePath)) {
                throw new RuntimeException(sprintf('Template missing for %s (%s)', $artifact, $templatePath));
            }

            $content = file_get_contents($templatePath);
            if ($content === false) {
                throw new RuntimeException(sprintf('Template could not be read: %s', $templatePath));
            }

            foreach ($vars as $key => $value) {
                $content = str_replace('{{' . $key . '}}', (string)$value, $content);
            }

            $dest = $targets[$artifact];
            file_put_contents($dest, $content, LOCK_EX);

            $results[$artifact] = [
                'path' => $dest,
                'updated_at' => gmdate('c'),
            ];
        }

        baby_katha_tracking_log('tracking.artifacts.generated', [
            'level' => $plan,
            'artifacts' => array_keys($results),
        ]);

        return $results;
    }
}

if (!function_exists('baby_katha_tracking_artifacts_state')) {
    function baby_katha_tracking_artifacts_state(): array
    {
        $targets = baby_katha_tracking_artifact_targets();
        $state = [];

        foreach ($targets as $name => $path) {
            $exists = is_readable($path);
            $state[$name] = [
                'exists' => $exists,
                'updated_at' => $exists ? gmdate('c', (int)@filemtime($path)) : null,
                'size' => $exists ? filesize($path) : 0,
            ];
        }

        return $state;
    }
}

if (!function_exists('baby_katha_verification_report_path')) {
    function baby_katha_verification_report_path(): string
    {
        $targets = baby_katha_tracking_artifact_targets();
        return $targets['verification_report.json'];
    }
}

if (!function_exists('baby_katha_load_verification_report')) {
    function baby_katha_load_verification_report(): ?array
    {
        $path = baby_katha_verification_report_path();
        if (!is_readable($path)) {
            return null;
        }

        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('baby_katha_run_tracking_verification')) {
    function baby_katha_run_tracking_verification(): array
    {
        $plan = baby_katha_tracking_plan();
        $targets = baby_katha_tracking_artifact_targets();
        $pixelId = baby_katha_meta_pixel_id();
        $token = baby_katha_meta_capi_token();
        $gaMeasurement = defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : '';
        $gtmId = baby_katha_gtm_id();

        $checks = [
            'pixel_file' => [
                'label' => 'Pixel asset',
                'required' => true,
                'passes' => function () use ($targets, $pixelId) {
                    $path = $targets['pixel.js'];
                    if (!is_readable($path) || $pixelId === '') {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return str_contains($content, $pixelId);
                },
            ],
            'capi_file' => [
                'label' => 'CAPI endpoint',
                'required' => in_array($plan, ['Robust', 'Elite'], true),
                'passes' => function () use ($targets, $pixelId, $token) {
                    if ($pixelId === '' || $token === '') {
                        return false;
                    }
                    $path = $targets['capi.php'];
                    if (!is_readable($path)) {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return str_contains($content, 'graph.facebook.com');
                },
            ],
            'datalayer_file' => [
                'label' => 'Data layer helper',
                'required' => ($plan === 'Elite'),
                'passes' => function () use ($targets) {
                    $path = $targets['datalayer.js'];
                    return is_readable($path) && filesize($path) > 0;
                },
            ],
            'gtm_container' => [
                'label' => 'GTM container JSON',
                'required' => ($plan === 'Elite'),
                'passes' => function () use ($targets, $gaMeasurement, $gtmId) {
                    $path = $targets['gtm_container.json'];
                    if (!is_readable($path)) {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return ($gaMeasurement === '' || str_contains($content, $gaMeasurement))
                        && ($gtmId === '' || str_contains($content, $gtmId));
                },
            ],
            'thank_you_page' => [
                'label' => 'Thank You dataLayer',
                'required' => true,
                'passes' => function () {
                    $page = __DIR__ . '/../thank_you.php';
                    if (!is_readable($page)) {
                        return false;
                    }
                    $content = file_get_contents($page) ?: '';
                    return str_contains($content, 'dataLayer.push');
                },
            ],
            'log_file' => [
                'label' => 'Tracking log writable',
                'required' => true,
                'passes' => function () {
                    $path = __DIR__ . '/../logs/tracking.log';
                    if (!file_exists($path)) {
                        return is_writable(dirname($path));
                    }
                    return is_writable($path);
                },
            ],
        ];

        $results = [];
        foreach ($checks as $key => $check) {
            $status = 'skipped';
            $details = '';

            if (!empty($check['required'])) {
                $status = call_user_func($check['passes']) ? 'pass' : 'fail';
                $details = $status === 'pass' ? 'OK' : 'Missing or misconfigured.';
            }

            $results[] = [
                'id' => $key,
                'label' => $check['label'],
                'status' => $status,
                'details' => $details,
            ];
        }

        $report = [
            'ran_at' => gmdate('c'),
            'level' => $plan,
            'results' => $results,
        ];

        file_put_contents($targets['verification_report.json'], json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        baby_katha_tracking_log('tracking.verification.completed', [
            'level' => $plan,
            'status' => array_column($results, 'status', 'id'),
        ]);

        return $report;
    }
}
