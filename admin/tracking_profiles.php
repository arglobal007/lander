<?php
declare(strict_types=1);

/**
 * Sector: Pixel & Tracking Profiles Hub (FAANG Modern Tailwind Edition)
 * Meta CAPI, Google Analytics & TikTok Pixel Management.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/includes/header.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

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
    $jsProfiles[] = [
        'id' => (int)$p['id'],
        'name' => (string)($p['profile_name'] ?? 'Untitled Profile'),
        'platforms' => [
            'meta' => !empty($config['meta']['enabled']),
            'google' => !empty($config['google']['enabled']),
            'tiktok' => !empty($config['tiktok']['enabled'])
        ]
    ];
}
?>

<div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">
    <!-- Top Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-orange-600 uppercase tracking-wider">
                <i class="fa-solid fa-bullseye"></i> Multi-Platform Tracking
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1 flex items-center gap-2">
                <span>পিক্সেল ও ট্র্যাকিং প্রোফাইলস</span>
                <span class="text-xs bg-orange-100 text-orange-700 px-2.5 py-0.5 rounded-full font-bold">CAPI Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                মেটা কনভার্সন এপিআই (CAPI), গুগল ট্যাগ ম্যানেজার ও টিকটক পিক্সেল সেন্ট্রাল কনফিগারেশন।
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="tracking_health.php" class="px-3.5 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50 transition shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-heart-pulse text-indigo-600"></i> হেলথ ও সিএপিআই মনিটর
            </a>
            <a href="manage_tracking_profile.php" class="px-4 py-2 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 rounded-xl text-xs font-bold text-white transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-circle-plus"></i> + নতুন প্রোফাইল তৈরি
            </a>
        </div>
    </div>

    <!-- Search & Summary Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="relative flex-1 max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-2.5 text-slate-400 text-xs"></i>
            <input type="text" id="profileSearchInput" oninput="filterProfiles(this.value)" placeholder="প্রোফাইলের নাম দিয়ে খুঁজুন..." class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
        </div>
        <div class="text-xs text-slate-500 font-bold flex items-center gap-2">
            <span>মোট প্রোফাইল:</span>
            <span id="profileCountBadge" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-black font-mono"><?= count($jsProfiles) ?></span>
        </div>
    </div>

    <!-- Profiles Grid / List Container -->
    <div id="profileListContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- Rendered via JavaScript -->
    </div>
</div>

<?php require __DIR__ . '/includes/components/tracking/tracking_delete_modal.php'; ?>

<script>
window.trackingProfilesData = <?= json_encode($jsProfiles, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="assets/js/admin_tracking_profiles.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_tracking_profiles.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
