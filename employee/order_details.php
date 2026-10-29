<?php
declare(strict_types=1);

/**
 * Controller: Employee Order Details
 * FAANG Modular Architecture - khajurabazar.store
 * Decomposed from 446-line monolith down to dedicated services and components.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';

$employeeData = baby_katha_current_employee();
$isAdmin = !empty($_SESSION['admin_logged_in']) 
    || !empty($_SESSION['admin_user']) 
    || !empty($_SESSION['is_admin']) 
    || !empty($_SESSION['admin_impersonating'])
    || (($employeeData['role'] ?? '') === 'admin');

if (!$employeeData && !$isAdmin) {
    header('Location: login.php');
    exit;
}

$employeeId = (int)($employeeData['id'] ?? 0);

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['employee_csrf_token'];

$orderId = (int)($_GET['id'] ?? 0);
$pdo = baby_katha_db();

require_once __DIR__ . '/includes/services/employee_order_details_service.php';

$orderData = EmployeeOrderDetailsService::getOrderDetails($pdo, $orderId, $employeeId, $isAdmin);

$pageTitle = $orderData ? 'অর্ডার বিবরণী ' . ($orderData['order']['order_number'] ?? '') : 'অর্ডার পাওয়া যায়নি';

require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-1 p-3 sm:p-5 lg:p-6 overflow-y-auto">
    <?php if (!$orderData): ?>
        <div class="max-w-md mx-auto my-12 bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 p-8 text-center space-y-4 shadow-xs">
            <div class="w-14 h-14 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-500 dark:text-rose-400 flex items-center justify-center mx-auto text-2xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <h2 class="text-base font-extrabold text-gray-900 dark:text-slate-100">অর্ডার খুঁজে পাওয়া যায়নি বা অ্যাক্সেস নেই</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">অনুরোধকৃত অর্ডারটি ডাটাবেজে নেই অথবা আপনার এটি দেখার অনুমতি নেই।</p>
            </div>
            <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition shadow-xs">
                <i class="fa-solid fa-arrow-left"></i>
                <span>ড্যাশবোর্ডে ফিরে যান</span>
            </a>
        </div>
    <?php else: ?>
        <?php require_once __DIR__ . '/includes/components/order_details_view.php'; ?>
    <?php endif; ?>
</main>

<?php if ($orderData): ?>
    <?php
    $o = $orderData['order'];
    require_once __DIR__ . '/includes/helpers/order_format_helper.php';
    $meta = employee_parse_order_meta((string)($o['shipping_address'] ?? ''), (string)($o['notes'] ?? ''));
    $itemsTextList = [];
    foreach (($orderData['items'] ?? []) as $it) {
        $vInfo = employee_detect_variant((string)$it['product_name'], $meta['size']);
        $line = $vInfo['display_name'];
        if (!empty($vInfo['color'])) $line .= " [কালার: {$vInfo['color']}]";
        if (!empty($vInfo['size'])) $line .= " [সাইজ: {$vInfo['size']}]";
        $line .= " × " . ((int)$it['quantity']);
        $itemsTextList[] = $line;
    }
    $summaryText = employee_build_copy_text($o, $itemsTextList, $meta);
    ?>
    <script>
        window.ORDER_DETAILS_CONFIG = {
            orderId: <?= (int)$orderId ?>,
            csrfToken: <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>,
            updateUrl: 'ajax_update_status.php',
            summaryText: <?= json_encode($summaryText, JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="<?= rtrim(BASE_URL, '/') ?>/employee/assets/js/modules/order_details_manager.js?v=<?= file_exists(__DIR__ . '/assets/js/modules/order_details_manager.js') ? filemtime(__DIR__ . '/assets/js/modules/order_details_manager.js') : time() ?>"></script>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
