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

$sectionName = trim((string)baby_katha_array_string($_POST, 'section_name'));
$category = trim((string)baby_katha_array_string($_POST, 'category'));
$description = trim((string)baby_katha_array_string($_POST, 'description'));
$prompt = trim((string)baby_katha_array_string($_POST, 'prompt'));

if ($sectionName === '' || $category === '' || $prompt === '') {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Section name, category, and prompt are required.']);
    exit;
}

$stylePrompts = [
    'Minimalist' => 'Prioritize generous whitespace, balanced typography, subtle gradients, and calm color palettes. Focus on clarity, accessibility, and premium feel.',
    'Bold' => 'Use vibrant contrasting colors, dramatic typography, layered shapes, and punchy call-to-action buttons that feel energetic and campaign-ready.',
    'Professional' => 'Adopt a trustworthy business aesthetic with structured layout, badges/logos for social proof, and a confident but restrained palette.',
];

$descriptionSummary = $description !== '' ? $description : 'N/A';

$variants = [];
$errors = [];

foreach ($stylePrompts as $style => $styleDirective) {
    $masterPrompt = <<<PROMPT
You are an elite landing page section designer who outputs production-ready HTML snippets styled with Tailwind CSS utility classes. Do NOT include <html>, <head>, <body>, <script>, or <style> tags—only the section markup itself.

Generate a responsive section based on:
- Section Name: {$sectionName}
- Category: {$category}
- Description: {$descriptionSummary}
- User Brief: {$prompt}

Target style: {$style} — {$styleDirective}

Requirements:
1. Use semantic HTML5 elements (section, header, div, etc.).
2. Include compelling headlines, supporting copy, and clear CTAs relevant to the brief.
3. Ensure excellent mobile responsiveness with Tailwind utility classes only.
4. Avoid referencing images that require uploads; use gradients or neutral placeholders.
5. Output pure HTML with no Markdown fences or explanations.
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

        $cleanHtml = lander_clean_ai_html($content);

        if ($cleanHtml === '') {
            throw new RuntimeException('AI returned empty markup.');
        }

        $variants[] = $cleanHtml;
    } catch (Throwable $e) {
        $errors[] = sprintf('[%s] %s', $style, $e->getMessage());
    }
}

if (empty($variants)) {
    foreach (array_keys($stylePrompts) as $style) {
        $variants[] = lander_generate_placeholder_section($sectionName, $style);
    }
}

$responsePayload = [
    'status' => 'ok',
    'variants' => $variants,
];

if (!empty($errors)) {
    $responsePayload['warning'] = 'Some AI requests failed: ' . implode(' | ', $errors);
}

echo json_encode($responsePayload);

function lander_clean_ai_html(string $content): string
{
    $content = trim($content);
    if ($content === '') {
        return '';
    }

    if (str_starts_with($content, '```')) {
        $content = preg_replace('/^```[a-zA-Z0-9_-]*\s*/', '', $content);
        $content = preg_replace('/```$/', '', $content);
    }

    return trim($content);
}

function lander_generate_placeholder_section(string $title, string $style): string
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeStyle = htmlspecialchars($style, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<section class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
    <p class="text-xs uppercase tracking-[0.3em] text-indigo-400 mb-3">{$safeStyle} Variant</p>
    <h2 class="text-3xl font-semibold text-slate-900 mb-4">{$safeTitle}</h2>
    <p class="text-slate-600 mb-6">This fallback layout appears because the AI service was unavailable. Please try generating again once your AI credentials are configured.</p>
    <div class="flex flex-wrap gap-3">
        <a href="#" class="inline-flex items-center rounded-full bg-indigo-600 text-white px-6 py-3 text-sm font-semibold shadow hover:bg-indigo-500">Primary CTA</a>
        <a href="#" class="inline-flex items-center rounded-full border border-slate-300 text-slate-700 px-6 py-3 text-sm font-semibold hover:border-slate-400">Secondary CTA</a>
    </div>
</section>
HTML;
}
