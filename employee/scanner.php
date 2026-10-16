<?php
declare(strict_types=1);

/**
 * Mobile Camera Scanner Desk
 * Note: Barcode/QR scanning is strictly reserved for Warehouse & Packaging Staff.
 * Order Managers are redirected back to the Fulfillment Dashboard.
 */

require_once __DIR__ . '/../system/bootstrap.php';

// Admins are redirected to the official Admin Warehouse Logistics Terminal
if (!empty($_SESSION['admin_logged_in']) || !empty($_SESSION['superadmin_logged_in']) || !empty($_SESSION['admin_impersonating'])) {
    header('Location: ../admin/scanner_desk.php');
    exit;
}

// Order managers are redirected to the main order fulfillment dashboard
header('Location: dashboard.php');
exit;
