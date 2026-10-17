<?php
declare(strict_types=1);

/**
 * Order Post-Submission Processor & Intelligence Dispatcher
 * Handles duplicate tagging, RTO prevention, coupon recording, affiliate attribution and WhatsApp dispatch.
 * FAANG Modular Architecture (< 80 lines)
 */
class OrderPostProcessor
{
    public static function handle(
        PDO $pdo,
        int $orderId,
        string $phone,
        string $name,
        string $address,
        float $total,
        ?string $appliedCouponCode,
        array $customer,
        int $currTenant
    ): void {
        if (file_exists(__DIR__ . '/duplicate_service.php')) {
            require_once __DIR__ . '/duplicate_service.php';
            if (class_exists('DuplicateService')) {
                DuplicateService::evaluate_and_tag($pdo, $orderId, $phone, $name, $address);
            }
        }

        if (file_exists(__DIR__ . '/rto_prevention_service.php')) {
            require_once __DIR__ . '/rto_prevention_service.php';
            if (class_exists('RtoPreventionService')) {
                RtoPreventionService::evaluateOrderRisk($pdo, $orderId, false);
            }
        }

        if ($appliedCouponCode && class_exists('CouponService')) {
            CouponService::recordCouponUsage($pdo, $appliedCouponCode, $currTenant);
        }

        $affCode = trim((string)($customer['referral_code'] ?? ($_COOKIE['_kb_affiliate'] ?? '')));
        if ($affCode !== '' && file_exists(__DIR__ . '/affiliate_partner_service.php')) {
            require_once __DIR__ . '/affiliate_partner_service.php';
            if (class_exists('AffiliatePartnerService')) {
                AffiliatePartnerService::recordOrderAffiliation($pdo, $orderId, $affCode, $total);
            }
        }

        if (file_exists(__DIR__ . '/whatsapp_order_notification_service.php')) {
            try {
                require_once __DIR__ . '/whatsapp_order_notification_service.php';
                if (class_exists('WhatsAppOrderNotificationService')) {
                    WhatsAppOrderNotificationService::dispatchOrderReceipt($pdo, $orderId, $currTenant);
                }
            } catch (Throwable $waErr) {}
        }
    }
}
