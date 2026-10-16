<?php
declare(strict_types=1);

/**
 * Flagged Suspicious Orders Radar Partial
 * @var array $flaggedOrders
 */
if (empty($flaggedOrders)) {
    return;
}
?>
<!-- Flagged Suspicious Orders Radar -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
    <h2 class="text-sm font-bold text-rose-700 mb-3 flex items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation text-rose-500"></i> শিল্ডে আটকানো সাম্প্রতিক সন্দেহভাজন অর্ডার
    </h2>
    <div class="overflow-x-auto">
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
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($flaggedOrders as $fo): ?>
                <tr class="hover:bg-rose-50/30 transition">
                    <td class="py-2.5 px-3 font-bold text-slate-800"><?= htmlspecialchars((string)($fo['order_number'] ?? '')) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="font-bold text-slate-700"><?= htmlspecialchars((string)($fo['customer_name'] ?? '')) ?></span><br>
                        <span class="text-[11px] text-slate-500"><?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?></span>
                    </td>
                    <td class="py-2.5 px-3 font-mono text-slate-600"><?= htmlspecialchars((string)($fo['ip_address'] ?? 'N/A')) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded font-bold text-[10px]"><?= htmlspecialchars((string)($fo['fraud_flags'] ?? 'bot_or_velocity')) ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right space-x-1">
                        <?php if (!empty($fo['ip_address'])): ?>
                            <button onclick="quickBan('ip', '<?= htmlspecialchars((string)$fo['ip_address']) ?>')" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-[11px] font-bold">ব্যান আইপি</button>
                        <?php endif; ?>
                        <button onclick="quickBan('phone', '<?= htmlspecialchars((string)($fo['customer_phone'] ?? '')) ?>')" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-[11px] font-bold">ব্যান ফোন</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
