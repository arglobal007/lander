<?php
declare(strict_types=1);

/**
 * KhajuraBazar In-Chat Checkout API Controller
 * Provides product card dispatching and zero-latency in-chat order creation
 * 
 * Strict Line Limit: < 180 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/inbox_checkout_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'search_products':
            $q = (string)($_GET['q'] ?? '');
            $products = InboxCheckoutService::searchProducts($pdo, $tenantId, $q, 8);
            echo json_encode(['success' => true, 'products' => $products]);
            break;

        case 'send_product_card':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $productId = (int)($_POST['product_id'] ?? 0);
            if ($convId <= 0 || $productId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid conversation or product']);
                exit;
            }

            $pCond = InboxService::getTenantClause('', $tenantId);
            $pStmt = $pdo->prepare("SELECT id, name, price, image_url, sku FROM `products` WHERE `id` = ? AND {$pCond} AND `deleted_at` IS NULL LIMIT 1");
            $pStmt->execute([$productId]);
            $prod = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!$prod) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                exit;
            }

            $cardMeta = [
                'type'           => 'card',
                'product_id'     => (int)$prod['id'],
                'product_name'   => (string)$prod['name'],
                'price'          => (float)$prod['price'],
                'original_price' => (float)$prod['price'],
                'image_url'      => (string)($prod['image_url'] ?? ''),
                'code'           => (string)($prod['sku'] ?? 'P-' . $prod['id']),
            ];

            $msgText = "👗 {$prod['name']} — বর্তমান অফার মূল্য ৳{$prod['price']} (কোড: {$cardMeta['code']})";
            $msgId = InboxService::sendMessage($pdo, $tenantId, $convId, 'agent', $msgText, $cardMeta);

            echo json_encode(['success' => true, 'message_id' => $msgId, 'card' => $cardMeta]);
            break;

        case 'place_order':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if ($convId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid conversation']);
                exit;
            }

            $res = InboxCheckoutService::createOrder($pdo, $tenantId, $convId, $_POST);
            echo json_encode($res);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
