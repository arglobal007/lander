<?php
declare(strict_types=1);

/**
 * Product & Order Processing Utilities
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_slugify')) {
    function baby_katha_slugify(string $value, string $separator = '-'): string
    {
        $slug = trim($value);
        if ($slug === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
            if ($transliterated !== false) {
                $slug = $transliterated;
            }
        }

        $slug = preg_replace('/[^A-Za-z0-9]+/', $separator, $slug);
        $slug = preg_replace('/' . preg_quote($separator, '/') . '+/', $separator, $slug);
        $slug = trim($slug, $separator);

        return strtolower($slug);
    }
}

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
            if ($value === '') {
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

            if ($value === '') {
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
            $defaultValue = baby_katha_slugify($label);
            $line = $label;
            if ($value !== '' && $value !== $defaultValue) {
                $line .= ' | ' . $value;
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }
}

if (!function_exists('baby_katha_unique_slug')) {
    function baby_katha_unique_slug(PDO $pdo, string $baseSlug, ?int $ignoreProfileId = null): string
    {
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'profile';
        $candidate = $baseSlug;
        $suffix = 1;

        while (true) {
            $sql = "SELECT COUNT(*) FROM checkout_profiles WHERE slug = ?";
            $params = [$candidate];

            if ($ignoreProfileId !== null) {
                $sql .= " AND id != ?";
                $params[] = $ignoreProfileId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ((int)$stmt->fetchColumn() === 0) {
                return $candidate;
            }

            $candidate = $baseSlug . '-' . $suffix;
            $suffix++;
        }
    }
}

if (!function_exists('baby_katha_generate_order_number')) {
    function baby_katha_generate_order_number(?PDO $pdo = null): string
    {
        if (!$pdo && function_exists('baby_katha_db')) {
            try {
                $pdo = baby_katha_db();
            } catch (\Throwable $e) {}
        }

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM orders");
                $maxId = (int)$stmt->fetchColumn();
                $candidate = 'AR-' . ($maxId + 1);

                $chk = $pdo->prepare("SELECT 1 FROM orders WHERE order_number = ? LIMIT 1");
                $chk->execute([$candidate]);
                if (!$chk->fetchColumn()) {
                    return $candidate;
                }
                for ($i = 2; $i <= 50; $i++) {
                    $cand = 'AR-' . ($maxId + $i);
                    $chk->execute([$cand]);
                    if (!$chk->fetchColumn()) {
                        return $cand;
                    }
                }
            } catch (\Throwable $e) {}
        }

        return 'AR-' . time() . '-' . mt_rand(100, 999);
    }
}
