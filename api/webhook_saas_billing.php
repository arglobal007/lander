<?php
declare(strict_types=1);

/**
 * Automated SaaS Subscription Payment Gateway Webhook (bKash / SSLCommerz IPN)
 * Verifies HMAC signature, prevents duplicate TrxID replay, and activates tenant plan.
 * Strictly < 85 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/platform_billing_service.php';
require_once __DIR__ . '/../includes/services/merchant_payment_request_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = (string)file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

$secret = trim((string)(getenv('SAAS_BILLING_WEBHOOK_SECRET') ?: ($_ENV['SAAS_BILLING_WEBHOOK_SECRET'] ?? '')));
$sig = trim((string)($_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? ($payload['signature'] ?? '')));
if ($secret === '' || $sig === '') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Webhook signature required']);
    exit;
}

$expectedSig = hash_hmac('sha256', $raw, $secret);
if (!hash_equals($expectedSig, $sig)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid webhook signature']);
    exit;
}

$tenantId = (int)($payload['tenant_id'] ?? 0);
$amount = (float)($payload['amount'] ?? 0);
$method = trim((string)($payload['method'] ?? 'bKash'));
$trxId = strtoupper(trim((string)($payload['trx_id'] ?? '')));
$plan = in_array($payload['plan'] ?? '', ['starter', 'pro', 'enterprise'], true) ? (string)$payload['plan'] : 'pro';

if ($tenantId <= 1 || $amount <= 0 || $trxId === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Missing required billing fields']);
    exit;
}

$pdo = baby_katha_db();
PlatformBillingService::ensureSchema($pdo);
$dup = $pdo->prepare('SELECT id FROM `tenant_billing_history` WHERE `trx_id` = ? LIMIT 1');
$dup->execute([$trxId]);
if ($dup->fetchColumn()) {
    echo json_encode(['success' => true, 'idempotent' => true, 'message' => 'Transaction already processed']);
    exit;
}

$fee = match ($plan) { 'enterprise' => 4999.00, 'starter' => 999.00, default => 1999.00 };
$nextDue = date('Y-m-d', strtotime('+30 days'));
$ok = PlatformBillingService::recordPayment($pdo, $tenantId, $amount, $method, $trxId, $nextDue, 'Gateway IPN auto-verified');
if ($ok) {
    $pdo->prepare('UPDATE `tenants` SET `plan` = ?, `monthly_fee` = ? WHERE `id` = ?')->execute([$plan, $fee, $tenantId]);
}

echo json_encode(['success' => $ok, 'tenant_id' => $tenantId, 'plan' => $plan, 'next_due' => $nextDue]);
