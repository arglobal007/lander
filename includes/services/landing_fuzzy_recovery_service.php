<?php
declare(strict_types=1);

/**
 * LandingFuzzyRecoveryService - FAANG-Grade Intelligent Zero-404 Ad Shield
 * Prevents 404 drops on paid advertising campaigns by auto-recovering misspelled,
 * stale, or reformatted landing page slugs to the nearest active product page.
 * 
 * Line Limit: Strictly < 90 lines (FAANG Modular Rule 3)
 * @version 1.0.0 (SemVer 2.0.0)
 */
class LandingFuzzyRecoveryService
{
    /**
     * Resolve the best active recovery target for an unmatched landing slug.
     */
    public static function resolveFuzzyMatch(PDO $pdo, string $slug, int $activeHostTenantId): ?string
    {
        $landingDir = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH . '/landing' : dirname(__DIR__, 2) . '/landing';
        $tokens = preg_split('/[^a-zA-Z0-9]+/i', strtolower($slug));
        $tokens = array_filter($tokens, fn($t) => strlen($t) >= 4 && !in_array($t, ['page', 'shop', 'offer', 'landing', 'combo'], true));

        // 1. Keyword-based matching within current tenant's active landing pages
        if (!empty($tokens)) {
            foreach ($tokens as $token) {
                try {
                    $stmt = $pdo->prepare("SELECT filename FROM `landing_pages` 
                        WHERE (`tenant_id` = :tid OR :tid = 1) 
                          AND (`filename` LIKE :kw OR `title` LIKE :kw OR `slug` LIKE :kw) 
                          AND (`disable_tracking` = 0 OR `disable_tracking` IS NULL)
                        ORDER BY (`tenant_id` = :tid) DESC, id DESC LIMIT 1");
                    $stmt->execute(['tid' => $activeHostTenantId, 'kw' => '%' . $token . '%']);
                    $matched = $stmt->fetchColumn();
                    if ($matched && is_file($landingDir . '/' . $matched)) {
                        return '/landing/' . $matched;
                    }
                } catch (Throwable $_) {}
            }
        }

        // 2. Custom Domain Auto-Recovery: fallback to the store's primary active landing page
        if ($activeHostTenantId > 1) {
            try {
                $stmtTenant = $pdo->prepare("SELECT filename FROM `landing_pages` 
                    WHERE `tenant_id` = :tid 
                      AND (`disable_tracking` = 0 OR `disable_tracking` IS NULL)
                    ORDER BY id ASC LIMIT 1");
                $stmtTenant->execute(['tid' => $activeHostTenantId]);
                $fallback = $stmtTenant->fetchColumn();
                if ($fallback && is_file($landingDir . '/' . $fallback)) {
                    return '/landing/' . $fallback;
                }
            } catch (Throwable $_) {}
        }

        return null;
    }
}
