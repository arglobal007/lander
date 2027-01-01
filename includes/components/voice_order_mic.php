<?php
declare(strict_types=1);

/**
 * voice_order_mic.php - Multimodal Voice Recording Checkout Component
 * Floating/inline mic launcher empowering shoppers to order by voice.
 * Strict Line Limit: strictly < 100 lines (FAANG Modular Rule 3)
 * @version 1.7.0
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
// Mistyrani (tenant 2) mobile: shrink floating trigger so it covers less card content.
$voiceIsTenant2 = function_exists('kintecay_store_info') && in_array((int)(kintecay_store_info()['id'] ?? 0), [2, 3], true); // tenant 3: same smaller mobile trigger
?>
<?php if ($voiceIsTenant2): ?><style>@media(max-width:639px){#voiceOrderTrigger{bottom:calc(7.75rem + env(safe-area-inset-bottom,0px))!important;left:.5rem}#voiceOrderTrigger button{padding:.5rem .65rem}}</style><?php endif; ?>

<!-- Floating Voice Order Launcher Widget -->
<style>#voiceOrderTrigger{bottom:148px}@media(min-width:640px){#voiceOrderTrigger{bottom:92px}}</style>
<div id="voiceOrderTrigger" class="fixed left-3 sm:left-6 z-40">
    <button type="button" onclick="KhajuraVoiceOrder.openModal()" class="flex items-center gap-2 px-3.5 py-2.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-black rounded-full shadow-xl hover:scale-105 active:scale-95 transition-all text-xs">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
        <i class="fa-solid fa-microphone text-base"></i>
        <span class="hidden sm:inline" data-i18n="voice_order_launcher"><?= lander_t('voice_order_launcher', 'Voice Order', 'মুখে বলে অর্ডার') ?></span>
    </button>
</div>

<!-- Voice Order Recording Modal -->
<div id="modalVoiceOrder" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="relative bg-white rounded-3xl max-w-sm sm:max-w-md w-full p-6 text-slate-900 shadow-2xl border border-purple-200 overflow-hidden text-center space-y-4">
        <!-- Close Button -->
        <button type="button" onclick="KhajuraVoiceOrder.closeModal()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm transition">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div>
            <span data-i18n="voice_badge" class="px-3 py-1 rounded-full text-[10px] font-black bg-purple-100 text-purple-800">
                <?= lander_t('voice_badge', '🎙️ Voice Order Assistant', '🎙️ ভয়েস অর্ডার অ্যাসিস্ট্যান্ট') ?>
            </span>
            <h3 data-i18n="voice_title" class="text-lg font-black mt-2 text-slate-900">
                <?= lander_t('voice_title', 'Confirm Order by Voice!', 'মুখে বলে অর্ডার নিশ্চিত করুন!') ?>
            </h3>
            <p data-i18n="voice_sub" class="text-xs text-slate-500 mt-1">
                <?= lander_t('voice_sub', 'Tap the mic and speak your name, phone, address, and product clearly.', 'মাইক্রোফোনে চাপ দিয়ে আপনার নাম, ফোন নম্বর, ঠিকানা ও পণ্যের নাম স্পষ্ট করে বলুন।') ?>
            </p>
        </div>

        <!-- Mic Record Center -->
        <div class="py-4 flex flex-col items-center justify-center space-y-3">
            <div class="relative">
                <div id="voicePulseRing" class="absolute inset-0 rounded-full bg-purple-500/20 animate-ping hidden"></div>
                <button type="button" id="btnToggleRecord" onclick="KhajuraVoiceOrder.toggleRecord()" class="relative w-20 h-20 rounded-full bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center text-3xl shadow-xl hover:scale-105 active:scale-95 transition">
                    <i id="micIconState" class="fa-solid fa-microphone"></i>
                </button>
            </div>
            <div id="voiceTimer" data-i18n="voice_timer_hint" class="font-mono font-bold text-sm text-purple-700">
                <?= lander_t('voice_timer_hint', 'Tap to speak', 'চাপ দিয়ে কথা বলুন') ?>
            </div>
        </div>

        <!-- Live Transcription & Preview -->
        <div class="text-left space-y-2 text-xs">
            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 min-h-[50px] max-h-24 overflow-y-auto">
                <span data-i18n="voice_speech_label" class="text-[10px] font-bold text-slate-400 block mb-0.5">
                    <?= lander_t('voice_speech_label', 'Your Speech (Auto-transcribed):', 'আপনার কথা (স্বয়ংক্রিয় টেক্সট):') ?>
                </span>
                <p id="voiceLiveTranscript" data-i18n="voice_live_ph" class="text-slate-700 italic">
                    <?= lander_t('voice_live_ph', 'Turn on mic and start speaking...', 'মাইক্রোফোন চালু করে কথা বলা শুরু করুন...') ?>
                </p>
            </div>

            <div>
                <label for="voiceCustomerPhone" data-i18n="voice_phone_label" class="block font-bold text-slate-700 mb-1 text-[11px]">
                    <?= lander_t('voice_phone_label', 'Mobile Number (if missed in voice) *', 'মোবাইল নম্বর (যদি কথায় মিস হয়) *') ?>
                </label>
                <input type="tel" id="voiceCustomerPhone" placeholder="01XXXXXXXXX" maxlength="11" class="w-full p-2.5 rounded-xl border border-slate-200 text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
        </div>

        <!-- Submit Voice Order Button -->
        <button type="button" id="btnSubmitVoice" onclick="KhajuraVoiceOrder.submitVoiceOrder()" disabled class="w-full py-3 bg-purple-600 hover:bg-purple-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-black rounded-2xl shadow-lg transition active:scale-98 flex items-center justify-center gap-2 text-sm">
            <i class="fa-solid fa-paper-plane"></i> <span data-i18n="voice_submit_btn"><?= lander_t('voice_submit_btn', 'Submit Voice Order', 'ভয়েস অর্ডার পাঠিয়ে দিন') ?></span>
        </button>
    </div>
</div>

<script src="assets/js/voice_order.js?v=<?= (string)(@filemtime(__DIR__ . '/../../assets/js/voice_order.js') ?: time()) ?>"></script>
