<?php
declare(strict_types=1);

/**
 * Marketing Portal: WhatsApp & SMS Campaign Broadcast Hub Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'হোয়াটসঅ্যাপ ও SMS ক্যাম্পেইন ব্রডকাস্ট ডেস্ক';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/broadcast_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
