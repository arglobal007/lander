<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/helpers/section_generator_helper.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed.',
    ]);
    exit;
}

$sessionToken = (string)($_SESSION['landing_studio_csrf'] ?? '');
$requestToken = baby_katha_array_string($_POST, 'csrf_token');

if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
    http_response_code(419);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired security token.',
    ]);
    exit;
}

$sectionName = baby_katha_array_string($_POST, 'section_name', 'AI Section');
$sectionContent = baby_katha_array_string($_POST, 'section_content');
$promptInput = baby_katha_array_string($_POST, 'prompt');
$language = baby_katha_array_string($_POST, 'language', 'English (US)');
$fontFamily = baby_katha_array_string($_POST, 'font_family', 'Inter');
$theme = baby_katha_array_string($_POST, 'theme', 'Modern conversion aesthetic');
$paletteRaw = baby_katha_array_string($_POST, 'palette');

if ($sectionContent === '' && $promptInput === '') {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'message' => 'Please provide section content or a creative prompt.',
    ]);
    exit;
}

$paletteSwatches = lander_decode_palette_payload($paletteRaw);
$paletteDescriptor = lander_palette_to_prompt($paletteSwatches);
$sectionBrief = $sectionContent !== '' ? $sectionContent : 'Highlight the strongest value props and remove friction for the visitor.';
$userPrompt = $promptInput !== '' ? $promptInput : 'Follow high-converting best practices.';

$masterPrompt = <<<PROMPT
You are an elite landing page section designer who outputs production-ready HTML snippets styled exclusively with Tailwind CSS. Do NOT include <html>, <head>, <body>, <script>, or <style> tags—return only the section markup.

Section context:
- Name: {$sectionName}
- Copywriting notes: {$sectionBrief}
- Additional creative direction: {$userPrompt}
- Visitor language: {$language}
- Preferred font family: {$fontFamily}
- Creative theme: {$theme}
- Palette guidance: {$paletteDescriptor}

Requirements:
1. Use semantic HTML5 elements and Tailwind utility classes only.
2. Include a compelling headline, supporting copy, and at least one CTA button tied to the brief.
3. Ensure excellent mobile responsiveness (stack content gracefully on small screens).
4. Avoid external image URLs; rely on gradients, neutral placeholders, or simple SVG/iconography.
5. Return clean HTML with no Markdown fences or explanatory prose.
PROMPT;

try {
    $aiResponse = call_ai_model($masterPrompt);
    $content = '';

    if (is_array($aiResponse)) {
        $content = trim((string)($aiResponse['response'] ?? ''));
        if ($content === '' && isset($aiResponse['raw']['choices'][0]['message']['content'])) {
            $content = trim((string)$aiResponse['raw']['choices'][0]['message']['content']);
        }
    } elseif (is_string($aiResponse)) {
        $content = trim($aiResponse);
    }

    $htmlCode = lander_clean_ai_html($content);
    if ($htmlCode === '') {
        throw new RuntimeException('AI returned empty markup.');
    }
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'AI generation failed: ' . $exception->getMessage(),
    ]);
    exit;
}

$sectionId = lander_generate_section_id();
$summary = lander_generate_section_summary($sectionName, $sectionContent, $promptInput);

echo json_encode([
    'status' => 'ok',
    'section' => [
        'id' => $sectionId,
        'name' => $sectionName !== '' ? $sectionName : 'AI Section',
        'summary' => $summary,
        'status' => 'visible',
        'html' => $htmlCode,
        'html_code' => $htmlCode,
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

exit;

