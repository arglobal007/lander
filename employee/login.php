<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$sessionKey = 'employee_data';
if (!empty($_SESSION[$sessionKey]['id'])) {
    header('Location: dashboard.php');
    exit;
}

$errorMessage = '';
$submittedEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($submittedEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $errorMessage = 'Password is required.';
    } else {
        try {
            $pdo = baby_katha_db();
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, role_id, is_active FROM employees WHERE email = :email LIMIT 1'
            );
            $stmt->execute(['email' => $submittedEmail]);
            $employee = $stmt->fetch();

            if (!$employee) {
                $errorMessage = 'Invalid credentials.';
            } elseif ((int)$employee['is_active'] !== 1) {
                $errorMessage = 'Your account is inactive. Please contact an administrator.';
            } elseif (!password_verify($password, (string)$employee['password_hash'])) {
                $errorMessage = 'Invalid credentials.';
            } else {
                $_SESSION[$sessionKey] = [
                    'id' => (int)$employee['id'],
                    'name' => (string)$employee['name'],
                    'email' => (string)$employee['email'],
                    'role_id' => (int)$employee['role_id'],
                ];

                if (password_needs_rehash((string)$employee['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare('UPDATE employees SET password_hash = :hash WHERE id = :id');
                    $updateStmt->execute([
                        'hash' => $newHash,
                        'id' => (int)$employee['id'],
                    ]);
                }

                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $exception) {
            if (APP_LOG_DEBUG) {
                error_log('[employee/login.php] Database error: ' . $exception->getMessage());
            }
            $errorMessage = 'An error occurred. Please try again later.';
        }
    }
}

function employee_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Login</title>
    <style>
        :root {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f4f6f8;
            color: #1f2933;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #f8fafc, #e4e7ec);
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.12);
            padding: 32px;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 1.75rem;
            text-align: center;
        }

        p.subtitle {
            margin: 0 0 24px;
            color: #5f6c7b;
            text-align: center;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            font-size: 1rem;
            margin-bottom: 18px;
        }

        input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        button {
            width: 100%;
            padding: 12px 14px;
            border: none;
            background-color: #2563eb;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        button:hover {
            background-color: #1e4fc8;
        }

        .error-message {
            background: #fdecea;
            color: #b42318;
            border: 1px solid #f5c2c0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="login-card">
    <h1>Employee Access</h1>
    <p class="subtitle">Sign in to manage your assigned landing pages.</p>
    <?php if ($errorMessage !== ''): ?>
        <div class="error-message" role="alert">
            <?= employee_escape($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="post" novalidate>
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= employee_escape($submittedEmail); ?>"
            placeholder="you@example.com"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter your password"
            required
        >

        <button type="submit">Sign In</button>
    </form>
</div>
</body>
</html>
