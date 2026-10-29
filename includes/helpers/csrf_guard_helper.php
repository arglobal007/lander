<?php
declare(strict_types=1);

/**
 * Enterprise Universal CSRF Protection Helper
 * 
 * Provides cryptographic CSRF token generation, form field injection,
 * and robust constant-time verification across all platforms and tenants.
 * Strictly compliant with FAANG Modular Architecture & Global Rule 3 (< 300 lines).
 * 
 * @version 1.0.0
 */

if (!function_exists('baby_katha_ensure_session_active')) {
    function baby_katha_ensure_session_active(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            if (function_exists('baby_katha_session_cookie_options')) {
                session_set_cookie_params(baby_katha_session_cookie_options());
            }
            @session_start();
        }
    }
}

if (!function_exists('baby_katha_csrf_token')) {
    function baby_katha_csrf_token(): string
    {
        baby_katha_ensure_session_active();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            try {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                $_SESSION['csrf_token'] = md5(uniqid((string)mt_rand(), true)) . sha1((string)microtime(true));
            }
        }
        $token = (string)$_SESSION['csrf_token'];
        
        // Synchronize with active portal session keys for backward compatibility
        $_SESSION['admin_csrf_token'] = $token;
        $_SESSION['employee_csrf_token'] = $token;
        $_SESSION['admin_settings_csrf'] = $token;
        $_SESSION['billing_csrf_token'] = $token;
        $_SESSION['landing_pages_csrf'] = $token;
        $_SESSION['media_csrf_token'] = $token;
        $_SESSION['admin_employees_csrf'] = $token;
        $_SESSION['tracking_hub_csrf'] = $token;

        return $token;
    }
}

if (!function_exists('baby_katha_csrf_field')) {
    function baby_katha_csrf_field(?string $token = null): string
    {
        $val = $token !== null && $token !== '' ? $token : baby_katha_csrf_token();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('baby_katha_verify_csrf')) {
    function baby_katha_verify_csrf(?string $submittedToken = null): bool
    {
        baby_katha_ensure_session_active();
        $token = $submittedToken;
        if ($token === null) {
            $token = (string)($_POST['csrf_token'] ?? ($_REQUEST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')));
            if ($token === '' && isset($_SERVER['CONTENT_TYPE']) && str_contains(strtolower($_SERVER['CONTENT_TYPE']), 'application/json')) {
                $rawBody = @file_get_contents('php://input');
                if ($rawBody) {
                    $json = @json_decode($rawBody, true);
                    if (is_array($json) && !empty($json['csrf_token'])) {
                        $token = (string)$json['csrf_token'];
                    }
                }
            }
        }

        $token = trim((string)$token);
        if ($token === '') {
            return false;
        }

        // Check against universal token and known subsystem tokens
        $validTokens = [
            $_SESSION['csrf_token'] ?? '',
            $_SESSION['admin_csrf_token'] ?? '',
            $_SESSION['employee_csrf_token'] ?? '',
            $_SESSION['superadmin_csrf_token'] ?? '',
            $_SESSION['admin_settings_csrf'] ?? '',
            $_SESSION['billing_csrf_token'] ?? '',
            $_SESSION['landing_pages_csrf'] ?? '',
            $_SESSION['media_csrf_token'] ?? '',
            $_SESSION['admin_employees_csrf'] ?? '',
            $_SESSION['tracking_hub_csrf'] ?? ''
        ];

        foreach ($validTokens as $valid) {
            if (is_string($valid) && $valid !== '' && hash_equals($valid, $token)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('baby_katha_require_csrf')) {
    function baby_katha_require_csrf(bool $throwException = false, ?string $customMessage = null): void
    {
        if (baby_katha_verify_csrf()) {
            return;
        }

        $message = $customMessage ?? 'নিরাপত্তা যাচাইকরণ ব্যর্থ হয়েছে (CSRF Token Mismatch)। দয়া করে পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';

        $isAjax = (function_exists('baby_katha_request_is_ajax') && baby_katha_request_is_ajax())
            || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains(strtolower($_SERVER['HTTP_ACCEPT']), 'application/json'))
            || preg_match('#/(?:ajax_|api_|api/)#i', (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''));

        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'    => false,
                'status'     => 'error',
                'csrf_error' => true,
                'message'    => $message
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($throwException) {
            throw new RuntimeException($message);
        }

        http_response_code(403);
        ?>
        <!DOCTYPE html>
        <html lang="bn">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>নিরাপত্তা যাচাইকরণ - KhajuraBazar</title>
            <script src="https://cdn.tailwindcss.com"></script>
        </head>
        <body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4 font-sans">
            <div class="max-w-md w-full bg-slate-800 border border-slate-700 rounded-2xl p-6 shadow-2xl text-center space-y-4">
                <div class="w-14 h-14 bg-rose-500/10 text-rose-400 border border-rose-500/20 rounded-2xl flex items-center justify-center mx-auto text-2xl font-bold">⚠️</div>
                <h2 class="text-lg font-bold text-white">নিরাপত্তা যাচাইকরণ ব্যর্থ (CSRF)</h2>
                <p class="text-xs text-slate-400 leading-relaxed"><?= htmlspecialchars($message) ?></p>
                <div class="pt-2">
                    <button onclick="window.location.reload();" class="inline-block px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-md transition cursor-pointer">🔄 পেজ রিফ্রেশ করুন</button>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
