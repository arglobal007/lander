<?php
declare(strict_types=1);

/**
 * Campaigns Drawer Modal Component
 * Extracted from ad_accounts_view.php (Rule 3 Modularization: < 30 lines).
 */
?>
<!-- Campaigns Drawer Modal -->
<div id="campaignsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-3xl p-6 shadow-2xl relative max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h3 id="campaignsModalTitle" class="font-extrabold text-base text-white">ক্যাম্পেইন তালিকা</h3>
                <p id="campaignsModalSubtitle" class="text-xs text-slate-400"></p>
            </div>
            <button type="button" onclick="closeCampaignsModal()" class="text-slate-400 hover:text-white p-1 text-base">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div id="campaignsListContainer" class="mt-4 overflow-y-auto flex-1 space-y-2">
            <div class="text-center py-10 text-slate-500 text-xs">লোড হচ্ছে...</div>
        </div>
    </div>
</div>
