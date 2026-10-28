<?php
declare(strict_types=1);

/**
 * Superadmin B2B Central Wholesale & Dropshipping Catalog
 * Cross-tenant product supply chain, factory pricing, and 1-click store distribution.
 * 
 * @version 1.0.0
 * Line limit: < 260 lines (Strict FAANG Rule)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/b2b_wholesale_service.php';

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

    if ($action === 'push_all') {
        $b2bId = (int)($_POST['b2b_id'] ?? 0);
        if ($b2bId > 0) {
            $pushed = B2BWholesaleService::pushToAllTenants($pdo, $b2bId);
            $feedback = "সফলভাবে {$pushed} টি মার্চেন্ট স্টোরে এই পণ্যটি পুশ করা হয়েছে!";
            $feedbackType = 'success';
        }
    } elseif ($action === 'push_single') {
        $b2bId = (int)($_POST['b2b_id'] ?? 0);
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        if ($b2bId > 0 && $tenantId > 0) {
            $ok = B2BWholesaleService::pushToTenant($pdo, $b2bId, $tenantId);
            $feedback = $ok ? 'মার্চেন্ট স্টোরে সফলভাবে প্রোডাক্ট যোগ করা হয়েছে!' : 'প্রোডাক্ট যোগ করতে সমস্যা হয়েছে।';
            $feedbackType = $ok ? 'success' : 'error';
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['cat'] ?? 'all'));

$stats = B2BWholesaleService::getStats($pdo);
$products = B2BWholesaleService::getCatalog($pdo, $search, $category);
$tenants = $pdo->query("SELECT id, name FROM `tenants` WHERE `id` > 1 AND `status` = 'active'")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ pushModal: false, selectedProduct: null }">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>📦 B2B সেন্ট্রাল হোলসেল ও ড্রপশিপিং ক্যাটালগ</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সুপার-অ্যাডমিন ওয়্যারহাউজ ইনভেন্টরি, ফ্যাক্টরি রেট এবং ১-ক্লিকে মার্চেন্ট শপে পণ্য পুশ</p>
        </div>
        <div class="px-4 py-2 bg-slate-950 rounded-xl border border-slate-800 text-xs">
            <span class="text-slate-400">সম্ভাব্য হোলসেল লাভ:</span>
            <span class="text-emerald-400 font-black ml-1 text-sm font-mono">৳ <?= number_format($stats['potential_profit']) ?></span>
        </div>
    </div>

    <?php if ($feedback !== ''): ?>
        <div class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $feedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">হোলসেল উইনিং আইটেম</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1"><?= number_format($stats['total_products']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">সরাসরি প্রস্তুতকারক থেকে সোর্সড</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ওয়্যারহাউজ স্টক ভ্যালু</p>
            <h3 class="text-2xl font-black text-white mt-1 font-mono">৳ <?= number_format($stats['stock_value']) ?></h3>
            <p class="text-[11px] text-blue-400 mt-0.5 font-semibold">ফ্যাক্টরি ইনভেস্টমেন্ট ভ্যালু</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">কানেক্টেড মার্চেন্ট শপ</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($stats['active_tenants']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">যেখানে প্রোডাক্ট সাপ্লাই দেওয়া হয়েছে</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সম্ভাব্য হোলসেল প্রফিট</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1 font-mono">৳ <?= number_format($stats['potential_profit']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">মার্চেন্টদের কাছে পাইকারি সাপ্লাইয়ে</p>
        </div>
    </div>

    <!-- Product Table -->
    <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <div>
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-500"></i> পাইকারি সাপ্লাই ক্যাটালগ
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">১-ক্লিকে যেকোনো মার্চেন্ট স্টোরের ওয়েবসাইটে প্রোডাক্ট লাইভ করুন</p>
            </div>
            <span class="px-3 py-1 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/30 text-xs font-bold">
                <?= count($products) ?> টি প্রোডাক্ট
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">প্রোডাক্টের নাম ও SKU</th>
                        <th class="py-3 px-3 text-right">ফ্যাক্টরি খরচ</th>
                        <th class="py-3 px-3 text-right">পাইকারি রেট</th>
                        <th class="py-3 px-3 text-right">খুচরা মূল্য</th>
                        <th class="py-3 px-3 text-center">আপনার লাভ</th>
                        <th class="py-3 px-3 text-center">ওয়্যারহাউজ স্টক</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php if (!empty($products)): ?>
                        <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <p class="font-bold text-white text-xs max-w-xs truncate"><?= htmlspecialchars($p['name']) ?></p>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="font-mono text-slate-500 text-[10px]"><?= htmlspecialchars($p['sku']) ?></span>
                                    <span class="px-2 py-0.2 rounded bg-slate-800 text-purple-300 border border-slate-700 text-[10px]">
                                        <?= (int)$p['total_pushed_stores'] ?> টি স্টোরে লাইভ
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-400">৳ <?= number_format((float)$p['superadmin_cost']) ?></td>
                            <td class="py-3 px-3 text-right font-mono text-amber-400 font-bold">৳ <?= number_format((float)$p['wholesale_price']) ?></td>
                            <td class="py-3 px-3 text-right font-mono text-slate-200">৳ <?= number_format((float)$p['suggested_retail_price']) ?></td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-bold font-mono text-[11px]">
                                    +৳ <?= number_format((float)$p['sa_profit']) ?>/pc
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-white font-mono"><?= number_format((int)$p['warehouse_stock']) ?> পিস</td>
                            <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                                <form method="POST" onsubmit="return confirm('এই পণ্যটি কি সব মার্চেন্টের দোকানে ১-ক্লিকে যুক্ত করতে চান?');" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                    <input type="hidden" name="action" value="push_all">
                                    <input type="hidden" name="b2b_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 font-black text-xs transition shadow-md">
                                        <i class="fa-solid fa-rocket mr-1"></i> সব দোকানে পুশ
                                    </button>
                                </form>
                                <button @click="selectedProduct = <?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>; pushModal = true" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-bold text-xs transition">
                                    <i class="fa-solid fa-store mr-1"></i> সিলেক্ট স্টোর
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="py-8 text-center text-slate-500">কোনো B2B পাইকারি প্রোডাক্ট পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/components/b2b_push_modal.php'; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
