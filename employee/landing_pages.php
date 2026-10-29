<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = $employee['name'] ?? 'Employee';
$pdo = baby_katha_db();

require_once __DIR__ . '/includes/services/employee_order_service.php';
$orderService = new EmployeeOrderService($pdo, $employeeId);
$pages = $orderService->getAssignedPages();

$pageStats = [];
if (!empty($pages)) {
    try {
        $pids = array_column($pages, 'id');
        $ph = implode(',', array_fill(0, count($pids), '?'));
        $stmt = $pdo->prepare("
            SELECT source_landing_page_id, COUNT(*) as total_orders,
                   SUM(CASE WHEN LOWER(status) IN ('confirmed','processing','delivered') THEN total_amount ELSE 0 END) as confirmed_sales
            FROM orders
            WHERE source_landing_page_id IN ($ph) AND deleted_at IS NULL
            GROUP BY source_landing_page_id
        ");
        $stmt->execute($pids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $pageStats[(int)$row['source_landing_page_id']] = [
                'total_orders' => (int)$row['total_orders'],
                'confirmed_sales' => (float)$row['confirmed_sales'],
            ];
        }
    } catch (Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>আমার এসাইন করা ল্যান্ডিং পেজসমূহ | khajurabazar.store</title>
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
                    <span class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-layer-group"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">আমার এসাইন করা ল্যান্ডিং পেজসমূহ</h1>
                        <p class="text-[11px] text-gray-400">আপনার দায়িত্বে থাকা বিক্রয় ফানেল ও পেজের বিস্তারিত</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>

                <span class="px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                    <span class="hidden sm:inline">মোট</span> <?= count($pages) ?>টি পেজ
                </span>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 p-4 md:p-6 max-w-7xl w-full mx-auto space-y-5">
            <?php if (empty($pages)): ?>
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-12 text-center border border-gray-100 dark:border-slate-800 shadow-sm">
                    <i class="fas fa-folder-open text-4xl text-gray-300 dark:text-slate-600 mb-3 block"></i>
                    <p class="font-bold text-gray-600 dark:text-slate-300 text-sm">কোনো ল্যান্ডিং পেজ অ্যাসাইন করা হয়নি</p>
                    <p class="text-xs text-gray-400 mt-1">অ্যাডমিনের সাথে যোগাযোগ করে আপনার পেজ অ্যাসাইন করিয়ে নিন</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($pages as $p): 
                        $pid = (int)$p['id'];
                        $title = (string)$p['title'];
                        $filename = (string)($p['filename'] ?? '');
                        $stats = $pageStats[$pid] ?? ['total_orders' => 0, 'confirmed_sales' => 0.0];
                        $pageUrl = '../landing/' . ltrim($filename, '/');
                    ?>
                        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm hover:shadow-md transition space-y-4 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-slate-800">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300">
                                        ID #<?= $pid ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 flex items-center gap-1">
                                        <i class="fas fa-circle text-[6px]"></i> সক্রিয় (Active)
                                    </span>
                                </div>
                                <h3 class="font-bold text-gray-900 dark:text-white text-sm mt-3 leading-snug line-clamp-2" title="<?= htmlspecialchars($title) ?>">
                                    <?= htmlspecialchars($title) ?>
                                </h3>
                                <p class="text-[11px] text-gray-400 font-mono mt-1 truncate" title="<?= htmlspecialchars($filename) ?>">
                                    <i class="fas fa-file-code mr-1"></i><?= htmlspecialchars($filename) ?>
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-50 dark:border-slate-800 text-center">
                                <div class="p-2.5 bg-gray-50 dark:bg-slate-800/80 rounded-xl">
                                    <span class="text-base font-black text-orange-600 dark:text-orange-400 font-mono"><?= number_format($stats['total_orders']) ?></span>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase mt-0.5">মোট অর্ডার</p>
                                </div>
                                <div class="p-2.5 bg-emerald-50 dark:bg-emerald-950/40 rounded-xl">
                                    <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono">৳<?= number_format($stats['confirmed_sales']) ?></span>
                                    <p class="text-[10px] text-emerald-700 dark:text-emerald-400 font-bold uppercase mt-0.5">বিক্রয় রেভিনিউ</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <a href="orders.php?landing_page=<?= $pid ?>" class="flex-1 py-2 px-3 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold text-center shadow-xs transition flex items-center justify-center gap-1.5">
                                    <i class="fas fa-boxes-stacked text-[11px]"></i> <span>অর্ডার দেখুন</span>
                                </a>
                                <a href="<?= htmlspecialchars($pageUrl) ?>" target="_blank" rel="noopener" class="py-2 px-3 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-200 rounded-xl text-xs font-bold text-center transition flex items-center justify-center gap-1.5" title="নতুন ট্যাবে পেজটি ভিজিট করুন">
                                    <i class="fas fa-external-link-alt text-[10px]"></i> <span>ভিজিট</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>
    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
