<?php
declare(strict_types=1);

/**
 * Flagged Suspicious Orders Radar Partial
 * Dual-View: Mobile cards (< 768px) and Desktop table (>= 768px).
 * Strictly < 95 lines (FAANG Modular Rule 3).
 *
 * @var array $flaggedOrders
 * @version 3.528.0
 */
if (empty($flaggedOrders)) {
    return;
}
?>
<!-- Flagged Suspicious Orders Radar -->
<div class="bg-white rounded-2xl shadow-sm border border-stone-200 p-4 sm:p-5 space-y-3">
    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
        <h2 class="text-xs sm:text-sm font-bold text-rose-700 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i> শিল্ডে আটকানো সাম্প্রতিক সন্দেহভাজন অর্ডার
        </h2>
        <span class="text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200">
            <?= count($flaggedOrders) ?> টি অর্ডার
        </span>
    </div>

    <!-- Mobile Dual-View Cards (block md:hidden) -->
    <div class="block md:hidden space-y-2.5">
        <?php foreach ($flaggedOrders as $fo): ?>
            <div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50/30 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800 text-xs">#<?= htmlspecialchars((string)($fo['order_number'] ?? '')) ?></span>
                    <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded-full font-bold text-[10px]">
                        <?= htmlspecialchars((string)($fo['fraud_flags'] ?? 'bot_or_velocity')) ?>
                    </span>
                </div>
                <div class="text-xs space-y-1">
                    <div class="font-bold text-slate-800"><?= htmlspecialchars((string)($fo['customer_name'] ?? '')) ?></div>
                    <div class="text-slate-500 font-mono text-[11px]"><?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?></div>
                    <div class="text-slate-400 font-mono text-[11px]">IP: <?= htmlspecialchars((string)($fo['ip_address'] ?? 'N/A')) ?></div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-rose-100">
                    <?php if (!empty($fo['ip_address'])): ?>
                        <button onclick="quickBan('ip', '<?= htmlspecialchars((string)$fo['ip_address']) ?>')" class="flex-1 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold transition active:scale-95 cursor-pointer text-center">
                            ব্যান আইপি
                        </button>
                    <?php endif; ?>
                    <button onclick="quickBan('phone', '<?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?>')" class="flex-1 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition active:scale-95 cursor-pointer text-center">
                        ব্যান ফোন
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Desktop View (hidden md:block) -->
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-rose-50/50 text-rose-800 font-bold uppercase text-[10px] border-b border-rose-100">
                <tr>
                    <th class="py-2.5 px-3">অর্ডার #</th>
                    <th class="py-2.5 px-3">কাস্টমার ও ফোন</th>
                    <th class="py-2.5 px-3">আইপি এড্রেস</th>
                    <th class="py-2.5 px-3">ডিটেক্টেড ফ্ল্যাগ</th>
                    <th class="py-2.5 px-3 text-right">তাৎক্ষণিক অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php foreach ($flaggedOrders as $fo): ?>
                <tr class="hover:bg-rose-50/30 transition">
                    <td class="py-2.5 px-3 font-bold text-slate-800"><?= htmlspecialchars((string)($fo['order_number'] ?? '')) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="font-bold text-slate-700"><?= htmlspecialchars((string)($fo['customer_name'] ?? '')) ?></span><br>
                        <span class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?></span>
                    </td>
                    <td class="py-2.5 px-3 font-mono text-slate-600"><?= htmlspecialchars((string)($fo['ip_address'] ?? 'N/A')) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded font-bold text-[10px]"><?= htmlspecialchars((string)($fo['fraud_flags'] ?? 'bot_or_velocity')) ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right space-x-1">
                        <?php if (!empty($fo['ip_address'])): ?>
                            <button onclick="quickBan('ip', '<?= htmlspecialchars((string)$fo['ip_address']) ?>')" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-[11px] font-bold cursor-pointer">ব্যান আইপি</button>
                        <?php endif; ?>
                        <button onclick="quickBan('phone', '<?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?>')" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-[11px] font-bold cursor-pointer">ব্যান ফোন</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>