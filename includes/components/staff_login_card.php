<?php
declare(strict_types=1);

/**
 * VIP Staff & Admin Login Gateway Card Component
 * Modular sub-component extracted from staff.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<section class="lg:col-span-6 xl:col-span-5">
  <div id="portal-card" class="glass-panel rounded-3xl p-6 sm:p-8 shadow-2xl transition-all duration-500 <?= $activeSector === 'admin' ? 'glow-amber' : 'glow-rose' ?>">
    
    <!-- Dual-Sector Switcher -->
    <div class="grid grid-cols-2 p-1 bg-slate-950 border border-slate-800 rounded-2xl mb-5 shadow-inner text-xs font-bold">
      <button 
        type="button" 
        id="tab-btn-employee" 
        onclick="setSector('employee')"
        class="py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 <?= $activeSector === 'employee' ? 'bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-md font-black' : 'text-slate-400 hover:text-white' ?>"
      >
        <i class="fa-solid fa-id-badge text-sm"></i>
        <span>এমপ্লয়ি সেক্টর</span>
      </button>
      <button 
        type="button" 
        id="tab-btn-admin" 
        onclick="setSector('admin')"
        class="py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 <?= $activeSector === 'admin' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md font-black' : 'text-slate-400 hover:text-white' ?>"
      >
        <i class="fa-solid fa-user-shield text-sm"></i>
        <span>অ্যাডমিন সেক্টর</span>
      </button>
    </div>

    <!-- Section Subtitle & Portal Hint -->
    <div class="mb-4">
      <h2 id="portal-title" class="text-lg font-black text-white">
        <?= $activeSector === 'admin' ? 'দোকান মালিক ও অ্যাডমিন লগইন' : 'কর্মী ও স্টাফ অপারেশন লগইন' ?>
      </h2>
      <p id="portal-desc" class="text-xs text-slate-400 mt-0.5">
        <?= $activeSector === 'admin' ? 'অ্যাডমিন ড্যাশবোর্ড ও ফাইন্যান্সিয়াল কন্ট্রোল প্যানেল' : 'অর্ডার কনফার্মেশন, কাস্টমার কল ও ডেলিভারি ডেস্ক' ?>
      </p>
    </div>

    <!-- Error Alert -->
    <?php if (!empty($errorMessage)): ?>
      <div class="mb-5 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-3.5 text-xs text-rose-300 flex items-center gap-2.5">
        <span class="text-base">⚠️</span>
        <span><?= htmlspecialchars($errorMessage) ?></span>
      </div>
    <?php endif; ?>

    <!-- Login Form -->
    <form method="POST" action="staff.php" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
      <input type="hidden" name="sector" id="input-sector" value="<?= htmlspecialchars($activeSector) ?>" />

      <!-- Email / Phone Input -->
      <div>
        <label id="label-email" for="field-email" class="block text-xs font-semibold text-slate-300 mb-1.5">
          <?= $activeSector === 'admin' ? 'অ্যাডমিন ইমেইল বা ফোন নম্বর' : 'কর্মীর অফিসিয়াল ইমেইল' ?>
        </label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-xs">
            <i id="icon-email" class="fa-solid <?= $activeSector === 'admin' ? 'fa-user-tie' : 'fa-envelope' ?>"></i>
          </span>
          <input 
            type="text" 
            name="email" 
            id="field-email" 
            required 
            autocomplete="username"
            value="<?= htmlspecialchars($submittedEmail) ?>"
            placeholder="<?= $activeSector === 'admin' ? 'admin@' . htmlspecialchars($storeDomain) . ' বা ফোন' : 'staff@' . htmlspecialchars($storeDomain) ?>" 
            class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-3.5 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all <?= $activeSector === 'admin' ? 'focus:border-orange-500 focus:ring-orange-500/20' : 'focus:border-rose-500 focus:ring-rose-500/20' ?>"
          />
        </div>
      </div>

      <!-- Password Input with Eye Toggle -->
      <div>
        <label for="field-password" class="block text-xs font-semibold text-slate-300 mb-1.5">গোপন পাসওয়ার্ড</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-xs">
            <i class="fa-solid fa-lock"></i>
          </span>
          <input 
            type="password" 
            name="password" 
            id="field-password" 
            required 
            autocomplete="current-password"
            placeholder="••••••••" 
            class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-10 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all <?= $activeSector === 'admin' ? 'focus:border-orange-500 focus:ring-orange-500/20' : 'focus:border-rose-500 focus:ring-rose-500/20' ?>"
          />
          <button 
            type="button" 
            onclick="togglePasswordVisibility()"
            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition text-xs"
            title="পাসওয়ার্ড দেখুন"
          >
            <i id="eye-icon" class="fa-solid fa-eye"></i>
          </button>
        </div>
      </div>

      <!-- Submit Button -->
      <button 
        type="submit" 
        id="btn-submit"
        class="w-full rounded-xl py-3 text-sm font-bold text-white shadow-lg active:scale-98 transition-all flex items-center justify-center gap-2 <?= $activeSector === 'admin' ? 'bg-gradient-to-r from-amber-500 to-orange-600 shadow-orange-600/30 hover:from-amber-400 hover:to-orange-500' : 'bg-gradient-to-r from-rose-600 to-pink-600 shadow-rose-600/30 hover:from-rose-500 hover:to-pink-500' ?>"
      >
        <span id="btn-submit-text"><?= $activeSector === 'admin' ? 'অ্যাডমিন ড্যাশবোর্ডে প্রবেশ করুন' : 'এমপ্লয়ি ডেস্কে প্রবেশ করুন' ?></span>
        <i class="fa-solid fa-arrow-right text-xs"></i>
      </button>
    </form>

    <!-- Discreet Dedicated Links -->
    <div class="mt-6 pt-5 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
      <a href="/" class="hover:text-rose-400 transition-colors flex items-center gap-1">
        <i class="fa-solid fa-store text-[10px]"></i>
        <span>পাবলিক শপ</span>
      </a>
      <div class="flex items-center gap-3">
        <a href="admin/login.php" class="hover:text-amber-400 transition-colors">অ্যাডমিন লিঙ্ক</a>
        <span class="text-slate-600">•</span>
        <a href="employee/login.php" class="hover:text-rose-400 transition-colors">কর্মী লিঙ্ক</a>
      </div>
    </div>

  </div>
</section>
