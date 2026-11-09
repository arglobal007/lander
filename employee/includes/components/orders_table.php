<?php
declare(strict_types=1);

/**
 * Responsive Order Hub Display Manager (Table & Card Viewports)
 * Features: Mobile PC-Style Touch Scroll Table + Optional Card Toggle + Sliding Window Pagination.
 * Strictly < 150 lines (FAANG Modular Rule 3).
 *
 * @var array $orders
 * @var array $orderProducts
 * @var int   $totalOrders
 * @var int   $totalPages
 * @var int   $currentPage
 * @var int   $perPage
 */

require_once __DIR__ . '/../helpers/order_format_helper.php';
require_once __DIR__ . '/../helpers/employee_courier_guard.php';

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

$isMobileClient = (bool)preg_match('/(android|iphone|ipad|mobile)/i', $_SERVER['HTTP_USER_AGENT'] ?? '');
$savedViewMode = $_COOKIE['kb_emp_order_view_mode'] ?? ($isMobileClient ? 'cards' : 'table');
$isCardsActive = ($savedViewMode === 'cards');
?>
<div>
    <?php require __DIR__ . '/orders_cross_tenant_banner.php'; ?>

    <!-- Mobile View Switcher (Smartphones < 1024px) -->
    <div class="block lg:hidden mb-3.5 bg-white dark:bg-slate-900 p-2.5 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-2xs">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-extrabold text-gray-700 dark:text-gray-300 flex items-center gap-1.5">
                <i class="fas fa-sliders text-orange-500"></i> ডিসপ্লে মোড:
            </span>
            <div class="inline-flex p-1 bg-gray-100 dark:bg-slate-800 rounded-xl text-xs font-bold gap-1">
                <button type="button" onclick="switchOrderViewMode('table')" id="btnViewTable" class="px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5 text-[11px] <?= !$isCardsActive ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-2xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' ?>">
                    <i class="fas fa-table-cells"></i> <span>পিসি টেবিল (স্ক্রল)</span>
                </button>
                <button type="button" onclick="switchOrderViewMode('cards')" id="btnViewCards" class="px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5 text-[11px] <?= $isCardsActive ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-2xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' ?>">
                    <i class="fas fa-id-card"></i> <span>কার্ড ভিউ</span>
                </button>
            </div>
        </div>
        <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-1 pl-1 flex items-center gap-1" id="viewModeHint">
            <?php if ($isCardsActive): ?>
                <i class="fas fa-layer-group text-[9px] text-orange-500"></i> কার্ড ভিউ সক্রিয় রয়েছে
            <?php else: ?>
                <i class="fas fa-arrow-right-arrow-left text-[9px] text-orange-500"></i> ডান পাশে সোয়াইপ করে সম্পূর্ণ প্রোডাক্ট ও কাস্টমার ডিটেইলস দেখুন
            <?php endif; ?>
        </p>
    </div>

    <!-- 1. Universal Table View (PC & Mobile Touch Scroll Table) -->
    <div id="ordersTableView" class="<?= $isCardsActive ? 'hidden' : '' ?>">
        <?php require __DIR__ . '/orders_desktop_table.php'; ?>
    </div>

    <!-- 2. Mobile Cards View (Optional Toggle on Smartphones) -->
    <div id="ordersCardView" class="<?= $isCardsActive ? '' : 'hidden' ?> space-y-4 mb-6">
        <?php if (empty($orders)): ?>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 p-10 text-center text-gray-500 text-sm shadow-sm">
            <i class="fas fa-inbox text-4xl text-gray-300 mb-3 block"></i>
            কোনো অর্ডার পাওয়া যায়নি
        </div>
        <?php else: ?>
        <?php foreach ($orders as $order): 
            $oid = (int)$order['id'];
            $items = $orderProducts[$oid] ?? [];
            $meta = employee_parse_order_meta((string)$order['shipping_address'], (string)($order['notes'] ?? ''));
            $itemBadges = array_map(static fn($p) => employee_detect_variant((string)$p, $meta['size'], $meta['color']), $items);
            $copyItems = $buildCopyItems($itemBadges, $items);
            $copyText = employee_build_copy_text($order, $copyItems, $meta);
            $rawPhone = (string)$order['customer_phone'];
            $phone = employee_clean_phone($rawPhone);
            $waPhone = str_starts_with($phone, '88') ? $phone : ('88' . $phone);
            $accentBorder = employee_status_accent_border((string)$order['status']);
            require __DIR__ . '/orders_mobile_card.php';
        endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- 3. Sliding Window Pagination Component -->
    <?php if ($totalPages > 1): 
        $buildPageUrl = static function(int $p) use ($currentStatus): string {
            $q = $_GET;
            if (!isset($q['status']) && !empty($currentStatus)) {
                $q['status'] = $currentStatus;
            }
            $q['page'] = $p;
            unset($q['ajax'], $q['_v']);
            return '?' . http_build_query($q);
        };
        $rangeStart = max(1, $currentPage - 2);
        $rangeEnd = min($totalPages, $currentPage + 2);
    ?>
    <div class="px-3.5 py-3 mt-4 bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row justify-between items-center gap-3 text-xs">
        <p class="text-gray-500 dark:text-gray-400 font-medium text-[11px] sm:text-xs">
            মোট <span class="font-extrabold text-gray-800 dark:text-gray-200"><?= number_format($totalOrders) ?></span> টি অর্ডারের মধ্যে <span class="font-bold text-gray-800 dark:text-gray-200"><?= (($currentPage - 1) * $perPage) + 1 ?></span> থেকে <span class="font-bold text-gray-800 dark:text-gray-200"><?= min($currentPage * $perPage, $totalOrders) ?></span> (পাতা <?= $currentPage ?>/<?= $totalPages ?>)
        </p>
        <div class="flex items-center flex-wrap gap-1 sm:gap-1.5">
            <?php if ($currentPage > 1): ?>
                <a href="<?= $buildPageUrl($currentPage - 1) ?>" class="h-8 px-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-orange-50 text-gray-700 dark:text-gray-200 font-bold transition flex items-center gap-1 shadow-2xs" title="আগের পাতা">
                    <i class="fas fa-chevron-left text-[10px]"></i> <span class="hidden sm:inline">আগের</span>
                </a>
            <?php endif; ?>

            <?php if ($rangeStart > 1): ?>
                <a href="<?= $buildPageUrl(1) ?>" class="h-8 w-8 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-100 text-gray-700 dark:text-gray-200 font-bold transition flex items-center justify-center shadow-2xs">1</a>
                <?php if ($rangeStart > 2): ?>
                    <span class="px-1 text-gray-400 font-bold">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $rangeStart; $i <= $rangeEnd; $i++): ?>
                <a href="<?= $buildPageUrl($i) ?>" class="h-8 min-w-[32px] px-2 rounded-xl border text-xs font-bold transition flex items-center justify-center shadow-2xs <?= $i === $currentPage ? 'bg-orange-600 text-white border-orange-600 shadow-xs' : 'bg-white dark:bg-slate-800 hover:bg-gray-100 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-slate-700' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($rangeEnd < $totalPages): ?>
                <?php if ($rangeEnd < $totalPages - 1): ?>
                    <span class="px-1 text-gray-400 font-bold">...</span>
                <?php endif; ?>
                <a href="<?= $buildPageUrl($totalPages) ?>" class="h-8 min-w-[32px] px-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-100 text-gray-700 dark:text-gray-200 font-bold transition flex items-center justify-center shadow-2xs"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="<?= $buildPageUrl($currentPage + 1) ?>" class="h-8 px-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-orange-50 text-gray-700 dark:text-gray-200 font-bold transition flex items-center gap-1 shadow-2xs" title="পরের পাতা">
                    <span class="hidden sm:inline">পরের</span> <i class="fas fa-chevron-right text-[10px]"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function switchOrderViewMode(mode) {
    const target = (mode === 'cards') ? 'cards' : 'table';
    const table = document.getElementById('ordersTableView');
    const cards = document.getElementById('ordersCardView');
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const hint = document.getElementById('viewModeHint');

    if (target === 'cards') {
        table?.classList.add('hidden');
        cards?.classList.remove('hidden');
        btnCards?.classList.add('bg-white', 'dark:bg-slate-700', 'text-orange-600', 'dark:text-orange-400', 'shadow-2xs');
        btnCards?.classList.remove('text-gray-600', 'dark:text-gray-400');
        btnTable?.classList.remove('bg-white', 'dark:bg-slate-700', 'text-orange-600', 'dark:text-orange-400', 'shadow-2xs');
        btnTable?.classList.add('text-gray-600', 'dark:text-gray-400');
        if (hint) hint.innerHTML = '<i class="fas fa-layer-group text-[9px] text-orange-500"></i> কার্ড ভিউ সক্রিয় রয়েছে';
    } else {
        cards?.classList.add('hidden');
        table?.classList.remove('hidden');
        btnTable?.classList.add('bg-white', 'dark:bg-slate-700', 'text-orange-600', 'dark:text-orange-400', 'shadow-2xs');
        btnTable?.classList.remove('text-gray-600', 'dark:text-gray-400');
        btnCards?.classList.remove('bg-white', 'dark:bg-slate-700', 'text-orange-600', 'dark:text-orange-400', 'shadow-2xs');
        btnCards?.classList.add('text-gray-600', 'dark:text-gray-400');
        if (hint) hint.innerHTML = '<i class="fas fa-arrow-right-arrow-left text-[9px] text-orange-500"></i> ডান পাশে সোয়াইপ করে সম্পূর্ণ প্রোডাক্ট ও কাস্টমার ডিটেইলস দেখুন';
    }
    try {
        localStorage.setItem('kb_emp_order_view_mode', target);
        document.cookie = 'kb_emp_order_view_mode=' + target + ';path=/;max-age=31536000;SameSite=Lax;';
    } catch (_) {}
}
window.switchOrderViewMode = switchOrderViewMode;

document.addEventListener('DOMContentLoaded', () => {
    const isMobileViewport = window.innerWidth < 1024;
    let targetMode = localStorage.getItem('kb_emp_order_view_mode');
    
    // On smartphone & tablet screens (< 1024px), default strictly to native high-clarity Cards view ('cards')
    if (isMobileViewport) {
        if (!targetMode || targetMode === 'table') {
            targetMode = 'cards';
            localStorage.setItem('kb_emp_order_view_mode', 'cards');
            document.cookie = 'kb_emp_order_view_mode=cards;path=/;max-age=31536000;SameSite=Lax;';
        }
    } else {
        targetMode = targetMode || 'table';
    }
    
    switchOrderViewMode(targetMode);
});

window.addEventListener('turbo:swapped', () => {
    const isMobile = window.innerWidth < 1024;
    const mode = localStorage.getItem('kb_emp_order_view_mode') || (isMobile ? 'cards' : 'table');
    switchOrderViewMode(mode);
});
</script>
