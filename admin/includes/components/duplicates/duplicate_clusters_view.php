<?php
declare(strict_types=1);

/**
 * Enterprise Admin Duplicate Clusters Cards View Component
 * Rendered by admin/duplicates.php
 * Strictly Rule 3 Compliant (< 40 lines safe buffer).
 * 
 * @var array $clusters
 * @var string $csrfToken
 */

if (!isset($clusters) || !is_array($clusters)) {
    $clusters = [];
}
?>
<div class="space-y-4 sm:space-y-6">
    <?php foreach ($clusters as $c): ?>
        <?php require __DIR__ . '/duplicate_cluster_card.php'; ?>
    <?php endforeach; ?>
</div>
