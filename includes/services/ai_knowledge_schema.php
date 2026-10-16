<?php
declare(strict_types=1);

/**
 * AI Knowledge Base Schema & Presets Seeder
 * Modular component extracted from includes/services/ai_knowledge_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class AiKnowledgeSchema
{
    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_knowledge_rules` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `category` VARCHAR(60) NOT NULL DEFAULT 'rules',
            `topic` VARCHAR(255) NOT NULL, `keywords` VARCHAR(255) NULL, `content` TEXT NOT NULL, `usage_count` INT NOT NULL DEFAULT 0,
            `source` VARCHAR(50) NOT NULL DEFAULT 'manual', `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant_cat (`tenant_id`, `category`), INDEX idx_active (`tenant_id`, `is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS `ai_unanswered_queries` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `conversation_id` INT NULL, `query_text` TEXT NOT NULL,
            `status` ENUM('pending', 'answered', 'ignored') NOT NULL DEFAULT 'pending', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `resolved_at` DATETIME NULL, INDEX idx_tenant_status (`tenant_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public static function seedDemoKnowledge(PDO $pdo, int $tenantId): void
    {
        $pdo->beginTransaction();
        try {
            $demoRules = [
                ['shipping', 'ডেলিভারি চার্জ ও সময়', 'চার্জ, খরচ, ডেলিভারি, shipping, delivery', 'ঢাকার ভিতরে ৭০ টাকা এবং ঢাকার বাইরে ১৩০ টাকা। ঢাকার ভিতরে ২৪-৪৮ ঘণ্টা ও বাইরে ২-৩ কার্যদিবসের মধ্যে ডেলিভারি সম্পন্ন হয়।'],
                ['policy', '৭ দিনের রিটার্ন ও সাইজ এক্সচেঞ্জ', 'রিটার্ন, ফেরত, পরিবর্তন, সাইজ, এক্সচেঞ্জ', 'ডেলিভারিম্যানের সামনে চেক করে নিতে পারবেন। কোনো ত্রুটি বা সাইজ সমস্যা হলে তাৎক্ষণিক অথবা ৪৮ ঘণ্টার মধ্যে জানালে বিনামূল্যে পরিবর্তন করা হবে।'],
                ['policy', 'ক্যাশ অন ডেলিভারি (সিওডি)', 'ক্যাশ, অগ্রিম, এডভান্স, পেমেন্ট, বিকাশ', 'আমাদের শপে ১০০% ক্যাশ অন ডেলিভারি সুবিধা রয়েছে। কোনো অগ্রিম টাকা ছাড়াই অর্ডার করতে পারবেন এবং পণ্য দেখে মূল্য পরিশোধ করবেন।'],
                ['product_qa', 'পণ্যের কোয়ালিটি গ্যারান্টি', 'কোয়ালিটি, মান, কাপড়, কেমন, অরিজিনাল', 'আমাদের প্রতিটি পণ্য ১০০% অরিজিনাল এবং প্রিমিয়াম কোয়ালিটি নিশ্চিত করে নিজস্ব কালেকশন থেকে ডেলিভারি দেওয়া হয়।']
            ];
            $stmt = $pdo->prepare("INSERT INTO `ai_knowledge_rules` (`tenant_id`, `category`, `topic`, `keywords`, `content`, `source`) VALUES (?, ?, ?, ?, ?, 'preset')");
            foreach ($demoRules as $d) { $stmt->execute([$tenantId, $d[0], $d[1], $d[2], $d[3]]); }

            $demoQueries = [[$tenantId, 'চট্টগ্রামে আজকেই কি ইমার্জেন্সি ডেলিভারি দেওয়া সম্ভব?'], [$tenantId, 'পাইকারি বা হোলসেলে ৫০ পিস নিলে কত ডিসকাউন্ট দেবেন?']];
            $qStmt = $pdo->prepare("INSERT INTO `ai_unanswered_queries` (`tenant_id`, `query_text`) VALUES (?, ?)");
            foreach ($demoQueries as $q) { $qStmt->execute($q); }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); }
    }
}
