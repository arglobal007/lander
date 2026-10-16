<?php
declare(strict_types=1);

/**
 * review.php - Customer-Facing Interactive Review & NPS Portal
 * Mobile-First, Touch-Optimized Rating & Social Proof Collector.
 * Strict Line Limit: < 240 lines (Global Rule 3).
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/review_service.php';

$pdo = baby_katha_db();
ReviewService::ensureSchema($pdo);

$token = trim((string)($_GET['token'] ?? ''));
$review = null;
if ($token !== '') {
    $review = ReviewService::getReviewByToken($pdo, $token);
}

// Handle Direct POST Review Submission
$submitted = false;
$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postToken = trim((string)($_POST['token'] ?? ''));
    $rating = (int)($_POST['rating'] ?? 5);
    $text = trim((string)($_POST['review_text'] ?? ''));
    $photoUrl = trim((string)($_POST['photo_url'] ?? ''));

    if ($postToken !== '') {
        $result = ReviewService::submitCustomerReview($pdo, $postToken, $rating, $text, $photoUrl ?: null);
        if (!empty($result['ok'])) {
            $submitted = true;
            $review = ReviewService::getReviewByToken($pdo, $postToken);
        }
    }
}

$alreadyReviewed = !empty($review['review_text']);
$orderNumber = htmlspecialchars((string)($review['order_number'] ?? 'AR-XXXX'));
$customerName = htmlspecialchars((string)($review['customer_name'] ?? 'সম্মানিত ক্রেতা'));
$productName = htmlspecialchars((string)($review['product_name'] ?? 'প্রিমিয়াম পণ্য'));

$tenantId = (int)($review['tenant_id'] ?? 1);
if ($tenantId <= 0 && function_exists('baby_katha_current_tenant_id')) {
    $tenantId = baby_katha_current_tenant_id();
}
if ($tenantId <= 0) $tenantId = 1;

$shopName = 'খজুরা বাজার (Khajurabazar.store)';
$shopUrl = 'https://khajurabazar.store';

if ($tenantId > 1) {
    if (function_exists('baby_katha_general_settings')) {
        $gs = baby_katha_general_settings($tenantId);
        if (!empty($gs['site_name'])) {
            $shopName = (string)$gs['site_name'];
        }
    }
    try {
        $st = $pdo->prepare("SELECT custom_domain, subdomain FROM `tenants` WHERE id = ? LIMIT 1");
        $st->execute([$tenantId]);
        $tRow = $st->fetch(PDO::FETCH_ASSOC);
        if ($tRow) {
            if (!empty($tRow['custom_domain'])) {
                $shopUrl = 'https://' . $tRow['custom_domain'];
                $shopName .= ' (' . $tRow['custom_domain'] . ')';
            } elseif (!empty($tRow['subdomain']) && $tRow['subdomain'] !== 'main') {
                $shopUrl = 'https://' . $tRow['subdomain'] . '.khajurabazar.store';
                $shopName .= ' (' . $tRow['subdomain'] . ')';
            }
        }
    } catch (Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>আপনার মতামত জানান | <?= htmlspecialchars($shopName) ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg" />
    <!-- FAANG-Grade Compiled Static Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .star-active { color: #f59e0b; }
    </style>
</head>
<body class="bg-gradient-to-b from-orange-50/50 via-slate-50 to-orange-50/30 min-h-screen py-6 px-4 flex flex-col justify-between">
    <div class="max-w-md w-full mx-auto space-y-5">
        <!-- Brand Header -->
        <div class="text-center space-y-1">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-orange-600 text-white shadow-md text-xl mb-1">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <h1 class="text-xl font-bold text-slate-900"><?= htmlspecialchars($shopName) ?></h1>
            <p class="text-xs text-slate-500 font-medium">আপনার সন্তুষ্টিই আমাদের সর্বোচ্চ অগ্রাধিকার</p>
        </div>

        <?php require __DIR__ . '/includes/components/review/customer_review_card.php'; ?>

        <!-- Footer -->
        <p class="text-center text-[11px] text-slate-400">
            নিরাপদ ও নির্ভরযোগ্য হোম ডেলিভারি নিশ্চয়তা • খাটুরা বাজার
        </p>
    </div>

    <script>
        const stars = document.querySelectorAll('#starContainer i');
        const ratingInput = document.getElementById('selectedRating');
        const label = document.getElementById('ratingLabel');
        const labels = {
            1: 'খুব খারাপ (১/৫)',
            2: 'মোটামুটি (২/৫)',
            3: 'ভালো (৩/৫)',
            4: 'অনেক ভালো (৪/৫)',
            5: 'অসাধারণ! (৫/৫)'
        };

        stars.forEach(star => {
            star.addEventListener('click', () => {
                const val = parseInt(star.getAttribute('data-star'));
                ratingInput.value = val;
                label.textContent = labels[val] || '';
                stars.forEach(s => {
                    const sVal = parseInt(s.getAttribute('data-star'));
                    if (sVal <= val) {
                        s.classList.add('star-active', 'text-amber-500');
                        s.classList.remove('text-slate-300');
                    } else {
                        s.classList.remove('star-active', 'text-amber-500');
                        s.classList.add('text-slate-300');
                    }
                });
            });
        });
    </script>
</body>
</html>
