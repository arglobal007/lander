<?php
declare(strict_types=1);

/**
 * Product Size Options Parser & Serializer Helpers
 * Extracted from includes/helpers/product_order_helper.php (Rule 3 Modularization).
 */

if (!function_exists('baby_katha_parse_size_options_input')) {
    function baby_katha_parse_size_options_input(?string $input): array
    {
        $text = trim((string)$input);
        if ($text === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line, 2));
            $label = $parts[0] ?? '';
            if ($label === '') {
                continue;
            }

            $value = $parts[1] ?? '';
            if ($value === '' && function_exists('baby_katha_slugify')) {
                $value = baby_katha_slugify($label);
            }
            if ($value === '') {
                $value = uniqid('size_', false);
            }

            $result[] = ['label' => $label, 'value' => $value];
        }

        return $result;
    }
}

if (!function_exists('baby_katha_decode_size_options')) {
    function baby_katha_decode_size_options(mixed $source): array
    {
        if (is_string($source)) {
            $decoded = json_decode($source, true);
            if (is_array($decoded)) {
                $source = $decoded;
            }
        }

        if (!is_array($source)) {
            return [];
        }

        $result = [];
        foreach ($source as $entry) {
            if (is_string($entry)) {
                $label = trim($entry);
                $value = '';
            } elseif (is_array($entry)) {
                $label = trim((string)($entry['label'] ?? $entry['name'] ?? $entry['text'] ?? ''));
                $value = trim((string)($entry['value'] ?? $entry['slug'] ?? ''));
            } else {
                continue;
            }

            if ($label === '') {
                continue;
            }

            if ($value === '' && function_exists('baby_katha_slugify')) {
                $value = baby_katha_slugify($label);
            }
            if ($value === '') {
                $value = uniqid('size_', false);
            }

            $result[] = ['label' => $label, 'value' => $value];
        }

        return $result;
    }
}

if (!function_exists('baby_katha_size_options_to_text')) {
    function baby_katha_size_options_to_text(mixed $source): string
    {
        $options = baby_katha_decode_size_options($source);
        if (empty($options)) {
            return '';
        }

        $lines = [];
        foreach ($options as $option) {
            $label = $option['label'];
            $value = $option['value'];
            $defaultValue = function_exists('baby_katha_slugify') ? baby_katha_slugify($label) : '';
            $line = $label;
            if ($value !== '' && $value !== $defaultValue) {
                $line .= ' | ' . $value;
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }
}
