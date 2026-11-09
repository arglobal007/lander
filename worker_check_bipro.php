<?php
header('Content-Type: application/json');
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/services/employee_page_assignment_service.php';
$pdo = baby_katha_db();

$fbIds = EmployeePageAssignmentService::getAssignedFbPageIds($pdo, 53);
echo json_encode(['bipro_fb_ids' => $fbIds]);
