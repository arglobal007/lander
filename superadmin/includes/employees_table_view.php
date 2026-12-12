<?php
declare(strict_types=1);

/**
 * Superadmin Employees Explorer Table & Modal Component
 * Modular sub-view extracted from superadmin/employees.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Employees Explorer Table -->
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-950/70 border-b border-slate-800 text-slate-400 font-semibold uppercase text-[10px] tracking-wider">
                    <th class="p-3.5 pl-5">আইডি</th>
                    <th class="p-3.5">স্টাফ ও ইমেইল</th>
                    <th class="p-3.5">স্টোর / টেন্যান্ট</th>
                    <th class="p-3.5">রোল</th>
                    <th class="p-3.5">অ্যাসাইন পেজ</th>
                    <th class="p-3.5">সংশ্লিষ্ট অর্ডার</th>
                    <th class="p-3.5">স্ট্যাটাস</th>
                    <th class="p-3.5 pr-5 text-right">শ্যাডো অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60 text-slate-300">
                <?php if (empty($employees)): ?>
                    <tr>
                        <td colspan="8" class="p-8 text-center text-slate-500 font-semibold">কোনো স্টাফ অ্যাকাউন্ট পাওয়া যায়নি।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employees as $emp): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="p-3.5 pl-5 font-mono text-slate-400 font-bold">#<?= $emp['id'] ?></td>
                            <td class="p-3.5">
                                <div class="font-bold text-white flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-800 text-amber-400 flex items-center justify-center text-[10px] font-black border border-slate-700 shrink-0">
                                        <?= htmlspecialchars(mb_strtoupper(mb_substr((string)$emp['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                    </div>
                                    <span><?= htmlspecialchars($emp['name']) ?></span>
                                </div>
                                <p class="text-[11px] text-slate-400 pl-8"><?= htmlspecialchars($emp['email']) ?></p>
                            </td>
                            <td class="p-3.5">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-800 text-[11px] font-semibold text-slate-300 border border-slate-700">
                                    <i class="fa-solid fa-store text-amber-400 text-[10px]"></i> <?= htmlspecialchars($emp['store_name']) ?>
                                </span>
                            </td>
                            <td class="p-3.5 text-slate-300 font-medium">
                                <?= htmlspecialchars($emp['role_name']) ?>
                            </td>
                            <td class="p-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md whitespace-nowrap bg-purple-500/10 text-purple-300 font-bold border border-purple-500/30">
                                    <i class="fa-solid fa-layer-group text-[10px]"></i> <?= (int)$emp['assigned_pages_count'] ?> টি
                                </span>
                            </td>
                            <td class="p-3.5 font-semibold text-slate-200">
                                <?= number_format((int)$emp['employee_orders_count']) ?> টি
                            </td>
                            <td class="p-3.5">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                    <input type="hidden" name="action" value="toggle_employee_status">
                                    <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= $emp['is_active'] ?>">
                                    <button type="submit" title="স্ট্যাটাস পরিবর্তন করুন" class="px-2 py-0.5 rounded-full text-[10px] font-bold transition <?= (int)$emp['is_active'] === 1 ? 'bg-emerald-500/15 text-emerald-400 hover:bg-rose-500/20 hover:text-rose-400' : 'bg-rose-500/15 text-rose-400 hover:bg-emerald-500/20 hover:text-emerald-400' ?>">
                                        <?= (int)$emp['is_active'] === 1 ? 'ACTIVE (টগল)' : 'INACTIVE (টগল)' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="p-3.5 pr-5 text-right whitespace-nowrap space-x-1">
                                <a href="switch_employee.php?id=<?= $emp['id'] ?>&csrf_token=<?= superadmin_csrf_token() ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 font-black text-xs shadow-md transition active:scale-95" title="এমপ্লয়ি অ্যাকাউন্টে শ্যাডো লগইন করুন (God Mode)">
                                    <i class="fa-solid fa-user-secret"></i>
                                    <span>শ্যাডো সুইচ</span>
                                </a>
                                <button type="button" onclick="confirmDeleteEmployee(<?= (int)$emp['id'] ?>, '<?= htmlspecialchars(addslashes($emp['name'])) ?>')" title="স্টাফ একাউন্ট স্থায়ীভাবে মুছে ফেলুন" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white transition border border-rose-500/30 text-xs font-semibold">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Delete Employee Confirmation -->
<div id="modalDeleteEmp" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4 hidden">
    <div class="bg-slate-900 border border-rose-500/40 rounded-2xl max-w-sm w-full p-5 shadow-2xl space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-rose-400 flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i> স্টাফ ডিলিট নিশ্চিতকরণ
            </h3>
            <button type="button" onclick="document.getElementById('modalDeleteEmp').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p class="text-xs text-slate-300">আপনি কি নিশ্চিতভাবে এই কর্মীর একাউন্ট ও ল্যান্ডিং পেজ অ্যাসাইনমেন্ট মুছে ফেলতে চান?</p>
        <div class="p-2.5 bg-rose-500/10 border border-rose-500/30 rounded-xl">
            <p class="font-bold text-white text-xs" id="delete_emp_name">—</p>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="delete_employee">
            <input type="hidden" name="employee_id" id="delete_emp_id" value="">
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalDeleteEmp').classList.add('hidden')" class="flex-1 py-2 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:text-white">বাতিল</button>
                <button type="submit" class="flex-1 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-black shadow-lg transition">🗑️ ডিলিট করুন</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDeleteEmployee(id, name) {
    document.getElementById('delete_emp_id').value = id;
    document.getElementById('delete_emp_name').innerText = name + ' (#' + id + ')';
    document.getElementById('modalDeleteEmp').classList.remove('hidden');
}
</script>
