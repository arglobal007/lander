<?php
declare(strict_types=1);

/**
 * Self-Serve Custom Domain & Subdomain Card (Settings Hub)
 * Strictly < 100 lines (FAANG Modular Rule 3 Compliant).
 */

$tenantRow = null;
if (isset($pdo, $activeTenantId) && (int)$activeTenantId > 1) {
    require_once LANDER_ROOT_PATH . '/includes/services/tenant_service.php';
    $tenantRow = TenantService::getTenantById($pdo, (int)$activeTenantId);
}
if (!$tenantRow) {
    return;
}
$masterRoot = function_exists('baby_katha_master_domain') ? baby_katha_master_domain($pdo) : 'bebshabd.com';
$subUrl = htmlspecialchars((string)($tenantRow['subdomain'] ?? '')) . '.' . htmlspecialchars($masterRoot);
$currCustom = trim((string)($tenantRow['custom_domain'] ?? ''));
$serverIpHint = (string)($_SERVER['SERVER_ADDR'] ?? gethostbyname('bebshabd.com'));
?>
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div>
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-globe text-orange-500"></i>
                <span>নিজস্ব ডোমেইন ও সাবডোমেইন কানেকশন</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">আপনার নিজের <code class="px-1 py-0.5 rounded bg-slate-100 font-mono text-[11px] text-slate-700">.com</code> ডোমেইন CNAME/A-রেকর্ড দিয়ে ১-ক্লিকে কানেক্ট করুন।</p>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <?= $currCustom !== '' ? htmlspecialchars($currCustom) : $subUrl ?>
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <span class="text-[11px] font-bold text-slate-500 block">ডিফল্ট সাবডোমেইন</span>
            <span class="font-mono font-bold text-slate-800 mt-0.5 block"><?= $subUrl ?></span>
        </div>
        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200">
            <span class="text-[11px] font-bold text-amber-800 block">DNS টার্গেট (CNAME / A)</span>
            <span class="font-mono font-bold text-amber-950 mt-0.5 block">CNAME: bebshabd.com &bull; A: <?= htmlspecialchars($serverIpHint) ?></span>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-2">
        <input type="text" id="customDomainInput" value="<?= htmlspecialchars($currCustom) ?>" placeholder="যেমন: mybrand.com"
               class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:border-orange-500">
        <button type="button" id="verifyDomainBtn" onclick="verifyMerchantCustomDomain()"
                class="px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition shrink-0 cursor-pointer">
            <i class="fa-solid fa-plug-circle-check mr-1"></i> Verify & Connect
        </button>
    </div>
    <div id="customDomainResult" class="hidden text-xs font-bold p-3 rounded-xl"></div>
</div>
<script>
async function verifyMerchantCustomDomain() {
    const input = document.getElementById('customDomainInput');
    const resBox = document.getElementById('customDomainResult');
    const btn = document.getElementById('verifyDomainBtn');
    if (!input || !resBox || !btn) return;
    btn.disabled = true;
    resBox.className = 'text-xs font-bold p-3 rounded-xl bg-slate-100 text-slate-700';
    resBox.textContent = 'DNS যাচাই করা হচ্ছে...';
    try {
        const resp = await fetch('api_domain_verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ domain: input.value, csrf_token: <?= json_encode($settingsCsrfToken ?? '') ?> })
        });
        const data = await resp.json();
        resBox.className = data.success
            ? 'text-xs font-bold p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200'
            : 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200';
        resBox.textContent = data.message || 'সম্পন্ন';
    } catch (e) {
        resBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200';
        resBox.textContent = 'নেটওয়ার্ক ত্রুটি হয়েছে। আবার চেষ্টা করুন।';
    } finally {
        btn.disabled = false;
    }
}
</script>