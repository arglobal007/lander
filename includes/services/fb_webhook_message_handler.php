<?php
declare(strict_types=1);

/**
 * Facebook Webhook Messenger Event Handler
 * Extracted from api/fb_webhook.php (Rule 3 Modularization: < 150 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
class FbWebhookMessageHandler
{
    public static function processMessagingEvents(PDO $db, array $messagingEvents, array $page, string $fbPageId): void
    {
        $pageId = (int)$page['id'];
        $tenantId = (int)$page['tenant_id'];

        foreach ($messagingEvents as $msgEvent) {
            $senderPsid = $msgEvent['sender']['id'] ?? '';
            $message = $msgEvent['message'] ?? null;

            if (empty($senderPsid) || empty($message) || $senderPsid === $fbPageId || !empty($message['is_echo'])) {
                continue;
            }
            // Dedupe Meta retries / webhook+poll overlap: same mid handled once.
            if (!empty($message['mid'])) {
                $dup = $db->prepare("SELECT id FROM fb_messages WHERE mid = ? AND direction = 'inbound' LIMIT 1");
                $dup->execute([$message['mid']]);
                if ($dup->fetchColumn()) continue;
            }

            $mid = $message['mid'] ?? null;
            $body = $message['text'] ?? '';
            $attachments = !empty($message['attachments']) ? json_encode($message['attachments']) : null;

            $cStmt = $db->prepare("SELECT id FROM fb_conversations WHERE page_id = ? AND psid = ? LIMIT 1");
            $cStmt->execute([$pageId, $senderPsid]);
            $convId = (int)$cStmt->fetchColumn();

            if (!$convId) {
                $insC = $db->prepare("INSERT INTO fb_conversations (tenant_id, page_id, psid, customer_name, last_message_at, last_message_preview, unread_count, created_at) VALUES (?, ?, ?, 'Facebook User', NOW(), ?, 1, NOW())");
                $insC->execute([$tenantId, $pageId, $senderPsid, mb_substr($body, 0, 100)]);
                $convId = (int)$db->lastInsertId();
            } else {
                $upC = $db->prepare("UPDATE fb_conversations SET last_message_at = NOW(), last_message_preview = ?, unread_count = unread_count + 1 WHERE id = ?");
                $upC->execute([mb_substr($body, 0, 100), $convId]);
            }

            FacebookService::insertMessage([
                'conversation_id' => $convId, 'page_id' => $pageId, 'mid' => $mid,
                'body' => $body, 'direction' => 'inbound', 'sender_type' => 'customer',
                'attachments' => $attachments
            ], $tenantId);

            $inboxConvId = InboxService::recordInboundMessage(
                $db, $tenantId, 'messenger', $senderPsid, 'Facebook Customer', $body,
                ['mid' => $mid, 'attachments' => $attachments]
            );

            if (FacebookService::isAiPaused($convId, $tenantId)) {
                continue;
            }
            // Employee boundary: inbox human_takeover/disabled stops AI too.
            if (!empty($inboxConvId)) {
                $mStmt = $db->prepare("SELECT ai_mode FROM inbox_conversations WHERE id = ? LIMIT 1");
                $mStmt->execute([$inboxConvId]);
                $aiMode = (string)($mStmt->fetchColumn() ?: 'ai_active');
                if ($aiMode !== 'ai_active') continue;
            }

            if (preg_match('/(মানুষ|প্রতিনিধি|অপারেটর|কথা বলতে চাই|কল দিন|কথা বলি|হিউম্যান)/u', $body)) {
                FacebookService::pauseAi($convId, $tenantId, 2);
                $humanMsg = "ধন্যবাদ মেসেজের জন্য! আমাদের একজন কাস্টমার কেয়ার প্রতিনিধি খুব শীঘ্রই আপনার সাথে সরাসরি যোগাযোগ করবেন। অনুগ্রহ করে কিছুক্ষণ অপেক্ষা করুন।";
                FacebookGraphService::sendMessage($page['access_token'], $senderPsid, $humanMsg);
                FacebookService::insertMessage([
                    'conversation_id' => $convId, 'page_id' => $pageId, 'body' => $humanMsg,
                    'direction' => 'outbound', 'sender_type' => 'ai'
                ], $tenantId);
                InboxService::sendMessage($db, $tenantId, $inboxConvId, 'ai', $humanMsg);
                continue;
            }

            $aiSt = $db->prepare("SELECT * FROM fb_ai_settings WHERE page_id = ? LIMIT 1");
            $aiSt->execute([$pageId]);
            $ai = $aiSt->fetch(PDO::FETCH_ASSOC);

            $shouldAiReply = false;
            // Tenant-2 global schedule (23:20-07:20 default): ALL regular Pages
            // reply in window even without per-Page mode='on' / settings row.
            if ($tenantId === 2 && file_exists(__DIR__ . '/ai_schedule_service.php')) {
                require_once __DIR__ . '/ai_schedule_service.php';
                if (!AiScheduleService::isAlwaysOff($db, 2, $pageId) && AiScheduleService::isActive($db, 2, $pageId)) {
                    $shouldAiReply = true;
                    if (empty($ai)) $ai = ['mode' => 'schedule', 'delivery_inside' => 60, 'delivery_outside' => 110,
                        'knowledge_base' => '', 'hero_product_ids' => '[]', 'auto_order' => 0, 'persona' => null];
                }
            }
            if (!empty($ai)) {
                if (($ai['mode'] ?? '') === 'on') {
                    $shouldAiReply = true;
                } elseif (!empty($ai['schedule_enabled'])) {
                    $now = date('H:i');
                    $start = $ai['schedule_start'] ?: '22:00';
                    $end = $ai['schedule_end'] ?: '08:00';
                    $shouldAiReply = ($start <= $end) ? ($now >= $start && $now <= $end) : ($now >= $start || $now <= $end);
                }
            }

            if ($shouldAiReply && !empty($page['access_token'])) {
                self::handleAiAutopilotTurn(
                    $db, $tenantId, $pageId, $convId, $inboxConvId, $senderPsid,
                    $body, $attachments, $page, $ai
                );
            }
        }
    }

    private static function handleAiAutopilotTurn(
        PDO $db, int $tenantId, int $pageId, int $convId, ?int $inboxConvId,
        string $senderPsid, string $body, ?string $attachments, array $page, array $ai
    ): void {
        $recentMsgs = FacebookService::getMessages($convId, $tenantId);
        $catalog = FacebookCommerceService::getOrderProducts($tenantId);
        // Deterministic intents first: refusal / picture / courier status.
        if (self::deterministicTurn($db, $tenantId, $pageId, $convId, $inboxConvId, $senderPsid, $body, $page, $ai, $catalog, $recentMsgs)) return;
        $heroIds = !empty($ai['hero_product_ids']) ? json_decode($ai['hero_product_ids'], true) : [];

        $aiTurn = FacebookAiService::processAgentTurn([
            'customer_message' => $body, 'chat_history' => $recentMsgs,
            'page_name' => $page['name'] ?? 'আমাদের শপ', 'persona' => $ai['persona'] ?? null,
            'delivery_inside' => (int)($ai['delivery_inside'] ?? 70), 'delivery_outside' => (int)($ai['delivery_outside'] ?? 130),
            'knowledge_base' => $ai['knowledge_base'] ?? '', 'catalog' => $catalog,
            'hero_product_ids' => is_array($heroIds) ? $heroIds : [], 'has_attachment' => !empty($attachments),
            'training_mode' => $ai['training_mode'] ?? 'hybrid', 'auto_learned_knowledge' => $ai['auto_learned_knowledge'] ?? '',
            'sales_playbook' => $ai['sales_playbook'] ?? '', 'model' => $ai['model'] ?? 'gemini-1.5-flash'
        ]);

        $orderDraft = $aiTurn['order'] ?? null;
        $replyToSend = $aiTurn['reply'] ?? (!empty($ai['greeting']) ? $ai['greeting'] : FacebookAiService::nightAutopilot($body, $page['name'] ?? ''));

        if (!empty($ai['auto_order']) && !empty($orderDraft['is_complete'])) {
            $chkOrder = $db->prepare("SELECT linked_order_id FROM fb_conversations WHERE id = ? LIMIT 1");
            $chkOrder->execute([$convId]);
            $existingOrderId = (int)$chkOrder->fetchColumn();

            if (!$existingOrderId && !empty($orderDraft['phone']) && !empty($orderDraft['address'])) {
                $orderResult = FacebookCommerceService::createOrderFromChat([
                    'name' => !empty($orderDraft['name']) ? $orderDraft['name'] : 'সম্মানিত গ্রাহক',
                    'phone' => $orderDraft['phone'], 'address' => $orderDraft['address'],
                    'city' => $orderDraft['city'] ?? 'ঢাকা', 'product_id' => (int)($orderDraft['product_id'] ?? 0),
                    'product_name' => $orderDraft['product_name'] ?? '', 'price' => (float)($orderDraft['price'] ?? 0),
                    'quantity' => max(1, (int)($orderDraft['quantity'] ?? 1)),
                    'shipping' => (float)(($orderDraft['city'] ?? '') === 'ঢাকা' ? ($ai['delivery_inside'] ?? 70) : ($ai['delivery_outside'] ?? 130)),
                    'conversation_id' => $convId, 'note' => $orderDraft['notes'] ?? 'Facebook AI Agent Autopilot'
                ], $tenantId);

                if ($orderResult['ok']) {
                    $oNum = $orderResult['order_number'] ?? '';
                    $tot = number_format($orderResult['total_amount'] ?? 0);
                    $replyToSend = "🎉 অভিনন্দন! আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।\n\n"
                                 . "📦 অর্ডার নম্বর: #{$oNum}\n"
                                 . "🛍️ পণ্য: " . ($orderDraft['product_name'] ?? 'অর্ডারকৃত প্রোডাক্ট') . "\n"
                                 . "💵 মোট বিল: ৳{$tot} (ক্যাশ অন ডেলিভারি)\n"
                                 . "🚚 আগামী ২-৩ দিনের মধ্যে ডেলিভারি বয় আপনার সাথে ফোনে ({$orderDraft['phone']}) যোগাযোগ করে পৌঁছে দেবে।";
                }
            }
        }

        // No duplicate/template repeat: same text as last outbound -> short confirm.
        $lastOut = '';
        foreach (array_reverse($recentMsgs) as $m) {
            if (($m['direction'] ?? '') === 'outbound') { $lastOut = trim((string)($m['body'] ?? '')); break; }
        }
        if ($lastOut !== '' && mb_strtolower(trim($replyToSend)) === mb_strtolower($lastOut)) {
            $replyToSend = "আগের মেসেজেই বিস্তারিত জানিয়েছি। নিতে চাইলে শুধু নাম, মোবাইল নম্বর আর ঠিকানাটা পাঠান, আমি অর্ডারটা গুছিয়ে দিচ্ছি।";
            if (mb_strtolower($replyToSend) === mb_strtolower($lastOut)) return;
        }
        self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $senderPsid, $page, $replyToSend);
    }

    private static function sendAndRecord(PDO $db, int $tenantId, int $pageId, int $convId, ?int $inboxConvId, string $psid, array $page, string $text): void
    {
        FacebookGraphService::sendMessage($page['access_token'], $psid, $text);
        FacebookService::insertMessage(['conversation_id' => $convId, 'page_id' => $pageId, 'body' => $text,
            'direction' => 'outbound', 'sender_type' => 'ai'], $tenantId);
        if (!empty($inboxConvId)) InboxService::sendMessage($db, $tenantId, $inboxConvId, 'ai', $text);
    }

    /** Returns true when handled (refusal / picture / courier). */
    private static function deterministicTurn(PDO $db, int $tenantId, int $pageId, int $convId, ?int $inboxConvId,
        string $psid, string $body, array $page, array $ai, array $catalog, array $recentMsgs): bool
    {
        // Refusal: acknowledge, stop selling, pause AI 24h.
        if (preg_match('/(নিব\s*না|নেব\s*না|লাগবে\s*না|নিতে\s*চাই\s*না|অর্ডার\s*বাতিল|বাতিল\s*কর|cancel\s*কর|পরে\s*নিব|পরে\s*নেব)/iu', $body)) {
            FacebookService::pauseAi($convId, $tenantId, 24);
            self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $psid, $page,
                "ঠিক আছে, কোনো সমস্যা নেই। জোর করে নিতে হবে না। পরে দরকার হলে মেসেজ দিলেই হবে। ধন্যবাদ।");
            return true;
        }
        // Picture request: send hero product images (max 4).
        if (preg_match('/(ছবি|পিকচার|picture|photo|image|\bpic\b|দেখতে\s*চাই|দেখান)/iu', $body)) {
            $heroIds = !empty($ai['hero_product_ids']) ? (json_decode($ai['hero_product_ids'], true) ?: []) : [];
            $items = $catalog;
            if ($heroIds) {
                $f = array_values(array_filter($catalog, fn($x) => in_array((int)$x['id'], array_map('intval', $heroIds), true)));
                if ($f) $items = $f;
            }
            $sent = 0; $names = [];
            foreach ($items as $it) {
                if ($sent >= 4) break;
                $url = trim((string)($it['image_url'] ?? ''));
                if ($url === '') continue;
                if (!preg_match('#^https?://#i', $url)) $url = 'https://mistyrani.store/' . ltrim($url, '/');
                $r = FacebookGraphService::sendImage($page['access_token'], $psid, $url);
                if (!empty($r['ok'])) { $sent++; $names[] = $it['product_name']; }
            }
            if ($sent > 0) {
                self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $psid, $page,
                    "ছবি পাঠিয়ে দিলাম (" . implode(', ', $names) . ")। কোনটা পছন্দ হলো জানাবেন, দামসহ বিস্তারিত বলে দিচ্ছি।");
            } else {
                self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $psid, $page,
                    "দুঃখিত, এই মুহূর্তে ছবিটা পাঠাতে পারছি না। আমাদের টিম এসে ছবি পাঠিয়ে দেবে। ততক্ষণে কোন পণ্যটা দেখতে চান জানাবেন।");
            }
            return true;
        }
        // Courier / delivery status.
        $isPriceQ = (bool)preg_match('/(দাম|প্রাইস|price|চার্জ\s*কত|কত\s*টাকা)/iu', $body);
        if (!$isPriceQ && preg_match('/(কবে\s*পাব|কবে\s*আসবে|ডেলিভারি|delivery|পার্সেল|parcel|tracking|ট্র্যাকিং|রাইডার|rider|অর্ডার.*(কোথায়|অবস্থা|খবর)|মাল.*কবে)/iu', $body)) {
            $phone = '';
            if (preg_match('/01[3-9]\d{8}/', $body, $mm)) $phone = $mm[0];
            if ($phone === '') {
                foreach (array_reverse($recentMsgs) as $m) {
                    if (($m['direction'] ?? '') === 'inbound' && preg_match('/01[3-9]\d{8}/', (string)($m['body'] ?? ''), $mm)) { $phone = $mm[0]; break; }
                }
            }
            $order = null;
            try {
                $cols = "id, order_number, status, courier_status, consignment_id, rider_name, rider_phone, total_amount, created_at";
                $linked = $db->prepare("SELECT linked_order_id, customer_phone FROM fb_conversations WHERE id = ? LIMIT 1");
                $linked->execute([$convId]); $lr = $linked->fetch(PDO::FETCH_ASSOC) ?: [];
                if ($phone === '' && !empty($lr['customer_phone'])) $phone = preg_replace('/\D/', '', (string)$lr['customer_phone']);
                if (!empty($lr['linked_order_id'])) {
                    $q = $db->prepare("SELECT $cols FROM orders WHERE id = ? AND tenant_id = ? LIMIT 1");
                    $q->execute([(int)$lr['linked_order_id'], $tenantId]); $order = $q->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                if (!$order && $phone !== '') {
                    $q = $db->prepare("SELECT $cols FROM orders WHERE tenant_id = ? AND REPLACE(REPLACE(customer_phone,' ',''),'+880','0') LIKE ? ORDER BY id DESC LIMIT 1");
                    $q->execute([$tenantId, '%' . substr($phone, -10)]); $order = $q->fetch(PDO::FETCH_ASSOC) ?: null;
                }
            } catch (Throwable $e) { error_log('[InboxAI courier] ' . $e->getMessage()); }
            if (!$order) {
                self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $psid, $page,
                    $phone === ''
                        ? "আপনার পার্সেলের অবস্থা দেখে জানাচ্ছি। অর্ডারের সময় যে মোবাইল নম্বরটা দিয়েছিলেন, সেটা পাঠাবেন?"
                        : "এই নম্বরে কোনো অর্ডার খুঁজে পেলাম না। অর্ডারের নম্বরটা বা অন্য যে নম্বরে অর্ডার করেছিলেন সেটা পাঠাবেন? দেখে জানাচ্ছি।");
                return true;
            }
            $st = strtolower((string)($order['courier_status'] ?: $order['status']));
            $tz = new DateTimeZone('Asia/Dhaka'); $today = new DateTimeImmutable('today', $tz);
            $fmt = fn(DateTimeImmutable $d) => $d->format('d-m-Y');
            if (in_array($st, ['delivered'], true)) $msg = "আপনার পার্সেলটি ডেলিভারি হয়ে গেছে।";
            elseif (in_array($st, ['cancelled','canceled','returned','return_received'], true)) $msg = "আপনার অর্ডারটি {$st} অবস্থায় আছে। বিস্তারিত জানতে আমাদের টিম যোগাযোগ করবে।";
            elseif (in_array($st, ['assigned_for_delivery','out_for_delivery','delivering'], true))
                $msg = "পার্সেলটি রাইডারের কাছে আছে, আজ ({$fmt($today)}) বা আগামীকাল ({$fmt($today->modify('+1 day'))}) পেয়ে যাবেন ইনশাআল্লাহ।";
            elseif (in_array($st, ['hold','on_hold','failed','delivery_failed','rescheduled','unreachable'], true))
                $msg = "পার্সেলটি ডেলিভারিতে একটু আটকে আছে ({$st})। আমরা আবার পাঠানোর ব্যবস্থা করছি, সম্ভাব্য তারিখ {$fmt($today->modify('+1 day'))} থেকে {$fmt($today->modify('+2 days'))}। ফোনটা কাছে রাখবেন।";
            elseif (!empty($order['consignment_id']))
                $msg = "পার্সেলটি কুরিয়ারে আছে, সম্ভাব্য ডেলিভারি {$fmt($today->modify('+1 day'))} থেকে {$fmt($today->modify('+2 days'))}।";
            else
                $msg = "অর্ডারটি প্রসেসিংয়ে আছে, কুরিয়ারে দিলে সাধারণত ২-৩ দিনে পৌঁছায়। সম্ভাব্য তারিখ {$fmt($today->modify('+2 days'))} থেকে {$fmt($today->modify('+3 days'))}।";
            $msg = "অর্ডার #{$order['order_number']}: " . $msg;
            if (!empty($order['consignment_id'])) $msg .= " Tracking: {$order['consignment_id']}।";
            if (!empty($order['rider_phone'])) $msg .= " রাইডার" . (!empty($order['rider_name']) ? " {$order['rider_name']}" : "") . ", নম্বর: {$order['rider_phone']}।";
            self::sendAndRecord($db, $tenantId, $pageId, $convId, $inboxConvId, $psid, $page, $msg);
            return true;
        }
        return false;
    }
}
