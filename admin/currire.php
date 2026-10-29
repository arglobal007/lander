<?php
declare(strict_types=1);

/**
 * Legacy Courier Settings Redirector
 * Backward compatibility route forwarding to dedicated Merchant Panel.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Location: courier_merchant.php?open_settings=1', true, 301);
exit;
