<?php
declare(strict_types=1);

/**
 * Superadmin Central Bulk SMS & Arbitrage Commission Hub
 * Manages wholesale SMS arbitrage, recharge approvals, and tenant SMS quotas.
 * 
 * @version 1.1.0
 * Line limit: < 210 lines (Strict FAANG Safe Buffer)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_sms_service.php';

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

    if ($action === 'approve_recharge') {
        $rechargeId = (int)($_POST['recharge_id'] ?? 0);
        if ($rechargeId > 0) {
            $ok = PlatformSmsService::approveRecharge($pdo, $rechargeId, 'Superadmin');
            $feedback = $ok ? 'এসএমএস রিচার্জ অনুমোদন করা হয়েছে এবং মার্চেন্টের একাউন্টে ব্যালেন্স যোগ হয়েছে!' : 'অনুমোদন ব্যর্থ হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    } elseif ($action === 'manual_credit') {
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $smsCount = (int)($_POST['sms_count'] ?? 0);
        $reason = trim((string)($_POST['reason'] ?? 'Superadmin Topup'));
        if ($tenantId > 0 && $smsCount > 0) {
            $ok = PlatformSmsService::creditSms($pdo, $tenantId, $smsCount, $reason);
            $feedback = $ok ? "সফলভাবে {$smsCount} টি এসএমএস ক্রেডিট করা হয়েছে!" : 'ক্রেডিট করতে সমস্যা হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    }
}

$activeTab = trim((string)($_GET['tab'] ?? 'merchants'));
$stats = PlatformSmsService::getStats($pdo);
$requests = PlatformSmsService::getRechargeRequests($pdo);
$tenants = PlatformSmsService::getTenantsSmsBalances($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ creditModal: false, selectedTenant: null }">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>📲 সেন্ট্রাল বাল্ক এসএমএস ও কমিশন ওয়ালেট</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">মার্চেন্টদের এসএমএস ব্যালেন্স পরিচালনা, রিচার্জ অনুমোদন ও স্বয়ংক্রিয় কমিশন আয়</p>
        </div>
        <button @click="creditModal = true" class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white font-bold text-xs transition shadow-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> + ম্যানুয়াল এসএমএস যোগ করুন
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
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট প্ল্যাটফর্ম এসএমএস</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= number_format($stats['total_sent']) ?> টি</h3>
            <p class="text-[11px] text-blue-400 mt-0.5 font-semibold">সকল স্টোরের সেন্ট্রাল ডেলিভারি</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">গ্রস এসএমএস রিচার্জ সেল</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1 font-mono">৳ <?= number_format($stats['gross_rev']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">মার্চেন্টদের কেনা মোট এসএমএস</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">নিট কমিশন লাভ (Profit)</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1 font-mono">৳ <?= number_format($stats['net_profit']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">প্রতি মেসেজে ২৮-৩০ পয়সা মার্জিন</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">পেন্ডিং রিচার্জ রিকোয়েস্ট</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($stats['pending_req']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">অনুমোদনের অপেক্ষায়</p>
        </div>
    </div>

    <!-- Profit Arbitrage Banner -->
    <div class="bg-gradient-to-r from-blue-500/10 via-slate-900 to-emerald-500/10 p-4 rounded-2xl border border-blue-500/20 text-xs flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-calculator"></i></div>
            <div>
                <p class="font-bold text-white">এসএমএস আরবিট্রেজ মনোপলি ফর্মুলা</p>
                <p class="text-[11px] text-slate-300">হোলসেল গেটওয়ে খরচ: <b>৳০.২২</b> | মার্চেন্ট বিক্রয় মূল্য: <b>৳০.৫০</b> | প্রতি এসএমএসে আপনার প্যাসিভ লাভ: <b class="text-emerald-400">৳০.২৮</b></p>
            </div>
        </div>
        <span class="px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 font-bold text-[11px] border border-emerald-500/30 whitespace-nowrap">৫৬% প্রফিট মার্জিন</span>
    </div>

    <!-- Tab Switcher -->
    <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
        <a href="?tab=merchants" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'merchants' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-store mr-1.5"></i> মার্চেন্ট এসএমএস ব্যালেন্স (<?= count($tenants) ?>)
        </a>
        <a href="?tab=requests" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'requests' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-inbox mr-1.5"></i> রিচার্জ রিকোয়েস্ট কিউ (<?= count($requests) ?>)
        </a>
    </div>

    <?php if ($activeTab === 'merchants'): ?>
        <!-- Tenants Balances Table -->
        <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">মার্চেন্ট স্টোর</th><th class="py-3 px-4">ওনার ও মোবাইল</th>
                            <th class="py-3 px-3 text-center">অবশিষ্ট এসএমএস</th><th class="py-3 px-3 text-right">এসএমএস রেট</th>
                            <th class="py-3 px-4 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php if (!empty($tenants)): foreach ($tenants as $t): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <p class="font-bold text-white"><?= htmlspecialchars($t['name']) ?></p>
                                <span class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($t['custom_domain'] ?: $t['subdomain'] . '.khajurabazar.store') ?></span>
                            </td>
                            <td class="py-3 px-4"><p class="text-slate-200"><?= htmlspecialchars($t['admin_name']) ?></p><p class="text-amber-400 font-mono text-[11px]"><?= htmlspecialchars($t['phone'] ?: 'N/A') ?></p></td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-3 py-1 rounded-xl text-xs font-black font-mono <?= (int)$t['sms_balance'] > 50 ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30' ?>">
                                    <?= number_format((int)$t['sms_balance']) ?> টি
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-300">৳ <?= number_format((float)$t['sms_rate'], 2) ?>/SMS</td>
                            <td class="py-3 px-4 text-right">
                                <button @click="selectedTenant = <?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>; creditModal = true" class="px-3 py-1.5 rounded-xl bg-blue-600/20 hover:bg-blue-600 text-blue-400 hover:text-white border border-blue-500/30 font-bold transition text-xs">
                                    <i class="fa-solid fa-plus-circle mr-1"></i> টপ-আপ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-500">কোনো মার্চেন্ট পাওয়া যায়নি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <?php require_once __DIR__ . '/includes/sms_requests_view.php'; ?>
    <?php endif; ?>

    <!-- Modal: Manual SMS Credit -->
    <div x-show="creditModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div @click.away="creditModal = false" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-sm font-black text-white flex items-center gap-2"><i class="fa-solid fa-plus-circle text-emerald-400"></i> ম্যানুয়াল এসএমএস ব্যালেন্স টপ-আপ</h3>
                <button @click="creditModal = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" class="space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                <input type="hidden" name="action" value="manual_credit">
                <div>
                    <label for="sms_tenant_id" class="block font-bold text-slate-300 mb-1">মার্চেন্ট স্টোর নির্বাচন করুন</label>
                    <select id="sms_tenant_id" name="tenant_id" :value="selectedTenant ? selectedTenant.id : ''" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <?php foreach ($tenants as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (বর্তমান: <?= (int)$t['sms_balance'] ?> SMS)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sms_count" class="block font-bold text-slate-300 mb-1">এসএমএস সংখ্যা (Count)</label>
                    <input type="number" id="sms_count" name="sms_count" value="500" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono font-bold">
                </div>
                <div>
                    <label for="sms_reason" class="block font-bold text-slate-300 mb-1">টপ-আপের কারণ / রেফারেন্স</label>
                    <input type="text" id="sms_reason" name="reason" value="সুপার-অ্যাডমিন স্পেশাল বোনাস" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="creditModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold hover:bg-slate-700">বাতিল</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">ব্যালেন্স যোগ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
