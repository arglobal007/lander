<?php
declare(strict_types=1);

/**
 * Admin Dashboard Route Alias
 * Seamlessly delegates to primary Admin Overview & KPI Metrics Hub (admin/index.php).
 * Strictly < 15 lines (FAANG Modular Architecture Rule 3).
 */

require_once __DIR__ . '/index.php';
