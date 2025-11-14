<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/helpers.php';

if (!empty($LANDER_TRACKING_SNIPPET_MODE)) {
    return ['head' => '', 'body' => ''];
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST only.']);
    exit;
}

if (baby_katha_should_enforce_https() && !baby_katha_request_is_https()) {
    http_response_code(403);
    echo json_encode(['error' => 'HTTPS required.']);
    exit;
}

$payloadRaw = file_get_contents('php://input');
$payload = json_decode($payloadRaw ?: '[]', true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload.']);
    exit;
}

$pixelId = '111222333444';
$accessToken = 'EAATT7NmMZBOYBPzLL3k6aWpfPs9bxt6lv9bNPQPpoQ66zlU04kjRlisRZCrbNO9GaNHH2pZAQwsE4RDg4SXzc0Rb4NHwg9ZCEGOoeOtoiNY85gcBrl6m0KZA4W1ZBm24Iv2GTfC4CPYBj3vOVP1KWsUTu5x4dRZCbgeYZCsUC7AbOgfpLC2UAUHso5toQ60f9SzaMwZDZD';

if ($pixelId === '' || $accessToken === '') {
    http_response_code(412);
    echo json_encode(['error' => 'Pixel ID or access token missing.']);
    exit;
}

$eventName = preg_replace('/[^A-Za-z0-9_]/', '_', (string)($payload['event_name'] ?? 'Purchase'));
$eventTime = (int)($payload['event_time'] ?? time());
$eventId = (string)($payload['event_id'] ?? ('evt-' . bin2hex(random_bytes(4))));
$sourceUrl = filter_var($payload['source_url'] ?? '', FILTER_SANITIZE_URL);
$customData = is_array($payload['custom_data'] ?? null) ? $payload['custom_data'] : [];
$userDataRaw = is_array($payload['user_data'] ?? null) ? $payload['user_data'] : [];

$hash = static function (?string $value): ?string {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    return hash('sha256', strtolower($value));
};

$userData = array_filter([
    'em' => $hash($userDataRaw['email'] ?? null),
    'ph' => $hash($userDataRaw['phone'] ?? null),
    'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
    'client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
]);

$event = [
    'event_name' => $eventName,
    'event_time' => $eventTime,
    'event_id' => $eventId,
    'event_source_url' => $sourceUrl,
    'action_source' => 'website',
    'user_data' => $userData,
    'custom_data' => $customData,
];

$endpoint = sprintf('https://graph.facebook.com/v18.0/%s/events', rawurlencode($pixelId));
$body = json_encode(['data' => [$event], 'test_event_code' => $payload['test_event_code'] ?? null], JSON_UNESCAPED_SLASHES);

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken,
    ],
    CURLOPT_TIMEOUT => 10,
]);

$responseBody = curl_exec($ch);
$errno = curl_errno($ch);
$status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($errno !== 0) {
    baby_katha_tracking_log('capi.dispatch.error', [
        'level' => 'Elite',
        'pixel_id' => $pixelId,
        'event_id' => $eventId,
        'error' => $errno,
    ]);
    http_response_code(500);
    echo json_encode(['error' => 'CAPI request failed.']);
    exit;
}

baby_katha_tracking_log('capi.dispatch.success', [
    'level' => 'Elite',
    'pixel_id' => $pixelId,
    'event_id' => $eventId,
    'status' => $status,
]);

echo $responseBody !== false ? $responseBody : json_encode(['status' => 'ok']);
