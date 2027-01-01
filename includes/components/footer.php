<?php
declare(strict_types=1);

/**
 * Universal Storefront Footer Component
 * Matches mistyranishop.com clean 4-column layout and styling.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$store = function_exists('kintecay_store_info') ? kintecay_store_info() : [
    'name' => 'BebshaBD',
    'phone' => '',
    'theme_color' => '#E11D48',
];
$footerTheme = $store['theme_color'] ?? '#E11D48';
$footerPhone = trim((string)($store['phone'] ?? ''));
if ($footerPhone === '01700000000') $footerPhone = '';
$footerTenantId = (int)($store['id'] ?? 0);
if ($footerTenantId === 3 && $footerPhone === '') $footerPhone = '01344054883';
$footerPhoneAlt = trim((string)($store['phone_alt'] ?? ''));
if ($footerTenantId === 3 && $footerPhoneAlt === '') $footerPhoneAlt = '01341004204';
if ($footerTenantId === 2 && $footerPhone === '') $footerPhone = '01836291136';
if ($footerTenantId === 5 && $footerPhone === '') $footerPhone = '01777239330';
if ($footerTenantId === 6 && $footerPhone === '') $footerPhone = '01763181123';
$footerFacebook = trim((string)($store['facebook'] ?? ''));
if ($footerFacebook === '') {
    // Domain-scoped fallback: official Page for mistyrani.store only,
    // so other tenants without a configured facebook_url stay unchanged.
    $footerHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $footerHost = preg_replace('/:\d+$/', '', $footerHost);
    if ($footerHost === 'mistyrani.store' || $footerHost === 'www.mistyrani.store') {
        $footerFacebook = 'https://www.facebook.com/mistyranishop.com.bd';
    }
    // Ayan Shop (tenant 6 / ayanbrand.com) official Page only.
    if ($footerTenantId === 6 || $footerHost === 'ayanbrand.com' || $footerHost === 'www.ayanbrand.com') {
        $footerFacebook = 'https://www.facebook.com/ayanshops';
    }
}
?>
<?php if ($footerTenantId === 2): ?>
<style>
/* Tenant 2 (mistyrani.store) only: 44px minimum tap targets in the footer. */
footer ul a { min-height: 44px; display: flex; align-items: center; }
footer a[href^="tel:"], footer a[href^="https://wa.me"] { min-height: 44px; }
</style>
<?php endif; ?>
<footer class="border-t border-neutral-200 bg-white pb-24 lg:pb-16">
  <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-8 sm:grid-cols-3 lg:grid-cols-4 lg:gap-6 lg:py-8">
    
    <!-- Col 1: Brand Overview -->
    <div class="col-span-2 sm:col-span-1 space-y-3">
      <div class="text-base font-black" style="color: <?= htmlspecialchars($footerTheme) ?>;"><?= htmlspecialchars($store['name']) ?></div>
      <p class="text-xs text-neutral-500 leading-relaxed">
        <?= $footerTenantId === 6
            ? 'বাচ্চাদের ডায়াপার, নকশী কাঁথা ও সরিষা বালিশ — সারা দেশে ক্যাশ অন ডেলিভারি।'
            : ($footerTenantId === 5
                ? 'বাচ্চাদের ডায়াপার, নকশী কাঁথা ও ওয়াটারপ্রুফ বেডশিট — সারা দেশে ক্যাশ অন ডেলিভারি।'
                : '© ' . htmlspecialchars($store['name']) . ' — Purely authentic shopping.') ?>
      </p>
      <?php if ($footerTenantId === 6): ?>
      <p class="text-xs text-neutral-500 leading-relaxed">ঠিকানা: যশোর সদর, যশোর — ৭৪০০</p>
      <?php endif; ?>
      <?php if ($footerTenantId === 5): ?>
      <p class="text-xs text-neutral-500 leading-relaxed">ডেলিভারি চার্জ: প্যান্ট ডায়াপারে সারা দেশে ফ্রি; অন্য পণ্যে ঢাকায় ৳৬০, ঢাকার বাইরে ৳১০০।</p>
      <?php endif; ?>
      <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold text-rose-700">
        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 border border-rose-100/80">⚡ <?= $footerTenantId === 5 ? 'দ্রুত ডেলিভারি' : 'Fast Delivery' ?></span>
        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 border border-rose-100/80">📦 <?= $footerTenantId === 5 ? 'ক্যাশ অন ডেলিভারি' : 'COD' ?></span>
        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 border border-rose-100/80">🔄 <?= $footerTenantId === 5 ? 'ভুল/নষ্ট পণ্যে ২৪ ঘণ্টায় রিটার্ন' : 'Easy Return' ?></span>
      </div>
    </div>

    <!-- Col 2: Company -->
    <div class="space-y-2.5">
      <div class="text-sm font-bold text-neutral-900" data-i18n="footer_company">
        <?= lander_t('footer_company', 'Company', 'কোম্পানি') ?>
      </div>
      <ul class="space-y-1.5 text-xs text-neutral-600">
        <li><a href="<?= in_array($footerTenantId, [5, 6], true) ? 'about.php' : '/' ?>"<?= in_array($footerTenantId, [5, 6], true) ? '' : ' data-i18n="about_us"' ?> class="hover:text-rose-600 transition-colors"><?= in_array($footerTenantId, [5, 6], true) ? 'আমাদের সম্পর্কে' : lander_t('about_us', 'About Us', 'আমাদের সম্পর্কে') ?></a></li>
        <?php if ($footerPhone !== ''): ?><li><a href="tel:<?= htmlspecialchars($footerPhone) ?>" class="hover:text-rose-600 transition-colors"><span data-i18n="customer_support"><?= lander_t('customer_support', 'Customer Support', 'কাস্টমার সাপোর্ট') ?></span>: <span class="font-semibold"><?= htmlspecialchars($footerPhone) ?></span></a></li><?php endif; ?>
        <?php if ($footerPhoneAlt !== ''): ?><li><a href="tel:<?= htmlspecialchars($footerPhoneAlt) ?>" class="hover:text-rose-600 transition-colors"><span>কাস্টমার সাপোর্ট</span>: <span class="font-semibold"><?= htmlspecialchars($footerPhoneAlt) ?></span></a></li><?php endif; ?>
        <?php if ($footerFacebook !== ''): ?><li><a href="<?= htmlspecialchars($footerFacebook) ?>" target="_blank" rel="noopener" class="hover:text-rose-600 transition-colors">Facebook Page</a></li><?php endif; ?>
        <li><a href="track.php" data-i18n="track_order" class="hover:text-rose-600 transition-colors"><?= lander_t('track_order', 'Track Order', 'অর্ডার ট্র্যাক করুন') ?></a></li>
        <?php if (!in_array($footerTenantId, [2, 3, 5, 6], true)): ?><li><a href="/staff.php" class="hover:text-rose-600 transition-colors font-medium flex items-center gap-1.5 pt-0.5"><i class="fas fa-user-lock text-[11px] text-rose-500"></i> <span>স্টাফ পোর্টাল / লগইন</span></a></li><?php endif; ?>
      </ul>
    </div>

    <!-- Col 3: Legal Policies -->
    <div class="space-y-2.5">
      <div class="text-sm font-bold text-neutral-900" data-i18n="legal_policies">
        <?= lander_t('legal_policies', 'Legal Policies', 'আইনি নীতিমালা') ?>
      </div>
      <ul class="space-y-1.5 text-xs text-neutral-600">
        <li><a href="terms.php" data-i18n="terms" class="hover:text-rose-600 transition-colors"><?= lander_t('terms', 'Terms & Conditions', 'ব্যবহারের শর্তাবলী') ?></a></li>
        <li><a href="privacy-policy.php" data-i18n="privacy" class="hover:text-rose-600 transition-colors"><?= lander_t('privacy', 'Privacy Policy', 'গোপনীয়তা নীতি') ?></a></li>
        <li><a href="return-policy.php" data-i18n="refund_policy" class="hover:text-rose-600 transition-colors"><?= lander_t('refund_policy', 'Refund Policy', 'রিফান্ড পলিসি') ?></a></li>
      </ul>
    </div>

    <!-- Col 4: Contact & WhatsApp -->
    <div class="col-span-2 sm:col-span-1 space-y-2.5">
      <div class="text-sm font-bold text-neutral-900" data-i18n="contact_us">
        <?= lander_t('contact_us', 'Contact Us', 'যোগাযোগ') ?>
      </div>
      <p class="text-xs text-neutral-500" data-i18n="hotline_sub">
        <?= lander_t('hotline_sub', 'Call or WhatsApp our hotline', 'হটলাইনে কল বা হোয়াটসঅ্যাপ করুন') ?>
      </p>
      
      <?php if ($footerPhone !== ''): ?>
      <a 
        href="tel:<?= htmlspecialchars($footerPhone) ?>" 
        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-neutral-200 py-2 text-xs font-bold text-neutral-800 hover:border-rose-400 hover:text-rose-600 transition-colors"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
        </svg>
        <span><span data-i18n="hotline_btn"><?= lander_t('hotline_btn', 'Hotline', 'হটলাইন') ?></span>: <?= htmlspecialchars($footerPhone) ?></span>
      </a>

      <?php if ($footerPhoneAlt !== ''): ?>
      <a href="tel:<?= htmlspecialchars($footerPhoneAlt) ?>" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-neutral-200 py-2 text-xs font-bold text-neutral-800 hover:border-rose-400 hover:text-rose-600 transition-colors">
        <span>হটলাইন: <?= htmlspecialchars($footerPhoneAlt) ?></span>
      </a>
      <?php endif; ?>

      <a 
        href="https://wa.me/88<?= preg_replace('/\D+/', '', $footerPhone) ?>" 
        target="_blank" 
        rel="noopener" 
        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-rose-700 active:scale-95 transition-all"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
          <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
        </svg>
        <span>WhatsApp</span>
      </a>
      <?php endif; ?>
    </div>

  </div>

  <!-- Bottom Strip -->
  <div class="border-t border-neutral-100 bg-neutral-50 py-3.5 text-xs text-neutral-500">
    <div class="mx-auto flex max-w-7xl flex-col sm:flex-row items-center justify-between gap-2 px-4 text-center sm:text-left">
      <p>© <?= date('Y') ?> <?= htmlspecialchars($store['name']) ?>. <span data-i18n="all_rights_reserved"><?= lander_t('all_rights_reserved', 'All rights reserved.', 'সর্বস্বত্ব সংরক্ষিত।') ?></span></p>
      <?php if (!in_array($footerTenantId, [2, 3, 5, 6], true)): ?><a href="/staff.php" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-neutral-200/90 hover:bg-rose-50 hover:text-rose-600 text-neutral-700 transition font-bold text-[11px] shadow-2xs">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <span>স্টাফ লগইন</span>
      </a><?php endif; ?>
    </div>
  </div>
</footer>
<?php require_once __DIR__ . '/whatsapp_floating_widget.php'; ?>
<script src="assets/js/anti_fraud.js" defer></script>

