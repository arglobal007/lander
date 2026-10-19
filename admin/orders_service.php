<?php

declare(strict_types=1);

/**
 * Order Management Hub Service Facade
 * Backward-compatible entrypoint delegating to modular order services.
 *
 * @package Khajurabazar
 * @version 3.119.0
 */

date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/includes/services/orders/order_filter_helper.php';
require_once __DIR__ . '/includes/services/orders/order_query_builder.php';
require_once __DIR__ . '/includes/services/orders/order_query_repository.php';
require_once __DIR__ . '/includes/services/orders/order_metrics_service.php';
require_once __DIR__ . '/includes/services/orders/order_mutation_service.php';
