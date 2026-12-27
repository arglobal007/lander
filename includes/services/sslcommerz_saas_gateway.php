<?php
declare(strict_types=1);

/**
 * SSLCommerz Automated SaaS Subscription Gateway
 * Handles Session Initiation (v4 API) and IPN/Success Validation (Rule 3 & Rule 7 Compliant).
 *
 * @package BebshaBD
 * @version 1.0.0
 */

require_once __DIR__ . '/platform_billing_service.php';
require_once __DIR__ . '/merchant_payment_request_service.php';

final class SslcommerzSaasGateway
{
    public static function credentials(): array
    {
        $storeId = trim((string)(getenv('SSLCOMMERZ_STORE_ID') ?: ($_ENV['SSLCOMMERZ_STORE_ID'] ?? '')));
        $storePass = trim((string)(getenv('SSLCOMMERZ_STORE_PASSWORD') ?: ($_ENV['SSLCOMMERZ_STORE_PASSWORD'] ?? '')));
        $sandboxRaw = trim((string)(getenv('SSLCOMMERZ_SANDBOX') ?: ($_ENV['SSLCOMMERZ_SANDBOX'] ?? '0')));
        $isSandbox = in_array(strtolower($sandboxRaw), ['1', 'true', 'yes', 'on'], true);
        $base = $isSandbox ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';

        return ['store_id' => $storeId, 'store_pass' => $storePass, 'sandbox' => $isSandbox, 'base' => $base];
    }

    public static function isConfigured(): bool
    {
        $c = self::credentials();
        return $c['store_id'] !== '' && $c['store_pass'] !== '';
    }

    public static function planFee(string $plan): float
    {
        return match ($plan) {
            'enterprise' => 4999.00,
            'starter'    => 999.00,
            default      => 1999.00,
        };
    }

