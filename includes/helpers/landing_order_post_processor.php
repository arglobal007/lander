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
     */
    public static function triggerPostOrderServices(PDO $pdo, int $orderId, float $total): void
    {
        try {
            require_once __DIR__ . '/../services/capi_recovery_service.php';
            CapiRecoveryService::syncOrder($pdo, $orderId);
        } catch (Throwable $capiEx) {}

        try {
            $affCode = trim((string)($_POST['referral_code'] ?? ($_COOKIE['_kb_affiliate'] ?? '')));
            if ($affCode !== '' && file_exists(__DIR__ . '/../services/affiliate_partner_service.php')) {
                require_once __DIR__ . '/../services/affiliate_partner_service.php';
                AffiliatePartnerService::recordOrderAffiliation($pdo, $orderId, $affCode, $total);
            }
            require_once __DIR__ . '/../services/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', $orderId, ['source' => 'landing_page']);
        } catch (Throwable $e) {}
    }

    /**
     * Build thank-you session payload and redirect customer.
     */
    public static function completeThankYouRedirect(array $payload, string $accessToken): void
    {
        $_SESSION['thank_you_data'] = $payload;
        unset($_SESSION['csrf_token']);

        $typ = defined('THANK_YOU_PAGE') && trim((string)THANK_YOU_PAGE) !== '' ? trim((string)THANK_YOU_PAGE) : 'thank_you.php';
        if (!preg_match('#^https?://#i', $typ)) $typ = '/' . ltrim($typ, '/');
        $sep = (strpos($typ, '?') !== false) ? '&' : '?';
        lander_redirect($typ . $sep . 'token=' . urlencode($accessToken));
        exit;
    }
}
