<?php
declare(strict_types=1);

/**
 * Component: Partner Branch RTO Prevention & Return Saver Radar
 * Displays delivery-attempt failures, hold states, and provides 1-click recovery tools.
 * Strictly < 150 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../includes/services/return_saver_radar_service.php';

$branchId = (int)($storeInfo['branch_id'] ?? 0);
$atRiskOrders = ReturnSaverRadarService::getHighRiskOrders($pdo, (int)($employee['tenant_id'] ?? 1), 10, $employeeId, $branchId);
$riskSummary = ReturnSaverRadarService::getHighRiskSummary($pdo, (int)($employee['tenant_id'] ?? 1), $employeeId, $branchId);
$totalRiskCount = (int)($riskSummary['total_risk'] ?? 0);
?>

<div class="mb-6">
    <?php if ($totalRiskCount > 0): ?>
        <div class="bg-gradient-to-r from-rose-50 via-red-50 to-amber-50 dark:from-rose-950/40 dark:via-red-950/30 dark:to-amber-950/20 border-2 border-rose-300 dark:border-rose-800/80 rounded-3xl p-4 sm:p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-rose-200/80 dark:border-rose-900/60">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-rose-600 text-white flex items-center justify-center text-lg shadow-sm animate-pulse">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <h3 class="text-base sm:text-lg font-black text-rose-950 dark:text-rose-100 flex items-center flex-wrap gap-2">
                            রিটার্ন ঝুঁকি রাডার (RTO Prevention Radar)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-600 text-white whitespace-nowrap shrink-0">
                                <?= $totalRiskCount ?> টি পার্সেল ঝুঁকিতে
                            </span>
                        </h3>
                        <p class="text-xs text-rose-800 dark:text-rose-300 mt-0.5">
                            কুরিয়ার রাইডার যোগাযোগ করতে পারছে না বা ডেলিভারি ফেইল্ড হয়েছে। রিটার্ন এড়াতে এখনই কাস্টমারকে কল বা হোয়াটসঅ্যাপ করুন।
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 self-end sm:self-auto text-xs font-mono">
                    <div class="bg-white/80 dark:bg-slate-900/80 px-3 py-1.5 rounded-xl border border-rose-200 dark:border-rose-900">
                        <span class="text-gray-500 block text-[10px] font-sans">আটকে থাকা COD</span>
                        <span class="font-black text-rose-600 dark:text-rose-400">৳<?= number_format((float)($riskSummary['total_cod_at_risk'] ?? 0)) ?></span>
                    </div>
                    <div class="bg-white/80 dark:bg-slate-900/80 px-3 py-1.5 rounded-xl border border-rose-200 dark:border-rose-900">
                        <span class="text-gray-500 block text-[10px] font-sans">সম্ভাব্য রিটার্ন জরিমানা</span>
                        <span class="font-black text-red-600">৳<?= number_format((float)($riskSummary['estimated_fee_loss'] ?? 0)) ?></span>
                    </div>
                </div>
            </div>

            <!-- At Risk Orders List -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-rose-200/60 dark:border-rose-900/40 text-rose-900 dark:text-rose-300 uppercase text-[10px] tracking-wider font-sans">
                            <th class="py-2.5 px-3">অর্ডার ও কাস্টমার</th>
                            <th class="py-2.5 px-3">কুরিয়ার ও কনসাইনমেন্ট</th>
                            <th class="py-2.5 px-3 font-mono">চেষ্টা / স্ট্যাটাস</th>
                            <th class="py-2.5 px-3 font-mono">COD টাকা</th>
                            <th class="py-2.5 px-3 text-right">তাৎক্ষণিক অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-200/40 dark:divide-rose-900/30">
                        <?php foreach ($atRiskOrders as $ro): ?>
                            <tr class="hover:bg-white/60 dark:hover:bg-slate-900/40 transition">
                                <td class="py-3 px-3">
                                    <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <span><?= htmlspecialchars((string)($ro['customer_name'] ?? 'গ্রাহক')) ?></span>
                                        <span class="text-[10px] font-mono text-gray-400">#<?= htmlspecialchars((string)($ro['order_number'] ?? $ro['id'])) ?></span>
                                    </div>
                                    <div class="text-[11px] font-mono text-gray-600 dark:text-gray-400">
                                        <?= htmlspecialchars((string)($ro['customer_phone'] ?? '')) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3 font-mono">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-gray-300">
                                        <?= htmlspecialchars((string)($ro['courier_provider'] ?? 'Pathao')) ?>
                                    </span>
                                    <span class="text-[11px] text-gray-500 block mt-0.5">
                                        CID: <?= htmlspecialchars((string)($ro['consignment_id'] ?: '-')) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-black <?= ($ro['risk_level'] === 'critical') ? 'bg-red-600 text-white' : 'bg-amber-500 text-white' ?>">
                                        <i class="fa-solid <?= ($ro['risk_level'] === 'critical') ? 'fa-fire' : 'fa-clock' ?>"></i>
                                        <?= htmlspecialchars($ro['risk_label']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-mono font-black text-gray-900 dark:text-white">
                                    ৳<?= number_format((float)($ro['total_amount'] ?? 0)) ?>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= htmlspecialchars((string)$ro['emergency_wa_link']) ?>" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1 shadow-xs transition" title="হোয়াটসঅ্যাপে জরুরি সতর্কবার্তা পাঠান">
                                            <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp
                                        </a>
                                        <a href="<?= htmlspecialchars((string)$ro['phone_call_link']) ?>" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-1 shadow-xs transition" title="সরাসরি ফোন করুন">
                                            <i class="fa-solid fa-phone text-xs"></i> কল
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/60 rounded-3xl p-4 px-5 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-shield-check"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-emerald-950 dark:text-emerald-200">
                        সকল পার্সেল সুরক্ষিত | রিটার্ন ঝুঁকি শূন্য
                    </h4>
                    <p class="text-[11px] text-emerald-700 dark:text-emerald-400">
                        আপনার ব্রাঞ্চের কোনো পার্সেল বর্তমানে কুরিয়ার হোল্ড বা ২য়/৩য় প্রচেষ্টার ঝুঁকিতে নেই।
                    </p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300 font-mono">
                100% HEALTHY
            </span>
        </div>
    <?php endif; ?>
</div>
