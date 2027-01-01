<?php
declare(strict_types=1);

/**
 * Component: Courier & Logistics Fleet Radar
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 120 lines)
 * 
 * @version 3.354.0
 */

$hub = $hubSummary ?? [
    'ready_count' => 0, 'ready_cod' => 0,
    'transit_count' => 0, 'transit_cod' => 0,
    'delivered_count' => 0, 'returned_count' => 0,
];
?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4 flex flex-col justify-between">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-sm font-bold shadow-xs">
                <i class="fa-solid fa-truck-ramp-box"></i>
            </span>
            <div>
                <h3 class="font-extrabold text-sm text-slate-800">কুরিয়ার ও লজিস্টিক্স পালস (Logistics Pulse)</h3>
                <p class="text-[11px] text-slate-400">লাইভ কুরিয়ার পার্সেল ট্র্যাকিং ও COD সামারি — সব সময়ের মোট (টেস্ট/ডুপ্লিকেট বাদ)</p>
            </div>
        </div>
        <a href="courier_hub.php" class="text-xs font-bold text-blue-600 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-xl border border-blue-200/60 transition flex items-center gap-1 whitespace-nowrap shrink-0">
            <span>কুরিয়ার কমান্ড হাব</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- 4 Logistics Metric Tiles -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <!-- Tile 1: Ready / Unbooked -->
        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200/60 space-y-1">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] font-bold text-amber-700 uppercase leading-tight min-w-0">বুকিং বাকি (Ready)</span>
                <i class="fa-solid fa-box-open text-amber-500 text-xs shrink-0"></i>
            </div>
            <div class="text-xl font-black text-amber-800"><?= number_format((int)$hub['ready_count']) ?></div>
            <div class="text-[10px] text-amber-600 font-mono font-bold">COD: ৳<?= number_format((float)$hub['ready_cod']) ?></div>
        </div>

        <!-- Tile 2: In-Transit -->
        <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/60 space-y-1">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] font-bold text-blue-700 uppercase leading-tight min-w-0">পথে আছে (In Transit)</span>
                <i class="fa-solid fa-truck-moving text-blue-500 text-xs shrink-0"></i>
            </div>
            <div class="text-xl font-black text-blue-800"><?= number_format((int)$hub['transit_count']) ?></div>
            <div class="text-[10px] text-blue-600 font-mono font-bold">COD: ৳<?= number_format((float)$hub['transit_cod']) ?></div>
        </div>

        <!-- Tile 3: Delivered -->
        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200/60 space-y-1">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] font-bold text-emerald-700 uppercase leading-tight min-w-0">ডেলিভার্ড (Success)</span>
                <i class="fa-solid fa-circle-check text-emerald-500 text-xs shrink-0"></i>
            </div>
            <div class="text-xl font-black text-emerald-800"><?= number_format((int)$hub['delivered_count']) ?></div>
            <div class="text-[10px] text-emerald-600 font-bold">সফল ডেলিভারি</div>
        </div>

        <!-- Tile 4: Returned -->
        <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200/60 space-y-1">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] font-bold text-rose-700 uppercase leading-tight min-w-0">রিটার্ন (Returned)</span>
                <i class="fa-solid fa-rotate-left text-rose-500 text-xs shrink-0"></i>
            </div>
            <div class="text-xl font-black text-rose-800"><?= number_format((int)$hub['returned_count']) ?></div>
            <div class="text-[10px] text-rose-600 font-bold">ফেরত পার্সেল</div>
        </div>
    </div>

    <!-- Quick Courier Actions Footer -->
    <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <?php
            $courierRoot = $systemVitals['roots']['courier'] ?? null;
            $activeCouriers = $courierRoot['active_names'] ?? [];
            $pulseTid = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            if ($pulseTid !== 6 && !empty($activeCouriers)) {
                $activeCouriers = array_values(array_filter($activeCouriers, static fn($n) => stripos((string)$n, 'pathao') !== false));
            }
            $courierOk = !empty($activeCouriers);
        ?>
        <div class="flex items-center gap-2 text-slate-500 font-medium text-[11px]">
            <span class="inline-block w-2 h-2 rounded-full <?= $courierOk ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
            <?php if ($courierOk): ?>
                <span>সক্রিয় গেটওয়ে: <strong><?= htmlspecialchars(implode(' & ', $activeCouriers)) ?></strong></span>
            <?php else: ?>
                <span>গেটওয়ে: <a href="courier_hub.php" class="font-bold text-orange-600 hover:underline">API সেটআপ বাকি</a></span>
            <?php endif; ?>
        </div>
        <div class="flex items-center gap-2">
            <a href="courier_entry.php" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition flex items-center gap-1 shadow-2xs">
                <i class="fa-solid fa-bolt text-amber-500"></i>
                <span>ফাস্ট বুকিং</span>
            </a>
            <a href="courier_remittance.php" class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold border border-indigo-200/60 transition flex items-center gap-1">
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span>COD রিম্যাটেন্স</span>
            </a>
        </div>
    </div>
</div>
