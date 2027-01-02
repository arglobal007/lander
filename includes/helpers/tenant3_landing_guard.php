<?php
declare(strict_types=1);

/**
 * Tenant 3 (JS Kids Mart / jskidsmart.com) landing isolation guard.
 *
 * Single source of truth for the 29 tenant-3 landing filenames (explicit
 * allowlist, no prefix matching) plus host checks shared by the router,
 * checkout, tracking, assignment and order-processing code.
 *
 * Rules enforced here:
 * - Tenant-3 landing pages only serve on jskidsmart.com.
 * - On bebshabd.com, GET/HEAD 301-redirects to the same file on
 *   jskidsmart.com (query string preserved); every other host/method 404s.
 * - ?preview= / ?token= never bypass isolation for these filenames, and a
 *   missing landing_pages DB row does not make the file servable elsewhere.
 */

if (!function_exists('tenant3_landing_filenames')) {
    /**
     * @return string[] Canonical (on-disk case) tenant-3 landing filenames.
     */
    function tenant3_landing_filenames(): array
    {
        return [
            'Doble-Side-Pellow-update-2.php',
            'Doble-Side-Pellow-update.php',
            'NAKSHI-KATHA-1500-COMBO.php',
            'SUKDEB-690-PELLO-copy.php',
            'SUKDEB-690-PELLO.php',
            'ariyan-Doble-Side-Pellow-update-copy.php',
            'ariyan-NAKSHI-KATHA-1500-COMBO.php',
            'ariyan-balis-690-update-colour-copy.php',
            'ariyan-sukdeb-10pcs-katha-1500.php',
            'ariyan-sukdeb-1600-combo-offer.php',
            'balis-690-update-colour-2.php',
            'balis-690-update-colour.php',
            'jskidsmart-double-leakage-diaper.php',
            'jskidsmart-pant-diaper.php',
            'sukdeb update colour 690.php',
            'sukdeb-10pcs-katha-1500.php',
            'sukdeb-1500-big-offer.php',
            'sukdeb-1600-combo-offer.php',
            'sukdeb-1600-newww.php',
            'sukdeb-baby-blanket-650.php',
            'sukdeb-button-diaper.php',
            'sukdeb-new 1600-katha.php',
            'sukdeb-new-1600-katha.php',
            'sukdeb-new-1600-katha2.php',
            'sukdeb-new-999-katha-copy.php',
            'sukdeb-new-999-katha.php',
            'sukdeb-new-pellow-890-2.php',
            'sukdeb-new-pellow-890.php',
            'sukdeb-waffle-katha-1100.php',
        ];
    }
}

if (!function_exists('tenant3_canonical_landing_filename')) {
    /**
     * Canonical allowlist filename for a candidate name, or null when the
     * candidate is not a tenant-3 landing page. Case-insensitive because
     * the router resolves slugs case-insensitively.
     */
    function tenant3_canonical_landing_filename(?string $filename): ?string
    {
        $candidate = strtolower(basename(trim((string)$filename)));
        if ($candidate === '') {
            return null;
        }
        foreach (tenant3_landing_filenames() as $allowed) {
            if (strtolower($allowed) === $candidate) {
                return $allowed;
            }
        }
        return null;
    }
}

if (!function_exists('is_tenant3_landing_filename')) {
    function is_tenant3_landing_filename(?string $filename): bool
    {
        return tenant3_canonical_landing_filename($filename) !== null;
    }
}

if (!function_exists('tenant3_current_host')) {
    function tenant3_current_host(): string
    {
        $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
        // Strip any :port suffix (hosts here are plain DNS names).
        $colon = strpos($host, ':');
        if ($colon !== false) {
            $host = substr($host, 0, $colon);
        }
        return $host;
    }
}

if (!function_exists('is_jskidsmart_host')) {
    function is_jskidsmart_host(?string $host = null): bool
    {
        $host = strtolower(trim((string)($host ?? tenant3_current_host())));
        return in_array($host, ['jskidsmart.com', 'www.jskidsmart.com'], true);
    }
}

if (!function_exists('is_bebshabd_host')) {
    function is_bebshabd_host(?string $host = null): bool
    {
        $host = strtolower(trim((string)($host ?? tenant3_current_host())));
        return in_array($host, ['bebshabd.com', 'www.bebshabd.com'], true);
    }
}

