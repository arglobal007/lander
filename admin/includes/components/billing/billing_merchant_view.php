<?php
declare(strict_types=1);

/**
 * Merchant Client Subscription & Billing Portal View Partial
 * Displays active plan, monthly fee, payment instructions, and transaction history.
 * Strictly < 170 lines (FAANG Modular Rule 3).
 */
$guardStatus = $tenantGuard['status'] ?? 'active';
$bSt = $tenantData['billing_status'] ?? 'paid';
require_once dirname(__DIR__, 4) . '/includes/services/sslcommerz_saas_gateway.php';
$sslReady = SslcommerzSaasGateway::isConfigured();
$payBanner = (string)($_GET['payment'] ?? '');
?>
<div class="space-y-6">
    <?php if ($payBanner === 'success'): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i> অনলাইন পেমেন্ট সফলভাবে সম্পন্ন হয়েছে এবং আপনার সাবস্ক্রিপশন ৩০ দিনের জন্য সক্রিয় হয়েছে!
        </div>
    <?php elseif ($payBanner === 'failed' || $payBanner === 'cancelled'): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i> অনলাইন পেমেন্ট সম্পন্ন হয়নি (<?= $payBanner === 'cancelled' ? 'বাতিল করা হয়েছে' : 'ব্যর্থ হয়েছে' ?>)। অনুগ্রহ করে পুনরায় চেষ্টা করুন অথবা TrxID জমা দিন।
        </div>
    <?php endif; ?>
    <!-- Active Subscription Status Banner -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <?= htmlspecialchars($tenantData['plan'] ?? 'Pro') ?> Plan
                </span>
                <h1 class="text-lg font-black text-slate-900"><?= htmlspecialchars($tenantData['name'] ?? 'My Store') ?></h1>
            </div>
            <p class="text-xs text-slate-500 mt-1">BebshaBD মাল্টি-টেন্যান্ট ক্লাউড ই-কমার্স সাবস্ক্রিপশন</p>
        </div>
        <div class="flex items-center gap-2.5">
            <?php if ($bSt === 'paid'): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i> সাবস্ক্রিপশন সক্রিয়
                </span>
            <?php elseif ($bSt === 'due' || $guardStatus === 'due_soon'): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 shadow-2xs">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> বিল পরিশোধের সময় হয়েছে
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs">
                    <i class="fa-solid fa-circle-xmark text-rose-500"></i> সেবা সাময়িক স্থগিত
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3 Key Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">মাসিক প্ল্যাটফর্ম ফি</p>
            <h3 class="text-2xl font-black text-slate-900 mt-1 font-mono">৳<?= number_format((float)($tenantData['monthly_fee'] ?? 2000)) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">প্রতি মাসের ফিক্সড সফটওয়্যার ফি</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-amber-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">পরবর্তী বিলিং তারিখ</p>
            <h3 class="text-2xl font-black text-slate-900 mt-1 font-mono"><?= htmlspecialchars((string)($tenantData['billing_due_date'] ?? 'নির্ধারিত নয়')) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">সর্বশেষ পেমেন্ট: <?= htmlspecialchars((string)($tenantData['last_payment_date'] ?? 'রেকর্ড নেই')) ?></p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">স্টোরের মোট সেলস অর্ডার</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1"><?= number_format((int)($storeStats['total_orders'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">গ্রস রেভিনিউ: ৳<?= number_format((float)($storeStats['total_revenue'] ?? 0)) ?></p>
        </div>
    </div>

    <!-- Payment Guidelines & Bank/bKash Channels -->
    <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 text-white p-5 sm:p-6 rounded-2xl shadow-xl space-y-4">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-base">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <div>
                <h3 class="font-extrabold text-sm sm:text-base">সাবস্ক্রিপশন বিল পরিশোধের নিয়মাবলী</h3>
                <p class="text-xs text-slate-300">নিরবচ্ছিন্ন সেবা পেতে নিচে উল্লেখিত বিকাশ বা নগদ মার্চেন্টে ফি পরিশোধ করুন</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
            <div class="bg-slate-950/60 p-3.5 rounded-xl border border-slate-700/60 space-y-1">
                <div class="text-[11px] font-bold text-rose-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-mobile-screen"></i> বিকাশ মার্চেন্ট / পার্সোনাল
                </div>
                <div class="text-sm font-mono font-black text-white select-all">01836-291136</div>
                <div class="text-[10px] text-slate-400">Send Money / Make Payment</div>
            </div>
            <div class="bg-slate-950/60 p-3.5 rounded-xl border border-slate-700/60 space-y-1">
                <div class="text-[11px] font-bold text-amber-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-receipt"></i> পেমেন্ট রেফারেন্স কোড
                </div>
                <div class="text-sm font-mono font-black text-amber-300 select-all">STORE-<?= (int)($tenantData['id'] ?? 2) ?></div>
                <div class="text-[10px] text-slate-400">টাকা পাঠানোর সময় রেফারেন্সে লিখুন</div>
            </div>
            <div class="bg-slate-950/60 p-3.5 rounded-xl border border-slate-700/60 space-y-1">
                <div class="text-[11px] font-bold text-emerald-400 flex items-center gap-1.5">
                    <i class="fa-brands fa-whatsapp"></i> ২৪/৭ পেমেন্ট সাপোর্ট
                </div>
                <a href="https://wa.me/8801836291136?text=<?= urlencode('হ্যালো, আমি STORE-' . (int)($tenantData['id'] ?? 2) . ' থেকে সাবস্ক্রিপশন ফি পাঠিয়েছি।') ?>" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-400 hover:text-emerald-300 transition">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> হোয়াটসঅ্যাপে স্লিপ পাঠান
                </a>
                <div class="text-[10px] text-slate-400">পেমেন্ট নিশ্চিত হলে তাৎক্ষণিক আপডেট হবে</div>
            </div>
        </div>
        <div class="pt-3 border-t border-slate-700/60">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2.5">
                <p class="text-xs font-bold text-amber-300"><i class="fa-solid fa-paper-plane mr-1"></i> পেমেন্ট সম্পন্ন হলে নিচে TrxID জমা দিন<?= $sslReady ? ' অথবা অনলাইনে অটো পেমেন্ট করুন' : '' ?>:</p>
                <?php if ($sslReady): ?>
                    <button type="button" id="sslAutoPayBtn" onclick="startSslcommerzPay()" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-md transition cursor-pointer inline-flex items-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-bolt"></i> ১-ক্লিকে অটো পেমেন্ট (bKash / Nagad / Card)
                    </button>
                <?php endif; ?>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                <select id="billReqPlan" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                    <option value="starter">Starter (৳999)</option>
                    <option value="pro" selected>Growth Pro (৳1,999)</option>
                    <option value="enterprise">Enterprise (৳4,999)</option>
                </select>
                <select id="billReqMethod" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                    <option value="bKash">bKash</option>
                    <option value="Nagad">Nagad</option>
                    <option value="Rocket">Rocket</option>
                </select>
                <input type="number" id="billReqAmount" value="<?= (int)($tenantData['monthly_fee'] ?? 2000) ?>" placeholder="টাকা" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white font-mono">
                <div class="flex gap-2">
                    <input type="text" id="billReqTrx" placeholder="TrxID লিখুন" class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white font-mono uppercase">
                    <button type="button" id="billReqBtn" onclick="submitMerchantBillingReq()" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shrink-0 cursor-pointer">জমা দিন</button>
                </div>
            </div>
            <div id="billReqResult" class="hidden mt-2 text-xs font-bold p-2.5 rounded-xl"></div>
        </div>
    </div>
    <script>
    async function submitMerchantBillingReq() {
        const resBox = document.getElementById('billReqResult');
        const btn = document.getElementById('billReqBtn');
        if (!resBox || !btn) return;
        btn.disabled = true;
        resBox.className = 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-slate-800 text-slate-200';
        resBox.textContent = 'জমা দেওয়া হচ্ছে...';
        try {
            const r = await fetch('api_billing_request.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    plan: document.getElementById('billReqPlan').value,
                    method: document.getElementById('billReqMethod').value,
                    amount: document.getElementById('billReqAmount').value,
                    trx_id: document.getElementById('billReqTrx').value,
                    csrf_token: <?= json_encode($csrfToken ?? '') ?>
                })
            });
            const d = await r.json();
            resBox.className = d.success ? 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/30';
            resBox.textContent = d.message || 'সম্পন্ন';
        } catch (e) {
            resBox.className = 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/30';
            resBox.textContent = 'নেটওয়ার্ক ত্রুটি হয়েছে।';
        } finally { btn.disabled = false; }
    }
    async function startSslcommerzPay() {
        const resBox = document.getElementById('billReqResult');
        const btn = document.getElementById('sslAutoPayBtn');
        if (!btn) return;
        btn.disabled = true;
        try {
            const r = await fetch('api_sslcommerz_checkout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ plan: document.getElementById('billReqPlan')?.value || 'pro', csrf_token: <?= json_encode($csrfToken ?? '') ?> })
            });
            const d = await r.json();
            if (d.success && d.gateway_url) { window.location.href = d.gateway_url; return; }
            if (resBox) { resBox.className = 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/30'; resBox.textContent = d.message || 'গেটওয়ে চালু করা যায়নি।'; }
        } catch (e) {
            if (resBox) { resBox.className = 'mt-2 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/30'; resBox.textContent = 'নেটওয়ার্ক ত্রুটি হয়েছে।'; }
        } finally { btn.disabled = false; }
    }
    </script>

    <!-- Verified Payment Receipts History Table -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-slate-600"></i> পেমেন্ট ও ইনভয়েস হিস্ট্রি
        </h3>
        <div class="overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">তারিখ ও সময়</th>
                        <th class="py-2.5 px-3">পরিমাণ</th>
                        <th class="py-2.5 px-3">মেথড</th>
                        <th class="py-2.5 px-3">ট্রানজাকশন আইডি (TrxID)</th>
                        <th class="py-2.5 px-3">পরবর্তী মেয়াদ</th>
                        <th class="py-2.5 px-3">বিবরণ / নোট</th>
                        <th class="py-2.5 px-3 text-right">রিসিট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($paymentHistory)): ?>
                        <tr><td colspan="7" class="text-center py-6 text-slate-400">এখনো কোনো পেমেন্ট রেকর্ড নেই।</td></tr>
                    <?php else: foreach ($paymentHistory as $h): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-2.5 px-3 font-mono font-medium text-slate-700"><?= htmlspecialchars((string)$h['paid_at']) ?></td>
                            <td class="py-2.5 px-3 font-mono font-bold text-emerald-600">৳<?= number_format((float)$h['amount']) ?></td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= htmlspecialchars((string)$h['payment_method']) ?></span>
                            </td>
                            <td class="py-2.5 px-3 font-mono font-semibold text-slate-800"><?= htmlspecialchars((string)($h['trx_id'] ?: 'N/A')) ?></td>
                            <td class="py-2.5 px-3 font-mono text-slate-600"><?= htmlspecialchars((string)($h['next_due_date'] ?: 'N/A')) ?></td>
                            <td class="py-2.5 px-3 text-slate-500"><?= htmlspecialchars((string)($h['notes'] ?: '-')) ?></td>
                            <td class="py-2.5 px-3 text-right">
                                <a href="billing_invoice.php?id=<?= (int)$h['id'] ?>" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg border border-indigo-200/60 shadow-2xs transition">
                                    <i class="fa-solid fa-receipt"></i> রিসিট
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
