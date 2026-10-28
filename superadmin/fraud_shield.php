<?php
declare(strict_types=1);

/**
 * Superadmin Central Fraud Shield & Global Blacklist Hub
 * Cross-Store Fraud Protection, Chronic Returners Radar & IP/Phone Bans
 * 
 * @version 1.1.0
 * Line limit: < 210 lines (Strict FAANG Safe Buffer)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/central_fraud_service.php';

superadmin_require();
$pdo = baby_katha_db();

$feedback = '';
$feedbackType = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('superadmin_require_csrf')) {
        superadmin_require_csrf();
    }
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'add_ban') {
        $type = trim((string)($_POST['type'] ?? 'phone'));
        $value = trim((string)($_POST['value'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));
        if ($value !== '') {
            $ok = CentralFraudService::addBan($pdo, $type, $value, $reason, 'Superadmin');
            $feedback = $ok ? 'সফলভাবে গ্লোবাল ব্ল্যাকলিস্টে যুক্ত করা হয়েছে!' : 'ব্ল্যাকলিস্টে যুক্ত করতে সমস্যা হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    } elseif ($action === 'remove_ban') {
        $id = (int)($_POST['ban_id'] ?? 0);
        if ($id > 0) {
            $ok = CentralFraudService::removeBan($pdo, $id);
            $feedback = $ok ? 'ব্ল্যাকলিস্ট থেকে সফলভাবে অপসারণ করা হয়েছে।' : 'অপসারণ করতে ব্যর্থ হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    } elseif ($action === 'quick_ban_returner') {
        $phone = trim((string)($_POST['phone'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? 'একাধিক স্টোরে পার্সেল রিজেক্ট করেছে'));
        if ($phone !== '') {
            $ok = CentralFraudService::addBan($pdo, 'phone', $phone, $reason, 'Fraud Shield Auto-Lock');
            $feedback = $ok ? "নম্বরটি ({$phone}) সফলভাবে সব স্টোরে ব্লক করা হয়েছে!" : 'ব্লক করতে ব্যর্থ হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    }
}

$activeTab = trim((string)($_GET['tab'] ?? 'blacklist'));
$search = trim((string)($_GET['q'] ?? ''));
$filterType = trim((string)($_GET['type'] ?? 'all'));

$stats = CentralFraudService::getStats($pdo);
$blacklist = CentralFraudService::getBlacklist($pdo, $search, $filterType, 50, 0);
$highRiskList = CentralFraudService::getHighRiskReturners($pdo, 30);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ addModalOpen: false }">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>🛡️ সেন্ট্রাল ফ্রড শিল্ড ও গ্লোবাল ব্ল্যাকলিস্ট</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্ট স্টোরের ফেক অর্ডার ও কুরিয়ার রিটার্ন প্রতিরোধকারী সেন্ট্রাল সিকিউরিটি হাব</p>
        </div>
        <button @click="addModalOpen = true" class="px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-rose-500 hover:from-rose-500 hover:to-rose-400 text-white font-bold text-xs transition shadow-lg flex items-center gap-2">
            <i class="fa-solid fa-ban"></i> + নতুন গ্লোবাল ব্যান যুক্ত করুন
        </button>
    </div>

    <?php if ($feedback !== ''): ?>
        <div class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $feedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-rose-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট ব্লকড প্রতারক</p>
            <h3 class="text-2xl font-black text-rose-400 mt-1"><?= number_format($stats['total_banned']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">সব স্টোরে অর্ডার নিষিদ্ধ</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">হাই-রিস্ক রিটার্নকারী</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1"><?= number_format($stats['high_risk_buyers']) ?> জন</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">২+ বার পার্সেল বাতিল করেছে</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ব্লকড মোবাইল নম্বর</p>
            <h3 class="text-2xl font-black text-blue-400 mt-1"><?= number_format($stats['banned_phones']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">নিষিদ্ধ কাস্টমার ফোন</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ব্লকড স্প্যামার আইপি</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($stats['banned_ips']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">বট ও শত্রু আক্রমণকারী IP</p>
        </div>
    </div>

    <!-- Tab Switcher -->
    <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
        <a href="?tab=blacklist" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'blacklist' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-shield-halved mr-1.5"></i> সক্রিয় ব্ল্যাকলিস্ট (<?= number_format($stats['total_banned']) ?>)
        </a>
        <a href="?tab=high_risk" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'high_risk' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-triangle-exclamation mr-1.5 text-rose-500"></i> হাই-রিস্ক রিটার্নকারী রাডার (<?= number_format($stats['high_risk_buyers']) ?>)
        </a>
    </div>

    <?php if ($activeTab === 'blacklist'): ?>
        <!-- Blacklist Search & Filter -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-900 p-3.5 rounded-2xl border border-slate-800">
            <div class="flex items-center gap-1.5 flex-wrap text-xs">
                <a href="?tab=blacklist&type=all" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'all' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">সব টাইপ</a>
                <a href="?tab=blacklist&type=phone" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'phone' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">📱 ফোন নম্বর</a>
                <a href="?tab=blacklist&type=ip" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'ip' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">🌐 আইপি অ্যাড্রেস</a>
            </div>
            <form method="GET" class="w-full sm:w-64">
                <input type="hidden" name="tab" value="blacklist">
                <input type="hidden" name="type" value="<?= htmlspecialchars($filterType) ?>">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-500 text-xs"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="ফোন, আইপি বা কারণ খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </form>
        </div>

        <?php require_once __DIR__ . '/includes/fraud_blacklist_table.php'; ?>
    <?php else: ?>
        <?php require_once __DIR__ . '/includes/fraud_risk_view.php'; ?>
    <?php endif; ?>

    <?php require_once __DIR__ . '/includes/fraud_add_ban_modal.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
