<?php
declare(strict_types=1);

/**
 * Controller: Partner Branch Sub-Staff Management Desk
 * Empowers Partners to Recruit, Manage & Compensate Their Own Team
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$pdo = baby_katha_db();
$flash = '';
$flashType = 'success';

// Handle Actions (Add, Update Salary, Reset Password)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    
    if ($action === 'create_staff') {
        $res = BranchStaffService::createStaffMember($pdo, $partnerId, $_POST);
        $flash = $res['message'] ?? 'কর্মী সফলভাবে যুক্ত হয়েছে!';
        $flashType = !empty($res['success']) ? 'success' : 'error';
    } elseif ($action === 'update_salary') {
        $staffId = (int)($_POST['staff_id'] ?? 0);
        $salary = (float)($_POST['monthly_salary'] ?? 0);
        $stmt = $pdo->prepare('UPDATE employees SET monthly_salary = :sal WHERE id = :id AND parent_employee_id = :pid');
        $stmt->execute(['sal' => $salary, 'id' => $staffId, 'pid' => $partnerId]);
        $flash = 'কর্মীর বেতন সফলভাবে আপডেট হয়েছে!';
    } elseif ($action === 'reset_password') {
        $staffId = (int)($_POST['staff_id'] ?? 0);
        $newPass = trim((string)($_POST['new_password'] ?? ''));
        if ($staffId > 0 && strlen($newPass) >= 6) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE employees SET password_hash = :p WHERE id = :id AND parent_employee_id = :pid');
            $stmt->execute(['p' => $hash, 'id' => $staffId, 'pid' => $partnerId]);
            $flash = 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে!';
        } else {
            $flash = 'পাসওয়ার্ড অন্তত ৬ অক্ষরের হতে হবে।';
            $flashType = 'error';
        }
    }
}

$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$pageTitle = 'আমার সাব-টিম কর্মী ব্যবস্থাপনা | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Top Banner -->
    <div class="executive-card rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 border-indigo-500/30">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                    👥 হায়ারার্কি ও সাব-টিম কন্ট্রোল
                </span>
                <span class="text-xs text-slate-400">মোট কর্মী: <?= count($subStaff) ?> জন</span>
            </div>
            <h1 class="text-2xl font-black text-white">আমার ব্রাঞ্চের টিম ও এমপ্লয়ি ম্যানেজমেন্ট</h1>
            <p class="text-sm text-slate-300 mt-1">
                আপনার অধীনস্থ কর্মীরা স্বয়ংক্রিয়ভাবে আপনার ব্রাঞ্চ (<span class="text-emerald-400 font-semibold"><?= htmlspecialchars($partner['branch_name']) ?></span>) এবং পাঠাও স্টোর (<span class="text-cyan-400 font-semibold">Store #<?= (int)$partner['pathao_store_id'] ?></span>) ইনহেরিট করবে।
            </p>
        </div>

        <div class="px-4 py-3 rounded-xl bg-slate-900/90 border border-slate-800 text-xs text-slate-300 max-w-sm">
            <span class="font-bold text-amber-400 flex items-center gap-1.5 mb-1">
                <i class="fa-solid fa-triangle-exclamation"></i> বেতন কর্তন নীতি:
            </span>
            সাব-স্টাফের নির্ধারিত মাসিক বেতন আপনার ৫০% গ্রস প্রফিট শেয়ার থেকে সরাসরি সমন্বয় হবে।
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold flex items-center gap-3 <?= $flashType === 'success' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' ?>">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-400' : 'fa-circle-xmark text-rose-400' ?>"></i>
        <span><?= htmlspecialchars($flash) ?></span>
    </div>
    <?php endif; ?>

    <!-- Add New Sub-Staff Form -->
    <div class="executive-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white flex items-center gap-2 pb-4 border-b border-slate-800">
            <i class="fa-solid fa-user-plus text-emerald-400"></i>
            নতুন কর্মী বা এমপ্লয়ি যুক্ত করুন
        </h2>

        <form method="POST" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <input type="hidden" name="action" value="create_staff">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">কর্মীর পূর্ণ নাম *</label>
                <input type="text" name="name" required placeholder="যেমন: আব্দুল আলিম" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">ইমেইল ঠিকানা (লগইনের জন্য) *</label>
                <input type="email" name="email" required placeholder="staff@mistyrani.store" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">মোবাইল নাম্বার *</label>
                <input type="text" name="phone" required placeholder="017xxxxxxxx" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">লগইন পাসওয়ার্ড (অন্তত ৬ অক্ষর) *</label>
                <input type="password" name="password" required placeholder="••••••••" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">পদবী ও দায়িত্ব (Role) *</label>
                <select name="role_key" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <option value="order_manager">অর্ডার ম্যানেজার (Order Manager)</option>
                    <option value="tele_sales">টেলিসেলস ও কাস্টমার সাপোর্ট</option>
                    <option value="courier_packer">কুরিয়ার প্যাকিং ও ডিসপ্যাচার</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">মাসিক বেতন (টাকায়) *</label>
                <input type="number" step="100" name="monthly_salary" required placeholder="যেমন: 8000" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2 lg:col-span-3 pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-check"></i>
                    <span>কর্মী কনফার্ম ও সংরক্ষণ করুন</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Active Staff Table -->
    <div class="executive-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white flex items-center gap-2 pb-4 border-b border-slate-800">
            <i class="fa-solid fa-list-check text-indigo-400"></i>
            বর্তমান সক্রিয় কর্মী তালিকা
        </h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="text-[11px] text-slate-400 uppercase bg-slate-800/40">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">আইডি ও নাম</th>
                        <th class="py-3 px-4">ইমেইল ও ফোন</th>
                        <th class="py-3 px-4">পদবী</th>
                        <th class="py-3 px-4">মাসিক বেতন</th>
                        <th class="py-3 px-4">পাসওয়ার্ড পরিবর্তন</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    <?php if (empty($subStaff)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">আপনার অধীনে এখনও কোনো কর্মী সক্রিয় নেই।</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($subStaff as $st): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="py-3 px-4 font-bold text-white flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-full bg-emerald-500/20 text-emerald-300 flex items-center justify-center font-bold">
                                <?= mb_substr($st['name'], 0, 1) ?>
                            </span>
                            <div>
                                <span class="block"><?= htmlspecialchars($st['name']) ?></span>
                                <span class="text-[10px] text-slate-400 font-normal">ID: #<?= (int)$st['id'] ?></span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="block text-slate-300"><?= htmlspecialchars($st['email'] ?? 'N/A') ?></span>
                            <span class="text-[11px] text-slate-400"><?= htmlspecialchars($st['phone'] ?? 'N/A') ?></span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                <?= htmlspecialchars($st['role_key'] ?? 'Order Manager') ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 font-bold text-emerald-400">
                            ৳<?= number_format((float)($st['monthly_salary'] ?? 0), 0) ?>
                        </td>
                        <td class="py-3 px-4">
                            <form method="POST" class="flex items-center gap-1.5" onsubmit="return confirm('পাসওয়ার্ড পরিবর্তন নিশ্চিত করবেন?');">
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="staff_id" value="<?= (int)$st['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
                                <input type="password" name="new_password" required placeholder="নতুন পাসওয়ার্ড" 
                                       class="px-2.5 py-1 text-[11px] rounded bg-slate-900 border border-slate-700 text-white w-28 focus:outline-none">
                                <button type="submit" class="px-2 py-1 rounded text-[10px] font-bold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">সেভ</button>
                            </form>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                টিম সক্রিয়
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
