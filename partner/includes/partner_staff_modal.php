<?php
declare(strict_types=1);

/**
 * Component: Partner Sub-Staff Edit & Page Permissions Modal
 * Strictly < 140 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
?>

<div id="staffModal" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4">
    <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm modal-close-overlay"></div>
    <div class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden text-slate-200">
        
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-800 shrink-0">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-gear text-emerald-400"></i>
                    <span id="staffModalTitle">কর্মী তথ্য ও পেজ পারমিশন</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">আপনার ব্রাঞ্চের বরাদ্দকৃত পেজগুলো থেকে এই কর্মীকে নির্দিষ্ট পেজ অর্পণ করুন।</p>
            </div>
            <button type="button" class="staff-modal-close text-slate-400 hover:text-white p-1 text-lg">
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
                    <label class="block text-xs font-semibold text-slate-300 mb-1">নাম *</label>
                    <input type="text" name="name" id="editStaffName" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">ফোন নাম্বার *</label>
                    <input type="text" name="phone" id="editStaffPhone" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">পদবী (Role) *</label>
                    <select name="role_key" id="editStaffRole" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        <option value="order_manager">অর্ডার ম্যানেজার</option>
                        <option value="tele_sales">টেলিসেলস ও সাপোর্ট</option>
                        <option value="courier_packer">কুরিয়ার প্যাকার</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">মাসিক বেতন (টাকা) *</label>
                    <input type="number" step="100" name="monthly_salary" id="editStaffSalary" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>

            <!-- Optional Password Reset -->
            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <label class="block text-xs font-semibold text-slate-300 mb-1">নতুন পাসওয়ার্ড (পরিবর্তন না করতে চাইলে ফাঁকা রাখুন)</label>
                <input type="password" name="new_password" placeholder="কমপক্ষে ৬ অক্ষর..." class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
            </div>

            <!-- Landing Pages Delegation -->
            <div class="space-y-2 pt-2 border-t border-slate-800">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-pager text-amber-400"></i> বরাদ্দকৃত ল্যান্ডিং পেজসমূহ
                    </span>
                    <span class="text-[11px] text-slate-400">আপনার বরাদ্দকৃত পেজ: <?= count($partnerLps) ?> টি</span>
                </div>
                <?php if (empty($partnerLps)): ?>
                    <p class="text-xs text-amber-400/80 italic p-3 rounded-xl bg-amber-500/10 border border-amber-500/20">ওনার এখনো আপনার অ্যাকাউন্টে কোনো ল্যান্ডিং পেজ বরাদ্দ করেননি। ওনারের সাথে যোগাযোগ করুন।</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto p-2 rounded-xl bg-slate-950 border border-slate-800">
                        <?php foreach ($partnerLps as $lp): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-900 border border-slate-800 hover:border-amber-500/50 cursor-pointer text-xs select-none">
                                <input type="checkbox" name="landing_pages[]" value="<?= (int)$lp['id'] ?>" class="staff-lp-cb h-3.5 w-3.5 rounded border-slate-700 text-amber-500 focus:ring-amber-400">
                                <div class="min-w-0">
                                    <p class="font-bold text-white text-[11px] truncate"><?= htmlspecialchars($lp['title']) ?></p>
                                    <p class="text-[10px] text-slate-400 font-mono truncate"><?= htmlspecialchars($lp['filename']) ?></p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Facebook Pages Delegation -->
            <div class="space-y-2 pt-2 border-t border-slate-800">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-brands fa-facebook text-blue-400"></i> বরাদ্দকৃত ফেসবুক পেজসমূহ
                    </span>
                    <span class="text-[11px] text-slate-400">আপনার বরাদ্দকৃত পেজ: <?= count($partnerFbs) ?> টি</span>
                </div>
                <?php if (empty($partnerFbs)): ?>
                    <p class="text-xs text-blue-400/80 italic p-3 rounded-xl bg-blue-500/10 border border-blue-500/20">ওনার এখনো আপনার অ্যাকাউন্টে কোনো ফেসবুক পেজ বরাদ্দ করেননি। ওনারের সাথে যোগাযোগ করুন।</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto p-2 rounded-xl bg-slate-950 border border-slate-800">
                        <?php foreach ($partnerFbs as $fb): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-900 border border-slate-800 hover:border-blue-500/50 cursor-pointer text-xs select-none">
                                <input type="checkbox" name="fb_pages[]" value="<?= (int)$fb['id'] ?>" class="staff-fb-cb h-3.5 w-3.5 rounded border-slate-700 text-blue-500 focus:ring-blue-400">
                                <div class="min-w-0">
                                    <p class="font-bold text-white text-[11px] truncate"><?= htmlspecialchars($fb['name']) ?></p>
                                    <p class="text-[10px] text-slate-400 font-mono truncate">ID: <?= htmlspecialchars((string)($fb['fb_page_id'] ?? $fb['id'])) ?></p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer Action -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" class="staff-modal-close px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:bg-slate-800 transition">বাতিল</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/30 transition flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>কনফার্ম ও সংরক্ষণ</span>
                </button>
            </div>
        </form>
    </div>
</div>
