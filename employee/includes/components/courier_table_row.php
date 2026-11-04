<?php
declare(strict_types=1);

/**
 * Employee Courier Table Row Component
 * Included by courier_table.php for each parcel in the loop.
 * 
 * @var array  $p
 * @var int    $oid
 * @var string $cid
 * @var bool   $hasCid
 * @var int    $attempt
 * @var string $phone
 * @var string $waPhone
 * @var string $trackUrl
 * @var string $riderPhone
 * @var string $waRiderPhone
 */
?>
<tr class="hover:bg-orange-50/20 dark:hover:bg-slate-800/40 transition-colors" data-order-id="<?= $oid ?>">
    <!-- 1. Order -->
    <td class="px-4 py-3 align-top font-medium">
        <span class="font-bold text-gray-900 dark:text-slate-100 block font-mono text-xs">#<?= htmlspecialchars((string)$p['order_number']) ?></span>
        <span class="text-[10px] text-gray-400 dark:text-slate-500 block mt-0.5"><?= htmlspecialchars((string)substr($p['order_date'] ?? '', 0, 16)) ?></span>
        <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-800/60 max-w-[130px] truncate" title="<?= htmlspecialchars((string)$p['landing_page_title']) ?>">
            <?= htmlspecialchars((string)$p['landing_page_title']) ?>
        </span>
    </td>

    <!-- 2. Customer -->
    <td class="px-4 py-3 align-top">
        <?php $rowAddrMeta = employee_parse_order_meta((string)$p['shipping_address']); ?>
        <p class="font-bold text-gray-900 dark:text-slate-100"><?= htmlspecialchars((string)$p['customer_name']) ?></p>
        <div class="flex items-center gap-1.5 mt-0.5">
            <span class="font-mono text-xs text-gray-600 dark:text-slate-300 select-all"><?= htmlspecialchars($phone) ?></span>
            <a href="tel:<?= htmlspecialchars($phone) ?>" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-700" title="সরাসরি কল"><i class="fas fa-phone-alt text-[10px]"></i></a>
            <button type="button" onclick="sendTrackingWhatsApp('<?= htmlspecialchars($waPhone) ?>', '<?= htmlspecialchars((string)$p['customer_name']) ?>', '<?= htmlspecialchars((string)$p['order_number']) ?>', '<?= htmlspecialchars($cid) ?>', '<?= htmlspecialchars($trackUrl) ?>')" class="text-[#25D366] hover:opacity-80" title="WhatsApp বার্তা"><i class="fab fa-whatsapp text-xs"></i></button>
        </div>
        <?php if (!empty($rowAddrMeta['district'])): ?>
        <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-black bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 mt-1">
            <i class="fas fa-location-dot text-[8px] text-rose-500"></i>
            <?= htmlspecialchars($rowAddrMeta['district']) ?><?= (!empty($rowAddrMeta['thana']) && $rowAddrMeta['thana'] !== 'সদর') ? ' › ' . htmlspecialchars($rowAddrMeta['thana']) : '' ?>
        </span>
        <?php endif; ?>
        <p class="text-[11px] text-gray-600 dark:text-slate-300 mt-0.5 max-w-[200px] truncate" title="<?= htmlspecialchars($rowAddrMeta['clean_address'] ?: (string)$p['shipping_address']) ?>"><?= htmlspecialchars($rowAddrMeta['clean_address'] ?: (string)$p['shipping_address']) ?></p>
    </td>

    <!-- 3. Items & COD -->
    <td class="px-4 py-3 align-top">
        <p class="font-medium text-gray-800 dark:text-slate-200 line-clamp-2 max-w-[170px]"><?= htmlspecialchars((string)($p['items_summary'] ?: 'Product')) ?></p>
        <p class="font-bold text-orange-600 dark:text-orange-400 font-mono mt-1 text-xs">৳<?= number_format((float)$p['total_amount']) ?> COD</p>
        <?php if ($hasCid): ?>
        <div class="flex items-center gap-1 mt-1 font-mono text-[10px] text-gray-500 dark:text-slate-400">
            <span>CID:</span> <span class="font-bold text-gray-800 dark:text-slate-200 select-all"><?= htmlspecialchars($cid) ?></span>
            <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($cid) ?>', this, event)" class="text-gray-400 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400"><i class="far fa-copy text-[9px]"></i></button>
        </div>
        <?php endif; ?>
    </td>

    <!-- 4. Delivery Attempt Selector -->
    <td class="px-4 py-3 align-top whitespace-nowrap">
        <div class="space-y-1.5">
            <div><?= employee_courier_attempt_pill($attempt) ?></div>
            <label for="parcel_attempt_<?= $oid ?>" class="sr-only">ডেলিভারি অ্যাটেমপ্ট #<?= $oid ?></label>
            <select id="parcel_attempt_<?= $oid ?>" name="parcel_attempt_<?= $oid ?>" aria-label="ডেলিভারি অ্যাটেমপ্ট" onchange="updateParcelAttempt(<?= $oid ?>, this.value, this)" class="px-2 py-1 text-[11px] font-bold rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-800 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-orange-400 cursor-pointer">
                <option value="0" <?= $attempt === 0 ? 'selected' : '' ?>>🚚 ইন-ট্রানজিট</option>
                <option value="1" <?= $attempt === 1 ? 'selected' : '' ?>>🎯 ১ম ডেলিভারি চেষ্টা</option>
                <option value="2" <?= $attempt === 2 ? 'selected' : '' ?>>⚠️ ২য় ডেলিভারি চেষ্টা</option>
                <option value="3" <?= $attempt >= 3 ? 'selected' : '' ?>>🚨 ৩য়+ ডেলিভারি চেষ্টা</option>
            </select>
        </div>
    </td>

    <!-- 5. Rider Contact -->
    <td class="px-4 py-3 align-top">
        <div class="space-y-1">
            <?php if (!empty($riderName)): ?>
            <div class="flex items-center gap-1 text-[10px] font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50/90 dark:bg-indigo-950/60 px-1.5 py-0.5 rounded border border-indigo-200/60 dark:border-indigo-800/60 max-w-[125px] truncate" title="রাইডার: <?= htmlspecialchars($riderName) ?>">
                <i class="fas fa-motorcycle text-indigo-500 text-[9px] shrink-0"></i>
                <span class="truncate"><?= htmlspecialchars($riderName) ?></span>
            </div>
            <?php endif; ?>
            <label for="rider_phone_<?= $oid ?>" class="sr-only">রাইডারের ফোন #<?= $oid ?></label>
            <input type="tel" id="rider_phone_<?= $oid ?>" name="rider_phone_<?= $oid ?>" autocomplete="tel" aria-label="Rider phone" value="<?= htmlspecialchars($riderPhone) ?>" onchange="saveRiderPhone(<?= $oid ?>, this.value)" placeholder="রাইডারের ফোন..." data-i18n-placeholder="rider_phone_ph" class="w-28 px-2 py-1 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-mono dark:text-slate-200 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-400">
            <?php if ($riderPhone !== ''): ?>
            <div class="flex items-center gap-1">
                <a href="tel:<?= htmlspecialchars($riderPhone) ?>" class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-[10px] font-bold"><i class="fas fa-phone-alt mr-0.5"></i>কল</a>
                <button type="button" onclick="window.open('https://wa.me/<?= htmlspecialchars($waRiderPhone) ?>?text=<?= urlencode('আসসালামু আলাইকুম রাইডার ভাই, পার্সেল #' . $p['order_number'] . ' নিয়ে কথা ছিল।') ?>', '_blank')" class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 text-[10px] font-bold"><i class="fab fa-whatsapp mr-0.5"></i>চ্যাট</button>
            </div>
            <?php endif; ?>
        </div>
    </td>

    <!-- 6. Internal Note -->
    <td class="px-4 py-3 align-top">
        <label for="parcel_note_<?= $oid ?>" class="sr-only">অভ্যন্তরীণ নোট #<?= $oid ?></label>
        <input type="text" id="parcel_note_<?= $oid ?>" name="parcel_note_<?= $oid ?>" autocomplete="off" aria-label="Parcel note" value="<?= htmlspecialchars((string)($p['notes'] ?? '')) ?>" onchange="saveParcelNote(<?= $oid ?>, this.value)" placeholder="নোট লিখুন..." data-i18n-placeholder="note_ph" class="w-full min-w-[130px] px-2 py-1 bg-gray-50 dark:bg-slate-800 hover:bg-white dark:hover:bg-slate-750 focus:bg-white dark:focus:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-lg text-xs dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-orange-400">
    </td>

    <!-- 7. Actions -->
    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
        <div class="flex items-center justify-end gap-1.5">
            <button type="button" onclick="openDeliveryMsgModalByOrder(<?= $oid ?>)" class="px-2 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-2xs transition flex items-center gap-1 cursor-pointer" title="ডেলিভারি মেসেজিং হাব">
                <i class="fas fa-paper-plane text-[10px]"></i> <span data-i18n="msg_hub">মেসেজ</span>
            </button>
            <?php if ($hasCid): ?>
            <button type="button" onclick="openLiveTrackingModal('<?= htmlspecialchars($cid) ?>', '<?= htmlspecialchars((string)($p['courier_provider'] ?: 'steadfast')) ?>')" class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-2xs transition flex items-center gap-1 cursor-pointer" title="লাইভ ট্র্যাকিং দেখুন">
                <i class="fas fa-location-dot text-[10px]"></i> <span data-i18n="track">ট্র্যাক</span>
            </button>
            <?php else: ?>
            <span class="px-2.5 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 rounded-lg text-xs font-bold inline-flex items-center gap-1 border border-slate-200 dark:border-slate-700" title="কুরিয়ার পার্সেল এখনো বুকিং করা হয়নি">
                <i class="fas fa-clock text-slate-400 text-[10px]"></i> <span>বুকিং বাকি</span>
            </span>
            <?php endif; ?>
            <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($trackUrl) ?>', this, event)" class="w-7 h-7 bg-white dark:bg-slate-800 hover:bg-orange-50 dark:hover:bg-slate-750 border border-gray-200 dark:border-slate-700 rounded-lg text-gray-600 dark:text-slate-300 hover:text-orange-600 dark:hover:text-orange-400 flex items-center justify-center transition shadow-2xs cursor-pointer" title="কাস্টমার ট্র্যাকিং লিংক কপি">
                <i class="fas fa-link text-[10px]"></i>
            </button>
        </div>
    </td>
</tr>
