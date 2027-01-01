<?php
declare(strict_types=1);

/**
 * Component: Native Mobile App-Style Order Cards List
 * Replaces horizontal-scrolling table on mobile viewports (< 768px).
 * FAANG Modular Standard: Strictly < 180 lines (Rule 3).
 *
 * @version 2.0.0
 */

if (!isset($recentOrders) || !is_array($recentOrders) || empty($recentOrders)) {
    return;
}
?>

<div class="block md:hidden divide-y divide-slate-100" id="dash-orders-mobile-list">
    <?php foreach ($recentOrders as $order): ?>
        <?php
            $orderCode = $order['order_number'] ?: ('#' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT));
            $oStat = strtolower((string)($order['status'] ?? ''));
            $cStat = strtolower((string)($order['courier_status'] ?? ''));
            $cid = trim((string)($order['consignment_id'] ?? ''));
            $hasCid = ($cid !== '');
            $provider = strtolower((string)($order['courier_provider'] ?? ''));
            $amountFormatted = AdminDashboardService::formatBdt((float)$order['total_amount']);
            $isAdvance = ((float)($order['rto_advance_paid'] ?? 0)) > 0;
            $cleanPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
            $waPhone = str_starts_with($cleanPhone, '880') ? $cleanPhone : (str_starts_with($cleanPhone, '0') ? ('88' . $cleanPhone) : ('880' . $cleanPhone));
            $waStore = !empty($projectName) ? $projectName : 'মিষ্টি রানী শপ';
            $customerName = (string)($order['customer_name'] ?: 'অজ্ঞাত গ্রাহক');
            $itemsSummary = (string)($order['items_summary'] ?: 'আইটেম');
            $waMsg = "🌸 আসসালামু আলাইকুম " . $customerName . "!\n" . $waStore . " এ আপনার অর্ডারটি কনফার্ম করা হয়েছে।\n\n📦 অর্ডার নং: " . $orderCode . "\n🛍️ পণ্য: " . $itemsSummary . "\n💵 মোট বিল (COD): " . $amountFormatted . "\n🚚 ডেলিভারি: আগামী ২-৩ দিনের মধ্যে ইনশাআল্লাহ পেয়ে যাবেন।\n\nপার্সেলটি পৌঁছালে চেক করে রিসিভ করার অনুরোধ রইল। ধন্যবাদ! 💖";
            $waUrl = $cleanPhone !== '' ? ("https://wa.me/{$waPhone}?text=" . rawurlencode($waMsg)) : '#';
            $timeStr = !empty($order['order_date']) ? date('h:i A, d M', strtotime((string)$order['order_date'] . ' UTC')) : '—';
            $relAge = (string)($order['relative_age'] ?? '');
            $isFresh = !empty($order['is_fresh']);
            $district = (string)($order['detected_district'] ?? 'বাংলাদেশ');
            $notes = trim((string)($order['notes'] ?? ''));

            // Cancelled/test orders must never show courier booking links (same guard as Orders page).
            $isCourierBookable = !in_array($oStat, ['cancelled', 'canceled', 'cancel'], true)
                && preg_match('/^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i', (string)($order['customer_name'] ?? '')) !== 1;

            $fGroups = ['all'];
            $isIssue = in_array($oStat, ['cancelled', 'canceled', 'hold'], true) || in_array($cStat, ['returned', 'return_received', 'lost', 'cancelled', 'canceled'], true);
            $isDeliv = ($cStat === 'delivered' || $oStat === 'delivered');
            if (!$hasCid && !in_array($oStat, ['cancelled', 'canceled', 'delivered'], true)) $fGroups[] = 'unbooked';
            if (!$isIssue && !$isDeliv && (in_array($oStat, ['shipped', 'courier'], true) || in_array($cStat, ['in_transit', 'transit', 'in_review', 'pending', 'picked_up', 'pickup_requested', 'at_the_sorting_hub', 'pickup_pending', 'assigned_for_pickup', 'picked', 'assigned_for_delivery', 'delivery_ongoing'], true))) $fGroups[] = 'transit';
            if ($isDeliv) $fGroups[] = 'delivered';
            if ($isIssue) $fGroups[] = 'issues';

            $badgeClass = match($oStat) {
                'new', 'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                'processing' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'shipped', 'courier' => 'bg-blue-50 text-blue-700 border-blue-200',
                'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'cancelled', 'canceled' => 'bg-rose-50 text-rose-700 border-rose-200',
                'hold' => 'bg-purple-50 text-purple-700 border-purple-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200'
            };

            $statusLabel = match($oStat) {
                'new', 'pending' => 'নিউ অর্ডার', 'processing', 'confirmed' => 'প্রসেসিং / কনফার্ম',
                'shipped', 'courier', 'assigned_for_delivery', 'in_transit', 'delivering' => 'পথে আছে',
                'delivered', 'delivery', 'complete', 'completed', 'partial_delivered' => 'ডেলিভার্ড',
                'cancelled', 'canceled', 'cancel' => 'বাতিল', 'hold', 'on_hold' => 'অন হোল্ড (কল হোল্ড)',
                'returned', 'return', 'return_received', 'return_in_transit' => 'রিটার্ন',
                default => 'অন্যান্য স্ট্যাটাস'
            };

            $provBadge = match($provider) {
                'steadfast' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'pathao' => 'bg-rose-50 text-rose-700 border-rose-200', default => 'bg-slate-100 text-slate-700 border-slate-200'
            };

            $cStatLabel = match($cStat) {
                'in_transit', 'transit' => 'পথে আছে (In Transit)', 'delivered' => 'ডেলিভার্ড (Delivered)',
                'cancelled', 'canceled' => 'বাতিল (Canceled)', 'returned', 'return_received' => 'রিটার্ন (Returned)',
                'in_review', 'pending' => 'পিকআপ রিকোয়েস্ট', 'on_hold', 'hold', 'delivery_on_hold' => 'অন হোল্ড', 'not_configured' => 'সেটআপ করা নেই', default => $cStat ? 'কুরিয়ার স্ট্যাটাস আপডেট হচ্ছে' : 'প্রসেসিং'
            };

            $searchStr = strtolower($orderCode . ' ' . $customerName . ' ' . $cleanPhone . ' ' . $district . ' ' . $cid . ' ' . (string)($order['employee_name'] ?? ''));
        ?>
        <div class="p-3.5 space-y-2.5 transition hover:bg-slate-50/70" 
             data-order-card 
             data-filter-group="<?= implode(' ', $fGroups) ?>"
             data-search-text="<?= htmlspecialchars($searchStr) ?>">
            
            <!-- Card Header: Order Code, Time, Status -->
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 min-w-0">
                    <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" 
                       class="font-mono font-black text-xs text-slate-900 hover:text-orange-600 transition flex items-center gap-1">
                        <span>#<?= htmlspecialchars((string)$orderCode) ?></span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-slate-400"></i>
                    </a>
                    <button type="button" onclick="window.copyToClipboard('<?= $orderCode ?>', this, event);" class="text-slate-400 hover:text-orange-600 transition text-[10px]" title="অর্ডার কোড কপি">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                    <?php if ($relAge !== ''): ?>
                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded <?= $isFresh ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
                            <?= $isFresh ? '<span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse mr-0.5"></span>' : '' ?><?= htmlspecialchars($relAge) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <span class="<?= $badgeClass ?> px-2 py-0.5 rounded-full text-[9px] font-black border uppercase tracking-wider shrink-0">
                    <?= htmlspecialchars($statusLabel) ?>
                </span>
            </div>

            <!-- Customer Details & Quick Contact Buttons -->
            <div class="flex items-start justify-between gap-2 bg-slate-50/80 p-2 rounded-xl border border-slate-100">
                <div class="min-w-0 flex-1">
                    <div class="font-extrabold text-xs text-slate-800 truncate"><?= htmlspecialchars($customerName) ?></div>
                    <div class="flex items-center gap-1.5 mt-0.5 text-[10px] text-slate-500">
                        <span class="bg-white text-slate-600 px-1.5 py-0.2 rounded border border-slate-200 font-bold shrink-0">📍 <?= htmlspecialchars($district) ?></span>
                        <span class="truncate text-slate-400 font-medium"><?= htmlspecialchars($itemsSummary) ?></span>
                    </div>
                </div>

                <!-- 1-Tap WhatsApp & Call -->
                <div class="flex items-center gap-1 shrink-0 pt-0.5">
                    <?php if ($cleanPhone !== ''): ?>
                        <a href="<?= $waUrl ?>" 
                           target="_blank" 
                           class="w-7 h-7 rounded-lg bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white border border-emerald-200 flex items-center justify-center text-xs transition"
                           title="WhatsApp কনফার্মেশন পাঠান">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <a href="tel:<?= $cleanPhone ?>" 
                           class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200 flex items-center justify-center text-xs transition"
                           title="Call">
                            <i class="fa-solid fa-phone"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cancellation Note (if any) -->
            <?php if (($oStat === 'cancelled' || $oStat === 'canceled' || $oStat === 'hold') && $notes !== ''): ?>
                <div class="text-[10px] text-rose-700 bg-rose-50 border border-rose-200/80 rounded-lg px-2.5 py-1 font-semibold flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-info text-rose-500"></i>
                    <span class="truncate"><?= htmlspecialchars($notes) ?></span>
                </div>
            <?php endif; ?>

            <!-- Bottom Row: Price, Logistics & Assigned Staff -->
            <div class="flex items-center justify-between gap-2 text-xs pt-0.5">
                <div class="flex items-center gap-1.5">
                    <span class="font-black text-slate-900"><?= htmlspecialchars($amountFormatted) ?></span>
                    <?php if ($isAdvance): ?>
                        <span class="text-[9px] font-black px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">অগ্রিম পেইড</span>
                    <?php else: ?>
                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-50 text-amber-700 border border-amber-200">COD</span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-2">
                    <?php if (!empty($order['employee_name'])): ?>
                        <span class="text-[9px] font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                            👤 <?= htmlspecialchars((string)$order['employee_name']) ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($hasCid): ?>
                        <div class="flex items-center gap-1">
                            <span class="<?= $provBadge ?> px-1.5 py-0.2 rounded text-[8px] font-black uppercase border"><?= strtoupper($provider ?: 'কুরিয়ার') ?></span>
                            <button type="button" 
                                    onclick="window.copyToClipboard('<?= $cid ?>', this, event);" 
                                    class="font-mono text-[10px] font-bold text-slate-700 hover:text-orange-600 bg-white border border-slate-200 px-1.5 py-0.5 rounded cursor-pointer flex items-center gap-1 shadow-2xs" 
                                    title="CID কপি করুন">
                                <span>#<?= htmlspecialchars($cid) ?></span>
                                <i class="fa-regular fa-copy text-[8px] text-slate-400"></i>
                            </button>
                        </div>
                    <?php elseif ($isCourierBookable): ?>
                        <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="text-[10px] font-bold text-orange-600 hover:text-orange-700 bg-orange-50 px-2 py-0.5 rounded border border-orange-200">
                            বুকিং বাকি <i class="fa-solid fa-arrow-right text-[8px]"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
