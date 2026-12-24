<?php
/**
 * fb_tab_inbox.php - Meta Business Suite-Grade 3-Column Messenger Workspace
 * Modeled after Misty Rani Shop's FbInboxTab.tsx & CustomerSidePanel.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<style>
html[data-inbox-chat="true"] #vipMobileBottomNav { display: none !important; }
@media (min-width: 1024px) {
    .inbox-side-col, #fb-inbox-workspace #inbox-col-list { width: 248px; flex: 0 0 248px; min-width: 0; }
    #fb-inbox-workspace #inbox-col-chat { flex: 1 1 0%; min-width: 0; }
    #fb-inbox-workspace #customer-side-panel { width: 224px; flex: 0 0 224px; min-width: 0; }
}
@media (min-width: 1280px) {
    #fb-inbox-workspace #inbox-col-list { width: 272px; flex: 0 0 272px; }
    #fb-inbox-workspace #customer-side-panel { width: 248px; flex: 0 0 248px; }
}
</style>
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col lg:flex-row w-full max-w-full min-w-0 h-[calc(100dvh-11.5rem)] min-h-[480px] lg:h-[calc(100vh-225px)]" id="fb-inbox-workspace" data-mobile-view="list">
    <!-- Column 1: Thread List -->
    <div id="inbox-col-list" class="w-full lg:w-64 flex-1 lg:flex-none min-w-0 min-h-0 border-r border-gray-200 flex flex-col bg-gray-50/50">
        <div class="p-3 border-b border-gray-200 space-y-2 bg-white">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-inbox text-blue-600"></i> ইনবক্স থ্রেড
                </span>
                <button type="button" onclick="window.reloadThreads()" class="text-gray-400 hover:text-blue-600 text-xs p-1" title="রিফ্রেশ">
                    <i class="fa-solid fa-rotate"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-1.5">
                <div class="relative">
                    <input type="text" id="thread-search" autocomplete="off" aria-label="কাস্টমার খুঁজুন" placeholder="কাস্টমার খুঁজুন..." onkeyup="window.filterThreads(this.value)" class="w-full pl-8 pr-3 py-1.5 text-xs bg-gray-100 rounded-lg border-0 focus:ring-1 focus:ring-blue-500">
                    <i class="fa-solid fa-search absolute left-2.5 top-2 text-gray-400 text-xs"></i>
                </div>
                <select id="inbox-inline-page-filter" aria-label="পেজ ফিল্টার" onchange="window.filterInboxByPage(this.value)" class="w-full text-[11px] bg-gray-50 border border-gray-200 rounded-lg px-2 py-1.5 text-gray-700 font-medium">
                    <option value="">সকল পেজ (<?= count($pages ?? []) ?>টি পেজ)</option>
                    <?php foreach ($pages ?? [] as $pIdx => $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= ($activePageId === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= sprintf('%02d. %s', $pIdx + 1, htmlspecialchars($p['name'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Thread List Scroll Container -->
        <div class="flex-1 overflow-y-auto divide-y divide-gray-100" id="inbox-threads-list">
            <?php if (empty($conversations)): ?>
                <div class="p-8 text-center text-gray-400 text-xs">
                    <i class="fa-regular fa-comments text-3xl mb-2 text-gray-300 block"></i>
                    কোনো সক্রিয় কথোপকথন পাওয়া যায়নি।
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $idx => $conv): ?>
                    <div onclick="window.selectConversation(<?= (int)$conv['id'] ?>, <?= htmlspecialchars(json_encode($conv), ENT_QUOTES) ?>, true)" class="p-3 hover:bg-white cursor-pointer transition flex items-start gap-2.5 thread-item <?= $idx === 0 ? 'bg-blue-50/60 border-l-4 border-blue-600' : '' ?>" data-id="<?= (int)$conv['id'] ?>" data-conv-json="<?= htmlspecialchars(json_encode($conv), ENT_QUOTES) ?>" data-name="<?= htmlspecialchars(strtolower($conv['customer_name'] ?: '')) ?>">
                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs flex-shrink-0 shadow-sm">
                            <?= mb_substr($conv['customer_name'] ?: 'C', 0, 1) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-0.5">
                                <span class="text-xs font-bold text-gray-900 truncate"><?= htmlspecialchars($conv['customer_name'] ?: 'Facebook User') ?></span>
                                <span class="text-[10px] text-gray-400"><?= $conv['last_message_at'] ? date('h:i A', strtotime($conv['last_message_at'])) : '' ?></span>
                            </div>
                            <p class="text-[11px] text-gray-500 truncate"><?= htmlspecialchars($conv['last_message_preview'] ?: 'কোনো মেসেজ নেই') ?></p>
                            <div class="flex items-center gap-1.5 mt-1">
                                <span class="text-[9px] px-1.5 py-0.2 bg-gray-200 text-gray-700 rounded font-medium"><?= htmlspecialchars($conv['page_name']) ?></span>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="text-[9px] px-1.5 py-0.2 bg-blue-600 text-white rounded-full font-bold"><?= (int)$conv['unread_count'] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 2: Live Message Conversation Thread -->
    <div id="inbox-col-chat" class="hidden lg:flex flex-1 min-w-0 min-h-0 flex-col bg-white">
        <!-- Thread Header -->
        <div class="p-3 sm:p-3.5 border-b border-gray-200 flex items-center justify-between gap-2 bg-white shadow-xs" id="chat-header">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button type="button" id="btn-mobile-inbox-back" onclick="window.setInboxMobileView('list')" class="lg:hidden shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold">
                    <i class="fa-solid fa-arrow-left"></i> <span>তালিকা</span>
                </button>
                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs shrink-0" id="chat-avatar">
                    U
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-bold text-gray-900 truncate" id="chat-customer-name">কাস্টমার সিলেক্ট করুন</h3>
                    <p class="text-[10px] text-gray-400 flex items-center gap-1 truncate" id="chat-subtitle">
                        <i class="fa-solid fa-circle text-[6px] text-emerald-500"></i> মেটা মেসেঞ্জার লাইভ
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="btn-mobile-profile-toggle" onclick="window.setInboxMobileView('profile')" class="lg:hidden px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg" title="কাস্টমার প্রোফাইল">
                    <i class="fa-solid fa-user"></i>
                </button>
                <button type="button" onclick="window.openOrderModalFromChat()" class="px-2.5 sm:px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-cart-shopping"></i> <span>১-ক্লিক অর্ডার</span>
                </button>
            </div>
        </div>

        <!-- Messages Bubble View -->
        <div class="flex-1 p-3 sm:p-4 overflow-y-auto space-y-3 bg-gray-50/40" id="messages-container">
            <div class="text-center text-gray-400 text-xs py-10">বামপাশের তালিকা থেকে কাস্টমার নির্বাচন করুন।</div>
        </div>

        <!-- Composer & Quick Action Bar -->
        <div class="p-2.5 sm:p-3 border-t border-gray-200 bg-white space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs">
                <div class="flex items-center gap-1.5 min-w-0">
                    <select id="quick-reply-picker" name="quick_reply_picker" aria-label="কুইক রিপ্লাই নির্বাচন করুন" onchange="window.insertQuickReply(this.value); this.selectedIndex=0;" class="text-[11px] bg-gray-50 border border-gray-300 rounded px-2 py-1 text-gray-700 max-w-[140px] sm:max-w-none truncate">
                        <option value="">⚡ কুইক রিপ্লাই...</option>
                        <?php foreach ($quickReplies as $qr): ?>
                            <option value="<?= htmlspecialchars($qr['body']) ?>"><?= htmlspecialchars($qr['title']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="button" id="btn-ai-draft-reply" onclick="window.generateAiDraftReply()" class="inline-flex items-center gap-1 text-[11px] text-purple-700 bg-purple-50 hover:bg-purple-100 px-2 py-1 rounded border border-purple-200 font-medium transition whitespace-nowrap">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> <span>AI ড্রাফট</span>
                    </button>
                </div>
                <div class="flex items-center gap-1.5">
                    <input type="file" id="inbox-photo-input" accept="image/*" class="hidden" onchange="window.sendInboxMediaFile(this, 'image')">
                    <input type="file" id="inbox-audio-input" accept="audio/*" class="hidden" onchange="window.sendInboxMediaFile(this, 'audio')">
                    <button type="button" onclick="document.getElementById('inbox-photo-input').click()" class="inline-flex items-center gap-1 text-[11px] text-blue-700 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 rounded border border-blue-200 font-semibold transition whitespace-nowrap" title="ছবি পাঠান">
                        <i class="fa-regular fa-image"></i> ছবি
                    </button>
                    <button type="button" id="btn-voice-rec" onclick="window.toggleInboxVoiceRecord()" class="inline-flex items-center gap-1 text-[11px] text-rose-700 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 rounded border border-rose-200 font-semibold transition whitespace-nowrap" title="ভয়েস রেকর্ড করে পাঠান">
                        <i class="fa-solid fa-microphone"></i> <span id="btn-voice-rec-label">ভয়েস</span>
                    </button>
                </div>
            </div>

            <form onsubmit="window.sendMessage(event)" class="flex gap-2">
                <textarea id="message-input" aria-label="মেসেজ লিখুন" rows="2" placeholder="মেসেজ লিখুন... (Enter চাপলে পাঠানো হবে)" class="flex-1 text-xs border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-500 focus:outline-none resize-none" onkeydown="if(event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); window.sendMessage(event); }"></textarea>
                <button type="submit" id="btn-send-msg" aria-label="মেসেজ পাঠান" class="w-12 sm:w-14 min-h-[44px] bg-blue-600 hover:bg-blue-700 text-white rounded-lg flex items-center justify-center text-base transition shadow-sm shrink-0">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Column 3: Customer Profile & Order History -->
    <div class="hidden lg:flex w-full lg:w-64 flex-1 lg:flex-none min-w-0 min-h-0 border-l border-gray-200 p-3.5 bg-gray-50/50 flex-col space-y-4 overflow-y-auto" id="customer-side-panel">
        <div class="flex items-center justify-between border-b pb-2">
            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-user text-blue-600"></i> কাস্টমার প্রোফাইল
            </h4>
            <button type="button" onclick="window.setInboxMobileView('chat')" class="lg:hidden px-2 py-1 rounded bg-gray-200 text-gray-800 text-[11px] font-bold">
                ← চ্যাটে ফিরুন
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <div>
                <span class="text-gray-400 block text-[10px]">নাম:</span>
                <span class="font-bold text-gray-900" id="panel-customer-name">—</span>
            </div>
            <div>
                <span class="text-gray-400 block text-[10px]">ফোন নম্বর:</span>
                <span class="font-mono font-bold text-gray-900" id="panel-customer-phone">—</span>
            </div>
            <div>
                <span class="text-gray-400 block text-[10px]">ঠিকানা:</span>
                <span class="text-gray-700" id="panel-customer-address">—</span>
            </div>
            <div>
                <span class="text-gray-400 block text-[10px]">কুরিয়ার ট্রাস্ট স্কোর:</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" id="panel-customer-trust">
                    <i class="fa-solid fa-shield-check mr-1"></i> ভেরিফাইড বায়ার
                </span>
            </div>
        </div>

        <div class="pt-3 border-t border-gray-200 mt-auto">
            <button type="button" onclick="window.openOrderModalFromChat()" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-cart-plus"></i> অর্ডার তৈরি করুন
            </button>
        </div>
    </div>
</div>
