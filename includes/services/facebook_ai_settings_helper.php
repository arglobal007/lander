<?php
declare(strict_types=1);

/**
 * Facebook AI Settings & Autopilot Pause Helper
 * Handles AI configuration mutations and conversation autopilot pausing.
 * Extracted from FacebookService (Rule 3 Modularization: < 45 lines).
 * 
 * @version 2.0.0
 */
class FacebookAiSettingsHelper
{
    public static function getAiSettings(PDO $db, string $tCond, int $pageId): ?array
    {
        $st = $db->prepare("SELECT * FROM fb_ai_settings WHERE page_id = ? AND {$tCond} LIMIT 1");
        $st->execute([$pageId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function saveAiSettings(PDO $db, array $d, int $tenantId): void
    {
        $st = $db->prepare("INSERT INTO fb_ai_settings (tenant_id, page_id, mode, auto_order, delivery_inside, delivery_outside, schedule_enabled, schedule_start, schedule_end, persona, greeting, knowledge_base, model, training_mode, hero_product_ids, sales_playbook) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE mode = VALUES(mode), auto_order = VALUES(auto_order), delivery_inside = VALUES(delivery_inside), delivery_outside = VALUES(delivery_outside), schedule_enabled = VALUES(schedule_enabled), schedule_start = VALUES(schedule_start), schedule_end = VALUES(schedule_end), persona = VALUES(persona), greeting = VALUES(greeting), knowledge_base = VALUES(knowledge_base), model = VALUES(model), training_mode = VALUES(training_mode), hero_product_ids = VALUES(hero_product_ids), sales_playbook = VALUES(sales_playbook)");
        $st->execute([
            $tenantId, (int)$d['page_id'], $d['mode'] ?? 'off',
            isset($d['auto_order']) ? (int)$d['auto_order'] : 1, (int)($d['delivery_inside'] ?? 70), (int)($d['delivery_outside'] ?? 130),
            !empty($d['schedule_enabled']) ? 1 : 0, $d['schedule_start'] ?? '22:00', $d['schedule_end'] ?? '08:00',
            $d['persona'] ?? '', $d['greeting'] ?? '', $d['knowledge_base'] ?? '', $d['model'] ?? 'gemini-1.5-flash',
            $d['training_mode'] ?? 'hybrid', is_array($d['hero_product_ids'] ?? null) ? json_encode($d['hero_product_ids']) : ($d['hero_product_ids'] ?? null),
            $d['sales_playbook'] ?? ''
        ]);
    }

    public static function pauseAi(PDO $db, string $tCond, int $convId, int $hours = 1): void
    {
        $st = $db->prepare("UPDATE fb_conversations SET is_ai_paused = 1, ai_paused_until = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE id = ? AND {$tCond}");
        $st->execute([$hours, $convId]);
    }

    public static function isAiPaused(PDO $db, string $tCond, int $convId): bool
    {
        $st = $db->prepare("SELECT COUNT(*) FROM fb_conversations WHERE id = ? AND {$tCond} AND is_ai_paused = 1 AND (ai_paused_until IS NULL OR ai_paused_until >= NOW())");
        $st->execute([$convId]);
        return (int)$st->fetchColumn() > 0;
    }
}
