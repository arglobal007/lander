<?php
declare(strict_types=1);

/**
 * Admin Dashboard - AI Morning Executive Briefing Card
 * Displays multi-channel daily business briefing, key metrics & 1-click WhatsApp dispatch.
 * Elegant Warm White & Amber-Orange Light Luxury Theme (FAANG Standard).
 * 
 * FAANG Modular Architecture - Rule 3 Compliant (< 180 lines).
 * 
 * @package Khajurabazar
 * @version 3.456.0
 */

require_once dirname(__DIR__, 3) . '/includes/services/executive_briefing_service.php';
require_once dirname(__DIR__, 3) . '/includes/services/executive_briefing_formatter.php';

$briefingTid = $activeTenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
$briefingData = ExecutiveBriefingService::getExecutiveBriefing($pdo, $briefingTid);
$waText = ExecutiveBriefingFormatter::formatWhatsAppBriefing($briefingData);
$ownerPhone = $briefingData['owner_phone'] ?? '';
$waLink = $ownerPhone !== '' 
    ? ExecutiveBriefingFormatter::getWhatsAppDeepLink($ownerPhone, $waText)
    : "https://wa.me/?text=" . rawurlencode($waText);

$y = $briefingData['yesterday'] ?? [];
$t = $briefingData['today'] ?? [];
$c = $briefingData['courier'] ?? [];
$r = $briefingData['risk_summary'] ?? [];
$insights = $briefingData['ai_insights'] ?? [];
$riskCount = (int)($r['total_risk'] ?? 0);
?>

