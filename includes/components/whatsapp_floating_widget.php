<?php
declare(strict_types=1);

/**
 * whatsapp_floating_widget.php - Floating Customer Care & WhatsApp Social Commerce Widget
 * Provides instant 1-click customer consultation without obstructing mobile navigation.
 * Strict Line Limit: strictly < 100 lines (FAANG Modular Rule 3)
 * @version 1.0.0
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$waStore = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$waTenantId = (int)($waStore['id'] ?? 0);
$waHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$rawWaPhone = !empty($waStore['support_whatsapp']) ? (string)$waStore['support_whatsapp']
    : (!empty($waStore['phone']) ? (string)$waStore['phone']
    // Tenant-aware fallback: JS Kids Mart (tenant 3) never falls back to
    // the Misty Rani number; other tenants keep the previous fallback.
    : (($waTenantId === 5 || $waHost === 'mayamonibd.com' || $waHost === 'www.mayamonibd.com') ? '01777239330'
    : (($waTenantId === 3 || $waHost === 'jskidsmart.com' || $waHost === 'www.jskidsmart.com') ? '01344054883' : '01836291136')));
$cleanWaDigits = preg_replace('/\D+/', '', $rawWaPhone);
if (str_starts_with($cleanWaDigits, '0')) {
    $cleanWaDigits = '88' . $cleanWaDigits;
} elseif (!str_starts_with($cleanWaDigits, '88')) {
    $cleanWaDigits = '880' . $cleanWaDigits;
}

$waIsMisty = (int)($waStore['id'] ?? 0) === 2;
$waIsJskids = (int)($waStore['id'] ?? 0) === 3;
$waIsAyan = (int)($waStore['id'] ?? 0) === 6 || in_array($waHost, ['ayanbrand.com', 'www.ayanbrand.com'], true);
$waGreeting = rawurlencode('আসসালামু আলাইকুম, ' . ($waStore['name'] ?? 'BebshaBD') . ' থেকে পণ্য ও অর্ডার সম্পর্কে জানতে চাচ্ছি।');
$waUrl = 'https://wa.me/' . $cleanWaDigits . '?text=' . $waGreeting;
?>

<!-- Floating WhatsApp Customer Care Action -->
<?php if ($waIsMisty || $waIsJskids || $waIsAyan): ?>
<style>
/* Tenant 2/3/6: smaller mobile WhatsApp button sitting
   just above the mobile bottom nav, so it covers less of the cards. */
@media (max-width: 639px) {
  #floatingWhatsAppWidget { bottom: calc(4.5rem + env(safe-area-inset-bottom, 0px)) !important; right: 0.75rem !important; }
  #floatingWhatsAppWidget > a { width: 44px; height: 44px; padding: 0 !important; justify-content: center; gap: 0 !important; }
}
@media (min-width: 640px) and (max-width: 1023px) {
  /* Bottom nav is still visible below lg, so keep the pill above it. */
  #floatingWhatsAppWidget { bottom: calc(4.5rem + env(safe-area-inset-bottom, 0px)) !important; }
}
</style>
<?php endif; ?>
<?php if ($waIsAyan): ?><style>html,body{overflow-x:clip;max-width:100%}</style><?php endif; ?>
<div id="floatingWhatsAppWidget" class="fixed bottom-20 sm:bottom-6 right-3 sm:right-6 z-40 group">
    <!-- Desktop Expanded Pill / Mobile Round Badge -->
    <a 
        href="<?= htmlspecialchars($waUrl) ?>" 
        target="_blank" 
        rel="noopener noreferrer" 
        aria-label="WhatsApp Support"
        class="flex items-center gap-2.5 bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white p-3 sm:px-4 sm:py-3 rounded-full shadow-2xl transition-all duration-300 border border-emerald-400/30"
    >
        <!-- Pulse Status Beacon -->
        <span class="<?= ($waIsMisty || $waIsJskids || $waIsAyan) ? 'hidden sm:flex' : 'flex' ?> relative h-3 w-3">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
        </span>

        <!-- WhatsApp Official Icon -->
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 sm:h-6 sm:w-6 fill-current shrink-0" viewBox="0 0 24 24">
            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
        </svg>

        <!-- Desktop Text -->
        <div class="hidden sm:flex flex-col text-left">
            <span class="text-[10px] font-medium text-emerald-100 uppercase tracking-wider leading-none">অনলাইনে আছি</span>
            <span class="text-xs font-black tracking-wide leading-tight">হোয়াটসঅ্যাপ চ্যাট</span>
        </div>
    </a>
</div>
