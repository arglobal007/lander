<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$sessionKey = 'employee_data';
if (!empty($_SESSION[$sessionKey]['id'])) {
    lander_redirect('employee/dashboard.php');
}

if (empty($_SESSION['employee_login_csrf'])) {
    $_SESSION['employee_login_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_login_csrf'];

$errorMessage = '';
$submittedEmail = '';
$genericCredentialsError = 'অবৈধ ইমেইল বা পাসওয়ার্ড। অনুগ্রহ করে আবার চেষ্টা করুন।';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = trim((string)($_POST['email'] ?? ''));
    $submittedPassword = (string)($_POST['password'] ?? '');
    $submittedToken = (string)($_POST['csrf_token'] ?? '');

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        $errorMessage = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
    } elseif (!filter_var($submittedEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = $genericCredentialsError;
    } elseif ($submittedPassword === '') {
        $errorMessage = $genericCredentialsError;
    } else {
        try {
            $pdo = baby_katha_db();
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, role_id, is_active FROM employees WHERE email = :email LIMIT 1'
            );
            $stmt->execute(['email' => $submittedEmail]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);

            $isAuthenticated = false;
            if ($employee !== false) {
                $hashedPassword = (string)($employee['password_hash'] ?? '');
                if ($hashedPassword !== '' && password_verify($submittedPassword, $hashedPassword)) {
                    if ((int)($employee['is_active'] ?? 0) === 1) {
                        $isAuthenticated = true;
                    }
                }
            }

            if (!$isAuthenticated) {
                $errorMessage = $genericCredentialsError;
            } else {
                if (password_needs_rehash((string)$employee['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($submittedPassword, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare('UPDATE employees SET password_hash = :hash WHERE id = :id');
                    $updateStmt->execute([
                        'hash' => $newHash,
                        'id' => (int)$employee['id'],
                    ]);
                }

                session_regenerate_id(true);
                $_SESSION[$sessionKey] = [
                    'id' => (int)$employee['id'],
                    'name' => (string)$employee['name'],
                    'email' => (string)$employee['email'],
                    'role_id' => (int)$employee['role_id'],
                ];

                unset($_SESSION['employee_login_csrf']);
                lander_redirect('employee/dashboard.php');
            }
        } catch (Throwable $exception) {
            if (APP_LOG_DEBUG) {
                error_log('[employee/login.php] ' . $exception->getMessage());
            }
            $errorMessage = 'সিস্টেমে ত্রুটি হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
        }
    }
}

function employee_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Login | Lander</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#FF6FA5', light: '#FFC8DD', dark: '#E2568D' },
                        accent: { green: '#35B36B' },
                        base: { bg: '#FFF8FB', text: '#2B2B2B' }
                    },
                    boxShadow: {
                        soft: '0 25px 70px rgba(255, 111, 165, 0.25)'
                    }
                }
            }
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Hind Siliguri', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #FFF8FB;
            color: #2B2B2B;
        }
    </style>
</head>
<body class="min-h-screen bg-base-bg flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-4xl space-y-8">
        <div class="text-center space-y-3">
            <p class="inline-flex items-center gap-2 rounded-full border border-brand/30 bg-white/70 px-4 py-2 text-sm text-brand-dark shadow-soft/50">
                সততা ও নিষ্ঠাই আমাদের শক্তি
            </p>
            <h1 class="text-3xl font-semibold text-brand-dark">কর্মী পোর্টালে প্রবেশ করুন</h1>
            <p class="text-base text-base-text/70">সততা ও নিষ্ঠার সাথে আপনার কাজ শুরু করুন। আপনার প্রতিটি কাজই আমানত।</p>
        </div>
        <div class="grid gap-8 md:grid-cols-2">
            <div class="rounded-3xl bg-white/90 p-8 shadow-soft ring-1 ring-white/50">
                <div class="space-y-4">
                    <p class="text-sm uppercase tracking-[0.2em] text-brand-dark/70">প্রেরণার বাণী</p>
                    <blockquote class="rounded-2xl border border-brand-light/60 bg-brand-light/40 p-5 text-base text-base-text/90 leading-relaxed">
                        “নিশ্চয়ই আল্লাহ কোনো সম্প্রদায়ের অবস্থা পরিবর্তন করেন না, যতক্ষণ না তারা নিজেদের অবস্থা নিজেরা পরিবর্তন করে।”<br>
                        <span class="mt-3 block text-sm font-medium text-brand-dark">— সূরা আর-রাদ, আয়াত: ১১</span>
                    </blockquote>
                    <p class="text-sm text-base-text/70">এই পোর্টাল আপনার আস্থার প্রতীক। অনুগ্রহ করে দায়িত্বশীলভাবে ব্যবহারের প্রতিশ্রুতি দিন।</p>
                </div>
            </div>
            <div class="rounded-3xl bg-white p-8 shadow-soft ring-1 ring-white/60">
                <h2 class="text-2xl font-semibold text-brand-dark mb-6">Employee Area Login</h2>
                <?php if ($errorMessage !== ''): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <?= employee_escape($errorMessage); ?>
                    </div>
                <?php endif; ?>
                <form action="login.php" method="post" class="space-y-5" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= employee_escape($csrfToken); ?>">
                    <div class="space-y-2">
                        <label for="email" class="text-sm font-semibold text-base-text">ইমেইল</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= employee_escape($submittedEmail); ?>"
                            placeholder="you@example.com"
                            required
                            class="w-full rounded-2xl border border-brand-light/60 bg-base-bg/60 px-4 py-3 text-base text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                        >
                    </div>
                    <div class="space-y-2">
                        <label for="password" class="text-sm font-semibold text-base-text">পাসওয়ার্ড</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="********"
                            required
                            class="w-full rounded-2xl border border-brand-light/60 bg-base-bg/60 px-4 py-3 text-base text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                        >
                    </div>
                    <button
                        type="submit"
                        class="w-full rounded-2xl bg-brand px-5 py-3 text-base font-semibold text-white shadow-soft transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand/40 focus:ring-offset-2 focus:ring-offset-white"
                    >
                        সাইন ইন করুন
                    </button>
                    <p class="text-center text-xs text-base-text/60">প্রবেশ করতে সমস্যা হলে অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
