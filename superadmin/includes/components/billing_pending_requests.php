<?php
declare(strict_types=1);

/**
 * Superadmin Pending Merchant TrxID Payment Requests Table
 * Strictly < 75 lines (FAANG Modular Rule 3 Compliant).
 */

if (empty($pendingRequests)) {
    return;
}
$csrfField = function_exists('superadmin_csrf_field') ? superadmin_csrf_field() : '';
?>
<div class="bg-slate-900 rounded-2xl border border-amber-500/40 p-4 sm:p-5 space-y-3 shadow-xl">
    <div class="flex items-center justify-between">
        <h2 class="text-sm sm:text-base font-black text-amber-400 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>পেন্ডিং মার্চেন্ট পেমেন্ট রিকোয়েস্ট (<?= count($pendingRequests) ?> টি)</span>
        </h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-800">
                <tr>
                    <th class="py-2 px-3">স্টোর</th>
                    <th class="py-2 px-3">প্ল্যান</th>
                    <th class="py-2 px-3">মাধ্যম ও TrxID</th>
                    <th class="py-2 px-3">পরিমাণ</th>
                    <th class="py-2 px-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                <?php foreach ($pendingRequests as $pr): ?>
                <tr>
                    <td class="py-2.5 px-3 font-bold text-white">
                        <?= htmlspecialchars((string)($pr['store_name'] ?? ('Store #' . $pr['tenant_id']))) ?>
                        <span class="block text-[10px] font-mono text-slate-400"><?= htmlspecialchars((string)($pr['subdomain'] ?? '')) ?></span>
                    </td>
                    <td class="py-2.5 px-3 uppercase font-bold text-amber-300"><?= htmlspecialchars((string)$pr['requested_plan']) ?></td>
                    <td class="py-2.5 px-3 font-mono">
                        <span class="text-emerald-400 font-bold"><?= htmlspecialchars((string)$pr['payment_method']) ?></span> ·
                        <span class="text-white select-all"><?= htmlspecialchars((string)$pr['trx_id']) ?></span>
                    </td>
                    <td class="py-2.5 px-3 font-mono font-black text-emerald-400">৳<?= number_format((float)$pr['amount'], 0) ?></td>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1.5">
                        <form method="POST" class="inline">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="resolve_payment_request">
                            <input type="hidden" name="request_id" value="<?= (int)$pr['id'] ?>">
                            <input type="hidden" name="decision" value="approve">
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-[11px] cursor-pointer">Approve</button>
                        </form>
                        <form method="POST" class="inline">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="resolve_payment_request">
                            <input type="hidden" name="request_id" value="<?= (int)$pr['id'] ?>">
                            <input type="hidden" name="decision" value="reject">
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/30 font-bold text-[11px] cursor-pointer">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
