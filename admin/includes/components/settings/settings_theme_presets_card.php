<?php
declare(strict_types=1);

/**
 * Luxury Storefront Theme Presets Selector Card (Settings Hub)
 * Strictly < 95 lines (FAANG Modular Rule 3 Compliant).
 */

require_once LANDER_ROOT_PATH . '/includes/services/storefront_theme_service.php';
$themePresets = StorefrontThemeService::getPresets();
$genTheme = function_exists('baby_katha_general_settings') ? baby_katha_general_settings((int)($activeTenantId ?? 1)) : [];
$activePresetKey = (string)($genTheme['theme_preset'] ?? 'royal_crimson');
?>
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div>
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-palette text-orange-500"></i>
                <span>লাক্সারি স্টোরফ্রন্ট থিম প্রিসেট (১-ক্লিক থিম)</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">আপনার ব্যবসার ধরন অনুযায়ী প্রিমিয়াম কালার ও স্টোরফ্রন্ট থিম বেছে নিন।</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($themePresets as $preset):
            $isActive = ($preset['key'] === $activePresetKey);
        ?>
        <button type="button" onclick="applyStorefrontTheme('<?= htmlspecialchars($preset['key']) ?>')"
                data-theme-card="<?= htmlspecialchars($preset['key']) ?>"
                class="text-left p-3.5 rounded-xl border transition cursor-pointer flex flex-col justify-between gap-2 <?= $isActive ? 'border-orange-500 bg-orange-50/50 ring-2 ring-orange-500/20' : 'border-slate-200 hover:border-slate-300 bg-slate-50/60' ?>">
            <div class="flex items-center justify-between w-full">
                <span class="w-6 h-6 rounded-lg shadow-xs border border-white/60" style="background-color: <?= htmlspecialchars($preset['color']) ?>;"></span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $isActive ? 'bg-orange-600 text-white' : 'bg-slate-200 text-slate-600' ?>">
                    <?= $isActive ? 'সক্রিয়' : 'সিলেক্ট' ?>
                </span>
            </div>
            <div>
                <div class="text-xs font-extrabold text-slate-900"><?= htmlspecialchars($preset['name']) ?></div>
                <div class="text-[11px] text-slate-500"><?= htmlspecialchars($preset['tagline']) ?></div>
            </div>
        </button>
        <?php endforeach; ?>
    </div>
    <div id="themePresetResult" class="hidden text-xs font-bold p-3 rounded-xl"></div>
</div>
<script>
async function applyStorefrontTheme(presetKey) {
    const resBox = document.getElementById('themePresetResult');
    if (resBox) {
        resBox.className = 'text-xs font-bold p-3 rounded-xl bg-slate-100 text-slate-700';
        resBox.textContent = 'থিম আপডেট হচ্ছে...';
    }
    try {
        const resp = await fetch('api_theme_preset.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ preset_key: presetKey, csrf_token: <?= json_encode($settingsCsrfToken ?? '') ?> })
        });
        const data = await resp.json();
        if (resBox) {
            resBox.className = data.success
                ? 'text-xs font-bold p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200'
                : 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200';
            resBox.textContent = data.message || 'সম্পন্ন';
        }
        if (data.success) {
            setTimeout(() => window.location.reload(), 650);
        }
    } catch (e) {
        if (resBox) {
            resBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200';
            resBox.textContent = 'নেটওয়ার্ক ত্রুটি হয়েছে।';
        }
    }
}
</script>
