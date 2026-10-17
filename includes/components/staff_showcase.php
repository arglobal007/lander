<?php
declare(strict_types=1);

/**
 * Staff Showcase Component — VIP Enterprise Operations Gateway
 * Displays shop identity, cloud telemetry, and enterprise feature badges.
 * Strictly adheres to Rule 3 (< 150 lines).
 */
?>
<section class="lg:col-span-6 xl:col-span-7 flex flex-col justify-center space-y-6">
  <!-- VIP Tier Pill -->
  <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-amber-500/30 bg-amber-500/10 text-amber-300 text-xs font-bold tracking-wide w-fit shadow-inner">
    <i class="fa-solid fa-crown text-amber-400 text-xs"></i>
    <span>VIP ENTERPRISE COMMAND GATEWAY</span>
  </div>

  <!-- Store Name & Presentation -->
  <div>
    <div class="flex items-center gap-3 mb-2">
      <div id="hero-avatar" class="flex h-12 w-12 sm:h-14 sm:w-14 items-center justify-center rounded-2xl text-white font-black text-2xl shadow-lg transition-all <?= $activeSector === 'admin' ? 'bg-gradient-to-tr from-amber-500 to-orange-600 shadow-amber-500/30' : 'bg-gradient-to-tr from-rose-600 to-pink-500 shadow-rose-600/30' ?>">
        <?= htmlspecialchars($storeInitial) ?>
      </div>
      <div>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-white">
          <?= htmlspecialchars($storeName) ?>
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 font-medium">স্মার্ট ই-কমার্স ও সেন্ট্রাল অপারেশনাল হাব</p>
      </div>
    </div>

    <!-- Domain & Status Pill -->
    <div class="flex flex-wrap items-center gap-2 pt-2 text-xs text-slate-300">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-900 border border-slate-800 font-mono text-[11px] text-sky-400">
        <i class="fa-solid fa-shield-halved text-emerald-400"></i> https://<?= htmlspecialchars($storeDomain) ?>
      </span>
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 font-semibold text-[11px]">
        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span> ক্লাউড নোড সক্রিয়
      </span>
    </div>
  </div>

  <!-- 3 Luxury Feature Cards (Desktop Showcase) -->
  <div class="hidden sm:grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3 pt-2">
    <div class="glass-card rounded-2xl p-3.5 flex items-center gap-3.5 hover:border-slate-700 transition">
      <div class="h-10 w-10 rounded-xl bg-orange-500/15 border border-orange-500/30 text-orange-400 flex items-center justify-center shrink-0 text-base shadow-sm">
        <i class="fa-solid fa-truck-fast"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-xs font-bold text-white">১-ক্লিক কুরিয়ার ডিসপ্যাচ</h2>
        <p class="text-[11px] text-slate-400 truncate">Steadfast ও Pathao এপিআই লাইভ অটো-ট্র্যাকিং</p>
      </div>
    </div>

    <div class="glass-card rounded-2xl p-3.5 flex items-center gap-3.5 hover:border-slate-700 transition">
      <div class="h-10 w-10 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0 text-base shadow-sm">
        <i class="fa-solid fa-shield-cat"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-xs font-bold text-white">ব্যাংক-গ্রেড ফ্রড প্রটেকশন</h2>
        <p class="text-[11px] text-slate-400 truncate">বাংলাদেশ ব্যাপী ৮৫%+ সাকসেস রেট প্রি-চেক রাডার</p>
      </div>
    </div>

    <div class="glass-card rounded-2xl p-3.5 flex items-center gap-3.5 hover:border-slate-700 transition">
      <div class="h-10 w-10 rounded-xl bg-sky-500/15 border border-sky-500/30 text-sky-400 flex items-center justify-center shrink-0 text-base shadow-sm">
        <i class="fa-solid fa-bolt"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-xs font-bold text-white">রিয়েল-টাইম সেন্ট্রাল সিঙ্ক</h2>
        <p class="text-[11px] text-slate-400 truncate">ড্যাশবোর্ড, অর্ডার ও কর্মীদের মাঝে জিরো-ল্যাগ সিঙ্ক</p>
      </div>
    </div>
  </div>
</section>
