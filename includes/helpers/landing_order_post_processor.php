<?php
declare(strict_types=1);

/**
 * Landing Order Post Processor
 * Handles post-order hooks (CAPI recovery, Affiliate tracking, Webhook dispatch, and redirect).
 *
 * @version 1.0.0
 */
class LandingOrderPostProcessor
{
    /**
     * Trigger asynchronous background services and dispatch webhooks.
     * Note: Browser and Server CAPI tracking are claimed on thank_you.php to ensure
     * client pixel (Meta, TikTok, GA4) firing integrity without race condition blocks.
     */
    public static function triggerPostOrderServices(PDO $pdo, int $orderId, float $total): void
    {
        try {
            $affCode = trim((string)($_POST['referral_code'] ?? ($_COOKIE['_kb_affiliate'] ?? '')));
            if ($affCode !== '' && file_exists(__DIR__ . '/../services/affiliate_partner_service.php')) {
                require_once __DIR__ . '/../services/affiliate_partner_service.php';
                AffiliatePartnerService::recordOrderAffiliation($pdo, $orderId, $affCode, $total);
            }
            require_once __DIR__ . '/../services/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', $orderId, ['source' => 'landing_page']);
        } catch (Throwable $e) {}

        try {
            $dupServicePath = __DIR__ . '/../services/duplicate_service.php';
            if (file_exists($dupServicePath)) {
                require_once $dupServicePath;
                if (class_exists('DuplicateService')) {
                    $oStmt = $pdo->prepare('SELECT customer_phone, customer_name, shipping_address, tenant_id FROM orders WHERE id = ? LIMIT 1');
                    $oStmt->execute([$orderId]);
                    if ($oRow = $oStmt->fetch(PDO::FETCH_ASSOC)) {
                        DuplicateService::evaluate_and_tag($pdo, $orderId, (string)$oRow['customer_phone'], (string)$oRow['customer_name'], (string)$oRow['shipping_address'], (int)$oRow['tenant_id']);
                    }
                }
            }
        } catch (Throwable $e) {}

        // Fast non-blocking deferred WhatsApp dispatch via post-redirect shutdown hook
        register_shutdown_function(static function() use ($orderId): void {
            try {
                if (function_exists('litespeed_finish_request')) {
                    @litespeed_finish_request();
                } elseif (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                $waVerifierPath = __DIR__ . '/../services/whatsapp_order_verifier_service.php';
                if (file_exists($waVerifierPath)) {
                    require_once $waVerifierPath;
                    $bgPdo = baby_katha_db();
                    WhatsAppOrderVerifierService::dispatchOrderConfirmation($bgPdo, $orderId);
                }
            } catch (Throwable $e) {}
        });

        try {
            $asgnStmt = $pdo->prepare('SELECT assigned_employee_id, tenant_id FROM orders WHERE id = ? LIMIT 1');
            $asgnStmt->execute([$orderId]);
            if ($asgnRow = $asgnStmt->fetch(PDO::FETCH_ASSOC)) {
                $empId = (int)($asgnRow['assigned_employee_id'] ?? 0);
                $tId = (int)($asgnRow['tenant_id'] ?? 1);
                if ($empId > 0) {
                    $oaStmt = $pdo->prepare('INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tenant_id = VALUES(tenant_id)');
                    $oaStmt->execute([$orderId, $empId, $tId]);
                }
                $matEnginePath = __DIR__ . '/../services/order_materialized_state_engine.php';
                if (file_exists($matEnginePath)) {
                    require_once $matEnginePath;
                    OrderMaterializedStateEngine::onOrderCreated($tId, 'new');
                }
            }
        } catch (Throwable $oaEx) {}
    }

    /**
     * Build thank-you session payload and redirect customer immediately (< 50ms).
     */
    public static function completeThankYouRedirect(array $payload, string $accessToken): void
    {
        $_SESSION['thank_you_data'] = $payload;
        unset($_SESSION['csrf_token']);

        $typ = defined('THANK_YOU_PAGE') && trim((string)THANK_YOU_PAGE) !== '' ? trim((string)THANK_YOU_PAGE) : 'thank_you.php';
        if (!preg_match('#^https?://#i', $typ)) $typ = '/' . ltrim($typ, '/');
        $sep = (strpos($typ, '?') !== false) ? '&' : '?';

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Location: ' . $typ . $sep . 'token=' . urlencode($accessToken));
        if (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
        } elseif (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        exit;
    }
}
