<?php
declare(strict_types=1);

/**
 * api_abandoned_carts.php - Admin RESTful Controller for Cart Recovery Desk
 * Handles metric requests, candidate retrieval, WhatsApp pitch compilation, and status updates.
 * 
 * Strict Line Limit: strictly < 160 lines (FAANG Modular Rule 3)
 * @version 1.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/abandoned_cart_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
AbandonedCartService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = AbandonedCartService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_carts':
            $status = trim((string)($payload['status'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = min(200, max(10, (int)($payload['limit'] ?? 50)));

            $carts = AbandonedCartService::getAbandonedCarts($pdo, $status, $search, $limit, $activeTenantId);

            foreach ($carts as &$c) {
                $rawPhone = preg_replace('/\D+/', '', (string)$c['customer_phone']);
                $waPhone = str_starts_with($rawPhone, '880') ? $rawPhone : (str_starts_with($rawPhone, '0') ? ('88' . $rawPhone) : ('880' . $rawPhone));
                $pitch = AbandonedCartService::buildRecoveryPitch($c);
                $c['wa_url'] = "https://wa.me/{$waPhone}?text=" . rawurlencode($pitch);
                $c['pitch_text'] = $pitch;
                $c['time_ago'] = timeAgo($c['updated_at']);
            }
            unset($c);

            echo json_encode(['success' => true, 'carts' => $carts], JSON_UNESCAPED_UNICODE);
            break;

        case 'update_status':
            $id = (int)($payload['id'] ?? 0);
            $newStatus = trim((string)($payload['status'] ?? ''));
            if ($id <= 0 || !in_array($newStatus, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড প্যারামিটার।']);
                break;
            }

            $ok = AbandonedCartService::updateStatus($pdo, $id, $newStatus, (int)$activeTenantId);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? "স্ট্যাটাস আপডেট হয়ে '{$newStatus}' হয়েছে।" : "আপডেট ব্যর্থ হয়েছে বা অননুমোদিত অ্যাকশন।"
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_pitch':
            $id = (int)($payload['id'] ?? 0);
            $tCond = AbandonedCartService::getTenantClause('', (int)$activeTenantId);
            $stmt = $pdo->prepare("SELECT * FROM `abandoned_checkouts` WHERE id = ? AND {$tCond} LIMIT 1");
            $stmt->execute([$id]);
            $cart = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cart) {
                echo json_encode(['success' => false, 'message' => 'কার্ট পাওয়া যায়নি বা অননুমোদিত।']);
                break;
            }

            $pitch = AbandonedCartService::buildRecoveryPitch($cart);
            echo json_encode(['success' => true, 'pitch' => $pitch], JSON_UNESCAPED_UNICODE);
            break;

        case 'convert_to_order':
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড কার্ট আইডি।']);
                break;
            }
            $adminName = $_SESSION['admin_user']['name'] ?? $_SESSION['admin_name'] ?? 'Admin';
            $adminId = isset($_SESSION['admin_user']['id']) ? (int)$_SESSION['admin_user']['id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null);
            $res = AbandonedCartService::convertToOrder($pdo, $id, (int)$activeTenantId, (string)$adminName, $adminId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট।']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()]);
}

function timeAgo(string $datetime): string
{
    $time = strtotime($datetime) ?: time();
    $diff = max(0, time() - $time);
    if ($diff < 60) return "এইমাত্র";
    if ($diff < 3600) return floor($diff / 60) . " মিনিট আগে";
    if ($diff < 86400) return floor($diff / 3600) . " ঘণ্টা আগে";
    return floor($diff / 86400) . " দিন আগে";
}
