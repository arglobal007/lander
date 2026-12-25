<?php
declare(strict_types=1);

/**
 * Enterprise Admin Duplicate Clusters Cards View Component
 * Rendered by admin/duplicates.php
 * Strictly Rule 3 Compliant (< 40 lines safe buffer).
 * 
 * @var array $clusters
 * @var string $csrfToken
 */

if (!isset($clusters) || !is_array($clusters)) {
    $clusters = [];
}
?>
<div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex items-center justify-between gap-3">
    <div class="relative flex-1 max-w-md">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="dupSearchInput" aria-label="ফোন নম্বর, অর্ডার নং, নাম বা স্টাফ দিয়ে খুঁজুন" placeholder="ফোন নম্বর, অর্ডার নং, নাম বা স্টাফ দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
    </div>
    <span id="dupSearchCount" class="text-[11px] font-bold text-slate-500 shrink-0">মোট <?= count($clusters) ?>টি জোড়া</span>
</div>
<div id="dupClustersGrid" class="space-y-4 sm:space-y-6">
    <?php foreach ($clusters as $c): ?>
        <?php require __DIR__ . '/duplicate_cluster_card.php'; ?>
    <?php endforeach; ?>
</div>
<script>document.getElementById('dupSearchInput')?.addEventListener('input',function(){var q=this.value.trim().toLowerCase(),n=0;document.querySelectorAll('#dupClustersGrid > div').forEach(function(c){var ok=!q||c.textContent.toLowerCase().includes(q);c.style.display=ok?'':'none';if(ok)n++;});var cnt=document.getElementById('dupSearchCount');if(cnt)cnt.textContent=q?(n+'টি পাওয়া গেছে'):'মোট <?= count($clusters) ?>টি জোড়া';});</script>
