<?php
declare(strict_types=1);

/**
 * WhatsAppOrderNotificationService - Automated Order Confirmation Dispatcher
 * Bridges order persistence with Meta WhatsApp Cloud API Service.
 * Dispatches personalized order receipts with live parcel tracking links.
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 120 lines (FAANG Rule 3: 200-300 lines limit).
 */

require_once __DIR__ . '/whatsapp_cloud_service.php';

class WhatsAppOrderNotificationService
{
    public static function dispatchOrderReceipt(PDO $pdo, int $orderId, ?int $tenantId = null): array
    {
        try {
            $stmt = $pdo->prepare(
                "SELECT id, order_number, customer_name, customer_phone, total_amount, 
                        shipping_address, tenant_id, access_token 
                 FROM orders 
                 WHERE id = ? LIMIT 1"
            );
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return ['success' => false, 'error' => 'Order not found'];
            }

            $orderTenantId = ($tenantId !== null && $tenantId > 0) 
                ? $tenantId 
                : (int)($order['tenant_id'] ?? 1);

            $custName = trim((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
            $phone = trim((string)($order['customer_phone'] ?? ''));
            $orderNumber = (string)($order['order_number'] ?: ('AR-' . $order['id']));
            $totalAmount = number_format((float)($order['total_amount'] ?? 0), 0);
            $accessToken = (string)($order['access_token'] ?? '');
            
            // Clean single-line address preview
            $rawAddress = (string)($order['shipping_address'] ?? '');
            $addrLines = array_filter(array_map('trim', explode("\n", $rawAddress)));
            $shortAddress = !empty($addrLines) ? reset($addrLines) : 'আপনার প্রদত্ত ঠিকানা';

            $trackingUrl = "https://khajurabazar.store/track.php?q=" . urlencode($orderNumber);
            $invoiceUrl = $accessToken !== '' ? "https://khajurabazar.store/invoice.php?token=" . urlencode($accessToken) : '';
            $supportPhone = '01836291136';
            $supportWhatsApp = 'https://wa.me/8801836291136';

            $invoiceSection = $invoiceUrl !== '' ? "🧾 *ক্যাশ মেমো:* {$invoiceUrl}\n\n" : '';

            $message = "🛍️ *KhajuraBazar Shop — অর্ডার কনফার্মেশন*\n\n"
                     . "প্রিয় *{$custName}*,\n"
                     . "আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে! 🎉\n\n"
                     . "📦 *অর্ডার নং:* #{$orderNumber}\n"
                     . "💰 *মোট বিল:* ৳{$totalAmount} (ক্যাশ অন ডেলিভারি)\n"
                     . "📍 *ঠিকানা:* {$shortAddress}\n\n"
                     . "🚚 *লাইভ ট্র্যাকিং:* {$trackingUrl}\n"
                     . $invoiceSection
                     . "💬 *হোয়াটসঅ্যাপ সাপোর্ট:* {$supportWhatsApp}\n"
                     . "📞 *হটলাইন:* {$supportPhone}\n\n"
                     . "ধন্যবাদ KhajuraBazar Shop-এর সাথে থাকার জন্য! ❤️";

            $res = WhatsAppCloudService::sendMessage($pdo, $orderTenantId, $phone, $message);

            return [
                'success' => !empty($res['ok']),
                'order_id' => $orderId,
                'target' => $phone,
                'response' => $res
            ];
        } catch (Throwable $e) {
            error_log('[WhatsAppOrderNotificationService] Error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
