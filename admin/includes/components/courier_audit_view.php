<?php
declare(strict_types=1);

/**
 * courier_audit_view.php - Tri-State Funnel & Missing Parcels Component
 * Line limit: Strictly < 150 lines (FAANG Global Rule 3).
 */
?>

<!-- 4 Tri-State Funnel KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- 1. Pushed to Courier -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold text-blue-600 uppercase">১. কুরিয়ারে পুশড ও লেবেলড</span>
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-paper-plane"></i></span>
        </div>
        <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($summary['total_pushed']) ?> টি</div>
        <p class="text-[11px] text-slate-500 mt-1">মোট COD: ৳<?= number_format($summary['total_pushed_cod']) ?></p>
    </div>

    <!-- 2. Warehouse Packed & Sealed -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold text-emerald-600 uppercase">২. ওয়্যারহাউস সিলড ও হ্যান্ডওভার</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-box-check"></i></span>
        </div>
        <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($summary['total_packed']) ?> টি</div>
        <p class="text-[11px] text-emerald-700 font-semibold mt-1">১০০% স্ক্যান ও প্যাকিং নিশ্চিত</p>
    </div>

    <!-- 3. Courier In-Transit -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold text-indigo-600 uppercase">৩. কুরিয়ারে গৃহীত ইন-ট্রানজিট</span>
            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-truck-moving"></i></span>
        </div>
        <div class="text-2xl font-black text-slate-900 mt-2"><?= number_format($summary['total_intransit']) ?> টি</div>
        <p class="text-[11px] text-indigo-600 font-semibold mt-1">কুরিয়ার হাবে স্ক্যান সম্পন্ন</p>
    </div>

    <!-- 4. Discrepancy Alert -->
    <div class="p-4 rounded-2xl <?= $summary['total_missing_courier'] > 0 ? 'bg-rose-50 border-2 border-rose-300' : 'bg-white border border-slate-200' ?> shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold text-rose-600 uppercase">🚨 কুরিয়ার হাব মিসিং পার্সেল</span>
            <span class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-sm font-bold"><i class="fa-solid fa-triangle-exclamation"></i></span>
        </div>
        <div class="text-2xl font-black text-rose-700 mt-2"><?= number_format($summary['total_missing_courier']) ?> টি</div>
        <p class="text-[11px] text-rose-600 font-bold mt-1">আমরা দিয়েছি, কুরিয়ার ইন-ট্রানজিট করেনি!</p>
    </div>
</div>

<!-- Missing Parcels Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass-location text-rose-600"></i>
                <span>অনুপস্থিত / মিসিং পার্সেল তালিকা (<?= count($missingParcels) ?> টি চিহ্নিত)</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">যেসব পার্সেল আমাদের কর্মীরা স্ক্যান করে সিল করেছে কিন্তু কুরিয়ার এখনো ইন-ট্রানজিট করেনি।</p>
        </div>
        <?php if (!empty($missingParcels)): ?>
            <button type="button" onclick="copyClaimNotice()" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold hover:bg-rose-700 transition">
                <i class="fa-solid fa-copy mr-1"></i> তালিকা কপি করুন
            </button>
        <?php endif; ?>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-extrabold">
                <tr>
                    <th class="p-3">অর্ডার নং</th>
                    <th class="p-3">গ্রাহক ও মোবাইল</th>
                    <th class="p-3">কুরিয়ার ও কনসাইনমেন্ট</th>
                    <th class="p-3 text-right">COD টাকা</th>
                    <th class="p-3">ওয়্যারহাউস সিল তথ্য</th>
                    <th class="p-3">কুরিয়ার স্ট্যাটাস</th>
                    <th class="p-3 text-center">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($missingParcels)): ?>
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-400">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-1 block"></i>
                            কোনো মিসিং পার্সেল নেই! ওয়্যারহাউস ও কুরিয়ার ১০০% সামঞ্জস্যপূর্ণ।
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($missingParcels as $p): ?>
                        <tr class="hover:bg-rose-50/40 transition">
                            <td class="p-3 font-mono font-bold text-slate-900">#<?= htmlspecialchars((string)($p['order_number'] ?: $p['id'])) ?></td>
                            <td class="p-3">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$p['customer_name']) ?></div>
                                <div class="font-mono text-slate-500 text-[11px]"><?= htmlspecialchars((string)$p['customer_phone']) ?></div>
                            </td>
                            <td class="p-3 font-mono">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase <?= $p['courier_provider'] === 'steadfast' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' ?>">
                                    <?= htmlspecialchars((string)$p['courier_provider']) ?>
                                </span>
                                <div class="font-bold text-slate-800 text-[11px] mt-0.5"><?= htmlspecialchars((string)($p['consignment_id'] ?: 'Pending')) ?></div>
                            </td>
                            <td class="p-3 text-right font-mono font-bold text-slate-900">৳<?= number_format((float)$p['total_amount']) ?></td>
                            <td class="p-3 text-[11px]">
                                <div class="font-bold text-slate-800"><i class="fa-solid fa-user-check text-emerald-600 mr-1"></i><?= htmlspecialchars((string)($p['packed_by'] ?: 'Staff')) ?></div>
                                <div class="text-slate-500"><?= !empty($p['packed_at']) ? date('M d, h:i A', strtotime($p['packed_at'])) : 'N/A' ?></div>
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    <?php $csRaw = strtolower((string)($p['courier_status'] ?: 'in_review')); echo htmlspecialchars(match($csRaw) {
                                        'in_review', 'pending', 'pickup_requested', 'pickup_pending' => 'পিকআপ / রিভিউতে আছে',
                                        'in_transit', 'transit', 'assigned_for_delivery', 'delivery_ongoing', 'at_the_sorting_hub' => 'পথে আছে',
                                        'delivered' => 'ডেলিভার্ড', 'returned', 'return_received' => 'রিটার্ন',
                                        'cancelled', 'canceled' => 'বাতিল', 'on_hold', 'hold', 'delivery_on_hold' => 'অন হোল্ড',
                                        'not_configured' => 'সেটআপ করা নেই', default => 'কুরিয়ার স্ট্যাটাস আপডেট হচ্ছে',
                                    }); ?>
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                <button type="button" onclick="syncSingleParcel(<?= (int)$p['id'] ?>, this)" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                    <i class="fa-solid fa-rotate mr-0.5"></i> সিঙ্ক
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
