<?php
declare(strict_types=1);

/**
 * return_radar_view.php - Autonomous Return Radar & Safe Restock View Component
 * Line limit: Strictly < 230 lines (FAANG Global Rule 3).
 */

$returnRadarData = ReturnVerificationService::getReturnRadar($pdo, [
    'provider' => $selectedProvider,
    'limit'    => 100
], $activeTenantId);

$returnSummary = $returnRadarData['summary'];
$returnParcels = $returnRadarData['parcels'];
$overdueParcels = array_values(array_filter($returnParcels, static fn($p) => !empty($p['is_overdue'])));
$overdueClaimNote = ReturnVerificationService::generateOverdueClaimNote($overdueParcels, $selectedProvider === 'all' ? 'Steadfast / Pathao' : $selectedProvider, $activeTenantId);
?>

<div class="space-y-6">
    <!-- Return KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. In-Transit Returns -->
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-amber-600 uppercase">১. কুরিয়ারে ফেরত আসছে</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-truck-ramp-box"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($returnSummary['in_transit_returns']) ?> টি</div>
            <p class="text-[11px] text-slate-500 mt-1">পণ্যমূল্য: ৳<?= number_format($returnSummary['in_transit_value']) ?></p>
        </div>

        <!-- 2. Overdue Returns -->
        <div class="p-4 rounded-2xl <?= $returnSummary['overdue_returns'] > 0 ? 'bg-rose-50 border-2 border-rose-300' : 'bg-white border border-slate-200' ?> shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-rose-600 uppercase">🚨 বকেয়া রিটার্ন (> ৫ দিন)</span>
                <span class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-clock-rotate-left"></i></span>
            </div>
            <div class="text-2xl font-black text-rose-700 mt-2"><?= number_format($returnSummary['overdue_returns']) ?> টি</div>
            <p class="text-[11px] text-rose-600 font-bold mt-1">ক্ষতিপূরণ দাবি: ৳<?= number_format($returnSummary['overdue_value']) ?></p>
        </div>

        <!-- 3. Received & Restocked -->
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-emerald-600 uppercase">৩. ওয়্যারহাউসে গৃহীত ও রিস্টকড</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-boxes-packing"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($returnSummary['received_returns']) ?> টি</div>
            <p class="text-[11px] text-emerald-700 font-semibold mt-1">১০০% ইনভেন্টরি রিস্টোর নিশ্চিত</p>
        </div>

        <!-- 4. Total Return Lifecycle -->
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-indigo-600 uppercase">৪. সর্বমোট রিটার্ন লাইফসাইকেল</span>
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-rotate-left"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($returnSummary['total_lifecycle']) ?> টি</div>
            <p class="text-[11px] text-slate-500 mt-1">ক্যানসেল ও ফেরত অর্ডার ট্র্যাকিং</p>
        </div>
    </div>

    <!-- Action Toolbar & Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-arrow-rotate-left text-amber-600"></i>
                    <span>রিটার্ন পার্সেল ট্র্যাকিং ও রিস্টক ম্যানেজমেন্ট</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">কুরিয়ার থেকে ফেরত আসা পার্সেলগুলো ভেরিফাই করুন এবং স্বয়ংক্রিয়ভাবে ইনভেন্টরিতে রিস্টোর করুন।</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="bulkIntakeSelected()" id="bulkIntakeBtn" class="hidden px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                    <i class="fa-solid fa-check-double mr-1"></i> সিলেক্টেড রিস্টক ইনটেক (<span id="selectedCount">0</span>)
                </button>
                <button type="button" onclick="copyOverdueClaimNotice()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">
                    <i class="fa-brands fa-whatsapp mr-1"></i> বকেয়া রিটার্ন ক্লেইম পাঠান
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-extrabold">
                    <tr>
                        <th class="p-3 w-8"><input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAllReturns(this)" class="rounded border-slate-300"></th>
                        <th class="p-3">অর্ডার নং</th>
                        <th class="p-3">গ্রাহক ও মোবাইল</th>
                        <th class="p-3">কুরিয়ার ও কনসাইনমেন্ট</th>
                        <th class="p-3 text-right">পণ্যমূল্য</th>
                        <th class="p-3">রিটার্ন স্ট্যাটাস</th>
                        <th class="p-3">ইনটেক সময়</th>
                        <th class="p-3 text-center">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($returnParcels)): ?>
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-400">
                                <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-1 block"></i>
                                কোনো রিটার্ন পার্সেল নেই! সব অর্ডার সফলভাবে ডেলিভার হয়েছে।
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($returnParcels as $rp): 
                            $isReceived = !empty($rp['returned_received_at']) || strtolower((string)$rp['status']) === 'return_received';
                            $isOverdue = !empty($rp['is_overdue']);
                        ?>
                            <tr class="hover:bg-slate-50/60 transition <?= $isOverdue ? 'bg-rose-50/30' : '' ?>">
                                <td class="p-3">
                                    <?php if (!$isReceived): ?>
                                        <input type="checkbox" name="return_order_id" value="<?= (int)$rp['id'] ?>" onchange="updateSelectedCount()" class="return-checkbox rounded border-slate-300">
                                    <?php else: ?>
                                        <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 font-mono font-bold text-slate-900">#<?= htmlspecialchars((string)($rp['order_number'] ?: $rp['id'])) ?></td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$rp['customer_name']) ?></div>
                                    <div class="font-mono text-slate-500 text-[11px]"><?= htmlspecialchars((string)$rp['customer_phone']) ?></div>
                                </td>
                                <td class="p-3 font-mono">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase <?= $rp['courier_provider'] === 'steadfast' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' ?>">
                                        <?= htmlspecialchars((string)$rp['courier_provider']) ?>
                                    </span>
                                    <div class="font-bold text-slate-800 text-[11px] mt-0.5"><?= htmlspecialchars((string)($rp['consignment_id'] ?: 'Pending')) ?></div>
                                </td>
                                <td class="p-3 text-right font-mono font-bold text-slate-900">৳<?= number_format((float)$rp['total_amount']) ?></td>
                                <td class="p-3">
                                    <?php if ($isReceived): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                            <i class="fa-solid fa-box-open mr-0.5"></i> রিস্টকড সম্পন্ন
                                        </span>
                                    <?php elseif ($isOverdue): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">
                                            <i class="fa-solid fa-triangle-exclamation mr-0.5"></i> বকেয়া (> ৫ দিন)
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">
                                            <i class="fa-solid fa-truck-fast mr-0.5"></i> ফেরত আসছে
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-[11px] text-slate-500">
                                    <?= !empty($rp['returned_received_at']) ? date('M d, h:i A', strtotime($rp['returned_received_at'])) : 'অপেক্ষমান' ?>
                                </td>
                                <td class="p-3 text-center">
                                    <?php if (!$isReceived): ?>
                                        <button type="button" onclick="intakeSingleReturn(<?= (int)$rp['id'] ?>, this)" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition shadow-xs">
                                            <i class="fa-solid fa-box-archive mr-0.5"></i> ইনটেক ও রিস্টক
                                        </button>
                                    <?php else: ?>
                                        <span class="text-xs text-emerald-600 font-bold"><i class="fa-solid fa-circle-check"></i> ভেরিফাইড</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<textarea id="overdueClaimText" class="hidden"><?= htmlspecialchars($overdueClaimNote) ?></textarea>
