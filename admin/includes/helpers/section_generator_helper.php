<?php
declare(strict_types=1);

/**
 * Section Generator Helper Functions
 * Extracted from admin/ajax_generate_single_section.php (Rule 3 Modularization).
 */

function lander_decode_palette_payload(string $payload): array
{
    if ($payload === '') {
        return [];
    }

    $decoded = json_decode($payload, true);
    if (!is_array($decoded)) {
        return [];
    }

    $swatches = [];
    foreach ($decoded as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $hex = strtoupper(trim((string)($entry['hex'] ?? $entry['color'] ?? '')));
        if ($hex === '') {
            continue;
        }
        if ($hex[0] !== '#') {
            $hex = '#' . $hex;
        }
        $swatches[] = [
            'label' => trim((string)($entry['label'] ?? $entry['name'] ?? 'Palette')),
            'hex' => $hex,
        ];
    }

    return $swatches;
}

function lander_palette_to_prompt(array $palette): string
{
    if (empty($palette)) {
        return 'Use a modern high-contrast palette with accessible color ratios suitable for conversion-focused pages.';
    }

    $parts = array_map(
        static fn(array $swatch): string => sprintf('%s (%s)', $swatch['label'], $swatch['hex']),
        $palette
    );

    return 'Adhere to this palette: ' . implode(', ', $parts) . '.';
}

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

function lander_generate_section_id(): string
{
    try {
        return 'section_' . time() . '_' . random_int(1000, 9999);
    } catch (Throwable $exception) {
        return 'section_' . time();
    }
}

function lander_generate_section_summary(string $name, string $content, string $prompt): string
{
    $source = $content !== '' ? $content : $prompt;
    if ($source === '') {
        return sprintf('AI generated block for %s.', $name !== '' ? $name : 'this landing page');
    }

    $normalized = trim((string)preg_replace('/\s+/', ' ', $source));
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($normalized, 0, 140, '...');
    }

    return strlen($normalized) > 140 ? substr($normalized, 0, 137) . '...' : $normalized;
}
