<?php
declare(strict_types=1);

/**
 * Superadmin Tenants Billing Table Component
 * Strictly under 120 lines (FAANG Modular Rule 3).
 */
?>
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">মার্চেন্ট স্টোর</th>
                    <th class="py-3 px-4">ওনার ও মোবাইল</th>
                    <th class="py-3 px-3 text-right">মাসিক ফি</th>
                    <th class="py-3 px-3 text-center">পরবর্তী বিলিং ডেট</th>
                    <th class="py-3 px-3 text-center">বিলিং স্ট্যাটাস</th>
                    <th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <?php if (!empty($tenants)): ?>
                    <?php foreach ($tenants as $t): ?>
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3 px-4">
                            <p class="font-bold text-white"><?= htmlspecialchars($t['name']) ?></p>
                            <span class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($t['custom_domain'] ?: $t['subdomain'] . '.khajurabazar.store') ?></span>
                        </td>
                        <td class="py-3 px-4">
                            <p class="text-slate-200"><?= htmlspecialchars($t['admin_name']) ?></p>
                            <p class="text-amber-400 font-mono text-[11px]"><?= htmlspecialchars($t['phone'] ?: 'N/A') ?></p>
                        </td>
                        <td class="py-3 px-3 text-right font-black text-emerald-400 font-mono text-sm">
                            ৳ <?= number_format((float)$t['monthly_fee']) ?>
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-slate-300">
                            <?= htmlspecialchars((string)($t['billing_due_date'] ?? 'নির্ধারিত হয়নি')) ?>
                        </td>
                        <td class="py-3 px-3 text-center">
                            <?php if ($t['status'] === 'suspended' || $t['billing_status'] === 'suspended'): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">LOCKED</span>
                            <?php elseif ($t['billing_status'] === 'due' || $t['billing_status'] === 'overdue'): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">DUE</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">ACTIVE</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                            <button @click="selectedTenant = <?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>; payModal = true" class="px-2.5 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600 text-emerald-400 hover:text-white border border-emerald-500/30 font-bold transition text-xs">
                                <i class="fa-solid fa-receipt mr-1"></i> পেমেন্ট জমা
                            </button>
                            <?php if ($t['status'] === 'suspended' || $t['billing_status'] === 'suspended'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="tenant_id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="new_status" value="paid">
                                    <input type="hidden" name="fee" value="<?= (float)$t['monthly_fee'] ?>">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-blue-600/20 hover:bg-blue-600 text-blue-400 hover:text-white border border-blue-500/30 font-bold transition text-xs">
                                        <i class="fa-solid fa-lock-open mr-1"></i> আনলক
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" onsubmit="return confirm('এই মার্চেন্টের ড্যাশবোর্ড কি সাসপেন্ড/লক করতে চান?');" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="tenant_id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="new_status" value="suspended">
                                    <input type="hidden" name="fee" value="<?= (float)$t['monthly_fee'] ?>">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-500/30 font-bold transition text-xs">
                                        <i class="fa-solid fa-lock mr-1"></i> লক
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">কোনো মার্চেন্ট বিলিং রেকর্ড পাওয়া যায়নি।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
