<?php
declare(strict_types=1);

/**
 * Employee Courier Mobile Cards Component (< 768px Viewport)
 * Designed for 100% smartphone touch optimization, 1-tap call/WhatsApp to customer & rider.
 * Strictly < 200 lines (FAANG Modular Rule).
 * @var array $parcels
 */
require_once __DIR__ . '/../helpers/order_format_helper.php';
?>
<div class="block lg:hidden space-y-4 mb-6" id="courierMobileCardContainer">
    <?php if (empty($parcels)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border-2 border-gray-200 dark:border-slate-800 p-8 text-center text-gray-400 dark:text-slate-500 shadow-2xs">
            <i class="fas fa-inbox text-4xl mb-2 block opacity-40"></i>
            <p class="font-bold text-gray-600 dark:text-slate-400 text-sm"><span data-i18n="no_parcels_found">এই ক্যাটাগরিতে কোনো পার্সেল নেই</span></p>
        </div>
    <?php else: ?>
        <?php foreach ($parcels as $p): 
            $oid = (int)$p['id'];
            $cid = (string)($p['consignment_id'] ?: $p['courier_tracking_code']);
            $hasCid = ($cid !== '');
            $attempt = (int)($p['delivery_attempt'] ?? 0);
            $rawPhone = (string)$p['customer_phone'];
            $cleanPhone = employee_clean_phone($rawPhone);
            $waPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : ('88' . $cleanPhone);
            $trackUrl = 'https://khajurabazar.store/track.php?q=' . urlencode((string)($p['order_number'] ?: $cleanPhone));
            $riderPhone = trim((string)($p['rider_phone'] ?? ''));
            $riderName = trim((string)($p['rider_name'] ?? ''));
            $cleanRiderPhone = employee_clean_phone($riderPhone);
            $waRiderPhone = str_starts_with($cleanRiderPhone, '88') ? $cleanRiderPhone : ('88' . $cleanRiderPhone);

            $borderClass = 'border-l-cyan-500';
            if ($attempt === 1) $borderClass = 'border-l-blue-500';
            if ($attempt === 2) $borderClass = 'border-l-amber-500';
            if ($attempt >= 3) $borderClass = 'border-l-rose-600';
            if (strtolower($p['status'] ?? '') === 'delivered') $borderClass = 'border-l-emerald-500';
            if (in_array(strtolower($p['status'] ?? ''), ['returned', 'canceled'], true)) $borderClass = 'border-l-slate-500';
        ?>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/90 dark:border-slate-800 <?= $borderClass ?> border-l-[6px] shadow-sm overflow-hidden p-3.5 space-y-3" data-order-id="<?= $oid ?>">
            <!-- 1. Header: Order # + Landing Page + Attempt Badge -->
            <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-100 dark:border-slate-800 pb-2.5">
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                    <span class="font-extrabold text-xs font-mono text-gray-900 dark:text-slate-100 bg-gray-100 dark:bg-slate-800 px-2 py-0.5 rounded-lg border border-gray-200 dark:border-slate-700">
                        #<?= htmlspecialchars((string)$p['order_number']) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-800/60 truncate max-w-[110px]">
                        <?= htmlspecialchars((string)$p['landing_page_title']) ?>
                    </span>
                </div>
                <div>
                    <?= employee_courier_attempt_pill($attempt) ?>
                </div>
            </div>

            <!-- 2. Customer Info & 1-Tap Direct Call/WhatsApp -->
            <?php $addrMeta = employee_parse_order_meta((string)$p['shipping_address']); ?>
            <div class="bg-slate-50/80 dark:bg-slate-800/80 rounded-xl p-2.5 border border-slate-100 dark:border-slate-800 flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-gray-900 dark:text-slate-100 text-xs truncate"><?= htmlspecialchars((string)$p['customer_name']) ?></p>
                    <p class="text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 mt-0.5 select-all"><?= htmlspecialchars($cleanPhone) ?></p>
                    <?php if (!empty($addrMeta['district'])): ?>
                    <div class="mt-1 flex items-center gap-1">
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-black bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 shadow-2xs">
                            <i class="fas fa-location-dot text-[9px] text-rose-500"></i>
                            <?= htmlspecialchars($addrMeta['district']) ?><?= (!empty($addrMeta['thana']) && $addrMeta['thana'] !== 'সদর') ? ' › ' . htmlspecialchars($addrMeta['thana']) : '' ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <p class="text-xs text-slate-800 dark:text-slate-200 font-medium mt-1 leading-snug break-words">
                        <i class="fas fa-map-marker-alt text-rose-500 text-[10px] mr-0.5"></i><?= htmlspecialchars($addrMeta['clean_address'] ?: (string)$p['shipping_address']) ?>
                    </p>
                </div>
                <div class="flex flex-col gap-1.5 shrink-0">
                    <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="h-8 px-2.5 rounded-lg bg-emerald-600 active:scale-95 text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs" title="সরাসরি কল">
                        <i class="fas fa-phone-alt text-[10px]"></i> <span data-i18n="call">কল</span>
                    </a>
                    <button type="button" onclick="sendTrackingWhatsApp('<?= htmlspecialchars($waPhone) ?>', '<?= htmlspecialchars((string)$p['customer_name']) ?>', '<?= htmlspecialchars((string)$p['order_number']) ?>', '<?= htmlspecialchars($cid) ?>', '<?= htmlspecialchars($trackUrl) ?>')" class="h-8 px-2.5 rounded-lg bg-[#25D366] active:scale-95 text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                        <i class="fab fa-whatsapp text-xs"></i> <span data-i18n="chat">চ্যাট</span>
                    </button>
                </div>
            </div>

            <!-- 3. Parcel, Courier CID & COD Amount -->
            <div class="p-2.5 rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/60 dark:bg-slate-800/60 flex items-center justify-between text-xs gap-2">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] text-gray-600 dark:text-slate-300 line-clamp-1 font-medium"><?= htmlspecialchars((string)($p['items_summary'] ?: 'Product')) ?></p>
                    <div class="flex items-center gap-1.5 mt-1 font-mono text-[11px]">
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-black uppercase <?= strtolower($p['courier_provider'] ?? '') === 'pathao' ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' ?>">
                            <?= htmlspecialchars((string)($p['courier_provider'] ?: 'Steadfast')) ?>
                        </span>
                        <span class="text-gray-500 dark:text-slate-400">CID:</span>
                        <span class="font-bold text-gray-800 dark:text-slate-200 select-all truncate max-w-[100px]"><?= htmlspecialchars($cid) ?></span>
                        <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($cid) ?>', this, event)" class="text-gray-400 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 cursor-pointer">
                            <i class="far fa-copy text-[10px]"></i>
                        </button>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="text-[10px] text-gray-400 dark:text-slate-500 block"><span data-i18n="courier_cod">কুরিয়ার COD</span></span>
                    <span class="font-extrabold text-sm text-orange-600 dark:text-orange-400 font-mono">৳<?= number_format((float)$p['total_amount']) ?></span>
                </div>
            </div>

            <!-- 4. Quick Attempt Stage Switcher (1-Tap Thumb Action) -->
            <div class="bg-orange-50/60 dark:bg-slate-800/80 p-2 rounded-xl border border-orange-200/60 dark:border-slate-700">
                <div class="flex items-center justify-between text-[11px] mb-1.5">
                    <span class="font-bold text-gray-700 dark:text-slate-300"><i class="fas fa-sliders text-orange-600 mr-1"></i><span data-i18n="delivery_stage_title">ডেলিভারি অ্যাটেমপ্ট স্টেজ:</span></span>
                    <span class="text-[10px] text-gray-500 dark:text-slate-400"><span data-i18n="tap_to_change">ট্যাপ করে পরিবর্তন করুন</span></span>
                </div>
                <div class="grid grid-cols-4 gap-1">
                    <button type="button" onclick="quickSetAttempt(<?= $oid ?>, 0, this)" class="h-8 rounded-lg text-[11px] font-bold border transition <?= $attempt === 0 ? 'bg-cyan-600 text-white border-cyan-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-750' ?>">
                        <span data-i18n="btn_attempt_0">🚚 ট্রানজিট</span>
                    </button>
                    <button type="button" onclick="quickSetAttempt(<?= $oid ?>, 1, this)" class="h-8 rounded-lg text-[11px] font-bold border transition <?= $attempt === 1 ? 'bg-blue-600 text-white border-blue-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-750' ?>">
                        <span data-i18n="btn_attempt_1">🎯 ১ম</span>
                    </button>
                    <button type="button" onclick="quickSetAttempt(<?= $oid ?>, 2, this)" class="h-8 rounded-lg text-[11px] font-bold border transition <?= $attempt === 2 ? 'bg-amber-500 text-white border-amber-500 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-750' ?>">
                        <span data-i18n="btn_attempt_2">⚠️ ২য়</span>
                    </button>
                    <button type="button" onclick="quickSetAttempt(<?= $oid ?>, 3, this)" class="h-8 rounded-lg text-[11px] font-bold border transition <?= $attempt >= 3 ? 'bg-rose-600 text-white border-rose-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-750' ?>">
                        <span data-i18n="btn_attempt_3">🚨 ৩য়+</span>
                    </button>
                </div>
            </div>

            <!-- 5. Rider Communication Box -->
            <div class="p-2 rounded-xl border border-indigo-100 dark:border-slate-800 bg-indigo-50/30 dark:bg-slate-800/40">
                <?php if (!empty($riderName)): ?>
                <div class="flex items-center gap-1.5 mb-1.5 text-[11px] font-bold text-indigo-700 dark:text-indigo-300">
                    <i class="fas fa-motorcycle text-indigo-500 text-xs"></i>
                    <span><?= htmlspecialchars($riderName) ?></span>
                </div>
                <?php endif; ?>
                <div class="flex items-center gap-1.5">
                    <div class="relative flex-1">
                        <label for="mob_rider_phone_<?= $oid ?>" class="sr-only">রাইডারের মোবাইল নং #<?= $oid ?></label>
                        <i class="fas fa-motorcycle absolute left-2.5 top-2.5 text-indigo-500 text-[10px]"></i>
                        <input type="tel" id="mob_rider_phone_<?= $oid ?>" name="mob_rider_phone_<?= $oid ?>" autocomplete="tel" aria-label="Rider phone" value="<?= htmlspecialchars($riderPhone) ?>" onchange="saveRiderPhone(<?= $oid ?>, this.value)" placeholder="রাইডারের মোবাইল নং..." data-i18n-placeholder="rider_phone_ph" class="w-full pl-7 pr-2 py-1.5 bg-white dark:bg-slate-800 border border-indigo-200 dark:border-slate-700 dark:text-slate-200 rounded-lg text-xs font-mono focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <?php if ($cleanRiderPhone !== ''): ?>
                    <a href="tel:<?= htmlspecialchars($cleanRiderPhone) ?>" class="h-8 w-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs active:scale-95 shadow-2xs shrink-0" title="রাইডারকে কল দিন">
                        <i class="fas fa-phone-alt text-[10px]"></i>
                    </a>
                    <button type="button" onclick="const u='https://api.whatsapp.com/send?phone=<?= htmlspecialchars($waRiderPhone) ?>&text=<?= urlencode('আসসালামু আলাইকুম রাইডার ভাই, পার্সেল #' . $p['order_number'] . ' নিয়ে জরুরি কথা ছিল।') ?>'; if (/Android|iPhone|Mobile/i.test(navigator.userAgent)) { window.location.href = u; } else { window.open(u, '_blank'); }" class="h-8 w-8 rounded-lg bg-[#25D366] text-white flex items-center justify-center text-xs active:scale-95 shadow-2xs shrink-0 cursor-pointer" title="রাইডারকে WhatsApp বার্তা দিন">
                        <i class="fab fa-whatsapp text-sm"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 6. Internal Note Input -->
            <div>
                <label for="mob_parcel_note_<?= $oid ?>" class="sr-only">অভ্যন্তরীণ নোট #<?= $oid ?></label>
                <input type="text" id="mob_parcel_note_<?= $oid ?>" name="mob_parcel_note_<?= $oid ?>" autocomplete="off" aria-label="Parcel note" value="<?= htmlspecialchars((string)($p['notes'] ?? '')) ?>" onchange="saveParcelNote(<?= $oid ?>, this.value)" placeholder="নোট লিখুন (যেমন: রাইডার বিকেলে যাবে)..." data-i18n-placeholder="note_mobile_ph" class="w-full px-2.5 py-1.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 dark:text-slate-200 rounded-lg text-xs focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-400">
            </div>

            <!-- 7. Bottom Action Toolbar -->
            <div class="grid grid-cols-3 gap-1.5 pt-1 border-t border-gray-100 dark:border-slate-800">
                <button type="button" onclick="openDeliveryMsgModalByOrder(<?= $oid ?>)" class="h-9 rounded-xl bg-emerald-600 active:scale-95 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                    <i class="fas fa-paper-plane text-[10px]"></i> <span data-i18n="msg_hub">মেসেজ</span>
                </button>
                <?php if ($hasCid): ?>
                <button type="button" onclick="openLiveTrackingModal('<?= htmlspecialchars($cid) ?>', '<?= htmlspecialchars((string)($p['courier_provider'] ?: 'steadfast')) ?>')" class="h-9 rounded-xl bg-blue-600 active:scale-95 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                    <i class="fas fa-location-dot text-[10px]"></i> <span data-i18n="live_track">ট্র্যাক</span>
                </button>
                <?php else: ?>
                <a href="orders.php?search=<?= urlencode((string)$p['order_number']) ?>" class="h-9 rounded-xl bg-purple-600 active:scale-95 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-2xs" title="অর্ডারে যান ও বুকিং দিন">
                    <i class="fas fa-paper-plane text-[10px]"></i> <span>বুকিং দিন</span>
                </a>
                <?php endif; ?>
                <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($trackUrl) ?>', this, event)" class="h-9 rounded-xl bg-gray-100 dark:bg-slate-800 hover:bg-orange-50 dark:hover:bg-slate-750 text-gray-700 dark:text-slate-300 hover:text-orange-700 dark:hover:text-orange-400 active:scale-95 border border-gray-200 dark:border-slate-700 font-bold text-xs flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                    <i class="fas fa-link text-[10px]"></i> <span data-i18n="copy_link">লিংক</span>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
