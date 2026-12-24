<?php
declare(strict_types=1);

/**
 * KhajuraBazar Meta WhatsApp Cloud API Command Center
 * AiPraktor-Grade Verified Business Messaging & Live Dispatch Console
 * 
 * Strict Line Limit: < 220 lines
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/whatsapp_cloud_service.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$isOwnerUser = baby_katha_is_owner();

WhatsappCloudService::ensureSchema($pdo);
$settings = WhatsappCloudService::getSettings($pdo, $tenantId);
$waConfigured = !empty($settings['phone_number_id']) && ($settings['phone_number_id'] !== 'Not Set');
$tenantStoreName = trim((string)($projectName ?? 'Misty Rani Shop')) ?: 'Misty Rani Shop';
?>

<div class="max-w-7xl mx-auto space-y-6 min-w-0">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="relative overflow-hidden bg-white rounded-3xl p-4 sm:p-6 border border-orange-200/90 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <i class="fa-brands fa-whatsapp text-emerald-600"></i> META CLOUD API v21.0
                </span>
                <span class="text-xs text-slate-500">• অফিসিয়াল ভেরিফাইড বিজনেস মেসেজিং</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-600"></i>
                <span>হোয়াটসঅ্যাপ ক্লাউড এপিআই কমান্ড হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">সরাসরি গ্রাহকের হোয়াটসঅ্যাপে অর্ডার কনফার্মেশন ➔ ইন্টারেক্টিভ বাটন ➔ ২৪/৭ জিরো-ব্লকিং মেসেজিং।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <?php if ($isOwnerUser): ?>
            <button type="button" onclick="WhatsappHub.openSettingsModal()" class="whitespace-nowrap px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black rounded-2xl text-xs shadow-sm transition active:scale-95 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-gear"></i> <span>API ক্রেডেনশিয়াল</span>
            </button>
            <?php endif; ?>
            <a href="inbox.php" class="whitespace-nowrap px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-inbox text-orange-500"></i> <span>ইনবক্সে যান</span>
            </a>
        </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs min-w-0">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">ফোন নম্বর আইডি</span>
            <strong id="kpiPhoneId" class="text-xs font-mono font-black text-slate-900 block truncate"><?= htmlspecialchars(($settings['phone_number_id'] ?? '') ?: 'Not Set') ?></strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs min-w-0">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">ডিসপ্লে নম্বর</span>
            <strong id="kpiDisplayPhone" class="text-sm sm:text-base font-black text-emerald-800 block truncate"><?= htmlspecialchars($settings['display_phone_number'] ?? '+880 1700-000000') ?></strong>
        </div>
        <div class="p-4 bg-teal-50/80 rounded-2xl border border-teal-100 shadow-xs">
            <span class="text-xs font-bold text-teal-700 uppercase block mb-1">কোয়ালিটি রেটিং</span>
            <strong class="text-lg font-black text-teal-800 flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span><?= htmlspecialchars($settings['quality_rating'] ?? 'HIGH / GREEN') ?></span>
            </strong>
        </div>
        <div class="p-4 bg-sky-50/80 rounded-2xl border border-sky-100 shadow-xs">
            <span class="text-xs font-bold text-sky-700 uppercase block mb-1">মেসেজিং টিয়ার কোটা</span>
            <strong class="text-lg font-black text-sky-800">1,000 মেসেজ/দিন</strong>
        </div>
    </div>

    <!-- Section 1: Live Interactive Tester -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-paper-plane text-emerald-600"></i>
                <span>লাইভ হোয়াটসঅ্যাপ টেস্ট মেসেঞ্জার (Live WhatsApp Tester)</span>
            </h3>
            <span class="text-xs font-bold whitespace-nowrap <?= $waConfigured ? 'text-emerald-700' : 'text-amber-700' ?>"><?= $waConfigured ? 'মেটা গ্রাফ এপিআই v21.0 কানেক্টেড' : 'API ক্রেডেনশিয়াল সেটআপ বাকি' ?></span>
        </div>
        <form onsubmit="event.preventDefault(); WhatsappHub.submitTestMessage();" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="space-y-3">
                <div>
                    <label for="testPhone" class="block font-bold text-slate-700 mb-1">প্রাপকের মোবাইল নম্বর (BD Format):</label>
                    <input type="tel" id="testPhone" name="test_phone" autocomplete="tel" aria-label="প্রাপকের মোবাইল নম্বর" required value="01711223344" placeholder="017xxxxxxxx" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold font-mono">
                </div>
                <div>
                    <label for="testMessageType" class="block font-bold text-slate-700 mb-1">মেসেজ ফরম্যাট:</label>
                    <select id="testMessageType" name="test_message_type" aria-label="মেসেজ ফরম্যাট" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
                        <option value="text">সাধারণ টেক্সট বার্তা (Text)</option>
                        <option value="interactive">ইন্টারেক্টিভ কুইক-রিপ্লাই বাটন (3 Buttons)</option>
                    </select>
                </div>
            </div>
            <div class="space-y-3 flex flex-col justify-between">
                <div>
                    <label for="testMessageText" class="block font-bold text-slate-700 mb-1">বার্তার টেক্সট:</label>
                    <textarea id="testMessageText" name="test_message_text" autocomplete="off" aria-label="বার্তার টেক্সট" required rows="3" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-medium">আসসালামু আলাইকুম! <?= htmlspecialchars($tenantStoreName) ?> থেকে আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে। ডেলিভারির সময় রাইডার আপনাকে কল করবে। ধন্যবাদ!</textarea>
                </div>
                <button type="submit" id="btnSendTestWa" class="w-full py-3 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-slate-950 font-black rounded-2xl shadow-lg transition active:scale-98 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i> <span>টেস্ট মেসেজ পাঠান</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Section 2: Recent Dispatch Logs -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden min-w-0">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-black text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-slate-700"></i>
                    <span>রিয়েল-টাইম হোয়াটসঅ্যাপ ডিসপ্যাচ লগ (Message Telemetry)</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">প্রতিটি মেসেজের WAMID আইডি এবং মেটা ডেলিভারি স্ট্যাটাস</p>
            </div>
            <button type="button" onclick="WhatsappHub.loadLogs()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-rotate-right"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
        <div id="waLogsTableWrap" class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] whitespace-nowrap">
                    <tr>
                        <th class="py-2.5 px-3 sm:px-4">প্রাপক</th>
                        <th class="py-2.5 px-3 sm:px-4 hidden sm:table-cell">টাইপ</th>
                        <th class="py-2.5 px-3 sm:px-4">বার্তা</th>
                        <th class="py-2.5 px-3 sm:px-4">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 sm:px-4 text-right hidden md:table-cell">সময়</th>
                    </tr>
                </thead>
                <tbody id="waLogsTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="py-8 text-center text-slate-400">লগ লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isOwnerUser): ?>
<!-- Modal: WhatsApp Credentials Settings -->
<div id="modalWaSettings" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-gear text-emerald-600"></i> WhatsApp Cloud API কনফিগারেশন
            </h4>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('modalWaSettings').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); WhatsappHub.submitSettings();" class="space-y-3 text-xs">
            <div>
                <label for="settingPhoneId" class="block font-bold text-slate-700 mb-1">Phone Number ID:</label>
                <input type="text" id="settingPhoneId" name="setting_phone_id" autocomplete="off" aria-label="Phone Number ID" required value="<?= htmlspecialchars((string)($settings['phone_number_id'] ?? '')) ?>" placeholder="যেমন: 100098234123456" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono font-bold">
            </div>
            <div>
                <label for="settingAccessToken" class="block font-bold text-slate-700 mb-1">Permanent Access Token (System User):</label>
                <input type="password" id="settingAccessToken" name="setting_access_token" autocomplete="new-password" aria-label="Permanent Access Token" value="<?= htmlspecialchars((string)($settings['access_token'] ?? '')) ?>" placeholder="EAA..." class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
            </div>
            <div>
                <label for="settingDisplayPhone" class="block font-bold text-slate-700 mb-1">Display Phone Number:</label>
                <input type="text" id="settingDisplayPhone" name="setting_display_phone" autocomplete="tel" aria-label="Display Phone Number" value="<?= htmlspecialchars((string)($settings['display_phone_number'] ?? '+880 1700-000000')) ?>" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
            </div>
            <button type="submit" class="w-full py-3 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-slate-950 font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-check"></i> <span>ক্রেডেনশিয়াল সংরক্ষণ করুন</span>
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('modalWaSettings')?.classList.add('hidden');
});
</script>
<script src="../assets/js/whatsapp_hub.js?v=<?= filemtime(__DIR__ . '/../assets/js/whatsapp_hub.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
