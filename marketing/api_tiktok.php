<?php
declare(strict_types=1);

/**
 * TikTok Marketing API Router
 * Handles TikTok Boost campaigns, 1-Click Launch, and Ad Spend Ledger logs.
 * Strictly < 120 lines (FAANG standard).
 */

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tiktok_marketing_service.php';

$user = marketing_current_user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$rawInput = file_get_contents('php://input');
$inputData = !empty($rawInput) ? json_decode($rawInput, true) : [];
$data = array_merge($_REQUEST, is_array($inputData) ? $inputData : []);
$action = (string)($data['action'] ?? '');

$mutationActions = ['toggle_campaign', 'launch_boost', 'save_account_settings'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, $mutationActions, true)) {
    $csrf = (string)($data['csrf_token'] ?? '');
    if (!marketing_verify_csrf($csrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF security token mismatch']);
        exit;
    }
}

try {
    switch ($action) {
        case 'get_ad_accounts':
            $res = TikTokMarketingService::getAdAccounts();
            echo json_encode($res);
            break;

        case 'save_account_settings':
            $res = TikTokMarketingService::saveAccountSettings($data);
            echo json_encode($res);
            break;

        case 'get_campaigns':
            $res = TikTokMarketingService::getCampaigns();
            $summary = TikTokMarketingService::getSpendSummary();
            $res['spend_summary'] = $summary;
            echo json_encode($res);
            break;

        case 'toggle_campaign':
            $status = trim((string)($data['status'] ?? 'PAUSED'));
            $res = TikTokMarketingService::toggleCampaignStatus($status);
            echo json_encode($res);
            break;

        case 'launch_boost':
            $res = TikTokMarketingService::executeDirectBoost($data);
            echo json_encode($res);
            break;

        default:
            echo json_encode(['ok' => false, 'error' => 'Invalid action: ' . htmlspecialchars($action)]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
