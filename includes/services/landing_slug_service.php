<?php
declare(strict_types=1);

/**
 * LandingSlugService - Enterprise Landing Page Slug & Lifecycle Engine
 * Handles atomic slug renaming, disk migration, collision defense, and database reference syncing.
 * Strictly < 250 lines (FAANG modular architecture).
 * @version 2.0.0
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

class LandingSlugService
{
    public static function getLandingDirectory(): string
    {
        $dir = realpath(__DIR__ . '/../../landing');
        return ($dir && is_dir($dir)) ? (rtrim($dir, '/\\') . DIRECTORY_SEPARATOR) : (rtrim(__DIR__ . '/../../landing', '/\\') . DIRECTORY_SEPARATOR);
    }

    public static function sanitizeSlug(string $input): string
    {
        $slug = trim($input);
        if (str_ends_with(strtolower($slug), '.php')) $slug = substr($slug, 0, -4);
        $slug = strtolower($slug);
        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', $slug);
        $slug = preg_replace('/\-+/', '-', (string)$slug);
        return trim((string)$slug, '-');
    }

    public static function formatFilename(string $slugOrFilename): string
    {
        $clean = self::sanitizeSlug($slugOrFilename);
        return $clean !== '' ? ($clean . '.php') : '';
    }

    public static function buildPublicUrls(string $filename): array
    {
        $cleanSlug = self::sanitizeSlug($filename);
        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store';
        return [
            'filename'       => $cleanSlug . '.php',
            'clean_slug'     => $cleanSlug,
            'full_url'       => $base . '/landing/' . $cleanSlug . '.php',
            'clean_url'      => $base . '/landing/' . $cleanSlug,
            'relative_url'   => '/landing/' . $cleanSlug,
            'relative_file'  => '/landing/' . $cleanSlug . '.php',
        ];
    }

    public static function checkSlugAvailability(PDO $pdo, string $newSlug, ?string $currentFilename = null): array
    {
        $sanitized = self::sanitizeSlug($newSlug);
        if ($sanitized === '') return ['available' => false, 'message' => 'স্লাগ বা ফাইলের নাম খালি হতে পারবে না।', 'slug' => ''];

        $targetFilename = $sanitized . '.php';
        $currentSanitized = $currentFilename ? self::formatFilename($currentFilename) : null;
        if ($currentSanitized !== null && strtolower($targetFilename) === strtolower($currentSanitized)) {
            return ['available' => true, 'is_same' => true, 'slug' => $sanitized, 'filename' => $targetFilename];
        }

        // 1. Check disk collision
        $targetPath = self::getLandingDirectory() . $targetFilename;
        if (file_exists($targetPath)) {
            return ['available' => false, 'message' => "এই নামে ({$targetFilename}) ইতিমধ্যে একটি ল্যান্ডিং পেজ বিদ্যমান। অন্য একটি স্লাগ দিন।", 'slug' => $sanitized];
        }

        // 2. Check database collision in landing_pages
        try {
            $stmt = $pdo->prepare('SELECT id FROM landing_pages WHERE filename = ? LIMIT 1');
            $stmt->execute([$targetFilename]);
            if ($stmt->fetchColumn()) {
                return ['available' => false, 'message' => "ডাটাবেজে ({$targetFilename}) নামের একটি রেকর্ড বিদ্যমান। অনুগ্রহ করে অন্য নাম দিন।", 'slug' => $sanitized];
            }
        } catch (Throwable $e) {
            error_log('[LandingSlugService] DB check collision warning: ' . $e->getMessage());
        }

        return ['available' => true, 'is_same' => false, 'slug' => $sanitized, 'filename' => $targetFilename];
    }

    public static function migrateDatabaseReferences(PDO $pdo, string $oldFilename, string $newFilename, int $activeTenantId = 1): bool
    {
        $oldFile = basename($oldFilename); $newFile = basename($newFilename);
        if ($oldFile === '' || $newFile === '' || $oldFile === $newFile) return true;

        $inTx = $pdo->inTransaction();
        if (!$inTx) $pdo->beginTransaction();

        try {
            $tClause = $activeTenantId > 1 ? ' AND tenant_id = ' . (int)$activeTenantId : '';
            $pdo->prepare('UPDATE landing_pages SET filename = :new_file WHERE filename = :old_file' . $tClause)->execute(['new_file' => $newFile, 'old_file' => $oldFile]);
            $pdo->prepare('UPDATE landing_page_configs SET page_filename = :new_file WHERE page_filename = :old_file')->execute(['new_file' => $newFile, 'old_file' => $oldFile]);
            $pdo->prepare('UPDATE orders SET source_filename = :new_file WHERE source_filename = :old_file' . $tClause)->execute(['new_file' => $newFile, 'old_file' => $oldFile]);

            if (!$inTx && $pdo->inTransaction()) $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if (!$inTx && $pdo->inTransaction()) $pdo->rollBack();
            error_log('[LandingSlugService] DB migration failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function renameLandingPage(PDO $pdo, string $oldFilename, string $newSlugOrFilename, ?string $overrideContent = null, int $activeTenantId = 1): array
    {
        $oldFile = basename($oldFilename);
        $check = self::checkSlugAvailability($pdo, $newSlugOrFilename, $oldFile);
        if (!$check['available']) return ['success' => false, 'message' => $check['message'] ?? 'নির্বাচিত স্লাগটি গ্রহণযোগ্য নয়।'];

        $newFile = (string)$check['filename'];
        $landingDir = self::getLandingDirectory();
        $oldPath = $landingDir . $oldFile;
        $newPath = $landingDir . $newFile;

        if (!empty($check['is_same']) || $oldFile === $newFile) {
            if ($overrideContent !== null) file_put_contents($newPath, $overrideContent);
            return ['success' => true, 'renamed' => false, 'filename' => $newFile, 'urls' => self::buildPublicUrls($newFile), 'message' => 'ফাইলের নাম অপরিবর্তিত রয়েছে।'];
        }

        if (!file_exists($oldPath)) return ['success' => false, 'message' => "পুরাতন ফাইল ({$oldFile}) ডিস্কে খুঁজে পাওয়া যায়নি।"];

        $renamedOnDisk = false;
        if ($overrideContent !== null) {
            $writeRes = file_put_contents($newPath, $overrideContent);
            if ($writeRes !== false) { @unlink($oldPath); $renamedOnDisk = true; }
        } else {
            $renamedOnDisk = @rename($oldPath, $newPath);
        }

        if (!$renamedOnDisk) return ['success' => false, 'message' => 'সার্ভার ডিস্কে ফাইল রিনেম করা সম্ভব হয়নি। ফোল্ডার পারমিশন চেক করুন।'];

        $dbMigrated = self::migrateDatabaseReferences($pdo, $oldFile, $newFile, $activeTenantId);
        if (!$dbMigrated) {
            if (file_exists($newPath) && !file_exists($oldPath)) @rename($newPath, $oldPath);
            return ['success' => false, 'message' => 'ডাটাবেজে স্লাগ সিঙ্ক করতে সমস্যা হয়েছে। পরিবর্তন রোলব্যাক করা হয়েছে।'];
        }

        $urls = self::buildPublicUrls($newFile);
        return [
            'success'      => true,
            'renamed'      => true,
            'old_filename' => $oldFile,
            'filename'     => $newFile,
            'clean_slug'   => $check['slug'],
            'urls'         => $urls,
            'message'      => "সফলভাবে স্লাগ পরিবর্তন করা হয়েছে! নতুন লিংক: {$urls['relative_url']}",
        ];
    }
}
