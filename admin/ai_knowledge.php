<?php
declare(strict_types=1);

/**
 * KhajuraBazar AI Brain & Self-Learning Knowledge Desk (Sector 2 Forwarder)
 * Seamlessly routes legacy knowledge requests to the new unified AI Brain & Sandbox Center.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Location: ai_brain.php');
exit;
