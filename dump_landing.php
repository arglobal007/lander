<?php
require __DIR__ . '/system/bootstrap.php';
$pdo = baby_katha_db();
$pages = baby_katha_all_landing_pages($pdo, true);
header('Content-Type: application/json');
echo json_encode($pages);
