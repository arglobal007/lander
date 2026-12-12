<?php
declare(strict_types=1);

/**
 * Superadmin Master Login Portal
 * 
 * @version 1.0.0
 * Line limit: < 130 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';

if (!superadmin_is_host_allowed()) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>404 Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
    exit;
}

$pdo = baby_katha_db();
TenantService::ensureSchema($pdo);

$curTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
if ($curTenantId > 1 && $curTenantId !== 2) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>404 Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
    exit;
}

if (superadmin_current() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $failKey = 'sa_login_fails_' . md5($ip);
    $attempts = (int)($_SESSION[$failKey] ?? 0);
    $lastFail = (int)($_SESSION[$failKey . '_time'] ?? 0);

    if ($attempts >= 5 && (time() - $lastFail) < 900) {
        $waitMins = (int)ceil((900 - (time() - $lastFail)) / 60);
        $error = "অতিরিক্ত ভুল চেষ্টার কারণে লগইন সাময়িকভাবে লক করা হয়েছে। {$waitMins} মিনিট পর পুনরায় চেষ্টা করুন।";
    } elseif (!superadmin_verify_csrf()) {
        $error = 'সিকিউরিটি টোকেন যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'অনুগ্রহ করে ইমেইল ও পাসওয়ার্ড প্রদান করুন।';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM `super_admins` WHERE `email` = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                unset($_SESSION[$failKey], $_SESSION[$failKey . '_time']);
                superadmin_login($user);
                $redirect = $_SESSION['superadmin_redirect'] ?? 'index.php';
                unset($_SESSION['superadmin_redirect']);
                header('Location: ' . $redirect);
                exit;
            } else {
                $_SESSION[$failKey] = $attempts + 1;
                $_SESSION[$failKey . '_time'] = time();
                $rem = max(0, 5 - ($attempts + 1));
                $error = $rem > 0 
                    ? "ভুল ইমেইল বা পাসওয়ার্ড। অবশিষ্ট সুযোগ: {$rem} বার।" 
                    : 'ভুল ইমেইল বা পাসওয়ার্ড। একাউন্ট ১৫ মিনিটের জন্য লক করা হয়েছে।';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Superadmin Login | SaaS Platform</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>body { font-family: 'Inter', system-ui, sans-serif; }</style>
</head>
<body class="bg-slate-950 text-slate-100 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full">
        <!-- Logo / Brand Header -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 bg-gradient-to-tr from-amber-500 to-amber-300 rounded-2xl flex items-center justify-center mx-auto text-2xl shadow-xl shadow-amber-500/10 mb-3">
                👑
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">SaaS Superadmin</h1>
            <p class="text-xs text-amber-400 font-bold uppercase tracking-wider mt-1">Master Command Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 md:p-8 shadow-2xl space-y-5">
            <?php if ($error): ?>
                <div class="p-3 bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold rounded-xl text-center">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                <div>
                    <label for="superadmin_email" class="block text-xs font-semibold text-slate-400 mb-1.5">সুপার-অ্যাডমিন ইমেইল</label>
                    <input type="email" id="superadmin_email" name="email" autocomplete="username email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="superadmin@khajurabazar.store" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-amber-500 transition">
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-400 mb-1.5">মাস্টার পাসওয়ার্ড</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" autocomplete="current-password" placeholder="••••••••" required class="w-full pl-4 pr-11 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-amber-500 transition">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" tabindex="-1" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-amber-400 focus:outline-none p-1 transition cursor-pointer" title="পাসওয়ার্ড দেখুন বা লুকান" aria-label="Toggle password visibility">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-600 hover:to-amber-500 text-slate-950 font-black text-xs shadow-lg transition active:scale-98">
                    মাস্টার প্যানেলে প্রবেশ করুন
                </button>
            </form>
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-6">
            KhajuraBazar SaaS Architecture • Strictly Authorized Access Only
        </p>
    </div>

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPass ? 'fa-solid fa-eye-slash text-xs text-amber-400' : 'fa-solid fa-eye text-xs text-slate-500';
            }
        }
    </script>
</body>
</html>
