<?php
declare(strict_types=1);

/**
 * Thank You Page Controller
 * Handles session recovery, order retrieval, privacy masking,
 * atomic tracking dispatch, and passes state to the view layer.
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/helpers/thank_you_tracking_service.php';
require_once __DIR__ . '/includes/helpers/thank_you_theme_helper.php';

$pdo = baby_katha_db();
$orderData = $_SESSION['thank_you_data'] ?? null;
$isPublicView = false;
$unmaskedCustomer = ['name' => '', 'phone' => '', 'email' => ''];
$order = null;

if (is_array($orderData) && !empty($orderData['access_token']) && empty($_GET['token'])) {
    $token = $orderData['access_token'];
    lander_redirect('thank_you.php?token=' . urlencode($token));
}

if (is_array($orderData) && !empty($orderData['order_id'])) {
    $unmaskedCustomer['name'] = $orderData['full_name'] ?? '';
    $unmaskedCustomer['phone'] = $orderData['phone'] ?? '';
    $unmaskedCustomer['email'] = $orderData['email'] ?? '';
} else {
    $token = $_GET['token'] ?? '';
    if (preg_match('/^[a-f0-9]{64}$/', $token)) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE access_token = ? LIMIT 1");
        $stmt->execute([$token]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif (!empty($_GET['preview'])) {
        $isAdmin = (!empty($_SESSION['superadmin_logged_in']) || (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null));
        if ($isAdmin) {
            $previewId = (int)$_GET['preview'];
            $stmt = ($previewId > 0) ? $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1") : $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 1");
            if ($previewId > 0) $stmt->execute([$previewId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    if ($order) {
        $isPublicView = true;
        $orderId = (int)$order['id'];
        $unmaskedCustomer['name'] = $order['customer_name'] ?? '';
        $unmaskedCustomer['phone'] = $order['customer_phone'] ?? '';
    $unmaskedCustomer['email'] = $order['customer_email'] ?? '';

        $itemStmt = $pdo->prepare("SELECT oi.quantity, oi.price_per_unit, COALESCE(NULLIF(oi.product_name, ''), NULLIF(p.name, ''), 'পণ্য') as name, p.image_url FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $itemStmt->execute([$orderId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        $orderData = [
            'order_id' => $orderId,
            'order_number' => $order['order_number'],
            'full_name' => $order['customer_name'],
            'phone' => $order['customer_phone'],
            'address' => $order['shipping_address'],
            'shipping_label' => 'Delivery',
            'note' => '',
            'products' => $items,
            'subtotal' => (float)$order['total_amount'],
            'shipping_charge' => 0,
            'total' => (float)$order['total_amount'],
            'source_filename' => $order['source_filename'],
            'access_token' => $order['access_token'] ?? $token,
            'tenant_id' => (int)($order['tenant_id'] ?? 1),
            'assigned_employee_id' => !empty($order['assigned_employee_id']) ? (int)$order['assigned_employee_id'] : null,
        ];

        if (empty($_GET['preview'])) {
            $phoneLen = strlen($orderData['phone']);
            if ($phoneLen > 4) {
                $orderData['phone'] = substr($orderData['phone'], 0, 3) . str_repeat('*', $phoneLen - 5) . substr($orderData['phone'], -2);
            }
            $nameLen = strlen($orderData['full_name']);
            $orderData['full_name'] = ($nameLen > 4) ? (substr($orderData['full_name'], 0, 3) . str_repeat('*', max(3, $nameLen - 5)) . substr($orderData['full_name'], -2)) : (substr($orderData['full_name'], 0, 1) . str_repeat('*', 3));
            $orderData['address'] = "Privacy Protected Address\n(Only visible to admin)";
        }
    } else {
        lander_redirect('index.php');
    }
}

unset($_SESSION['thank_you_data']);

// --- Theme Declarations ---
$inlineThemeDefaults = [
    'primary-color' => '#F37121', 'secondary-color' => '#111D5E', 'background-color' => '#f8fafc',
    'text-color' => '#333333', 'border-color' => '#e5e7eb', 'error-color' => '#d93025',
    'success-color' => '#28a745', 'accent-color' => '#fff8f2',
];
$theme_colors = $GLOBALS['baby_katha_checkout_theme_colors'] ?? (function_exists('baby_katha_detect_landing_theme_colors') ? baby_katha_detect_landing_theme_colors($_SERVER['SCRIPT_FILENAME'] ?? null) : $inlineThemeDefaults);
$themeCssDeclarations = ThankYouThemeHelper::buildThemeCss($inlineThemeDefaults, is_array($theme_colors) ? $theme_colors : null);

// --- Tenant Alignment & Tracking Overrides ---
$orderTenantId = (int)($order['tenant_id'] ?? ($orderData['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1)));
if ($orderTenantId > 1 && file_exists(__DIR__ . '/includes/services/tenant_resolver_service.php')) {
    require_once __DIR__ . '/includes/services/tenant_resolver_service.php';
    if (class_exists('TenantService') && class_exists('TenantResolverService')) {
        $tObj = TenantService::getTenantById($pdo, $orderTenantId);
        if ($tObj) TenantResolverService::setOverride($tObj);
    }
}

$orderConfirmation = $_SESSION['order_confirmation_data'] ?? null;
if ($orderConfirmation !== null) {
    unset($_SESSION['order_confirmation_data']);
}

$trackingOverrides = $orderConfirmation['tracking_overrides'] ?? [];
if (empty($trackingOverrides)) {
    $srcFilename = basename((string)($orderConfirmation['source_filename'] ?? $orderData['source_filename'] ?? ''));
    if ($srcFilename !== '' && function_exists('baby_katha_resolve_overrides_for_page')) {
        $trackingOverrides = baby_katha_resolve_overrides_for_page($srcFilename, $orderTenantId);
    }
}

$trackingResult = thank_you_process_order_tracking($pdo, $orderData, $orderConfirmation, $trackingOverrides, $unmaskedCustomer);

$orderId = (int)$orderData['order_id'];
$orderNumber = $orderData['order_number'] ?? sprintf('ORD-%06d', $orderId);
$customerName = $orderData['full_name'] ?? 'প্রিয় গ্রাহক';
$customerPhone = $orderData['phone'] ?? '';
$customerAddress = $orderData['address'] ?? '';
$shippingLabel = $orderData['shipping_label'] ?? '';

$products = [];
if (!empty($orderData['products']) && is_array($orderData['products'])) {
    foreach ($orderData['products'] as $product) {
        if (empty($product['name'])) continue;
        $products[] = [
            'name' => $product['name'],
            'quantity' => (int)($product['quantity'] ?? 1),
            'line_total' => (float)($product['line_total'] ?? ($product['price'] ?? 0)),
            'image_url' => $product['image_url'] ?? '',
        ];
    }
}

$subtotal = (float)($orderData['subtotal'] ?? 0);
$shippingCharge = (float)($orderData['shipping_charge'] ?? 0);
$total = (float)($orderData['total'] ?? ($subtotal + $shippingCharge));
$currencyCode = $trackingResult['currency_code'];
$formatCurrency = static fn (float $amount): string => '৳' . number_format($amount, 0);

$orderTenantId = (int)($order['tenant_id'] ?? ($orderData['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1)));
$assignedEmployeeId = !empty($order['assigned_employee_id']) ? (int)$order['assigned_employee_id'] : (!empty($orderData['assigned_employee_id']) ? (int)$orderData['assigned_employee_id'] : null);
$sourceFilename = basename((string)($orderConfirmation['source_filename'] ?? $orderData['source_filename'] ?? ''));
$contacts = ThankYouThemeHelper::resolveTenantContacts($pdo, $orderTenantId, $assignedEmployeeId, $sourceFilename);
$supportPhoneRaw = $contacts['phone'];
$supportWhatsappRaw = $contacts['whatsapp'];
$tenantBrandName = $contacts['brand_name'];
$orderDate = !empty($order['created_at']) ? date('d M Y, h:i A', strtotime((string)$order['created_at'])) : date('d M Y, h:i A');
$trackUrl = 'track.php?q=' . urlencode((string)$orderNumber);

$sanitizeNumber = static fn(string $input): string => preg_replace('/\D+/', '', $input);
$callHref = 'tel:' . $sanitizeNumber($supportPhoneRaw);

$rawWaDigits = $sanitizeNumber($supportWhatsappRaw);
if (str_starts_with($rawWaDigits, '0')) {
    $waPhone = '88' . $rawWaDigits;
} elseif (!str_starts_with($rawWaDigits, '88')) {
    $waPhone = '880' . $rawWaDigits;
} else {
    $waPhone = $rawWaDigits;
}
$whatsappHref = 'https://wa.me/' . $waPhone;

$shouldRenderPixelEvent = $trackingResult['should_render_pixel'];
$metaBrowserPayload = $trackingResult['meta_browser_payload'];
$browserPurchasePayload = $trackingResult['browser_purchase_payload'];
$dataLayerPayload = $trackingResult['data_layer_payload'];
$metaEventName = $trackingResult['meta_event_name'];
$eventId = $trackingResult['event_id'];
$isFirstTime = $trackingResult['is_first_time'];

// RTO Advance Payment Status Resolution
$rtoRes = ThankYouThemeHelper::resolveRtoAdvance($pdo, $order, $orderId, (string)$orderNumber);
$isAdvanceRequired = $rtoRes['is_required'];
$advancePayUrl = $rtoRes['url'];
$advanceAmount = $rtoRes['amount'];

// Render View
require_once __DIR__ . '/includes/views/thank_you_view.php';