if (!function_exists('tenant3_support_phones')) {
    /**
     * @return string[] Both JS Kids Mart numbers that stay published.
     */
    function tenant3_support_phones(): array
    {
        return ['01344054883', '01341004204'];
    }
}

if (!function_exists('tenant3_checkout_unavailable_html')) {
    /**
     * Fail-closed checkout notice for tenant-3 pages whose checkout profile
     * or products could not be verified as tenant 3.
     */
    function tenant3_checkout_unavailable_html(): string
    {
        [$primary, $secondary] = tenant3_support_phones();
        return '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">'
            . 'দুঃখিত, এই মুহূর্তে অনলাইনে অর্ডার করা যাচ্ছে না। অর্ডার করতে কল করুন: '
            . '<a href="tel:' . $primary . '">' . $primary . '</a> অথবা '
            . '<a href="tel:' . $secondary . '">' . $secondary . '</a>'
            . '</div>';
    }
}

if (!function_exists('tenant3_product_is_dlg_button_pack')) {
    /**
     * JS Kids Mart DLG / button diaper packs (diaper + pads bundle).
     * User decision 2027-01-01: these are no longer free delivery —
     * Dhaka 60 / outside 110 everywhere (landing, shop, cart).
     */
    function tenant3_product_is_dlg_button_pack(?string $name): bool
    {
        $name = (string)$name;
        if (!str_contains($name, 'প্যাড') || str_contains($name, 'প্যান্ট')) {
            return false;
        }
        return str_contains($name, 'বাটন')
            || str_contains($name, 'ডাবল লিকেজ')
            || preg_match('/\+\s*[০-৯0-9]+\s*(?:টা\s*)?প্যাড/u', $name) === 1;
    }
}

if (!function_exists('tenant3_product_name_is_free_delivery')) {
    function tenant3_product_name_is_free_delivery(?string $name): bool
    {
        $name = (string)$name;
        // DLG/button packs charge 60/110 even if an old DB name still
        // carries the "(ফ্রি ডেলিভারি)" suffix.
        if (tenant3_product_is_dlg_button_pack($name)) {
            return false;
        }
        return str_contains($name, 'ফ্রি ডেলিভারি')
            || stripos($name, 'free delivery') !== false;
    }
}

if (!function_exists('tenant3_landing_guard_enforce')) {
    /**
     * Enforce tenant-3 landing isolation for a resolved filename.
     *
     * Returns false when the filename is not a tenant-3 landing page
     * (caller continues with its normal behaviour for other tenants) and
     * true when it is one and the request is on jskidsmart.com. Otherwise
     * it redirects (bebshabd.com GET/HEAD) or 404s and exits.
     */
    function tenant3_landing_guard_enforce(?string $filename): bool
    {
        $canonical = tenant3_canonical_landing_filename($filename);
        if ($canonical === null) {
            return false;
        }

        if (is_jskidsmart_host()) {
            return true;
        }

        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (is_bebshabd_host() && in_array($method, ['GET', 'HEAD'], true)) {
            // Preserve the query string (UTM etc.) minus router-internal
            // slug/page parameters, byte-for-byte where possible.
            $rawQuery = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
            $keptPairs = [];
            if ($rawQuery !== '') {
                foreach (explode('&', $rawQuery) as $pair) {
                    if ($pair === '') {
                        continue;
                    }
                    $key = strtolower(urldecode(explode('=', $pair, 2)[0]));
                    if ($key === 'slug' || $key === 'page') {
                        continue;
                    }
                    $keptPairs[] = $pair;
                }
            }
            $target = 'https://jskidsmart.com/landing/' . rawurlencode($canonical);
            if ($keptPairs !== []) {
                $target .= '?' . implode('&', $keptPairs);
            }
            header('Location: ' . $target, true, 301);
            exit;
        }

        // Any other host, and any non-GET/HEAD request off jskidsmart.com
        // (including POST order submissions): fail closed. Preview/token
        // parameters deliberately do not bypass this.
        http_response_code(404);
        $custom404 = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH . '/404.php' : '';
        if ($custom404 !== '' && is_file($custom404)) {
            require $custom404;
        } else {
            echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>404</title></head><body style="text-align:center;padding:50px;font-family:sans-serif;"><h1>৪০৪ - পেজটি পাওয়া যায়নি</h1><p><a href="/" style="color:#047857;font-weight:bold;">হোমপেজে ফিরে যান</a></p></body></html>';
        }
        exit;
    }
}
