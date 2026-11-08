<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$currentAdmin = baby_katha_current_admin() ?? [];
$adminName = (string)($currentAdmin['name'] ?? 'Admin');

$rawBody = file_get_contents('php://input');
$input = json_decode((string)$rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

try {
    $pdo = baby_katha_db();
    require_once __DIR__ . '/../includes/services/manual_order_service.php';

    $lpId = !empty($input['landing_page_id']) ? (int)$input['landing_page_id'] : null;
    $lpFilename = 'Admin Manual Order';

    if ($lpId) {
        $stmt = $pdo->prepare("SELECT filename FROM landing_pages WHERE id = ?");
        $stmt->execute([$lpId]);
        $found = $stmt->fetchColumn();
        if ($found) {
            $lpFilename = (string)$found;
        }
    }

    $activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
    $targetTenantId = !empty($input['tenant_id']) ? (int)$input['tenant_id'] : (int)($currentAdmin['tenant_id'] ?? $activeTenantId);
    if ($activeTenantId > 1 && $targetTenantId !== $activeTenantId) {
        $targetTenantId = $activeTenantId;
    }

    $isPartner = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
    $isStaff = !empty($currentAdmin['is_employee']);
    $userBranchId = !empty($currentAdmin['branch_id']) ? (int)$currentAdmin['branch_id'] : null;

    $assignedEmpId = !empty($input['assigned_employee_id']) ? (int)$input['assigned_employee_id'] : null;
    if (!$assignedEmpId && ($isPartner || $isStaff)) {
        $assignedEmpId = (int)($currentAdmin['employee_id'] ?? ($currentAdmin['id'] ?? 0));
    }
    $finalBranchId = !empty($input['branch_id']) ? (int)$input['branch_id'] : $userBranchId;

    $payload = [
        'customer_name'          => $input['customer_name'] ?? '',
        'customer_phone'         => $input['customer_phone'] ?? '',
        'shipping_address'       => $input['shipping_address'] ?? '',
        'district'               => $input['district'] ?? '',
        'thana'                  => $input['thana'] ?? '',
        'size'                   => $input['size'] ?? '',
        'color'                  => $input['color'] ?? '',
        'note'                   => $input['note'] ?? '',
        'shipping_charge'        => $input['shipping_charge'] ?? 60,
        'discount_amount'        => $input['discount_amount'] ?? 0,
        'status'                 => $input['status'] ?? 'processing',
        'source_landing_page_id' => $lpId,
        'fb_page_id'             => !empty($input['fb_page_id']) ? (int)$input['fb_page_id'] : null,
        'source_filename'        => $lpFilename,
        'assigned_employee_id'   => $assignedEmpId,
        'branch_id'              => $finalBranchId,
        'push_courier'           => !empty($input['push_courier']),
        'courier_provider'       => !empty($input['courier_provider']) ? trim((string)$input['courier_provider']) : null,
        'tenant_id'              => $targetTenantId,
        'created_by'             => "অ্যাডমিন: {$adminName}",
        'items'                  => $input['items'] ?? [],
    ];

    $result = ManualOrderService::createOrder($pdo, $payload);
    echo json_encode($result);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
