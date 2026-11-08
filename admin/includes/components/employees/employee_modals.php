<?php
declare(strict_types=1);
// Employee Modals Component
?>
<!-- Employee Live Dashboard Modal -->
<div id="employeeDashboardModal" class="fixed inset-0 z-[60] hidden items-stretch justify-center p-2 sm:p-4">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-xs" data-dashboard-overlay="true"></div>
    <div class="relative mx-auto flex h-full w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-stone-200 px-5 py-4 bg-stone-50">
            <div>
                <h2 id="employeeDashboardTitle" class="text-lg md:text-xl font-bold text-slate-900">Employee Dashboard</h2>
                <p id="employeeDashboardSubtitle" class="text-xs text-slate-500">Select an employee to load their dashboard.</p>
            </div>
            <button type="button" class="dashboard-modal-close rounded-xl p-2 text-slate-400 hover:bg-stone-200 hover:text-slate-700 transition cursor-pointer">
                <span class="sr-only">Close dashboard modal</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div id="employeeDashboardContent" class="flex-1 overflow-y-auto bg-stone-50/50 p-4 md:p-6 text-sm text-slate-500">
            Select an employee to load their dashboard.
        </div>
    </div>
</div>
<!-- Add / Edit Employee Modal -->
<div id="employeeModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-2 sm:p-4 overflow-hidden">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-xs modal-close-overlay"></div>
    <div class="relative w-full max-w-2xl flex flex-col rounded-2xl sm:rounded-3xl bg-white shadow-2xl border border-stone-200 overflow-hidden" style="height: min(92vh, 850px); max-height: min(92vh, 850px);">
        <!-- Sticky Modal Header -->
        <div class="flex items-start justify-between border-b border-stone-100 px-4 py-3.5 sm:px-6 sm:py-4 bg-stone-50/80 shrink-0">
            <div>
                <h2 id="employeeModalTitle" class="text-base sm:text-lg md:text-xl font-bold text-slate-900">Add New Employee</h2>
                <p id="employeeModalSubtitle" class="text-[11px] sm:text-xs text-slate-500 mt-0.5">এমপ্লয়িরা শুধুমাত্র আপনার নির্ধারিত ল্যান্ডিং পেজের অর্ডারই দেখতে পারবে।</p>
            </div>
            <button type="button" class="modal-close text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-stone-200 transition cursor-pointer">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form id="employeeForm" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
            <input type="hidden" name="action" id="employeeActionField" value="create_employee">
            <input type="hidden" name="employee_id" id="employeeIdField" value="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($employeesCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <!-- Scrollable Content Body -->
            <div class="flex-1 overflow-y-auto overscroll-contain min-h-0 px-4 py-4 sm:px-6 sm:py-5 space-y-4" style="-webkit-overflow-scrolling: touch;">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="employeeName" class="text-xs font-bold text-slate-700">নাম (Full Name)</label>
                        <input id="employeeName" name="name" type="text" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                    </div>
                    <div>
                        <label for="employeeEmail" class="text-xs font-bold text-slate-700">ইমেইল (Email)</label>
                        <input id="employeeEmail" name="email" type="email" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="employeeRole" class="text-xs font-bold text-slate-700">রোল (Role)</label>
                        <select id="employeeRole" name="role" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200 bg-white">
                            <option value="">একটি রোল সিলেক্ট করুন</option>
                            <?php foreach ($employeeRoleOptions as $roleKey => $roleLabel): ?>
                                <option value="<?php echo htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="partnerRoleLockedBadge" class="hidden mt-1 p-2 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-950 font-black text-xs flex items-center gap-2">
                            <i class="fa-solid fa-handshake-angle text-emerald-700"></i>
                            <span>🤝 Franchise Partner (ফ্র্যাঞ্চাইজি পার্টনার • ব্রাঞ্চ ওনার)</span>
                        </div>
                    </div>
                    <div id="passwordFieldGroup">
                        <div class="flex items-center justify-between">
                            <label for="employeePassword" id="passwordLabel" class="text-xs font-bold text-slate-700">পাসওয়ার্ড</label>
                            <button type="button" id="togglePasswordVisibility" class="text-xs text-amber-700 hover:text-amber-800 font-bold transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                                <span id="togglePasswordText">Show</span>
                            </button>
                        </div>
                        <div class="relative mt-1">
                            <input id="employeePassword" name="password" type="password" autocomplete="new-password" minlength="6" required class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200" placeholder="Min 6 characters">
                        </div>
                        <p id="passwordHelpText" class="mt-1 text-[11px] text-slate-400">নতুন কর্মীর জন্য লগইন পাসওয়ার্ড দিন।</p>
                    </div>
                </div>
                <!-- Parent Partner Team Hierarchy Selector -->
                <?php if (!empty($isPartnerUser)): ?>
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 flex items-center justify-between shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shadow-xs">
                            <i class="fa-solid fa-store"></i>
                        </span>
                        <div>
                            <span class="text-xs font-black text-indigo-950">টিম ও ব্রাঞ্চ অ্যাসাইনমেন্ট</span>
                            <p class="text-[11px] font-bold text-indigo-700">কোঠুরাকান্দি ব্রাঞ্চ (<?= htmlspecialchars($currentAdmin['name'] ?? 'পার্টনার') ?>)</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-200 text-indigo-900 border border-indigo-300">টিম মেম্বার</span>
                </div>
                <input type="hidden" name="parent_employee_id" id="employeeParentPartner" value="<?= (int)$partnerScopeId ?>">
                <?php else: ?>
                <div id="parentPartnerGroup">
                    <label for="employeeParentPartner" class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-users text-purple-600"></i> মূল পার্টনার / টিম (Parent Partner Team)
                    </label>
                    <select id="employeeParentPartner" name="parent_employee_id" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-xs font-bold focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-200 bg-white">
                        <option value="">-- কোনো পার্টনারের অধীনে নয় (সরাসরি ওনার) --</option>
                        <?php
                        $allPartners = $pdo->query("SELECT id, name, profit_share_pct FROM employees WHERE is_partner = 1 AND tenant_id = " . (int)$currTid)->fetchAll(PDO::FETCH_ASSOC) ?: [];
                        foreach ($allPartners as $ep): ?>
                            <option value="<?= (int)$ep['id'] ?>"><?= htmlspecialchars($ep['name'], ENT_QUOTES, 'UTF-8') ?> (<?= (float)$ep['profit_share_pct'] ?>% পার্টনার)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (empty($isPartnerUser)): ?>
                <!-- Franchise Partner Toggle & Deal Settings -->
                <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-3 sm:p-3.5 space-y-2.5">
                    <label class="flex items-center justify-between cursor-pointer select-none">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-amber-500 text-white flex items-center justify-center text-xs">
                                <i class="fa-solid fa-handshake"></i>
                            </span>
                            <div>
                                <span class="text-xs font-black text-slate-800">ফ্র্যাঞ্চাইজি পার্টনার (Managing Partner)</span>
                                <p class="text-[10px] text-slate-500">পার্টনার তার নির্ধারিত পেজের ৫০%/৭০% প্রফিট ও নিজস্ব টিম পরিচালনা করবে</p>
                            </div>
                        </div>
                        <input type="checkbox" id="employeeIsPartner" name="is_partner" value="1" onchange="document.getElementById('partnerDealFields').classList.toggle('hidden', !this.checked)" class="h-4 w-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500 cursor-pointer">
                    </label>
                    <div id="partnerDealFields" class="hidden pt-2 border-t border-amber-200/80 grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">প্রফিট শেয়ার (%)</label>
                            <div class="relative">
                                <input type="number" step="0.1" min="1" max="100" id="employeeProfitShare" name="profit_share_pct" value="50.0" class="w-full rounded-xl border border-stone-300 px-3 py-1.5 text-xs font-mono font-bold focus:border-amber-500 bg-white">
                                <span class="absolute right-2.5 top-1.5 text-xs font-bold text-slate-400">%</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">চুক্তির নোট (ঐচ্ছিক)</label>
                            <input type="text" id="employeeDealNotes" name="deal_notes" placeholder="উদা: ৫০% পার্টনার চুক্তি" class="w-full rounded-xl border border-stone-300 px-3 py-1.5 text-xs focus:border-amber-500 bg-white">
                        </div>
                        <div class="col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-bold text-slate-700">
                                    <i class="fa-solid fa-truck-fast text-amber-600 mr-1"></i> নির্ধারিত কুরিয়ার পিকআপ স্টোর (Pathao Store)
                                </label>
                                <a href="district_franchise_hub.php" target="_blank" class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 transition flex items-center gap-1">
                                    <i class="fa-solid fa-plus-circle"></i> ব্রাঞ্চ হাব / নতুন ব্রাঞ্চ
                                </a>
                            </div>
                            <select id="employeePathaoStore" name="pathao_store_id" class="w-full rounded-xl border border-stone-300 px-3 py-1.5 text-xs font-bold focus:border-amber-500 bg-white">
                                <option value="">-- সেন্ট্রাল / অটো রিজলভ --</option>
                                <?php if (!empty($availableBranches)): ?>
                                    <?php foreach ($availableBranches as $br): ?>
                                        <?php $stId = (int)($br['pathao_store_id'] ?? 0); if ($stId <= 0) continue; ?>
                                        <option value="<?= (int)($br['pathao_store_id'] ?? 0) ?>" data-branch-id="<?= (int)$br['id'] ?>">
                                            <?= htmlspecialchars($br['branch_name']) ?> (Store #<?= (int)($br['pathao_store_id'] ?? 0) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <p class="text-[10px] text-slate-400 mt-0.5">এই পার্টনারের পার্সেল স্বয়ংক্রিয়ভাবে পাঠাও-এর এই স্টোরে বুক হবে এবং কুরিয়ারের কল পার্টনারের কাছে যাবে।</p>
                        </div>
                        <div class="col-span-2 pt-2 border-t border-amber-200/80">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-bold text-slate-700">
                                    <i class="fa-solid fa-boxes-stacked text-amber-600 mr-1"></i> অনুমোদিত প্রোডাক্টসমূহ (Whitelisted Products)
                                </label>
                                <span class="text-[9px] text-slate-400">খালি রাখলে সব প্রোডাক্ট অনুমোদিত</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-28 overflow-y-auto p-1.5 bg-white rounded-xl border border-stone-200">
                                <?php if (!empty($availableProducts)): ?>
                                    <?php foreach ($availableProducts as $prod): ?>
                                        <label class="flex items-center gap-1.5 p-1 rounded-lg border border-stone-100 hover:border-amber-300 hover:bg-amber-50/40 cursor-pointer text-xs select-none">
                                            <input type="checkbox" name="partner_products[]" value="<?= (int)$prod['id'] ?>" class="partner-prod-cb h-3.5 w-3.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                            <span class="font-bold text-slate-800 text-[11px] truncate"><?= htmlspecialchars($prod['name']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-[10px] text-slate-400 italic col-span-2">কোনো প্রোডাক্ট পাওয়া যায়নি</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="space-y-2.5 pt-1">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-stone-100 pb-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-800">Landing Page Access (ল্যান্ডিং পেজ এক্সেস)</span>
                                <span id="lpSelectedBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800">
                                    0 টি সিলেক্টেড
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">যে যে পেজে টিক দেবেন, শুধুমাত্র সেই পেজের অর্ডারগুলোই এই এমপ্লয়ির ড্যাশবোর্ডে শো করবে।</p>
                        </div>
                        <div class="flex items-center gap-1.5 self-start sm:self-auto">
                            <button type="button" id="lpSelectAllBtn" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 transition active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-check-double text-[10px]"></i> সিলেক্ট অল
                            </button>
                            <button type="button" id="lpDeselectAllBtn" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg bg-stone-100 text-slate-600 hover:bg-stone-200 transition active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-xmark text-[10px]"></i> আন-সিলেক্ট
                            </button>
                        </div>
                    </div>
                    <!-- Instant Live Search Filter -->
                    <div class="relative">
                        <label for="lpSearchInput" class="sr-only">ল্যান্ডিং পেজ খুঁজুন</label>
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="lpSearchInput" placeholder="পেজের নাম বা ফাইল দিয়ে দ্রুত খুঁজুন..." autocomplete="off" aria-label="ল্যান্ডিং পেজ খুঁজুন" class="w-full pl-8.5 pr-3 py-2 text-xs rounded-xl border border-stone-200 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 focus:outline-none transition">
                    </div>
                    <!-- Scrollable Checkbox Card List -->
                    <div id="lpCheckboxContainer" class="max-h-48 sm:max-h-52 overflow-y-auto space-y-1.5 pr-1 border border-stone-200 rounded-xl p-2 bg-stone-50/50">
                        <?php if (empty($landingPages)): ?>
                            <div class="text-center py-6 text-xs text-rose-500 font-medium">কোনো ল্যান্ডিং পেজ পাওয়া যায়নি। আগে ল্যান্ডিং পেজ তৈরি করুন।</div>
                        <?php else: ?>
                            <?php foreach ($landingPages as $page): ?>
                                <label class="lp-item-card flex items-center justify-between p-2 rounded-lg border border-stone-200 bg-white hover:border-amber-300 hover:bg-amber-50/30 transition cursor-pointer select-none group" data-title="<?php echo strtolower(htmlspecialchars($page['title'] . ' ' . $page['filename'], ENT_QUOTES, 'UTF-8')); ?>">
                                    <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                        <input type="checkbox" name="landing_pages[]" value="<?php echo (int)$page['id']; ?>" class="lp-checkbox h-4 w-4 rounded border-stone-300 text-amber-600 focus:ring-amber-500 cursor-pointer">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800 truncate group-hover:text-amber-700 transition"><?php echo htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p class="text-[11px] text-slate-400 font-mono truncate"><?php echo htmlspecialchars($page['filename'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        </div>
                                    </div>
                                    <span class="lp-status-pill text-[10px] font-bold px-1.5 py-0.5 rounded text-slate-400 group-hover:text-amber-600 transition">অ্যাসাইন করুন</span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- Component: Facebook Pages Checklist -->
                <?php require_once __DIR__ . '/employee_fb_modal_section.php'; ?>
            </div>
            <!-- Permanent Sticky Action Footer (Always 100% visible on Mobile & Desktop) -->
            <div class="flex items-center justify-between gap-2.5 px-4 py-3 sm:px-6 sm:py-3.5 border-t border-stone-200 bg-stone-50/95 backdrop-blur-sm shrink-0 shadow-xs">
                <span id="lpFooterSelectedCount" class="text-xs font-bold text-slate-600 hidden sm:inline-block"></span>
                <div class="flex items-center justify-end gap-2 w-full sm:w-auto">
                    <button type="button" class="modal-close flex-1 sm:flex-initial rounded-xl border border-stone-300 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-stone-100 transition active:scale-95 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="employeeSubmitBtn" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-orange-600 px-5 py-2.5 text-xs sm:text-sm font-extrabold text-white hover:from-amber-600 hover:to-orange-700 shadow-md shadow-orange-500/20 transition active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-circle-check text-xs"></i>
                        <span id="employeeSubmitBtnText">কনফার্ম ও সংরক্ষণ</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- Delete Employee Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-3 sm:p-4">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-xs modal-close-overlay"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-stone-100">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">এমপ্লয়ি অপসারণ</h2>
                <p class="text-xs text-slate-500">এই অ্যাকশনটি সম্পাদন করলে সাথে সাথে কর্মীর লগইন অ্যাক্সেস বাতিল হয়ে যাবে।</p>
            </div>
            <button type="button" class="delete-modal-close text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 font-medium">
            আপনি কি নিশ্চিত যে <span id="deleteEmployeeName" class="font-bold"></span> কে ডিলিট করতে চান?
        </div>
        <form id="deleteEmployeeForm" method="POST" class="mt-5 space-y-4">
            <input type="hidden" name="action" value="delete_employee">
            <input type="hidden" name="employee_id" id="deleteEmployeeIdField" value="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($employeesCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" class="delete-modal-close rounded-xl border border-stone-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-stone-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 shadow-sm transition active:scale-95 cursor-pointer">
                    Delete Employee
                </button>
            </div>
        </form>
    </div>
</div>