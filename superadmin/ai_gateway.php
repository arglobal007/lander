<?php
declare(strict_types=1);

/**
 * Superadmin Central AI Resilience & Auto-Failover Gateway
 * Multi-Tenant Hybrid AI Cloud Controller (Gemini Pool + Paid OpenAI Failover)
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 240 lines (Strict FAANG Safe Buffer)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_settings_service.php';
require_once __DIR__ . '/../includes/services/central_ai_gateway_service.php';

superadmin_require();
$pdo = baby_katha_db();

// Handle AJAX Ping Test
if (isset($_GET['action']) && $_GET['action'] === 'ping') {
    header('Content-Type: application/json');
    $provider = (string)($_GET['provider'] ?? 'openai');
    $res = CentralAiGatewayService::testPing($provider);
    echo json_encode($res);
    exit;
}

$feedback = '';
$feedbackType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    superadmin_require_csrf();
    $openaiKey = trim((string)($_POST['ai_openai_key'] ?? ''));
    $openaiModel = trim((string)($_POST['ai_openai_model'] ?? 'gpt-4o-mini'));
    $geminiPool = trim((string)($_POST['ai_gemini_keys_pool'] ?? ''));
    $geminiModel = trim((string)($_POST['ai_gemini_model'] ?? 'gemini-1.5-flash'));
    $failover = !empty($_POST['ai_failover_enabled']) ? '1' : '0';

    $saved = PlatformSettingsService::setMultiple($pdo, [
        'ai_openai_key'       => $openaiKey,
        'ai_openai_model'     => $openaiModel,
        'ai_gemini_keys_pool' => $geminiPool,
        'ai_gemini_model'     => $geminiModel,
        'ai_failover_enabled' => $failover,
    ]);

    $feedback = $saved ? 'এআই মাস্টার গেটওয়ে কনফিগারেশন সফলভাবে সেভ করা হয়েছে!' : 'সেভ করতে সমস্যা হয়েছে।';
    $feedbackType = $saved ? 'success' : 'error';
}

$config = CentralAiGatewayService::getConfig($pdo);
$geminiKeysCount = count($config['gemini_keys']);
$hasOpenAi = !empty($config['openai_key']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ pinging: false, pingResult: null, showKey: false }">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-robot text-violet-400"></i>
                <span>সেন্ট্রাল এআই রেজিলিয়েন্স গেটওয়ে (Master Platform)</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্টের জন্য একটি হাইব্রিড এআই ক্লাউড: Gemini পুল + পেইড OpenAI অটো-ফেইলওভার</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="pingProvider('openai')" :disabled="pinging" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-bolt" :class="{ 'fa-spin': pinging }"></i> OpenAI পিং টেস্ট
            </button>
            <button type="button" @click="pingProvider('gemini')" :disabled="pinging" class="px-4 py-2 rounded-xl bg-blue-500 hover:bg-blue-400 text-white font-black text-xs transition shadow-md flex items-center gap-2">
                <i class="fa-brands fa-google"></i> Gemini টেস্ট
            </button>
        </div>
    </div>

    <!-- Alert / Toast -->
    <?php if ($feedback !== ''): ?>
        <div class="p-4 rounded-xl text-xs font-bold <?= $feedbackType === 'success' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?> mr-2"></i><?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <!-- Ping Live Feedback Modal/Badge -->
    <template x-if="pingResult">
        <div class="p-4 rounded-xl text-xs font-bold border transition flex justify-between items-center" :class="pingResult.ok ? 'bg-emerald-950/40 text-emerald-300 border-emerald-800' : 'bg-rose-950/40 text-rose-300 border-rose-800'">
            <div class="flex items-center gap-2">
                <i :class="pingResult.ok ? 'fa-solid fa-circle-check text-emerald-400' : 'fa-solid fa-circle-xmark text-rose-400'"></i>
                <span x-text="pingResult.msg"></span>
            </div>
            <span class="font-mono text-[11px] bg-slate-900 px-2.5 py-1 rounded-lg border border-slate-700" x-text="pingResult.latency + ' ms'"></span>
        </div>
    </template>

    <!-- Top KPI Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-sm">
            <span class="text-[11px] text-slate-400 uppercase font-black">প্রাইমারি এআই ইঞ্জিন</span>
            <div class="text-lg font-black text-white mt-1 flex items-center gap-2">
                <i class="fa-brands fa-google text-blue-400"></i> Google Gemini
            </div>
            <span class="text-[10px] text-slate-400 mt-1 block">কী পুল: <b class="text-blue-300"><?= $geminiKeysCount ?> টি অ্যাক্টিভ</b></span>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-sm">
            <span class="text-[11px] text-slate-400 uppercase font-black">পেইড ব্যাকআপ ইঞ্জিন</span>
            <div class="text-lg font-black text-emerald-400 mt-1 flex items-center gap-2">
                <i class="fa-solid fa-brain text-emerald-400"></i> Paid OpenAI
            </div>
            <span class="text-[10px] text-emerald-300 mt-1 block font-mono"><?= $hasOpenAi ? 'CONNECTED (100% Ready)' : 'NOT CONFIGURED' ?></span>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-sm">
            <span class="text-[11px] text-slate-400 uppercase font-black">অটো-ফেইলওভার স্ট্যাটাস</span>
            <div class="text-lg font-black text-amber-400 mt-1 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-amber-400"></i> Zero-Downtime
            </div>
            <span class="text-[10px] text-slate-400 mt-1 block"><?= $config['failover_enabled'] ? 'সক্রিয় (সব টেন্যান্ট সুরক্ষিত)' : 'নিষ্ক্রিয়' ?></span>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-sm">
            <span class="text-[11px] text-slate-400 uppercase font-black">সর্বশেষ ফেইলওভার রেসকিউ</span>
            <div class="text-xs font-black text-slate-200 mt-1 truncate">
                <?= !empty($config['last_failover_at']) ? htmlspecialchars($config['last_failover_at']) : 'এখনো ফেইলওভার ঘটেনি' ?>
            </div>
            <span class="text-[10px] text-slate-400 mt-1 block truncate" title="<?= htmlspecialchars($config['last_reason']) ?>"><?= !empty($config['last_reason']) ? htmlspecialchars($config['last_reason']) : 'সিস্টেম স্বাভাবিক চলছে' ?></span>
        </div>
    </div>

    <!-- Main Config Form -->
    <form method="POST" class="bg-slate-900 rounded-2xl border border-slate-800 p-6 shadow-xl space-y-6">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(superadmin_csrf_token()) ?>" />

        <!-- OpenAI Config Section -->
        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-sm font-bold text-emerald-400 flex items-center gap-2">
                    <i class="fa-solid fa-key"></i> মাস্টার পেইড OpenAI API Key (প্ল্যাটফর্ম ব্যাকআপ গেটওয়ে)
                </h3>
                <button type="button" @click="showKey = !showKey" class="text-[11px] text-slate-400 hover:text-white transition">
                    <i class="fa-solid" :class="showKey ? 'fa-eye-slash' : 'fa-eye'"></i> <span x-text="showKey ? 'হাইড করুন' : 'কী দেখুন'"></span>
                </button>
            </div>
            <p class="text-[11px] text-slate-400">Gemini কোটা শেষ হলে বা কোনো বিঘ্ন ঘটলে পুরো প্ল্যাটফর্ম স্বয়ংক্রিয়ভাবে এই পেইড এপিআই কি দিয়ে পরিচালিত হবে। কোনো মার্চেন্টের আলাদা কি কেনার প্রয়োজন নেই।</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">OpenAI API Key (Bearer Token)</label>
                    <input :type="showKey ? 'text' : 'password'" name="ai_openai_key" value="<?= htmlspecialchars($config['openai_key']) ?>" placeholder="sk-proj-..." class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white font-mono focus:border-amber-400 focus:outline-none" required />
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">OpenAI মডেল</label>
                    <select name="ai_openai_model" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white font-bold focus:border-amber-400 focus:outline-none">
                        <option value="gpt-4o-mini" <?= $config['openai_model'] === 'gpt-4o-mini' ? 'selected' : '' ?>>gpt-4o-mini (প্রস্তাবিত - অত্যন্ত দ্রুত ও সাশ্রয়ী)</option>
                        <option value="gpt-4o" <?= $config['openai_model'] === 'gpt-4o' ? 'selected' : '' ?>>gpt-4o (হাই-পাওয়ার্ড ফ্লাগশিপ)</option>
                        <option value="gpt-4-turbo" <?= $config['openai_model'] === 'gpt-4-turbo' ? 'selected' : '' ?>>gpt-4-turbo</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Gemini Config Section -->
        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80 space-y-4">
            <h3 class="text-sm font-bold text-blue-400 flex items-center gap-2">
                <i class="fa-brands fa-google"></i> Google Gemini API Keys Pool (প্রাইমারি রোটেশন ইঞ্জিন)
            </h3>
            <p class="text-[11px] text-slate-400">একাধিক Gemini API Key থাকলে নিচে প্রতি লাইনে একটি করে অথবা কমা (,) দিয়ে দিন। সিস্টেম প্রথমে বিনামূল্যে এই কী-গুলো ক্রমান্বয়ে ব্যবহার করবে।</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Gemini কী পুল (প্রতি লাইনে একটি কি)</label>
                    <textarea name="ai_gemini_keys_pool" rows="3" placeholder="AIzaSy...&#10;AIzaSy..." class="w-full bg-slate-900 border border-slate-700 rounded-xl p-3 text-xs text-white font-mono focus:border-amber-400 focus:outline-none"><?= htmlspecialchars(implode("\n", $config['gemini_keys'])) ?></textarea>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Gemini মডেল</label>
                    <select name="ai_gemini_model" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white font-bold focus:border-amber-400 focus:outline-none">
                        <option value="gemini-1.5-flash" <?= $config['gemini_model'] === 'gemini-1.5-flash' ? 'selected' : '' ?>>gemini-1.5-flash (দ্রুততম রেসপন্স)</option>
                        <option value="gemini-2.5-pro" <?= $config['gemini_model'] === 'gemini-2.5-pro' ? 'selected' : '' ?>>gemini-2.5-pro</option>
                        <option value="gemini-1.5-pro" <?= $config['gemini_model'] === 'gemini-1.5-pro' ? 'selected' : '' ?>>gemini-1.5-pro</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Failover Policy Toggle -->
        <div class="flex items-center justify-between p-4 bg-slate-950/60 rounded-xl border border-slate-800">
            <div>
                <label class="text-xs font-bold text-white block cursor-pointer" for="failover_check">
                    ⚡ স্বয়ংক্রিয় ফেইলওভার রেজিলিয়েন্স ইঞ্জিন (Auto-Failover)
                </label>
                <p class="text-[11px] text-slate-400 mt-0.5">Gemini এপিআই সাময়িক ডাউন বা কোটা শেষ হলে স্বয়ংক্রিয়ভাবে OpenAI পেইড কি ব্যবহার করবে। গ্রাহকের চ্যাটে কোনো ব্যাঘাত ঘটবে না।</p>
            </div>
            <input type="checkbox" id="failover_check" name="ai_failover_enabled" value="1" <?= $config['failover_enabled'] ? 'checked' : '' ?> class="w-5 h-5 accent-amber-500 rounded cursor-pointer" />
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs transition shadow-lg flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i> মাস্টার এআই কনফিগারেশন সংরক্ষণ করুন
            </button>
        </div>
    </form>
</div>

<script>
function pingProvider(prov) {
    const alpine = Alpine.$data(document.querySelector('[x-data]'));
    alpine.pinging = true;
    alpine.pingResult = null;
    fetch('ai_gateway.php?action=ping&provider=' + encodeURIComponent(prov))
        .then(r => r.json())
        .then(data => {
            alpine.pinging = false;
            if (data.ok) {
                alpine.pingResult = { ok: true, msg: prov.toUpperCase() + ' লাইভ সংযোগ সফল! রেসপন্স: ' + (data.text || 'OK'), latency: data.latency_ms };
            } else {
                alpine.pingResult = { ok: false, msg: prov.toUpperCase() + ' সংযোগ ব্যর্থ: ' + (data.error || 'অজানা ত্রুটি'), latency: data.latency_ms || 0 };
            }
        })
        .catch(err => {
            alpine.pinging = false;
            alpine.pingResult = { ok: false, msg: 'নেটওয়ার্ক এরর: ' + err.message, latency: 0 };
        });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
