<?php
declare(strict_types=1);

/**
 * Marketing Portal JSON API Endpoint
 * Handles async CRUD for Ad Spend, UTM Links, and Metrics
 * Strictly < 200 lines (FAANG standard).
 */

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$user = marketing_current_user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$rawInput = file_get_contents('php://input');
$inputData = [];
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $inputData = $decoded;
    }
}
$data = array_merge($_POST, $inputData);
$action = (string)($data['action'] ?? $_GET['action'] ?? '');
$pdo = baby_katha_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($data['csrf_token'] ?? '');
    if (!marketing_verify_csrf($csrf)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'নিরাপত্তা টোকেন (CSRF) ত্রুটি। আবার চেষ্টা করুন।']);
        exit;
    }
}

$activeTenantId = (int)($user['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));

try {
    switch ($action) {
        case 'save_spend':
            $data['created_by'] = $user['name'] ?? 'Marketer';
            $data['tenant_id']  = $activeTenantId;
            $ok = MarketingPortalService::saveAdSpend($pdo, $data, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'বিজ্ঞাপন খরচ সফলভাবে সংরক্ষিত হয়েছে' : 'সংরক্ষণ ব্যর্থ হয়েছে']);
            break;

        case 'delete_spend':
            $id = (int)($data['id'] ?? 0);
            $ok = MarketingPortalService::deleteAdSpend($pdo, $id, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'খরচ মুছে ফেলা হয়েছে' : 'মুছতে ব্যর্থ হয়েছে বা অননুমোদিত']);
            break;

        case 'save_utm':
            $data['created_by'] = $user['name'] ?? 'Marketer';
            $data['tenant_id']  = $activeTenantId;
            $ok = MarketingPortalService::saveUtmLink($pdo, $data, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'UTM ক্যাম্পেইন সফলভাবে তৈরি হয়েছে' : 'তৈরি ব্যর্থ হয়েছে']);
            break;

        case 'delete_utm':
            $id = (int)($data['id'] ?? 0);
            $ok = MarketingPortalService::deleteUtmLink($pdo, $id, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'লিঙ্ক মুছে ফেলা হয়েছে' : 'মুছতে ব্যর্থ হয়েছে বা অননুমোদিত']);
            break;

        case 'save_affiliate':
            $data['tenant_id'] = $activeTenantId;
            $ok = MarketingPortalService::saveAffiliate($pdo, $data, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'পার্টনার সংরক্ষিত হয়েছে' : 'সংরক্ষণ ব্যর্থ হয়েছে']);
            break;

        case 'get_metrics':
            $from = (string)($data['from'] ?? date('Y-m-d', strtotime('-30 days')));
            $to = (string)($data['to'] ?? date('Y-m-d'));
            $metrics = MarketingPortalService::getDashboardMetrics($pdo, $from, $to, $activeTenantId);
            echo json_encode(['success' => true, 'data' => $metrics]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজানা অ্যাকশন (Invalid Action)']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
