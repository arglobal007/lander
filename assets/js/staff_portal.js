/**
 * VIP Enterprise Operations Gateway — Client Behaviors
 * Manages dual-sector interactive toggling and password reveal.
 */
function setSector(sector) {
  const isAdm = sector === 'admin';
  const domain = window.__STAFF_PORTAL_DOMAIN || 'khajurabazar.store';
  const inputSector = document.getElementById('input-sector');
  if (inputSector) inputSector.value = sector;
  
  const tabEmp = document.getElementById('tab-btn-employee');
  const tabAdm = document.getElementById('tab-btn-admin');
  const heroAvatar = document.getElementById('hero-avatar');
  const glow = document.getElementById('ambient-glow');
  const card = document.getElementById('portal-card');
  const title = document.getElementById('portal-title');
  const desc = document.getElementById('portal-desc');
  const labelEmail = document.getElementById('label-email');
  const fieldEmail = document.getElementById('field-email');
  const iconEmail = document.getElementById('icon-email');
  const fieldPass = document.getElementById('field-password');
  const btnSubmit = document.getElementById('btn-submit');
  const btnSubmitText = document.getElementById('btn-submit-text');

  if (isAdm) {
    if (tabAdm) tabAdm.className = 'py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md font-black';
    if (tabEmp) tabEmp.className = 'py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 text-slate-400 hover:text-white';
    if (heroAvatar) heroAvatar.className = 'flex h-12 w-12 sm:h-14 sm:w-14 items-center justify-center rounded-2xl text-white font-black text-2xl shadow-lg transition-all bg-gradient-to-tr from-amber-500 to-orange-600 shadow-amber-500/30';
    if (glow) glow.className = 'fixed inset-0 pointer-events-none z-0 transition-all duration-700 bg-[radial-gradient(ellipse_at_top,_rgba(245,158,11,0.15)_0%,_rgba(7,11,20,0)_60%)]';
    if (card) card.className = 'glass-panel rounded-3xl p-6 sm:p-8 shadow-2xl transition-all duration-500 glow-amber';
    if (title) title.textContent = 'দোকান মালিক ও অ্যাডমিন লগইন';
    if (desc) desc.textContent = 'অ্যাডমিন ড্যাশবোর্ড ও ফাইন্যান্সিয়াল কন্ট্রোল প্যানেল';
    if (labelEmail) labelEmail.textContent = 'অ্যাডমিন ইমেইল বা ফোন নম্বর';
    if (fieldEmail) {
      fieldEmail.placeholder = 'admin@' + domain + ' বা ফোন';
      fieldEmail.className = 'w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-3.5 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all focus:border-orange-500 focus:ring-orange-500/20';
    }
    if (iconEmail) iconEmail.className = 'fa-solid fa-user-tie';
    if (fieldPass) fieldPass.className = 'w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-10 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all focus:border-orange-500 focus:ring-orange-500/20';
    if (btnSubmit) btnSubmit.className = 'w-full rounded-xl py-3 text-sm font-bold text-white shadow-lg active:scale-98 transition-all flex items-center justify-center gap-2 bg-gradient-to-r from-amber-500 to-orange-600 shadow-orange-600/30 hover:from-amber-400 hover:to-orange-500';
    if (btnSubmitText) btnSubmitText.textContent = 'অ্যাডমিন ড্যাশবোর্ডে প্রবেশ করুন';
  } else {
    if (tabEmp) tabEmp.className = 'py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-md font-black';
    if (tabAdm) tabAdm.className = 'py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-2 text-slate-400 hover:text-white';
    if (heroAvatar) heroAvatar.className = 'flex h-12 w-12 sm:h-14 sm:w-14 items-center justify-center rounded-2xl text-white font-black text-2xl shadow-lg transition-all bg-gradient-to-tr from-rose-600 to-pink-500 shadow-rose-600/30';
    if (glow) glow.className = 'fixed inset-0 pointer-events-none z-0 transition-all duration-700 bg-[radial-gradient(ellipse_at_top,_rgba(225,29,72,0.15)_0%,_rgba(7,11,20,0)_60%)]';
    if (card) card.className = 'glass-panel rounded-3xl p-6 sm:p-8 shadow-2xl transition-all duration-500 glow-rose';
    if (title) title.textContent = 'কর্মী ও স্টাফ অপারেশন লগইন';
    if (desc) desc.textContent = 'অর্ডার কনফার্মেশন, কাস্টমার কল ও ডেলিভারি ডেস্ক';
    if (labelEmail) labelEmail.textContent = 'কর্মীর অফিসিয়াল ইমেইল';
    if (fieldEmail) {
      fieldEmail.placeholder = 'staff@' + domain;
      fieldEmail.className = 'w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-3.5 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all focus:border-rose-500 focus:ring-rose-500/20';
    }
    if (iconEmail) iconEmail.className = 'fa-solid fa-envelope';
    if (fieldPass) fieldPass.className = 'w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-10 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 transition-all focus:border-rose-500 focus:ring-rose-500/20';
    if (btnSubmit) btnSubmit.className = 'w-full rounded-xl py-3 text-sm font-bold text-white shadow-lg active:scale-98 transition-all flex items-center justify-center gap-2 bg-gradient-to-r from-rose-600 to-pink-600 shadow-rose-600/30 hover:from-rose-500 hover:to-pink-500';
    if (btnSubmitText) btnSubmitText.textContent = 'এমপ্লয়ি ডেস্কে প্রবেশ করুন';
  }
}

function togglePasswordVisibility() {
  const pass = document.getElementById('field-password');
  const eye = document.getElementById('eye-icon');
  if (!pass || !eye) return;
  if (pass.type === 'password') {
    pass.type = 'text';
    eye.className = 'fa-solid fa-eye-slash text-rose-400';
  } else {
    pass.type = 'password';
    eye.className = 'fa-solid fa-eye';
  }
}
