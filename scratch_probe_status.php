<?php
require_once __DIR__ . '/system/bootstrap.php';
$pdo = baby_katha_db();
header('Content-Type: application/json');

$stmt = $pdo->query('SELECT status, COUNT(*) as cnt FROM orders GROUP BY status');
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['statuses' => $statuses], JSON_PRETTY_PRINT);
