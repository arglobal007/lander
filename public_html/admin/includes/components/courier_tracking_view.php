<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Tracking Radar View Component
 * Multi-Search, Visual Journey Timeline & Live Sync UI.
 * Strictly < 260 lines. Complies with 200-300 lines limit.
 */
?>

<?php
$trackTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$isTrackPathaoOnly = ($trackTenantId !== 6);
$quickTrackSamples = [];
try {
    $tDb = baby_katha_db();
    $tSql = $trackTenantId > 1 ? "tenant_id = {$trackTenantId}" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
    $qStmt = $tDb->query("SELECT order_number, consignment_id, courier_provider FROM orders WHERE deleted_at IS NULL AND {$tSql} AND consignment_id IS NOT NULL AND consignment_id != '' ORDER BY id DESC LIMIT 2");
    $quickTrackSamples = $qStmt ? ($qStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
} catch (Throwable $e) {}
?>
<!-- Search Radar Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 sm:p-6 space-y-4">
    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
        <i class="fa-solid fa-crosshairs text-orange-600"></i> লাইভ ট্র্যাকিং সার্চ
    </h3>

    <form id="trackingSearchForm" onsubmit="handleTrackingSearch(event)" class="grid grid-cols-1 lg:grid-cols-4 gap-3">
        <div class="lg:col-span-1">
            <label for="trackProvider" class="block text-xs font-bold text-gray-700 mb-1">কুরিয়ার নির্বাচন</label>
            <select id="trackProvider" name="provider" aria-label="কুরিয়ার নির্বাচন" class="w-full h-11 text-xs font-semibold border border-gray-300 rounded-lg px-3 bg-white focus:ring-2 focus:ring-orange-500">
                <option value="auto">🔍 অটো-ডিটেক্ট (Auto)</option>
                <?php if (!$isTrackPathaoOnly): ?>
                <option value="steadfast">Steadfast Courier</option>
                <?php endif; ?>
                <option value="pathao">Pathao Aladdin</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="trackQuery" class="block text-xs font-bold text-gray-700 mb-1">CID, Tracking Code, ইনভয়েস বা ফোন নম্বর *</label>
            <div class="relative">
                <input type="text" id="trackQuery" name="track_query" autocomplete="off" aria-label="CID, Tracking Code, ইনভয়েস অথবা কাস্টমার ফোন নম্বর" required placeholder="Consignment ID, অর্ডার নম্বর বা 017XXXXXXXX" class="w-full h-11 text-xs font-mono border border-gray-300 rounded-lg pl-9 pr-3 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            </div>
        </div>

        <div class="lg:col-span-1 flex items-end">
            <button type="submit" id="btnTrackSubmit" class="w-full h-11 px-4 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-satellite-dish"></i> লাইভ ট্র্যাক করুন
            </button>
        </div>
    </form>

    <div id="trackErrorBanner" class="hidden p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2"></div>

    <div class="text-[11px] text-gray-500 flex flex-wrap items-center gap-2">
        <span>💡 সাম্প্রতিক পার্সেল:</span>
        <?php if (!empty($quickTrackSamples)): foreach ($quickTrackSamples as $idx => $qs): ?>
            <?php if ($idx > 0): ?><span class="text-gray-300">|</span><?php endif; ?>
            <button type="button" onclick="setQuickTrack('<?= htmlspecialchars((string)$qs['consignment_id']) ?>', '<?= htmlspecialchars(strtolower((string)($qs['courier_provider'] ?? ($isTrackPathaoOnly ? 'pathao' : 'auto')))) ?>')" class="font-mono text-orange-600 hover:underline whitespace-nowrap">
                #<?= htmlspecialchars((string)($qs['order_number'] ?: $qs['consignment_id'])) ?> (<?= htmlspecialchars((string)$qs['consignment_id']) ?>)
            </button>
        <?php endforeach; else: ?>
            <span class="text-gray-400">কুরিয়ার সিআইডি বা ফোন নম্বর দিয়ে সার্চ করুন</span>
        <?php endif; ?>
    </div>
</div>

<!-- Radar Results Panel (Hidden by default) -->
<div id="trackResultPanel" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden space-y-6">
    <!-- Header with Provider & Status Badge -->
    <div class="p-6 bg-gradient-to-r from-gray-900 to-gray-800 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-orange-400 uppercase tracking-wider">
                <i class="fa-solid fa-satellite-dish"></i> কনসাইনমেন্ট ট্র্যাকিং রিপোর্ট
            </div>
            <div class="text-lg sm:text-2xl font-black mt-1 flex flex-wrap items-center gap-2 sm:gap-3">
                <span id="resCidDisplay" class="break-all">CID-XXXX</span>
                <span id="resProviderBadge" class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-white/20 text-white whitespace-nowrap shrink-0">Steadfast</span>
            </div>
            <div class="text-xs text-gray-300 mt-1 flex items-center gap-2">
                <i class="fa-regular fa-clock"></i> সর্বশেষ সার্ভার আপডেট: <span id="resTimestampDisplay">-</span>
            </div>
        </div>

        <!-- Pulse Status Badge -->
        <div class="self-start sm:self-auto">
            <div id="resStatusBadge" class="px-4 py-2 rounded-xl text-sm font-black flex items-center gap-2 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="resStatusText">ডেলিভার্ড</span>
            </div>
        </div>
    </div>

    <!-- Visual Journey Timeline -->
    <div class="px-6 py-4">
        <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-4 flex items-center gap-1.5">
            <i class="fa-solid fa-route text-orange-600"></i> পার্সেল লাইফসাইকেল ট্র্যাকিং টাইমলাইন
        </h4>
        <div class="relative flex flex-col md:flex-row items-center justify-between gap-4 md:gap-2">
            <!-- Connecting Line -->
            <div class="hidden md:block absolute top-1/2 left-8 right-8 h-1 bg-gray-200 -translate-y-1/2 z-0"></div>
            
            <!-- Step 1: Booked -->
            <div class="step-node relative z-10 flex flex-col items-center text-center space-y-1 w-full md:w-1/5" id="stepNode1">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-emerald-500 text-white shadow-sm ring-4 ring-white">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div class="text-xs font-bold text-gray-800">বুকিং সম্পন্ন</div>
                <div class="text-[10px] text-gray-500">পার্সেল তৈরি হয়েছে</div>
            </div>

            <!-- Step 2: Picked Up -->
            <div class="step-node relative z-10 flex flex-col items-center text-center space-y-1 w-full md:w-1/5" id="stepNode2">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-gray-200 text-gray-500 ring-4 ring-white">
                    <i class="fa-solid fa-box"></i>
                </div>
                <div class="text-xs font-bold text-gray-800">পিকআপ হয়েছে</div>
                <div class="text-[10px] text-gray-500">রাইডার পার্সেল সংগ্রহ করেছে</div>
            </div>

            <!-- Step 3: In Transit -->
            <div class="step-node relative z-10 flex flex-col items-center text-center space-y-1 w-full md:w-1/5" id="stepNode3">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-gray-200 text-gray-500 ring-4 ring-white">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div class="text-xs font-bold text-gray-800">হাবে ট্রানজিট</div>
                <div class="text-[10px] text-gray-500">গন্তব্য হাবে সর্টিং</div>
            </div>

            <!-- Step 4: Out for Delivery -->
            <div class="step-node relative z-10 flex flex-col items-center text-center space-y-1 w-full md:w-1/5" id="stepNode4">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-gray-200 text-gray-500 ring-4 ring-white">
                    <i class="fa-solid fa-person-biking"></i>
                </div>
                <div class="text-xs font-bold text-gray-800">ডেলিভারির জন্য বের</div>
                <div class="text-[10px] text-gray-500">রাইডার ডেলিভারির পথে</div>
            </div>

            <!-- Step 5: Final Status -->
            <div class="step-node relative z-10 flex flex-col items-center text-center space-y-1 w-full md:w-1/5" id="stepNode5">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-gray-200 text-gray-500 ring-4 ring-white">
                    <i class="fa-solid fa-flag-checkered"></i>
                </div>
                <div class="text-xs font-bold text-gray-800" id="stepNode5Label">চূড়ান্ত ফলাফল</div>
                <div class="text-[10px] text-gray-500" id="stepNode5Desc">ডেলিভার্ড / ফেরত</div>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="px-6 py-4 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-b border-gray-100 bg-gray-50/50">
        <div>
            <div class="text-xs text-gray-500">গ্রাহকের বিবরণ</div>
            <div class="text-sm font-bold text-gray-900 mt-0.5" id="resCustomerName">-</div>
            <div class="text-xs font-mono text-gray-600" id="resCustomerPhone">-</div>
            <div class="text-xs text-gray-500 mt-1" id="resCustomerAddress">-</div>
        </div>

        <div>
            <div class="text-xs text-gray-500">ফাইন্যান্সিয়াল বিবরণ</div>
            <div class="text-sm font-bold text-orange-600 mt-0.5">COD: <span id="resCodAmount">৳0.00</span></div>
            <div class="text-xs text-gray-600 mt-0.5">ডেলিভারি ফি: <span id="resDeliveryFee">৳0.00</span></div>
            <div class="text-xs text-gray-500 mt-1">পেমেন্ট স্ট্যাটাস: <span id="resPaymentStatus" class="font-bold text-gray-700">কুরিয়ারে পেন্ডিং</span></div>
        </div>

        <div>
            <div class="text-xs text-gray-500">সিস্টেম রেফারেন্স</div>
            <div class="text-xs font-mono text-gray-800 mt-0.5">অর্ডার #: <span id="resOrderNumber" class="font-bold">-</span></div>
            <div class="text-xs font-mono text-gray-600 mt-0.5">ট্র্যাকিং কোড: <span id="resTrackingCode">-</span></div>
            <div class="mt-2" id="resSyncLocalBox">
                <button type="button" onclick="syncWithLocalDb()" class="px-3 py-1.5 bg-orange-600 text-white rounded-lg text-xs font-bold hover:bg-orange-700 transition shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-arrows-rotate"></i> লোকাল ডেটাবেজে সিঙ্ক করুন
                </button>
            </div>
        </div>
    </div>

    <!-- Developer Diagnostic Accordion -->
    <div class="px-6 pb-6">
        <details class="group border border-gray-200 rounded-lg p-3 bg-white">
            <summary class="cursor-pointer text-xs font-bold text-gray-600 flex items-center justify-between">
                <span><i class="fa-solid fa-code text-gray-400 mr-1.5"></i> র' এপিআই রেসপন্স (Raw JSON Response)</span>
                <i class="fa-solid fa-chevron-down text-gray-400 group-open:rotate-180 transition"></i>
            </summary>
            <pre id="rawJsonResponse" class="mt-3 text-[11px] font-mono bg-gray-900 text-emerald-400 p-3 rounded-lg overflow-x-auto max-h-64"></pre>
        </details>
    </div>
</div>
