<?php
/**
 * fb_tab_access.php - Employee Page Assignments & Capability Guards
 * Modeled after Misty Rani Shop's FbAccessTab.tsx & FbBulkAssignCard.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
$db = baby_katha_db();
$currentTenantId = isset($tenantId) ? (int)$tenantId : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);

$empStmt = $db->prepare("SELECT id, name, email FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC");
$empStmt->execute([$currentTenantId]);
$employees = $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$assignStmt = $db->prepare("SELECT a.*, e.name AS employee_name, p.name AS page_name 
    FROM fb_page_assignments a 
    JOIN employees e ON a.employee_id = e.id 
    JOIN fb_pages p ON a.page_id = p.id 
    WHERE a.tenant_id = ? AND e.tenant_id = ? AND p.tenant_id = ?
    ORDER BY a.id DESC");
$assignStmt->execute([$currentTenantId, $currentTenantId, $currentTenantId]);
$assignments = $assignStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>
<div class="space-y-6">
    <!-- Role Guard Explanation Banner -->
    <div class="bg-blue-50 border border-blue-200 p-4 rounded-xl text-xs text-blue-900 flex items-start gap-3">
        <i class="fa-solid fa-shield-halved text-blue-600 text-lg mt-0.5"></i>
        <div>
            <h3 class="font-bold">বিজনেস স্যুট অপারেটর সিকিউরিটি গার্ড (FAANG Capability Preset)</h3>
            <p class="text-blue-700 mt-0.5">নিযুক্ত কর্মীরা শুধুমাত্র তাদের নির্দিষ্ট ফেসবুক পেজের মেসেজ, কমেন্ট এবং পোস্ট ম্যানেজ করতে পারবে। কোনো কর্মী অন্য পেজের ডেটা বা অ্যাডমিন সেটিংস দেখতে পারবে না।</p>
        </div>
    </div>

    <!-- Quick Assign Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
        <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-user-plus text-blue-600"></i> কর্মীকে পেজ অ্যাসাইন করুন
        </h3>
        <form onsubmit="window.assignEmployeePage(this); return false;" class="grid grid-cols-1 lg:grid-cols-4 gap-3 text-xs">
            <div>
                <label for="access-emp-id" class="block font-semibold text-gray-700 mb-1">কর্মী নির্বাচন করুন</label>
                <select id="access-emp-id" name="employee_id" required class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                    <option value="">-- কর্মী বাছুন --</option>
                    <?php if (empty($employees)): ?>
                        <option value="" disabled>কোনো সক্রিয় কর্মী নেই (প্রথমে কর্মী তৈরি করুন)</option>
                    <?php else: ?>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?> (<?= htmlspecialchars($emp['email']) ?>)</option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label for="access-page-id" class="block font-semibold text-gray-700 mb-1">ফেসবুক পেজ</label>
                <select id="access-page-id" name="page_id" required class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                    <option value="">-- পেজ বাছুন --</option>
                    <?php foreach ($pages as $pIdx => $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= sprintf('%02d. %s', $pIdx + 1, htmlspecialchars($p['name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="access-role" class="block font-semibold text-gray-700 mb-1">অনুমোদিত ভূমিকা (Role)</label>
                <select id="access-role" name="role" class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                    <option value="operator">অপারেটর (ইনবক্স ও কমেন্ট)</option>
                    <option value="moderator">মডারেটর (ইনবক্স, কমেন্ট ও পোস্ট)</option>
                    <option value="manager">ম্যানেজার (পূর্ণাঙ্গ কন্ট্রোল)</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" id="btn-assign-page" class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-check"></i> পেজ অ্যাক্সেস দিন
                </button>
            </div>
        </form>
    </div>

    <!-- Active Assignments Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-blue-600"></i>
                কর্মী পেজ অ্যাক্সেস লিস্ট (মোট <?= count($assignments) ?>টি)
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[10px] tracking-wider border-b">
                    <tr>
                        <th class="p-3.5 w-12 text-center">#</th>
                        <th class="p-3.5">কর্মীর নাম</th>
                        <th class="p-3.5">ফেসবুক পেজ</th>
                        <th class="p-3.5">অনুমোদিত ভূমিকা</th>
                        <th class="p-3.5">স্ট্যাটাস</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($assignments)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400">
                                কোনো নির্দিষ্ট অ্যাসাইনমেন্ট নেই। উপরে ফর্ম থেকে কর্মীকে পেজ অ্যাসাইন করুন।
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($assignments as $asgIdx => $asg): ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="p-3.5 text-center font-mono font-bold text-gray-500"><?= $asgIdx + 1 ?></td>
                                <td class="p-3.5 font-bold text-gray-900"><?= htmlspecialchars($asg['employee_name']) ?></td>
                                <td class="p-3.5 text-gray-700"><?= htmlspecialchars($asg['page_name']) ?></td>
                                <td class="p-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <?= htmlspecialchars(ucfirst($asg['role'] ?? 'operator')) ?>
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">অ্যাক্টিভ</span>
                                </td>
                                <td class="p-3.5 text-right">
                                    <button type="button" onclick="window.removeEmployeeAssignment(<?= (int)$asg['id'] ?>)" class="px-2.5 py-1 text-rose-600 hover:bg-rose-50 rounded transition text-[11px] font-bold" title="অ্যাক্সেস বাতিল করুন">
                                        <i class="fa-solid fa-trash-can"></i> বাতিল
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
