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

        // Round 3 (mistyrani host only): cut render-blocking head assets.
        // 1) FontAwesome all.min.css (~100KB, cdnjs) -> inline subset with
        //    only the 24 glyphs this page + checkout + checkout JS use.
        //    Same cdnjs 6.5.2 webfonts, font-display:swap, fixed 1.25em box
        //    so icons reserve space before the font arrives (no CLS).
        $faSubsetCss = <<<'CSS'
@font-face{font-family:"Font Awesome 6 Free";font-style:normal;font-weight:900;font-display:swap;src:url(https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/webfonts/fa-solid-900.woff2) format("woff2")}
@font-face{font-family:"Font Awesome 6 Brands";font-style:normal;font-weight:400;font-display:swap;src:url(https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/webfonts/fa-brands-400.woff2) format("woff2")}
.fa-solid,.fa-brands{-moz-osx-font-smoothing:grayscale;-webkit-font-smoothing:antialiased;display:inline-block;font-style:normal;font-variant:normal;line-height:1;text-rendering:auto;width:1.25em;text-align:center}
.fa-solid{font-family:"Font Awesome 6 Free";font-weight:900}
.fa-brands{font-family:"Font Awesome 6 Brands";font-weight:400}
.fa-spin{animation:fa-spin 2s linear infinite}
@keyframes fa-spin{to{transform:rotate(1turn)}}
.fa-bag-shopping:before{content:"\f290"}.fa-bolt:before{content:"\f0e7"}
.fa-check:before{content:"\f00c"}.fa-circle-check:before{content:"\f058"}
.fa-circle-nodes:before{content:"\e4e2"}.fa-clipboard:before{content:"\f328"}
.fa-copy:before{content:"\f0c5"}.fa-gift:before{content:"\f06b"}
.fa-hand-holding-dollar:before{content:"\f4c0"}.fa-headset:before{content:"\f590"}
.fa-location-dot:before{content:"\f3c5"}.fa-lock:before{content:"\f023"}
.fa-magnifying-glass-plus:before{content:"\f00e"}.fa-phone:before{content:"\f095"}
.fa-phone-volume:before{content:"\f2a0"}.fa-plus:before{content:"\2b"}
.fa-rotate-left:before{content:"\f2ea"}.fa-shield-halved:before{content:"\f3ed"}
.fa-shield-heart:before{content:"\e574"}.fa-spinner:before{content:"\f110"}
.fa-truck:before{content:"\f0d1"}.fa-truck-fast:before{content:"\f48b"}
.fa-whatsapp:before{content:"\f232"}.fa-xmark:before{content:"\f00d"}
CSS;
        $html = (string)preg_replace_callback(
            '#<link\b[^>]*href=["\']https://cdnjs\.cloudflare\.com/ajax/libs/font-awesome/6\.5\.2/css/all\.min\.css["\'][^>]*>#i',
            static fn(): string => '<style>' . $faSubsetCss . '</style>',
            $html,
            1
        );
        // 2) Anek Bangla is loaded but .font-anek is used nowhere on this
        //    page (hero/benefits/checkout); Hind 800 does not exist either
        //    (Google silently drops it, extrabold already renders as 700).
        $html = (string)preg_replace(
            '#family=Hind\+Siliguri:wght@400;500;600;700;800(?:&|&amp;)family=Anek\+Bangla:wght@600;700;800#',
            'family=Hind+Siliguri:wght@400;500;600;700',
            $html,
            1
        );
        // 3) touch_ripple.css (1,085B, cosmetic, JS-driven) sits in <body>
        //    and blocks rendering of everything after it; load it async.
        $html = (string)preg_replace_callback(
            '#<link\b[^>]*touch_ripple\.css[^>]*>#i',
            static function (array $match): string {
                $tag = $match[0];
                if (preg_match('#\bmedia\s*=#i', $tag)) {
                    return $tag;
                }
                return (string)preg_replace('#\s*/?>$#', ' media="print" onload="this.media=\'all\'">', $tag);
            },
            $html,
            1
        );

        $heroSrc = null;
        $heroSrcset = null;
        $seenContentImage = false;

        $html = (string)preg_replace_callback(
            '#<img\b[^>]*>#i',
            static function (array $match) use ($knownSizes, &$heroSrc, &$heroSrcset, &$seenContentImage): string {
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
                // Round 4: hero renders max-w-md (448px) inside px-4 + card p-3,
                // so mobile width is 100vw-56px (~356 CSS px); with a 640w
                // candidate the browser no longer jumps to 768w. The same
                // sizes string is reused in the preload below.
                $variantSrcset = misty_img_srcset($src, $isHero ? [480, 640, 768] : [320, 480, 768]);
                if ($variantSrcset !== '' && !preg_match('#\bsrcset\s*=#i', $tag)) {
                    $newSrc = misty_img_url($src, $isHero ? 768 : 480);
                    $tag = (string)preg_replace('#\bsrc\s*=\s*([\"\'])(.*?)\1#i',
                        'src="' . htmlspecialchars($newSrc, ENT_QUOTES, 'UTF-8') . '" srcset="'
                        . htmlspecialchars($variantSrcset, ENT_QUOTES, 'UTF-8')
                        . '" sizes="' . ($isHero ? '(max-width: 639px) calc(100vw - 56px), 488px' : '(max-width: 767px) 100vw, 560px') . '"', $tag, 1);
                    if ($isHero) {
                        $heroSrc = htmlspecialchars($newSrc, ENT_QUOTES, 'UTF-8');
                        $heroSrcset = htmlspecialchars($variantSrcset, ENT_QUOTES, 'UTF-8');
                    }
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
                if ($isHero) {
                    // LCP image: decode synchronously so paint is not
                    // deferred behind an async decode (round 4).
                    $tag = preg_match('#\bdecoding\s*=#i', $tag)
                        ? (string)preg_replace('#\bdecoding\s*=\s*(["\'])async\1#i', 'decoding="sync"', $tag)
                        : $tag;
                    if (!preg_match('#\bdecoding\s*=#i', $tag)) {
                        $add .= ' decoding="sync"';
                    }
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
            // Round 3: preconnects + hero preload go right after the
            // viewport meta (before tracking/CSS) so the preload scanner
            // finds them first; imagesrcset makes the preload pick the
            // same candidate as the hero <img> instead of always 768w.
            $preload = '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>'
                . '<link rel="preconnect" href="https://fonts.googleapis.com">'
                . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                . '<link rel="preconnect" href="https://connect.facebook.net" crossorigin>'
                . '<link rel="preconnect" href="https://www.googletagmanager.com">'
                . '<link rel="preload" as="image" href="' . $heroSrc . '" fetchpriority="high"'
                . ($heroSrcset !== null && $heroSrcset !== ''
                    ? ' imagesrcset="' . $heroSrcset . '" imagesizes="(max-width: 639px) calc(100vw - 56px), 488px"'
                    : '')
                . '>';
            $inserted = 0;
            $html = (string)preg_replace_callback(
                '#(<meta\b[^>]*name=["\']viewport["\'][^>]*>)#i',
                static fn(array $match): string => $match[1] . $preload,
                $html,
                1,
                $inserted
            );
            if ($inserted === 0) {
                $html = (string)preg_replace_callback(
                    '#</head>#i',
                    static fn(): string => $preload . '</head>',
                    $html,
                    1
                );
            }
        }

        return $html;
    });
}

require __DIR__ . '/misty-button-diaper.php';
