<?php
declare(strict_types=1);

/**
 * Master Super Admin Billing Dashboard View Partial
 * Manages SaaS MRR, store subscription billing, payment recording, and lock status.
 * Strictly < 165 lines (FAANG Modular Rule 3).
 * 
 * @version 3.375.0
 */
?>
<div class="space-y-6" x-data="{ 
    payModal: false, 
    kitModal: false, 
    selectedTenant: null, 
    openPay(t) { this.selectedTenant = t; this.payModal = true; },
    openKit(t) { this.selectedTenant = t; this.kitModal = true; },
    getKitText(t) {
        if (!t) return '';
        let master = <?= json_encode(function_exists('baby_katha_master_domain') ? baby_katha_master_domain() : ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?>;
        let domain = t.custom_domain || (t.subdomain && t.subdomain !== 'main' ? t.subdomain + '.' + master : master);
        return '🌟 স্বাগতম ' + (t.admin_name || 'মার্চেন্ট ভাই') + '! ' + t.name + '-এর অনলাইন স্টোর ও অ্যাডমিন প্যানেল প্রস্তুত।\n\n' +
               '🏪 স্টোরের নাম: ' + t.name + '\n🌐 ওয়েবসাইট: https://' + domain + '\n🔑 অ্যাডমিন প্যানেল: https://' + domain + '/admin/login.php\n' +
               '📧 লগইন ইমেইল: ' + (t.admin_email || 'রেজিস্টার্ড ইমেইল') + '\n\n💳 প্ল্যাটফর্ম সাবস্ক্রিপশন ও রেফারেন্স:\n' +
               'মাসিক ফি: ৳' + Number(t.monthly_fee || 2000).toLocaleString() + '/-\nবিকাশ/নগদ (পার্সোনাল): 01836-291136\nপেমেন্ট রেফারেন্স: STORE-' + t.id + '\n\n' +
               '📦 কুরিয়ার হাব (Steadfast/Pathao) সরাসরি অ্যাডমিন থেকে অটোমেশন করা আছে।\nযেকোনো প্রয়োজনে ২৪/৭ সাপোর্ট: 01836-291136 (WhatsApp)';
    }
}">
    <!-- Header Summary KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">মাসিক মোট সাবস্ক্রিপশন (MRR)</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1 font-mono">৳ <?= number_format((float)($overview['mrr'] ?? 0)) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">সক্রিয় মার্চেন্টদের সম্ভাব্য আয়</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">অনবোর্ডকৃত মার্চেন্ট</p>
            <h3 class="text-2xl font-black text-slate-800 mt-1"><?= number_format((int)($overview['total_merchants'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-blue-600 mt-0.5 font-medium">ক্লায়েন্ট সাব-স্টোর সমূহ</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-amber-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">বিল বকেয়া মার্চেন্ট</p>
            <h3 class="text-2xl font-black text-amber-600 mt-1"><?= number_format((int)($overview['due_merchants'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">পরিশোধের সময় আগত বা বকেয়া</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-rose-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">সাসপেন্ডেড / লকড</p>
            <h3 class="text-2xl font-black text-rose-600 mt-1"><?= number_format((int)($overview['suspended'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">বিলিং স্থগিত স্টোর</p>
        </div>
    </div>

    <!-- Filter Pills & Table Controls -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-store text-emerald-600"></i> মার্চেন্ট সাবস্ক্রিপশন ও বিলিং লেজার
                </h2>
                <p class="text-xs text-slate-500">প্রতিটি ক্লায়েন্ট স্টোরের মাসিক সাবস্ক্রিপশন ফি ও স্ট্যাটাস ব্যবস্থাপনা</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="billing.php?filter=all" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">সব (<?= count($tenants) ?>)</a>
                <a href="billing.php?filter=paid" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">পরিশোধিত</a>
                <a href="billing.php?filter=due" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'due' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">বকেয়া</a>
                <a href="billing.php?filter=suspended" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'suspended' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' ?>">স্থগিত</a>
            </div>
        </div>

        <!-- Merchants Table & Mobile/Tablet Cards -->
        <div class="block lg:hidden space-y-3">
            <?php if (empty($tenants)): ?>
                <div class="text-center py-8 text-slate-400 text-xs bg-slate-50 rounded-xl border border-slate-100">কোনো মার্চেন্ট পাওয়া যায়নি।</div>
            <?php else: foreach ($tenants as $t):
                $bSt = $t['billing_status'] ?? 'paid';
                $stBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200'; $stLabel = 'পরিশোধিত';
                if ($bSt === 'due') { $stBadge = 'bg-amber-50 text-amber-700 border-amber-200'; $stLabel = 'বকেয়া'; }
                elseif ($bSt === 'overdue') { $stBadge = 'bg-rose-50 text-rose-700 border-rose-200'; $stLabel = 'মেয়াদোত্তীর্ণ'; }
                elseif ($bSt === 'suspended' || $t['status'] === 'suspended') { $stBadge = 'bg-slate-900 text-white border-slate-700'; $stLabel = 'স্থগিত'; }
                $tJson = json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($t['name']) ?></div><div class="text-[11px] text-slate-400 font-mono truncate"><?= htmlspecialchars(function_exists('baby_katha_tenant_domain') ? baby_katha_tenant_domain(null, null, $t) : ($t['custom_domain'] ?: $t['subdomain'])) ?></div></div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 <?= $stBadge ?>"><?= $stLabel ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 py-2 px-2.5 bg-slate-50 rounded-lg border border-slate-100 text-center">
                        <div><span class="text-[10px] text-slate-400 block">ফি</span><strong class="font-mono">৳<?= number_format((float)$t['monthly_fee']) ?></strong></div>
                        <div><span class="text-[10px] text-slate-400 block">অর্ডার</span><strong><?= number_format((int)$t['total_orders']) ?> টি</strong></div>
                        <div><span class="text-[10px] text-slate-400 block">পরবর্তী বিল</span><strong class="font-mono"><?= htmlspecialchars($t['billing_due_date'] ?: 'N/A') ?></strong></div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        <button type="button" @click='openPay(<?= $tJson ?>)' class="flex-1 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-[11px]">পে রেকর্ড</button>
                        <a href="billing.php?view_tenant=<?= (int)$t['id'] ?>" class="py-1.5 px-2.5 bg-slate-100 text-slate-700 rounded-lg font-bold text-[11px]">স্লিপ</a>
                        <button type="button" @click='openKit(<?= $tJson ?>)' class="py-1.5 px-2.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-bold text-[11px]"><i class="fa-brands fa-whatsapp"></i></button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div id="billingMerchantsTableWrap" class="hidden lg:block overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-3.5">মার্চেন্ট ও স্টোর</th>
                        <th class="py-3 px-3.5">প্ল্যান ও মাসিক ফি</th>
                        <th class="py-3 px-3.5">পরবর্তী বিল তারিখ</th>
                        <th class="py-3 px-3.5">বিলিং স্ট্যাটাস</th>
                        <th class="py-3 px-3.5">সেলস ও অর্ডার</th>
                        <th class="py-3 px-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($tenants)): ?>
                        <tr><td colspan="6" class="text-center py-8 text-slate-400">কোনো মার্চেন্ট পাওয়া যায়নি।</td></tr>
                    <?php else: foreach ($tenants as $t): 
                        $bSt = $t['billing_status'] ?? 'paid';
                        $stBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        $stLabel = 'পরিশোধিত (Paid)';
                        if ($bSt === 'due') { $stBadge = 'bg-amber-50 text-amber-700 border-amber-200'; $stLabel = 'বকেয়া (Due)'; }
                        elseif ($bSt === 'overdue') { $stBadge = 'bg-rose-50 text-rose-700 border-rose-200'; $stLabel = 'মেয়াদোত্তীর্ণ (Overdue)'; }
                        elseif ($bSt === 'suspended' || $t['status'] === 'suspended') { $stBadge = 'bg-slate-900 text-white border-slate-700'; $stLabel = 'স্থগিত (Suspended)'; }
                        $tJson = json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT);
                    ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3 px-3.5">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($t['name']) ?></div>
                                <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars(function_exists('baby_katha_tenant_domain') ? baby_katha_tenant_domain(null, null, $t) : ($t['custom_domain'] ?: $t['subdomain'])) ?></div>
                                <div class="text-[10px] text-slate-500 mt-0.5">অ্যাডমিন: <?= htmlspecialchars($t['admin_name']) ?> (<?= htmlspecialchars($t['phone'] ?: 'N/A') ?>)</div>
                            </td>
                            <td class="py-3 px-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-slate-100 text-slate-700 border border-slate-200"><?= htmlspecialchars($t['plan']) ?></span>
                                <div class="text-sm font-black text-slate-800 mt-1 font-mono">৳<?= number_format((float)$t['monthly_fee']) ?><span class="text-[10px] text-slate-400 font-normal">/মাস</span></div>
                            </td>
                            <td class="py-3 px-3.5">
                                <?php if (!empty($t['billing_due_date'])): ?>
                                    <div class="font-mono font-bold text-slate-700"><?= htmlspecialchars($t['billing_due_date']) ?></div>
                                    <div class="text-[10px] text-slate-400">সর্বশেষ পে: <?= htmlspecialchars($t['last_payment_date'] ?: 'N/A') ?></div>
                                <?php else: ?>
                                    <span class="text-slate-400 italic">নির্ধারিত নয়</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3.5">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border <?= $stBadge ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $bSt === 'paid' ? 'bg-emerald-500' : ($bSt === 'due' ? 'bg-amber-500' : 'bg-rose-500') ?>"></span>
                                    <?= $stLabel ?>
                                </span>
                            </td>
                            <td class="py-3 px-3.5">
                                <div class="font-extrabold text-slate-800"><?= number_format((int)$t['total_orders']) ?> টি অর্ডার</div>
                                <div class="text-[11px] text-emerald-600 font-mono font-bold">৳<?= number_format((float)$t['total_revenue']) ?></div>
                            </td>
                            <td class="py-3 px-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click='openPay(<?= $tJson ?>)' class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                                        <i class="fa-solid fa-money-bill-transfer"></i> পে রেকর্ড
                                    </button>
                                    <a href="billing.php?view_tenant=<?= (int)$t['id'] ?>" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold text-xs shadow-2xs transition" title="মার্চেন্টের বিলিং স্লিপ ও হিস্ট্রি">
                                        <i class="fa-solid fa-receipt"></i> স্লিপ
                                    </a>
                                    <button type="button" @click='openKit(<?= $tJson ?>)' class="px-2.5 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200/80 rounded-lg font-bold text-xs shadow-2xs transition active:scale-95 cursor-pointer" title="অনবোর্ডিং কিট (হোয়াটসঅ্যাপ)">
                                        <i class="fa-brands fa-whatsapp text-emerald-600"></i> কিট
                                    </button>
                                    <form method="POST" action="billing.php" class="inline" onsubmit="return confirm('স্ট্যাটাস পরিবর্তন করতে চান?');">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="tenant_id" value="<?= (int)$t['id'] ?>">
                                        <input type="hidden" name="fee" value="<?= (float)$t['monthly_fee'] ?>">
                                        <input type="hidden" name="due_date" value="<?= htmlspecialchars((string)$t['billing_due_date']) ?>">
                                        <?php if ($t['status'] === 'suspended' || $bSt === 'suspended'): ?>
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" class="px-2 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 rounded-lg text-xs font-bold transition">আনলক</button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="suspended">
                                            <button type="submit" class="px-2 py-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 rounded-lg text-xs font-bold transition">লক করুন</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modals Component -->
    <?php require __DIR__ . '/billing_modals.php'; ?>
</div>
