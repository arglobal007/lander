<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeName = $employee['name'] ?? 'Employee';
$pdo = baby_katha_db();

$search = trim((string)($_GET['search'] ?? ''));
$statusFilter = trim((string)($_GET['stock_status'] ?? 'all'));

$empTenantId = (int)($employee['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));

$where = ["p.deleted_at IS NULL"];
$params = [];

if ($empTenantId > 0) {
    $where[] = "p.tenant_id = :tenant_id";
    $params['tenant_id'] = $empTenantId;
}

if ($search !== '') {
    $where[] = "(p.name LIKE :q1 OR p.sku LIKE :q2 OR p.description LIKE :q3)";
    $likeVal = '%' . $search . '%';
    $params['q1'] = $likeVal;
    $params['q2'] = $likeVal;
    $params['q3'] = $likeVal;
}

if ($statusFilter === 'in_stock') {
    $where[] = "p.stock_quantity > 0";
} elseif ($statusFilter === 'out_of_stock') {
    $where[] = "p.stock_quantity <= 0";
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

$sql = "SELECT p.id, p.name, p.sku, p.price, p.stock_quantity, p.status, p.image_url, p.description, p.size_options,
               COALESCE(c.name, 'সাধারন') as category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        {$whereClause}
        ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
$totalProducts = count($products);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>প্রোডাক্ট ক্যাটালগ ও স্টক ডিরেক্টরি | <?= htmlspecialchars(function_exists('baby_katha_tenant_domain') ? baby_katha_tenant_domain() : 'Portal') ?></title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light');
            }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <!-- Main Workspace -->
    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <!-- Top Navigation -->
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-boxes-stacked"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">প্রোডাক্ট ও স্টক ক্যাটালগ</h1>
                        <p class="text-[11px] text-gray-400">লাইভ স্টক, দাম ও স্পেসিফিকেশন ডিরেক্টরি</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>

                <span class="px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                    <span class="hidden sm:inline">মোট</span> <?= number_format($totalProducts) ?>টি প্রোডাক্ট
                </span>
            </div>
        </header>

        <!-- Search & Filter Bar -->
        <main class="flex-1 p-4 md:p-6 max-w-7xl w-full mx-auto space-y-5">
            <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row gap-3 items-center justify-between">
                <form method="GET" class="flex-1 w-full flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fas fa-search absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="প্রোডাক্ট নাম, SKU বা বিবরণ দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl text-xs text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <select name="stock_status" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl text-xs text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>সকল স্টক</option>
                        <option value="in_stock" <?= $statusFilter === 'in_stock' ? 'selected' : '' ?>>ইন-স্টক (Available)</option>
                        <option value="out_of_stock" <?= $statusFilter === 'out_of_stock' ? 'selected' : '' ?>>স্টক শেষ (Out of Stock)</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                        ফিল্টার
                    </button>
                    <?php if ($search !== '' || $statusFilter !== 'all'): ?>
                        <a href="products.php" class="p-2 text-gray-400 hover:text-gray-600 text-xs" title="রিসেট">
                            <i class="fas fa-rotate-left"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Products Grid -->
            <?php if (empty($products)): ?>
                <div class="bg-white rounded-2xl p-12 text-center border border-gray-100 shadow-sm">
                    <i class="fas fa-box-open text-4xl text-gray-300 mb-3 block"></i>
                    <p class="font-bold text-gray-600 text-sm">কোনো প্রোডাক্ট পাওয়া যায়নি</p>
                    <p class="text-xs text-gray-400 mt-1">অন্য কি-ওয়ার্ড বা ফিল্টার দিয়ে পুনরায় চেষ্টা করুন</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    <?php foreach ($products as $p): 
                        $stock = (int)$p['stock_quantity'];
                        $isAvailable = $stock > 0;
                        $img = trim((string)$p['image_url']);
                        $fallbackSvg = 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22%23cbd5e1%22><rect width=%2224%22 height=%2224%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%2364748b%22 font-size=%226%22>No Image</text></svg>';
                        $imgSrc = $fallbackSvg;
                        if ($img !== '') {
                            if (preg_match('#^https?://#i', $img)) {
                                $imgSrc = $img;
                            } else {
                                $rel = ltrim($img, '/');
                                if (is_file(__DIR__ . '/../' . $rel)) {
                                    $imgSrc = '../' . $rel;
                                } elseif (is_file(__DIR__ . '/../uploads/' . $rel)) {
                                    $imgSrc = '../uploads/' . $rel;
                                } elseif (is_file(__DIR__ . '/../uploads/media/' . $rel)) {
                                    $imgSrc = '../uploads/media/' . $rel;
                                }
                            }
                        }
                        $price = number_format((float)$p['price']);
                        $stockLabel = $stock > 0 ? "ইন-স্টক ({$stock} টি)" : "স্টক আউট";
                        $descText = trim(strip_tags((string)($p['description'] ?? '')));
                        $sizesText = !empty($p['size_options']) ? (function_exists('baby_katha_size_options_to_text') ? baby_katha_size_options_to_text($p['size_options']) : '') : '';
                        $sizesClean = trim(preg_replace('/\s*[\r\n]+\s*/', ', ', $sizesText));

                        $copyLines = [
                            "🛍️ প্রোডাক্ট: " . $p['name'],
                            "💰 বিক্রয় মূল্য: ৳" . $price,
                            "📦 SKU: " . $p['sku'],
                            "📂 ক্যাটাগরি: " . ($p['category_name'] ?? 'General'),
                            "📊 স্টক: " . $stockLabel,
                        ];
                        if ($sizesClean !== '') {
                            $copyLines[] = "📏 সাইজ/ভ্যারিয়েন্ট: " . $sizesClean;
                        }
                        if ($descText !== '') {
                            $copyLines[] = "📝 বিবরণ: " . $descText;
                        }
                        $copyLines[] = "🚚 ক্যাশ অন ডেলিভারি (পণ্য হাতে পেয়ে মূল্য পরিশোধ) সুবিধা রয়েছে।";
                        $copyText = implode("\n", $copyLines);
                    ?>
                        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col group">
                            <!-- Image Header -->
                            <div class="relative h-44 bg-gray-100 dark:bg-slate-800 overflow-hidden">
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars((string)$p['name']) ?>" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 80 80\' fill=\'%23f1f5f9\'%3E%3Crect width=\'80\' height=\'80\' fill=\'%23f1f5f9\'/%3E%3Ctext x=\'50%25\' y=\'52%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2394a3b8\' font-size=\'11\' font-weight=\'bold\' font-family=\'sans-serif\'%3EProduct%3C/text%3E%3C/svg%3E';" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy">
                                <div class="absolute top-2.5 left-2.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/90 dark:bg-slate-800/90 backdrop-blur-xs text-gray-800 dark:text-gray-200 shadow-2xs">
                                        <?= htmlspecialchars((string)$p['category_name']) ?>
                                    </span>
                                </div>
                                <div class="absolute top-2.5 right-2.5">
                                    <?php if ($stock > 10): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500 text-white shadow-2xs">
                                            স্টক: <?= $stock ?>
                                        </span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500 text-white shadow-2xs">
                                            স্বল্প স্টক: <?= $stock ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-600 text-white shadow-2xs">
                                            স্টক আউট
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Details Body -->
                            <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                                <div>
                                    <span class="text-[10px] font-mono text-gray-400 dark:text-slate-500 block mb-0.5">SKU: <?= htmlspecialchars((string)$p['sku']) ?></span>
                                    <h3 class="font-bold text-gray-900 dark:text-white text-sm leading-tight line-clamp-2" title="<?= htmlspecialchars((string)$p['name']) ?>">
                                        <?= htmlspecialchars((string)$p['name']) ?>
                                    </h3>
                                    <?php if (!empty($p['description'])): ?>
                                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 line-clamp-2"><?= htmlspecialchars(strip_tags((string)$p['description'])) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-2 border-t border-gray-100 dark:border-slate-800 flex items-center justify-between">
                                    <div>
                                        <span class="text-[10px] text-gray-400 dark:text-slate-500 block">বিক্রয় মূল্য</span>
                                        <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono">৳<?= $price ?></span>
                                    </div>
                                    <button type="button" 
                                            data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" 
                                            onclick="(window.copyToClipboard || copyProductDetails)(this.dataset.copy, this, event)" 
                                            class="copy-prod-btn px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/70 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 active:scale-95 rounded-xl text-xs font-bold border border-emerald-200 dark:border-emerald-800 transition flex items-center gap-1.5 shadow-2xs cursor-pointer" 
                                            title="কাস্টমারকে পাঠানোর জন্য সম্পূর্ণ বিবরণ কপি করুন">
                                        <i class="fa-regular fa-copy text-xs"></i> <span>কপি</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>
    <script src="/assets/vendor/sweetalert2/sweetalert2.all.min.js?v=11.17.2"></script>
    <script src="/assets/js/modules/universal_clipboard_engine.js?v=<?= file_exists(__DIR__ . '/../assets/js/modules/universal_clipboard_engine.js') ? filemtime(__DIR__ . '/../assets/js/modules/universal_clipboard_engine.js') : time() ?>"></script>
    <script src="/assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>

    <script>
    function copyProductDetails(text, btn, evt) {
        if (typeof window.copyToClipboard === 'function') {
            window.copyToClipboard(text, btn, evt);
        } else if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                if (btn) {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span class="text-emerald-600">কপি হয়েছে!</span>';
                    setTimeout(() => { btn.innerHTML = orig; }, 1600);
                }
            });
        }
    }
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.copy-prod-btn');
        if (btn && btn.dataset.copy) {
            e.preventDefault();
            e.stopPropagation();
            copyProductDetails(btn.dataset.copy, btn, e);
        }
    });
    </script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