<div id="executive-briefing-card" class="bg-white rounded-2xl p-4 sm:p-6 shadow-xs border border-amber-200/90 relative overflow-hidden mb-6">
    <!-- Top Warm Gradient Edge Line -->
    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600"></div>

    <!-- Soft Ambient Warm Glow FX -->
    <div class="absolute -right-16 -top-16 w-56 h-56 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -left-16 -bottom-16 w-56 h-56 bg-orange-400/10 rounded-full blur-3xl pointer-events-none"></div>

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-amber-100 relative z-10">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-center text-white text-lg font-bold shadow-sm shadow-orange-500/25 shrink-0">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-base sm:text-lg font-black tracking-tight text-slate-900 flex items-center gap-1.5">
                        <?php $h = (int)date('G'); $tod = ($h >= 5 && $h < 12) ? 'Morning' : (($h >= 12 && $h < 17) ? 'Afternoon' : (($h >= 17 && $h < 21) ? 'Evening' : 'Night')); ?>
                        <span>AI <?= $tod ?> Executive Briefing</span>
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-orange-50 text-orange-700 border border-orange-200">
                        <?= htmlspecialchars($briefingData['shop_name']) ?>
                    </span>
                    <span class="text-xs text-slate-400 font-medium">
                        • <?= htmlspecialchars($briefingData['generated_at']) ?>
                    </span>
                </div>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    দৈনিক ব্যবসার সারাংশ, কুরিয়ার রিটার্ন সেভার ও স্বয়ংক্রিয় এআই ইনসাইটস
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="<?= htmlspecialchars($waLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs active:scale-95 cursor-pointer">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span class="hidden sm:inline">হোয়াটসঅ্যাপে পাঠান</span>
                <span class="sm:hidden">শেয়ার</span>
            </a>
            <button type="button" onclick="const bd = document.getElementById('briefing-details'); const icon = document.getElementById('briefing-toggle-icon'); const isHidden = getComputedStyle(bd).display === 'none'; bd.classList.remove('hidden', 'sm:block'); bd.style.display = isHidden ? 'block' : 'none'; icon.classList.toggle('rotate-180', !isHidden);" class="min-h-[38px] px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center gap-1.5 text-xs font-bold transition border border-slate-200 cursor-pointer" title="প্যানেল লুকান / দেখুন">
                <span class="text-[11px] sm:hidden">বিস্তারিত</span>
                <i id="briefing-toggle-icon" class="fa-solid fa-chevron-down transition-transform duration-200"></i>
            </button>
        </div>
    </div>

    <!-- Briefing Body (Open by default on Desktop, Collapsible on Mobile) -->
    <div id="briefing-details" class="pt-4 space-y-4 relative z-10 hidden sm:block">
        <!-- 4 Key Executive Metrics Chips -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-gradient-to-br from-amber-50/60 to-white border border-amber-200/90 rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-amber-700">
                    <span>গতকালকের সেলস</span>
                    <i class="fa-solid fa-coins text-amber-500"></i>
                </div>
                <h4 class="text-xl font-black text-slate-900 mt-1">৳<?= number_format((float)($y['revenue'] ?? 0)) ?></h4>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">
                    মোট <?= (int)($y['confirmed_orders'] ?? 0) ?>টি অর্ডার কনফার্মড
                </p>
            </div>

            <div class="bg-gradient-to-br from-emerald-50/60 to-white border border-emerald-200/90 rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                    <span>কনফার্মেশন রেট</span>
                    <i class="fa-solid fa-chart-line text-emerald-500"></i>
                </div>
                <h4 class="text-xl font-black text-emerald-600 mt-1"><?= number_format((float)($y['conversion_rate'] ?? 0), 1) ?>%</h4>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">
                    মোট লিড: <?= (int)($y['total_orders'] ?? 0) ?>টি
                </p>
            </div>

            <div class="bg-gradient-to-br from-sky-50/60 to-white border border-sky-200/90 rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-sky-700">
                    <span>রানিং কুরিয়ার পার্সেল</span>
                    <i class="fa-solid fa-truck-fast text-sky-500"></i>
                </div>
                <h4 class="text-xl font-black text-sky-700 mt-1"><?= (int)($c['in_transit'] ?? 0) ?>টি</h4>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">
                    ডেলিভারি সাকসেস: <?= number_format((float)($c['delivery_rate'] ?? 0), 1) ?>%
                </p>
            </div>

            <div class="bg-gradient-to-br <?= $riskCount > 0 ? 'from-rose-50/70 to-white border-rose-300' : 'from-emerald-50/60 to-white border-emerald-200/90' ?> border rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider <?= $riskCount > 0 ? 'text-rose-700' : 'text-emerald-700' ?>">
                    <span>রিটার্ন সেভার স্ট্যাটাস</span>
                    <i class="fa-solid <?= $riskCount > 0 ? 'fa-shield-halved text-rose-500' : 'fa-circle-check text-emerald-500' ?>"></i>
                </div>
                <h4 class="text-xl font-black <?= $riskCount > 0 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1">
                    <?= $riskCount > 0 ? "{$riskCount}টি ঝুঁকিপূর্ণ" : "০টি ঝুঁকি" ?>
                </h4>
                <p class="text-[11px] <?= $riskCount > 0 ? 'text-rose-500 font-medium' : 'text-slate-500 font-medium' ?> mt-0.5">
                    <?= $riskCount > 0 ? "সম্ভাব্য ক্ষতি: ৳" . number_format((float)($r['estimated_fee_loss'] ?? 0)) : "রিটার্ন রাডার অল-ক্লিয়ার" ?>
                </p>
            </div>
        </div>

        <!-- AI Insights & Action Items -->
        <?php if (!empty($insights)): ?>
        <div class="bg-gradient-to-r from-amber-50/90 via-orange-50/40 to-amber-50/60 border border-amber-200 rounded-xl p-4 space-y-2.5 shadow-2xs">
            <div class="flex items-center gap-2 text-amber-900 font-extrabold text-xs uppercase tracking-wide">
                <div class="w-6 h-6 rounded-lg bg-amber-500/20 text-amber-700 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
                <span>স্মার্ট এআই ইনসাইটস ও আজকের করণীয়:</span>
            </div>
            <ul class="space-y-2 text-xs text-slate-700 font-medium">
                <?php foreach ($insights as $insight): ?>
                    <li class="flex items-start gap-2.5 bg-white/80 backdrop-blur-xs p-2.5 rounded-lg border border-amber-100/80 shadow-2xs">
                        <span class="text-amber-500 mt-0.5 text-xs">⚡</span>
                        <span class="leading-relaxed"><?= htmlspecialchars($insight, ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>