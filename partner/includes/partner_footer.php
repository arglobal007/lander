<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Executive Footer Component
 * Strictly < 40 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

$rawVer = defined('BABY_KATHA_APP_VER') ? (string)BABY_KATHA_APP_VER : '3.999.204';
$appVer = ctype_digit($rawVer) ? 'v3.999.204 (#' . substr($rawVer, -4) . ')' : $rawVer;
?>
    <footer class="mt-auto border-t border-stone-200 bg-white py-3.5 px-4 sm:px-6 lg:px-8 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2">
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="font-bold text-slate-600">পার্টনার কনসোল এন্টারপ্রাইজ সিস্টেম • ভার্সন <?= htmlspecialchars($appVer) ?></span>
        </div>
        <div class="text-right text-slate-400 font-medium">
            <span>&copy; <?= date('Y') ?> BebshaBD Ecosystem • সর্বস্বত্ব সংরক্ষিত</span>
        </div>
    </footer>
</div><!-- Closes the flex-1 lg:ml-64 container opened in partner_header.php -->

<script src="/assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../../assets/js/i18n.js') ?: time() ?>"></script>
<script src="/assets/js/modules/universal_clipboard_engine.js?v=<?= file_exists(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') ? filemtime(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') : time() ?>"></script>
<script src="/assets/js/modules/portal_notif_spotlight.js?v=<?= file_exists(__DIR__ . '/../../assets/js/modules/portal_notif_spotlight.js') ? filemtime(__DIR__ . '/../../assets/js/modules/portal_notif_spotlight.js') : time() ?>"></script>
</body>
</html>
