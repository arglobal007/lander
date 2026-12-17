<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Entry API (Single & Bulk Dispatch)
 * Strictly < 255 lines. Complies with 200-300 lines limit (Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/order_parser_service.php';
require_once __DIR__ . '/../includes/services/branch_service.php';
require_once __DIR__ . '/../includes/helpers/bd_locations_helper.php';

$empUser = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if (!$adminUser && !$empUser) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $adminUser = baby_katha_try_cli_api_auth();
    if ($adminUser === null) {
        baby_katha_require_admin();
    }
}

header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));
$pdo = baby_katha_db();
$actorName = trim((string)($adminUser['name'] ?? $empUser['name'] ?? 'Staff'));
$activeTenantId = (int)($empUser['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));

try {
    switch ($action) {
        case 'parse_single':
            $text = trim((string)($payload['text'] ?? ''));
            if ($text === '') throw new RuntimeException('পার্স করার জন্য টেক্সট দিন।');
            $parsed = OrderParserService::parseSingleBlock($text);
            $parsed['was_swapped'] = false;
            echo json_encode(['success' => true, 'parsed' => $parsed], JSON_UNESCAPED_UNICODE);
            break;

        case 'parse_bulk':
            $text = trim((string)($payload['text'] ?? ''));
            if ($text === '') throw new RuntimeException('বাল্ক টেক্সট প্রদান করুন।');
            $blocks = OrderParserService::splitPasteRecords($text);
            $rows = [];
            $readyCount = 0; $warningCount = 0; $problemCount = 0;

            foreach ($blocks as $idx => $block) {
                $p = OrderParserService::parseSingleBlock($block);
                $health = 'ready';
                if (!$p['is_valid'] || empty($p['customer_phone'])) {
                    $health = 'problem'; $problemCount++;
                } elseif ($p['confidence'] < 70 || (float)$p['amount'] <= 0) {
                    $health = 'warning'; $warningCount++;
                } else {
                    $readyCount++;
                }

                $empName = '';
                if (preg_match('/(?:empoloy|employee|emp|staff|agent|operator|caller|কর্মী|স্টাফ|অপারেটর)\s*[:=,\s-]\s*([^\n\r,|]+)/iu', $block, $em)) {
                    $empName = trim($em[1]);
                }

                $rows[] = [
                    'id' => $idx + 1, 'customer_name' => $p['customer_name'], 'customer_phone' => $p['customer_phone'],
                    'shipping_address' => $p['shipping_address'], 'district' => $p['district'], 'thana' => $p['thana'],
                    'amount' => (float)$p['amount'], 'product_name' => $p['product_name'] ?? '', 'employee_name' => $empName,
                    'note' => $p['note'], 'health' => $health, 'issues' => $p['issues'], 'raw_text' => $block,
                ];
            }
            echo json_encode(['success' => true, 'total' => count($rows), 'stats' => ['total' => count($rows), 'ready' => $readyCount, 'warnings' => $warningCount, 'problems' => $problemCount], 'rows' => $rows], JSON_UNESCAPED_UNICODE);
            break;

        case 'push_bulk_raw':
            require_once __DIR__ . '/includes/services/courier/courier_bulk_raw_dispatcher.php';
            $res = CourierBulkRawDispatcher::dispatch($pdo, (array)($payload ?? []), $activeTenantId, $actorName, $empUser);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'pathao_cities':
            $res = PathaoCourier::get_cities();
            echo json_encode(['success' => true, 'cities' => $res['data']['data'] ?? ($res['data'] ?? [])]);
            break;

        case 'pathao_zones':
            $cityId = (int)($payload['city_id'] ?? 0);
            if ($cityId <= 0) throw new RuntimeException('City ID প্রয়োজন।');
            $res = PathaoCourier::get_zones($cityId);
            echo json_encode(['success' => true, 'zones' => $res['data']['data'] ?? ($res['data'] ?? [])]);
            break;

        case 'check_duplicate':
            $phone = OrderParserService::normalizePhone((string)($payload['phone'] ?? ''));
            if (strlen($phone) < 11) { echo json_encode(['success' => true, 'count' => 0, 'duplicates' => []]); break; }
            $tcSql = ($activeTenantId > 1) ? "tenant_id = ?" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            $stmt = $pdo->prepare("SELECT id, order_number, customer_name, total_amount, status, order_date AS created_at FROM orders WHERE customer_phone = ? AND {$tcSql} ORDER BY id DESC LIMIT 5");
            $params = ($activeTenantId > 1) ? [$phone, $activeTenantId] : [$phone];
            $stmt->execute($params);
            $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['success' => true, 'count' => count($duplicates), 'duplicates' => $duplicates], JSON_UNESCAPED_UNICODE);
            break;

        case 'check_duplicates_bulk':
            $phones = array_values(array_unique(array_filter(array_map(fn($p) => OrderParserService::normalizePhone((string)$p), (array)($payload['phones'] ?? [])), fn($p) => strlen($p) === 11)));
            if (empty($phones)) { echo json_encode(['success' => true, 'duplicates' => (object)[]]); break; }
            $inClause = implode(',', array_fill(0, count($phones), '?'));
            $tcSql = ($activeTenantId > 1) ? "tenant_id = ?" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            $stmt = $pdo->prepare("SELECT customer_phone, id, order_number, total_amount, status FROM orders WHERE customer_phone IN ({$inClause}) AND {$tcSql} ORDER BY id DESC");
            $params = ($activeTenantId > 1) ? array_merge($phones, [$activeTenantId]) : $phones;
            $stmt->execute($params);
            $dupMap = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) { $dupMap[$r['customer_phone']][] = $r; }
            echo json_encode(['success' => true, 'duplicates' => (object)$dupMap], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_branches':
            echo json_encode(['success' => true, 'branches' => BranchService::getAllBranches($pdo, $activeTenantId)]);
            break;

        default:
            throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
