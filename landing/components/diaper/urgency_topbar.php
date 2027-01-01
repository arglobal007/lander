<?php
/**
 * Diaper Landing: Dynamic Urgency Topbar Component
 * Features real-time countdown timer with localStorage persistence
 * Ayan Shop (ayanbrand.com): no fake countdown; evergreen delivery text.
 */
$__ayanTopbar = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
?>
<div id="offerTopbar" class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-emerald-700 via-green-600 to-emerald-700 shadow-md">
  <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-3 py-2 text-white">
    <div class="flex items-center gap-2">
      <span class="inline-block animate-pulse text-lg">🔥</span>
      <p class="text-sm sm:text-base font-extrabold tracking-wide font-anek">
        <?= $__ayanTopbar ? 'সারা বাংলাদেশে ফ্রি হোম ডেলিভারি' : 'অফার শেষ হতে বাকি:' ?>
      </p>
    </div>

    <?php if (!$__ayanTopbar): ?><div class="flex items-center gap-1.5 font-mono">
      <div class="rounded-lg bg-neutral-900/90 border border-white/20 px-2 py-0.5 text-center shadow">
        <div id="dd" class="text-base sm:text-lg font-black leading-tight text-yellow-400">০০</div>
        <div class="text-[9px] font-bold text-gray-300">DAY</div>
      </div>
      <div class="rounded-lg bg-neutral-900/90 border border-white/20 px-2 py-0.5 text-center shadow">
        <div id="hh" class="text-base sm:text-lg font-black leading-tight text-white">০০</div>
        <div class="text-[9px] font-bold text-gray-300">HRS</div>
      </div>
      <div class="rounded-lg bg-neutral-900/90 border border-white/20 px-2 py-0.5 text-center shadow">
        <div id="mm" class="text-base sm:text-lg font-black leading-tight text-white">০০</div>
        <div class="text-[9px] font-bold text-gray-300">MIN</div>
      </div>
      <div class="rounded-lg bg-neutral-900/90 border border-white/20 px-2 py-0.5 text-center shadow">
        <div id="ss" class="text-base sm:text-lg font-black leading-tight text-yellow-400 animate-pulse">০০</div>
        <div class="text-[9px] font-bold text-gray-300">SEC</div>
      </div>
    </div><?php endif; ?>
  </div>
</div>

<div class="w-full bg-[#fef9ee] border-b border-amber-200 py-1.5 px-3 text-center text-xs sm:text-sm font-bold text-amber-900 font-anek">
  <div class="max-w-4xl mx-auto flex items-center justify-center gap-3 sm:gap-6 flex-wrap">
    <span>🚚 সারা বাংলাদেশে ফ্রি হোম ডেলিভারি</span>
    <span class="hidden sm:inline opacity-40">•</span>
    <span>🛡️ ১০০% ক্যাশ অন ডেলিভারি</span>
    <span class="hidden sm:inline opacity-40">•</span>
    <span>✨ আগে পার্সেল দেখুন, পরে মূল্য দিন</span>
  </div>
</div>

<?php if (!$__ayanTopbar): ?><script>
(function () {
  const OFFER_HOURS = 5;
  let endTime = localStorage.getItem("diaper_offer_timer");
  if (!endTime || Date.now() > parseInt(endTime)) {
    endTime = Date.now() + OFFER_HOURS * 60 * 60 * 1000;
    localStorage.setItem("diaper_offer_timer", endTime);
  }

  function tick() {
    const diff = Math.max(0, parseInt(endTime) - Date.now());
    const d = Math.floor(diff / (1000 * 60 * 60 * 24));
    const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
    const m = Math.floor((diff / (1000 * 60)) % 60);
    const s = Math.floor((diff / 1000) % 60);

    const elDd = document.getElementById("dd");
    const elHh = document.getElementById("hh");
    const elMm = document.getElementById("mm");
    const elSs = document.getElementById("ss");
    if (elDd) elDd.innerText = String(d).padStart(2, "0");
    if (elHh) elHh.innerText = String(h).padStart(2, "0");
    if (elMm) elMm.innerText = String(m).padStart(2, "0");
    if (elSs) elSs.innerText = String(s).padStart(2, "0");
  }
  tick();
  setInterval(tick, 1000);
})();
</script><?php endif; ?>
