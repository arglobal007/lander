<?php
declare(strict_types=1);

/**
 * Superadmin Fraud Shield - Active Blacklist Table Component
 * Displays paginated/filtered global banned entries and unban controls.
 * FAANG Modular Rule 3 Compliant (< 45 lines).
 *
 * @version 2.0.0
 */
?>
<!-- Blacklist Table -->
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">টাইপ</th><th class="py-3 px-4">টার্গেট ভ্যালু</th><th class="py-3 px-4">ব্যানের কারণ</th>
                    <th class="py-3 px-3">কে ব্লক করেছে</th><th class="py-3 px-3">তারিখ</th><th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <?php if (!empty($blacklist)): foreach ($blacklist as $b): ?>
                <tr class="hover:bg-slate-800/40 transition">
                    <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $b['type'] === 'phone' ? 'bg-blue-500/20 text-blue-400 border border-blue-500/30' : 'bg-purple-500/20 text-purple-400 border border-purple-500/30' ?>"><?= strtoupper($b['type']) ?></span></td>
                    <td class="py-3 px-4 font-mono font-bold text-white"><?= htmlspecialchars($b['value']) ?></td>
                    <td class="py-3 px-4 text-slate-300 max-w-xs truncate"><?= htmlspecialchars($b['reason'] ?: 'Platform Security Ban') ?></td>
                    <td class="py-3 px-3 text-slate-400"><?= htmlspecialchars($b['blocked_by']) ?></td>
                    <td class="py-3 px-3 text-slate-500 font-mono text-[11px]"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></td>
                    <td class="py-3 px-4 text-right">
                        <form method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত এই এন্ট্রিটি ব্ল্যাকলিস্ট থেকে অপসারণ করতে চান?');" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                            <input type="hidden" name="action" value="remove_ban"><input type="hidden" name="ban_id" value="<?= (int)$b['id'] ?>">
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-rose-500/20 text-slate-300 hover:text-rose-400 border border-slate-700 transition text-[11px]"><i class="fa-solid fa-trash-can mr-1"></i> আনব্যান</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">কোনো ব্ল্যাকলিস্ট রেকর্ড পাওয়া যায়নি।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
