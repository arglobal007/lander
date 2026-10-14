<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$sessionKey = 'employee_data';
if (!empty($_SESSION[$sessionKey]['id'])) {
    lander_redirect('employee/dashboard.php');
}

if (empty($_SESSION['employee_login_csrf'])) {
    $_SESSION['employee_login_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_login_csrf'];

$errorMessage = '';
$submittedEmail = '';
$genericCredentialsError = 'অবৈধ ইমেইল বা পাসওয়ার্ড। অনুগ্রহ করে আবার চেষ্টা করুন।';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = trim((string)($_POST['email'] ?? ''));
    $submittedPassword = (string)($_POST['password'] ?? '');
    $submittedToken = (string)($_POST['csrf_token'] ?? '');

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        $errorMessage = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
    } elseif (!filter_var($submittedEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = $genericCredentialsError;
    } elseif ($submittedPassword === '') {
        $errorMessage = $genericCredentialsError;
    } else {
        try {
            $pdo = baby_katha_db();
            $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            if ($activeHostTenantId > 1) {
                $stmt = $pdo->prepare(
                    'SELECT id, name, email, password_hash, role_id, tenant_id, is_active FROM employees WHERE email = :email AND tenant_id = :host_tid LIMIT 1'
                );
                $stmt->execute(['email' => $submittedEmail, 'host_tid' => $activeHostTenantId]);
            } else {
                // On master domain, authenticate employee across tenants (prioritizing master if duplicate email)
                $stmt = $pdo->prepare(
                    'SELECT id, name, email, password_hash, role_id, tenant_id, is_active FROM employees WHERE email = :email ORDER BY (tenant_id = 1) DESC, id ASC LIMIT 1'
                );
                $stmt->execute(['email' => $submittedEmail]);
            }
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);

            $isAuthenticated = false;
            if ($employee !== false) {
                $hashedPassword = (string)($employee['password_hash'] ?? '');
                if ($hashedPassword !== '' && password_verify($submittedPassword, $hashedPassword)) {
                    if ((int)($employee['is_active'] ?? 0) === 1) {
                        $isAuthenticated = true;
                    }
                }
            }

            if (!$isAuthenticated) {
                $errorMessage = $genericCredentialsError;
            } else {
                if (password_needs_rehash((string)$employee['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($submittedPassword, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare('UPDATE employees SET password_hash = :hash WHERE id = :id');
                    $updateStmt->execute([
                        'hash' => $newHash,
                        'id' => (int)$employee['id'],
                    ]);
                }

                session_regenerate_id(true);
                $_SESSION[$sessionKey] = [
                    'id'        => (int)$employee['id'],
                    'name'      => (string)$employee['name'],
                    'email'     => (string)$employee['email'],
                    'role_id'   => (int)$employee['role_id'],
                    'tenant_id' => (int)($employee['tenant_id'] ?? 1),
                ];
                $_SESSION['active_tenant_id'] = (int)($employee['tenant_id'] ?? 1);

                unset($_SESSION['employee_login_csrf']);
                lander_redirect('employee/dashboard.php');
            }
        } catch (Throwable $exception) {
            if (APP_LOG_DEBUG) {
                error_log('[employee/login.php] ' . $exception->getMessage());
            }
            $errorMessage = 'সিস্টেমে ত্রুটি হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
        }
    }
}

function employee_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Portal | KhajuraBazar</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <link rel="alternate icon" href="../favicon.ico" />
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    
    <!-- Precompiled Production Tailwind CSS & Google Fonts -->
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>
        :root {
            --brand-color: #FF6FA5;
            --brand-light: #FFC8DD;
            --brand-dark: #E2568D;
            --base-bg: #FFF8FB;
            --base-text: #2B2B2B;
        }
        body, .font-sans {
            font-family: 'Inter', 'Noto Sans Bengali', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Nirmala UI', sans-serif !important;
            background-color: #FFF8FB;
            color: #2B2B2B;
        }
        .bg-base-bg { background-color: #FFF8FB; }
        .text-base-text { color: #2B2B2B; }
        .text-base-text\/70 { color: rgba(43, 43, 43, 0.7); }
        .text-base-text\/60 { color: rgba(43, 43, 43, 0.6); }
        .text-base-text\/50 { color: rgba(43, 43, 43, 0.5); }
        .text-base-text\/90 { color: rgba(43, 43, 43, 0.9); }
        .bg-base-bg\/60 { background-color: rgba(255, 248, 251, 0.6); }
        .placeholder\:text-base-text\/50::-moz-placeholder { color: rgba(43, 43, 43, 0.5); }
        .placeholder\:text-base-text\/50::placeholder { color: rgba(43, 43, 43, 0.5); }
        .text-brand { color: #FF6FA5; }
        .bg-brand { background-color: #FF6FA5; }
        .border-brand { border-color: #FF6FA5; }
        .text-brand-dark { color: #E2568D; }
        .bg-brand-dark { background-color: #E2568D; }
        .hover\:bg-brand-dark:hover { background-color: #E2568D; }
        .text-brand-dark\/70 { color: rgba(226, 86, 141, 0.7); }
        .border-brand\/30 { border-color: rgba(255, 111, 165, 0.3); }
        .focus\:border-brand:focus { border-color: #FF6FA5; }
        .focus\:ring-brand\/30:focus { --tw-ring-color: rgba(255, 111, 165, 0.3); }
        .focus\:ring-brand\/40:focus { --tw-ring-color: rgba(255, 111, 165, 0.4); }
        .bg-brand-light\/40 { background-color: rgba(255, 200, 221, 0.4); }
        .border-brand-light\/60 { border-color: rgba(255, 200, 221, 0.6); }
        .shadow-soft { box-shadow: 0 25px 70px rgba(255, 111, 165, 0.25); }
        .shadow-soft\/50 { box-shadow: 0 25px 70px rgba(255, 111, 165, 0.125); }
    </style>
</head>
<body class="min-h-screen bg-base-bg flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-4xl space-y-8">
        <!-- 1-Tap PWA Install Bar -->
        <div id="staff-app-install-btn" class="hidden cursor-pointer rounded-2xl bg-gradient-to-r from-rose-600 to-pink-600 p-3.5 text-white shadow-lg flex items-center justify-between gap-3 active:scale-98 transition-transform">
          <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white font-black text-lg">ক</div>
            <div>
              <div class="text-xs font-black tracking-wide">KB Desk অ্যাপ ইনস্টল করুন</div>
              <div class="text-[11px] text-rose-100">Facebook/YouTube-এর মতো ফোনের হোমস্ক্রিন থেকে চালান</div>
            </div>
          </div>
          <button type="button" class="shrink-0 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-rose-600 shadow-sm">ইনস্টল</button>
        </div>

        <div class="text-center space-y-3">
            <p class="inline-flex items-center gap-2 rounded-full border border-brand/30 bg-white/70 px-4 py-2 text-sm text-brand-dark shadow-soft/50">
                সততা ও নিষ্ঠাই আমাদের শক্তি
            </p>
            <h1 class="text-3xl font-semibold text-brand-dark">কর্মী পোর্টালে প্রবেশ করুন</h1>
            <p class="text-base text-base-text/70">সততা ও নিষ্ঠার সাথে আপনার কাজ শুরু করুন। আপনার প্রতিটি কাজই আমানত।</p>
        </div>
        <div class="grid gap-8 md:grid-cols-2">
            <div class="rounded-3xl bg-white/90 p-8 shadow-soft ring-1 ring-white/50">
                <div class="space-y-4">
                    <p class="text-sm uppercase tracking-[0.2em] text-brand-dark/70">প্রেরণার বাণী</p>
                    <blockquote class="rounded-2xl border border-brand-light/60 bg-brand-light/40 p-5 text-base text-base-text/90 leading-relaxed">
                        “নিশ্চয়ই আল্লাহ কোনো সম্প্রদায়ের অবস্থা পরিবর্তন করেন না, যতক্ষণ না তারা নিজেদের অবস্থা নিজেরা পরিবর্তন করে।”<br>
                        <span class="mt-3 block text-sm font-medium text-brand-dark">— সূরা আর-রাদ, আয়াত: ১১</span>
                    </blockquote>
                    <p class="text-sm text-base-text/70">এই পোর্টাল আপনার আস্থার প্রতীক। অনুগ্রহ করে দায়িত্বশীলভাবে ব্যবহারের প্রতিশ্রুতি দিন।</p>
                </div>
            </div>
            <div class="rounded-3xl bg-white p-8 shadow-soft ring-1 ring-white/60">
                <h2 class="text-2xl font-semibold text-brand-dark mb-6">Employee Area Login</h2>
                <?php if ($errorMessage !== ''): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <?= employee_escape($errorMessage); ?>
                    </div>
                <?php endif; ?>
                <form action="login.php" method="post" class="space-y-5" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= employee_escape($csrfToken); ?>">
                    <div class="space-y-2">
                        <label for="email" class="text-sm font-semibold text-base-text">ইমেইল</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= employee_escape($submittedEmail); ?>"
                            placeholder="you@example.com"
                            autocomplete="username email"
                            required
                            class="w-full rounded-2xl border border-brand-light/60 bg-base-bg/60 px-4 py-3 text-base text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                        >
                    </div>
                    <div class="space-y-2">
                        <label for="password" class="text-sm font-semibold text-base-text">পাসওয়ার্ড</label>
                        <div class="relative">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="********"
                                autocomplete="current-password"
                                required
                                class="w-full rounded-2xl border border-brand-light/60 bg-base-bg/60 pl-4 pr-12 py-3 text-base text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                            >
                            <button
                                type="button"
                                onclick="togglePasswordVisibility('password', this)"
                                tabindex="-1"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-base-text/50 hover:text-brand-dark focus:outline-none p-1 transition cursor-pointer"
                                title="পাসওয়ার্ড দেখুন বা লুকান"
                                aria-label="Toggle password visibility"
                            >
                                <i class="fa-solid fa-eye text-base"></i>
                            </button>
                        </div>
                    </div>
                    <button
                        type="submit"
                        class="w-full rounded-2xl bg-brand px-5 py-3 text-base font-semibold text-white shadow-soft transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand/40 focus:ring-offset-2 focus:ring-offset-white"
                    >
                        সাইন ইন করুন
                    </button>
                    <p class="text-center text-xs text-base-text/60">প্রবেশ করতে সমস্যা হলে অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
                </form>
            </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPass ? 'fa-solid fa-eye-slash text-base text-brand-dark' : 'fa-solid fa-eye text-base text-base-text/50';
            }
        }
    </script>
</body>
</html>
