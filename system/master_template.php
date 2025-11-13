<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = baby_katha_db();
$currentFilename = basename($_SERVER['SCRIPT_NAME'] ?? '');

if ($currentFilename === '') {
    http_response_code(500);
    echo '<main style="font-family:Inter,system-ui;padding:4rem 1rem;text-align:center;color:#b91c1c;">';
    echo '<h1 style="font-size:2rem;margin-bottom:0.5rem;">Landing page filename missing.</h1>';
    echo '<p>Please ensure this template is included from a physical landing page file.</p>';
    echo '</main>';
    exit;
}

try {
    $landingPage = baby_katha_fetch_landing_page($pdo, $currentFilename);
    $structureJson = $landingPage['page_structure'] ?? '';
    $structure = $structureJson ? json_decode($structureJson, true) : null;
} catch (Throwable $e) {
    $structure = null;
}

$checkoutProfileId = null;
try {
    $cfgStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
    $cfgStmt->execute([$currentFilename]);
    $profileId = $cfgStmt->fetchColumn();
    if ($profileId) {
        $checkoutProfileId = (int)$profileId;
    }
} catch (Throwable $e) {
    error_log('Unable to load checkout profile for ' . $currentFilename . ': ' . $e->getMessage());
}

$hasStructure = is_array($structure) && !empty($structure);

if ($hasStructure) {
    $sectionIds = array_values(array_unique(array_filter(array_map(
        static function ($entry) {
            $id = $entry['section_id'] ?? $entry['id'] ?? null;
            return is_numeric($id) ? (int)$id : null;
        },
        $structure
    ), static fn ($value) => $value !== null && $value > 0)));

    $sectionMap = [];
    if (!empty($sectionIds)) {
        $placeholders = implode(',', array_fill(0, count($sectionIds), '?'));
        $stmt = $pdo->prepare("SELECT id, html_code FROM sections WHERE id IN ($placeholders)");
        $stmt->execute($sectionIds);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $sectionMap[(int)$row['id']] = (string)($row['html_code'] ?? '');
        }
    }

    foreach ($structure as $entry) {
        $status = strtolower((string)($entry['visibility_status'] ?? $entry['status'] ?? 'visible'));
        if ($status === 'hidden') {
            continue;
        }

        $htmlOverride = (isset($entry['html']) && is_string($entry['html']) && $entry['html'] !== '')
            ? $entry['html']
            : null;

        if ($htmlOverride !== null) {
            echo $htmlOverride;
            continue;
        }

        $sectionId = $entry['section_id'] ?? $entry['id'] ?? null;
        $sectionId = is_numeric($sectionId) ? (int)$sectionId : null;
        if ($sectionId === null || !isset($sectionMap[$sectionId])) {
            continue;
        }

        echo $sectionMap[$sectionId];
    }
} else {
    echo '<main style="font-family:Inter,system-ui;padding:4rem 1rem;text-align:center;color:#475569;">';
    echo '<h1 style="font-size:2.5rem;margin-bottom:1rem;">This landing page has no visual layout yet.</h1>';
    echo '<p style="font-size:1rem;">Open the admin Visual Builder to add sections and publish the page.</p>';
    echo '</main>';
}

// --- Dynamic checkout injection ----------------------------------------------------
if ($checkoutProfileId) {
    $checkoutHelperPath = LANDER_ROOT_PATH . '/includes/landing_checkout_helper.php';
    if (is_file($checkoutHelperPath)) {
        require_once $checkoutHelperPath;
        baby_katha_render_landing_checkout_by_profile_id($checkoutProfileId);
    } else {
        error_log('landing_checkout_helper.php missing while rendering ' . $currentFilename);
    }
} elseif (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
    echo '<div style="border:1px dashed #f97316;background:#fff7ed;color:#9a3412;padding:16px;margin:24px auto;max-width:720px;font-family:Inter,system-ui;">'
        . '<strong>Admin Notice:</strong> No checkout profile is assigned to <em>' . htmlspecialchars($currentFilename) . '</em>.'
        . ' Assign one from <strong>Admin &gt; Landing Pages</strong> to enable the checkout form.'
        . '</div>';
}
