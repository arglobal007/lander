<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$id = (int)$input['id'];

try {
    // Check if profile is assigned to any landing page
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM landing_pages WHERE tracking_profile_id = ?");
    $stmt->execute([$id]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete profile because it is assigned to ' . $count . ' landing page(s). Please unassign it first.']);
        exit;
    }

    // Delete profile
    $stmt = $pdo->prepare("DELETE FROM tracking_profiles WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
