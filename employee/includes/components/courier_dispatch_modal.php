<?php
declare(strict_types=1);

/**
 * Employee Quick Courier Dispatch Modal Component
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 */

$modalBranches = [];
if (!empty($pdo) && !empty($employeeId)) {
    require_once __DIR__ . '/../../../includes/services/employee_branch_access_service.php';
    $tId = (int)($employee['tenant_id'] ?? 1);
    $modalBranches = EmployeeBranchAccessService::getAccessibleBranches($pdo, (int)$employeeId, $tId > 0 ? $tId : 1);
}
?>
<div id="courierDispatchModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs hidden z-50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-gray-100 dark:border-slate-800 flex flex-col">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-purple-600 via-indigo-600 to-purple-700 text-white px-5 py-4 flex justify-between items-center">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-lg shadow-xs">
                    <i class="fas fa-paper-plane"></i>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold flex items-center gap-1.5">
                        <span>কুরিয়ারে পার্সেল বুকিং</span>
                    </h2>
                    <p class="text-[11px] text-purple-100" id="dispatchModalSubtitle">অর্ডার বুকিং কনফার্ম করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeCourierDispatchModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Form Body -->
        <form id="courierDispatchForm" onsubmit="submitCourierDispatch(event)" class="p-5 space-y-4 text-xs">
            <input type="hidden" id="dispatchOrderId" value="">

            <!-- Provider Selection -->
            <div>
                <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">কুরিয়ার সার্ভিস বাছাই করুন:</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-2.5 border-2 border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 rounded-xl cursor-pointer">
                        <input type="radio" name="dispatchProvider" value="steadfast" checked class="text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <p class="font-black text-gray-800 dark:text-slate-100">Steadfast</p>
                            <p class="text-[10px] text-gray-500 dark:text-slate-400">স্ট্যান্ডার্ড হোম ডেলিভারি</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 border border-gray-200 dark:border-slate-700 dark:bg-slate-800 hover:border-red-400 rounded-xl cursor-pointer">
                        <input type="radio" name="dispatchProvider" value="pathao" class="text-red-600 focus:ring-red-500">
                        <div>
                            <p class="font-black text-gray-800 dark:text-slate-100">Pathao Aladdin</p>
                            <p class="text-[10px] text-gray-500 dark:text-slate-400">অন-ডিমান্ড এক্সপ্রেস</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Branch & Store Selector -->
            <div>
                <label for="dispatchBranchSelect" class="block font-bold text-gray-700 dark:text-slate-300 mb-1">
                    <i class="fas fa-store-alt text-purple-600 mr-1"></i>প্রেরক ব্রাঞ্চ ও স্টোর নির্বাচন করুন:
                </label>
                <select id="dispatchBranchSelect" name="dispatch_branch" class="w-full px-3 py-2 border border-purple-200 dark:border-slate-700 rounded-xl text-xs bg-purple-50/40 dark:bg-slate-800 text-gray-800 dark:text-slate-100 font-semibold focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <?php if (!empty($modalBranches)): ?>
                        <?php foreach ($modalBranches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" data-store-id="<?= (int)$b['pathao_store_id'] ?>" data-is-jashore="<?= !empty($b['is_jashore']) ? '1' : '0' ?>" <?= !empty($b['is_jashore']) ? 'selected' : '' ?>>
                                🏢 <?= htmlspecialchars($b['display_label']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="1" data-store-id="258728" data-is-jashore="1" selected>🏢 Misty Rani Shop (Jashore) [যশোর - ডিফল্ট]</option>
                    <?php endif; ?>
                </select>
                <p class="text-[10px] text-gray-400 mt-1 flex items-center gap-1">
                    <i class="fas fa-shield-alt text-emerald-500"></i>
                    <span>আপনার অনুমোদিত ব্রাঞ্চেই পার্সেল বুক হবে (যশোর সবার জন্য উন্মুক্ত)।</span>
                </p>
            </div>

            <!-- Delivery Note -->
            <div>
                <label for="dispatchNoteInput" class="block font-bold text-gray-700 dark:text-slate-300 mb-1">ডেলিভারি নোট / স্পেশাল ইনস্ট্রাকশন (ঐচ্ছিক):</label>
                <input type="text" id="dispatchNoteInput" name="dispatch_note" autocomplete="off" placeholder="যেমন: সন্ধ্যায় ডেলিভারি করবেন, কাস্টমার খুলে দেখে নিবেন" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-purple-500">
            </div>

            <!-- Footer Actions -->
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeCourierDispatchModal()" class="px-4 py-2 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-slate-300 rounded-xl font-bold transition cursor-pointer">
                    বাতিল
                </button>
                <button type="submit" id="dispatchSubmitBtn" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check"></i>
                    <span>বুকিং কনফার্ম করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
