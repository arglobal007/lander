<?php
declare(strict_types=1);

/**
 * Controller: Partner Branch Sub-Staff Management Desk
 * Empowers Partners to Recruit, Manage, Compensate & Delegate Pages to Their Team
 * Light Theme (Admin Aligned) - Strictly < 260 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';
require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$pdo = baby_katha_db();
$flash = '';
$flashType = 'success';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_staff') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $roleKey = trim((string)($_POST['role_key'] ?? 'order_manager'));
        $salary = (float)($_POST['monthly_salary'] ?? 0);

        if ($name !== '' && $email !== '' && strlen($password) >= 6) {
            $created = BranchStaffService::createStaffMember($pdo, $partnerId, [
                'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password,
                'role_key' => $roleKey, 'monthly_salary' => $salary,
                'tenant_id' => (int)$partner['tenant_id'], 'branch_id' => (int)$partner['branch_id'],
            ]);
            $flash = !empty($created['id']) ? "কর্মী '{$name}' সফলভাবে যুক্ত হয়েছেন!" : ('কর্মী তৈরিতে ব্যর্থ: ' . ($created['error'] ?? 'ত্রুটি'));
            $flashType = !empty($created['id']) ? 'success' : 'error';
        } else {
            $flash = 'অনুগ্রহ করে সঠিক নাম, ইমেইল ও কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড দিন।';
            $flashType = 'error';
        }
    }

    if ($action === 'update_staff_permissions') {
        $staffId = (int)($_POST['staff_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $roleKey = trim((string)($_POST['role_key'] ?? 'order_manager'));
        $salary = (float)($_POST['monthly_salary'] ?? 0);
        $newPass = (string)($_POST['new_password'] ?? '');
        $assignedLps = array_map('intval', $_POST['landing_pages'] ?? []);
        $assignedFbs = array_map('intval', $_POST['fb_pages'] ?? []);

        $updated = BranchStaffService::updateStaffMember($pdo, $partnerId, $staffId, [
            'name' => $name, 'phone' => $phone, 'role_key' => $roleKey, 'monthly_salary' => $salary,
            'new_password' => $newPass, 'landing_pages' => $assignedLps, 'fb_pages' => $assignedFbs,
        ]);
        $flash = $updated['success'] ? "কর্মী '{$name}'-এর তথ্য ও পারমিশন আপডেট হয়েছে!" : ('ব্যর্থ: ' . ($updated['error'] ?? 'ত্রুটি'));
        $flashType = $updated['success'] ? 'success' : 'error';
    }
}

$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$partnerLps = EmployeePageAssignmentService::getPartnerAllowedLandingPages($pdo, $partnerId, (int)$partner['tenant_id']);
$partnerFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, (int)$partner['tenant_id']);

$pageTitle = 'আমার সাব-টিম ও পেজ পারমিশন | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Top Header Banner (Amber & Orange Theme) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-6 sm:p-8 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30">
                    👥 হায়ারার্কি ও পেজ ডেলিগেশন
                </span>
                <span class="text-xs text-amber-100 font-semibold">মোট কর্মী: <?= count($subStaff) ?> জন</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">আমার ব্রাঞ্চের টিম ও পেজ পারমিশন কন্ট্রোল</h1>
            <p class="text-sm text-amber-50 mt-1">
                আপনার অধীনস্থ কর্মীরা আপনার ব্রাঞ্চ (<span class="text-white font-bold underline"><?= htmlspecialchars($partner['branch_name']) ?></span>) এবং পাঠাও পিকআপ স্টোর (<span class="text-white font-mono font-bold">Store #<?= (int)$partner['pathao_store_id'] ?></span>) এ কাজ করবে।
            </p>
        </div>

        <div class="px-4 py-3 rounded-xl bg-white/20 border border-white/30 text-xs text-white max-w-sm shadow-xs">
            <span class="font-bold text-white flex items-center gap-1.5 mb-1">
                <i class="fa-solid fa-shield-halved text-amber-200"></i> পেজ নিরাপত্তা পলিসি:
            </span>
            ওনার কর্তৃক আপনাকে অর্পিত ল্যান্ডিং পেজ ও ফেসবুক পেজ থেকেই আপনি আপনার কর্মীকে পারমিশন দিতে পারবেন।
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold flex items-center gap-3 <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?> shadow-xs">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-rose-600' ?>"></i>
        <span><?= htmlspecialchars($flash) ?></span>
    </div>
    <?php endif; ?>

    <!-- Add New Sub-Staff Form -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 pb-4 border-b border-stone-200">
            <i class="fa-solid fa-user-plus text-amber-500"></i>
            নতুন কর্মী বা এমপ্লয়ি যুক্ত করুন
        </h2>

        <form method="POST" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <input type="hidden" name="action" value="create_staff">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">

            <div>
                <label for="partnerStaffName" class="block text-xs font-bold text-slate-700 mb-1.5">কর্মীর পূর্ণ নাম *</label>
                <input type="text" id="partnerStaffName" name="name" autocomplete="name" required placeholder="যেমন: আব্দুল আলিম" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label for="partnerStaffEmail" class="block text-xs font-bold text-slate-700 mb-1.5">ইমেইল ঠিকানা (লগইনের জন্য) *</label>
                <input type="email" id="partnerStaffEmail" name="email" autocomplete="email" required placeholder="staff@khajurabazar.store" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label for="partnerStaffPhone" class="block text-xs font-bold text-slate-700 mb-1.5">মোবাইল নাম্বার *</label>
                <input type="tel" id="partnerStaffPhone" name="phone" inputmode="tel" autocomplete="tel" required placeholder="017xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label for="partnerStaffPass" class="block text-xs font-bold text-slate-700 mb-1.5">লগইন পাসওয়ার্ড (অন্তত ৬ অক্ষর) *</label>
                <input type="password" id="partnerStaffPass" name="password" autocomplete="new-password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label for="partnerStaffRole" class="block text-xs font-bold text-slate-700 mb-1.5">পদবী ও দায়িত্ব (Role) *</label>
                <select id="partnerStaffRole" name="role_key" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                    <option value="order_manager">অর্ডার ম্যানেজার (Order Manager)</option>
                    <option value="tele_sales">টেলিসেলস ও কাস্টমার সাপোর্ট</option>
                    <option value="courier_packer">কুরিয়ার প্যাকিং ও ডিসপ্যাচার</option>
                </select>
            </div>

            <div>
                <label for="partnerStaffSalary" class="block text-xs font-bold text-slate-700 mb-1.5">মাসিক বেতন (টাকায়) *</label>
                <input type="number" id="partnerStaffSalary" step="100" name="monthly_salary" inputmode="numeric" required placeholder="যেমন: 8000" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div class="sm:col-span-2 lg:col-span-3 pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-md shadow-amber-500/20 flex items-center gap-2 transition-all cursor-pointer">
                    <i class="fa-solid fa-check"></i>
                    <span>কর্মী কনফার্ম ও সংরক্ষণ করুন</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Active Staff Table -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 pb-4 border-b border-stone-200">
            <i class="fa-solid fa-list-check text-amber-500"></i>
            বর্তমান সক্রিয় কর্মী ও পেজ ডেলিগেশন তালিকা
        </h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="text-[11px] text-slate-600 uppercase bg-stone-50 border-b border-stone-200 font-bold">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">আইডি ও নাম</th>
                        <th class="py-3 px-4">ইমেইল ও ফোন</th>
                        <th class="py-3 px-4">পদবী</th>
                        <th class="py-3 px-4">মাসিক বেতন</th>
                        <th class="py-3 px-4">বরাদ্দকৃত পেজ সংখ্যা</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">পেজ পারমিশন ও অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    <?php if (empty($subStaff)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 font-medium">আপনার অধীনে এখনও কোনো কর্মী সক্রিয় নেই।</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($subStaff as $st): ?>
                    <?php 
                        $sId = (int)$st['id'];
                        $stLps = EmployeePageAssignmentService::getAssignedLandingPageIds($pdo, $sId);
                        $stFbs = EmployeePageAssignmentService::getAssignedFbPageIds($pdo, $sId);
                    ?>
                    <tr class="hover:bg-amber-50/40 transition-colors">
                        <td class="py-3 px-4 font-bold text-slate-900 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center font-bold">
                                <?= mb_substr($st['name'], 0, 1) ?>
                            </span>
                            <div>
                                <span class="block"><?= htmlspecialchars($st['name']) ?></span>
                                <span class="text-[10px] text-slate-500 font-normal">ID: #<?= $sId ?></span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="block text-slate-800 font-medium"><?= htmlspecialchars($st['email'] ?? 'N/A') ?></span>
                            <span class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars($st['phone'] ?? 'N/A') ?></span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-stone-100 text-slate-700 border border-stone-200">
                                <?= htmlspecialchars($st['role_key'] ?? 'Order Manager') ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-900">
                            ৳<?= number_format((float)($st['monthly_salary'] ?? 0), 0) ?>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    <i class="fa-solid fa-pager text-[9px]"></i> <?= count($stLps) ?> LP
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                    <i class="fa-brands fa-facebook text-[9px]"></i> <?= count($stFbs) ?> FB
                                </span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button type="button" class="open-staff-modal-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-xs transition active:scale-95 cursor-pointer ml-auto"
                                    data-id="<?= $sId ?>" data-name="<?= htmlspecialchars($st['name']) ?>" data-phone="<?= htmlspecialchars($st['phone'] ?? '') ?>"
                                    data-role="<?= htmlspecialchars($st['role_key'] ?? 'order_manager') ?>" data-salary="<?= (float)($st['monthly_salary'] ?? 0) ?>"
                                    data-lps='<?= json_encode($stLps) ?>' data-fbs='<?= json_encode($stFbs) ?>'>
                                <i class="fa-solid fa-sliders text-[11px]"></i>
                                <span>পেজ ও পারমিশন এডিট</span>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- Modal Component -->
<?php require __DIR__ . '/includes/partner_staff_modal.php'; ?>

<script>
document.addEventListener('click', (e) => {
    const btn = e.target.closest('.open-staff-modal-btn');
    if (btn) {
        document.getElementById('editStaffId').value = btn.dataset.id || '';
        document.getElementById('editStaffName').value = btn.dataset.name || '';
        document.getElementById('editStaffPhone').value = btn.dataset.phone || '';
        document.getElementById('editStaffRole').value = btn.dataset.role || 'order_manager';
        document.getElementById('editStaffSalary').value = btn.dataset.salary || '0';
        const lps = JSON.parse(btn.dataset.lps || '[]');
        const fbs = JSON.parse(btn.dataset.fbs || '[]');
        document.querySelectorAll('.staff-lp-cb').forEach(cb => { cb.checked = lps.includes(parseInt(cb.value, 10)); });
        document.querySelectorAll('.staff-fb-cb').forEach(cb => { cb.checked = fbs.includes(parseInt(cb.value, 10)); });
        const modal = document.getElementById('staffModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    if (e.target.closest('.staff-modal-close') || e.target.classList.contains('modal-close-overlay')) {
        const modal = document.getElementById('staffModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
});
</script>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