    public static function initiateCheckout(PDO $pdo, int $tenantId, string $plan, array $customer, string $baseUrl): array
    {
        if ($tenantId <= 1) {
            return ['success' => false, 'message' => 'মাস্টার অ্যাকাউন্টের জন্য অনলাইন বিলিং প্রযোজ্য নয়।'];
        }
        $creds = self::credentials();
        if ($creds['store_id'] === '' || $creds['store_pass'] === '') {
            return ['success' => false, 'message' => 'SSLCommerz স্টোর কনফিগার করা হয়নি (.env যাচাই করুন)।'];
        }

        $plan = in_array($plan, ['starter', 'pro', 'enterprise'], true) ? $plan : 'pro';
        $amount = self::planFee($plan);
        $tranId = 'BEBSHA-T' . $tenantId . '-' . strtoupper(bin2hex(random_bytes(5)));
        $baseUrl = rtrim($baseUrl, '/');

        MerchantPaymentRequestService::ensureSchema($pdo);
        $pdo->prepare('INSERT INTO `tenant_payment_requests` (`tenant_id`, `requested_plan`, `amount`, `payment_method`, `trx_id`, `status`) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$tenantId, $plan, $amount, 'SSLCommerz', $tranId, 'pending']);

        $postFields = [
            'store_id'         => $creds['store_id'],
            'store_passwd'     => $creds['store_pass'],
            'total_amount'     => number_format($amount, 2, '.', ''),
            'currency'         => 'BDT',
            'tran_id'          => $tranId,
            'success_url'      => $baseUrl . '/api/sslcommerz_ipn.php?mode=success',
            'fail_url'         => $baseUrl . '/api/sslcommerz_ipn.php?mode=fail',
            'cancel_url'       => $baseUrl . '/api/sslcommerz_ipn.php?mode=cancel',
            'ipn_url'          => $baseUrl . '/api/sslcommerz_ipn.php?mode=ipn',
            'shipping_method'  => 'NO',
            'product_name'     => 'BebshaBD ' . ucfirst($plan) . ' Plan (30 Days)',
            'product_category' => 'SaaS Subscription',
            'product_profile'  => 'non-physical-goods',
            'cus_name'         => trim((string)($customer['name'] ?? 'Merchant')) ?: 'Merchant',
            'cus_email'        => trim((string)($customer['email'] ?? 'billing@bebshabd.com')) ?: 'billing@bebshabd.com',
            'cus_add1'         => 'Dhaka, Bangladesh',
            'cus_city'         => 'Dhaka',
            'cus_country'      => 'Bangladesh',
            'cus_phone'        => trim((string)($customer['phone'] ?? '01700000000')) ?: '01700000000',
            'value_a'          => (string)$tenantId,
            'value_b'          => $plan,
        ];

        $res = self::httpPostForm($creds['base'] . '/gwprocess/v4/api.php', $postFields);
        if (!empty($res['GatewayPageURL'])) {
            return ['success' => true, 'gateway_url' => (string)$res['GatewayPageURL'], 'tran_id' => $tranId];
        }
        return ['success' => false, 'message' => (string)($res['failedreason'] ?? 'SSLCommerz সেশন তৈরি করা যায়নি।')];
    }

    public static function validateAndActivate(PDO $pdo, array $post): array
    {
        $valId = trim((string)($post['val_id'] ?? ''));
        $tranId = trim((string)($post['tran_id'] ?? ''));
        if ($valId === '' || $tranId === '') {
            return ['success' => false, 'message' => 'Missing val_id or tran_id'];
        }
        $creds = self::credentials();
        if ($creds['store_id'] === '' || $creds['store_pass'] === '') {
            return ['success' => false, 'message' => 'Gateway not configured'];
        }

        $valUrl = $creds['base'] . '/validator/api/validationserverAPI.php?val_id=' . urlencode($valId)
            . '&store_id=' . urlencode($creds['store_id'])
            . '&store_passwd=' . urlencode($creds['store_pass'])
            . '&v=1&format=json';
        $data = self::httpGetJson($valUrl);
        $status = strtoupper(trim((string)($data['status'] ?? '')));
        if (!in_array($status, ['VALID', 'VALIDATED'], true) || (string)($data['tran_id'] ?? '') !== $tranId) {
            return ['success' => false, 'message' => 'Validation failed'];
        }

        $tenantId = (int)($data['value_a'] ?? 0);
        $plan = in_array($data['value_b'] ?? '', ['starter', 'pro', 'enterprise'], true) ? (string)$data['value_b'] : 'pro';
        if ($tenantId <= 1) {
            $req = $pdo->prepare('SELECT tenant_id, requested_plan FROM `tenant_payment_requests` WHERE `trx_id` = ? LIMIT 1');
            $req->execute([$tranId]);
            $row = $req->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $tenantId = (int)$row['tenant_id'];
                $plan = (string)$row['requested_plan'];
            }
        }
        if ($tenantId <= 1) {
            return ['success' => false, 'message' => 'Invalid tenant'];
        }

        $paidAmount = (float)($data['amount'] ?? 0);
        $expectedFee = self::planFee($plan);
        if ($paidAmount + 1.0 < $expectedFee) {
            return ['success' => false, 'message' => 'Amount mismatch'];
        }

        PlatformBillingService::ensureSchema($pdo);
        $dup = $pdo->prepare('SELECT id FROM `tenant_billing_history` WHERE `trx_id` = ? LIMIT 1');
        $dup->execute([$tranId]);
        if ($dup->fetchColumn()) {
            return ['success' => true, 'idempotent' => true, 'tenant_id' => $tenantId];
        }

        $nextDue = date('Y-m-d', strtotime('+30 days'));
        $cardType = trim((string)($data['card_type'] ?? 'SSLCommerz'));
        $ok = PlatformBillingService::recordPayment($pdo, $tenantId, $paidAmount, 'SSLCommerz (' . $cardType . ')', $tranId, $nextDue, 'SSLCommerz Auto-Verified');
        if ($ok) {
            $pdo->prepare('UPDATE `tenants` SET `plan` = ?, `monthly_fee` = ? WHERE `id` = ?')->execute([$plan, $expectedFee, $tenantId]);
            $pdo->prepare("UPDATE `tenant_payment_requests` SET `status` = 'approved' WHERE `trx_id` = ?")->execute([$tranId]);
        }
        return ['success' => $ok, 'tenant_id' => $tenantId, 'plan' => $plan, 'next_due' => $nextDue];
    }

    private static function httpPostForm(string $url, array $fields): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = (string)curl_exec($ch);
        curl_close($ch);
        return json_decode($raw, true) ?: [];
    }

    private static function httpGetJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = (string)curl_exec($ch);
        curl_close($ch);
        return json_decode($raw, true) ?: [];
    }
}
