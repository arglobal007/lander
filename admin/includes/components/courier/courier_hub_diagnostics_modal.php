<?php
declare(strict_types=1);

/**
 * Component: Courier API Diagnostics & Pathao City/Zone Modal
 * Modular component extracted from admin/includes/components/courier_hub_panels.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- 3. API Diagnostics & Live Tester -->
<div id="hub-tester-panel" class="hidden bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
        <div>
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-terminal text-indigo-600"></i> কুরিয়ার API টেস্টার ও ডায়াগনস্টিকস
            </h3>
            <p class="text-xs text-slate-500 mt-0.5"><?= !empty($isPathaoOnly) ? 'Pathao Aladdin API-এর লাইভ কানেকশন ও স্টোর তালিকা যাচাই করুন।' : 'Steadfast এবং Pathao Aladdin API-এর লাইভ কানেকশন ও রেসপন্স লেটেন্সি যাচাই করুন।' ?></p>
        </div>
        <button type="button" onclick="CourierHub.runApiTest('<?= !empty($isPathaoOnly) ? 'pathao' : 'all' ?>')" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-2">
            <i class="fa-solid fa-play"></i> <?= !empty($isPathaoOnly) ? 'Pathao API টেস্ট করুন' : 'উভয় API টেস্ট করুন' ?>
        </button>
    </div>

    <div class="grid grid-cols-1 <?= !empty($isPathaoOnly) ? '' : 'md:grid-cols-2' ?> gap-4 text-xs">
        <?php if (empty($isPathaoOnly)): ?>
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
            <div class="flex items-center justify-between">
                <div class="font-extrabold text-slate-900 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span> Steadfast Courier API</div>
                <button type="button" onclick="CourierHub.runApiTest('steadfast')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">Test Live</button>
            </div>
            <div class="space-y-1 text-slate-600">
                <div>Endpoint: <code class="font-mono text-slate-800">portal.packzy.com/api/v1/</code></div>
                <div>Status: <span id="diag-sf-status" class="font-bold text-slate-800">অপেক্ষমাণ</span></div>
                <div>Latency: <span id="diag-sf-latency" class="font-bold text-slate-800">-</span></div>
                <div>লাইভ মার্চেন্ট ব্যালেন্স: <span id="diag-sf-balance" class="font-extrabold text-emerald-700">— (Test Live-এ দেখুন)</span></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
            <div class="flex items-center justify-between">
                <div class="font-extrabold text-slate-900 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span> Pathao Aladdin API v2</div>
                <button type="button" onclick="CourierHub.runApiTest('pathao')" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700 transition">Test Live</button>
            </div>
            <div class="space-y-1 text-slate-600">
                <div>Endpoint: <code class="font-mono text-slate-800">api-hermes.pathao.com/aladdin/</code></div>
                <div>Status: <span id="diag-pt-status" class="font-bold text-slate-800">অপেক্ষমাণ</span></div>
                <div>Latency: <span id="diag-pt-latency" class="font-bold text-slate-800">-</span></div>
                <div>অ্যাক্টিভ পিকআপ স্টোর: <span id="diag-pt-store" class="font-extrabold text-rose-700">Misty Rani Shop(Jashore) #258728</span></div>
            </div>
        </div>
    </div>

    <div>
        <span class="block font-bold text-slate-700 mb-1 text-xs">রিয়েল-টাইম ডায়াগনস্টিকস লগ ও JSON রেসপন্স</span>
        <pre id="diag-console" class="p-4 rounded-xl bg-slate-900 text-emerald-400 font-mono text-xs overflow-x-auto max-h-60">// '<?= !empty($isPathaoOnly) ? 'Pathao API টেস্ট করুন' : 'উভয় API টেস্ট করুন' ?>' বাটনে ক্লিক করলে লাইভ ডায়াগনস্টিকস রেসপন্স এখানে দেখা যাবে...</pre>
    </div>
</div>

<!-- 5. Pathao Bulk City/Zone Selection Modal -->
<div id="hub-pathao-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-motorcycle text-rose-600"></i> Pathao কুরিয়ার পুশ কনফিগারেশন</h3>
            <button type="button" onclick="CourierHub.closePathaoModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label for="hub-pathao-store" class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
                    <span><i class="fa-solid fa-warehouse text-rose-600 mr-1"></i> পিকআপ ওয়্যারহাউস / স্টোর</span>
                    <span id="hub-pathao-store-badge" class="text-[10px] text-emerald-700 font-bold bg-emerald-100 px-1.5 py-0.2 rounded">অটো-শনাক্ত</span>
                </label>
                <select id="hub-pathao-store" name="pathao_store" aria-label="পিকআপ স্টোর সিলেক্ট করুন" class="w-full rounded-xl border border-rose-300 bg-rose-50/40 px-3 py-2 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-rose-500">
                    <?php
                    $diagStores = array_values(array_filter($hubBranches ?? [], static fn($b) => !empty($b['pathao_store_id'])));
                    if (!empty($diagStores)):
                        foreach ($diagStores as $idx => $b):
                            $sid = (int)$b['pathao_store_id'];
                            $sname = htmlspecialchars((string)($b['branch_name'] ?? ('Store #' . $sid)));
                    ?>
                        <option value="<?= $sid ?>"<?= $idx === 0 ? ' selected' : '' ?>>🏬 <?= $sname ?> - #<?= $sid ?></option>
                    <?php endforeach; else: ?>
                        <option value="258728" selected>🏬 Default Store - #258728</option>
                    <?php endif; ?>
                </select>
                <p class="text-[10px] text-slate-500 mt-0.5">💡 পাঠাও রাইডার এই নির্দিষ্ট স্টোরে গিয়ে পার্সেল পিকআপ করবে।</p>
            </div>
            <div>
                <label for="hub-pathao-city" class="block font-bold text-slate-700 mb-1">জেলা / সিটি সিলেক্ট করুন (Pathao City)</label>
                <select id="hub-pathao-city" name="pathao_city" aria-label="জেলা / সিটি সিলেক্ট করুন" onchange="CourierHub.loadPathaoZones(this.value)" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-medium">
                    <option value="1">Dhaka (Default)</option>
                </select>
            </div>
            <div>
                <label for="hub-pathao-zone" class="block font-bold text-slate-700 mb-1">জোন / এরিয়া সিলেক্ট করুন (Pathao Zone)</label>
                <select id="hub-pathao-zone" name="pathao_zone" aria-label="জোন / এরিয়া সিলেক্ট করুন" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-medium">
                    <option value="1">Select Zone...</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="CourierHub.closePathaoModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">বাতিল</button>
            <button type="button" onclick="CourierHub.confirmPathaoPush()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">🚀 Pathao-তে পাঠান</button>
        </div>
    </div>
</div>
