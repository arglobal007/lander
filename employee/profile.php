<?php
declare(strict_types=1);

/**
 * Employee Profile & Account Settings Controller
 * Strictly < 190 lines (FAANG Modular Rule 3 compliant).
 * 
 * @version 3.385.0
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);

if ($employeeId <= 0) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_profile_service.php';
$profileService = new EmployeeProfileService($pdo);

$successMsg = '';
$errorMsg = '';

// Handle POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    if ($submittedCsrf === '' || !hash_equals($csrfToken, $submittedCsrf)) {
        $errorMsg = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে (CSRF Invalid)। আবার চেষ্টা করুন।';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));
        if ($action === 'update_profile') {
            $data = ['name' => trim((string)($_POST['name'] ?? '')), 'email' => trim((string)($_POST['email'] ?? '')), 'phone' => trim((string)($_POST['phone'] ?? ''))];
            $avatarFile = !empty($_FILES['avatar']['name']) ? $_FILES['avatar'] : null;
            $avatarBase64 = !empty($_POST['avatar_base64']) ? trim((string)$_POST['avatar_base64']) : null;
            $res = $profileService->updateProfile($employeeId, $data, $avatarFile, $avatarBase64);
            $res['success'] ? ($successMsg = $res['message']) : ($errorMsg = $res['message']);
        } elseif ($action === 'change_password') {
            $res = $profileService->changePassword($employeeId, (string)($_POST['current_password'] ?? ''), (string)($_POST['new_password'] ?? ''), (string)($_POST['confirm_password'] ?? ''));
            $res['success'] ? ($successMsg = $res['message']) : ($errorMsg = $res['message']);
        }
    }
}

// Fetch refreshed profile details
$profile = $profileService->getProfile($employeeId) ?? [];
$empName = htmlspecialchars((string)($profile['name'] ?? 'Employee'));
$empEmail = htmlspecialchars((string)($profile['email'] ?? ''));
$empPhone = htmlspecialchars((string)($profile['phone'] ?? ''));
$empRole = htmlspecialchars((string)($profile['role_title'] ?? 'Order Manager'));
$empAvatarUrl = (string)($profile['avatar_url'] ?? '');
$assignedPagesCnt = (int)($profile['assigned_pages_count'] ?? 0);
$totalOrdersCnt = (int)($profile['total_orders_count'] ?? 0);
$empInitials = mb_substr($profile['name'] ?? 'E', 0, 2, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>আমার প্রোফাইল ও সেটিংস | khajurabazar.store</title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light');
            }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition"><i class="fas fa-bars text-lg"></i></button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center text-sm font-black"><i class="fas fa-user-gear"></i></span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">আমার প্রোফাইল ও সেটিংস</h1>
                        <p class="text-[11px] text-gray-400 hidden sm:block">ব্যক্তিগত তথ্য, জিমেইল ও পাসওয়ার্ড পরিচালনা</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>
                <a href="dashboard.php" class="px-2.5 sm:px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 max-w-5xl w-full mx-auto space-y-5">
            <?php if ($successMsg !== ''): ?>
                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
                    <i class="fas fa-check-circle text-emerald-600 text-base"></i><span><?= htmlspecialchars($successMsg) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($errorMsg !== ''): ?>
                <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
                    <i class="fas fa-exclamation-triangle text-rose-600 text-base"></i><span><?= htmlspecialchars($errorMsg) ?></span>
                </div>
            <?php endif; ?>

            <!-- Component: Profile Summary Card -->
            <?php require_once __DIR__ . '/includes/components/profile/profile_summary_card.php'; ?>

            <!-- Two-Column Editing Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-4">
                    <div class="border-b border-gray-100 dark:border-slate-800 pb-3 flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm flex items-center gap-2"><i class="fas fa-id-card text-orange-600"></i><span>ব্যক্তিগত তথ্য ও প্রোফাইল ছবি</span></h3>
                        <span class="text-[10px] text-gray-400">সর্বশেষ আপডেট</span>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" id="avatarBase64Input" name="avatar_base64" value="">

                        <div>
                            <label for="avatarInput" class="block font-bold text-gray-700 dark:text-gray-300 mb-1.5">প্রোফাইল পিকচার (Avatar):</label>
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-full border-2 border-dashed border-gray-300 dark:border-slate-700 overflow-hidden bg-gray-50 dark:bg-slate-800 flex items-center justify-center shrink-0">
                                    <img id="avatarPreviewImg" src="<?= htmlspecialchars($empAvatarUrl ?: 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22%23cbd5e1%22><circle cx=%2212%22 cy=%228%22 r=%224%22/><path d=%22M12 14c-6.1 0-8 4-8 4v2h16v-2s-1.9-4-8-4z%22/></svg>') ?>" alt="Preview" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1">
                                    <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewAvatar(this)" class="block w-full text-xs text-gray-500 dark:text-gray-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 dark:file:bg-slate-800 file:text-orange-700 dark:file:text-orange-400 hover:file:bg-orange-100 cursor-pointer">
                                    <p class="text-[10px] text-gray-400 mt-1">JPG, PNG বা WEBP (সর্বোচ্চ 2MB)</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="emp_profile_name" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">পূর্ণ নাম:</label>
                            <input type="text" id="emp_profile_name" name="name" value="<?= $empName ?>" autocomplete="name" required class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-orange-500">
                        </div>
                        <div>
                            <label for="emp_profile_email" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">জিমেইল / ইমেইল (লগইন আইডি):</label>
                            <input type="email" id="emp_profile_email" name="email" value="<?= $empEmail ?>" autocomplete="username" required class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-orange-500">
                            <p class="text-[10px] text-gray-400 mt-0.5">এই জিমেইলটি দিয়ে আপনি পরবর্তী সময়ে সিস্টেমে লগইন করবেন।</p>
                        </div>
                        <div>
                            <label for="emp_profile_phone" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">মোবাইল নম্বর:</label>
                            <input type="tel" id="emp_profile_phone" name="phone" value="<?= $empPhone ?>" autocomplete="tel" placeholder="01XXXXXXXXX" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-orange-500">
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-bold rounded-xl text-xs shadow-xs transition flex items-center justify-center gap-2">
                            <i class="fas fa-save"></i> <span>প্রোফাইল তথ্য সংরক্ষণ করুন</span>
                        </button>
                    </form>
                </div>

                <!-- Component: Profile Password Card -->
                <?php require_once __DIR__ . '/includes/components/profile/profile_password_card.php'; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>
    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>

    <script>
    function previewAvatar(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = e => {
                const img = new Image();
                img.onload = () => {
                    const size = 400;
                    const canvas = document.createElement('canvas');
                    canvas.width = size; canvas.height = size;
                    const ctx = canvas.getContext('2d');
                    let sw, sh, sx, sy;
                    if (img.width > img.height) {
                        sh = img.height; sw = img.height;
                        sx = (img.width - img.height) / 2; sy = 0;
                    } else {
                        sw = img.width; sh = img.width;
                        sx = 0; sy = (img.height - img.width) / 2;
                    }
                    ctx.drawImage(img, sx, sy, sw, sh, 0, 0, size, size);
                    const compressed = canvas.toDataURL('image/jpeg', 0.88);
                    const b64Input = document.getElementById('avatarBase64Input');
                    if (b64Input) b64Input.value = compressed;

                    const p = document.getElementById('avatarPreviewImg');
                    if (p) p.src = compressed;

                    let h = document.getElementById('profileHeaderAvatar');
                    const fallback = document.getElementById('profileHeaderAvatarFallback');
                    if (!h && fallback && fallback.parentNode) {
                        h = document.createElement('img');
                        h.id = 'profileHeaderAvatar';
                        h.className = 'w-full h-full object-cover';
                        h.alt = 'Avatar';
                        fallback.parentNode.replaceChild(h, fallback);
                    }
                    if (h) h.src = compressed;
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }
    </script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
