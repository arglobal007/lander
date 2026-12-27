<?php
declare(strict_types=1);

/**
 * SSLCommerz IPN & Browser Callback Handler for SaaS Subscriptions
 * Strictly < 50 lines (FAANG Modular Rule 3 Compliant).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/sslcommerz_saas_gateway.php';

$mode = strtolower(trim((string)($_GET['mode'] ?? 'ipn')));
$pdo = baby_katha_db();

if ($mode === 'ipn') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(SslcommerzSaasGateway::validateAndActivate($pdo, $_POST), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($mode === 'success') {
    $res = SslcommerzSaasGateway::validateAndActivate($pdo, $_POST);
    $q = !empty($res['success']) ? 'success' : 'failed';
    header('Location: /admin/billing.php?payment=' . $q);
    exit;
}

if ($mode === 'cancel') {
    header('Location: /admin/billing.php?payment=cancelled');
    exit;
}

header('Location: /admin/billing.php?payment=failed');
exit;
