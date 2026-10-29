<?php
declare(strict_types=1);

/**
 * Tracking Profile Editor View Component
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 300 lines (FAANG Modular Rule 3: < 225 safe buffer)
 */

$isEdit = !empty($profileData['id']);
$cfg = $profileData['config'] ?? [];
$metaData = $cfg['meta']['data'] ?? []; $googleData = $cfg['google']['data'] ?? []; $tiktokData = $cfg['tiktok']['data'] ?? [];
$metaEnabled = !empty($cfg['meta']['enabled']); $googleEnabled = !empty($cfg['google']['enabled']); $tiktokEnabled = !empty($cfg['tiktok']['enabled']);
?>

<div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">
    <!-- Header & Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-orange-600 uppercase tracking-wider mb-1">
                <a href="tracking_profiles.php" class="hover:text-orange-700 transition flex items-center gap-1.5"><i class="fa-solid fa-arrow-left"></i> ট্র্যাকিং প্রোফাইলস</a>
                <span class="text-slate-300">/</span><span class="text-slate-500"><?= $isEdit ? 'এডিট মোড' : 'নতুন প্রোফাইল' ?></span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                <span><?= $isEdit ? 'প্রোফাইল এডিট: ' . htmlspecialchars($profileData['name']) : 'নতুন ট্র্যাকিং প্রোফাইল তৈরি' ?></span>
                <span class="text-xs <?= $isEdit ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' ?> px-2.5 py-0.5 rounded-full font-bold"><?= $isEdit ? 'ID #' . (int)$profileData['id'] : 'New' ?></span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">মেটা কনভার্সন এপিআই (CAPI), গুগল ট্যাগ ম্যানেজার ও টিকটক পিক্সেল সেন্ট্রাল কনফিগারেশন।</p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="tracking_profiles.php" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 transition shadow-xs flex items-center gap-1.5"><i class="fa-solid fa-xmark"></i> বাতিল করুন</a>
            <button type="button" onclick="window.saveConfiguration()" id="btnSaveTop" class="px-4 py-2 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 rounded-xl text-xs font-bold text-white transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-floppy-disk"></i> সংরক্ষণ করুন
            </button>
        </div>
    </div>

    <!-- Main Grid: Left Form (8 cols), Right Preview (4 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Area (8 cols) -->
        <div class="lg:col-span-8 space-y-5">
            <!-- Profile Name Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                <label for="profile_name" class="block text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-tag text-orange-600"></i> প্রোফাইলের নাম (Profile Name) <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="profile_name" name="profile_name" autocomplete="off" aria-label="প্রোফাইলের নাম" value="<?= htmlspecialchars((string)($profileData['name'] ?? '')) ?>" placeholder="e.g. Diaper Main Meta CAPI Campaign" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                <p class="text-[11px] text-slate-400">এই নামটি ল্যান্ডিং পেজ সেটিংসের ড্রপডাউনে প্রদর্শিত হবে।</p>
            </div>

            <!-- Meta CAPI Card -->
            <div class="bg-white rounded-2xl border <?= $metaEnabled ? 'border-blue-400 ring-2 ring-blue-500/10' : 'border-slate-200/80' ?> p-5 shadow-xs transition-all duration-200" id="card-meta">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg font-bold shadow-xs"><i class="fa-brands fa-facebook"></i></div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">Meta Credential (CAPI & Pixel)<span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md transition-all duration-200 <?= $metaEnabled ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-400' ?>" id="status-meta"><?= $metaEnabled ? 'সক্রিয় (Active)' : 'নিষ্ক্রিয় (Off)' ?></span></h3>
                            <p class="text-[11px] text-slate-400">ফেসবুক পিক্সেল ও সার্ভার-সাইড কনভার্সন এপিআই (CAPI)</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="toggle-meta" name="toggle_meta" aria-label="Meta CAPI সক্রিয় অথবা নিষ্ক্রিয় করুন" onchange="window.togglePlatform('meta')" class="sr-only peer" <?= $metaEnabled ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>

                <div class="pt-4 space-y-4 <?= $metaEnabled ? '' : 'hidden' ?>" id="body-meta">
                    <div>
                        <label for="meta_pixel_id" class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5"><span>Pixel ID</span> <span class="text-rose-500 text-[10px]">*</span></label>
                        <input type="text" id="meta_pixel_id" name="meta_pixel_id" autocomplete="off" aria-label="Meta Pixel ID" value="<?= htmlspecialchars((string)($metaData['pixel_id'] ?? '')) ?>" placeholder="e.g. 1994527531123015" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>
                    <div>
                        <label for="meta_capi_token" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between"><span>Conversions API Access Token</span><span class="text-[10px] text-blue-600 font-normal">Events Manager > Settings</span></label>
                        <div class="relative">
                            <input type="password" id="meta_capi_token" name="meta_capi_token" aria-label="Conversions API Access Token" autocomplete="new-password" value="<?= htmlspecialchars((string)($metaData['capi_token'] ?? '')) ?>" placeholder="EAARTuuEigig..." class="w-full pl-3.5 pr-10 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            <button type="button" onclick="window.toggleSecretVisibility('meta_capi_token', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs" aria-label="টোকেন প্রদর্শন বা গোপন করুন"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div>
                        <label for="meta_test_event_code" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between"><span>Test Event Code <span class="text-slate-400 font-normal">(ঐচ্ছিক / Optional)</span></span><span class="text-[10px] text-slate-400 font-normal">Events Manager > Test Events</span></label>
                        <input type="text" id="meta_test_event_code" name="meta_test_event_code" autocomplete="off" aria-label="Meta Test Event Code" value="<?= htmlspecialchars((string)($metaData['test_event_code'] ?? '')) ?>" placeholder="e.g. TEST12345" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                        <p class="text-[10px] text-slate-400 mt-1">লাইভ ক্যাম্পেইন চালুর সময় এটি ফাঁকা রাখুন; কেবল টেস্ট করার সময় কোডটি দিন।</p>
                    </div>
                </div>
            </div>

            <!-- Google GTM & GA4 Card -->
            <div class="bg-white rounded-2xl border <?= $googleEnabled ? 'border-emerald-400 ring-2 ring-emerald-500/10' : 'border-slate-200/80' ?> p-5 shadow-xs transition-all duration-200" id="card-google">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg font-bold shadow-xs"><i class="fa-brands fa-google"></i></div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">Google Credential (GTM & GA4)<span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md transition-all duration-200 <?= $googleEnabled ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' ?>" id="status-google"><?= $googleEnabled ? 'সক্রিয় (Active)' : 'নিষ্ক্রিয় (Off)' ?></span></h3>
                            <p class="text-[11px] text-slate-400">ট্যাগ ম্যানেজার, অ্যানালিটিক্স ৪ এবং গুগল অ্যাডস কনভার্সন</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="toggle-google" name="toggle_google" aria-label="Google Credential সক্রিয় অথবা নিষ্ক্রিয় করুন" onchange="window.togglePlatform('google')" class="sr-only peer" <?= $googleEnabled ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                    </label>
                </div>

                <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 <?= $googleEnabled ? '' : 'hidden' ?>" id="body-google">
                    <div>
                        <label for="google_gtm_id" class="block text-xs font-bold text-slate-700 mb-1">GTM Container ID</label>
                        <input type="text" id="google_gtm_id" name="google_gtm_id" autocomplete="off" aria-label="GTM Container ID" value="<?= htmlspecialchars((string)($googleData['gtm_id'] ?? '')) ?>" placeholder="GTM-XXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    </div>
                    <div>
                        <label for="google_ga4_id" class="block text-xs font-bold text-slate-700 mb-1">GA4 Measurement ID</label>
                        <input type="text" id="google_ga4_id" name="google_ga4_id" autocomplete="off" aria-label="GA4 Measurement ID" value="<?= htmlspecialchars((string)($googleData['ga4_id'] ?? '')) ?>" placeholder="G-XXXXXXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    </div>
                    <div>
                        <label for="google_conv_id" class="block text-xs font-bold text-slate-700 mb-1">Ads Conversion ID</label>
                        <input type="text" id="google_conv_id" name="google_conv_id" autocomplete="off" aria-label="Ads Conversion ID" value="<?= htmlspecialchars((string)($googleData['conversion_id'] ?? '')) ?>" placeholder="AW-XXXXXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    </div>
                    <div>
                        <label for="google_conv_label" class="block text-xs font-bold text-slate-700 mb-1">Ads Conversion Label</label>
                        <input type="text" id="google_conv_label" name="google_conv_label" autocomplete="off" aria-label="Ads Conversion Label" value="<?= htmlspecialchars((string)($googleData['conversion_label'] ?? '')) ?>" placeholder="e.g. AbCdEfGh..." class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    </div>
                </div>
            </div>

            <!-- TikTok Card -->
            <div class="bg-white rounded-2xl border <?= $tiktokEnabled ? 'border-slate-800 ring-2 ring-slate-800/10' : 'border-slate-200/80' ?> p-5 shadow-xs transition-all duration-200" id="card-tiktok">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center text-lg font-bold shadow-xs"><i class="fa-brands fa-tiktok"></i></div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">TikTok Credential<span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md transition-all duration-200 <?= $tiktokEnabled ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-400' ?>" id="status-tiktok"><?= $tiktokEnabled ? 'সক্রিয় (Active)' : 'নিষ্ক্রিয় (Off)' ?></span></h3>
                            <p class="text-[11px] text-slate-400">টিকটক পিক্সেল ও ইভেন্টস এপিআই অ্যাক্সেস টোকেন</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="toggle-tiktok" name="toggle_tiktok" aria-label="TikTok Credential সক্রিয় অথবা নিষ্ক্রিয় করুন" onchange="window.togglePlatform('tiktok')" class="sr-only peer" <?= $tiktokEnabled ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-slate-900"></div>
                    </label>
                </div>

                <div class="pt-4 space-y-4 <?= $tiktokEnabled ? '' : 'hidden' ?>" id="body-tiktok">
                    <div>
                        <label for="tiktok_pixel_id" class="block text-xs font-bold text-slate-700 mb-1">TikTok Pixel ID</label>
                        <input type="text" id="tiktok_pixel_id" name="tiktok_pixel_id" autocomplete="off" aria-label="TikTok Pixel ID" value="<?= htmlspecialchars((string)($tiktokData['pixel_id'] ?? '')) ?>" placeholder="e.g. CXXXXXXXXXXXXXXX" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-800/20 focus:border-slate-800 transition">
                    </div>
                    <div>
                        <label for="tiktok_access_token" class="block text-xs font-bold text-slate-700 mb-1">TikTok Access Token</label>
                        <div class="relative">
                            <input type="password" id="tiktok_access_token" name="tiktok_access_token" aria-label="TikTok Access Token" autocomplete="new-password" value="<?= htmlspecialchars((string)($tiktokData['access_token'] ?? '')) ?>" placeholder="Enter Access Token" class="w-full pl-3.5 pr-10 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-800/20 focus:border-slate-800 transition">
                            <button type="button" onclick="window.toggleSecretVisibility('tiktok_access_token', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs" aria-label="টোকেন প্রদর্শন বা গোপন করুন"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Sticky Save Actions & Live JSON Inspector (4 cols) -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
            <!-- Save Action Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5"><i class="fa-solid fa-bolt text-amber-500"></i> অ্যাকশন ও প্রকাশনা</h3>
                <div class="space-y-2.5">
                    <button type="button" onclick="window.saveConfiguration()" id="btnSaveBottom" class="w-full py-3 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 rounded-xl text-sm font-bold text-white transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i><span>কনফিগারেশন সংরক্ষণ করুন</span>
                    </button>
                    <a href="tracking_profiles.php" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-arrow-left"></i> প্রোফাইল তালিকায় ফিরুন
                    </a>
                </div>
                <div class="p-3 bg-amber-50/70 border border-amber-200/60 rounded-xl text-[11px] text-amber-800 leading-relaxed flex items-start gap-2">
                    <i class="fa-solid fa-shield-halved text-amber-600 mt-0.5 text-xs"></i>
                    <span>ক্রেডেনশিয়ালস নিরাপদে স্টোর হবে এবং ল্যান্ডিং পেজে স্বয়ংক্রিয়ভাবে ইনজেক্ট হবে।</span>
                </div>
            </div>

            <!-- Live JSON Inspector Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5"><i class="fa-solid fa-code text-indigo-600"></i> লাইভ JSON স্ট্রাকচার</h3>
                    <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">Live Preview</span>
                </div>
                <label for="json_preview" class="sr-only">লাইভ JSON স্ট্রাকচার প্রিভিউ</label>
                <textarea id="json_preview" name="json_preview" aria-label="লাইভ JSON স্ট্রাকচার প্রিভিউ" readonly rows="8" class="w-full p-3 bg-slate-900 border border-slate-800 text-emerald-400 font-mono text-[11px] rounded-xl focus:outline-none resize-none leading-relaxed select-all"></textarea>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="window.copyJsonPreview()" class="flex-1 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-regular fa-copy"></i> কপি JSON
                    </button>
                    <button type="button" onclick="window.downloadJsonPreview()" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1 cursor-pointer" title="ডাউনলোড .json">
                        <i class="fa-solid fa-download"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
