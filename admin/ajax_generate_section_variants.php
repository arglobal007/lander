<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input') ?: '';
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$sessionToken = (string)($_SESSION['page_builder_csrf'] ?? '');
$csrfToken = trim((string)($payload['csrf_token'] ?? ''));
if ($sessionToken === '' || $csrfToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    http_response_code(419);
    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$prompt = trim((string)($payload['prompt'] ?? ''));
$name = trim((string)($payload['name'] ?? 'Untitled Section'));
$category = trim((string)($payload['category'] ?? 'Any'));
$colorPalette = $payload['color_palette'] ?? null;
$paletteLabel = '';

if (is_array($colorPalette) && !empty($colorPalette['name'])) {
    $paletteLabel = trim((string)$colorPalette['name']);
}

if ($prompt === '') {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'A prompt is required to generate variants.']);
    exit;
}

$concepts = ['Momentum', 'Elevation', 'Trust'];
$variants = [];
$safePrompt = htmlspecialchars($prompt, ENT_QUOTES, 'UTF-8');
$safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$safeCategory = htmlspecialchars($category, ENT_QUOTES, 'UTF-8');

foreach ($concepts as $index => $label) {
    $concept = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $paletteText = $paletteLabel !== '' ? 'Palette focus: ' . htmlspecialchars($paletteLabel, ENT_QUOTES, 'UTF-8') : 'Auto palette';
    $variantId = sprintf('variant_%d_%d', time(), $index);
    $variants[] = [
        'id' => $variantId,
        'html' => <<<HTML
<section style="font-family:Inter, sans-serif; padding:48px; background:linear-gradient(135deg,#f8fafc,#eef2ff); border-radius:28px;">
    <p style="text-transform:uppercase; letter-spacing:0.3em; color:#6366f1; font-size:12px; margin-bottom:12px;">{$concept} concept &middot; {$safeCategory}</p>
    <h2 style="font-size:32px; color:#0f172a; margin:0 0 16px;">{$safeName}</h2>
    <p style="font-size:16px; color:#475569; margin:0 0 24px;">{$safePrompt}</p>
    <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <div style="flex:1; min-width:200px; background:#fff; border-radius:18px; padding:20px; box-shadow:0 10px 25px rgba(15,23,42,0.08);">
            <h3 style="font-size:18px; margin:0 0 8px; color:#0f172a;">Hero Narrative</h3>
            <p style="margin:0; color:#475569;">Layered headline with dynamic sub copy and immersive background media.</p>
        </div>
        <div style="flex:1; min-width:200px; background:#fff; border-radius:18px; padding:20px; box-shadow:0 10px 25px rgba(15,23,42,0.08);">
            <h3 style="font-size:18px; margin:0 0 8px; color:#0f172a;">Conversion Stack</h3>
            <ul style="margin:0; padding-left:18px; color:#475569;">
                <li>Intent-focused CTA ribbon</li>
                <li>Micro-proof carousel</li>
                <li>Interactive metric badges</li>
            </ul>
        </div>
    </div>
    <p style="font-size:12px; letter-spacing:0.2em; margin-top:24px; color:#818cf8;">{$paletteText}</p>
</section>
HTML,
    ];
}

echo json_encode([
    'status' => 'ok',
    'variants' => $variants,
]);
