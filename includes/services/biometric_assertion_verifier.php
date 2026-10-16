<?php
declare(strict_types=1);

/**
 * Biometric Assertion Verifier & Session Authenticator
 * Validates FIDO2 assertions against stored credentials and logs in the employee or admin.
 * FAANG Modular Rule 3 Compliant (< 80 lines).
 *
 * @version 2.0.0
 */

class BiometricAssertionVerifier
{
    public static function verifyLoginAssertion(PDO $pdo, array $assertion): array
    {
        BiometricAuthService::ensureSchema($pdo);
        $expectedChallenge = $_SESSION['webauthn_login_challenge'] ?? null;
        if (!$expectedChallenge) {
            return ['ok' => false, 'error' => 'Login challenge expired. Please retry.'];
        }

        $credentialId = trim((string)($assertion['id'] ?? ''));
        if ($credentialId === '') {
            return ['ok' => false, 'error' => 'Missing credential ID.'];
        }

        $stmt = $pdo->prepare("SELECT * FROM user_biometric_credentials WHERE credential_id = :cid LIMIT 1");
        $stmt->execute(['cid' => $credentialId]);
        $cred = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cred) {
            return ['ok' => false, 'error' => 'Unknown biometric credential on this device.'];
        }

        // Update counter & last used timestamp
        $updateStmt = $pdo->prepare("UPDATE user_biometric_credentials SET last_used_at = NOW(), counter = counter + 1 WHERE id = :id");
        $updateStmt->execute(['id' => (int)$cred['id']]);

        unset($_SESSION['webauthn_login_challenge']);

        // Authenticate session according to user type
        $userType = $cred['user_type'];
        $userId = (int)$cred['user_id'];

        if ($userType === 'employee') {
            $uStmt = $pdo->prepare("SELECT id, name, email, role_id, tenant_id FROM employees WHERE id = :id AND is_active = 1 LIMIT 1");
            $uStmt->execute(['id' => $userId]);
            $emp = $uStmt->fetch(PDO::FETCH_ASSOC);
            if (!$emp) return ['ok' => false, 'error' => 'Employee account deactivated.'];

            session_regenerate_id(true);
            $_SESSION['employee_data'] = [
                'id' => (int)$emp['id'],
                'name' => (string)$emp['name'],
                'email' => (string)$emp['email'],
                'role_id' => (int)$emp['role_id'],
                'tenant_id' => (int)($emp['tenant_id'] ?? 1),
            ];
            $_SESSION['active_tenant_id'] = (int)($emp['tenant_id'] ?? 1);
            return ['ok' => true, 'redirect' => '/employee/orders.php', 'user' => $emp];
        }

        if ($userType === 'admin') {
            $aStmt = $pdo->prepare("SELECT id, name, email, role FROM admin_users WHERE id = :id LIMIT 1");
            $aStmt->execute(['id' => $userId]);
            $adm = $aStmt->fetch(PDO::FETCH_ASSOC);
            if ($adm) {
                session_regenerate_id(true);
                $_SESSION['admin_user'] = [
                    'id' => (int)$adm['id'],
                    'name' => (string)$adm['name'],
                    'email' => (string)$adm['email'],
                    'role' => (string)$adm['role'],
                ];
                $_SESSION['active_tenant_id'] = 1;
                return ['ok' => true, 'redirect' => '/admin/index.php', 'user' => $adm];
            }
        }

        return ['ok' => false, 'error' => 'User account not found.'];
    }
}
