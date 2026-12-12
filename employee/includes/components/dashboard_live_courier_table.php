<?php
declare(strict_types=1);

/**
 * Live All Orders & Courier Status Unified Table Component
 * Real-time parcel tracking, customer call/chat actions, variant badges, and 1-click copy.
 * Strictly < 235 lines (FAANG Modular Rule 3 compliant).
 */

require_once __DIR__ . '/../helpers/order_format_helper.php';
require_once __DIR__ . '/../helpers/employee_courier_guard.php';

$filterStatus = strtolower(trim((string)($_GET['status'] ?? 'all')));
$searchVal = trim((string)($_GET['search'] ?? ''));

$buildTabUrl = static function(string $st): string {
    $params = array_merge($_GET, ['status' => $st]);
    unset($params['ajax'], $params['_v']);
    return '?' . http_build_query($params);
};

$buildCopyItems = static function(array $itemBadges, array $fallbackItems = []): array {
    if (empty($itemBadges)) return $fallbackItems;
    $list = [];
    foreach ($itemBadges as $ib) {
        $name = (string)($ib['display_name'] ?? '');
        $base = preg_replace('/\s*[×x]\s*\d+\s*$/u', '', $name);
        preg_match('/\s*[×x]\s*(\d+)\s*$/u', $name, $qm);
        $qty = !empty($qm[0]) ? trim($qm[0]) : '';
        $line = $base;
        if (!empty($ib['color'])) $line .= " [কালার: {$ib['color']}]";
        if (!empty($ib['size'])) $line .= " [সাইজ: {$ib['size']}]";
        if ($qty !== '') $line .= " " . $qty;
        $list[] = $line;
    }
    return $list;
};
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden mb-8">
    <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-gray-50/50 dark:bg-slate-900/50">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fas fa-satellite-dish text-orange-600 animate-pulse text-sm sm:text-base"></i>
                <span>লাইভ অর্ডার ও কুরিয়ার ট্র্যাকিং টেবিল</span>
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">আপনার সকল অর্ডার ও পার্সেলের রিয়েল-টাইম কুরিয়ার স্ট্যাটাস একনজরে</p>
        </div>
        <form method="GET" action="" class="flex items-center gap-2">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
            <div class="relative w-full sm:w-64">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="search" id="empLiveOrderSearch" name="search" aria-label="নাম, ফোন বা ট্র্যাকিং কোড দিয়ে অর্ডার খুঁজুন" value="<?= htmlspecialchars($searchVal) ?>" placeholder="নাম, ফোন বা ট্র্যাকিং..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-800 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-orange-400 transition">
            </div>
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-orange-600 text-white font-bold text-xs hover:bg-orange-700 transition">খুঁজুন</button>
            <?php if ($searchVal !== ''): ?><a href="<?= $buildTabUrl($filterStatus) ?>" class="p-1.5 rounded-xl text-gray-500 hover:text-gray-800 text-xs" title="রিসেট"><i class="fas fa-times"></i></a><?php endif; ?>
        </form>
    </div>

    <div class="px-4 py-2.5 border-b border-gray-100 dark:border-slate-800 flex items-center lg:flex-wrap gap-1.5 overflow-x-auto text-xs no-scrollbar bg-white dark:bg-slate-900">
        <?php 
        $tabs = [
            'all' => ['label' => 'সব অর্ডার', 'class' => 'bg-orange-600 text-white', 'icon' => ''],
            'in_transit' => ['label' => 'কুরিয়ারে পথে আছে', 'class' => 'bg-cyan-600 text-white', 'icon' => 'fas fa-truck-moving'],
            'delivered' => ['label' => 'সফল ডেলিভারি', 'class' => 'bg-emerald-600 text-white', 'icon' => 'fas fa-circle-check'],
            'processing' => ['label' => 'কনফার্ম (প্যাকিং)', 'class' => 'bg-indigo-600 text-white', 'icon' => 'fas fa-box-open'],
            'new' => ['label' => 'নতুন (কল বাকি)', 'class' => 'bg-amber-600 text-white', 'icon' => 'fas fa-clock'],
            'returned' => ['label' => 'বাতিল / রিটার্ন', 'class' => 'bg-rose-600 text-white', 'icon' => 'fas fa-ban']
        ];
        foreach ($tabs as $tKey => $tConf):
            $isActive = ($filterStatus === $tKey);
            $cls = $isActive ? ($tConf['class'] . ' shadow-2xs') : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200';
        ?>
            <a href="<?= $buildTabUrl($tKey) ?>" class="px-3 py-1 rounded-lg font-bold shrink-0 transition <?= $cls ?>">
                <?php if ($tConf['icon']): ?><i class="<?= $tConf['icon'] ?> mr-1 text-[10px]"></i><?php endif; ?><?= $tConf['label'] ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="p-3 sm:p-4 lg:hidden">
        <?php require __DIR__ . '/dashboard_mobile_cards.php'; ?>
    </div>

    <div class="hidden lg:block overflow-x-auto">
        <?php if (empty($liveOrders)): ?>
            <div class="p-12 text-center text-gray-400 dark:text-gray-500">
                <i class="fas fa-boxes-stacked text-4xl mb-3 block opacity-30"></i>
                <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">কোনো অর্ডার পাওয়া যায়নি</p>
                <p class="text-xs mt-1 text-gray-400">ফিল্টার পরিবর্তন করে অথবা নতুন অর্ডার এন্ট্রি দিয়ে চেষ্টা করুন।</p>
                <div class="mt-4 flex items-center justify-center gap-2">
                    <button type="button" onclick="if(typeof openOrderChoiceModal==='function'){openOrderChoiceModal();}else if(typeof openManualOrderModal==='function'){openManualOrderModal(false);}else{window.location.href='orders.php?new_order=1';}" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs cursor-pointer transition">
                        <i class="fas fa-plus mr-1"></i> নতুন অর্ডার এন্ট্রি
                    </button>
                    <a href="dashboard.php?status=all" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                        সব অর্ডার দেখুন
                    </a>
                </div>
            </div>
        <?php else: ?>
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 dark:bg-slate-800/60 border-b border-gray-200/80 dark:border-slate-700/80 text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-3.5 py-3">অর্ডার / তারিখ</th>
                        <th class="px-3.5 py-3">কাস্টমার ও কল</th>
                        <th class="px-3.5 py-3">প্রোডাক্ট</th>
                        <th class="px-3.5 py-3">টাকা (COD)</th>
                        <th class="px-3.5 py-3">হাব / ব্রাঞ্চ</th>
                        <th class="px-3.5 py-3">কুরিয়ার ও কনসাইনমেন্ট</th>
                        <th class="px-3.5 py-3">লাইভ কুরিয়ার স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800 font-medium">
                    <?php foreach ($liveOrders as $ord): 
                        $oid = (int)$ord['id'];
                        $cleanPhone = employee_clean_phone((string)$ord['customer_phone']);
                        $waPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : ('88' . $cleanPhone);
                        $badge = $ord['live_badge'];
                        $cid = trim((string)($ord['consignment_id'] ?: $ord['courier_tracking_code']));
                        $prov = strtolower((string)($ord['courier_provider'] ?? ''));
                        $bId = (int)($ord['branch_id'] ?? 0);
                        $bCode = strtolower((string)($ord['branch_code'] ?? ''));
                        $isDhaka = ($bId === 2 || $bId === 6 || $bId === 76 || $bCode === 'dhaka');
                        $isKothura = ($bId === 65 || $bId === 71 || $bId === 74 || $bCode === 'store_499113');
                        $isSadipur = ($bId === 66 || $bId === 72 || $bId === 77 || $bCode === 'store_243848');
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
                    <tr class="hover:bg-orange-50/20 dark:hover:bg-slate-800/40 transition" data-order-id="<?= $oid ?>">
                        <td class="px-3.5 py-3 align-top whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <span class="font-extrabold text-gray-900 dark:text-white font-mono text-xs block">#<?= htmlspecialchars((string)$ord['order_number']) ?></span>
                                <button type="button" onclick="copyRowOrder(this, event)" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" class="px-2 py-0.5 rounded-md bg-orange-50 hover:bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300 border border-orange-200 dark:border-orange-800 text-[10px] font-bold flex items-center gap-1 transition active:scale-95 cursor-pointer" title="১-ক্লিক অর্ডার কপি (কালার ও সাইজসহ)">
                                    <i class="fas fa-copy text-[9px]"></i> কপি
                                </button>
                            </div>
                            <span class="text-[10px] text-gray-400 block mt-0.5"><?= employee_format_order_date((string)($ord['order_date'] ?? '')) ?></span>
                        </td>
                        <td class="px-3.5 py-3 align-top min-w-[160px]">
                            <p class="font-bold text-gray-900 dark:text-white text-xs truncate"><?= htmlspecialchars((string)$ord['customer_name']) ?></p>
                            <p class="text-gray-500 dark:text-gray-400 font-mono text-[11px] mt-0.5"><?= htmlspecialchars((string)$ord['customer_phone']) ?></p>
                            <?php if ($cleanPhone !== ''): ?>
                                <div class="flex items-center gap-1 mt-1.5">
                                    <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 font-bold text-[10px] flex items-center gap-1 hover:bg-emerald-100 transition" title="সরাসরি কল"><i class="fas fa-phone-alt text-[9px]"></i> কল</a>
                                    <a href="https://api.whatsapp.com/send?phone=<?= htmlspecialchars($waPhone) ?>" target="_blank" rel="noopener" class="px-2 py-0.5 rounded-md bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-300 font-bold text-[10px] flex items-center gap-1 hover:bg-green-100 transition" title="WhatsApp বার্তা"><i class="fab fa-whatsapp text-[10px]"></i> চ্যাট</a>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-3.5 py-3 align-top max-w-[220px]">
                            <div class="space-y-1">
                                <?php foreach ($itemBadges as $ib): ?>
                                    <div class="text-xs text-gray-800 dark:text-gray-200 leading-snug">
                                        <span><?= htmlspecialchars((string)$ib['display_name']) ?></span>
                                        <?php if (!empty($ib['color'])): ?><span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold bg-pink-100 text-pink-800 border border-pink-200"><?= htmlspecialchars((string)$ib['color']) ?></span><?php endif; ?>
                                        <?php if (!empty($ib['size'])): ?><span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200"><?= htmlspecialchars((string)$ib['size']) ?></span><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!empty($ord['shipping_address'])): ?>
                                <p class="text-[10px] text-gray-400 truncate mt-1 max-w-[200px]" title="<?= htmlspecialchars((string)$ord['shipping_address']) ?>">
                                    <i class="fas fa-location-dot text-rose-500 mr-0.5"></i> <?= htmlspecialchars((string)$ord['shipping_address']) ?>
                                </p>
                            <?php endif; ?>
                        </td>
                        <td class="px-3.5 py-3 align-top whitespace-nowrap">
                            <span class="font-black text-gray-900 dark:text-white text-xs block">৳<?= number_format((float)$ord['total_amount'], 0) ?></span>
                        </td>
                        <td class="px-3.5 py-3 align-top whitespace-nowrap">
                            <?php if ($isDhaka): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> ঢাকা হাব</span>
                            <?php elseif ($isKothura): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-50 dark:bg-indigo-950/80 text-indigo-800 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800"><span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span> কোঠুরাকান্দি হাব</span>
                            <?php elseif ($isSadipur): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-purple-50 dark:bg-purple-950/80 text-purple-800 dark:text-purple-300 border border-purple-200 dark:border-purple-800"><span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span> সাদিপুর হাব</span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> যশোর হাব</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3.5 py-3 align-top whitespace-nowrap">
                            <?php if ($cid !== ''): ?>
                                <div class="space-y-1">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider <?= $prov === 'pathao' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' ?>"><?= htmlspecialchars($prov ?: 'Courier') ?></span>
                                    <div class="flex items-center gap-1 font-mono text-[11px] font-bold text-gray-700 dark:text-gray-300">
                                        <span><?= htmlspecialchars($cid) ?></span>
                                        <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars($cid) ?>', this, event);" class="text-gray-400 hover:text-orange-600 transition cursor-pointer" title="কপি করুন"><i class="fas fa-copy text-[10px]"></i></button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <span class="text-[11px] text-gray-400 italic">পুশ হয়নি</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3.5 py-3 align-top whitespace-nowrap">
                            <?php if ($isCourierPushed): ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold border <?= $badge['class'] ?>"><i class="<?= $badge['icon'] ?> text-[11px]"></i><span><?= htmlspecialchars($badge['label']) ?></span></span>
                            <?php else: ?>
                                <select aria-label="অর্ডার স্ট্যাটাস পরিবর্তন" onchange="handleStatusChange(<?= $oid ?>, this.value, this)" data-prev-status="<?= htmlspecialchars($normStatus) ?>" data-order-number="#<?= htmlspecialchars((string)$ord['order_number']) ?>" class="px-2 py-1 text-xs font-bold rounded-lg border cursor-pointer focus:outline-none focus:ring-2 focus:ring-orange-300 <?= $statusBadge ?> shadow-2xs">
                                    <option value="new" <?= in_array($normStatus, ['new', 'pending'], true) ? 'selected' : '' ?>>নিউ অর্ডার</option>
                                    <option value="processing" <?= $normStatus === 'processing' ? 'selected' : '' ?>>কনফার্ম</option>
                                    <option value="on_hold" <?= $normStatus === 'on_hold' ? 'selected' : '' ?>>অন হোল্ড</option>
                                    <option value="canceled" <?= in_array($normStatus, ['canceled', 'cancelled'], true) ? 'selected' : '' ?>>বাতিল</option>
                                </select>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
