<?php
require_once __DIR__ . '/system/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();

$raw = file_get_contents('php://input');
$phones = json_decode($raw, true) ?: [];

if (empty($phones)) {
    echo json_encode(['error' => 'No phones']);
    exit;
}

$inClause = "'" . implode("','", array_map('addslashes', $phones)) . "'";
$stmt = $pdo->query("SELECT id, order_number, customer_name, customer_phone, total_amount, status, courier_status, consignment_id, dispatched_at, order_date, assigned_employee_id 
                     FROM orders 
                     WHERE customer_phone IN ($inClause)
                     ORDER BY id DESC");

$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['matches' => $matches], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
