<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/status_reasons_helper.php';
?>
<!-- Status Reason Modal (Hold / Cancel Reason Picker) -->
<div id="statusReasonModal" class="fixed inset-0 flex items-start justify-center p-2 sm:p-4 bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden overscroll-contain" onclick="if (event.target === this) cancelStatusModal();" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100% !important; z-index: 100005 !important; flex-direction: column !important; align-items: center !important; justify-content: flex-start !important; padding: 12px 10px !important; overflow: hidden !important; touch-action: pan-y; display: none;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200/90 dark:border-slate-800 max-w-md w-full p-4 sm:p-5 shadow-2xl space-y-3.5 sm:space-y-4 mx-auto" style="width: min(96vw, 480px) !important; max-width: 96vw !important; max-height: calc(100% - 12px) !important; margin: 0 auto !important; transform: none !important; left: auto !important; right: auto !important; overflow-y: auto;">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-800 pb-3">
            <div>
                <h3 id="statusModalTitle" class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i id="statusModalIcon" class="fas fa-question-circle text-orange-500"></i>
                    <span id="statusModalActionText">কারণ নির্বাচন করুন</span>
                </h3>
                <p id="statusModalSubtitle" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">অর্ডার #12345</p>
            </div>
            <button type="button" onclick="cancelStatusModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg">&times;</button>
        </div>

        <!-- Preset Reason Options -->
        <div class="space-y-2">
            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">কারণ নির্বাচন করুন:</p>
            <div id="statusReasonsList" class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                <!-- Injected via JS based on on_hold or canceled -->
            </div>
        </div>

        <!-- Custom Note Input -->
        <div id="customReasonWrapper" class="pt-1">
            <label for="statusCustomNote" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">অতিরিক্ত নোট / বিস্তারিত (ঐচ্ছিক):</label>
            <input type="text" id="statusCustomNote" name="custom_note" autocomplete="off" placeholder="কোনো নির্দিষ্ট নোট থাকলে লিখুন..." class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-gray-200 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-orange-400">
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-slate-800">
            <button type="button" onclick="cancelStatusModal()" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
                বাতিল
            </button>
            <button type="button" id="confirmStatusBtn" onclick="submitStatusWithReason()" class="px-4 py-2 text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-xl shadow-sm transition">
                নিশ্চিত করুন
            </button>
        </div>
    </div>
</div>
<script>
window.STATUS_REASONS = {
    on_hold: <?= json_encode(EmployeeStatusReasons::HOLD_REASONS, JSON_UNESCAPED_UNICODE) ?>,
    canceled: <?= json_encode(EmployeeStatusReasons::CANCEL_REASONS, JSON_UNESCAPED_UNICODE) ?>
};
</script>
