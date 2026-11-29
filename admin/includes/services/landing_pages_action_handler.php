<?php
declare(strict_types=1);

/**
 * Landing Pages Action Handler
 * Processes AJAX requests for profile assignments, tracking toggles, duplication, and deletion.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly 200 - 300 lines (Global Modular Rule 3).
 */

function baby_katha_handle_landing_pages_actions(
    PDO $pdo,
    int $activeTenantId,
    string $landingDir,
    string $lpCsrfToken
): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    $action = $_POST['action'] ?? '';
    $json = static fn(bool $ok, string $msg, array $extra = []) => exit(json_encode(['success' => $ok, 'message' => $msg] + $extra));
    $findPageId = static function(PDO $pdo, string $file, int $tid): ?int {
        $st = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$file, $tid]);
        $v = $st->fetchColumn();
        return $v !== false ? (int)$v : null;
    };

    // AJAX Assign Profile (Tracking)
    if ($action === 'assign_tracking_profile') {
        $rawFilename = baby_katha_array_string($_POST, 'filename');
        if ($rawFilename === '') $json(false, 'Invalid landing page filename.');
        $filename = basename($rawFilename);
        if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $filename, $activeTenantId)) {
            $json(false, 'এই ল্যান্ডিং পেজে ট্র্যাকিং প্রোফাইল পরিবর্তনের অনুমতি নেই।');
        }

        $rawIds = $_POST['profile_ids'] ?? $_POST['profile_id'] ?? null;
        $profileIds = [];
        if (is_string($rawIds) && trim($rawIds) !== '') {
            $decoded = json_decode($rawIds, true);
            $parsed = is_array($decoded) ? $decoded : explode(',', $rawIds);
        } else {
            $parsed = is_array($rawIds) ? $rawIds : [];
        }
        if (!empty($parsed)) {
            $profileIds = array_values(array_unique(array_filter(array_map('intval', $parsed))));
        } elseif (!empty($_POST['profile_id'])) {
            $profileIds = [(int)$_POST['profile_id']];
        }

        if (!empty($profileIds) && $activeTenantId > 1) {
            $placeholders = implode(',', array_fill(0, count($profileIds), '?'));
            $valTp = $pdo->prepare("SELECT id FROM tracking_profiles WHERE id IN ($placeholders) AND (tenant_id = ? OR tenant_id = 1 OR tenant_id IS NULL)");
            $valTp->execute(array_merge($profileIds, [$activeTenantId]));
            $profileIds = array_map('intval', $valTp->fetchAll(PDO::FETCH_COLUMN) ?: []);
        }

        $primaryId = !empty($profileIds) ? $profileIds[0] : null;
        $csvIds = !empty($profileIds) ? implode(',', $profileIds) : null;

        try {
            $existsId = $findPageId($pdo, $filename, $activeTenantId);
            if ($existsId) {
                $stmt = $pdo->prepare("UPDATE landing_pages SET tracking_profile_id = ?, tracking_profile_ids = ? WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$primaryId, $csvIds, $existsId, $activeTenantId]);

                $updatedProfiles = [];
                if (!empty($profileIds)) {
                    $ph = implode(',', array_fill(0, count($profileIds), '?'));
                    $st = $pdo->prepare("SELECT id, profile_name, platform_config FROM tracking_profiles WHERE id IN ($ph)");
                    $st->execute($profileIds);
                    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    foreach ($rows as $r) {
                        $cfg = json_decode((string)($r['platform_config'] ?? '{}'), true) ?: [];
                        $updatedProfiles[] = [
                            'id' => (int)$r['id'],
                            'name' => (string)$r['profile_name'],
                            'meta' => !empty($cfg['meta']['enabled']),
                            'tiktok' => !empty($cfg['tiktok']['enabled']),
                            'google' => !empty($cfg['google']['enabled']),
                        ];
                    }
                }

                $json(true, 'ট্র্যাকিং প্রোফাইল সফলভাবে আপডেট হয়েছে!', [
                    'profile_ids' => $profileIds,
                    'profiles' => $updatedProfiles
                ]);
            } else {
                $json(false, 'ল্যান্ডিং পেজটি এই স্টোরের তালিকায় নেই।');
            }
        } catch (Throwable $e) { $json(false, $e->getMessage()); }
    }

    // AJAX Toggle Tracking
    if ($action === 'toggle_tracking') {
        $rawFilename = baby_katha_array_string($_POST, 'filename');
        if ($rawFilename === '') $json(false, 'Invalid filename.');
        $filename = basename($rawFilename);
        if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $filename, $activeTenantId)) {
            $json(false, 'এই ল্যান্ডিং পেজে ট্র্যাকিং পরিবর্তনের অনুমতি নেই।');
        }
        $status = (int)($_POST['status'] ?? 0); // 1 = Disabled, 0 = Enabled

        try {
            $existsId = $findPageId($pdo, $filename, $activeTenantId);
            if ($existsId) {
                $stmt = $pdo->prepare("UPDATE landing_pages SET disable_tracking = ? WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$status, $existsId, $activeTenantId]);
                $json(true, 'Tracking status updated!');
            } else {
                $json(false, 'ল্যান্ডিং পেজটি এই স্টোরের তালিকায় নেই।');
            }
        } catch (Throwable $e) { $json(false, $e->getMessage()); }
    }

    // AJAX Assign Checkout Profile
    if ($action === 'assign_profile') {
        $rawFilename = baby_katha_array_string($_POST, 'filename');
        if ($rawFilename === '') $json(false, 'Invalid landing page filename supplied.');
        $filename = basename($rawFilename);
        if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $filename, $activeTenantId)) {
            $json(false, 'এই ল্যান্ডিং পেজে চেকআউট প্রোফাইল পরিবর্তনের অনুমতি নেই।');
        }
        $profileIdRaw = $_POST['profile_id'] ?? 0;
        $profileId = (is_numeric($profileIdRaw) && (int)$profileIdRaw > 0) ? (int)$profileIdRaw : null;
        if ($profileId !== null && $profileId > 0 && $activeTenantId > 1) {
            $valCp = $pdo->prepare("SELECT id FROM checkout_profiles WHERE id = ? AND (tenant_id = ? OR tenant_id = 1)");
            $valCp->execute([$profileId, $activeTenantId]);
            if (!$valCp->fetchColumn()) {
                $json(false, 'অননুমোদিত চেকআউট প্রোফাইল। অন্য দোকানের প্রোফাইল ব্যবহার করা যাবে না।');
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE checkout_profile_id = VALUES(checkout_profile_id)");
            $stmt->execute([$filename, $profileId]);
            if ($profileId) baby_katha_attach_checkout_snippet($landingDir . $filename);
            $json(true, 'Checkout Profile assigned successfully!');
        } catch (Throwable $e) { $json(false, $e->getMessage()); }
    }

    // AJAX Assign Multiple Employees to Landing Page
    if ($action === 'assign_employees') {
        $rawFilename = baby_katha_array_string($_POST, 'filename');
        if ($rawFilename === '') $json(false, 'Invalid landing page filename supplied.');
        $filename = basename($rawFilename);
        if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $filename, $activeTenantId)) {
            $json(false, 'এই ল্যান্ডিং পেজে কর্মী অ্যাসাইন করার অনুমতি নেই।');
        }

        $employeeIdsRaw = $_POST['employee_ids'] ?? [];
        if (is_string($employeeIdsRaw)) {
            $decoded = json_decode($employeeIdsRaw, true);
            $employeeIds = is_array($decoded) ? $decoded : explode(',', $employeeIdsRaw);
        } else {
            $employeeIds = is_array($employeeIdsRaw) ? $employeeIdsRaw : [];
        }

        exit(json_encode(lander_assign_employees_to_landing($pdo, $rawFilename, $employeeIds, $activeTenantId)));
    }

    // AJAX Duplicate Landing Page
    if ($action === 'duplicate_page') {
        $sourceRaw = baby_katha_array_string($_POST, 'filename');
        $targetRaw = baby_katha_array_string($_POST, 'new_filename');
        $sourceFile = basename($sourceRaw);
        $targetClean = trim((string)preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($targetRaw, PATHINFO_FILENAME)), '-');
        if ($sourceFile === '' || $targetClean === '') $json(false, 'সঠিক ফাইলের নাম দিন।');

        if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $sourceFile, $activeTenantId)) {
            $json(false, 'এই ল্যান্ডিং পেজটি ক্লোন করার অনুমতি আপনার নেই।');
        }

        $newFilename = $targetClean . '.php';
        $sourcePath = $landingDir . $sourceFile;
        $targetPath = $landingDir . $newFilename;

        if (!is_file($sourcePath)) $json(false, 'মূল ল্যান্ডিং পেজটি পাওয়া যায়নি।');
        if (is_file($targetPath)) $json(false, 'এই নামে ইতিমধ্যে একটি পেজ রয়েছে।');

        try {
            if (!copy($sourcePath, $targetPath)) throw new RuntimeException('ফাইল কপি করা সম্ভব হয়নি।');
            $stmtLp = $pdo->prepare('SELECT page_structure, tracking_profile_id, disable_tracking FROM landing_pages WHERE filename = ? LIMIT 1');
            $stmtLp->execute([$sourceFile]);
            $lpRow = $stmtLp->fetch(PDO::FETCH_ASSOC);
            if ($lpRow) {
                $insLp = $pdo->prepare('INSERT INTO landing_pages (filename, title, page_structure, tracking_profile_id, disable_tracking, tenant_id) VALUES (?, ?, ?, ?, ?, ?)');
                $insLp->execute([$newFilename, $targetClean, $lpRow['page_structure'] ?? null, $lpRow['tracking_profile_id'] ?? null, (int)($lpRow['disable_tracking'] ?? 0), $activeTenantId]);
            } else {
                $insLp = $pdo->prepare('INSERT INTO landing_pages (filename, title, tenant_id) VALUES (?, ?, ?)');
                $insLp->execute([$newFilename, $targetClean, $activeTenantId]);
            }
            $stmtCfg = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
            $stmtCfg->execute([$sourceFile]);
            $cfgProfile = $stmtCfg->fetchColumn();
            if ($cfgProfile !== false && $cfgProfile !== null) {
                $insCfg = $pdo->prepare('INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE checkout_profile_id = VALUES(checkout_profile_id)');
                $insCfg->execute([$newFilename, (int)$cfgProfile]);
            }
            $json(true, 'ল্যান্ডিং পেজ সফলভাবে ডুপ্লিকেট হয়েছে!', ['new_filename' => $newFilename]);
        } catch (Throwable $e) { $json(false, $e->getMessage()); }
    }

    // AJAX Delete Landing Page (Unconditional Admin Force-Delete)
    if ($action === 'delete_page') {
        $token = baby_katha_array_string($_POST, 'csrf_token');
        if ($token !== '' && !hash_equals($lpCsrfToken, $token) && empty($_SESSION['admin_user'])) {
            $json(false, 'নিরাপত্তা টোকেন মেলেনি। রিফ্রেশ করে আবার চেষ্টা করুন।');
        }
        $rawFile = baby_katha_array_string($_POST, 'file');
        $file = basename(trim($rawFile));
        if ($file === '') $json(false, 'ফাইলের নাম সঠিক নয়।');

        $baseNoExt = (string)preg_replace('/\.php$/i', '', $file);
        $baseWithPhp = $baseNoExt . '.php';

        try {
            $stmtIds = $pdo->prepare("SELECT id FROM landing_pages WHERE filename IN (?, ?)");
            $stmtIds->execute([$baseNoExt, $baseWithPhp]);
            $lpIds = $stmtIds->fetchAll(PDO::FETCH_COLUMN) ?: [];

            foreach ($lpIds as $lpId) {
                $lpIdInt = (int)$lpId;
                try { $pdo->prepare("DELETE FROM landing_page_assignments WHERE landing_page_id = ?")->execute([$lpIdInt]); } catch (Throwable $e) {}
                try { $pdo->prepare("DELETE FROM landing_pages WHERE id = ?")->execute([$lpIdInt]); } catch (Throwable $e) {
                    try { $pdo->prepare("UPDATE orders SET landing_page_id = NULL WHERE landing_page_id = ?")->execute([$lpIdInt]); } catch (Throwable $e2) {}
                    $pdo->prepare("DELETE FROM landing_pages WHERE id = ?")->execute([$lpIdInt]);
                }
            }

            try { $pdo->prepare("DELETE FROM landing_page_configs WHERE page_filename IN (?, ?)")->execute([$baseNoExt, $baseWithPhp]); } catch (Throwable $e) {}

            foreach ([$landingDir . $file, $landingDir . $baseNoExt, $landingDir . $baseWithPhp] as $candidatePath) {
                if (is_file($candidatePath)) @unlink($candidatePath);
            }
            $json(true, 'ল্যান্ডিং পেজ সফলভাবে মুছে ফেলা হয়েছে!');
        } catch (Throwable $e) { $json(false, 'ডিলিট ত্রুটি: ' . $e->getMessage()); }
    }
}
