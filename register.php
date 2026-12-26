<?php
declare(strict_types=1);

/**
 * Self-Service Merchant Registration & Store Launch Wizard
 * Strictly < 220 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/merchant_onboarding_service.php';

baby_katha_start_session();
$pdo = baby_katha_db();

if (empty($_SESSION['register_csrf_token'])) {
    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['register_csrf_token'];

$masterDomain = function_exists('baby_katha_master_domain') ? baby_katha_master_domain($pdo) : 'bebshabd.com';
$selectedPlan = in_array($_GET['plan'] ?? '', ['starter', 'pro', 'enterprise'], true) ? (string)$_GET['plan'] : 'pro';
$errorMsg = '';
$form = [
    'store_name' => '',
    'owner_name' => '',
    'phone'      => '',
    'email'      => '',
    'subdomain'  => '',
    'plan'       => $selectedPlan,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    $form = [
        'store_name' => trim((string)($_POST['store_name'] ?? '')),
        'owner_name' => trim((string)($_POST['owner_name'] ?? '')),
        'phone'      => trim((string)($_POST['phone'] ?? '')),
        'email'      => trim((string)($_POST['email'] ?? '')),
        'subdomain'  => trim((string)($_POST['subdomain'] ?? '')),
        'plan'       => trim((string)($_POST['plan'] ?? $selectedPlan)),
    ];

    if ($submittedCsrf === '' || !hash_equals($csrfToken, $submittedCsrf)) {
        $errorMsg = 'সেশন মেয়াদ শেষ হয়েছে। অনুগ্রহ করে পেজটি রিলোড করে আবার চেষ্টা করুন।';
    } else {
        $res = MerchantOnboardingService::registerMerchant($pdo, array_merge($form, [
            'password' => (string)($_POST['password'] ?? ''),
        ]));
        if (!empty($res['success'])) {
            header('Location: /admin/index.php?welcome=1');
            exit;
        }
        $errorMsg = (string)($res['message'] ?? 'রেজিস্ট্রেশন ব্যর্থ হয়েছে।');
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>নতুন দোকান খুলুন | BebshaBD SaaS Platform</title>
    <meta name="description" content="মাত্র ২ মিনিটে নিজের ই-কমার্স স্টোর, কাস্টম সাবডোমেইন ও অটোমেটেড কুরিয়ার হাব চালু করুন।">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', 'Noto Sans Bengali', sans-serif; }</style>
    <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between antialiased">
    <header class="border-b border-slate-800/80 bg-slate-950/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-center shadow-md shadow-amber-500/20">
                    <i class="fa-solid fa-cubes text-slate-950 text-lg"></i>
                </div>
                <span class="text-lg font-black text-white">Bebsha<span class="text-amber-400">BD</span></span>
            </a>
            <a href="/admin/login.php" class="text-xs sm:text-sm font-bold text-slate-300 hover:text-amber-400 transition">
                আগে থেকেই শপ আছে? <span class="underline text-amber-400 ml-1">লগইন করুন</span>
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-2xl bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
            <div class="text-center space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/25 text-amber-400 text-[11px] font-bold">
                    <i class="fa-solid fa-rocket"></i> ১৪ দিনের ফ্রি ট্রায়াল — কোনো কার্ড লাগবে না
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-white">আপনার অনলাইন শপ চালু করুন</h1>
                <p class="text-xs sm:text-sm text-slate-400">নিচের তথ্য দিন — সাথে সাথেই আপনার নিজস্ব স্টোর, অ্যাডমিন প্যানেল ও কুরিয়ার হাব রেডি হয়ে যাবে।</p>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-bold flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                    <span><?= htmlspecialchars($errorMsg) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">দোকানের নাম (Store Name) *</label>
                        <input type="text" name="store_name" id="regStoreName" required value="<?= htmlspecialchars($form['store_name']) ?>"
                               placeholder="যেমন: মডার্ন ফ্যাশন হাউস"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">আপনার নাম (Owner Name) *</label>
                        <input type="text" name="owner_name" required value="<?= htmlspecialchars($form['owner_name']) ?>"
                               placeholder="যেমন: তানভীর আহমেদ"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">শপের নিজস্ব লিংক (Subdomain) *</label>
                    <div class="flex items-center rounded-xl bg-slate-950 border border-slate-700 focus-within:border-amber-500 overflow-hidden">
                        <input type="text" name="subdomain" id="regSubdomain" required pattern="[a-z0-9\-]{3,30}" value="<?= htmlspecialchars($form['subdomain']) ?>"
                               placeholder="myshop"
                               class="flex-1 min-w-0 px-3.5 py-2.5 bg-transparent text-white text-sm font-mono focus:outline-none">
                        <span class="px-3 py-2.5 bg-slate-800/80 text-amber-400 text-xs font-mono font-bold border-l border-slate-700 shrink-0">.<?= htmlspecialchars($masterDomain) ?></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">মোবাইল নম্বর *</label>
                        <input type="tel" name="phone" required pattern="01[3-9]\d{8}" value="<?= htmlspecialchars($form['phone']) ?>"
                               placeholder="017XXXXXXXX"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm font-mono focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">অ্যাডমিন ইমেইল *</label>
                        <input type="email" name="email" required value="<?= htmlspecialchars($form['email']) ?>"
                               placeholder="owner@example.com"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর) *</label>
                        <input type="password" name="password" required minlength="6" placeholder="••••••••"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">প্যাকেজ নির্বাচন করুন</label>
                        <select name="plan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:border-amber-500 focus:outline-none">
                            <option value="starter" <?= $form['plan'] === 'starter' ? 'selected' : '' ?>>Starter (৳999/মাস — ১৪ দিন ফ্রি)</option>
                            <option value="pro" <?= $form['plan'] === 'pro' ? 'selected' : '' ?>>Growth Pro (৳1,999/মাস — জনপ্রিয়)</option>
                            <option value="enterprise" <?= $form['plan'] === 'enterprise' ? 'selected' : '' ?>>Enterprise (৳4,999/মাস — আনলিমিটেড)</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-sm shadow-xl shadow-amber-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                    <i class="fa-solid fa-bolt"></i>
                    <span>২ মিনিটে ফ্রি শপ তৈরি করুন</span>
                </button>
            </form>
        </div>
    </main>

    <footer class="border-t border-slate-800/80 py-5 text-center text-xs text-slate-500">
        &copy; <?= date('Y') ?> BebshaBD Platform. সর্বস্বত্ব সংরক্ষিত।
    </footer>

    <script>
        (function () {
            const nameEl = document.getElementById('regStoreName');
            const subEl = document.getElementById('regSubdomain');
            let userEditedSub = subEl.value.trim() !== '';
            subEl.addEventListener('input', () => {
                subEl.value = subEl.value.toLowerCase().replace(/[^a-z0-9\-]/g, '');
                userEditedSub = subEl.value.trim() !== '';
            });
            nameEl.addEventListener('input', () => {
                if (userEditedSub) return;
                subEl.value = nameEl.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 28);
            });
        })();
    </script>
</body>
</html>
