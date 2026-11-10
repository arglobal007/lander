<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/helpers.php';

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

// 1. Resolve Pixel ID & Access Token dynamically from payload or fallback helpers
$pixelId = trim((string)($payload['pixel_id'] ?? ''));
if ($pixelId === '' && function_exists('baby_katha_meta_pixel_id')) {
    $pixelId = trim(baby_katha_meta_pixel_id());
}

$accessToken = trim((string)($payload['access_token'] ?? ''));
if ($accessToken === '' && function_exists('baby_katha_meta_capi_token')) {
    $accessToken = trim(baby_katha_meta_capi_token());
}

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

$hashPhone = static function (?string $phone): ?string {
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if ($digits === '') {
        return null;
    }
    if (str_starts_with($digits, '01')) {
        $digits = '88' . $digits;
    }
    return hash('sha256', $digits);
};

// Client IP & User Agent (Prioritize customer data forwarded from thank_you.php)
$clientIp = trim((string)($userDataRaw['client_ip_address'] ?? $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? ''));
if ($clientIp !== '' && str_contains($clientIp, ',')) {
    $clientIp = trim(explode(',', $clientIp)[0]);
}

$clientUserAgent = trim((string)($userDataRaw['client_user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? ''));

$userData = array_filter([
    'em' => $hash($userDataRaw['email'] ?? null),
    'ph' => $hashPhone($userDataRaw['phone'] ?? null),
    'fn' => $hash($userDataRaw['fn'] ?? null),
    'ln' => $hash($userDataRaw['ln'] ?? null),
    'ct' => $hash($userDataRaw['ct'] ?? null),
    'st' => $hash($userDataRaw['st'] ?? null),
    'country' => $hash($userDataRaw['country'] ?? 'bd'),
    'fbp' => !empty($userDataRaw['fbp']) ? trim((string)$userDataRaw['fbp']) : ($_COOKIE['_fbp'] ?? null),
    'fbc' => !empty($userDataRaw['fbc']) ? trim((string)$userDataRaw['fbc']) : ($_COOKIE['_fbc'] ?? null),
    'client_user_agent' => $clientUserAgent !== '' ? $clientUserAgent : null,
    'client_ip_address' => $clientIp !== '' ? $clientIp : null,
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

$requestData = ['data' => [$event]];
$testEventCode = trim((string)($payload['test_event_code'] ?? ''));
if ($testEventCode !== '') {
    $requestData['test_event_code'] = $testEventCode;
}

$endpoint = sprintf('https://graph.facebook.com/v21.0/%s/events', rawurlencode($pixelId));
$body = json_encode($requestData, JSON_UNESCAPED_SLASHES);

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
        'level' => 'Robust',
        'pixel_id' => $pixelId,
        'event_id' => $eventId,
        'error' => $errno,
    ]);
    http_response_code(500);
    echo json_encode(['error' => 'CAPI request failed.']);
    exit;
}

$isSuccess = ($status >= 200 && $status < 300);
baby_katha_tracking_log($isSuccess ? 'capi.dispatch.success' : 'capi.dispatch.error', [
    'level' => 'Robust',
    'pixel_id' => $pixelId,
    'event_id' => $eventId,
    'status' => $status,
    'response' => $responseBody,
]);

if (!$isSuccess) {
    http_response_code($status > 0 ? $status : 502);
}

echo $responseBody !== false ? $responseBody : json_encode(['status' => $isSuccess ? 'ok' : 'error']);
