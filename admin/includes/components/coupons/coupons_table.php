<?php
declare(strict_types=1);

/**
 * Enterprise Promotional Coupons Table Partial
 * Dual-View: Mobile cards (< 768px) and Desktop table (>= 768px).
 * Strictly < 140 lines (FAANG Modular Rule 3).
 *
 * @var array $coupons
 * @version 3.529.0
 */
?>
<!-- Coupons Table & Mobile Cards -->
<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
    <div class="block lg:hidden p-4 space-y-3">
        <?php if (empty($coupons)): ?>
            <div class="py-12 text-center text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">
                <i class="fa-solid fa-ticket-simple text-2xl mb-1 text-slate-300"></i>
                <p class="font-bold text-xs text-slate-500">কোনো কুপন পাওয়া যায়নি</p>
            </div>
        <?php else: foreach ($coupons as $c): ?>
            <div class="p-3.5 rounded-xl border border-stone-200 bg-white shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold text-slate-900 bg-stone-100 px-2.5 py-1 rounded-lg border border-stone-200 tracking-wider text-xs">
                            <?= htmlspecialchars((string)($c['code'] ?? '')) ?>
                        </span>
                        <button type="button" @click="copyCode('<?= htmlspecialchars((string)($c['code'] ?? ''), ENT_QUOTES) ?>')" class="text-slate-400 hover:text-amber-600 text-xs p-1 cursor-pointer">
                            <i class="fa-solid" :class="copiedCode === '<?= htmlspecialchars((string)($c['code'] ?? ''), ENT_QUOTES) ?>' ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                        </button>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold <?= ($c['status_key'] ?? '') === 'active' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : (($c['status_key'] ?? '') === 'expired' ? 'bg-rose-100 text-rose-800' : 'bg-stone-100 text-slate-700') ?>">
                        <?= ($c['status_key'] ?? '') === 'active' ? 'সক্রিয়' : (($c['status_key'] ?? '') === 'expired' ? 'মেয়াদ শেষ' : (($c['status_key'] ?? '') === 'used_up' ? 'সীমা শেষ' : 'বন্ধ')) ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs py-2 px-2.5 bg-stone-50/70 rounded-lg border border-stone-100">
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">ডিসকাউন্ট</span>
                        <span class="font-bold text-slate-900">
                            <?= ($c['discount_type'] ?? '') === 'flat' ? '৳' . number_format((float)($c['discount_value'] ?? 0)) . ' ফ্ল্যাট' : number_format((float)($c['discount_value'] ?? 0)) . '% ছাড়' ?>
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">ব্যবহার সংখ্যা</span>
                        <span class="font-bold text-slate-800">
                            <?= (int)($c['used_count'] ?? 0) ?><?= !empty($c['usage_limit']) ? ' / ' . (int)$c['usage_limit'] : ' বার' ?>
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">শর্তাবলী</span>
                        <span class="text-slate-700 text-[11px]">মিন: ৳<?= number_format((float)($c['min_order_amount'] ?? 0)) ?></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">মোট ছাড় প্রদান</span>
                        <span class="font-bold text-emerald-700">৳<?= number_format((float)($c['total_discount_given'] ?? 0)) ?></span>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1 border-t border-stone-100 text-xs">
                    <span class="text-[11px] text-slate-400">
                        <?= !empty($c['expires_at']) ? 'মেয়াদ: ' . date('d M Y', strtotime((string)$c['expires_at'])) : 'আজীবন মেয়াদ' ?>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <form method="POST">
                            <?= baby_katha_csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
                            <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg transition <?= !empty($c['is_active']) ? 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200' : 'text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200' ?>" title="<?= !empty($c['is_active']) ? 'বন্ধ করুন' : 'চালু করুন' ?>">
                                <i class="fa-solid <?= !empty($c['is_active']) ? 'fa-pause' : 'fa-play' ?> mr-1 text-[10px]"></i> <?= !empty($c['is_active']) ? 'পজ' : 'চালু' ?>
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('এই কুপনটি ডিলিট করতে চান?');">
                            <?= baby_katha_csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
                            <button type="submit" class="px-2.5 py-1 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition cursor-pointer">
                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Desktop View (hidden lg:block) -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-stone-50 text-slate-700 uppercase font-semibold text-xs border-b border-stone-200">
                <tr>
                    <th class="py-3 px-4">কুপন কোড</th>
                    <th class="py-3 px-4">ডিসকাউন্ট</th>
                    <th class="py-3 px-4">শর্তাবলী</th>
                    <th class="py-3 px-4 text-center">ব্যবহার সংখ্যা</th>
                    <th class="py-3 px-4 text-right">মোট ছাড়</th>
                    <th class="py-3 px-4 text-center">স্ট্যাটাস</th>
                    <th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (empty($coupons)): ?>
                <tr><td colspan="7" class="py-12 text-center text-slate-400"><i class="fa-solid fa-ticket-simple text-3xl mb-2 text-slate-300"></i><p class="font-medium text-slate-500">কোনো কুপন পাওয়া যায়নি</p></td></tr>
                <?php else: foreach ($coupons as $c): ?>
                <tr class="hover:bg-amber-50/30 transition-colors">
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-slate-900 bg-stone-100 px-2 py-0.5 rounded border border-stone-200 tracking-wider text-xs"><?= htmlspecialchars((string)($c['code'] ?? '')) ?></span>
                            <button type="button" @click="copyCode('<?= htmlspecialchars((string)($c['code'] ?? ''), ENT_QUOTES) ?>')" class="text-slate-400 hover:text-amber-600 text-xs">
                                <i class="fa-solid" :class="copiedCode === '<?= htmlspecialchars((string)($c['code'] ?? ''), ENT_QUOTES) ?>' ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                            </button>
                        </div>
                    </td>
                    <td class="py-3 px-4">
                        <span class="font-bold text-slate-900">
                            <?= ($c['discount_type'] ?? '') === 'flat' ? '৳' . number_format((float)($c['discount_value'] ?? 0)) . ' ফ্ল্যাট' : number_format((float)($c['discount_value'] ?? 0)) . '% ছাড়' ?>
                        </span>
                        <?php if (!empty($c['max_discount'])): ?>
                        <span class="block text-[11px] text-slate-400">সর্বোচ্চ ৳<?= number_format((float)$c['max_discount']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-xs">
                        <p class="text-slate-700">মিন: ৳<?= number_format((float)($c['min_order_amount'] ?? 0)) ?></p>
                        <p class="text-[11px] text-slate-400"><?= !empty($c['expires_at']) ? 'মেয়াদ: ' . date('d M Y', strtotime((string)$c['expires_at'])) : 'আজীবন মেয়াদ' ?></p>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <span class="font-bold text-slate-900"><?= (int)($c['used_count'] ?? 0) ?></span>
                        <span class="text-xs text-slate-400"><?= !empty($c['usage_limit']) ? ' / ' . (int)$c['usage_limit'] : ' বার' ?></span>
                    </td>
                    <td class="py-3 px-4 text-right font-bold text-emerald-700">৳<?= number_format((float)($c['total_discount_given'] ?? 0)) ?></td>
                    <td class="py-3 px-4 text-center">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= ($c['status_key'] ?? '') === 'active' ? 'bg-emerald-100 text-emerald-800' : (($c['status_key'] ?? '') === 'expired' ? 'bg-rose-100 text-rose-800' : 'bg-stone-100 text-slate-700') ?>">
                            <?= ($c['status_key'] ?? '') === 'active' ? 'সক্রিয়' : (($c['status_key'] ?? '') === 'expired' ? 'মেয়াদ শেষ' : (($c['status_key'] ?? '') === 'used_up' ? 'সীমা শেষ' : 'বন্ধ')) ?>
                        </span>
                    </td>
                    <td class="py-3 px-4 text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <form method="POST">
                                <?= baby_katha_csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
                                <button type="submit" class="p-1.5 text-xs font-semibold rounded-lg <?= !empty($c['is_active']) ? 'text-amber-700 bg-amber-50 hover:bg-amber-100' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' ?>" title="<?= !empty($c['is_active']) ? 'বন্ধ করুন' : 'চালু করুন' ?>">
                                <i class="fa-solid <?= !empty($c['is_active']) ? 'fa-pause' : 'fa-play' ?>"></i>
                            </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('এই কুপনটি ডিলিট করতে চান?');">
                                <?= baby_katha_csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
                                <button type="submit" class="p-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>