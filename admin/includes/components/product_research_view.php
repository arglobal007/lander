<?php
declare(strict_types=1);

/**
 * Product Research & Ad Intelligence Presentation View Orchestrator
 * Modular FAANG Component (< 50 lines, Rule 3)
 */
?>
<div class="space-y-6">
    <!-- Top Hero: Search & Spy Radar Launcher -->
    <?php require_once __DIR__ . '/product_research/research_hero_radar.php'; ?>

    <!-- 2-Column Workspace: Unit Economics Simulator & Saved Winner Vault -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Unit Economics & Courier RTO Margin Simulator (5 Cols) -->
        <div class="lg:col-span-5 space-y-4">
            <?php require_once __DIR__ . '/product_research/research_simulator_card.php'; ?>
        </div>

        <!-- Right: Saved Researched Winners Vault (7 Cols) -->
        <div class="lg:col-span-7 space-y-4">
            <?php require_once __DIR__ . '/product_research/research_vault_card.php'; ?>
        </div>
    </div>
</div>

<!-- Modal 1: AI Bangla Ad Copy & Viral Hooks -->
<?php require_once __DIR__ . '/product_research/research_ai_copy_modal.php'; ?>

<!-- Modal 2: 1-Click Sourcing Hub -->
<?php require_once __DIR__ . '/product_research/research_sourcing_modal.php'; ?>

<!-- Modal 3: Save / Edit Winner Modal -->
<?php require_once __DIR__ . '/product_research/research_save_modal.php'; ?>

<!-- Modal 4: Deep Product Intelligence Dossier -->
<?php require_once __DIR__ . '/product_research/research_dossier_modal.php'; ?>

