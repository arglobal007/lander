<?php
declare(strict_types=1);

/**
 * Landing Page Editor Business Service
 * Handles data fetching, file path resolution, and default funnel templates
 * Strictly Rule 3 Compliant (< 155 lines safe buffer)
 *
 * @package Khajurabazar
 * @version 3.378.0
 */

require_once __DIR__ . '/landing_page_template_helper.php';

class LandingPageEditorService
{
    private ?PDO $pdo;
    private string $landingDir;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?: (function_exists('baby_katha_db') ? baby_katha_db() : null);
        $this->landingDir = realpath(__DIR__ . '/../../../landing') ?: (__DIR__ . '/../../../landing');
    }

    /**
     * Resolves edit or create context based on GET parameters
     */
    public function resolveEditorContext(array $getParams, int $activeTenantId = 1): array
    {
        $modeParam = baby_katha_array_string($getParams, 'mode');
        $mode = in_array($modeParam, ['create', 'edit'], true) ? $modeParam : 'create';
        $pageTitle = $mode === 'edit' ? 'Edit Landing Page' : 'Create New Landing Page';
        $fileName = '';
        $fileContent = '';
        $pageStructureJson = '';

        if ($mode === 'edit') {
            $pageParam = baby_katha_array_string($getParams, 'page');
            if ($pageParam === '') baby_katha_redirect('admin/landing_pages.php');

            $candidate = basename($pageParam);
            $filePath = rtrim($this->landingDir, '/\\') . '/' . $candidate;
            if (!is_file($filePath) || !is_readable($filePath)) baby_katha_redirect('admin/landing_pages.php');

            if ($activeTenantId > 1 && function_exists('lander_can_manage_page')) {
                if (!lander_can_manage_page($this->pdo, $candidate, $activeTenantId)) baby_katha_redirect('admin/landing_pages.php');
            }

            $fileName = $candidate;
            $fileContent = (string)file_get_contents($filePath);
            $pageTitle = 'Edit Landing Page: ' . htmlspecialchars($fileName);
        } else {
            $suggestedTitle = trim((string)($getParams['title'] ?? ''));
            if ($suggestedTitle !== '') {
                $pageTitle = 'Create Funnel: ' . htmlspecialchars($suggestedTitle);
                $rawSlug = trim((string)preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($suggestedTitle)), '-');
                $fileName = ($rawSlug !== '' ? $rawSlug : 'product-funnel-' . date('md-His')) . '.php';
            }
        }

        $profiles = $this->fetchProfilesAndMeta($fileName, $activeTenantId);
        if ($pageStructureJson === '' && !empty($profiles['landing_meta']['page_structure'])) {
            $pageStructureJson = (string)$profiles['landing_meta']['page_structure'];
        }

        if ($mode === 'create' && empty($fileContent)) {
            $fileContent = $this->getDefaultBoilerplateTemplate($getParams['title'] ?? '');
        }

        return [
            'mode' => $mode, 'page_title' => $pageTitle, 'file_name' => $fileName,
            'file_content' => $fileContent, 'page_structure_json' => $pageStructureJson,
            'initial_structure_for_js' => $this->parseStructureForJs($pageStructureJson),
            'checkout_profiles' => $profiles['checkout_profiles'], 'tracking_profiles' => $profiles['tracking_profiles'],
            'assigned_checkout_profile_id' => $profiles['assigned_checkout_profile_id'],
            'assigned_tracking_profile_id' => $profiles['assigned_tracking_profile_id'],
            'landing_meta' => $profiles['landing_meta'],
        ];
    }

    /**
     * Fetches checkout profiles, tracking profiles and assigned configurations
     */
    public function fetchProfilesAndMeta(string $fileName, int $activeTenantId = 1): array
    {
        $checkoutProfiles = []; $trackingProfiles = [];
        $assignedCheckoutProfileId = 0; $assignedTrackingProfileId = 0;
        $landingPageMeta = null;

        if ($this->pdo) {
            try {
                if ($activeTenantId > 1) {
                    $cpStmt = $this->pdo->prepare("SELECT id, profile_name FROM checkout_profiles WHERE tenant_id = ? OR tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0 ORDER BY (tenant_id = ?) DESC, profile_name ASC");
                    $cpStmt->execute([$activeTenantId, $activeTenantId]);
                    $checkoutProfiles = $cpStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

                    $tpStmt = $this->pdo->prepare("SELECT id, profile_name FROM tracking_profiles WHERE tenant_id = ? OR tenant_id IS NULL OR tenant_id = 0 ORDER BY (tenant_id = ?) DESC, profile_name ASC");
                    $tpStmt->execute([$activeTenantId, $activeTenantId]);
                    $trackingProfiles = $tpStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } else {
                    $checkoutProfiles = $this->pdo->query("SELECT id, profile_name FROM checkout_profiles ORDER BY profile_name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    $trackingProfiles = $this->pdo->query("SELECT id, profile_name FROM tracking_profiles ORDER BY profile_name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                }

                if ($fileName !== '') {
                    $cpStmt = $this->pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1");
                    $cpStmt->execute([$fileName]);
                    $assignedCheckoutProfileId = (int)($cpStmt->fetchColumn() ?: 0);

                    if (function_exists('baby_katha_fetch_landing_page')) {
                        $landingPageMeta = baby_katha_fetch_landing_page($this->pdo, $fileName, $activeTenantId);
                        $assignedTrackingProfileId = (int)($landingPageMeta['tracking_profile_id'] ?? 0);
                    }
                }
            } catch (Throwable $e) { $landingPageMeta = null; }
        }

        return [
            'checkout_profiles' => $checkoutProfiles, 'tracking_profiles' => $trackingProfiles,
            'assigned_checkout_profile_id' => $assignedCheckoutProfileId,
            'assigned_tracking_profile_id' => $assignedTrackingProfileId,
            'landing_meta' => $landingPageMeta,
        ];
    }

    /**
     * Safely decodes page structure JSON for JavaScript initialization
     */
    public function parseStructureForJs(string $json): string
    {
        $structure = [];
        if ($json !== '') {
            $decoded = json_decode($json, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) $structure = $decoded;
        }
        $encoded = json_encode($structure, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return ($encoded !== false) ? $encoded : '[]';
    }

    /**
     * Delegates to LandingPageTemplateHelper
     */
    public function getDefaultBoilerplateTemplate(string $suggestedTitle = ''): string
    {
        return LandingPageTemplateHelper::getDefaultBoilerplateTemplate($suggestedTitle);
    }
}
