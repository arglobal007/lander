<?php
declare(strict_types=1);

/**
 * Marketing Portal: Pixel, CAPI & Tracking Health Radar Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'পিক্সেল ও CAPI ট্র্যাকিং হেলথ রাডার';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$trackingProfiles = [];
try {
    $st = $pdo->query("SELECT id, profile_name, platform_config FROM tracking_profiles ORDER BY id DESC LIMIT 10");
    if ($st) {
        $trackingProfiles = $st->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $trackingProfiles = [];
}

$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/pixel_health_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
