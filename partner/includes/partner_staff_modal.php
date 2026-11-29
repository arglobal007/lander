<?php
declare(strict_types=1);

/**
 * Component: Partner Sub-Staff Edit & Page Permissions Modal
 * Light Theme (Admin Aligned) - Strictly < 135 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */
?>

<div id="staffModal" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs modal-close-overlay"></div>
    <div class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-white border border-stone-200 shadow-2xl overflow-hidden text-slate-800">
        
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-stone-200 bg-stone-50/70 shrink-0">
            <div>
                <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-user-gear text-amber-500"></i>
                    <span id="staffModalTitle">কর্মী তথ্য ও পেজ পারমিশন</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">আপনার ব্রাঞ্চের বরাদ্দকৃত পেজগুলো থেকে এই কর্মীকে নির্দিষ্ট পেজ অর্পণ করুন।</p>
            </div>
            <button type="button" class="staff-modal-close text-slate-400 hover:text-slate-700 p-1 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Scrollable Body -->
        <form method="POST" id="staffEditForm" class="flex-1 overflow-y-auto p-6 space-y-5">
            <input type="hidden" name="action" value="update_staff_permissions">
            <input type="hidden" name="staff_id" id="editStaffId" value="">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">

            <!-- Basic Details -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">নাম *</label>
                    <input type="text" name="name" id="editStaffName" required class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ফোন নাম্বার *</label>
                    <input type="text" name="phone" id="editStaffPhone" required class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">পদবী (Role) *</label>
                    <select name="role_key" id="editStaffRole" class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                        <option value="order_manager">অর্ডার ম্যানেজার</option>
                        <option value="tele_sales">টেলিসেলস ও সাপোর্ট</option>
                        <option value="courier_packer">কুরিয়ার প্যাকার</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">মাসিক বেতন (টাকা) *</label>
                    <input type="number" step="100" name="monthly_salary" id="editStaffSalary" required class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                </div>
            </div>

            <!-- Optional Password Reset -->
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                <label class="block text-xs font-bold text-slate-700 mb-1">নতুন পাসওয়ার্ড (পরিবর্তন না করতে চাইলে ফাঁকা রাখুন)</label>
                <input type="password" name="new_password" placeholder="কমপক্ষে ৬ অক্ষর..." class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <!-- Landing Pages Delegation -->
            <div class="space-y-2 pt-2 border-t border-stone-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-pager text-amber-500"></i> বরাদ্দকৃত ল্যান্ডিং পেজসমূহ
                    </span>
                    <span class="text-[11px] text-slate-500 font-semibold">আপনার পেজ: <?= count($partnerLps) ?> টি</span>
                </div>
                <?php if (empty($partnerLps)): ?>
                    <p class="text-xs text-amber-900 italic p-3 rounded-xl bg-amber-50 border border-amber-200">ওনার এখনো আপনার অ্যাকাউন্টে কোনো ল্যান্ডিং পেজ বরাদ্দ করেননি।</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto p-2 rounded-xl bg-stone-50 border border-stone-200">
                        <?php foreach ($partnerLps as $lp): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-stone-200 hover:border-amber-400 hover:bg-amber-50/40 cursor-pointer text-xs select-none shadow-2xs transition">
                                <input type="checkbox" name="landing_pages[]" value="<?= (int)$lp['id'] ?>" class="staff-lp-cb h-3.5 w-3.5 rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 text-[11px] truncate"><?= htmlspecialchars($lp['title']) ?></p>
                                    <p class="text-[10px] text-slate-500 font-mono truncate"><?= htmlspecialchars($lp['filename']) ?></p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Facebook Pages Delegation -->
            <div class="space-y-2 pt-2 border-t border-stone-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-brands fa-facebook text-blue-600"></i> বরাদ্দকৃত ফেসবুক পেজসমূহ
                    </span>
                    <span class="text-[11px] text-slate-500 font-semibold">আপনার পেজ: <?= count($partnerFbs) ?> টি</span>
                </div>
                <?php if (empty($partnerFbs)): ?>
                    <p class="text-xs text-blue-900 italic p-3 rounded-xl bg-blue-50 border border-blue-200">ওনার এখনো আপনার অ্যাকাউন্টে কোনো ফেসবুক পেজ বরাদ্দ করেননি।</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto p-2 rounded-xl bg-stone-50 border border-stone-200">
                        <?php foreach ($partnerFbs as $fb): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-stone-200 hover:border-blue-400 hover:bg-blue-50/40 cursor-pointer text-xs select-none shadow-2xs transition">
                                <input type="checkbox" name="fb_pages[]" value="<?= (int)$fb['id'] ?>" class="staff-fb-cb h-3.5 w-3.5 rounded border-stone-300 text-blue-600 focus:ring-blue-500">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 text-[11px] truncate"><?= htmlspecialchars($fb['name']) ?></p>
                                    <p class="text-[10px] text-slate-500 font-mono truncate">ID: <?= htmlspecialchars((string)($fb['fb_page_id'] ?? $fb['id'])) ?></p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer Action -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-stone-200">
                <button type="button" class="staff-modal-close px-4 py-2 rounded-xl border border-stone-300 text-xs font-bold text-slate-700 bg-stone-100 hover:bg-stone-200 transition cursor-pointer">বাতিল</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold shadow-md shadow-amber-500/20 transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>কনফার্ম ও সংরক্ষণ</span>
                </button>
            </div>
        </form>
    </div>
</div>
