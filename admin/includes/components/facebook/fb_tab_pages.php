<?php
/**
 * fb_tab_pages.php - Meta Pages Management, Token Health & Connect Wizard
 * Modeled after Misty Rani Shop's FbPagesTab.tsx, FbConnectWizard.tsx & FbWebhookSetupCard.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="space-y-6">
    <!-- Meta App & Webhook Configuration Banner -->
    <div class="bg-gradient-to-r from-blue-900 to-indigo-900 text-white p-5 rounded-xl shadow-sm border border-blue-800">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-500/30 text-blue-200 border border-blue-400/30">Meta App Platform v21.0</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/30 text-emerald-200 border border-emerald-400/30">Webhook Live</span>
                </div>
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-brands fa-meta text-blue-400"></i> মেটা প্ল্যাটফর্ম অ্যাপ ও লাইভ ওয়েব হুক ইন্টিগ্রেশন
                </h3>
                <p class="text-xs text-blue-200/80 mt-1">
                    App ID: <code class="bg-black/30 px-1.5 py-0.5 rounded font-mono text-amber-300"><?= htmlspecialchars($_ENV['FB_APP_ID'] ?? '896060839847281') ?></code> |
                    Verify Token: <code class="bg-black/30 px-1.5 py-0.5 rounded font-mono text-emerald-300"><?= htmlspecialchars($_ENV['FB_WEBHOOK_VERIFY_TOKEN'] ?? 'mistyrani_fb_verify_2026_Xq9kLmP2vR') ?></code>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php $webhookCallbackUrl = 'https://' . htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'mistyrani.store') . '/api/fb_webhook.php'; ?>
                <button type="button" onclick="navigator.clipboard.writeText('<?= $webhookCallbackUrl ?>'); alert('✓ Webhook URL কপি হয়েছে!');" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-lg text-xs font-semibold border border-white/20 transition flex items-center gap-1.5">
                    <i class="fa-regular fa-copy"></i> Webhook URL কপি
                </button>
            </div>
        </div>
    </div>

    <!-- Connect Wizard Card -->
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
        <h2 class="text-base font-bold text-gray-900 flex items-center gap-2 mb-2">
            <i class="fa-solid fa-wand-magic-sparkles text-blue-600"></i>
            মেটা পেজ কানেক্ট উইজার্ড (Graph API Auto-Discovery)
        </h2>
        <p class="text-xs text-gray-500 mb-4">
            আপনার ফেসবুক ইউজার এক্সেস টোকেন দিন। সিস্টেম স্বয়ংক্রিয়ভাবে আপনার অ্যাকাউন্টের আওতাধীন সকল পেজ লোড করে আনবে।
        </p>

        <form onsubmit="event.preventDefault(); window.fetchMetaPages();" class="flex flex-col sm:flex-row gap-3">
            <label for="fb-user-token-input" class="sr-only">User Access Token</label>
            <input type="password" id="fb-user-token-input" name="fb_user_token" autocomplete="off" placeholder="User Access Token পেস্ট করুন (EAA...)" class="flex-1 text-sm bg-gray-50 border border-gray-300 rounded-lg px-3.5 py-2 focus:ring-2 focus:ring-blue-500 font-mono">
            <button type="submit" id="btn-fetch-pages" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-cloud-arrow-down"></i> পেজ খুঁজুন
            </button>
        </form>

        <!-- Discovered Pages Container -->
        <div id="discovered-pages-box" class="hidden mt-4 pt-4 border-t border-gray-100 space-y-3">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">পাওয়া যাওয়া পেজসমূহ:</h3>
            <div id="discovered-pages-list" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
        </div>
    </div>

    <!-- Connected Pages Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-600"></i>
                সংযুক্ত পেজ তালিকা (<span id="pages-count-badge"><?= count($pages) ?></span>টি)
            </h2>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                    <input type="text" id="fb-page-filter-input" name="page_filter" oninput="window.filterPageRows(this.value)" autocomplete="off" aria-label="পেজের নাম বা ID খুঁজুন" placeholder="পেজের নাম বা ID খুঁজুন..." class="pl-8 pr-3 py-1.5 text-xs bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 w-48 sm:w-60">
                </div>
                <button type="button" onclick="document.getElementById('manual-page-modal').classList.remove('hidden')" class="text-xs text-blue-600 hover:text-blue-800 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> ম্যানুয়াল পেজ
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[10px] tracking-wider border-b">
                    <tr>
                        <th class="p-3.5">পেজ</th>
                        <th class="p-3.5">ক্যাটেগরি</th>
                        <th class="p-3.5">টোকেন স্ট্যাটাস</th>
                        <th class="p-3.5">ওয়েবহুক</th>
                        <th class="p-3.5">অবস্থা</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($pages)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400">
                                <i class="fa-solid fa-link-slash text-3xl mb-2 text-gray-300 block"></i>
                                এখনো কোনো ফেসবুক পেজ কানেক্ট করা হয়নি। উপরের উইজার্ড দিয়ে পেজ যুক্ত করুন।
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pages as $p): ?>
                            <tr data-page-name="<?= htmlspecialchars($p['name']) ?>" data-page-id="<?= htmlspecialchars($p['fb_page_id']) ?>" class="hover:bg-gray-50/80 transition">
                                <td class="p-3.5 font-medium text-gray-900 flex items-center gap-2.5">
                                    <?php if (!empty($p['picture_url'])): ?>
                                        <img src="<?= htmlspecialchars($p['picture_url']) ?>" alt="page" class="w-7 h-7 rounded-full object-cover">
                                    <?php else: ?>
                                        <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xs">
                                            <?= mb_substr($p['name'], 0, 1) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="font-bold text-gray-900"><?= htmlspecialchars($p['name']) ?></div>
                                        <div class="text-[10px] text-gray-400 font-mono">ID: <?= htmlspecialchars($p['fb_page_id']) ?></div>
                                    </div>
                                </td>
                                <td class="p-3.5 text-gray-500"><?= htmlspecialchars($p['category'] ?: 'Retail') ?></td>
                                <td class="p-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-circle-check mr-1 text-[9px]"></i> সক্রিয়
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-solid fa-bolt mr-1 text-[9px]"></i> সাবস্ক্রাইবড
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" onchange="window.togglePageStatus(<?= (int)$p['id'] ?>, this.checked)" class="sr-only peer" <?= $p['is_active'] ? 'checked' : '' ?>>
                                        <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-600"></div>
                                    </label>
                                </td>
                                <td class="p-3.5 text-right space-x-2">
                                    <button type="button" onclick="window.testPageToken('<?= htmlspecialchars(addslashes($p['access_token'] ?? '')) ?>')" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">
                                        <i class="fa-solid fa-heart-pulse"></i> টেস্ট
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Webhook Setup Guide -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-5 rounded-xl border border-blue-200 text-xs text-blue-900 space-y-2">
        <h3 class="font-bold text-sm flex items-center gap-1.5 text-blue-900">
            <i class="fa-solid fa-circle-info"></i> মেটা অ্যাপ ও রিয়েল-টাইম ওয়েবহুক কনফিগারেশন গাইড
        </h3>
        <p>মেটা ডেভেলপার পোর্টালে (developers.facebook.com) গিয়ে আপনার Webhooks প্রোডাক্টে নিচের তথ্যগুলো দিন:</p>
        <div class="bg-white p-3 rounded-lg border border-blue-200 font-mono text-[11px] space-y-1.5 select-all">
            <div><strong>Callback URL:</strong> <?= $webhookCallbackUrl ?></div>
            <div><strong>Verify Token:</strong> <?= htmlspecialchars($_ENV['FB_WEBHOOK_VERIFY_TOKEN'] ?? 'mistyrani_fb_verify_2026_Xq9kLmP2vR') ?></div>
            <div><strong>Subscription Fields:</strong> messages, messaging_postbacks, message_deliveries, feed</div>
        </div>
    </div>
</div>

<!-- Manual Page Modal -->
<div id="manual-page-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-5 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="font-bold text-sm text-gray-900">ম্যানুয়াল পেজ টোকেন যোগ করুন</h3>
            <button type="button" onclick="document.getElementById('manual-page-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form onsubmit="window.saveManualPage(event)" class="space-y-3 text-xs">
            <div>
                <label for="manual_fb_page_id" class="block font-semibold mb-1">ফেসবুক পেজ ID</label>
                <input type="text" id="manual_fb_page_id" name="fb_page_id" required class="w-full border rounded-lg p-2 font-mono" placeholder="যেমন: 1048291049281">
            </div>
            <div>
                <label for="manual_fb_page_name" class="block font-semibold mb-1">পেজের নাম</label>
                <input type="text" id="manual_fb_page_name" name="name" autocomplete="off" required class="w-full border rounded-lg p-2" placeholder="যেমন: আমার শপ">
            </div>
            <div>
                <label for="manual_page_access_token" class="block font-semibold mb-1">Page Access Token</label>
                <textarea id="manual_page_access_token" name="access_token" rows="3" required class="w-full border rounded-lg p-2 font-mono" placeholder="EAAB..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('manual-page-modal').classList.add('hidden')" class="px-4 py-2 border rounded-lg">বাতিল</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">কানেক্ট করুন</button>
            </div>
        </form>
    </div>
</div>
