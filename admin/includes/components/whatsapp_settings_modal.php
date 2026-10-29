<!-- Modal: WhatsApp Cloud API Settings & Live Sandbox -->
<div id="modalWhatsAppSettings" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 hidden backdrop-blur-xs">
    <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="fa-brands fa-whatsapp"></i>
                </div>
                <div>
                    <h3 class="font-black text-slate-900 text-sm">Meta WhatsApp Cloud API হাব</h3>
                    <p class="text-[11px] text-slate-500">অফিসিয়াল হোয়াটসঅ্যাপ বিজনেস কানেকশন ও লাইভ টেস্ট</p>
                </div>
            </div>
            <button type="button" onclick="InboxWhatsApp.closeModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Meta Webhook Guide Box -->
        <div class="p-3.5 bg-emerald-50/60 rounded-xl border border-emerald-100 text-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="font-bold text-emerald-900 flex items-center gap-1.5 text-[11px]">
                    <i class="fa-solid fa-satellite-dish text-emerald-600"></i> Meta Webhook Callback URL:
                </span>
                <button type="button" onclick="InboxWhatsApp.copyWebhookUrl()" class="text-[10px] font-bold text-emerald-700 bg-white px-2 py-0.5 rounded border border-emerald-200 hover:bg-emerald-100 transition">
                    কপি করুন
                </button>
            </div>
            <div id="waWebhookUrlDisplay" class="font-mono text-[11px] text-slate-700 bg-white p-2 rounded border border-emerald-100 break-all select-all">
                https://khajurabazar.store/webhook_whatsapp.php
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-600 pt-1">
                <span>Verify Token: <strong id="waVerifyTokenDisplay" class="font-mono text-emerald-800">khajurabazar_meta_webhook_2026</strong></span>
                <span class="text-slate-400">• Webhook Field: <strong>messages</strong></span>
            </div>
        </div>

        <!-- Form: Credentials -->
        <form id="formWhatsAppSettings" onsubmit="InboxWhatsApp.saveSettings(event)" class="space-y-3 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="waPhoneNumberId" class="block font-bold text-slate-700 mb-1">Phone Number ID</label>
                    <input type="text" id="waPhoneNumberId" name="phone_number_id" placeholder="e.g. 106548769..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono text-[11px]">
                </div>
                <div>
                    <label for="waWabaId" class="block font-bold text-slate-700 mb-1">WABA ID (Account ID)</label>
                    <input type="text" id="waWabaId" name="waba_id" placeholder="e.g. 102983746..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono text-[11px]">
                </div>
            </div>

            <div>
                <label for="waAccessToken" class="block font-bold text-slate-700 mb-1">Permanent Access Token (EAAG...)</label>
                <div class="relative">
                    <input type="password" id="waAccessToken" name="access_token" autocomplete="new-password" placeholder="নতুন টোকেন পেস্ট করুন (খালি রাখলে বিদ্যমান টোকেন থাকবে)" class="w-full pl-3 pr-8 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono text-[11px]">
                    <button type="button" onclick="InboxWhatsApp.toggleTokenVisibility()" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600">
                        <i id="iconWaEye" class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
                <div id="waTokenStatus" class="mt-1 text-[10px] text-slate-500">টোকেন স্ট্যাটাস: যাচাই করা হচ্ছে...</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="waVerifyToken" class="block font-bold text-slate-700 mb-1">Verify Token</label>
                    <input type="text" id="waVerifyToken" name="verify_token" value="khajurabazar_meta_webhook_2026" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono text-[11px]">
                </div>
                <div class="flex items-center gap-2 pt-6">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="waIsActive" name="is_active" value="1" class="sr-only peer" checked>
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                        <span class="ml-2 text-xs font-bold text-slate-700">অটো-ডিসপ্যাচ সক্রিয়</span>
                    </label>
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" id="btnSaveWaSettings" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-xs transition flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> <span>সেটিংস সেভ করুন</span>
                </button>
            </div>
        </form>

        <!-- Live Inbound Simulation Sandbox -->
        <div class="pt-3 border-t border-slate-100 space-y-2.5">
            <h4 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                <i class="fa-solid fa-flask-vial text-purple-600"></i> লাইভ হোয়াটসঅ্যাপ চ্যাট টেস্ট (Sandbox Simulation)
            </h4>
            <div class="p-3 bg-purple-50/50 rounded-xl border border-purple-100 space-y-2 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label for="simWaName" class="sr-only">কাস্টমারের নাম</label>
                        <input type="text" id="simWaName" name="sim_wa_name" placeholder="কাস্টমারের নাম (যেমন: তানভীর আহমেদ)" value="তানভীর আহমেদ" autocomplete="name" aria-label="কাস্টমারের নাম" class="w-full px-3 py-1.5 rounded-lg border border-purple-200 bg-white text-xs">
                    </div>
                    <div>
                        <label for="simWaPhone" class="sr-only">মোবাইল নম্বর</label>
                        <input type="text" id="simWaPhone" name="sim_wa_phone" placeholder="মোবাইল নম্বর (018...)" value="01819204517" autocomplete="tel" aria-label="মোবাইল নম্বর" class="w-full px-3 py-1.5 rounded-lg border border-purple-200 bg-white text-xs">
                    </div>
                </div>
                <div class="flex gap-2">
                    <label for="simWaText" class="sr-only">কাস্টমারের হোয়াটসঅ্যাপ মেসেজ</label>
                    <input type="text" id="simWaText" name="sim_wa_text" placeholder="কাস্টমারের হোয়াটসঅ্যাপ মেসেজ..." value="ভাইয়া, প্রিমিয়াম পাঞ্জাবি কালেকশনের দাম কত?" autocomplete="off" aria-label="কাস্টমারের হোয়াটসঅ্যাপ মেসেজ" class="flex-1 px-3 py-1.5 rounded-lg border border-purple-200 bg-white text-xs">
                    <button type="button" id="btnSimulateWa" onclick="InboxWhatsApp.simulateInbound()" class="px-3.5 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg transition flex items-center gap-1 shrink-0 text-xs shadow-xs">
                        <i class="fa-solid fa-play"></i> <span>সিমুলেট করুন</span>
                    </button>
                </div>
                <div id="simWaResult" class="hidden p-2 bg-white rounded-lg border border-purple-200 text-[11px] text-purple-900 font-medium"></div>
            </div>
        </div>
    </div>
</div>
