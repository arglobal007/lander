<?php
declare(strict_types=1);

/**
 * Checkout Order Processor Gateway
 * FAANG-Grade Controller Facade: Coordinates order validation, checkout hydration,
 * atomic database persistence, post-order intelligence hooks, and conversion tracking.
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once LANDER_ROOT_PATH . '/includes/services/order_validator_service.php';
require_once LANDER_ROOT_PATH . '/includes/services/order_submission_service.php';
require_once LANDER_ROOT_PATH . '/includes/services/order_intelligence_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    lander_redirect('index.php');
}

$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);

$redirectTarget = $_SERVER['HTTP_REFERER'] ?? 'index.php';
$redirectWithErrors = function (array $errors, array $oldInput) use ($redirectTarget): void {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old_input'] = $oldInput;
    lander_redirect($redirectTarget);
};

// 1. Sanitize incoming payload
$oldInput = OrderValidatorService::sanitizeInput($_POST, $_SERVER['HTTP_REFERER'] ?? null);

// 2. Validate input constraints & evaluate anti-fraud shield
$validation = OrderValidatorService::validate($pdo, $oldInput);
if (!$validation['valid']) {
    $redirectWithErrors($validation['errors'], $oldInput);
}

// 3. Hydrate checkout configuration and line products
$checkoutData = OrderSubmissionService::hydrateCheckout($pdo, $oldInput);
if (!$checkoutData['success']) {
    $redirectWithErrors([$checkoutData['error_field'] => $checkoutData['error_msg']], $oldInput);
}

// 4. Atomic database persistence
try {
    $orderResult = OrderSubmissionService::persistOrder(
        $pdo,
        $oldInput,
        $checkoutData,
        $validation['client_ip'],
        $validation['device_fp']
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Order processing failed: ' . $exception->getMessage());
    $redirectWithErrors(['general' => 'We could not save your order. Please try again in a moment.'], $oldInput);
}

// 5. Fire background intelligence hooks (fraud, duplicates, RTO, affiliates, spin wheel)
if (empty($orderResult['is_duplicate'])) {
    OrderIntelligenceService::triggerPostOrderHooks(
        $pdo,
        (int)$orderResult['order_id'],
        $oldInput,
        (float)$checkoutData['total'],
        $_POST
    );
}

// 6. Compile Thank You session & server-side tracking context
OrderIntelligenceService::prepareConfirmationSessions($orderResult, $oldInput, $checkoutData);

// 7. Redirect to Thank You page
lander_redirect('thank_you.php');