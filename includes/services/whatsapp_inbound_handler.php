<?php
declare(strict_types=1);

/**
 * WhatsAppInboundHandler - Webhook Payload Processing & Auto-Reply Dispatcher
 * Modular Sub-Service for WhatsAppCloudService (< 120 lines, Global Rule 3).
 */

class WhatsAppInboundHandler
{
    public static function handle(PDO $pdo, int $tenantId, array $val): array
    {
        require_once __DIR__ . '/inbox_service.php';
        require_once __DIR__ . '/ai_knowledge_service.php';

        $tenantId = WhatsAppCloudService::resolveTenantId($tenantId);
        $metaPhoneId = trim((string)($val['metadata']['phone_number_id'] ?? ''));
        if ($metaPhoneId !== '') {
            try {
                $pStmt = $pdo->prepare("SELECT tenant_id FROM `meta_whatsapp_settings` WHERE phone_number_id = ? LIMIT 1");
                $pStmt->execute([$metaPhoneId]);
                $matched = $pStmt->fetchColumn();
                if ($matched !== false && (int)$matched > 0) {
                    $tenantId = (int)$matched;
                }
            } catch (Throwable $e) {}
        }

        $contacts = $val['contacts'] ?? [];
        $messages = $val['messages'] ?? [];
        $contactMap = [];
        foreach ($contacts as $c) {
            $contactMap[$c['wa_id']] = $c['profile']['name'] ?? 'হোয়াটসঅ্যাপ গ্রাহক';
        }

        $processed = [];
        foreach ($messages as $msg) {
            $fromWaId = $msg['from'] ?? '';
            if (empty($fromWaId)) {
                continue;
            }

            $custName = $contactMap[$fromWaId] ?? "গ্রাহক (+{$fromWaId})";
            $type = $msg['type'] ?? 'text';
            $text = ($type === 'text') ? trim((string)($msg['text']['body'] ?? ''))
                : (($type === 'button') ? trim((string)($msg['button']['text'] ?? ''))
                : (($type === 'interactive') ? trim((string)($msg['interactive']['button_reply']['title'] ?? ''))
                : '[' . $type . ' পাঠানো হয়েছে]'));

            if ($text === '') {
                continue;
            }

            $convId = InboxService::recordInboundMessage($pdo, $tenantId, 'whatsapp', $fromWaId, $custName, $text, [
                'wa_id' => $fromWaId, 'wa_mid' => $msg['id'] ?? null, 'type' => $type
            ]);

            $cStmt = $pdo->prepare("SELECT ai_mode FROM `inbox_conversations` WHERE id = ? LIMIT 1");
            $cStmt->execute([$convId]);
            $aiMode = $cStmt->fetchColumn() ?: 'ai_active';

            require_once __DIR__ . '/whatsapp_order_verifier_service.php';
            $orderVerResult = WhatsAppOrderVerifierService::processCustomerResponse($pdo, $tenantId, $fromWaId, $text);

            $aiReply = null;
            if ($orderVerResult !== null && !empty($orderVerResult['reply'])) {
                $aiReply = $orderVerResult['reply'];
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $aiReply);
                WhatsAppCloudService::sendMessage($pdo, $tenantId, $fromWaId, $aiReply);
            } elseif ($aiMode === 'ai_active') {
                $copilot = AiKnowledgeService::generateCoPilotSuggestions($pdo, $tenantId, [
                    ['sender_type' => 'customer', 'message_text' => $text]
                ], $custName);

                $aiReply = $copilot['suggestions'][0]['text'] ?? "জি {$custName}! আমাদের শপে স্বাগতম। আমরা দ্রুত আপনার মেসেজের উত্তর দিচ্ছি।";
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $aiReply);
                WhatsAppCloudService::sendMessage($pdo, $tenantId, $fromWaId, $aiReply);
            }

            $processed[] = [
                'conversation_id' => $convId,
                'customer' => $custName,
                'text' => $text,
                'ai_reply' => $aiReply,
            ];
        }

        return $processed;
    }
}
