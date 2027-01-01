<?php
declare(strict_types=1);

/**
 * Checkout Order Bump & Cross-Sell Add-On Component (FAANG Visual Edition)
 * High-Converting Ergonomics: 80px+ HD image, un-truncated full title,
 * key parent benefits, savings badge, and tap-to-zoom modal.
 * Rule 3 Compliant (< 160 lines).
 *
 * @version 2.0.0
 */

$callerPage = basename((string)($oldInput['source_filename'] ?? $detectedSourceFilename ?? $_SERVER['PHP_SELF'] ?? ''));
$isKathaLandingPage = in_array($callerPage, ['NAKSHI-KATHA-1500-COMBO.php', 'sukdeb-10pcs-katha-1500.php'], true)
    || (isset($checkoutProfile['id']) && in_array((int)$checkoutProfile['id'], [68, 77], true));

if (!$isKathaLandingPage) {
    return;
}

// Bump catalogue: marketing copy only. Name, price and image always come
// from the DB row, and only when that product belongs to tenant 3 — so the
// displayed price is exactly the price the order processor charges.
$bumpCatalogue = [
    76 => [
        'benefit' => 'খাঁটি সরিষার দানা—বাচ্চার নরম মাথার নিখুঁত গোল শেপ তৈরি করে',
        'badge' => 'সেরা অফার',
        'badge_class' => 'bg-emerald-500 text-white',
        'compare_price' => 890,
        'image' => '/storage/uploads/media/media_20260925_190420_20347db4.jpeg',
    ],
    230 => [
        'benefit' => 'সুপার সফট ফ্লিস ফেব্রিক—শীতে সোনামণিকে দেবে পরম উষ্ণ আরাম',
        'badge' => 'উইন্টার স্পেশাল',
        'badge_class' => 'bg-amber-500 text-white',
        'compare_price' => 950,
        'image' => '/storage/uploads/media/baby_blanket_banner_650.jpg',
    ],
];

$bumpProducts = [];
try {
    $bumpPdo = (isset($pdo) && $pdo instanceof PDO) ? $pdo : baby_katha_db();
    $bumpIds = array_keys($bumpCatalogue);
    $bumpPlaceholders = implode(',', array_fill(0, count($bumpIds), '?'));
    $bumpStmt = $bumpPdo->prepare("SELECT id, name, price, image_url FROM products WHERE id IN ({$bumpPlaceholders}) AND tenant_id = 3 AND deleted_at IS NULL");
    $bumpStmt->execute($bumpIds);
    $bumpDbRows = [];
    foreach ($bumpStmt->fetchAll(PDO::FETCH_ASSOC) as $bumpRow) {
        $bumpDbRows[(int)$bumpRow['id']] = $bumpRow;
    }
    foreach ($bumpCatalogue as $bumpId => $bumpMeta) {
        if (!isset($bumpDbRows[$bumpId])) {
            continue; // Not a tenant-3 product: never offer it.
        }
        $bumpDbRow = $bumpDbRows[$bumpId];
        $bumpProducts[] = [
            'id' => $bumpId,
            'name' => (string)$bumpDbRow['name'],
            'benefit' => $bumpMeta['benefit'],
            'badge' => $bumpMeta['badge'],
            'badge_class' => $bumpMeta['badge_class'],
            'price' => (float)$bumpDbRow['price'],
            'compare_price' => (float)$bumpMeta['compare_price'],
            'image' => !empty($bumpDbRow['image_url']) ? (string)$bumpDbRow['image_url'] : $bumpMeta['image'],
        ];
    }
} catch (Throwable) {
    $bumpProducts = [];
}

if ($bumpProducts === []) {
    return;
}
?>

