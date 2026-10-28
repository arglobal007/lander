<?php
declare(strict_types=1);

/**
 * Superadmin SMS Wallet - Requests Queue View Component
 * Modular presentation layer (Rule 3 compliant).
 */
?>
<!-- Requests Queue Table -->
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">মার্চেন্ট</th>
                    <th class="py-3 px-3 text-center">প্যাকেজ</th>
                    <th class="py-3 px-3 text-right">টাকা</th>
                    <th class="py-3 px-4">পেমেন্ট মেথড ও TrxID</th>
                    <th class="py-3 px-3 text-center">স্ট্যাটাস</th>
                    <th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <?php if (!empty($requests)): ?>
                    <?php foreach ($requests as $r): ?>
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($r['tenant_name'] ?: 'Store #' . $r['tenant_id']) ?></td>
                        <td class="py-3 px-3 text-center font-bold text-amber-400 font-mono"><?= number_format((int)$r['package_sms']) ?> SMS</td>
                        <td class="py-3 px-3 text-right font-bold text-emerald-400 font-mono">৳ <?= number_format((float)$r['amount']) ?></td>
                        <td class="py-3 px-4 font-mono text-slate-300">
                            <span class="text-purple-400 font-bold"><?= htmlspecialchars($r['payment_method']) ?></span>: <?= htmlspecialchars($r['trx_id']) ?>
                        </td>
                        <td class="py-3 px-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'approved' ? 'bg-emerald-500/20 text-emerald-400' : ($r['status'] === 'pending' ? 'bg-amber-500/20 text-amber-400' : 'bg-rose-500/20 text-rose-400') ?>">
                                <?= strtoupper($r['status']) ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <?php if ($r['status'] === 'pending'): ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                <input type="hidden" name="action" value="approve_recharge">
                                <input type="hidden" name="recharge_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition text-xs">
                                    <i class="fa-solid fa-check mr-1"></i> অনুমোদন
                                </button>
                            </form>
                            <?php else: ?>
                                <span class="text-slate-500 text-[11px] font-semibold">সম্পন্ন</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">কোনো রিচার্জ রিকোয়েস্ট নেই।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
