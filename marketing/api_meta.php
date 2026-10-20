<?php
declare(strict_types=1);

/**
 * Meta Marketing API Router
 * Handles real-time Ad Accounts, Campaigns, and 1-Click Post Boost executions.
 * Strictly < 190 lines (FAANG standard).
 */

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/meta_marketing_service.php';
require_once __DIR__ . '/../includes/services/meta_billing_service.php';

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

$mutationActions = ['toggle_campaign', 'launch_boost', 'save_card', 'delete_card', 'update_threshold'];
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
            $res = MetaMarketingService::getAdAccounts();
            echo json_encode($res);
            break;

        case 'get_campaigns':
            $actId = trim((string)($data['ad_account_id'] ?? ''));
            if ($actId === '') {
                echo json_encode(['ok' => false, 'error' => 'Ad Account ID required']);
                break;
            }
            $res = MetaMarketingService::getCampaigns($actId);
            echo json_encode($res);
            break;

        case 'toggle_campaign':
            $campId = trim((string)($data['campaign_id'] ?? ''));
            $status = trim((string)($data['status'] ?? 'PAUSED'));
            if ($campId === '') {
                echo json_encode(['ok' => false, 'error' => 'Campaign ID required']);
                break;
            }
            $res = MetaMarketingService::toggleCampaignStatus($campId, $status);
            echo json_encode($res);
            break;

        case 'get_page_posts':
            $pageId = trim((string)($data['page_id'] ?? ''));
            if ($pageId === '') {
                echo json_encode(['ok' => false, 'error' => 'Page ID required']);
                break;
            }
            $pdo = baby_katha_db();
            $pageToken = null;
            try {
                $st = $pdo->prepare("SELECT access_token FROM fb_pages WHERE page_id = ? LIMIT 1");
                $st->execute([$pageId]);
                $pageToken = $st->fetchColumn() ?: null;
            } catch (Throwable $e) {}

            $res = MetaMarketingService::getPagePosts($pageId, $pageToken);
            echo json_encode($res);
            break;

        case 'launch_boost':
            $required = ['adAccountId', 'pageId', 'postId', 'budgetAmount'];
            foreach ($required as $reqKey) {
                if (empty($data[$reqKey])) {
                    echo json_encode(['ok' => false, 'error' => "Missing required field: $reqKey"]);
                    exit;
                }
            }
            $res = MetaMarketingService::executeDirectBoost($data);
            echo json_encode($res);
            break;

        case 'save_card':
            $pdo = baby_katha_db();
            $ok = MetaBillingService::saveCard($pdo, $data);
            echo json_encode(['ok' => $ok, 'message' => $ok ? 'পেমেন্ট কার্ড সফলভাবে সেভ হয়েছে' : 'কার্ড সেভ করতে সমস্যা হয়েছে']);
            break;

        case 'delete_card':
            $pdo = baby_katha_db();
            $cardId = (int)($data['card_id'] ?? 0);
            $ok = MetaBillingService::deleteCard($pdo, $cardId);
            echo json_encode(['ok' => $ok, 'message' => $ok ? 'কার্ড মুছে ফেলা হয়েছে' : 'মুছতে ব্যর্থ হয়েছে']);
            break;

        case 'update_threshold':
            $pdo = baby_katha_db();
            $actId = trim((string)($data['ad_account_id'] ?? ''));
            $th = (float)($data['threshold_amount'] ?? 25.0);
            $cycle = trim((string)($data['next_bill_date'] ?? 'Monthly Cycle'));
            $ok = MetaBillingService::updateThreshold($pdo, $actId, $th, $cycle);
            echo json_encode(['ok' => $ok, 'message' => $ok ? 'থ্রেশহোল্ড আপডেট হয়েছে' : 'আপডেট ব্যর্থ হয়েছে']);
            break;

        default:
            echo json_encode(['ok' => false, 'error' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server exception: ' . $e->getMessage()]);
}
