<?php
declare(strict_types=1);

/**
 * Mobile Card View Component for Central Employee Dashboard (< 1024px Viewport)
 * Smartphone ergonomics: 1-Click order copying with full variant/size retention,
 * 1-tap Call & WhatsApp, real-time live courier tracking badges.
 * FAANG Modular Standard: Strictly < 180 lines (Rule 3).
 *
 * @var array $liveOrders
 * @var callable $buildCopyItems
 */
?>
<div class="block lg:hidden space-y-3.5 mb-6" id="dashboardMobileCardContainer">
    <?php if (empty($liveOrders)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 p-7 text-center text-gray-400 dark:text-gray-500 shadow-2xs">
            <i class="fas fa-inbox text-3xl mb-2 block opacity-40"></i>
            <p class="font-bold text-gray-700 dark:text-gray-200 text-sm">কোনো অর্ডার পাওয়া যায়নি</p>
            <p class="text-[11px] text-gray-400 mt-1">নতুন অর্ডার এন্ট্রি করুন অথবা সব অর্ডার দেখুন।</p>
            <div class="mt-4 flex items-center justify-center gap-2 flex-wrap">
                <button type="button" onclick="if(typeof openOrderChoiceModal==='function'){openOrderChoiceModal();}else if(typeof openManualOrderModal==='function'){openManualOrderModal(false);}else{window.location.href='orders.php?new_order=1';}" class="px-3.5 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs active:scale-95 transition">
                    <i class="fas fa-plus mr-1"></i> নতুন অর্ডার এন্ট্রি
                </button>
                <a href="dashboard.php?status=all" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold active:scale-95 transition">
                    সব অর্ডার দেখুন
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($liveOrders as $ord): 
            $oid = (int)$ord['id'];
            $rawPhone = (string)$ord['customer_phone'];
            $cleanPhone = employee_clean_phone($rawPhone);
            $waPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : ('88' . $cleanPhone);
            $badge = $ord['live_badge'];
            $cid = trim((string)($ord['consignment_id'] ?: $ord['courier_tracking_code']));
            $prov = strtolower((string)($ord['courier_provider'] ?? ''));
            $branchId = (int)($ord['branch_id'] ?? 0);
            $branchCode = strtolower((string)($ord['branch_code'] ?? ''));
            $isDhaka = ($branchId === 2 || $branchId === 6 || $branchId === 76 || $branchCode === 'dhaka');
            
            $items = $ord['order_items'] ?? ['প্রোডাক্ট × 1'];
            $meta = employee_parse_order_meta((string)$ord['shipping_address'], (string)($ord['notes'] ?? ''));
            $itemBadges = array_map(static fn($p) => employee_detect_variant((string)$p, $meta['size']), $items);
            $copyItems = $buildCopyItems($itemBadges, $items);
            $copyText = employee_build_copy_text($ord, $copyItems, $meta);
            $rawStatus = strtolower(trim((string)($ord['status'] ?? 'new')));
            $normStatus = in_array($rawStatus, ['new', 'pending'], true) ? 'new' : $rawStatus;
            $isCourierPushed = employee_is_courier_pushed($ord);
            $statusBadge = employee_status_badge((string)($ord['status'] ?? 'new'));
        ?>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/90 dark:border-slate-800 shadow-sm p-3.5 space-y-3" data-order-id="<?= $oid ?>">
            <!-- Header: Order #, Date & Live Courier Badge -->
            <div class="flex items-center justify-between gap-1.5 border-b border-gray-100 dark:border-slate-800 pb-2.5">
                <div>
                    <span class="font-black text-xs font-mono text-gray-900 dark:text-white bg-gray-100 dark:bg-slate-800 px-2 py-0.5 rounded-lg border border-gray-200 dark:border-slate-700">
                        #<?= htmlspecialchars((string)$ord['order_number']) ?>
                    </span>
                    <span class="text-[10px] text-gray-400 block mt-0.5 font-medium">
                        <?= employee_format_order_date((string)($ord['order_date'] ?? '')) ?>
                    </span>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-extrabold border <?= $badge['class'] ?>">
                        <i class="<?= $badge['icon'] ?> text-[9px]"></i>
                        <span><?= htmlspecialchars($badge['label']) ?></span>
                    </span>
                </div>
            </div>

            <!-- Customer Details & 1-Tap Call / WhatsApp -->
            <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-2.5 border border-slate-100 dark:border-slate-800 flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-gray-900 dark:text-white text-xs truncate">
                        <?= htmlspecialchars((string)$ord['customer_name']) ?>
                    </p>
                    <p class="text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 mt-0.5 select-all">
                        <?= htmlspecialchars((string)$ord['customer_phone']) ?>
                    </p>
                    <?php if (!empty($ord['shipping_address'])): ?>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-tight">
                            <i class="fas fa-location-dot text-rose-500 text-[10px] mr-0.5"></i>
                            <?= htmlspecialchars((string)$ord['shipping_address']) ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="flex flex-col gap-1.5 shrink-0">
                    <?php if ($cleanPhone !== ''): ?>
                        <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="h-8 px-2.5 rounded-lg bg-emerald-600 active:scale-95 text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs" title="সরাসরি কল">
                            <i class="fas fa-phone-alt text-[10px]"></i> <span>কল</span>
                        </a>
                        <a href="https://api.whatsapp.com/send?phone=<?= htmlspecialchars($waPhone) ?>" target="_blank" rel="noopener" class="h-8 px-2.5 rounded-lg bg-[#25D366] active:scale-95 text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs" title="WhatsApp বার্তা">
                            <i class="fab fa-whatsapp text-xs"></i> <span>চ্যাট</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Products with Variant & Size Badges -->
            <div class="p-2.5 rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/70 dark:bg-slate-800/40 space-y-1.5">
                <div class="text-[11px] font-semibold text-gray-700 dark:text-gray-200">
                    <?php foreach ($itemBadges as $ib): ?>
                        <div class="flex items-center flex-wrap gap-1 leading-snug">
                            <span><?= htmlspecialchars((string)$ib['display_name']) ?></span>
                            <?php if (!empty($ib['color'])): ?>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold bg-pink-100 text-pink-800 border border-pink-200">
                                    কালার: <?= htmlspecialchars((string)$ib['color']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($ib['size'])): ?>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200">
                                    সাইজ: <?= htmlspecialchars((string)$ib['size']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60 dark:border-slate-700/60 text-xs">
                    <div>
                        <?php
                        $isKothura = ($branchId === 65 || $branchId === 71 || $branchId === 74 || $branchCode === 'store_499113');
                        $isSadipur = ($branchId === 66 || $branchId === 72 || $branchId === 77 || $branchCode === 'store_243848');
                        if ($isDhaka): ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> ঢাকা হাব
                            </span>
                        <?php elseif ($isKothura): ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-indigo-50 dark:bg-indigo-950/80 text-indigo-800 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span> কোঠুরাকান্দি হাব
                            </span>
                        <?php elseif ($isSadipur): ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-purple-50 dark:bg-purple-950/80 text-purple-800 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span> সাদিপুর হাব
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-amber-50 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> যশোর হাব
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-gray-400 mr-1">COD:</span>
                        <span class="font-black text-sm text-gray-900 dark:text-white font-mono">
                            ৳<?= number_format((float)$ord['total_amount'], 0) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Courier Tracking & Consignment Bar (if booked) -->
            <?php if ($cid !== ''): ?>
                <div class="flex items-center justify-between p-2 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase <?= $prov === 'pathao' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' ?>">
                            <?= htmlspecialchars($prov ?: 'Courier') ?>
                        </span>
                        <span class="font-mono font-bold text-gray-700 dark:text-gray-300 select-all"><?= htmlspecialchars($cid) ?></span>
                    </div>
                    <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars($cid) ?>', this, event);" class="px-2 py-0.5 rounded bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-gray-300 text-[10px] font-bold flex items-center gap-1 hover:text-orange-600 transition cursor-pointer">
                        <i class="fas fa-copy text-[9px]"></i> ট্র্যাকিং কপি
                    </button>
                </div>
            <?php endif; ?>

            <!-- Quick Status & 1-Click Order Copy Actions -->
            <div class="space-y-2 pt-1 border-t border-gray-100 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <div class="flex-1 min-w-0">
                        <?php if ($isCourierPushed): ?>
                            <?= employee_courier_stage_badge($ord) ?>
                        <?php else: ?>
                        <select onchange="handleStatusChange(<?= $oid ?>, this.value, this)" 
                                data-prev-status="<?= htmlspecialchars($normStatus) ?>" 
                                data-order-number="#<?= htmlspecialchars((string)$ord['order_number']) ?>" 
                                class="w-full h-9 px-2 text-xs font-bold rounded-xl border cursor-pointer focus:outline-none focus:ring-2 focus:ring-orange-400 <?= $statusBadge ?> shadow-2xs truncate">
                            <option value="new" <?= in_array($normStatus, ['new', 'pending'], true) ? 'selected' : '' ?>>নিউ অর্ডার</option>
                            <option value="processing" <?= $normStatus === 'processing' ? 'selected' : '' ?>>কনফার্ম</option>
                            <option value="on_hold" <?= $normStatus === 'on_hold' ? 'selected' : '' ?>>অন হোল্ড</option>
                            <option value="canceled" <?= in_array($normStatus, ['canceled', 'cancelled'], true) ? 'selected' : '' ?>>বাতিল</option>
                        </select>
                        <?php endif; ?>
                    </div>
                    <a href="orders.php?search=<?= urlencode((string)$ord['order_number']) ?>" class="h-9 px-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-600 dark:text-gray-300 hover:text-orange-600 text-xs font-bold flex items-center gap-1 transition shrink-0" title="অর্ডার ফুলফিলমেন্ট ও কলিং">
                        <i class="fas fa-boxes-stacked text-[11px]"></i>
                    </a>
                </div>

                <button type="button" 
                        onclick="copyRowOrder(this, event)" 
                        data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" 
                        class="w-full py-2.5 px-3 rounded-xl bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 active:scale-98 text-white font-black text-xs flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
                        title="১-ক্লিক অর্ডার কপি (সাইজ ও কালারসহ)">
                    <i class="fas fa-copy text-sm"></i>
                    <span>সম্পূর্ণ অর্ডার কপি করুন</span>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
