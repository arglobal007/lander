<?php
/**
 * Pending Branch Stock Restock Requests Banner & Action Panel
 * Phase 574 - Multi-Branch Inventory & Stock Collision Guard
 *
 * @var array $pendingRestocks
 */
if (empty($pendingRestocks)) return;
?>
<div class="bg-amber-50 border border-amber-200/90 rounded-3xl p-5 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200/60 pb-3">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                <i class="fa-solid fa-boxes-packing"></i>
            </div>
            <div>
                <h3 class="text-sm font-black text-amber-950 flex items-center gap-2">
                    জেলা পার্টনারদের পেন্ডিং রিস্টক আবেদন
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-200 text-amber-900 font-mono">
                        <?= count($pendingRestocks) ?> টি অপেক্ষমাণ
                    </span>
                </h3>
                <p class="text-[11px] text-amber-800">পার্টনারদের অনুরোধ পর্যালোচনা করে সেন্ট্রাল ওয়্যারহাউস থেকে সরাসরি স্টক কোটা বরাদ্দ দিন</p>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-amber-200/80 text-amber-900 uppercase text-[10px] tracking-wider font-black">
                    <th class="py-2 px-3">রিকোয়েস্ট নং</th>
                    <th class="py-2 px-3">জেলা ও ব্রাঞ্চ</th>
                    <th class="py-2 px-3">পার্টনার</th>
                    <th class="py-2 px-3">প্রোডাক্ট</th>
                    <th class="py-2 px-3 text-center">অনুরোধকৃত স্টক</th>
                    <th class="py-2 px-3 text-center">সেন্ট্রাল বিদ্যমান স্টক</th>
                    <th class="py-2 px-3">নোট</th>
                    <th class="py-2 px-3 text-right">পদক্ষেপ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-amber-200/40">
                <?php foreach ($pendingRestocks as $req): ?>
                    <tr class="hover:bg-amber-100/50 transition">
                        <td class="py-2.5 px-3 font-mono font-bold text-amber-900"><?= htmlspecialchars((string)$req['request_no']) ?></td>
                        <td class="py-2.5 px-3">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars((string)$req['district_name']) ?></span>
                            <span class="text-[10px] text-slate-500"><?= htmlspecialchars((string)$req['branch_name']) ?></span>
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="font-semibold text-slate-800 block"><?= htmlspecialchars((string)$req['partner_name']) ?></span>
                            <span class="text-[10px] text-slate-500 font-mono"><?= htmlspecialchars((string)$req['partner_phone']) ?></span>
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars((string)$req['product_name']) ?></span>
                            <span class="text-[10px] text-slate-500 font-mono">SKU: <?= htmlspecialchars((string)$req['sku']) ?></span>
                        </td>
                        <td class="py-2.5 px-3 text-center font-mono font-black text-amber-900 text-sm">
                            +<?= number_format((int)$req['requested_qty']) ?>
                        </td>
                        <td class="py-2.5 px-3 text-center font-mono font-bold <?= (int)$req['central_stock'] < (int)$req['requested_qty'] ? 'text-rose-600' : 'text-emerald-700' ?>">
                            <?= number_format((int)$req['central_stock']) ?> টি
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600 max-w-xs truncate">
                            <?= htmlspecialchars((string)($req['notes'] ?: '-')) ?>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                            <form method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত এই <?= htmlspecialchars((string)$req['product_name']) ?> পণ্যের <?= (int)$req['requested_qty'] ?> টি স্টক <?= htmlspecialchars((string)$req['district_name']) ?> ব্রাঞ্চে বরাদ্দ দিতে চান?');">
                                <?= baby_katha_csrf_field() ?>
                                <input type="hidden" name="action" value="approve_restock">
                                <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-check"></i> অনুমোদন ও স্টক বরাদ্দ
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
