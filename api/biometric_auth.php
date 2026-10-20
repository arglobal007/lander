<?php
declare(strict_types=1);

/**
 * Biometric WebAuthn Controller Endpoint
 * Handles registration challenges, credential storage & 1-tap biometric logins
 * 
 * Line Limit: Strictly < 120 lines (Global Rule 3)
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/biometric_auth_service.php';

$pdo = baby_katha_db();
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

// Resolve authenticated user if active
$employee = $_SESSION['employee_data'] ?? null;
$admin = $_SESSION['admin_user'] ?? null;

try {
    switch ($action) {
        case 'status':
            BiometricAuthService::ensureSchema($pdo);
            $userId = (int)($employee['id'] ?? $admin['id'] ?? 0);
            $userType = $employee ? 'employee' : ($admin ? 'admin' : null);
            $hasBiometric = false;

            if ($userId > 0 && $userType) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_biometric_credentials WHERE user_type = :utype AND user_id = :uid");
                $stmt->execute(['utype' => $userType, 'uid' => $userId]);
                $hasBiometric = ((int)$stmt->fetchColumn()) > 0;
            }

            echo json_encode([
                'ok' => true,
                'logged_in' => ($userId > 0),
                'user_type' => $userType,
                'has_biometric' => $hasBiometric,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'register_options':
            if (!$employee && !$admin) {
                http_response_code(401);
                echo json_encode(['ok' => false, 'error' => 'Authentication required to register biometrics.']);
                exit;
            }
            $uType = $employee ? 'employee' : 'admin';
            $uId = (int)($employee['id'] ?? $admin['id']);
            $uName = (string)($employee['name'] ?? $admin['name'] ?? 'User');

            $options = BiometricAuthService::createRegisterOptions($uType, $uId, $uName);
            echo json_encode(['ok' => true, 'options' => $options], JSON_UNESCAPED_UNICODE);
            break;

        case 'register_verify':
            if (!$employee && !$admin) {
                http_response_code(401);
                echo json_encode(['ok' => false, 'error' => 'Authentication required.']);
                exit;
            }
            $uType = $employee ? 'employee' : 'admin';
            $uId = (int)($employee['id'] ?? $admin['id']);
            $res = BiometricAuthService::saveCredential($pdo, $uType, $uId, $input);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'login_options':
            $options = BiometricAuthService::createLoginOptions($pdo);
            echo json_encode(['ok' => true, 'options' => $options], JSON_UNESCAPED_UNICODE);
            break;

        case 'login_verify':
            $res = BiometricAuthService::verifyLoginAssertion($pdo, $input);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid biometric action.']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
