<?php
declare(strict_types=1);
/** AI agent schedule: global (page_id=0) + per-Page override.
 * Default tenant 2: schedule 23:20-07:20 Asia/Dhaka (employee off time).
 * mode: schedule | always_on | always_off. Admin edits in Agent Desk. */
class AiScheduleService
{
    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS fb_ai_schedule (
            tenant_id INT NOT NULL, page_id INT NOT NULL DEFAULT 0,
            mode VARCHAR(16) NOT NULL DEFAULT 'schedule',
            start_time VARCHAR(5) NOT NULL DEFAULT '23:20',
            end_time VARCHAR(5) NOT NULL DEFAULT '07:20',
            timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Dhaka',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (tenant_id, page_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->prepare("INSERT IGNORE INTO fb_ai_schedule (tenant_id,page_id,mode,start_time,end_time,timezone)
            VALUES (2,0,'schedule','23:20','07:20','Asia/Dhaka')")->execute();
    }
    public static function get(PDO $db, int $tenantId, int $pageId = 0): array
    {
        self::ensureSchema($db);
        $s = $db->prepare("SELECT * FROM fb_ai_schedule WHERE tenant_id=? AND page_id IN (?,0) ORDER BY page_id DESC LIMIT 1");
        $s->execute([$tenantId, $pageId]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: ['mode'=>'schedule','start_time'=>'23:20','end_time'=>'07:20','timezone'=>'Asia/Dhaka','page_id'=>0];
    }
    public static function save(PDO $db, int $tenantId, int $pageId, string $mode, string $start, string $end): bool
    {
        self::ensureSchema($db);
        if (!in_array($mode, ['schedule','always_on','always_off'], true)) return false;
        foreach ([$start,$end] as $t) if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) return false;
        $db->prepare("INSERT INTO fb_ai_schedule (tenant_id,page_id,mode,start_time,end_time,timezone)
            VALUES (?,?,?,?,?,'Asia/Dhaka') ON DUPLICATE KEY UPDATE mode=VALUES(mode),start_time=VALUES(start_time),end_time=VALUES(end_time)")
            ->execute([$tenantId,$pageId,$mode,$start,$end]);
        return true;
    }
    public static function inWindow(string $start, string $end, ?DateTimeImmutable $now = null): bool
    {
        $now = $now ?: new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
        $cur = $now->format('H:i');
        if ($start === $end) return true;
        return $start < $end ? ($cur >= $start && $cur < $end) : ($cur >= $start || $cur < $end);
    }
    /** Schedule gate only (manual toggles handled by caller). */
    public static function isActive(PDO $db, int $tenantId, int $pageId): bool
    {
        try { $r = self::get($db, $tenantId, $pageId); } catch (Throwable $e) { return true; }
        if ($r['mode'] === 'always_on') return true;
        if ($r['mode'] === 'always_off') return false;
        return self::inWindow((string)$r['start_time'], (string)$r['end_time']);
    }
    public static function isAlwaysOff(PDO $db, int $tenantId, int $pageId): bool
    {
        try { return self::get($db,$tenantId,$pageId)['mode'] === 'always_off'; } catch (Throwable $e) { return false; }
    }
}
