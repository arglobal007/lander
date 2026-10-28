<?php
declare(strict_types=1);

/**
 * Superadmin Tenants Table View Component
 * Modular presentation component (< 120 lines, Global Rule 3).
 */
?>
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">আইডি</th>
                    <th class="py-3 px-4">স্টোরের নাম ও মালিক</th>
                    <th class="py-3 px-4">সাবডোমেইন</th>
                    <th class="py-3 px-4">কাস্টম ডোমেইন</th>
                    <th class="py-3 px-3 text-center">মোট অর্ডার</th>
                    <th class="py-3 px-3 text-right">মোট সেলস</th>
                    <th class="py-3 px-3 text-center">স্ট্যাটাস</th>
                    <th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <?php if (!empty($tenants)): ?>
                    <?php foreach ($tenants as $t): ?>
                    <?php $tJson = htmlspecialchars(json_encode($t, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3 px-4 font-mono text-slate-500 font-bold">#<?= $t['id'] ?></td>
                        <td class="py-3 px-4">
                            <p class="font-bold text-white"><?= htmlspecialchars($t['name']) ?></p>
                            <p class="text-[11px] text-amber-400 font-medium"><?= htmlspecialchars($t['admin_name'] ?? 'ওনার') ?> <?= !empty($t['phone']) ? '(' . htmlspecialchars($t['phone']) . ')' : '' ?></p>
                            <p class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($t['admin_email']) ?></p>
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-300">
                            <a href="https://<?= htmlspecialchars($t['subdomain']) ?>.khajurabazar.store" target="_blank" class="hover:text-amber-400 underline decoration-slate-700">
                                <?= htmlspecialchars($t['subdomain']) ?>.khajurabazar.store
                            </a>
                        </td>
                        <td class="py-3 px-4 font-mono">
                            <?php if (!empty($t['custom_domain'])): ?>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <a href="https://<?= htmlspecialchars($t['custom_domain']) ?>" target="_blank" class="text-blue-400 hover:underline flex items-center gap-1 font-semibold">
                                        <i class="fa-solid fa-link text-[10px]"></i> <?= htmlspecialchars($t['custom_domain']) ?>
                                    </a>
                                    <button type="button" onclick="openHostingerModal('<?= htmlspecialchars($t['custom_domain']) ?>')" title="Hostinger পার্ক ও SSL ভেরিফাই করুন" class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-amber-400 border border-slate-700 transition">
                                        <i class="fa-solid fa-bolt text-[9px]"></i> Hostinger
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="text-slate-600 italic">কানেক্ট করা হয়নি</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 text-center font-bold text-slate-200"><?= number_format((int)($t['total_orders'] ?? 0)) ?></td>
                        <td class="py-3 px-3 text-right font-bold text-emerald-400">৳ <?= number_format((float)($t['total_revenue'] ?? 0)) ?></td>
                        <td class="py-3 px-3 text-center">
                            <form method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="tenant_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="status" value="<?= $t['status'] ?>">
                                <?php if ((int)$t['id'] === 1): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">MASTER</span>
                                <?php else: ?>
                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-bold transition <?= $t['status'] === 'active' ? 'bg-emerald-500/20 text-emerald-400 hover:bg-rose-500/20 hover:text-rose-400' : 'bg-rose-500/20 text-rose-400 hover:bg-emerald-500/20 hover:text-emerald-400' ?>">
                                        <?= strtoupper($t['status']) ?> (টগল)
                                    </button>
                                <?php endif; ?>
                            </form>
                        </td>
                        <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                            <button type="button" onclick="copyCredentials('<?= htmlspecialchars($t['name']) ?>', '<?= htmlspecialchars($t['admin_name']) ?>', '<?= htmlspecialchars($t['admin_email']) ?>', '<?= htmlspecialchars($t['subdomain']) ?>')" title="লগইন তথ্য কপি করুন" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition border border-slate-700 text-xs font-semibold">
                                <i class="fa-solid fa-copy"></i> কপি
                            </button>
                            <button type="button" onclick='openEditTenant(<?= $tJson ?>)' title="স্টোর ও ক্রেডেনশিয়াল পরিবর্তন করুন" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 transition border border-slate-700 text-xs font-semibold">
                                <i class="fa-solid fa-pen-to-square"></i> এডিট
                            </button>
                            <?php if ((int)$t['id'] > 1): ?>
                                <button type="button" onclick="activateTenantStock(<?= (int)$t['id'] ?>)" title="১-ক্লিকে এই স্টোরের সকল পণ্যে ৫০ স্টক সক্রিয় করুন" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 transition border border-slate-700 text-xs font-semibold">
                                    <i class="fa-solid fa-boxes-packing"></i> স্টক ৫০
                                </button>
                            <?php endif; ?>
                            <a href="switch_tenant.php?id=<?= $t['id'] ?>&csrf_token=<?= superadmin_csrf_token() ?>" title="১-ক্লিকে এই স্টোরে শ্যাডো সুইচ করুন" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition shadow-sm">
                                <i class="fa-solid fa-arrow-right-to-bracket"></i> প্রবেশ
                            </a>
                            <?php if ((int)$t['id'] > 1): ?>
                                <button type="button" onclick="confirmDeleteTenant(<?= (int)$t['id'] ?>, '<?= htmlspecialchars(addslashes($t['name'])) ?>')" title="স্টোর ও যাবতীয় ডেটা স্থায়ীভাবে ডিলিট করুন" class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white transition border border-rose-500/30 text-xs font-semibold">
                                    <i class="fa-solid fa-trash-can"></i> মুছুন
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="py-8 text-center text-slate-500">কোনো স্টোর পাওয়া যায়নি।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
