<?php
declare(strict_types=1);

/**
 * Universal PWA Meta Tags Component
 * Injects Web App Manifest, iOS Meta Tags, Pull-To-Refresh Neutralizer & Auto-Updater
 * 
 * @version 1.1.0
 * Line Limit: Strictly < 60 lines
 */

$appBuildVer = function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time());
?>
<!-- Resource Preconnect & DNS-Prefetch Optimization (Google VIP Core Web Vitals) -->
<link rel="dns-prefetch" href="https://fonts.googleapis.com" />
<link rel="dns-prefetch" href="https://fonts.gstatic.com" />
<link rel="dns-prefetch" href="https://connect.facebook.net" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

<?php
$reqScript = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$isStaffPortal = (str_contains($reqScript, 'staff.php') || str_contains($reqUri, 'employee') || str_contains($reqUri, 'admin') || str_contains($reqUri, 'superadmin') || str_contains($reqUri, 'partner'));
?>
<?php if ($isStaffPortal): ?>
<!-- Web App Manifest for Operational Staff Portals Only -->
<link rel="manifest" href="/manifest_staff.webmanifest?v=<?= htmlspecialchars((string)$appBuildVer) ?>" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
<meta name="apple-mobile-web-app-title" content="BebshaBD Desk" />
<link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
<link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/apple-touch-icon.png" />
<?php else: ?>
<!-- Web App Manifest for Customer Storefront & Play Store TWA -->
<link rel="manifest" href="/manifest.webmanifest?v=<?= htmlspecialchars((string)$appBuildVer) ?>" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
<?php endif; ?>

<!-- Dynamic App Version for Autonomous Live Updates -->
<meta name="app-version" content="<?= htmlspecialchars((string)$appBuildVer) ?>" />

<!-- Theme Color -->
<meta name="theme-color" media="(prefers-color-scheme: light)" content="#EA580C" />
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0F172A" />

<!-- Native App Scroll Geometry (Smooth Touch & Zero Scroll-Lock) -->
<style>
  html, body {
    -webkit-text-size-adjust: 100%;
    -webkit-tap-highlight-color: transparent;
    overscroll-behavior: none !important;
    overscroll-behavior-y: none !important;
  }
  body {
    -webkit-overflow-scrolling: touch;
    touch-action: manipulation;
    overflow-x: hidden;
  }
</style>

<!-- Mobile PWA Native-Feel & UX Assistant (Scroll-To-Top & Offline Radar) -->
<script src="/assets/js/mobile_native_ux.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/error_radar_beacon.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<?php if ($isStaffPortal): ?>
<!-- Universal App Lifecycle & Auto-Updater Engine -->
<script src="/assets/js/app_lifecycle.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- VIP Realtime Sound & Push Notification Engine -->
<script src="/assets/js/vip_sound_notifications.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/vip_notification_center.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/modules/mobile_modal_backstack.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- OS-Level Background Push Notification Manager (W3C WebPush + VAPID) -->
<script src="/assets/js/vip_push_manager.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- FAANG-Grade Skeleton Shimmer UI & Offline IndexedDB Order Queue -->
<link rel="stylesheet" href="/assets/css/skeleton_shimmer.css?v=<?= htmlspecialchars((string)$appBuildVer) ?>" />
<script src="/assets/js/skeleton_shimmer.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/modules/offline_order_badge.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/offline_order_queue.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- Biometric WebAuthn Platform Authenticator Engine (1-Tap Fingerprint Unlock) -->
<script src="/assets/js/modules/biometric_register_helper.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<script src="/assets/js/biometric_auth_manager.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- FAANG-Grade Native Haptic Touch Vibration Engine (W3C Vibration API) -->
<script src="/assets/js/haptic_feedback_manager.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- FAANG-Grade Crystal Micro-Audio Synthesizer Engine (W3C Web Audio API) -->
<script src="/assets/js/crystal_audio_synthesizer.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>

<!-- FAANG-Grade Fluid Touch Ripple Micro-Interactions (Triple-Sensory Feedback) -->
<link rel="stylesheet" href="/assets/css/touch_ripple.css?v=<?= htmlspecialchars((string)$appBuildVer) ?>" />
<script src="/assets/js/touch_ripple_engine.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>
<?php endif; ?>

<!-- PWA Installation & Service Worker Registration Engine -->
<script src="/assets/js/pwa-install.js?v=<?= htmlspecialchars((string)$appBuildVer) ?>" defer></script>


