<?php
declare(strict_types=1);

/**
 * KhajuraBazar B2B Wholesale & Dropshipping Tenant API Controller
 * Provides 1-click product import, tier price quoting, and catalog browsing
 * 
 * Strict Line Limit: < 150 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/b2b_wholesale_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();
$tenantId = !empty($_REQUEST['tenant_id']) ? (int)$_REQUEST['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'get_catalog':
            $search = trim((string)($_GET['q'] ?? ''));
            $category = trim((string)($_GET['cat'] ?? 'all'));
            $items = B2BWholesaleService::getCatalog($pdo, $search, $category, $tenantId);
            echo json_encode(['success' => true, 'catalog' => $items, 'total' => count($items)]);
            break;

        case 'get_stats':
            $stats = B2BWholesaleService::getStats($pdo, $tenantId);
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'get_imported':
            $limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));
            $imported = B2BWholesaleService::getImportedProducts($pdo, $tenantId, $limit);
            echo json_encode(['success' => true, 'imported_products' => $imported]);
            break;

        case 'import_product':
            $b2bId = (int)($_POST['b2b_id'] ?? 0);
            $customPrice = isset($_POST['price']) ? (float)$_POST['price'] : null;
            if ($b2bId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid B2B product ID']);
                exit;
            }
            $ok = B2BWholesaleService::pushToTenant($pdo, $b2bId, $tenantId, $customPrice);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'পণ্যটি আপনার স্টোরে ১-ক্লিকে যুক্ত করা হয়েছে!' : 'প্রোডাক্ট যুক্ত করতে ব্যর্থ হয়েছে।'
            ]);
            break;

        case 'unimport_product':
            $b2bId = (int)($_POST['b2b_id'] ?? 0);
            if ($b2bId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid B2B product ID']);
                exit;
            }
            $ok = B2BWholesaleService::unimportProduct($pdo, $b2bId, $tenantId);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'পণ্যটি আপনার স্টোর থেকে সফলভাবে সরানো হয়েছে।' : 'পণ্যটি সরাতে ব্যর্থ হয়েছে।'
            ]);
            break;

        case 'calculate_tiered':
            $b2bId = (int)($_GET['b2b_id'] ?? ($_POST['b2b_id'] ?? 0));
            $quantity = max(1, (int)($_GET['quantity'] ?? ($_POST['quantity'] ?? 1)));
            if ($b2bId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid B2B product ID']);
                exit;
            }
            $calc = B2BWholesaleService::calculateTieredPrice($pdo, $b2bId, $quantity);
            echo json_encode(['success' => true, 'pricing' => $calc]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
