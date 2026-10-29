<?php
declare(strict_types=1);

/**
 * Component: Profile Editor TikTok Credential Card
 * Modular component extracted from profile_editor_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- TikTok Card -->
<div class="bg-white rounded-2xl border <?= $tiktokEnabled ? 'border-slate-800 ring-2 ring-slate-800/10' : 'border-slate-200/80' ?> p-5 shadow-xs transition-all duration-200" id="card-tiktok">
    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center text-lg font-bold shadow-xs">
                <i class="fa-brands fa-tiktok"></i>
            </div>
            <div>
                <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    TikTok Credential
                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md transition-all duration-200 <?= $tiktokEnabled ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-400' ?>" id="status-tiktok">
                        <?= $tiktokEnabled ? 'সক্রিয় (Active)' : 'নিষ্ক্রিয় (Off)' ?>
                    </span>
                </h3>
                <p class="text-[11px] text-slate-400">টিকটক পিক্সেল ও ইভেন্টস এপিআই অ্যাক্সেস টোকেন</p>
            </div>
        </div>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="toggle-tiktok" onchange="window.togglePlatform('tiktok')" class="sr-only peer" <?= $tiktokEnabled ? 'checked' : '' ?>>
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-slate-900"></div>
        </label>
    </div>

    <div class="pt-4 space-y-4 <?= $tiktokEnabled ? '' : 'hidden' ?>" id="body-tiktok">
        <div>
            <label for="tiktok_pixel_id" class="block text-xs font-bold text-slate-700 mb-1">TikTok Pixel ID</label>
            <input type="text" id="tiktok_pixel_id" value="<?= htmlspecialchars((string)($tiktokData['pixel_id'] ?? '')) ?>" placeholder="e.g. CXXXXXXXXXXXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-800/20 focus:border-slate-800 transition">
        </div>
        <div>
            <label for="tiktok_access_token" class="block text-xs font-bold text-slate-700 mb-1">TikTok Access Token</label>
            <div class="relative">
                <input type="password" id="tiktok_access_token" autocomplete="new-password" value="<?= htmlspecialchars((string)($tiktokData['access_token'] ?? '')) ?>" placeholder="Enter Access Token" class="w-full pl-3.5 pr-10 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-800/20 focus:border-slate-800 transition">
                <button type="button" onclick="window.toggleSecretVisibility('tiktok_access_token', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>
        </div>
    </div>
</div>
