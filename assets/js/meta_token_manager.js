/**
 * MetaTokenManager - Client Diagnostics & 1-Click Update Engine
 * FAANG Modular Standard: Strictly < 150 lines (Global Rule 3).
 * 
 * @version 1.0.0
 */

window.MetaTokenManager = (function () {
  'use strict';

  const modalEl = () => document.getElementById('metaTokenModal');
  const badgeEl = () => document.getElementById('metaTokenBadge');
  const statusCardEl = () => document.getElementById('metaTokenStatusCard');
  const titleEl = () => document.getElementById('metaTokenStatusTitle');
  const detailsEl = () => document.getElementById('metaTokenDetails');
  const userEl = () => document.getElementById('metaTokenUserName');
  const adCountEl = () => document.getElementById('metaTokenAdCount');
  const permsEl = () => document.getElementById('metaTokenPerms');
  const inputEl = () => document.getElementById('metaTokenInput');
  const testBtn = () => document.getElementById('metaTokenTestBtn');
  const saveBtn = () => document.getElementById('metaTokenSaveBtn');

  let isMasked = true;

  function openModal() {
    const m = modalEl();
    if (!m) return;
    m.classList.remove('hidden');
    loadStatus();
  }

  function closeModal() {
    const m = modalEl();
    if (m) m.classList.add('hidden');
  }

  function toggleMask() {
    const inp = inputEl();
    if (!inp) return;
    isMasked = !isMasked;
    inp.style.webkitTextSecurity = isMasked ? 'disc' : 'none';
  }

  function updateStatusUI(data) {
    const badge = badgeEl();
    const card = statusCardEl();
    const title = titleEl();

    if (!data || !data.has_token) {
      if (badge) {
        badge.className = 'text-[10px] px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-400';
        badge.textContent = 'টোকেন নেই';
      }
      if (card) card.className = 'p-3.5 rounded-xl border bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 space-y-2';
      if (title) title.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-amber-600"></i> কোনো মেটা এক্সেস টোকেন কনফিগার করা হয়নি';
      return;
    }

    const insp = data.inspection;
    if (insp && insp.ok) {
      const isPerm = insp.is_system_user;
      if (badge) {
        badge.className = 'text-[10px] px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-400';
        badge.textContent = isPerm ? '🟢 চিরস্থায়ী (System User)' : '🟢 সক্রিয় (Active)';
      }
      if (card) card.className = 'p-3.5 rounded-xl border bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800 space-y-2';
      if (title) title.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-600"></i> টোকেন মেটা সার্ভারে সক্রিয় ও কানেক্টেড';
      if (userEl()) userEl().textContent = insp.user_name + ' (ID: ' + insp.user_id + ')';
      if (adCountEl()) adCountEl().textContent = insp.ad_accounts_count + ' টি অ্যাড অ্যাকাউন্ট (' + (insp.ad_accounts || []).slice(0, 3).join(', ') + ')';
      if (permsEl()) permsEl().textContent = 'পারমিশনস: ' + (insp.granted_permissions || []).join(', ');
    } else {
      const err = insp ? insp.error : 'টোকেন অকার্যকর';
      if (badge) {
        badge.className = 'text-[10px] px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-400';
        badge.textContent = '🔴 মেয়াদ শেষ / অবৈধ';
      }
      if (card) card.className = 'p-3.5 rounded-xl border bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800 space-y-2';
      if (title) title.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-rose-600"></i> ' + err;
    }
  }

  async function loadStatus() {
    try {
      const res = await fetch('/admin/api_meta_token.php?action=get_status');
      const data = await res.json();
      updateStatusUI(data);
      if (data && data.masked_token && inputEl() && !inputEl().value) {
        inputEl().placeholder = 'বর্তমান টোকেন: ' + data.masked_token + ' (নতুন টোকেন দিতে পেস্ট করুন)';
      }
    } catch (e) {
      if (titleEl()) titleEl().innerHTML = '<i class="fa-solid fa-triangle-exclamation text-rose-600"></i> স্ট্যাটাস চেক ব্যর্থ হয়েছে';
    }
  }

  async function testTokenOnly() {
    const val = (inputEl() ? inputEl().value : '').trim();
    if (!val) {
      alert('অনুগ্রহ করে টেস্ট করার জন্য একটি মেটা টোকেন পেস্ট করুন।');
      return;
    }
    const btn = testBtn();
    const originalText = btn ? btn.innerHTML : '';
    if (btn) btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> টেস্ট হচ্ছে...';

    try {
      const formData = new FormData();
      formData.append('token', val);
      const res = await fetch('/admin/api_meta_token.php?action=test_token', { method: 'POST', body: formData });
      const data = await res.json();
      if (data.ok) {
        alert('✓ টোকেনটি মেটা সার্ভারে ১০০% ভ্যালিড!\nইউজার: ' + data.user_name + '\nঅ্যাড অ্যাকাউন্ট: ' + data.ad_accounts_count + 'টি');
      } else {
        alert('✕ টোকেন এরর:\n' + (data.error || 'অজানা সমস্যা'));
      }
    } catch (e) {
      alert('সার্ভার রিকোয়েস্ট ব্যর্থ হয়েছে।');
    } finally {
      if (btn) btn.innerHTML = originalText;
    }
  }

  async function saveAndVerify() {
    const val = (inputEl() ? inputEl().value : '').trim();
    if (!val) {
      alert('সংরক্ষণ করার জন্য টোকেন পেস্ট করুন।');
      return;
    }
    const btn = saveBtn();
    const originalText = btn ? btn.innerHTML : '';
    if (btn) btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> ভেরিফাই ও সেভ হচ্ছে...';

    try {
      const formData = new FormData();
      formData.append('token', val);
      const res = await fetch('/admin/api_meta_token.php?action=save_token', { method: 'POST', body: formData });
      const data = await res.json();
      if (data.ok) {
        alert('🎉 ' + data.message);
        window.location.reload();
      } else {
        alert('✕ সেভ ব্যর্থ হয়েছে:\n' + (data.error || 'টোকেনটি অবৈধ'));
      }
    } catch (e) {
      alert('সার্ভার রিকোয়েস্ট এরর।');
    } finally {
      if (btn) btn.innerHTML = originalText;
    }
  }

  return {
    openModal,
    closeModal,
    toggleMask,
    testTokenOnly,
    saveAndVerify,
    loadStatus
  };
})();
