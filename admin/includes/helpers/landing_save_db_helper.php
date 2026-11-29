<?php
declare(strict_types=1);

/**
 * Landing Page Database Sync Helper
 * Extracted from admin/ajax_save_landing_page.php (Rule 3 Modularization).
 */
class LandingSaveDbHelper
{
    public static function sync_landing_page_meta(
        PDO $pdo,
        string $fileName,
        int $activeTenantId,
        bool $shouldPersistStructure,
        string $pageStructureJson,
        array $postData
    ): ?string {
        $structureSaveWarning = null;
        try {
            baby_katha_fetch_landing_page($pdo, $fileName, $activeTenantId);

            if ($shouldPersistStructure) {
                $stmt = $pdo->prepare('UPDATE landing_pages SET page_structure = :structure WHERE filename = :filename AND (tenant_id = :tenant_id OR :tenant_id = 1) LIMIT 1');
                $stmt->execute([
                    'structure' => $pageStructureJson,
                    'filename'  => $fileName,
                    'tenant_id' => $activeTenantId,
                ]);
            }

            if (array_key_exists('checkout_profile_id', $postData)) {
                $cpRaw = $postData['checkout_profile_id'];
                $cpId = (is_numeric($cpRaw) && (int)$cpRaw > 0) ? (int)$cpRaw : null;
                $cpStmt = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id)
                                         VALUES (?, ?)
                                         ON DUPLICATE KEY UPDATE checkout_profile_id = VALUES(checkout_profile_id)");
                $cpStmt->execute([$fileName, $cpId]);
            }

            if (array_key_exists('tracking_profile_id', $postData)) {
                $tpRaw = $postData['tracking_profile_id'];
                $tpId = (is_numeric($tpRaw) && (int)$tpRaw > 0) ? (int)$tpRaw : null;
                $csvId = $tpId !== null ? (string)$tpId : null;
                $baseNoExt = (string)preg_replace('/\.php$/i', '', $fileName);
                $baseWithPhp = $baseNoExt . '.php';
                $tpStmt = $pdo->prepare('UPDATE landing_pages SET tracking_profile_id = ?, tracking_profile_ids = ? WHERE (filename = ? OR filename = ?) AND (tenant_id = ? OR ? = 1)');
                $tpStmt->execute([$tpId, $csvId, $baseWithPhp, $baseNoExt, $activeTenantId, $activeTenantId]);
            }
        } catch (Throwable $dbException) {
            if ($shouldPersistStructure) {
                $structureSaveWarning = 'Visual layout metadata could not be saved to the database.';
            }
        }

        return $structureSaveWarning;
    }
}
