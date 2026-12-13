<?php
declare(strict_types=1);

/**
 * Admin Dashboard KPI Cards Component
 * Responsive 2-Column Mobile & 3-Column Desktop Optimized Grid.
 * FAANG Modular Architecture: Strictly < 120 lines (Rule 3).
 * 
 * @version 2.0.0
 */

if (empty($cardMetrics) || !is_array($cardMetrics)) {
    return;
}
?>

<div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-5 mb-6 sm:mb-8">
    <?php foreach ($cardMetrics as $key => $metric): ?>
        <?php
            $color = $metric['color'] ?? 'gray';
            
            $borderClass = match($color) {
                'emerald' => 'border-emerald-500',
                'indigo' => 'border-indigo-500',
                'amber' => 'border-amber-500',
                'blue' => 'border-blue-500',
                'rose' => 'border-rose-500',
                'orange' => 'border-orange-500',
                default => 'border-slate-400'
            };

            $textClass = match($color) {
                'emerald' => 'text-emerald-600',
                'indigo' => 'text-indigo-600',
                'amber' => 'text-amber-600',
                'blue' => 'text-blue-600',
                'rose' => 'text-rose-600',
                'orange' => 'text-orange-600',
                default => 'text-slate-700'
            };

            $bgIconClass = match($color) {
                'emerald' => 'bg-emerald-50 text-emerald-600',
                'indigo' => 'bg-indigo-50 text-indigo-600',
                'amber' => 'bg-amber-50 text-amber-600',
                'blue' => 'bg-blue-50 text-blue-600',
                'rose' => 'bg-rose-50 text-rose-600',
                'orange' => 'bg-orange-50 text-orange-600',
                default => 'bg-slate-100 text-slate-600'
            };

            $trend = $metric['trend'] ?? 'neutral';
            $growth = (float)($metric['growth_percent'] ?? 0);
            
            $trendIcon = match($trend) {
                'positive' => 'fa-arrow-up',
                'negative' => 'fa-arrow-down',
                default => 'fa-minus'
            };

            $trendColor = match($trend) {
                'positive' => 'text-emerald-600',
                'negative' => 'text-rose-500',
                default => 'text-slate-400'
            };

            $todayVal = (float)($metric['today'] ?? 0);
            $isEarlyZero = ($trend === 'negative' && $growth <= -100 && $todayVal <= 0);
            $trendPrefix = ($trend === 'positive' && $growth > 0) ? '+' : '';
            $growthText = $isEarlyZero ? 'আজ: ০' : (($growth == 0) ? '০%' : ($trendPrefix . $growth . '%'));
            $trendColor = $isEarlyZero ? 'text-slate-500' : $trendColor;
            $trendIcon = $isEarlyZero ? 'fa-clock' : $trendIcon;
            $trendNote = $isEarlyZero ? 'নতুন দিনের শুরু' : match($trend) {
                'positive' => 'গতকালের তুলনায় বেশি',
                'negative' => 'গতকালের তুলনায় কম',
                default => 'অপরিবর্তিত'
            };
        ?>
        <div class="bg-white p-2.5 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/80 shadow-sm border-l-4 <?= $borderClass ?> flex justify-between items-start hover:shadow-md transition group min-w-0">
            <div class="space-y-0.5 sm:space-y-1 min-w-0 flex-1 pr-1 sm:pr-2">
                <p class="text-slate-500 text-[10px] sm:text-xs font-bold leading-snug line-clamp-2"><?= htmlspecialchars((string)$metric['label']) ?></p>
                <h2 class="text-sm sm:text-xl xl:text-2xl font-black <?= $textClass ?> tracking-tight tabular-nums whitespace-nowrap"><?= htmlspecialchars((string)$metric['total']) ?></h2>
                <div class="flex items-center gap-1 pt-0.5 text-[10px] sm:text-xs font-bold <?= $trendColor ?>">
                    <i class="fa-solid <?= $trendIcon ?> text-[8px] sm:text-[10px]"></i>
                    <span><?= htmlspecialchars($growthText) ?></span>
                    <span class="font-normal text-slate-400 text-[9px] sm:text-[11px] hidden sm:inline">(<?= htmlspecialchars($trendNote) ?>)</span>
                </div>
            </div>
            <div class="w-8 h-8 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl <?= $bgIconClass ?> flex items-center justify-center text-xs sm:text-lg font-bold shadow-xs group-hover:scale-105 transition-transform shrink-0">
                <i class="fa-solid <?= htmlspecialchars((string)$metric['icon']) ?>"></i>
            </div>
        </div>
    <?php endforeach; ?>
</div>
