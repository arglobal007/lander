<?php
declare(strict_types=1);

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/i18n_helper.php';
require_once __DIR__ . '/includes/services/tracking_service.php';

$pdo = baby_katha_db();
$query = trim((string)($_GET['q'] ?? $_GET['order'] ?? $_POST['q'] ?? ''));
$result = null;

if ($query !== '') {
    $currentTenant = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
    $result = TrackingService::track($pdo, $query, $currentTenant);
}

require_once __DIR__ . '/includes/components/store_data.php';
$trackStore = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$pageTitle = lander_t('track_parcel_title', 'Track Your Parcel', 'অর্ডার ও পার্সেল ট্র্যাক করুন') . ' | ' . ($trackStore['name'] ?? 'Online Shop');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', 'Hind Siliguri', sans-serif; }</style>
    <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"></script>
</head>
<body class="bg-neutral-50 text-neutral-800 min-h-screen flex flex-col justify-between">

    <?php require __DIR__ . '/includes/components/header.php'; ?>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 py-8 sm:py-12">
        <!-- Title & Search Hero -->
        <div class="text-center max-w-xl mx-auto mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 text-2xl mb-4 shadow-sm">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-neutral-900 tracking-tight" data-i18n="track_parcel_title">
                <?= lander_t('track_parcel_title', 'Track Your Parcel', 'আপনার পার্সেল ট্র্যাক করুন') ?>
            </h1>
            <p class="text-sm text-neutral-500 mt-2" data-i18n="track_desc">
                <?= lander_t('track_desc', 'Enter your 11-digit phone number or order code to see live status.', 'অর্ডার দেওয়ার সময় যে ১১-ডিজিটের মোবাইল নম্বর বা অর্ডার কোড দিয়েছেন, তা দিয়ে লাইভ স্ট্যাটাস দেখুন।') ?>
            </p>

            <!-- Search Form -->
            <form role="search" method="GET" action="track.php" class="mt-6 flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <label for="track_search_input" class="sr-only" data-i18n="track_input_label"><?= lander_t('track_input_label', 'Track by phone number or order code', 'মোবাইল নম্বর বা অর্ডার কোড দিয়ে ট্র্যাক করুন') ?></label>
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-neutral-400"></i>
                    <input 
                        type="text" 
                        id="track_search_input"
                        name="q" 
                        value="<?= htmlspecialchars($query) ?>" 
                        aria-label="<?= htmlspecialchars(lander_t('track_input_ph', 'e.g. 01712345678 or #ORD-XXXXXX', 'যেমন: 01712345678 অথবা #ORD-XXXXXX')) ?>"
                        placeholder="<?= htmlspecialchars(lander_t('track_input_ph', 'e.g. 01712345678 or #ORD-XXXXXX', 'যেমন: 01712345678 অথবা #ORD-XXXXXX')) ?>" 
                        data-i18n-placeholder="track_input_ph"
                        autocomplete="off"
                        oninput="this.value = this.value.replace(/[০-৯]/g, function(d){ return {'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'}[d] || d; });"
                        required
                        class="w-full pl-11 pr-4 py-3 bg-white border border-neutral-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 shadow-sm"
                    >
                </div>
                <button 
                    type="submit" 
                    class="px-6 py-3 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-location-crosshairs"></i> <span data-i18n="track_btn"><?= lander_t('track_btn', 'Track Now', 'ট্র্যাক করুন') ?></span>
                </button>
            </form>
        </div>

        <!-- Tracking Results Section -->
        <?php if ($result !== null): ?>
            <?php if (!$result['ok']): ?>
                <!-- Not Found State -->
                <div class="bg-white rounded-2xl border border-neutral-200 p-8 text-center max-w-lg mx-auto shadow-sm">
                    <div class="w-14 h-14 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto mb-3 text-xl">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <h3 class="text-lg font-bold text-neutral-800" data-i18n="no_info_found"><?= lander_t('no_info_found', 'No tracking information found', 'কোনো তথ্য পাওয়া যায়নি') ?></h3>
                    <p class="text-sm text-neutral-500 mt-1"><?= htmlspecialchars($result['error']) ?></p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a href="tel:01836291136" class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-lg hover:bg-emerald-700 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-phone"></i> <span data-i18n="customer_care"><?= lander_t('customer_care', 'Customer Care', 'কাস্টমার কেয়ার') ?></span>
                        </a>
                        <a href="/" data-i18n="back_to_home" class="px-4 py-2 bg-neutral-100 text-neutral-700 text-xs font-semibold rounded-lg hover:bg-neutral-200 transition">
                            <?= lander_t('back_to_home', 'Back to Home', 'হোমপেজে ফিরুন') ?>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Found Orders List Component -->
                <div class="space-y-6">
                    <?php foreach ($result['orders'] as $ord): ?>
                        <?php require __DIR__ . '/includes/components/tracking/order_tracking_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Default Helper Info Component -->
            <?php require __DIR__ . '/includes/components/tracking/track_features_banner.php'; ?>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/includes/components/footer.php'; ?>
    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>

</body>
</html>
