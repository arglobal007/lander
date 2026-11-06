<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Console Login
 * FAANG Modular Architecture - Strictly < 160 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
$pdo = baby_katha_db();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in as partner
if (!empty($_SESSION['partner_data']['id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (empty($_SESSION['partner_login_csrf'])) {
    $_SESSION['partner_login_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['partner_login_csrf'] ?? '', $token)) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর। অনুগ্রহ করে পেজ রিফ্রেশ করুন।';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'ইমেইল ও পাসওয়ার্ড প্রদান করুন।';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM employees WHERE email = :email AND is_active = 1 LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, (string)$user['password_hash'])) {
                // Check if Partner
                $isPartner = !empty($user['is_partner']) || (($user['role_key'] ?? '') === 'partner_admin');
                
                if (!$isPartner) {
                    // Regular Employee -> Redirect to Employee Portal
                    $_SESSION['employee_data'] = $user;
                    header('Location: ../employee/dashboard.php');
                    exit;
                }

                // Partner Login Success
                $_SESSION['partner_data'] = [
                    'id'               => (int)$user['id'],
                    'name'             => (string)$user['name'],
                    'email'            => (string)$user['email'],
                    'phone'            => (string)($user['phone'] ?? ''),
                    'role_key'         => (string)($user['role_key'] ?? 'partner_admin'),
                    'is_partner'       => 1,
                    'profit_share_pct' => (float)($user['profit_share_pct'] ?? 50.00),
                    'pathao_store_id'  => (int)($user['pathao_store_id'] ?? 0),
                    'branch_id'        => (int)($user['branch_id'] ?? 0),
                    'tenant_id'        => (int)($user['tenant_id'] ?? 1),
                ];

                unset($_SESSION['partner_login_csrf']);
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'ভুল ইমেইল বা পাসওয়ার্ড। অনুগ্রহ করে পুনরায় চেষ্টা করুন।';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পার্টনার অ্যাডমিন কনসোল লগইন | KhajuraBazar</title>
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="h-full flex items-center justify-center p-4 antialiased selection:bg-emerald-500 selection:text-white">

    <div class="w-full max-w-md p-8 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-400 text-white shadow-xl shadow-emerald-500/20 text-2xl mb-2">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <h1 class="text-2xl font-black text-white">পার্টনার অ্যাডমিন কনসোল</h1>
            <p class="text-xs text-slate-400">আপনার ব্রাঞ্চ ও সাব-টিম পরিচালনার এক্সক্লুসিভ পোর্টাল</p>
        </div>

        <?php if ($error): ?>
        <div class="p-3.5 rounded-xl text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/30 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['partner_login_csrf']) ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">পার্টনার ইমেইল অ্যাড্রেস</label>
                <div class="relative">
                    <i class="fa-regular fa-envelope absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                    <input type="email" name="email" required placeholder="partner@mistyrani.store" 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">লগইন পাসওয়ার্ড</label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-3.5 top-3.5 text-slate-500 text-xs"></i>
                    <input type="password" name="password" required placeholder="••••••••" 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30 transition-all flex items-center justify-center gap-2">
                <span>লগইন করুন</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <div class="text-center pt-2 border-t border-slate-800 text-xs text-slate-500">
            <span>আপনি কি সাধারণ কর্মী? </span>
            <a href="../employee/login.php" class="text-emerald-400 hover:underline font-semibold">এমপ্লয়ি পোর্টাল</a>
        </div>
    </div>

</body>
</html>
