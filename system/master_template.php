<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';

/**
 * Include a tracking snippet and normalize the response.
 */
function lander_render_tracking_snippet(string $relativePath, array $vars = []): array
{
    $path = LANDER_ROOT_PATH . '/' . ltrim($relativePath, '/');
    if (!is_file($path)) {
        return ['head' => '', 'body' => ''];
    }

    extract($vars, EXTR_SKIP);
    $LANDER_TRACKING_SNIPPET_MODE = true;
    $result = include $path;

    if (!is_array($result)) {
        return ['head' => '', 'body' => ''];
    }

    return [
        'head' => trim((string)($result['head'] ?? '')),
        'body' => trim((string)($result['body'] ?? '')),
    ];
}

$requestedPage = baby_katha_array_string($_GET, 'page');

if ($requestedPage === '') {
    http_response_code(404);
    echo 'Landing page not specified.';
    exit;
}

$safeFilename = basename($requestedPage);
$landingPath = LANDER_ROOT_PATH . '/landing/' . $safeFilename;

if (!is_file($landingPath) || !is_readable($landingPath)) {
    http_response_code(404);
    echo 'Landing page not found.';
    exit;
}

$tracking_config = baby_katha_get_effective_tracking_config_for_page($safeFilename);
$checkoutProfile = null;
$current_page_filename = $safeFilename;
$landingPageFilename = $safeFilename;

try {
    $pdo = baby_katha_db();

    $configStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
    $configStmt->execute([$safeFilename]);
    $profileId = $configStmt->fetchColumn();

    if ($profileId) {
        $profileStmt = $pdo->prepare('SELECT * FROM checkout_profiles WHERE id = ? LIMIT 1');
        $profileStmt->execute([$profileId]);
        $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);

        if ($profile) {
            $productsStmt = $pdo->prepare(
                'SELECT p.* FROM products p
                 INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id
                 WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL'
            );
            $productsStmt->execute([$profileId]);
            $profile['products'] = $productsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $profile['page_filename'] = $safeFilename;
            $checkoutProfile = $profile;
        }
    }
} catch (Throwable $e) {
    $checkoutProfile = null;
}

ob_start();
require $landingPath;
$landingHtml = ob_get_clean();

$planSlug = strtolower((string)($tracking_config['tracking_plan'] ?? 'essential'));
$headSnippets = [];
$bodySnippets = [];

$appendSnippet = static function (array $chunk) use (&$headSnippets, &$bodySnippets): void {
    if (!empty($chunk['head'])) {
        $headSnippets[] = $chunk['head'];
    }
    if (!empty($chunk['body'])) {
        $bodySnippets[] = $chunk['body'];
    }
};

$appendSnippet(lander_render_tracking_snippet('tracking/bootstrap.php', compact('tracking_config')));

if (!empty($tracking_config['pixel_id'])) {
    $appendSnippet(lander_render_tracking_snippet('tracking/pixel.php', compact('tracking_config')));
}

if (in_array($planSlug, ['robust', 'elite'], true)) {
    $appendSnippet(lander_render_tracking_snippet('tracking/capi.php', compact('tracking_config')));
}

if ($planSlug === 'elite') {
    $appendSnippet(lander_render_tracking_snippet('tracking/google_tag.php', compact('tracking_config')));
    $appendSnippet(lander_render_tracking_snippet('tracking/datalayer.php', compact('tracking_config')));
}

$headPayload = implode("\n", array_filter($headSnippets));
if ($headPayload !== '') {
    if (stripos($landingHtml, '</head>') !== false) {
        $landingHtml = preg_replace('/<\/head>/i', $headPayload . "\n</head>", $landingHtml, 1);
    } else {
        $landingHtml = $headPayload . "\n" . $landingHtml;
    }
}

$bodyPayload = implode("\n", array_filter($bodySnippets));
if ($bodyPayload !== '') {
    if (preg_match('/<body[^>]*>/i', $landingHtml, $matches, PREG_OFFSET_CAPTURE)) {
        $pos = $matches[0][1] + strlen($matches[0][0]);
        $landingHtml = substr($landingHtml, 0, $pos) . "\n" . $bodyPayload . "\n" . substr($landingHtml, $pos);
    } else {
        $landingHtml .= "\n" . $bodyPayload;
    }
}

echo $landingHtml;
