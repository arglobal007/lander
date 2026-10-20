<?php
declare(strict_types=1);

/**
 * api_reviews.php - Admin Customer Reviews & NPS RESTful Controller
 * Multi-Tenant, Review Moderation, NPS Statistics & Invite Generator.
 * Strict Line Limit: < 150 lines (Global Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/review_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
ReviewService::ensureSchema($pdo);

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'stats':
            $stats = ReviewService::getStats($pdo, $tenantId);
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'list':
            $filters = [
                'status' => trim((string)($_GET['status'] ?? '')),
                'rating' => !empty($_GET['rating']) ? (int)$_GET['rating'] : null,
                'search' => trim((string)($_GET['search'] ?? ''))
            ];
            $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 50;
            $reviews = ReviewService::getReviews($pdo, $tenantId, $filters, $limit);
            echo json_encode(['success' => true, 'reviews' => $reviews]);
            break;

        case 'toggle_status':
            $reviewId = (int)($_POST['id'] ?? 0);
            $newStatus = trim((string)($_POST['status'] ?? 'published'));
            if (!in_array($newStatus, ['published', 'pending', 'hidden'], true)) {
                throw new InvalidArgumentException('অকার্যকর স্ট্যাটাস।');
            }

            $ok = ReviewService::updateStatus($pdo, $tenantId, $reviewId, $newStatus);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'স্ট্যাটাস আপডেট হয়েছে।' : 'আপডেট ব্যর্থ হয়েছে।']);
            break;

        case 'delete':
            $reviewId = (int)($_POST['id'] ?? 0);
            $ok = ReviewService::deleteReview($pdo, $tenantId, $reviewId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'রিভিউ মুছে ফেলা হয়েছে।' : 'মুছে ফেলা ব্যর্থ হয়েছে।']);
            break;

        case 'generate_invite':
            $orderId = (int)($_POST['order_id'] ?? 0);
            $orderNumber = trim((string)($_POST['order_number'] ?? ''));
            $customerName = trim((string)($_POST['customer_name'] ?? 'ক্রেতা'));
            $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
            $productName = trim((string)($_POST['product_name'] ?? 'পণ্য'));

            if ($orderId <= 0 || empty($customerPhone)) {
                throw new InvalidArgumentException('অর্ডার আইডি ও মোবাইল নম্বর প্রয়োজন।');
            }

            $token = ReviewService::generateToken($pdo, $tenantId, $orderId, $orderNumber, $customerName, $customerPhone, $productName);
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $domain = "{$protocol}://" . ($_SERVER['HTTP_HOST'] ?? 'khajurabazar.store');

            if ($tenantId > 1) {
                try {
                    $st = $pdo->prepare("SELECT custom_domain, subdomain FROM `tenants` WHERE id = ? LIMIT 1");
                    $st->execute([$tenantId]);
                    $tRow = $st->fetch(PDO::FETCH_ASSOC);
                    if ($tRow && !empty($tRow['custom_domain'])) {
                        $domain = 'https://' . $tRow['custom_domain'];
                    } elseif ($tRow && !empty($tRow['subdomain']) && $tRow['subdomain'] !== 'main') {
                        $domain = 'https://' . $tRow['subdomain'] . '.khajurabazar.store';
                    }
                } catch (Throwable $e) {}
            }

            $reviewUrl = "{$domain}/review.php?token={$token}";
            $message = ReviewService::generateWhatsAppInviteMessage($customerName, $orderNumber, $reviewUrl, $tenantId);

            echo json_encode([
                'success' => true,
                'token' => $token,
                'review_url' => $reviewUrl,
                'message' => $message
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজানা কমান্ড।']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
