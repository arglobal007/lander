<?php
declare(strict_types=1);

/**
 * Orders Hub - Return Saver Radar Alert Banner Component
 * Strictly < 50 lines (Rule 3 compliant).
 */
require_once dirname(__DIR__, 3) . '/includes/services/return_saver_radar_service.php';
$activeTid = $activeTenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
$isPartner = !empty($scope['is_partner']);
$pId = $isPartner ? (int)($scope['partner_id'] ?? 0) : null;
$bId = $isPartner ? (int)($scope['branch_id'] ?? 0) : null;
$riskSummary = ReturnSaverRadarService::getHighRiskSummary($pdo, $activeTid, $pId, $bId);
if (($riskSummary['total_risk'] ?? 0) > 0): 
?>
<div id="return-saver-radar-banner" class="mb-4 bg-gradient-to-r from-rose-500/10 via-red-500/10 to-amber-500/10 border border-rose-300 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center text-sm font-bold shadow-xs shrink-0 animate-pulse">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div class="min-w-0">
            <h4 class="text-xs sm:text-sm font-black text-slate-900 flex items-center gap-2">
                <span>রিটার্ন সেভার রাডার (Return Saver Radar)</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-900 border border-rose-300"><?= (int)$riskSummary['total_risk'] ?>টি পার্সেল ডেলিভারি ঝুঁকিতে!</span>
            </h4>
            <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                কুরিয়ারে ২য়/৩য় অ্যাটেমপ্ট ফেইল্ড বা হোল্ড রয়েছে। কাস্টমারকে এখনই নক দিন — <strong>সম্ভাব্য ৳<?= number_format((float)$riskSummary['estimated_fee_loss']) ?> ডেলিভারি ক্ষতি বাঁচান</strong>।
            </p>
        </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="filterOrdersByKpi('return_risk', false, this)" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition shadow-xs active:scale-95 cursor-pointer">
            <i class="fa-solid fa-bullseye text-[10px]"></i>
            <span>ঝুঁকিপূর্ণ পার্সেল দেখুন</span>
        </button>
    </div>
</div>
<?php endif; ?>
