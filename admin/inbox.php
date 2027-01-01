<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
InboxService::ensureSchema($pdo);
AiKnowledgeService::ensureSchema($pdo);

// FAANG Instant Hydration: Preload conversations up-front so tabs open in 0ms
$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$inboxFilters = ['status' => 'open', 'channel' => 'all'];
if ($isPartnerUser) {
    $partnerId = (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']);
    require_once dirname(__DIR__) . '/includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
    $teamIds = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));
    $inboxFilters['assigned_employee_ids'] = $teamIds;
}
$preloadedConversations = InboxService::getConversations($pdo, $tenantId, $inboxFilters);
$initialActiveConv = !empty($preloadedConversations) ? $preloadedConversations[0] : null;
$preloadedMessages = [];
$preloadedDossier = [];
if ($initialActiveConv) {
    $preloadedMessages = InboxService::getMessages($pdo, $tenantId, (int)$initialActiveConv['id']);
    $preloadedDossier = InboxService::getCustomerDossier($pdo, $tenantId, $initialActiveConv['customer_phone'] ?? null, (int)$initialActiveConv['id']);
}

$pageTitle = 'Omni Inbox (সব ইনবক্স এক জায়গায়) | Admin';
require_once __DIR__ . '/includes/header.php';
?>

<style>
html[data-inbox-chat="true"] #vipMobileBottomNav { display: none !important; }
@media (min-width: 1024px) {
    .inbox-side-col { width: 224px !important; }
    #inboxWorkspace { height: calc(100vh - 195px) !important; min-height: 520px !important; }
}
</style>
<div class="p-2.5 sm:p-6 max-w-[1600px] mx-auto">
    <!-- Header Banner (Ultra-compact on mobile; hidden while chatting on <lg) -->
    <div id="inboxPageBanner" class="mb-2 sm:mb-4 flex lg:flex flex-row flex-wrap items-center justify-between gap-2 sm:gap-3">
        <div class="min-w-0">
            <div class="hidden sm:flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                    <i class="fa-solid fa-satellite-dish animate-pulse"></i> LIVE OMNICHANNEL RADAR
                </span>
                <span class="text-xs text-slate-400">• ৫টি চ্যানেল</span>
            </div>
            <h1 class="text-sm sm:text-2xl font-black text-slate-900 flex items-center gap-1.5 sm:gap-2 truncate">
                <i class="fa-solid fa-comments text-emerald-600"></i>
                <span>সোশ্যাল ইনবক্স</span><span class="hidden sm:inline"> ও এআই সেলস ডেস্ক</span>
            </h1>
        </div>
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <?php if (empty($isPartnerUser) && empty($currentAdmin['is_employee'])): ?>
            <button type="button" onclick="InboxWhatsApp.openModal()" class="px-2.5 sm:px-3 py-1 sm:py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[11px] sm:text-xs font-bold transition flex items-center gap-1 shadow-xs" title="মেটা হোয়াটসঅ্যাপ ক্লাউড এপিআই কনফিগারেশন ও টেস্ট">
                <i class="fa-brands fa-whatsapp text-white text-xs sm:text-sm"></i> <span>WhatsApp</span><span class="hidden sm:inline"> কানেক্ট</span>
            </button>
            <?php endif; ?>
            <button type="button" id="btnLiveSync" onclick="InboxDesk.triggerLiveSync()" class="px-2.5 sm:px-3 py-1 sm:py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-[11px] sm:text-xs font-bold transition flex items-center gap-1 shadow-xs" title="ফেসবুক ও সোশ্যাল চ্যানেল থেকে সরাসরি নতুন মেসেজ সিঙ্ক করুন">
                <i class="fa-solid fa-rotate text-emerald-400"></i> <span>লাইভ সিঙ্ক</span>
            </button>
            <span class="text-xs text-slate-500 font-medium hidden sm:inline">ইনবক্স জিরো (Inbox Zero) ফিলোসফি সক্রিয়</span>
        </div>
    </div>

    <!-- 3-Column Inbox Grid (App-like Tabbed Workspace on Phone/Tablet, 3-Col on Desktop) -->
    <div id="inboxWorkspace" style="height: calc(100vh - 150px);" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col lg:flex-row min-h-[480px]">
        <!-- Mobile & Tablet 3-Pane Switcher -->
        <div class="lg:hidden grid grid-cols-3 gap-1 p-1.5 bg-slate-100 border-b border-slate-200 shrink-0 text-[11px] font-bold">
            <button type="button" id="mobTabList" onclick="InboxDesk.setMobileView('list')" class="py-1.5 px-2 rounded-xl bg-white text-slate-900 shadow-xs flex items-center justify-center gap-1 cursor-pointer">
                <i class="fa-solid fa-list text-emerald-600"></i> <span>চ্যাট লিস্ট</span>
            </button>
            <button type="button" id="mobTabChat" onclick="InboxDesk.setMobileView('chat')" class="py-1.5 px-2 rounded-xl text-slate-600 flex items-center justify-center gap-1 cursor-pointer">
                <i class="fa-solid fa-comments text-blue-500"></i> <span>মেসেজ</span>
            </button>
            <button type="button" id="mobTabDossier" onclick="InboxDesk.setMobileView('dossier')" class="py-1.5 px-2 rounded-xl text-slate-600 flex items-center justify-center gap-1 cursor-pointer">
                <i class="fa-solid fa-address-card text-purple-600"></i> <span>৩৬০° / AI</span>
            </button>
        </div>

        <!-- Col 1: Conversations List & Triage Bar Component -->
        <?php require __DIR__ . '/includes/components/inbox/inbox_conversation_sidebar.php'; ?>


        <!-- Col 2: Active Chat View (Flex-1) -->
        <div id="inboxColChat" class="hidden lg:flex flex-1 min-w-0 min-h-0 overflow-hidden flex-col bg-slate-100/50">
            <!-- Active Conversation Top Bar (Sticky inside Col 2) -->
            <div id="inboxActiveHeader" class="p-2.5 sm:p-3.5 bg-white border-b border-slate-200 flex items-center justify-between min-h-[56px] shrink-0">
                <div class="text-xs text-slate-400">কোনো চ্যাট সিলেক্ট করা হয়নি</div>
            </div>

            <!-- Message Stream -->
            <div id="inboxMessageStream" class="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 space-y-3">
                <div class="p-8 text-center text-slate-400 text-xs">চ্যাট সিলেক্ট করুন</div>
            </div>

            <!-- Composer Area with Optional Saved Replies Popover -->
            <div class="relative bg-white border-t border-slate-200 shrink-0" x-data="{ quickOpen: false }" @click.away="quickOpen = false" @keydown.escape.window="quickOpen = false">
                <!-- Optional Saved Replies Popover (Opens upward above composer, click inserts into input for review) -->
                <div x-show="quickOpen" x-cloak x-transition style="bottom: 100%; margin-bottom: 8px;" class="absolute left-2 right-2 sm:left-3 sm:right-3 p-3 bg-white rounded-2xl border border-slate-200 shadow-2xl z-40 space-y-2 text-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-[11px] font-extrabold text-slate-700 flex items-center gap-1.5"><i class="fa-solid fa-bolt text-amber-500"></i> সেভড রিপ্লাই (ইনপুটে বসবে)</span>
                        <button type="button" @click="quickOpen = false" class="text-slate-400 hover:text-slate-600 text-xs cursor-pointer p-1"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="quickOpen = false" onclick="InboxDesk.insertQuick('সাইজ M')" class="px-2.5 py-1.5 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer">সাইজ M</button>
                        <button type="button" @click="quickOpen = false" onclick="InboxDesk.insertQuick('সাইজ L')" class="px-2.5 py-1.5 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer">সাইজ L</button>
                        <button type="button" @click="quickOpen = false" onclick="InboxDesk.insertQuick('ঢাকার ভেতরে ডেলিভারি চার্জ ৭০ টাকা, বাইরে ১৩০ টাকা।')" class="px-2.5 py-1.5 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer">🚚 ডেলিভারি চার্জ</button>
                        <button type="button" @click="quickOpen = false" onclick="InboxDesk.insertQuick('অর্ডার কনফার্ম করতে আপনার নাম, সম্পূর্ণ ঠিকানা ও মোবাইল নম্বরটি দিন।')" class="px-2.5 py-1.5 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer">📝 ঠিকানা ও ফোন</button>
                    </div>
                </div>

                <!-- Spacious Multi-line Composer (Full-width textarea above compact toolbar across all viewports) -->
                <form id="inboxMsgForm" class="p-2 sm:p-3 flex flex-wrap items-end gap-1.5 sm:gap-2">
                    <label for="inboxMsgInput" class="sr-only">মেসেজ লিখুন</label>
                    <textarea id="inboxMsgInput" name="inbox_message" rows="1" autocomplete="off" aria-label="মেসেজ লিখুন" placeholder="মেসেজ লিখুন... (Shift+Enter নতুন লাইন)" class="w-full min-w-0 px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none overflow-y-auto min-h-[40px] max-h-[120px] leading-snug"></textarea>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click="quickOpen = !quickOpen" :class="quickOpen ? 'bg-amber-100 text-amber-700 border-amber-300' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 border-transparent'" class="w-9 h-9 rounded-xl border text-xs font-bold transition flex items-center justify-center shrink-0 cursor-pointer" title="সেভড রিপ্লাই">
                            <i class="fa-solid fa-bolt"></i>
                        </button>
                        <button type="button" onclick="InboxCheckout.openProductPicker()" class="w-9 h-9 xl:w-auto xl:px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer" title="প্রোডাক্ট কার্ড পাঠান বা ইনস্ট্যান্ট অর্ডার নিন">
                            <i class="fa-solid fa-tags text-emerald-600"></i> <span class="hidden xl:inline">প্রোডাক্ট</span>
                        </button>
                        <button type="button" onclick="document.getElementById('inboxMediaUpload').click()" class="w-9 h-9 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center shrink-0 cursor-pointer" title="ছবি বা ভয়েস আপলোড">
                            <i class="fa-solid fa-paperclip"></i>
                        </button>
                        <label for="inboxMediaUpload" class="sr-only">ছবি বা ভয়েস আপলোড</label>
                        <input type="file" id="inboxMediaUpload" name="inbox_media_upload" aria-label="ছবি বা ভয়েস আপলোড" accept="audio/*,image/*" class="hidden" onchange="InboxMultimodal.handleFileUpload(this)">
                    </div>

                    <button type="submit" class="ml-auto px-3.5 sm:px-4 h-9 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition active:scale-95 flex items-center gap-1.5 shrink-0 cursor-pointer">
                        <span>পাঠান</span> <i class="fa-solid fa-paper-plane text-xs"></i>
                    </button>
                </form>
            </div>
        </div>

        <script>
            // Early-click stub: tab buttons render before inbox_copilot.js
            // (loaded at page bottom). Queue the tab instead of throwing
            // "InboxCopilot is not defined"; real module applies it on load.
            window.__inboxCopilotPendingTab = null;
            if (!window.InboxCopilot) {
                window.InboxCopilot = {
                    switchSidebarTab: function(t) { window.__inboxCopilotPendingTab = t; }
                };
            }
        </script>
        <!-- Col 3: Customer 360° Dossier & AI Co-Pilot Drawer -->
        <div id="inboxColDossier" class="inbox-side-col hidden lg:block w-full lg:w-64 shrink-0 border-l border-slate-200 bg-slate-50/70 p-3 pb-20 lg:pb-3 overflow-y-auto min-h-0">
            <!-- Dual Tab Switcher -->
            <div class="pb-3 border-b border-slate-200 mb-3">
                <div class="flex items-center gap-1 p-1 bg-slate-200/80 rounded-xl text-[11px] font-bold">
                    <button type="button" id="tabBtnDossier" onclick="InboxCopilot.switchSidebarTab('dossier')" class="flex-1 py-1.5 px-1.5 rounded-lg text-center transition bg-white text-slate-900 shadow-xs flex items-center justify-center gap-1 font-bold whitespace-nowrap">
                        <i class="fa-solid fa-address-card text-emerald-600 shrink-0"></i>
                        <span>কাস্টমার ৩৬০°</span>
                    </button>
                    <button type="button" id="tabBtnCopilot" onclick="InboxCopilot.switchSidebarTab('copilot')" class="flex-1 py-1.5 px-1.5 rounded-lg text-center transition text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1 relative whitespace-nowrap">
                        <i class="fa-solid fa-wand-magic-sparkles text-purple-600 shrink-0"></i>
                        <span>AI কো-পাইলট</span>
                        <span id="badgeUnansweredCount" class="hidden px-1.5 py-0.2 rounded-full bg-rose-500 text-white text-[9px] font-black">0</span>
                    </button>
                </div>
            </div>

            <!-- Tab 1: Dossier -->
            <div id="inboxDossierContainer">
                <p class="text-xs text-slate-400 text-center py-8">কাস্টমারের তথ্য লোড করতে চ্যাট সিলেক্ট করুন।</p>
            </div>

            <!-- Tab 2: AI Co-Pilot Panel -->
            <div id="inboxCopilotContainer" class="hidden space-y-4">
                <div class="p-8 text-center text-slate-400 text-xs">চ্যাট সিলেক্ট করলে এআই কো-পাইলট সাজেশন লোড হবে।</div>
            </div>
        </div>

    </div>