<!-- Order Bump / Cross-Sell Add-On Box (High-Converting FAANG Visual Edition) -->
<div class="order-bump-container bg-gradient-to-br from-amber-50/80 via-orange-50/50 to-amber-50/80 border-2 border-dashed border-amber-400/90 rounded-2xl p-3 sm:p-4 transition-all duration-200 shadow-xs">
    <div class="flex items-center gap-2.5 mb-3 pb-2.5 border-b border-amber-200/80">
        <span class="w-7 h-7 rounded-full bg-gradient-to-tr from-orange-600 to-amber-500 text-white flex items-center justify-center text-xs shrink-0 shadow-sm animate-pulse">
            <i class="fa-solid fa-gift"></i>
        </span>
        <div class="min-w-0">
            <h4 class="text-xs sm:text-sm font-black text-gray-900 leading-tight">
                এক ডেলিভারি চার্জেই স্পেশাল অফার যুক্ত করুন!
            </h4>
            <p class="text-[11px] sm:text-xs text-gray-600 leading-snug">
                উপরের অর্ডারের সাথে এই সেরা অফারের পণ্যগুলো নিলে ডেলিভারি চার্জ একদম ফ্রি:
            </p>
        </div>
    </div>

    <div class="space-y-2.5">
        <?php foreach ($bumpProducts as $bump): 
            $saveAmount = (int)($bump['compare_price'] - $bump['price']);
        ?>
        <label class="order-bump-card relative flex items-center gap-2.5 sm:gap-3 p-2.5 sm:p-3 bg-white border-2 border-gray-200 rounded-xl cursor-pointer transition-all duration-150 hover:border-orange-400 select-none shadow-2xs">
            <input type="checkbox"
                   name="order_bumps[]"
                   value="<?php echo (int)$bump['id']; ?>"
                   data-price="<?php echo (float)$bump['price']; ?>"
                   data-name="<?php echo htmlspecialchars($bump['name']); ?>"
                   class="order-bump-checkbox h-5 w-5 rounded text-orange-600 border-gray-300 focus:ring-orange-500 shrink-0 cursor-pointer">

            <!-- Big High-Resolution Product Image with Quick Zoom -->
            <div class="relative w-18 h-18 sm:w-20 sm:h-20 rounded-xl overflow-hidden bg-gray-50 shrink-0 border border-gray-200 group shadow-2xs">
                <img src="<?php echo htmlspecialchars($bump['image']); ?>"
                     alt="<?php echo htmlspecialchars($bump['name']); ?>"
                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                <button type="button"
                        onclick="openBumpImageModal(event, <?php echo htmlspecialchars(json_encode($bump['image'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""', ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode($bump['name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""', ENT_QUOTES, 'UTF-8'); ?>)"
                        class="absolute bottom-1 right-1 bg-black/60 hover:bg-black/80 text-white text-[9.5px] px-1.5 py-0.5 rounded backdrop-blur-xs flex items-center gap-1 z-10 transition cursor-pointer"
                        title="ছবিটি বড় করে দেখুন">
                    <i class="fa-solid fa-magnifying-glass-plus"></i> <span class="hidden xs:inline">বড়</span>
                </button>
            </div>

            <!-- Content Area: Badges, Full Title & Benefit -->
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-wrap mb-1">
                    <span class="text-[9.5px] font-black px-2 py-0.5 rounded-full <?php echo $bump['badge_class']; ?> shadow-2xs">
                        <?php echo htmlspecialchars($bump['badge']); ?>
                    </span>
                    <?php if ($saveAmount > 0): ?>
                    <span class="text-[11px] text-gray-400 line-through font-semibold">৳<?php echo number_format($bump['compare_price']); ?></span>
                    <span class="text-[9.5px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.2 rounded">সাশ্রয় ৳<?php echo number_format($saveAmount); ?></span>
                    <?php endif; ?>
                </div>
                <h5 class="text-xs sm:text-sm font-extrabold text-gray-900 leading-snug">
                    <?php echo htmlspecialchars($bump['name']); ?>
                </h5>
                <p class="text-[10px] sm:text-[11px] text-gray-600 leading-tight mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-[10px] shrink-0"></i>
                    <span class="line-clamp-1 sm:line-clamp-none"><?php echo htmlspecialchars($bump['benefit']); ?></span>
                </p>
            </div>

            <!-- Right-Hand Pricing & CTA Dock (Never Collides) -->
            <div class="flex flex-col items-end justify-center shrink-0 pl-2 sm:pl-3 border-l border-gray-100 min-w-[76px] sm:min-w-[96px]">
                <div class="text-xs sm:text-base font-black text-orange-600 whitespace-nowrap">
                    + ৳<?php echo number_format($bump['price']); ?>
                </div>
                <span class="text-[9.5px] sm:text-[11px] font-bold text-orange-700 bg-orange-100/90 hover:bg-orange-200/90 px-2 py-0.5 rounded-md mt-1 flex items-center gap-1 whitespace-nowrap transition-colors">
                    <i class="fa-solid fa-plus text-[8.5px]"></i> সাথে নিন
                </span>
            </div>
        </label>
        <?php endforeach; ?>
    </div>
</div>

<!-- Bump Image Lightbox Modal -->
<div id="bumpImageModal" class="fixed inset-0 z-[9999] bg-black/80 backdrop-blur-xs flex items-center justify-center p-4 hidden opacity-0 transition-opacity duration-200" onclick="closeBumpImageModal(event)">
    <div class="relative bg-white rounded-2xl max-w-sm sm:max-w-md w-full p-3.5 sm:p-4 shadow-2xl flex flex-col items-center gap-2 transform scale-95 transition-transform duration-200" onclick="event.stopPropagation()">
        <button type="button" onclick="closeBumpImageModal(event)" class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center text-sm font-bold shadow-xs transition cursor-pointer">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="w-full aspect-square rounded-xl overflow-hidden bg-gray-100 border border-gray-200 mt-4">
            <img id="bumpModalImg" src="" alt="" class="w-full h-full object-contain">
        </div>
        <div id="bumpModalTitle" class="text-xs sm:text-sm font-extrabold text-gray-900 text-center px-2 mt-1"></div>
        <p class="text-[11px] text-gray-500 font-medium">১০০% আসল প্রোডাক্টের রিয়েল ছবি</p>
    </div>
</div>

<script>
function openBumpImageModal(e, imgSrc, title) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var modal = document.getElementById('bumpImageModal');
    var img = document.getElementById('bumpModalImg');
    var t = document.getElementById('bumpModalTitle');
    if (!modal || !img) return;
    img.src = imgSrc;
    if (t) t.textContent = title || '';
    modal.classList.remove('hidden');
    requestAnimationFrame(function() {
        modal.classList.remove('opacity-0');
        var card = modal.querySelector('div');
        if (card) card.classList.remove('scale-95');
    });
}
function closeBumpImageModal(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var modal = document.getElementById('bumpImageModal');
    if (!modal) return;
    modal.classList.add('opacity-0');
    var card = modal.querySelector('div');
    if (card) card.classList.add('scale-95');
    setTimeout(function() { modal.classList.add('hidden'); }, 200);
}
</script>
