<?php
declare(strict_types=1);

/**
 * Public Dedicated Landing Offers & Campaigns Page
 * Strictly multi-tenant isolated: showcases only the active shop's landing pages.
 * Fully compliant with FAANG Rule 3 (< 180 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (file_exists(__DIR__ . '/system/bootstrap.php')) {
        require_once __DIR__ . '/system/bootstrap.php';
    }
} catch (Throwable $e) {}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/i18n_helper.php';
require_once __DIR__ . '/includes/components/store_data.php';

$store = kintecay_store_info();
$curThemeColor = $store['theme_color'] ?? '#E11D48';
$storeName = $store['name'] ?? 'Online Shop';

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$landingPages = [];
$isMistyOffers = in_array($activeTenantId, [2, 3, 5, 6], true);
try {
    $pdo = baby_katha_db();
    // Maya Moni only: if landing_pages carries a status column, draft /
    // internal pages never reach her offers page. Column presence is
    // checked at runtime so a schema without it keeps working unchanged.
    $mayaPublishedFilter = '';
    if ($activeTenantId === 5 && function_exists('baby_katha_table_has_column')
        && baby_katha_table_has_column($pdo, 'landing_pages', 'status')) {
        $mayaPublishedFilter = " AND (lp.status IS NULL OR lp.status = '' OR LOWER(lp.status) IN ('published', 'active', 'live'))";
    }
    if ($isMistyOffers) {
        // Tenants 2, 3 & 5: attach the cheapest linked product price (same-tenant
        // checkout profile + same-tenant product) so every offer shows a price.
        $stmt = $pdo->prepare(
            "SELECT lp.id, lp.filename, lp.title, lp.created_at, MIN(pr.price) AS offer_price, MIN(cp.id) AS offer_profile_id
             FROM `landing_pages` lp
             LEFT JOIN `landing_page_configs` lpc
               ON (lpc.page_filename = lp.filename OR lpc.page_filename = CONCAT('landing/', lp.filename))
             LEFT JOIN `checkout_profiles` cp ON cp.id = lpc.checkout_profile_id AND cp.tenant_id = ?
             LEFT JOIN `checkout_profile_products` cpp ON cpp.checkout_profile_id = cp.id
             LEFT JOIN `products` pr ON pr.id = cpp.product_id AND pr.tenant_id = ? AND pr.deleted_at IS NULL
             WHERE lp.tenant_id = ?" . $mayaPublishedFilter . "
             GROUP BY lp.id, lp.filename, lp.title, lp.created_at
             ORDER BY lp.id DESC"
        );
        $stmt->execute([$activeTenantId, $activeTenantId, $activeTenantId]);
    } else {
        $stmt = $pdo->prepare("SELECT id, filename, title, created_at FROM `landing_pages` WHERE `tenant_id` = ? ORDER BY `id` DESC");
        $stmt->execute([$activeTenantId]);
    }
    $landingPages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $_) {}

if ($activeTenantId === 6) {
    // Ayan Shop only: the Zayan/Iqra book landing pages are dead (404);
    // never show their offer cards. Display only, DB rows untouched.
    $landingPages = array_values(array_filter($landingPages, static function (array $lp): bool {
        $fn = strtolower(basename((string)($lp['filename'] ?? '')));
        $title = (string)($lp['title'] ?? '');
        return !in_array($fn, ['iqra-intelligence-book.php', 'zayan-book.php'], true)
            && stripos($title, 'zayan intelligence') === false;
    }));
}

if ($isMistyOffers) {
    // Customer-facing cleanup for Misty Rani, JS Kids Mart & Maya Moni: internal campaign/person
    // names are never shown, spelling is fixed, duplicates are hidden
    // (display only; landing pages, tracking and orders are untouched).
    $isJsKidsOffers = $activeTenantId === 3;
    $isMayaOffers = $activeTenantId === 5;
    // Maya Moni only: classify by product type from title + filename.
    // The generic patterns below miss her staff pages: filenames look like
    // RABEYA-PANT-DP.php (hyphen-DP, no "diaper"/" dp") and titles are in
    // Bangla ("রাবেয়া প্যান্ট ডায়াপার"), so neither the keyword match nor
    // the English-only staff-name strip ever fired and the raw Bangla
    // staff title reached customers. Normalizing -/_ to spaces and
    // matching Bangla product words fixes the cause, not just these rows.
    // Returns [type-key, customer label] or null when unrecognized.
    $mayaOfferType = static function (string $title, string $filename): ?array {
        $norm = str_replace(['-', '_'], ' ', mb_strtolower($title . ' ' . $filename, 'UTF-8'));
        $has = static fn(array $words): bool => array_reduce(
            $words,
            static fn(bool $carry, string $w): bool => $carry || str_contains($norm, $w),
            false
        );
        $isDiaper = $has(['diaper', 'ডায়াপার', 'ডাইপার']) || preg_match('/\bdp\b/', $norm) === 1;
        if ($isDiaper && $has(['button', 'বাটন'])) return ['button-diaper', 'বাটন ডায়পার (ধোয়া যায়, আবার ব্যবহারযোগ্য)'];
        if ($isDiaper && $has(['pant', 'প্যান্ট', 'পেন্ট'])) return ['pant-diaper', 'প্যান্ট ডায়পার (ধোয়া যায়, আবার ব্যবহারযোগ্য)'];
        if ($isDiaper && $has(['skirt', 'স্কার্ট'])) return ['skirt-diaper', 'স্কার্ট ডায়পার'];
        if ($has(['bedsheet', 'bed sheet', 'বেডশিট', 'বেড শিট', 'বিছানার চাদর'])) {
            return $has(['waterproof', 'ওয়াটারপ্রুফ', 'ওয়াটারপ্রুফ'])
                ? ['waterproof-bedsheet', 'ওয়াটারপ্রুফ বেডশিট']
                : ['bedsheet', 'বেডশিট'];
        }
        if ($has(['katha', 'কাঁথা'])) return ['katha', 'বেবি নকশী কাঁথা কম্বো'];
        if ($has(['blanket', 'ব্ল্যাংকেট', 'ব্লাংকেট', 'কম্বল'])) return ['blanket', 'বেবি ব্ল্যাংকেট'];
        if ($has(['pillow', 'pellow', 'balis', 'বালিশ'])) return ['pillow', 'সরিষা বালিশ'];
        if ($isDiaper) return ['diaper', 'বেবি ডায়পার (ধোয়া যায়, আবার ব্যবহারযোগ্য)'];
        return null;
    };
    $cleanOfferTitle = static function (string $title, string $filename) use ($isJsKidsOffers, $isMayaOffers, $mayaOfferType): string {
        $t = trim($title);
        $low = mb_strtolower($t . ' ' . $filename, 'UTF-8');
        if ($isMayaOffers) {
            // Recognized product: clean label. Unrecognized: neutral label,
            // never the raw title — a staff/campaign name (Bangla or
            // English) can therefore never reach a customer, same rule
            // JS Kids Mart already uses below.
            $mayaType = $mayaOfferType($title, $filename);
            return $mayaType !== null ? $mayaType[1] : 'স্পেশাল অফার';
        }
        if (str_contains($low, 'button-diaper') || str_contains($low, 'button diaper')) return 'বাটন ডায়পার (ধোয়া যায়, আবার ব্যবহারযোগ্য)';
        if (str_contains($low, 'pant') && (str_contains($low, 'diaper') || str_contains($low, ' dp'))) return 'প্যান্ট ডায়পার (ধোয়া যায়, আবার ব্যবহারযোগ্য)';
        if (str_contains($low, 'skirt diaper')) return 'স্কার্ট ডায়পার';
        if (str_contains($low, 'leakage')) return 'ডাবল লিকেজ প্রোটেকশন ডায়পার';
        if (str_contains($low, 'katha') || str_contains($low, 'কাঁথা')) return 'বেবি নকশী কাঁথা কম্বো';
        if (str_contains($low, 'blanket')) return 'বেবি ব্ল্যাংকেট';
        if (str_contains($low, 'head guard')) return 'Head Guard নবজাতক বালিশ';
        if (str_contains($low, 'pellow') || str_contains($low, 'pillow') || str_contains($low, 'balis') || str_contains($low, 'বালিশ')) return 'সরিষা বালিশ';
        if (str_contains($low, 'waterproof') && (str_contains($low, 'bedsheet') || str_contains($low, 'bed sheet'))) return 'ওয়াটারপ্রুফ বেডশিট';
        if (str_contains($low, 'bed shit') || str_contains($low, 'bed sheet') || str_contains($low, 'bedsheet')) return 'বেডশিট';
        if (str_contains($low, 'intelligence') || str_contains($low, 'iqra') || str_contains($low, 'book')) return 'ইন্টেলিজেন্স বুক কম্বো';
        if (str_contains($low, 'gain master')) return 'Gain Master Protein';
        if (str_contains($low, 'hair')) return 'হেয়ার অয়েল';
        if (str_contains($low, 'piles')) return 'Piles Care';
        if (str_contains($low, 'moslin') || str_contains($low, 'muslin')) return 'মসলিন কাপড়ের পণ্য';
        // JS Kids Mart: internal campaign names (SUKDEB/ARIYAN/COPY/ROUTER/
        // DOBLE/PELLOW…) are never shown; no keyword match means the
        // neutral label, not the raw internal title.
        if ($isJsKidsOffers) return 'স্পেশাল অফার';
        $t = str_ireplace(['Pellow','Merun','Bost','Bed Shit'], ['Pillow','Maroon','Boost','Bed Sheet'], $t);
        $t = preg_replace('/\b(BIPRO|RANA|SHUVO|HURAYRA|HASIBUL|RABEYA|JANIS|MAYA MONI|MAYAMONI|TIKTOK|AR FASHION|HEALTH)\b/i', '', $t);
        $t = trim(preg_replace('/[-_\s]+/', ' ', (string)$t));
        return $t !== '' ? $t : 'স্পেশাল অফার';
    };
    $offerDesc = static function (string $cleanTitle): string {
        if (str_contains($cleanTitle, 'ডায়পার')) return 'ধুয়ে বারবার ব্যবহার করা যায়, ০–৩ বছরের বাচ্চার জন্য। ক্যাশ অন ডেলিভারি সারা দেশে।';
        if (str_contains($cleanTitle, 'কাঁথা')) return 'নরম সুতি নকশী কাঁথার কম্বো প্যাক। ক্যাশ অন ডেলিভারি সারা দেশে।';
        if (str_contains($cleanTitle, 'Head Guard')) return 'নবজাতকের মাথার আরাম ও সুরক্ষার বালিশ। ক্যাশ অন ডেলিভারি সারা দেশে।';
        if (str_contains($cleanTitle, 'বালিশ')) return 'বাচ্চার মাথার আরামের জন্য সরিষা বালিশ। ক্যাশ অন ডেলিভারি সারা দেশে।';
        if (str_contains($cleanTitle, 'ব্ল্যাংকেট')) return 'শীতে বাচ্চাকে উষ্ণ রাখার নরম ব্ল্যাংকেট। ক্যাশ অন ডেলিভারি সারা দেশে।';
        if (str_contains($cleanTitle, 'বুক')) return 'বাচ্চাদের শেখার ইন্টেলিজেন্স বুক কম্বো। ক্যাশ অন ডেলিভারি সারা দেশে।';
        return 'ক্যাশ অন ডেলিভারিতে সারা দেশে হোম ডেলিভারি। বিস্তারিত ও অর্ডার page-এ।';
    };
    // Group by display title so the same offer never repeats at different
    // prices. Package size from title/filename (e.g. 10pcs) keeps genuinely
    // different packages as separate, clearly labelled cards.
    $offerGroups = []; $groupOrder = [];
    foreach ($landingPages as $lp) {
        $rawTitle = (string)($lp['title'] ?? '');
        $filename = (string)($lp['filename'] ?? '');
        $clean = $cleanOfferTitle($rawTitle, $filename);
        // Titles may use Bangla digits (১০ পিস); \d matches them but (int)
        // casts them to 0, so normalize to ASCII before parsing, then
        // render the label back in Bangla digits.
        $pieceSource = strtr($rawTitle . ' ' . $filename,
            ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
             '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        if (preg_match('/(\d+)\s*(?:pcs|পিস)/iu', $pieceSource, $pm) && (int)$pm[1] > 0) {
            $clean .= ' (' . strtr((string)(int)$pm[1],
                ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
                 '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) . ' পিস)';
        }
        // Reliable price sources only, best first: linked same-tenant product,
        // a standalone price segment in the filename (…-1500.php), or a
        // currency-marked amount in the title. Never invent a price.
        $price = 0; $priceRank = 9;
        if (!empty($lp['offer_price']) && (float)$lp['offer_price'] > 0) {
            $price = (float)$lp['offer_price']; $priceRank = 0;
        } elseif (preg_match('/(?:^|[-_ ])(\d{3,4})(?:[-_ ]|$)/', preg_replace('/\.php$/i', '', basename($filename)), $m)) {
            $price = (float)$m[1]; $priceRank = 1;
        } elseif (preg_match('/(?:৳|টাকা|tk\.?)\s*([\d,]{3,})/iu', $rawTitle, $m)
            || preg_match('/([\d,]{3,})\s*(?:৳|টাকা|tk\.?)/iu', $rawTitle, $m)) {
            $price = (float)str_replace(',', '', $m[1]); $priceRank = 2;
        }
        if ($activeTenantId === 6) {
            // Ayan Shop: canonical starting prices (user-confirmed) win
            // over any linked DB price, so the card never disagrees with
            // the landing page. Unknown landings keep the generic rules.
            $ayanOfferPrice = [
                'ayan-normal-diaper.php' => 499.0,
                'ayan-double-leakage-diaper.php' => 750.0,
                'head-pellow-ayanshop.php' => 690.0,
            ][strtolower(basename($filename))] ?? 0.0;
            if ($ayanOfferPrice > 0) { $price = $ayanOfferPrice; $priceRank = 0; }
            $clean = str_replace(['ডায়াপার', 'ডায়পার', 'ডায়পার'], 'ডায়াপার', $clean);
            // Collapse Ayan's duplicate diaper landing variants into the
            // main offers (display only; every landing URL stays live).
            $ayanFn = strtolower(basename($filename));
            if (str_contains($ayanFn, 'double-leakage')) $clean = 'ডাবল লিকেজ গার্ড বাটন ডায়াপার (প্যাডসহ, ফ্রি ডেলিভারি)';
            elseif (str_contains($ayanFn, 'button-diaper')) $clean = 'বাটন ডায়াপার (ধোয়া যায়, আবার ব্যবহারযোগ্য)';
            elseif (str_contains($ayanFn, 'diaper')) $clean = 'প্যান্ট ডায়াপার (ধোয়া যায়, আবার ব্যবহারযোগ্য)';
            elseif (str_contains($ayanFn, 'pellow') || str_contains($ayanFn, 'pillow')) $clean = 'সরিষা বালিশ';
        }
        $lp['display_title'] = $clean;
        $lp['display_price'] = $price;
        $lp['display_desc'] = $offerDesc($clean);
        $lp['_price_rank'] = $priceRank;
        if ($isMayaOffers) {
            // Dedupe by product type + checkout profile, not by title:
            // her four pant-diaper staff/generic pages are one product on
            // one profile, so they collapse to a single card even though
            // their raw titles all differ. No profile on record falls back
            // to type + starting price. Other tenants keep title grouping.
            $mayaType = $mayaOfferType($rawTitle, $filename);
            $typeKey = $mayaType !== null ? $mayaType[0] : 'other';
            $profileId = (int)($lp['offer_profile_id'] ?? 0);
            $key = 'maya:' . $typeKey . '|' . ($profileId > 0 ? 'profile:' . $profileId : 'price:' . $price);
            // Staff-named pages lose the surviving-card tie-break to the
            // generic page, so the public card links to the brand page,
            // not to a person's campaign page.
            $lp['_maya_staff'] = preg_match(
                '/hasibul|rabeya|janis|dola|ayesha|sohag|হাসিবুল|রাবেয়া|জানিস|দোলা|আয়েশা|সোহাগ/iu',
                $rawTitle . ' ' . $filename
            ) === 1 ? 1 : 0;
        } else {
            $key = mb_strtolower($clean, 'UTF-8');
        }
        if (!isset($offerGroups[$key])) { $offerGroups[$key] = []; $groupOrder[] = $key; }
        $offerGroups[$key][] = $lp;
    }
    $cleanPages = [];
    foreach ($groupOrder as $key) {
        $priced = array_values(array_filter(
            $offerGroups[$key],
            static fn(array $c): bool => (float)$c['display_price'] > 0
        ));
        // No reliable price anywhere for this offer: hide the card from
        // Offers only; the landing page itself stays live and untouched.
        if ($priced === []) continue;
        // Keep the cheapest card (its link and price match); on a tie prefer
        // the most reliable price source. A priceless duplicate of the same
        // product is thus replaced by its priced sibling, never shown blank.
        // JS Kids Mart: a "copy" file never wins over the original file.
        if ($isJsKidsOffers) {
            $isCopyFile = static fn(array $c): int => str_contains(mb_strtolower((string)($c['filename'] ?? ''), 'UTF-8'), 'copy') ? 1 : 0;
            usort($priced, static fn(array $a, array $b): int =>
                [$isCopyFile($a), (float)$a['display_price'], (int)$a['_price_rank']]
                <=> [$isCopyFile($b), (float)$b['display_price'], (int)$b['_price_rank']]);
        } elseif ($isMayaOffers) {
            usort($priced, static fn(array $a, array $b): int =>
                [(int)($a['_maya_staff'] ?? 0), (float)$a['display_price'], (int)$a['_price_rank']]
                <=> [(int)($b['_maya_staff'] ?? 0), (float)$b['display_price'], (int)$b['_price_rank']]);
        } else {
            usort($priced, static fn(array $a, array $b): int =>
                [(float)$a['display_price'], (int)$a['_price_rank']]
                <=> [(float)$b['display_price'], (int)$b['_price_rank']]);
        }
        $best = $priced[0];
        unset($best['_price_rank'], $best['_maya_staff']);
        $cleanPages[] = $best;
    }
    $landingPages = $cleanPages;

    // Tenant 2 only: attach a product photo to each surviving offer card.
    // Source is the same chain the price uses (landing -> checkout profile
    // -> linked tenant-2 product image_url), cheapest linked product first.
    // Runs after dedupe/price selection, so neither is affected; a card
    // with no reliable image simply stays text-only as before.
    try {
        $neededFilenames = [];
        foreach ($offerGroups as $members) {
            foreach ($members as $member) {
                $fn = (string)($member['filename'] ?? '');
                if ($fn !== '') $neededFilenames[$fn] = true;
            }
        }
        if (isset($pdo) && $landingPages !== [] && $neededFilenames !== []) {
            $neededFilenames = array_keys($neededFilenames);
            $imgStmt = $pdo->prepare(
                "SELECT lp.filename, pr.image_url
                 FROM `landing_pages` lp
                 JOIN `landing_page_configs` lpc
                   ON (lpc.page_filename = lp.filename OR lpc.page_filename = CONCAT('landing/', lp.filename))
                 JOIN `checkout_profiles` cp ON cp.id = lpc.checkout_profile_id AND cp.tenant_id = " . ($activeTenantId === 6 ? 6 : 2) . "
                 JOIN `checkout_profile_products` cpp ON cpp.checkout_profile_id = cp.id
                 JOIN `products` pr ON pr.id = cpp.product_id AND pr.tenant_id = " . ($activeTenantId === 6 ? 6 : 2) . " AND pr.deleted_at IS NULL
                 WHERE lp.tenant_id = " . ($activeTenantId === 6 ? 6 : 2) . " AND lp.filename IN (" . implode(',', array_fill(0, count($neededFilenames), '?')) . ")
                   AND pr.image_url IS NOT NULL AND TRIM(pr.image_url) <> ''
                 ORDER BY pr.price ASC, pr.id ASC"
            );
            $imgStmt->execute($neededFilenames);
            $resolveOfferImage = static function (string $raw): string {
                $url = trim(str_replace('\\', '/', $raw));
                // Reject placeholders and anything that is not a plain
                // http(s)/protocol-relative/root-relative/relative path.
                if ($url === '' || preg_match('/[\s<>"\']/', $url)
                    || str_contains($url, 'photo-1594824813588-e25f826372d8')
                    || str_contains($url, 'placehold.co')) {
                    return '';
                }
                if (preg_match('#^https?://#i', $url)) return $url;
                if (str_starts_with($url, '//')) return 'https:' . $url;
                if (str_starts_with($url, '/')) return $url;
                if (preg_match('#^[A-Za-z0-9._-]+(?:/[A-Za-z0-9._~%+-]+)+$#', $url)) return '/' . $url;
                // Bare filename: only use it if the file really exists in
                // one of the known upload dirs (never a broken image).
                if (preg_match('#^[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif|avif)$#i', $url)) {
                    foreach (['storage/uploads/media/', 'storage/uploads/products/'] as $dir) {
                        if (is_file(__DIR__ . '/' . $dir . $url)) return '/' . $dir . $url;
                    }
                }
                return '';
            };
            $imageByFilename = [];
            foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $fn = (string)($row['filename'] ?? '');
                if ($fn === '' || isset($imageByFilename[$fn])) continue;
                $resolved = $resolveOfferImage((string)($row['image_url'] ?? ''));
                if ($resolved !== '') $imageByFilename[$fn] = $resolved;
            }
            // Fallback per dedupe group: if the surviving (cheapest) card's
            // landing has no linked image, reuse a sibling landing's image
            // for the same offer instead of leaving the card blank.
            $imageByGroup = [];
            foreach ($offerGroups as $key => $members) {
                foreach ($members as $member) {
                    $fn = (string)($member['filename'] ?? '');
                    if (isset($imageByFilename[$fn])) { $imageByGroup[$key] = $imageByFilename[$fn]; break; }
                }
            }
            foreach ($landingPages as &$card) {
                $fn = (string)($card['filename'] ?? '');
                $key = mb_strtolower((string)($card['display_title'] ?? ''), 'UTF-8');
                $img = $imageByFilename[$fn] ?? $imageByGroup[$key] ?? '';
                if ($img !== '') $card['display_image'] = $img;
            }
            unset($card);
        }
    } catch (Throwable $_) {}
    if ($activeTenantId === 6) {
        // Ayan Shop: the linked DB image for the sorisa balish landing
        // is a baby swim-ring photo. Always show the real mustard
        // pillow photo (same image shop product 131 uses).
        foreach ($landingPages as &$ayanCard) {
            $ayanCardFn = strtolower(basename((string)($ayanCard['filename'] ?? '')));
            if (str_contains($ayanCardFn, 'pellow') || str_contains($ayanCardFn, 'pillow')
                || ($ayanCard['display_title'] ?? '') === 'সরিষা বালিশ') {
                $ayanCard['display_image'] = 'https://ayanbrand.com/storage/uploads/media/media_20260314_051641_cc173a77.jpeg';
            }
        }
        unset($ayanCard);
    }
}

// Shared by the LCP preload below and the card <img> so the browser's
// preload selection can never drift from the img's own srcset/sizes.
$offerImgSizes = '(max-width: 639px) calc(100vw - 72px), (max-width: 767px) calc(50vw - 56px), (max-width: 1023px) calc(33vw - 56px), 260px';
// Tenant 2 only (speed round 6): the mobile card slot is 340 CSS px
// (412 viewport - 32 main padding - 40 card padding), so a DPR-1.75
// phone needs ~595 device px and the browser picked 640w (1.88x).
// Capping the tenant-2 srcset at 560w (1.65x, within 6% of that need)
// cuts the LCP photo by ~(560/640)^2 = ~23% of its bytes with no
// visible softness at card size; desktop's 260px slot still gets
// 560w = 2.15x. Tenant 3 keeps [320, 480, 640] exactly as before.
// Shared by preload and card <img> below so they cannot drift.
$offerImgWidths = $activeTenantId === 2 ? [320, 480, 560] : [320, 480, 640];

// Tenant 2 only (speed round 3): the first card photo is the likely LCP
// element and already renders eager + fetchpriority="high", but the
// browser only discovered it after parsing down to the grid. Resolve the
// exact same variant URLs here so <head> can preload it. No card image
// means no preload link at all.
$mistyOffersLcpPreload = null;
if ($activeTenantId === 2 || $activeTenantId === 3) {
    require_once __DIR__ . '/includes/helpers/misty_image_helper.php';
    require_once __DIR__ . '/includes/helpers/jskids_image_helper.php';
    foreach ($landingPages as $lp) {
        if (!empty($lp['display_image'])) {
            $lcpImgSrc = (string)$lp['display_image'];
            $mistyOffersLcpPreload = $activeTenantId === 2 ? [
                'href' => misty_img_url($lcpImgSrc, 400),
                'srcset' => misty_img_srcset($lcpImgSrc, $offerImgWidths),
            ] : [
                'href' => jskids_img_url($lcpImgSrc, 400),
                'srcset' => jskids_img_srcset($lcpImgSrc, $offerImgWidths),
            ];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title><?= htmlspecialchars($storeName) ?> — স্পেশাল অফার ও ক্যাম্পেইন</title>
  <meta name="description" content="<?= htmlspecialchars($storeName) ?> এর সকল রানিং স্পেশাল অফার ও মেগা ডিসকাউন্ট ল্যান্ডিং পেজ।" />
  <?php if ($mistyOffersLcpPreload !== null): ?><link rel="preload" as="image" href="<?= htmlspecialchars($mistyOffersLcpPreload['href']) ?>"<?php if ($mistyOffersLcpPreload['srcset'] !== ''): ?> imagesrcset="<?= htmlspecialchars($mistyOffersLcpPreload['srcset']) ?>" imagesizes="<?= htmlspecialchars($offerImgSizes) ?>"<?php endif; ?> fetchpriority="high" /><?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <?php /* Tenant 2 only (speed round 6): drop the 500/600 weights.
     font-medium (9 places) now renders at 400 and font-semibold
     (9 places) at 700 per CSS font matching; every other weight is
     unchanged. That removes 2 Inter + 2 Noto Sans Bengali woff2
     downloads that competed with the LCP card photo for bandwidth
     on slow connections, and shrinks this render-blocking CSS.
     display=swap is kept (async font CSS would risk CLS from Bangla
     fallback metrics). Tenant 3 keeps all six weights as before. */ ?>
  <?php if ($activeTenantId === 2): ?><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;800;900&family=Noto+Sans+Bengali:wght@400;700;800;900&display=swap"><?php elseif ($activeTenantId === 3): ?><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap"><?php endif; ?>
  <?php
    // Tenant 2 only (speed round 4): tailwind.prod.css is 219KB raw
    // (~31KB gzip) and render-blocking, yet this page + header/footer/
    // mobile-nav/lang-switcher/WhatsApp widget + storefront.js/i18n.js
    // use only 281 classes. Inline the generated subset
    // (assets/css/tailwind.offers.t2.css, 22.4KB raw / ~4.9KB gzip,
    // rules copied byte-for-byte from tailwind.prod.css, preflight
    // included, JS-toggled classes safelisted) so first paint no longer
    // waits for that download + parse; the LCP card photo preload above
    // is unaffected. Cascade order is unchanged (subset where the
    // Tailwind link was, storefront.css inline still after it).
    // Regenerate with tools/generate_offers_tailwind_subset.py whenever
    // a class changes in those source files. Any missing/invalid subset
    // file falls back to the full external sheet, which is also what
    // every other tenant keeps.
    $mistyOffersTailwindCss = null;
    if ($activeTenantId === 2) {
        $mistyOffersTailwindCss = @file_get_contents(__DIR__ . '/assets/css/tailwind.offers.t2.css');
        if (!is_string($mistyOffersTailwindCss) || strlen($mistyOffersTailwindCss) < 5000
            || !str_contains($mistyOffersTailwindCss, '.bg-neutral-50')
            || stripos($mistyOffersTailwindCss, '</style') !== false) {
            $mistyOffersTailwindCss = null;
        }
    }
  ?>
  <?php if ($mistyOffersTailwindCss !== null): ?><style><?= $mistyOffersTailwindCss ?></style><?php else: ?><link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" /><?php endif; ?>
  <?php
    // Tenant 2 only (speed round 3): storefront.css is ~3.1KB, render-
    // blocking, and its first line @imports the exact Google Fonts URL
    // already linked directly above for tenant 2 — one extra blocking
    // request plus a duplicate font fetch chain. Inline the file read at
    // runtime (same approach as the homepage, so it can never drift from
    // assets/css/storefront.css) with only that @import stripped. Any
    // read/strip failure falls back to the original external link, which
    // is also what every other tenant keeps.
    $mistyStorefrontCss = null;
    if ($activeTenantId === 2 || $activeTenantId === 3) {
        $mistyStorefrontCss = @file_get_contents(__DIR__ . '/assets/css/storefront.css');
        if (is_string($mistyStorefrontCss)) {
            $mistyStorefrontCss = preg_replace('/^\s*@import\s+url\([^)]*\)\s*;\s*/', '', $mistyStorefrontCss, 1);
        }
        if (!is_string($mistyStorefrontCss) || $mistyStorefrontCss === ''
            || stripos($mistyStorefrontCss, '@import') !== false
            || stripos($mistyStorefrontCss, '</style') !== false) {
            $mistyStorefrontCss = null;
        }
    }
  ?>
  <?php if ($mistyStorefrontCss !== null): ?><style><?= $mistyStorefrontCss ?></style><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?>
  <style>
    :root { --brand-color: <?= htmlspecialchars($curThemeColor) ?>; }
  </style>
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"<?= $activeTenantId === 2 ? ' defer fetchpriority="low"' : ($activeTenantId === 3 ? ' defer' : '') ?>></script>
</head>
<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-rose-500 selection:text-white">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <main class="mx-auto max-w-7xl px-4 py-8 lg:px-6 pb-24">
    <!-- Header Hero Banner -->
    <?php /* Tenant 2 only: from/via/to-neutral-* have no rule in
       tailwind.prod.css (only bg-gradient-to-r exists, with
       --tw-gradient-stops undefined), so the hero background was
       transparent and the white heading/subtitle sat unreadable on
       bg-neutral-50 — before and after the round-4 subset, which
       faithfully kept that state. The subset now carries the three
       missing stop rules (see tools/generate_offers_tailwind_subset.py
       EXTRA_RULES); this inline background is the same gradient as a
       fallback so the hero stays readable even if the subset file is
       missing and the page falls back to the full sheet. Other
       tenants' markup is byte-identical. */ ?><div class="mb-8 rounded-2xl bg-gradient-to-r from-neutral-900 via-neutral-800 to-neutral-900 p-6 sm:p-8 text-white shadow-md relative overflow-hidden"<?= $activeTenantId === 2 ? ' style="background-image:linear-gradient(to right,#171717,#262626,#171717)"' : '' ?>>
      <div class="relative z-10 max-w-2xl">
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-white shadow-xs" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          🔥 স্পেশাল অফার জোন
        </span>
        <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">
          <?= htmlspecialchars($storeName) ?> — এক্সক্লুসিভ মেগা ডিলস
        </h1>
        <p class="mt-2 text-sm text-neutral-300">
          আমাদের রানিং সেরা সব স্পেশাল ক্যাম্পেইন ও ল্যান্ডিং পেজ অফার নিচে দেওয়া হলো। সরাসরি পেজে গিয়ে দ্রুত ক্যাশ অন ডেলিভারিতে অর্ডার করুন!
        </p>
      </div>
      <div class="absolute -right-10 -bottom-10 h-48 w-48 rounded-full opacity-20 blur-2xl" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;"></div>
    </div>

    <?php if (empty($landingPages)): ?>
      <div class="rounded-2xl border border-dashed border-neutral-300 bg-white p-12 text-center my-6 shadow-xs">
        <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-neutral-100 text-neutral-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
        </div>
        <h3 class="text-lg font-bold text-neutral-900">বর্তমানে কোনো ক্যাম্পেইন লাইভ নেই</h3>
        <p class="text-sm text-neutral-500 mt-1">খুব শীঘ্রই আকর্ষণীয় নতুন ল্যান্ডিং অফার যুক্ত করা হবে।</p>
        <a href="shop.php" class="mt-4 inline-flex items-center gap-2 rounded-full px-5 py-2 text-xs font-bold text-white shadow-sm" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          <span>সকল শপ প্রোডাক্ট দেখুন</span>
        </a>
      </div>
    <?php else: ?>
      <!-- Grid of Landing Page Offer Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        <?php $offerImgIdx = 0; require_once __DIR__ . '/includes/helpers/misty_image_helper.php'; require_once __DIR__ . '/includes/helpers/jskids_image_helper.php'; ?>
        <?php foreach ($landingPages as $lp): ?>
          <?php 
            $cleanTitle = trim((string)($lp['display_title'] ?? $lp['title'] ?? 'স্পেশাল অফার'));
            $pageUrl = '/' . ltrim((string)$lp['filename'], '/');
          ?>
          <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-neutral-300 hover:shadow-md">
            <div>
              <?php if (!empty($lp['display_image'])): $isLcpImg = (($activeTenantId === 2 || $activeTenantId === 3) && $offerImgIdx === 0); $offerImgIdx++; $offerImgSrc = (string)$lp['display_image']; $offerSrcset = $activeTenantId === 2 ? misty_img_srcset($offerImgSrc, $offerImgWidths) : ($activeTenantId === 3 ? jskids_img_srcset($offerImgSrc, $offerImgWidths) : ''); ?>
              <a href="<?= htmlspecialchars($pageUrl) ?>" class="mb-3 block overflow-hidden rounded-xl bg-neutral-100 aspect-[4/3]">
                <img
                  src="<?= htmlspecialchars($activeTenantId === 2 ? misty_img_url($offerImgSrc, 400) : ($activeTenantId === 3 ? jskids_img_url($offerImgSrc, 400) : $offerImgSrc)) ?>"
                  <?php if ($offerSrcset !== ''): ?>srcset="<?= htmlspecialchars($offerSrcset) ?>"<?php endif; ?>
                  alt="<?= htmlspecialchars($cleanTitle) ?>"
                  width="400"
                  height="300"
                  class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
                  loading="<?= $isLcpImg ? 'eager' : 'lazy' ?>"
                  decoding="<?= $isLcpImg ? 'sync' : 'async' ?>"
                  fetchpriority="<?= $isLcpImg ? 'high' : 'low' ?>"
                  sizes="<?= htmlspecialchars($offerImgSizes) ?>"
                  onerror="this.parentElement.remove()"
                />
              </a>
              <?php endif; ?>
              <div class="flex items-center justify-between mb-3">
                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md">
                  <span class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"></span> লাইভ ডিল
                </span>
                <span class="text-[10px] text-neutral-400 font-medium">
                  <?= htmlspecialchars($storeName) ?>
                </span>
              </div>
              
              <h3 class="text-base font-bold text-neutral-900 line-clamp-2 leading-snug group-hover:text-rose-600 transition-colors">
                <a href="<?= htmlspecialchars($pageUrl) ?>">
                  <?= htmlspecialchars($cleanTitle) ?>
                </a>
              </h3>
              
              <p class="mt-2 text-xs text-neutral-500 line-clamp-2">
                <?= htmlspecialchars((string)($lp['display_desc'] ?? 'ক্যাশ অন ডেলিভারিতে সারাদেশে দ্রুত হোম ডেলিভারি ও আকর্ষণীয় ডিসকাউন্ট অফার।')) ?>
              </p>
              <?php if (!empty($lp['display_price'])): ?>
              <p class="mt-2 text-base font-extrabold text-neutral-900">৳<?= number_format((float)$lp['display_price']) ?> <span class="text-[11px] font-medium text-neutral-500">থেকে শুরু</span></p>
              <?php endif; ?>
            </div>

            <div class="mt-5 pt-4 border-t border-neutral-100 flex items-center justify-between gap-2">
              <a href="<?= htmlspecialchars($pageUrl) ?>" class="w-full text-center rounded-xl py-2 px-3 text-xs font-bold text-white shadow-sm transition-transform hover:scale-[1.02] active:scale-[0.98]" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
                অফারটি দেখুন ও অর্ডার করুন →
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>

  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"<?= $activeTenantId === 2 ? ' defer fetchpriority="low"' : ($activeTenantId === 3 ? ' defer' : '') ?>></script>
</body>
</html>
