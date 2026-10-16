<?php
declare(strict_types=1);

/**
 * VIP Enterprise Operations Gateway — Dual-Sector Desktop & Mobile Portal
 * Modular FAANG architecture respecting Rule 3 (< 300 lines limit).
 * 
 * @version 2.3.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/superadmin/includes/auth.php';
require_once __DIR__ . '/includes/services/tenant_resolver_service.php';
require_once __DIR__ . '/includes/services/staff_auth_service.php';

$pdo = baby_katha_db();
$currentTenant = TenantResolverService::resolve($pdo);
$tenantId = (int)($currentTenant['id'] ?? 1);
$storeName = trim((string)($currentTenant['name'] ?? 'KhajuraBazar'));
$storeInitial = mb_substr($storeName, 0, 1, 'UTF-8');
$storeDomain = !empty($currentTenant['custom_domain']) ? $currentTenant['custom_domain'] : (!empty($currentTenant['subdomain']) ? $currentTenant['subdomain'] . '.khajurabazar.store' : 'khajurabazar.store');

// 1. Auto-Redirect if Already Logged In
if (superadmin_current() !== null) {
    lander_redirect('superadmin/');
}
if (baby_katha_current_admin() !== null) {
    lander_redirect('admin/index.php');
}
if (!empty($_SESSION['employee_data']['id'])) {
    lander_redirect('employee/dashboard.php');
}

// 2. CSRF & Sector Setup
if (empty($_SESSION['staff_login_csrf'])) {
    $_SESSION['staff_login_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['staff_login_csrf'];
$errorMessage = '';
$submittedEmail = '';

$activeSector = 'employee';
if (isset($_GET['sector'])) {
    $activeSector = strtolower(trim((string)$_GET['sector'])) === 'admin' ? 'admin' : 'employee';
} elseif (isset($_GET['tab'])) {
    $activeSector = strtolower(trim((string)$_GET['tab'])) === 'admin' ? 'admin' : 'employee';
}

// 3. Process Authentication via StaffAuthService
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = strtolower(trim((string)($_POST['email'] ?? '')));
    $submittedPassword = (string)($_POST['password'] ?? '');
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    $activeSector = strtolower(trim((string)($_POST['sector'] ?? 'employee'))) === 'admin' ? 'admin' : 'employee';

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        $errorMessage = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
    } elseif ($submittedEmail === '' || $submittedPassword === '') {
        $errorMessage = 'অনুগ্রহ করে ইমেইল ও পাসওয়ার্ড দুটোই প্রদান করুন।';
    } else {
        $res = ($activeSector === 'admin')
            ? StaffAuthService::authenticateAdmin($pdo, $submittedEmail, $submittedPassword, $tenantId)
            : StaffAuthService::authenticateEmployee($pdo, $submittedEmail, $submittedPassword, $tenantId);

        if (!empty($res['success']) && !empty($res['redirect'])) {
            lander_redirect($res['redirect']);
        } else {
            $errorMessage = $res['error'] ?? 'অবৈধ ইমেইল বা পাসওয়ার্ড।';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="min-h-full bg-[#070b14]">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title><?= htmlspecialchars($storeName) ?> — ভিআইপি কর্মী ও অ্যাডমিন পোর্টাল</title>
  
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />
  <link rel="alternate icon" href="favicon.ico" />
  <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
  
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Hind Siliguri', 'Inter', system-ui, -apple-system, sans-serif; }
    .glass-panel { background: rgba(15, 23, 42, 0.75); backdrop-filter: blur(24px); border: 1px solid rgba(255, 255, 255, 0.08); }
    .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.06); }
    .glow-rose { box-shadow: 0 0 50px -10px rgba(225, 29, 72, 0.25); }
    .glow-amber { box-shadow: 0 0 50px -10px rgba(245, 158, 11, 0.25); }
  </style>
</head>
<body class="min-h-screen relative flex flex-col justify-between py-4 sm:py-6 px-4 sm:px-6 lg:px-8 text-slate-100 antialiased selection:bg-rose-500 selection:text-white overflow-x-hidden">

  <!-- Ambient Luxury Background Glows -->
  <div id="ambient-glow" class="fixed inset-0 pointer-events-none z-0 transition-all duration-700 <?= $activeSector === 'admin' ? 'bg-[radial-gradient(ellipse_at_top,_rgba(245,158,11,0.15)_0%,_rgba(7,11,20,0)_60%)]' : 'bg-[radial-gradient(ellipse_at_top,_rgba(225,29,72,0.15)_0%,_rgba(7,11,20,0)_60%)]' ?>"></div>

  <!-- Top 1-Tap PWA Install Bar -->
  <div class="relative z-10 mx-auto w-full max-w-6xl">
    <div id="staff-app-install-btn" class="hidden cursor-pointer mb-4 rounded-2xl bg-gradient-to-r from-rose-600 via-rose-500 to-pink-600 p-3 text-white shadow-lg shadow-rose-600/30 flex items-center justify-between gap-3 active:scale-98 transition-transform">
      <div class="flex items-center gap-3">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white font-black text-base"><?= htmlspecialchars($storeInitial) ?></div>
        <div>
          <div class="text-xs font-black"><?= htmlspecialchars($storeName) ?> অ্যাপ ইনস্টল করুন</div>
          <div class="text-[11px] text-rose-100">ডেস্কটপ ও মোবাইলে অ্যাপের মতো হোমস্ক্রিন থেকে চালান</div>
        </div>
      </div>
      <button type="button" class="shrink-0 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-rose-600 shadow-sm">ইনস্টল</button>
    </div>
  </div>

  <!-- Main Container: Dual-Column Desktop Mode & Mobile Responsive -->
  <main class="relative z-10 w-full max-w-6xl mx-auto my-auto py-2 sm:py-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">

      <!-- Left Column: VIP Brand & Operations Showcase -->
      <?php require_once __DIR__ . '/includes/components/staff_showcase.php'; ?>

      <!-- Right Column: VIP Login Gateway Card -->
      <?php require_once __DIR__ . '/includes/components/staff_login_card.php'; ?>

    </div>
  </main>

  <!-- Bottom VIP Footer -->
  <footer class="relative z-10 w-full max-w-6xl mx-auto py-2 text-center text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-800/50 mt-4">
    <div class="flex items-center gap-2 text-slate-400 font-medium">
      <span><?= htmlspecialchars($storeName) ?></span>
      <span class="text-slate-700">•</span>
      <span>Enterprise Cloud Node v3.27.0</span>
    </div>
    <div class="text-[11px] text-slate-500">
      <i class="fa-solid fa-lock text-[9px] text-emerald-400 mr-1"></i> End-to-End SSL Enforced
    </div>
  </footer>

  <script>
    window.__STAFF_PORTAL_DOMAIN = <?= json_encode($storeDomain, JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="assets/js/staff_portal.js"></script>
</body>
</html>
