<?php
declare(strict_types=1);

/**
 * Sector: Pixel & Tracking Profiles Hub (FAANG Modern Tailwind Edition)
 * Meta CAPI, Google Analytics & TikTok Pixel Management.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

require_once __DIR__ . '/includes/header.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// CSRF Initialization
if (empty($_SESSION['tracking_profile_csrf'])) {
    $_SESSION['tracking_profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['tracking_profile_csrf'];

$storeName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $gs = baby_katha_general_settings($activeTenantId);
    if (!empty($gs['site_name'])) $storeName = (string)$gs['site_name'];
}

// Fetch profiles strictly for active tenant (Zero cross-tenant leakage)
$profiles = [];
try {
    if ($activeTenantId > 1) {
        $stmt = $pdo->prepare("SELECT * FROM tracking_profiles WHERE tenant_id = ? ORDER BY id DESC");
        $stmt->execute([$activeTenantId]);
        $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } else {
        $stmt = $pdo->query("SELECT * FROM tracking_profiles WHERE (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0) ORDER BY id DESC");
        $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    $profiles = [];
}

// Prepare data for JS
$jsProfiles = [];
foreach ($profiles as $p) {
    $config = json_decode((string)($p['platform_config'] ?? '{}'), true) ?: [];
    $pixelId = (string)($config['meta']['data']['pixel_id'] ?? '');
    $testEventCode = (string)($config['meta']['data']['test_event_code'] ?? '');
    $jsProfiles[] = [
        'id' => (int)$p['id'],
        'name' => (string)($p['profile_name'] ?? 'Untitled Profile'),
        'pixel_id' => $pixelId,
        'test_event_code' => $testEventCode,
        'platforms' => [
            'meta' => !empty($config['meta']['enabled']),
            'google' => !empty($config['google']['enabled']),
            'tiktok' => !empty($config['tiktok']['enabled'])
        ]
    ];
}
?>

<div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8 pb-20 sm:pb-8 space-y-6">
    <!-- 1. Clean White & Orange Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200 p-4 sm:p-6 text-slate-900 shadow-sm">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-md shadow-orange-500/20 shrink-0">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">পিক্সেল ও ট্র্যাকিং প্রোফাইলস</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider whitespace-nowrap shrink-0"><?= htmlspecialchars($storeName) ?></span>
                        <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap shrink-0">CAPI Live</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">মেটা কনভার্সন এপিআই (CAPI), গুগল ট্যাগ ম্যানেজার ও টিকটক পিক্সেল সেন্ট্রাল কনফিগারেশন</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a href="tracking_health.php" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl text-xs font-bold text-rose-700 transition shadow-sm flex items-center gap-1.5 active:scale-95 whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-heart-pulse text-rose-500"></i> হেলথ মনিটর
                </a>
                <a href="manage_tracking_profile.php" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 rounded-xl text-xs font-bold text-white transition shadow-md flex items-center gap-1.5 active:scale-95 whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-circle-plus"></i> নতুন প্রোফাইল তৈরি
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Search & Summary Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="relative flex-1 max-w-md" role="search">
            <label for="profileSearchInput" class="sr-only">প্রোফাইলের নাম বা পিক্সেল আইডি দিয়ে খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-2.5 text-slate-400 text-xs" aria-hidden="true"></i>
            <input type="text" id="profileSearchInput" name="profile_search" oninput="filterProfiles(this.value)" placeholder="প্রোফাইলের নাম বা Pixel ID দিয়ে খুঁজুন..." autocomplete="off" aria-label="প্রোফাইলের নাম বা পিক্সেল আইডি দিয়ে খুঁজুন" class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
        </div>
        <div class="text-xs text-slate-500 font-bold flex items-center gap-2">
            <span>মোট প্রোফাইল:</span>
            <span id="profileCountBadge" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-black font-mono"><?= count($jsProfiles) ?></span>
        </div>
    </div>

    <!-- 3. Profiles Grid / List Container -->
    <div id="profileListContainer" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
        <!-- Rendered via JavaScript -->
    </div>
</div>

<?php require __DIR__ . '/includes/components/tracking/tracking_delete_modal.php'; ?>

<script>
window.trackingProfilesData = <?= json_encode($jsProfiles, JSON_UNESCAPED_SLASHES) ?>;
window.trackingProfilesCsrf = <?= json_encode($csrfToken) ?>;
</script>
<script src="assets/js/admin_tracking_profiles.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_tracking_profiles.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
