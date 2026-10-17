<?php
declare(strict_types=1);

/**
 * Sales Funnel Landing Page Compiler & Document Wrapper Helper
 * Ensures every visual canvas save produces a complete, mobile-responsive,
 * Tailwind-styled HTML5 document with tracking pixels and checkout integration.
 */

if (!function_exists('lander_compile_visual_structure_html')) {
    /**
     * Compile visible section blocks into marker-wrapped HTML chunks.
     *
     * @param array<int, mixed> $sections
     * @return string
     */
    function lander_compile_visual_structure_html(array $sections): string
    {
        $chunks = [];
        foreach ($sections as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $status = strtolower(trim((string)($entry['visibility_status'] ?? 'visible')));
            if ($status === 'hidden') {
                continue;
            }

            $html = trim((string)($entry['html_code'] ?? ''));
            if ($html === '') {
                continue;
            }

            // Ensure clean section markers for round-trip Code <-> Visual switching
            if (stripos($html, '<!-- section:start -->') === false) {
                $chunks[] = "<!-- section:start -->\n" . $html . "\n<!-- section:end -->";
            } else {
                $chunks[] = $html;
            }
        }

        return implode("\n\n", $chunks);
    }
}

if (!function_exists('lander_build_full_landing_document')) {
    /**
     * Ensure compiled sections are wrapped in a complete, mobile-responsive PHP/HTML document.
     *
     * @param string $sectionsHtml
     * @param string $fileName
     * @param string $existingContent
     * @return string
     */
    function lander_build_full_landing_document(string $sectionsHtml, string $fileName, string $existingContent = ''): string
    {
        $trimmedSections = trim($sectionsHtml);
        if ($trimmedSections === '') {
            return $existingContent;
        }

        // If sectionsHtml already contains a full HTML document, ensure checkout snippet is present
        if (stripos($trimmedSections, '<!DOCTYPE') !== false || stripos($trimmedSections, '<html') !== false) {
            return lander_ensure_checkout_before_body_end($trimmedSections);
        }

        // If existing content has a full HTML document and section markers, splice new sections in
        if ($existingContent !== '' && (stripos($existingContent, '<!DOCTYPE') !== false || stripos($existingContent, '<html') !== false)) {
            $firstStart = stripos($existingContent, '<!-- section:start -->');
            $lastEndPos = strripos($existingContent, '<!-- section:end -->');

            if ($firstStart !== false && $lastEndPos !== false && $lastEndPos >= $firstStart) {
                $endMarkerLen = strlen('<!-- section:end -->');
                $before = substr($existingContent, 0, $firstStart);
                $after = substr($existingContent, $lastEndPos + $endMarkerLen);
                $merged = $before . $trimmedSections . $after;
                return lander_ensure_checkout_before_body_end($merged);
            }

            // If existing content has <body>...</body> but no markers, inject inside <body>
            if (preg_match('/(<body[^>]*>)(.*)(<\/body>)/is', $existingContent, $matches)) {
                $merged = str_replace($matches[0], $matches[1] . "\n\n" . $trimmedSections . "\n\n" . $matches[3], $existingContent);
                return lander_ensure_checkout_before_body_end($merged);
            }
        }

        // Build fresh FAANG-grade mobile-first landing page wrapper
        $cleanTitle = ucwords(str_replace(['-', '_', '.php'], ' ', basename($fileName)));
        if (trim($cleanTitle) === '') {
            $cleanTitle = 'স্পেশাল অফার ল্যান্ডিং পেজ';
        }

        $hasCheckoutInSections = (
            stripos($trimmedSections, 'checkout_section.php') !== false ||
            stripos($trimmedSections, 'baby_katha_render_landing_checkout') !== false ||
            stripos($trimmedSections, 'landing_checkout_helper.php') !== false
        );

        $checkoutBlock = '';
        if (!$hasCheckoutInSections) {
            $checkoutBlock = <<<'CHECKOUT'

<!-- section:start -->
<section id="checkout" class="scroll-mt-6">
<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
baby_katha_render_landing_checkout(__FILE__);
?>
</section>
<!-- section:end -->
CHECKOUT;
        }

        require_once __DIR__ . '/landing_template_builder.php';
        return lander_render_full_template($cleanTitle, $trimmedSections, $checkoutBlock);
    }
}

if (!function_exists('lander_ensure_checkout_before_body_end')) {
    /**
     * Ensure auto checkout helper is attached before </body> if no checkout exists yet.
     */
    function lander_ensure_checkout_before_body_end(string $htmlDocument): string
    {
        require_once __DIR__ . '/landing_template_builder.php';
        return lander_ensure_checkout_snippet($htmlDocument);
    }
}
