<?php
declare(strict_types=1);

/**
 * ajax_lead_recovery.php - Employee AJAX Controller for Dropped Lead Recovery
 * Supports live listing, 1-click status update, and 1-click conversion into confirmed orders.
 * Strictly Rule 3 Compliant (< 120 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_employee();

$emp = baby_katha_current_employee() ?? [];
$employeeId = (int)($emp['id'] ?? 0);
$employeeName = trim((string)($emp['name'] ?? 'Employee'));

if ($employeeId <= 0) {
    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। অনুগ্রহ করে লগইন করুন।']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'list'));
$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_lead_recovery_service.php';
$service = new EmployeeLeadRecoveryService($pdo, $employeeId);

try {
    switch ($action) {
        case 'list':
            $status = trim((string)($payload['status'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = min(500, max(10, (int)($payload['limit'] ?? 100)));

            $carts = $service->getAbandonedCarts($status, $search, $limit);
            $counts = $service->getCounts();

            echo json_encode([
                'success' => true,
                'carts' => $carts,
                'counts' => $counts
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'mark_contacted':
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড লিড আইডি।']);
                break;
            }
            $ok = $service->markContacted($id);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'কাস্টমারের সাথে যোগাযোগের স্ট্যাটাস সংরক্ষিত হয়েছে।' : 'স্ট্যাটাস আপডেট ব্যর্থ হয়েছে।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'log_outcome':
            $id = (int)($payload['id'] ?? 0);
            $outcome = trim((string)($payload['outcome'] ?? ''));
            if ($id <= 0 || $outcome === '') {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড রিকোয়েস্ট।']);
                break;
            }
            $ok = $service->logOutcome($id, $outcome);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'কল আউটকাম সংরক্ষিত হয়েছে!' : 'আপডেট ব্যর্থ হয়েছে বা লিড অনুমোদিত নয়।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'convert':
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড লিড আইডি।']);
                break;
            }
            $res = $service->convertToOrder($id, $employeeName);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজানা কমান্ড।']);
            break;
    }
} catch (Throwable $e) {
    error_log('[ajax_lead_recovery] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
