<?php
declare(strict_types=1);

/**
 * Component: Steadfast Courier Official Merchant Column Clone
 * Zero-latency SSR hydration directly from database snapshot.
 * Extracted from courier_merchant_view.php respecting Rule 3.
 *
 * @version 2.0.0
 */

$sfStats = $sfSnapshot['stats'] ?? [];
$sfPayments = $sfSnapshot['payments'] ?? [];
$sfLiveBalance = (float)($sfSnapshot['live_balance'] ?? 0);
$sfTotalPaidOut = (float)($sfSnapshot['total_paid_out'] ?? 0);
$sfLifetime = (float)($sfStats['delivered_cod'] ?? 0);
if ($sfLifetime <= 0 && $sfTotalPaidOut > 0) $sfLifetime = $sfTotalPaidOut;

$sfHoldingCod = (float)($sfStats['holding_cod'] ?? 0);
$sfHoldingPct = (float)($sfStats['holding_percent'] ?? 0);
$sfSuccessRate = (float)($sfStats['success_rate'] ?? 0);
$sfTotalOrders = (int)($sfStats['total_orders'] ?? 0);
$sfConsignments = $sfStats['consignments'] ?? [];
?>
<!-- SIDE 1: STEADFAST COURIER OFFICIAL CLONE -->
<div class="space-y-4" id="colSteadfast">
    <div class="bg-white rounded-2xl border-2 border-emerald-200/80 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-800 to-teal-900 text-white p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-xl font-bold">
                    <i class="fa-solid fa-truck-moving text-emerald-400"></i>
                </div>
                <div>
                    <div class="text-sm font-black flex items-center gap-2">
                        Steadfast Merchant Portal <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/30 text-emerald-300 font-bold">LIVE API</span>
                    </div>
                    <div class="text-[11px] text-emerald-200">মোট ব্যাংক পেআউট: <span class="font-bold text-white" id="sfTotalPaidOutDisplay">৳<?= number_format($sfTotalPaidOut) ?></span></div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] uppercase tracking-wider text-emerald-300 font-bold">ওয়ালেট ব্যালেন্স</div>
                <div class="text-xl font-black text-white" id="sfLiveBalanceDisplay">৳<?= number_format($sfLiveBalance, 2) ?></div>
            </div>
        </div>

        <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5 bg-emerald-50/30 border-b border-gray-100">
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">লাইফটাইম ইনকাম</div><div class="text-base font-black text-emerald-700 mt-0.5" id="sfLifetimeIncome">৳<?= number_format($sfLifetime) ?></div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">হোল্ডিং টাকা</div><div class="text-base font-black text-amber-600 mt-0.5" id="sfHoldingCod">৳<?= number_format($sfHoldingCod) ?></div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">হোল্ডিং হার</div><div class="text-base font-black text-purple-700 mt-0.5" id="sfHoldingPercent"><?= number_format($sfHoldingPct, 1) ?>%</div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">সাকসেস রেট</div><div class="text-base font-black text-blue-700 mt-0.5" id="sfSuccessRate"><?= number_format($sfSuccessRate, 1) ?>%</div></div>
        </div>

        <div class="p-3 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 bg-gray-50/50">
            <div class="flex items-center gap-2">
                <button type="button" onclick="MerchantPanel.switchSfSubTab('consignments')" id="sfSubTabBtnParcels" class="px-3 py-1 rounded-lg text-xs font-bold bg-white text-emerald-800 shadow-xs border border-emerald-200">
                    📦 পার্সেল হিস্ট্রি (<span id="sfTotalRows"><?= $sfTotalOrders ?></span>)
                </button>
                <button type="button" onclick="MerchantPanel.switchSfSubTab('payments')" id="sfSubTabBtnPayments" class="px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900">
                    🏦 ব্যাংক পেআউট লেনদেন (<span id="sfPaymentRows"><?= count($sfPayments) ?></span>)
                </button>
            </div>
            <!-- Steadfast Live Fraud Checker -->
            <div class="flex items-center gap-2">
                <label for="sfFraudPhone" class="sr-only">কাস্টমার ফ্রড চেক</label>
                <input type="tel" id="sfFraudPhone" name="sf_fraud_phone" autocomplete="tel" placeholder="017XXXXXXXX" maxlength="11" class="w-36 px-2.5 py-1 text-xs bg-white border border-emerald-300 rounded-lg font-mono focus:outline-hidden focus:ring-1 focus:ring-emerald-500">
                <button type="button" onclick="MerchantPanel.checkSteadfastFraud()" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold shadow-2xs">
                    <i class="fa-solid fa-shield-halved mr-1"></i> ফ্রড চেক
                </button>
                <div id="sfFraudResult" class="text-xs"></div>
            </div>
        </div>

        <!-- Steadfast Search Bar -->
        <div class="p-2.5 bg-white border-b border-gray-100 flex items-center justify-between gap-3 px-4">
            <div class="relative w-full sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2 text-gray-400 text-xs"></i>
                <input type="text" id="sfSearchInput" oninput="MerchantPanel.filterSteadfastTable()" placeholder="CID / অর্ডার / গ্রাহক খুঁজুন..." class="w-full pl-8 pr-3 py-1 text-xs bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:outline-hidden focus:border-emerald-600">
            </div>
            <div class="text-[11px] text-gray-500 font-bold hidden sm:block">Steadfast Official Packzy API</div>
        </div>

        <div class="p-3" id="sfPanelConsignments">
            <div class="overflow-x-auto max-h-80 border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 font-bold sticky top-0">
                        <tr><th class="p-2.5">অর্ডার / গ্রাহক</th><th class="p-2.5">CID</th><th class="p-2.5 text-right">COD</th><th class="p-2.5 text-center">স্ট্যাটাস</th><th class="p-2.5 text-center">অ্যাকশন</th></tr>
                    </thead>
                    <tbody id="sfConsignmentsBody" class="divide-y divide-gray-100 bg-white">
                        <?php if (empty($sfConsignments)): ?>
                            <tr><td colspan="5" class="p-4 text-center text-gray-400 font-bold">কোনো পার্সেল নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($sfConsignments, 0, 50) as $r): 
                                $cid = (string)($r['consignment_id'] ?? '');
                                $phone = (string)($r['customer_phone'] ?? '');
                            ?>
                                <tr class="text-xs hover:bg-gray-50">
                                    <td class="p-2.5 font-bold">
                                        <?= htmlspecialchars((string)($r['order_number'] ?? '')) ?>
                                        <div class="text-[10px] text-gray-500 flex items-center gap-1">
                                            <span><?= htmlspecialchars((string)($r['customer_name'] ?? '')) ?></span>
                                            <?php if ($phone !== ''): ?>
                                            <a href="tel:<?= htmlspecialchars($phone) ?>" class="text-gray-400 hover:text-emerald-600"><i class="fa-solid fa-phone text-[9px]"></i></a>
                                            <a href="https://wa.me/88<?= htmlspecialchars($phone) ?>" target="_blank" rel="noopener" class="text-emerald-500"><i class="fa-brands fa-whatsapp text-[10px]"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="p-2.5 font-mono">
                                        <div class="flex items-center gap-1">
                                            <span><?= htmlspecialchars($cid) ?></span>
                                            <?php if ($cid !== ''): ?>
                                            <button type="button" onclick="MerchantPanel.copyCid('<?= htmlspecialchars($cid) ?>', this)" class="text-gray-300 hover:text-gray-600 cursor-pointer" title="কপি"><i class="fa-regular fa-copy text-[11px]"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="p-2.5 text-right font-mono font-bold">৳<?= number_format((float)($r['total_amount'] ?? 0)) ?></td>
                                    <td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold"><?= htmlspecialchars((string)($r['status'] ?? 'Delivered')) ?></span></td>
                                    <td class="p-2.5 text-center"><button type="button" onclick="MerchantPanel.openTrackModal('<?= htmlspecialchars($cid) ?>', 'steadfast')" class="px-2 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[10px] font-bold cursor-pointer" title="লাইভ ট্র্যাকিং"><i class="fa-solid fa-location-crosshairs text-[9px]"></i> ট্র্যাক</button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-3 hidden" id="sfPanelPayments">
            <div class="overflow-x-auto max-h-80 border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 font-bold sticky top-0">
                        <tr><th class="p-2.5">পেমেন্ট আইডি</th><th class="p-2.5 text-right">নেট পেইড</th><th class="p-2.5 text-center">মাধ্যম</th><th class="p-2.5 text-right">তারিখ</th></tr>
                    </thead>
                    <tbody id="sfPaymentsBody" class="divide-y divide-gray-100 bg-white">
                        <?php if (empty($sfPayments)): ?>
                            <tr><td colspan="4" class="p-4 text-center text-gray-400">কোনো ব্যাংক লেনদেন নেই।</td></tr>
                        <?php else: ?>
                            <?php foreach ($sfPayments as $pmt): ?>
                                <tr class="text-xs hover:bg-gray-50">
                                    <td class="p-2.5 font-bold font-mono text-emerald-800"><?= htmlspecialchars((string)($pmt['payment_id'] ?? '')) ?></td>
                                    <td class="p-2.5 text-right font-mono font-bold text-gray-900">৳<?= number_format((float)($pmt['total'] ?? $pmt['amount'] ?? 0)) ?></td>
                                    <td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold"><?= htmlspecialchars((string)($pmt['status_label'] ?? 'paid')) ?> (<?= htmlspecialchars((string)($pmt['method'] ?? 'Bank')) ?>)</span></td>
                                    <td class="p-2.5 text-right text-gray-500 font-mono text-[11px]"><?= htmlspecialchars(substr((string)($pmt['paid_at'] ?? $pmt['created_at'] ?? ''), 0, 10)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
