<?php
declare(strict_types=1);

/**
 * api_meta_token.php - Dedicated AJAX Dispatcher for Meta Token Lifecycle & Diagnostics
 * Strictly < 95 lines (FAANG Modular Controller Pattern - Global Rule 3).
 * Multi-Tenant Isolated per active store session.
 * 
 * @version 2.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/services/meta_token_service.php';

$pdo = baby_katha_db();
$action = (string)($_GET['action'] ?? $_POST['action'] ?? 'get_status');
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'get_status':
            $activeToken = MetaTokenService::getActiveToken($pdo, $activeTenantId);
            $hasToken = !empty($activeToken);
            $masked = $hasToken ? (substr($activeToken, 0, 10) . '...' . substr($activeToken, -6)) : '';
            $inspection = $hasToken ? MetaTokenService::inspectToken($activeToken) : null;

            echo json_encode([
                'ok' => true,
                'success' => true,
                'has_token' => $hasToken,
                'masked_token' => $masked,
                'inspection' => $inspection,
                'tenant_id' => $activeTenantId
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'test_token':
            $token = trim((string)($_POST['token'] ?? ''));
            if (empty($token)) {
                echo json_encode(['ok' => false, 'success' => false, 'error' => 'টোকেন প্রদান করুন।']);
                break;
            }
            $res = MetaTokenService::inspectToken($token);
            $res['success'] = !empty($res['ok']);
            echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        case 'save_token':
            $token = trim((string)($_POST['token'] ?? ''));
            if (empty($token)) {
                echo json_encode(['ok' => false, 'success' => false, 'error' => 'টোকেন খালি হতে পারে না।']);
                break;
            }

            // Real-time verification with Meta Graph API before saving
            $inspection = MetaTokenService::inspectToken($token);
            if (!$inspection['ok']) {
                echo json_encode([
                    'ok' => false,
                    'success' => false,
                    'error' => 'টোকেনটি অবৈধ বা মেটার সার্ভার এটি প্রত্যাখ্যান করেছে: ' . ($inspection['error'] ?? '')
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                break;
            }

            $saved = MetaTokenService::saveToken($pdo, $token, $activeTenantId);
            if (!$saved) {
                echo json_encode(['ok' => false, 'success' => false, 'error' => 'ডাটাবেজে টোকেন সংরক্ষণ ব্যর্থ হয়েছে।']);
                break;
            }

            echo json_encode([
                'ok' => true,
                'success' => true,
                'message' => 'মেটা অ্যাক্সেস টোকেন সফলভাবে সংরক্ষিত ও কার্যকর হয়েছে!',
                'inspection' => $inspection,
                'tenant_id' => $activeTenantId
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['ok' => false, 'success' => false, 'error' => 'অজ্ঞাত অ্যাকশন (' . htmlspecialchars($action) . ')']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'success' => false, 'error' => 'সার্ভার এরর: ' . $e->getMessage()]);
}
