<?php
declare(strict_types=1);

/**
 * Local Development Auto-Login Helper
 * Strictly restricted to localhost / 127.0.0.1 for instant testing
 */
require_once __DIR__ . '/../system/bootstrap.php';

$host = $_SERVER['HTTP_HOST'] ?? '';
if (!str_contains($host, 'localhost') && !str_contains($host, '127.0.0.1')) {
    http_response_code(403);
    die('Forbidden: Dev login only permitted on localhost environments.');
}

try {
    $pdo = baby_katha_db();
    $stmt = $pdo->prepare('SELECT id, name, email, role_id FROM employees WHERE id = 3 LIMIT 1');
    $stmt->execute();
    $emp = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$emp) {
        // Fallback to first active employee
        $stmt2 = $pdo->query('SELECT id, name, email, role_id FROM employees WHERE is_active = 1 LIMIT 1');
        $emp = $stmt2->fetch(PDO::FETCH_ASSOC);
    }

    if (!$emp) {
        die('No active employee found in local database.');
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['employee_data'] = [
        'id'      => (int)$emp['id'],
        'name'    => (string)$emp['name'],
        'email'   => (string)$emp['email'],
        'role_id' => (int)($emp['role_id'] ?? 1),
    ];

    header('Location: dashboard.php');
    exit;
} catch (Throwable $e) {
    die('Dev login error: ' . $e->getMessage());
}
