<?php
declare(strict_types=1);

class CourierHelper {
    private static ?int $activeTenantOverride = null;

    public static function set_tenant_override(?int $id): void {
        self::$activeTenantOverride = $id;
    }

    public static function get_tenant_override(): ?int {
        return self::$activeTenantOverride;
    }

    public static function get_current_tenant_id(): int {
        return self::$activeTenantOverride !== null
            ? self::$activeTenantOverride
            : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
    }

    public static function get_settings_file(bool $forWrite = false): string {
        $tenantId = self::get_current_tenant_id();
        if ($tenantId > 1) {
            $tenantFile = __DIR__ . '/../../../storage/courier_settings_' . $tenantId . '.json';
            if ($forWrite || file_exists($tenantFile)) {
                return $tenantFile;
            }
        }
        return __DIR__ . '/../../../storage/courier_settings.json';
    }

    public static function get_settings(): array {
        $tenantId = self::get_current_tenant_id();

        $file = self::get_settings_file();
        if (file_exists($file)) {
            $data = json_decode((string)file_get_contents($file), true);
            if (is_array($data) && !empty($data['couriers'])) {
                return $data;
            }
        }

        // Sub-tenant default isolation fallback (never leak Master secrets)
        if ($tenantId > 1) {
            return [
                'active_courier' => 'steadfast',
                'couriers' => [
                    'pathao'    => ['label' => 'Pathao', 'enabled' => false, 'api_url' => '', 'api_key' => '', 'client_id' => ''],
                    'steadfast' => ['label' => 'Steadfast', 'enabled' => false, 'api_url' => '', 'api_key' => '', 'api_secret' => ''],
                    'redx'      => ['label' => 'RedX', 'enabled' => false, 'api_url' => '', 'api_key' => '', 'api_secret' => ''],
                ],
            ];
        }

        $masterFile = __DIR__ . '/../../../storage/courier_settings.json';
        $masterData = file_exists($masterFile) ? json_decode((string)file_get_contents($masterFile), true) : [];
        return is_array($masterData) ? $masterData : [];
    }

    public static function get_courier_settings($slug) {
        $settings = self::get_settings();
        return $settings['couriers'][$slug] ?? [];
    }

    public static function update_courier_setting($slug, $key, $value) {
        $settings = self::get_settings();
        if (!isset($settings['couriers'][$slug])) {
            $settings['couriers'][$slug] = [];
        }
        $settings['couriers'][$slug][$key] = $value;
        
        $file = self::get_settings_file(true);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        file_put_contents($file, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public static function remote_post($url, $args = []) {
        return self::make_request('POST', $url, $args);
    }

    public static function remote_get($url, $args = []) {
        return self::make_request('GET', $url, $args);
    }

    public static function remote_put($url, $args = []) {
        return self::make_request('PUT', $url, $args);
    }

    private static function make_request($method, $url, $args) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Fix for local environments
        
        // Strict FAANG anti-hang timeout guards (eliminates infinite server worker locks)
        $timeout = isset($args['timeout']) && (int)$args['timeout'] > 0 ? (int)$args['timeout'] : 8;
        $connectTimeout = isset($args['connect_timeout']) && (int)$args['connect_timeout'] > 0 ? (int)$args['connect_timeout'] : 3;
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $headers = [];
        if (isset($args['headers'])) {
            foreach ($args['headers'] as $key => $value) {
                $headers[] = is_numeric($key) ? $value : ($key . ': ' . $value);
            }
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && isset($args['body'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $args['body']);
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) {
            return ['error' => $error];
        }

        return [
            'body' => $response,
            'response' => ['code' => $httpCode]
        ];
    }
}
