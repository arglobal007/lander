<?php
declare(strict_types=1);

/**
 * InboxSeedService - Automatic Starter Conversations & Demo Seeder
 * Multi-Tenant Context-Aware Seeding Engine
 * 
 * Strict Line Limit: < 160 lines (Global Rule 3 Compliant)
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/inbox_service.php';

class InboxSeedService
{
    public static function seedStarterConversations(PDO $pdo, int $tenantId): void
    {
        InboxService::ensureSchema($pdo);
        $tCond = InboxService::getTenantClause('', $tenantId);
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `inbox_conversations` WHERE {$tCond}")->fetchColumn();
        if ($cnt > 0) {
            return;
        }

        // Detect tenant profile
        $tStmt = $pdo->prepare("SELECT `name`, `custom_domain`, `subdomain` FROM `tenants` WHERE `id` = ? LIMIT 1");
        $tStmt->execute([$tenantId]);
        $tInfo = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $tStr = strtolower(($tInfo['name'] ?? '') . ' ' . ($tInfo['custom_domain'] ?? '') . ' ' . ($tInfo['subdomain'] ?? ''));

        $isBabyOrDiaper = ($tenantId === 2) || str_contains($tStr, 'misty') || str_contains($tStr, 'baby') || str_contains($tStr, 'diaper') || str_contains($tStr, 'katha');

        if ($isBabyOrDiaper) {
            self::seedBabyDiaperConversations($pdo, $tenantId);
        } else {
            self::seedFashionConversations($pdo, $tenantId);
        }
    }

    private static function seedBabyDiaperConversations(PDO $pdo, int $tenantId): void
    {
        // 1. Showket Ara Jahan (Messenger)
        $c1 = $pdo->prepare("INSERT INTO `inbox_conversations` 
            (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `ai_mode`, `team_note`, `last_message_text`, `last_message_at`) 
            VALUES (?, 'messenger', 'fb_1006952', 'মোছাঃ শওকত আরা জাহান', '01866395369', 'open', 'ai_active', 'বসুন্ধরা আবাসিক এলাকা, ভাটারা ঢাকা। পাঠাও ট্র্যাকিং DM301026JNV9AU সর্টেড।', 'অর্ডার #AR-1006952 কনফার্ম — মোট ৳৫০০। পাঠাও ট্র্যাকিং: DM301026JNV9AU', NOW())");
        $c1->execute([$tenantId]);
        $id1 = (int)$pdo->lastInsertId();

        InboxService::sendMessage($pdo, $tenantId, $id1, 'customer', 'আসসালামু আলাইকুম, আমার বাচ্চার জন্য ৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার অর্ডার করতে চাই।', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'ai', 'ওয়ালাইকুম আসসালাম আপু! ৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার অফার প্রাইস মাত্র ৫০০ টাকা, সারা দেশে ফ্রি হোম ডেলিভারি! বাচ্চার ওজন কত কেজি আপু?', [
            'type' => 'card',
            'product_name' => '৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)',
            'price' => 500,
            'code' => 'PANT-DIAPER-3'
        ]);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'customer', 'বাচ্চার ওজন ৭ কেজি, সাইজ M দিন। ঠিকানা: বাসা ৭৪৯/৫০, রোড ৩৩, ব্লক এল, বসুন্ধরা আবাসিক এলাকা, ভাটারা, ঢাকা।', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'ai', 'অর্ডার #AR-1006952 কনফার্ম হয়েছে আপু — মোট ৳৫০০। আপনার পার্সেলটি পাঠাও কুরিয়ারে বুকিং দেওয়া হয়েছে। ট্র্যাকিং কোড: DM301026JNV9AU (সেন্ট্রাল হাবে সর্টিং কমপ্লিট)।', [
            'type' => 'receipt',
            'order_id' => 'AR-1006952',
            'total' => 500,
            'tracking' => 'DM301026JNV9AU'
        ]);

        // 2. Maria Akter (WhatsApp)
        $c2 = $pdo->prepare("INSERT INTO `inbox_conversations` 
            (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `ai_mode`, `team_note`, `last_message_text`, `last_message_at`) 
            VALUES (?, 'whatsapp', 'wa_01817112233', 'মারিয়া আক্তার', '01817112233', 'open', 'ai_active', 'ধানমন্ডি, ঢাকা — রেগুলার কাস্টমার।', 'অর্ডার কনফার্ম করা হয়েছে আপু! মোট বিল ৳৪৯৯।', DATE_SUB(NOW(), INTERVAL 5 MINUTE))");
        $c2->execute([$tenantId]);
        $id2 = (int)$pdo->lastInsertId();

        InboxService::sendMessage($pdo, $tenantId, $id2, 'customer', 'ভাইয়া, ডায়াপার কি লিক করে? রাতে পরালে কয় ঘণ্টা ড্রাই থাকে?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id2, 'ai', 'জি না আপু, আমাদের ডায়াপারে রয়েছে প্রিমিয়াম জাপানিজ এসএপি (SAP) জেল ও ১২ ঘণ্টার ড্রাই প্রোটেকশন। সারারাত নিশ্চিন্তে লিক-প্রুফ ঘুম নিশ্চিত করে। কোন সাইজ লাগবে?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id2, 'customer', 'আমার বাচ্চার ওজন ১০ কেজি। L সাইজ দিন ৩ পিসের প্যাক। ঠিকানা: হাউজ ১২, রোড ৪, ধানমন্ডি, ঢাকা।', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id2, 'ai', 'অর্ডার কনফার্ম করা হয়েছে আপু! ৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L), মোট বিল ৳৪৯৯। কালকের মধ্যেই ঢাকার ভেতরে ডেলিভারি পাবেন ইনশাআল্লাহ।', [
            'type' => 'receipt',
            'order_id' => 'MR-241031',
            'total' => 499
        ]);

        // 3. Nasrin Sultana (Instagram)
        $c3 = $pdo->prepare("INSERT INTO `inbox_conversations` 
            (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `ai_mode`, `team_note`, `last_message_text`, `last_message_at`) 
            VALUES (?, 'instagram', 'ig_nasrin', 'নাসরিন সুলতানা', '01722334455', 'open', 'ai_active', 'সরিষা দানার বালিশ আগ্রহী।', 'জি আপু, পিংক কালার রেডি স্টকে আছে! আপনার ঠিকানা দিন।', DATE_SUB(NOW(), INTERVAL 15 MINUTE))");
        $c3->execute([$tenantId]);
        $id3 = (int)$pdo->lastInsertId();

        InboxService::sendMessage($pdo, $tenantId, $id3, 'customer', 'সরিষা দানার বেবি বালিশ কি সত্যিই বাচ্চার মাথার গোল শেপ ঠিক রাখে?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id3, 'ai', 'জি আপু! খাঁটি সরিষা দানা প্রাকৃতিক থেরাপিউটিক শেপ দিয়ে নবজাতকের মাথার সঠিক গঠন তৈরি করে এবং বাতাস চলাচলের ফলে মাথা ঠান্ডা রাখে। প্রিমিয়াম কটন কভার সহ দাম মাত্র ৳৭৮০।', [
            'type' => 'card',
            'product_name' => 'সরিষা দানার বেবি বালিশ',
            'price' => 780,
            'code' => 'BALIS-01'
        ]);
        InboxService::sendMessage($pdo, $tenantId, $id3, 'customer', 'পিংক কালারটা কি স্টকে আছে?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id3, 'ai', 'জি আপু, পিংক কালার রেডি স্টকে আছে! আপনার নাম, ঠিকানা ও মোবাইল নম্বর দিলে আজই পাঠিয়ে দেওয়া হবে।', ['type' => 'text']);

        // 4. Tanjila Ahmed (Comment / Facebook)
        $c4 = $pdo->prepare("INSERT INTO `inbox_conversations` 
            (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `ai_mode`, `team_note`, `last_message_text`, `last_message_at`) 
            VALUES (?, 'comment', 'fb_comm_404', 'তানজিলা আহমেদ', '01933445566', 'open', 'ai_active', 'মিরপুর ঢাকা — নকশি কাঁথা কম্বো।', 'আপু, ৪ পিসের হ্যান্ডমেড নকশি কাঁথা কম্বো মাত্র ৳১,২৫০ (ফ্রি ডেলিভারি)।', DATE_SUB(NOW(), INTERVAL 30 MINUTE))");
        $c4->execute([$tenantId]);
        $id4 = (int)$pdo->lastInsertId();

        InboxService::sendMessage($pdo, $tenantId, $id4, 'customer', 'বেবি নকশি কাঁথা কম্বো কত পড়বে? মিরপুরে কয়দিনে পাওয়া যাবে?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id4, 'ai', 'আপু, ৪ পিসের হ্যান্ডমেড নকশি কাঁথা কম্বো মাত্র ৳১,২৫০ (ফ্রি ডেলিভারি)। ঢাকার মিরপুরে অর্ডার করার ২৪ থেকে ৪৮ ঘণ্টার মধ্যে ডেলিভারি পেয়ে যাবেন।', [
            'type' => 'card',
            'product_name' => 'হ্যান্ডমেড বেবি নকশি কাঁথা কম্বো (৪ পিস)',
            'price' => 1250,
            'code' => 'KATHA-COMBO'
        ]);
    }

    private static function seedFashionConversations(PDO $pdo, int $tenantId): void
    {
        $c1 = $pdo->prepare("INSERT INTO `inbox_conversations` (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `last_message_text`, `team_note`) VALUES (?, 'messenger', 'fb_101', 'সাকিব রহমান', '01817562340', 'open', 'অর্ডার #1007 নেওয়া হয়েছে স্যার — মোট ৳২,৩২০', 'VIP — নিয়মিত কাস্টমার। কল করলে সন্ধ্যা ৬টার পর।')");
        $c1->execute([$tenantId]);
        $id1 = (int)$pdo->lastInsertId();

        InboxService::sendMessage($pdo, $tenantId, $id1, 'customer', 'ভাই, এটা কি স্টকে আছে? দাম কত?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'ai', 'জি স্যার, নেভি পাঞ্জাবিটি স্টকে আছে! দাম ৳২,২৫০। কোন সাইজটা দেব — M, L নাকি XL?', ['type' => 'card', 'product_name' => 'Navy Panjabi', 'price' => 2250, 'code' => 'PJ2101']);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'customer', 'L সাইজ দিন ভাই, ঠিকানা আগেরটাই।', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id1, 'ai', 'অর্ডার #1007 নেওয়া হয়েছে স্যার — মোট ৳২,৩২০।', ['type' => 'receipt', 'order_id' => 1007, 'total' => 2320]);

        $c2 = $pdo->prepare("INSERT INTO `inbox_conversations` (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `customer_phone`, `status`, `last_message_text`) VALUES (?, 'whatsapp', 'wa_202', 'তানভীর আহমেদ', '01819204517', 'open', 'জি ভাইয়া, ইন্ডিগো ডেনিম জ্যাকেট L সাইজটা রাখা হয়েছে।')");
        $c2->execute([$tenantId]);
        $id2 = (int)$pdo->lastInsertId();
        InboxService::sendMessage($pdo, $tenantId, $id2, 'customer', 'bhai, denim jacket ta L size e hobe?', ['type' => 'text']);
        InboxService::sendMessage($pdo, $tenantId, $id2, 'ai', 'জি ভাইয়া, ইন্ডিগো ডেনিম জ্যাকেট L সাইজ স্টকে আছে! দাম ৳২,৯৫০। সাথে কোনো শার্ট বা পোলো দেখবেন?', ['type' => 'text']);
    }
}
