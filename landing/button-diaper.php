<?php
declare(strict_types=1);

/**
 * Universal Route Alias for Misty Rani Button Diaper
 * Allows https://mistyrani.store/button-diaper and https://mistyrani.store/button-diaper.php
 *
 * CLS fix (tenant 2 / mistyrani.store host only): the real page lives in
 * misty-button-diaper.php + diaper components, whose hero/gallery <img> tags
 * have no width/height, so the layout shifts as images load. On the
 * mistyrani.store host we buffer the rendered HTML and add dimensions,
 * lazy loading (except the hero) and a hero preload. Any other host gets
 * the page byte-for-byte as before.
 */

$mistyButtonDiaperHost = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);

if (in_array($mistyButtonDiaperHost, ['mistyrani.store', 'www.mistyrani.store'], true)) {
    // Head already loads FontAwesome + Hind Siliguri; stop checkout_section duplicating them.
    $GLOBALS['kb_head_has_fa_and_hind'] = true;
    require_once __DIR__ . '/../includes/helpers/misty_image_helper.php';
    ob_start(static function (string $html): string {
        if (!str_contains($html, '<html') || !str_contains($html, '<img')) {
            return $html;
        }

        // Intrinsic sizes of the known button-diaper images (repo assets).
        $knownSizes = [
            'button_diaper_yellow_hero.jpg' => [674, 900],
            'button_diaper_collage_8in1.jpg' => [674, 900],
            'button_diaper_penguin_cartoon.jpg' => [674, 900],
            'button_diaper_marble_blue.jpg' => [674, 900],
            'button_diaper_orange_polka.jpg' => [674, 900],
            'button_diaper_deep_teal.jpg' => [674, 900],
            'button_diaper_pocket_insert_demo.jpg' => [900, 900],
            'bundle_3diapers_6pads.jpg' => [900, 900],
            'bundle_4diapers_8pads.jpg' => [900, 900],
            'bundle_5diapers_10pads.jpg' => [900, 900],
            'bundle_6diapers_12pads.jpg' => [900, 900],
        ];

        $heroSrc = null;
        $seenContentImage = false;

        $html = (string)preg_replace_callback(
            '#<img\b[^>]*>#i',
            static function (array $match) use ($knownSizes, &$heroSrc, &$seenContentImage): string {
                $tag = $match[0];
                if (!preg_match('#\bsrc\s*=\s*(["\'])(.*?)\1#i', $tag, $srcMatch)) {
                    return $tag;
                }
                $src = trim(html_entity_decode($srcMatch[2], ENT_QUOTES, 'UTF-8'));
                // Skip empty, inline, icon and tracking-pixel images.
                if ($src === '' || str_starts_with($src, 'data:')
                    || preg_match('#\.(?:svg)(?:\?|$)#i', $src)
                    || str_contains($src, 'facebook.com/tr')
                    || preg_match('#\bwidth\s*=\s*(["\'])1\1#i', $tag)) {
                    return $tag;
                }
                $class = preg_match('#\bclass\s*=\s*(["\'])(.*?)\1#i', $tag, $classMatch) ? $classMatch[2] : '';
                if (preg_match('#\b(?:icon|logo|avatar)\b#i', $class)) {
                    return $tag;
                }

                $isHero = !$seenContentImage;
                $seenContentImage = true;
                if ($isHero) {
                    $heroSrc = $srcMatch[2];
                }

                // Round 2: resized WebP variants for allowlisted local images.
                $variantSrcset = misty_img_srcset($src, $isHero ? [480, 768] : [320, 480, 768]);
                if ($variantSrcset !== '' && !preg_match('#\bsrcset\s*=#i', $tag)) {
                    $newSrc = misty_img_url($src, $isHero ? 768 : 480);
                    $tag = (string)preg_replace('#\bsrc\s*=\s*([\"\'])(.*?)\1#i',
                        'src="' . htmlspecialchars($newSrc, ENT_QUOTES, 'UTF-8') . '" srcset="'
                        . htmlspecialchars($variantSrcset, ENT_QUOTES, 'UTF-8')
                        . '" sizes="(max-width: 767px) 100vw, 560px"', $tag, 1);
                    if ($isHero) $heroSrc = htmlspecialchars($newSrc, ENT_QUOTES, 'UTF-8');
                }

                $add = '';
                $file = strtolower(basename((string)parse_url($src, PHP_URL_PATH)));
                $hasWidth = (bool)preg_match('#\bwidth\s*=#i', $tag);
                $hasHeight = (bool)preg_match('#\bheight\s*=#i', $tag);
                if (!$hasWidth && !$hasHeight) {
                    if (isset($knownSizes[$file])) {
                        $add .= ' width="' . $knownSizes[$file][0] . '" height="' . $knownSizes[$file][1] . '"';
                    } elseif (preg_match('#\bh-(?:full|\d+)\b#', $class)) {
                        // Fixed-height container already reserves the space;
                        // square attrs only stop the pre-load collapse.
                        $add .= ' width="800" height="800"';
                    }
                }
                if (!preg_match('#\bloading\s*=#i', $tag)) {
                    $add .= $isHero ? ' loading="eager"' : ' loading="lazy"';
                } elseif (!$isHero) {
                    $tag = (string)preg_replace('#\bloading\s*=\s*(["\'])eager\1#i', 'loading="lazy"', $tag);
                } else {
                    $tag = (string)preg_replace('#\bloading\s*=\s*(["\'])lazy\1#i', 'loading="eager"', $tag);
                }
                if ($isHero && !preg_match('#\bfetchpriority\s*=#i', $tag)) {
                    $add .= ' fetchpriority="high"';
                }
                if (!$isHero && !preg_match('#\bdecoding\s*=#i', $tag)) {
                    $add .= ' decoding="async"';
                }
                if ($add === '') {
                    return $tag;
                }
                return str_ends_with($tag, '/>')
                    ? substr($tag, 0, -2) . $add . '/>'
                    : substr($tag, 0, -1) . $add . '>';
            },
            $html
        );

        if ($heroSrc !== null && $heroSrc !== ''
            && !preg_match('#<link[^>]+rel=["\']preload["\'][^>]+as=["\']image["\']#i', $html)) {
            $preload = '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>'
                . '<link rel="preconnect" href="https://connect.facebook.net" crossorigin>'
                . '<link rel="preconnect" href="https://www.googletagmanager.com">'
                . '<link rel="preload" as="image" href="' . $heroSrc . '" fetchpriority="high">';
            $html = (string)preg_replace('#</head>#i', $preload . '</head>', $html, 1);
        }

        return $html;
    });
}

require __DIR__ . '/misty-button-diaper.php';
