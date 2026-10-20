<?php
declare(strict_types=1);

/**
 * Public Push Configuration Endpoint
 * Delivers applicationServerKey (VAPID Public Key) for browser PushManager subscription
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 40 lines (Rule 3)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=86400'); // Cache for 24h

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/push_notification_service.php';

echo json_encode([
    'ok'        => true,
    'publicKey' => PushNotificationService::getVapidPublicKey(),
], JSON_UNESCAPED_UNICODE);