</div>

<!-- Modal: Snooze / Later Component -->
<?php require __DIR__ . '/includes/components/inbox/inbox_snooze_modal.php'; ?>


<?php require_once __DIR__ . '/includes/components/inbox_checkout_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/ai_knowledge_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/whatsapp_settings_modal.php'; ?>

<script>
window.PRELOADED_INBOX_DATA = <?= json_encode([
    'conversations' => $preloadedConversations,
    'active_conv_id' => $initialActiveConv ? (int)$initialActiveConv['id'] : null,
    'messages' => $preloadedMessages,
    'dossier' => $preloadedDossier,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}' ?>;
</script>

<script src="../assets/js/modules/inbox_special_card.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/inbox_special_card.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_ui.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_ui.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_checkout.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_checkout.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_multimodal.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_multimodal.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_knowledge_desk.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_knowledge_desk.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_copilot.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_copilot.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_whatsapp.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_whatsapp.js') ?: time() ?>"></script>
<script src="../assets/js/modules/inbox_desk_actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/inbox_desk_actions.js') ?: time() ?>"></script>
<script src="../assets/js/inbox_desk.js?v=<?= filemtime(__DIR__ . '/../assets/js/inbox_desk.js') ?: time() ?>"></script>

<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.getElementById('modalWhatsAppSettings')?.classList.add('hidden');
        document.getElementById('modalProductPicker')?.classList.add('hidden');
        document.getElementById('modalSnooze')?.classList.add('hidden');
    }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
