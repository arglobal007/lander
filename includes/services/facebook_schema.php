<?php
declare(strict_types=1);

/**
 * Facebook Central Schema Migration
 * Ensures fb_pages, conversations, messages, posts, comments and settings tables.
 * Extracted from FacebookService (Rule 3 Modularization: < 45 lines).
 * 
 * @version 2.0.0
 */
class FacebookSchema
{
    private static bool $schemaEnsured = false;

    public static function ensureTables(PDO $db): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        $tables = [
            "CREATE TABLE IF NOT EXISTS fb_pages (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, fb_page_id VARCHAR(64) NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(128) NULL, picture_url TEXT NULL, access_token TEXT NULL, token_expires_at DATETIME NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, webhook_subscribed TINYINT(1) NOT NULL DEFAULT 0, last_synced_at DATETIME NULL, token_status VARCHAR(32) NOT NULL DEFAULT 'active', is_manual TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_fb_page_tenant (tenant_id, is_active), UNIQUE KEY uq_page_tenant (tenant_id, fb_page_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_conversations (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NOT NULL, psid VARCHAR(64) NOT NULL, customer_name VARCHAR(255) NULL, customer_phone VARCHAR(64) NULL, customer_address TEXT NULL, last_message_at DATETIME NULL, last_message_preview TEXT NULL, unread_count INT NOT NULL DEFAULT 0, status VARCHAR(32) NOT NULL DEFAULT 'open', assigned_to INT NULL, ai_enabled TINYINT(1) NOT NULL DEFAULT 1, is_ai_paused TINYINT(1) NOT NULL DEFAULT 0, ai_paused_until DATETIME NULL, linked_order_id INT NULL, tags TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_conv_page (page_id, last_message_at), INDEX idx_conv_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_messages (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, conversation_id INT NOT NULL, page_id INT NOT NULL, mid VARCHAR(128) NULL, direction VARCHAR(16) NOT NULL DEFAULT 'inbound', sender_type VARCHAR(32) NOT NULL DEFAULT 'customer', sent_by INT NULL, body TEXT NULL, attachments TEXT NULL, delivery_status VARCHAR(32) NOT NULL DEFAULT 'sent', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_msg_conv (conversation_id, created_at), INDEX idx_msg_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_posts (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NOT NULL, fb_post_id VARCHAR(64) NULL, message TEXT NULL, media_url TEXT NULL, post_type VARCHAR(32) NOT NULL DEFAULT 'status', scheduled_at DATETIME NULL, status VARCHAR(32) NOT NULL DEFAULT 'published', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_post_page (page_id, created_at), INDEX idx_post_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_comments (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NOT NULL, post_id VARCHAR(64) NULL, comment_id VARCHAR(64) NOT NULL, from_id VARCHAR(64) NULL, from_name VARCHAR(255) NULL, message TEXT NULL, status VARCHAR(32) NOT NULL DEFAULT 'new', reply_text TEXT NULL, is_hidden TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_comment_page (page_id, created_at), INDEX idx_comment_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_comment_rules (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NULL, keyword VARCHAR(255) NOT NULL, reply_text TEXT NULL, hide_comment TINYINT(1) NOT NULL DEFAULT 0, send_private_reply TINYINT(1) NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_rule_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_quick_replies (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NULL, title VARCHAR(255) NOT NULL, shortcut VARCHAR(64) NULL, body TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_qr_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_ai_settings (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NOT NULL, mode VARCHAR(32) NOT NULL DEFAULT 'off', auto_order TINYINT(1) NOT NULL DEFAULT 1, delivery_inside INT NOT NULL DEFAULT 70, delivery_outside INT NOT NULL DEFAULT 130, schedule_enabled TINYINT(1) NOT NULL DEFAULT 0, schedule_start VARCHAR(10) DEFAULT '22:00', schedule_end VARCHAR(10) DEFAULT '08:00', greeting TEXT NULL, persona TEXT NULL, knowledge_base TEXT NULL, model VARCHAR(64) DEFAULT 'gemini-1.5-flash', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_ai_page (page_id), INDEX idx_ai_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
            "CREATE TABLE IF NOT EXISTS fb_page_assignments (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1, page_id INT NOT NULL, employee_id INT NOT NULL, role VARCHAR(32) NOT NULL DEFAULT 'operator', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_emp_page (page_id, employee_id), INDEX idx_fpa_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
        ];
        foreach ($tables as $sql) { $db->exec($sql); }
    }
}
