/**
 * Offline Order Queue Badge UI Component
 * FAANG Modular Architecture - Safe Buffer 40-70 Lines
 */
const OfflineOrderBadge = {
  update(count, syncing = false) {
    let badge = document.getElementById('offlineQueueBadge');
    if (count === 0) {
      if (badge) badge.classList.add('hidden');
      return;
    }

    if (!badge) {
      badge = document.createElement('div');
      badge.id = 'offlineQueueBadge';
      document.body.appendChild(badge);
    }

    badge.classList.remove('hidden');
    badge.innerHTML = `
      <div class="inline-flex items-center gap-2 px-3 py-2 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-lg text-xs font-bold border border-amber-300">
        <i class="fas ${syncing ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'} text-sm"></i>
        <span>${syncing ? 'সিঙ্ক হচ্ছে...' : `${count}টি অফলাইন ড্রাফট জমা আছে`}</span>
        ${!syncing ? `
          <button type="button" onclick="window.OfflineOrderQueue?.drainQueue()" class="ml-1 px-2 py-0.5 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[10px] font-extrabold uppercase transition">
            সিঙ্ক
          </button>
        ` : ''}
      </div>
    `;
  }
};
window.OfflineOrderBadge = OfflineOrderBadge;
