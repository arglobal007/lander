<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/db.php';

// Security Gate: Admin Session or Secret Key required
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isAdmin = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['user_id']) || !empty($_SESSION['superadmin_logged_in']);
$cronSecret = defined('CRON_SECRET_TOKEN') ? CRON_SECRET_TOKEN : (!empty($_ENV['CRON_SECRET_TOKEN']) ? $_ENV['CRON_SECRET_TOKEN'] : 'khajurabazar_cron_secret_2026');
$providedToken = (string)($_SERVER['HTTP_X_SYNC_KEY'] ?? ($_GET['token'] ?? ''));
if (!$isAdmin && !hash_equals($cronSecret, $providedToken)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Admin session or valid secret token required.']);
    exit;
}

try {
    $pdo = baby_katha_db();
    baby_katha_products_ensure_size_options_column($pdo);

    $colorOptions = json_encode([
        ["label" => "🌸 পিংক (Pink)", "value" => "Pink"],
        ["label" => "🌊 স্কাই ব্লু (Sky Blue)", "value" => "Sky Blue"],
        ["label" => "🤍 সাদা / ক্রিম (White)", "value" => "White"]
    ], JSON_UNESCAPED_UNICODE);

    // Update Product 20, 21, 27, 38, 54 and any matching pillow/balis/colour product
    $stmt = $pdo->prepare("UPDATE products SET size_options = ? WHERE id IN (20, 21, 27, 38, 54) OR name LIKE '%COLOUR%' OR name LIKE '%Colour%' OR name LIKE '%Pillow%' OR name LIKE '%পিলো%' OR name LIKE '%Balis%' OR name LIKE '%balis%' OR name LIKE '%Pellow%' OR name LIKE '%pello%'");
    $stmt->execute([$colorOptions]);
    $affected = $stmt->rowCount();

    $verifyStmt = $pdo->query("SELECT id, name, price, size_options FROM products WHERE id IN (20, 21, 27, 38, 54) OR name LIKE '%COLOUR%' LIMIT 10");
    $updated = $verifyStmt->fetchAll(PDO::FETCH_ASSOC);

    $shouldClean = !empty($_GET['clean']);
    if ($shouldClean) {
        @unlink(__FILE__);
    }

    echo json_encode([
        'status' => 'success',
        'affected_rows' => $affected,
        'cleaned' => $shouldClean,
        'products' => $updated
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
