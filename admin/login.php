<?php

require_once __DIR__ . '/../system/bootstrap.php';

$pdo = baby_katha_db();
baby_katha_seed_default_admin($pdo);

$currentAdmin = baby_katha_current_admin();
if ($currentAdmin !== null) {
    $queuedRedirect = baby_katha_consume_admin_redirect();
    if ($queuedRedirect !== null) {
        baby_katha_redirect($queuedRedirect);
    }
    baby_katha_redirect('admin/index.php');
}

$email = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = baby_katha_array_string($_POST, 'email');
    $password = baby_katha_array_string($_POST, 'password', '', false);

    if (empty($email) || empty($password)) {
        $error = 'অনুগ্রহ করে ইমেইল ও পাসওয়ার্ড দুটোই দিন।';
    } else {
        $statement = $pdo->prepare('SELECT * FROM admin_users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $admin = $statement->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $error = 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।';
        } else {
            baby_katha_login_admin($admin);
            $update = $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id');
            $update->execute(['id' => $admin['id']]);
            baby_katha_set_flash('auth_success', 'স্বাগতম, ' . htmlspecialchars($admin['name'] ?? 'অ্যাডমিন') . '!');
            $queuedRedirect = baby_katha_consume_admin_redirect();
            if ($queuedRedirect !== null) {
                baby_katha_redirect($queuedRedirect);
            }
            baby_katha_redirect('admin/index.php');
        }
    }
}

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Area Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Hind Siliguri"', 'ui-sans-serif', 'system-ui'],
                    },
                },
            },
        };
    </script>
</head>
<body class="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-4 font-sans">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">অ্যাডমিন লগইন</h1>
            <p class="text-gray-500 mt-2">আপনার ড্যাশবোর্ডে প্রবেশ করতে লগইন করুন</p>
        </div>

        <div class="bg-white shadow-lg rounded-xl p-8">
            <?php if ($error !== null): ?>
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">ইমেইল ঠিকানা</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="you@example.com"
                    >
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">পাসওয়ার্ড</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="••••••••"
                    >
                </div>
                <button
                    type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-white font-semibold shadow-sm transition-transform transform hover:scale-105 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    লগইন করুন
                </button>
            </form>
        </div>
        <p class="text-center text-gray-500 text-sm mt-6">
            &copy; <?php echo date('Y'); ?> Admin Area. সর্বস্বত্ব সংরক্ষিত।
        </p>
    </div>
</body>
</html>
