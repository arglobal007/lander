/**
 * Storefront Interactive Engine for "কিনতে চাই শপ" (Kintecay Shop)
 * Manages Flash Sale Timer, Dynamic Cart, and Real-Time Product Filtering.
 * Strict FAANG modular limit: 200 - 300 lines (Rule 3)
 * @version 3.2.0
 */
(function () {
  'use strict';

  let appliedCoupon = { code: '', discount: 0 }, cart = [];
  const CART_KEY = 'kintecay_cart_v1';

  // --- 1. Flash Sale Countdown Timer ---
  function initCountdown() {
    const hoursEl = document.getElementById('flash-hours'), minsEl = document.getElementById('flash-minutes'), secsEl = document.getElementById('flash-seconds');
    if (!hoursEl || !minsEl || !secsEl) return;
    let targetTime = Date.now() + (6 * 3600 + 42 * 60 + 18) * 1000;
    const update = () => {
      const diff = Math.max(0, Math.floor((targetTime - Date.now()) / 1000));
      hoursEl.textContent = String(Math.floor(diff / 3600)).padStart(2, '0');
      minsEl.textContent = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
      secsEl.textContent = String(diff % 60).padStart(2, '0');
      if (diff <= 0) targetTime = Date.now() + 86400 * 1000;
    };
    setInterval(update, 1000); update();
  }

  // --- 2. Cart State Management ---
  function loadCart() {
    try { cart = JSON.parse(localStorage.getItem(CART_KEY)) || []; } catch { cart = []; }
    renderCart();
  }

  function saveCart() {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    renderCart();
  }

  function addToCart(product) {
    const existing = cart.find(item => item.id === product.id);
    if (existing) existing.qty += 1;
    else cart.push({ ...product, qty: 1 });
    saveCart(); openCartDrawer();
  }

  function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) cart = cart.filter(i => i.id !== id);
    saveCart();
  }

  function removeItem(id) {
    cart = cart.filter(i => i.id !== id);
    saveCart();
  }

  // --- 3. Render Cart & Badges ---
  function renderCart() {
    window.StorefrontCartRenderer?.renderCart(cart, appliedCoupon);
  }

  // --- 4. Drawer Toggle ---
  function toggleDrawer(open) {
    const overlay = document.getElementById('cart-drawer-overlay'), drawer = document.getElementById('cart-drawer');
    if (overlay && drawer) {
      overlay.classList.toggle('hidden', !open);
      drawer.classList.toggle('translate-x-full', !open);
      document.body.style.overflow = open ? 'hidden' : '';
    }
  }
  const openCartDrawer = () => toggleDrawer(true), closeCartDrawer = () => toggleDrawer(false);

  // --- 5. Event Listeners ---
  document.addEventListener('DOMContentLoaded', () => {
    initCountdown();
    loadCart();

    ['cart-drawer-trigger-desktop', 'cart-drawer-trigger-mobile', 'mobile-nav-cart-btn'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', openCartDrawer);
    });

    document.getElementById('close-cart-drawer')?.addEventListener('click', closeCartDrawer);
    document.getElementById('cart-drawer-overlay')?.addEventListener('click', closeCartDrawer);

    document.addEventListener('click', e => {
      if (e.target?.id === 'cart-continue-shopping') closeCartDrawer();
      const btn = e.target.closest('.quick-add-btn');
      if (btn) {
        e.preventDefault();
        const stock = parseInt(btn.dataset.stock, 10);
        if (!isNaN(stock) && stock <= 0) { window.location.href = 'product.php?id=' + btn.dataset.id; return; }
        addToCart({ id: parseInt(btn.dataset.id, 10), title: btn.dataset.title, price: parseInt(btn.dataset.price, 10), image: btn.dataset.image });
        return;
      }
      const qtyBtn = e.target.closest('.cart-qty-btn');
      if (qtyBtn) return updateQty(parseInt(qtyBtn.dataset.id, 10), parseInt(qtyBtn.dataset.delta, 10));
      const remBtn = e.target.closest('.cart-remove-btn');
      if (remBtn) removeItem(parseInt(remBtn.dataset.id, 10));
    });

    // Category Filter
    document.querySelectorAll('.category-filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const cat = btn.dataset.category;
        document.querySelectorAll('.product-item').forEach(item => {
          item.style.display = (cat === 'all' || item.dataset.category === cat) ? '' : 'none';
        });
      });
    });

    // Coupon Apply Listener
    const applyCouponBtn = document.getElementById('apply-coupon-btn'), couponInput = document.getElementById('coupon-code-input'), couponMsg = document.getElementById('coupon-message');

    function handleApplyCoupon() {
      if (!couponInput) return;
      const isEn = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
      const code = couponInput.value.trim().toUpperCase();
      if (!code) {
        if (couponMsg) {
          couponMsg.textContent = isEn ? 'Please enter a coupon code.' : 'অনুগ্রহ করে কুপন কোড লিখুন।';
          couponMsg.className = 'text-[11px] mt-1 font-semibold text-rose-600 block';
        }
        return;
      }

      const currentTotal = cart.reduce((sum, i) => sum + i.price * i.qty, 0);
      if (applyCouponBtn) { applyCouponBtn.disabled = true; applyCouponBtn.textContent = '...'; }

      fetch(`api_coupon.php?code=${encodeURIComponent(code)}&subtotal=${currentTotal}`)
        .then(res => res.json())
        .then(data => {
          const isEnNow = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
          if (applyCouponBtn) { applyCouponBtn.disabled = false; applyCouponBtn.textContent = isEnNow ? 'Apply' : 'প্রয়োগ'; }
          appliedCoupon = data.success ? { code: data.code, discount: data.discount } : { code: '', discount: 0 };
          if (couponMsg) {
            couponMsg.textContent = `${data.success ? '✓' : '✕'} ${data.message || (data.success ? (isEnNow ? 'Coupon applied!' : 'কুপন প্রয়োগ হয়েছে!') : (isEnNow ? 'Invalid coupon.' : 'কুপন প্রযোজ্য নয়।'))}`;
            couponMsg.className = `text-[11px] mt-1 font-semibold ${data.success ? 'text-emerald-600' : 'text-rose-600'} block`;
          }
          renderCart();
        })
        .catch(() => {
          if (applyCouponBtn) { applyCouponBtn.disabled = false; applyCouponBtn.textContent = isEn ? 'Apply' : 'প্রয়োগ'; }
        });
    }

    if (applyCouponBtn) applyCouponBtn.addEventListener('click', handleApplyCoupon);
    if (couponInput) couponInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); handleApplyCoupon(); } });
    window.addEventListener('kb:languageChanged', () => renderCart());
  });
})();
