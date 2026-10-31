<?php
declare(strict_types=1);

/**
 * Marketing Portal Login Controller & Screen
 * Unified authentication for Admins, Media Buyers & Staff
 * Strictly < 190 lines (FAANG standard).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

if (marketing_current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$csrfToken = marketing_csrf_token();
$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');

    if (!marketing_verify_csrf($submittedCsrf)) {
        $error = 'নিরাপত্তা টোকেন (CSRF) ত্রুটি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($emailInput === '' || $password === '') {
        $error = 'অনুগ্রহ করে ইমেইল ও পাসওয়ার্ড দুটোই প্রদান করুন।';
    } else {
        try {
            $pdo = baby_katha_db();
            $authenticated = false;
            $userData = null;

            // 1. Check Admin Users
            $st = $pdo->prepare('SELECT id, name, email, password_hash FROM admin_users WHERE email = ? LIMIT 1');
            $st->execute([$emailInput]);
            $admin = $st->fetch(PDO::FETCH_ASSOC);
            if ($admin && password_verify($password, (string)$admin['password_hash'])) {
                $authenticated = true;
                $userData = [
                    'id'    => (int)$admin['id'],
                    'name'  => (string)$admin['name'],
                    'email' => (string)$admin['email'],
                    'role'  => 'admin',
                    'badge' => 'Admin Boss'
                ];
            }

            // 2. Check Employees Table
            if (!$authenticated) {
                $empSt = $pdo->prepare('SELECT id, name, email, password_hash, is_active FROM employees WHERE email = ? LIMIT 1');
                $empSt->execute([$emailInput]);
                $emp = $empSt->fetch(PDO::FETCH_ASSOC);
                if ($emp && password_verify($password, (string)$emp['password_hash'])) {
                    if ((int)($emp['is_active'] ?? 1) === 1) {
                        $authenticated = true;
                        $userData = [
                            'id'    => (int)$emp['id'],
                            'name'  => (string)$emp['name'],
                            'email' => (string)$emp['email'],
                            'role'  => 'marketer',
                            'badge' => 'Media Buyer'
                        ];
                    } else {
                        $error = 'আপনার একাউন্টটি সাময়িকভাবে নিষ্ক্রিয় করা আছে।';
                    }
                }
            }

            if ($authenticated && $userData !== null) {
                $_SESSION['marketing_user'] = $userData;
                $redirectTo = !empty($_GET['redirect']) ? urldecode((string)$_GET['redirect']) : 'dashboard.php';
                header('Location: ' . $redirectTo);
                exit;
            } elseif ($error === '') {
                $error = 'ভুল ইমেইল বা পাসওয়ার্ড। দয়া করে আবার চেষ্টা করুন।';
            }
        } catch (Throwable $e) {
            $error = 'লগইন প্রক্রিয়ায় ত্রুটি: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>মার্কেটিং পোর্টাল লগইন | Khajurabazar Growth Suite</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', 'Hind Siliguri', sans-serif; }
        .gradient-brand { background: linear-gradient(135deg, #f97316 0%, #ea580c 50%, #c2410c 100%); }
    </style>
</head>
<body class="h-full flex items-center justify-center p-4 antialiased text-slate-100 selection:bg-orange-500">
    <div class="w-full max-w-md">
        <!-- Brand Header -->
        <div class="text-center mb-6">
            <div class="inline-flex w-14 h-14 rounded-2xl gradient-brand items-center justify-center text-white shadow-xl shadow-orange-500/25 text-2xl font-black mb-3">
                <i class="fa-solid fa-rocket"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">Khajurabazar Growth Suite</h1>
            <p class="text-xs text-orange-400 font-bold uppercase tracking-wider mt-1">
                মিডিয়া বায়িং, অ্যাড স্পেন্ড ও ক্যাম্পেইন কমান্ড সেন্টার
            </p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-2xl shadow-black/80">
            <?php if ($error !== ''): ?>
                <div class="mb-5 p-3 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                <div>
                    <label for="marketing_email" class="block text-xs font-bold text-slate-300 mb-1.5">ইমেইল ঠিকানা</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                        <input type="email" id="marketing_email" name="email" autocomplete="username email" required value="<?php echo htmlspecialchars($emailInput); ?>"
                               placeholder="admin@khajurabazar.store"
                               class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-300 mb-1.5">পাসওয়ার্ড</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                        <input type="password" id="password" name="password" autocomplete="current-password" required
                               placeholder="••••••••"
                               class="w-full pl-9 pr-11 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" tabindex="-1" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-orange-400 focus:outline-none p-1 transition cursor-pointer" title="পাসওয়ার্ড দেখুন বা লুকান" aria-label="Toggle password visibility">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 active:scale-[0.99] transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    <span>মার্কেটিং পোর্টালে প্রবেশ করুন</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-800/80 text-center text-[11px] text-slate-500">
                অ্যাডমিন বা মিডিয়া বায়ার উভয় একাউন্ট থেকেই সরাসরি লগইন করা যাবে।
            </div>
        </div>

        <div class="mt-6 text-center text-xs text-slate-600">
            &larr; <a href="../" class="hover:text-orange-400 underline">স্টোরফ্রন্ট ভিজিট করুন</a>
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
                icon.className = isPass ? 'fa-solid fa-eye-slash text-xs text-orange-400' : 'fa-solid fa-eye text-xs text-slate-500';
            }
        }
    </script>
</body>
</html>
