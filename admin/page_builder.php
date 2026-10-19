<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

// Deprecated legacy builder: seamlessly redirect to Sales Funnel suite
header('Location: landing_pages.php', true, 302);
exit;
