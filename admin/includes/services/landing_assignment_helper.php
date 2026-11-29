<?php
declare(strict_types=1);

/**
 * Landing Page Assignment & Snippet Injector Helper (FAANG Resilient Edition)
 * Strictly under 160 lines (FAANG Modular Rule 3).
 * 
 * @version 1.1.1 (SemVer 2.0.0)
 */

if (!function_exists('baby_katha_attach_checkout_snippet')) {
    function baby_katha_attach_checkout_snippet(string $filePath): bool
    {
        if (!is_file($filePath) || !is_writable($filePath)) {
            return false;
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            return false;
        }

        // Already contains checkout render code
        if (strpos($contents, 'baby_katha_render_landing_checkout') !== false
            || strpos($contents, 'checkout_section.php') !== false
            || strpos($contents, 'landing_checkout_helper.php') !== false) {
            return true;
        }

        // Guard 1: Route Aliases that require another landing file already inherit its checkout
        if (preg_match('/(?:require|include)(?:_once)?\s*(?:__DIR__\s*\.\s*)?[\'"][^\'"]*\.php[\'"]/i', $contents)) {
            return true;
        }

        // Guard 2: Prevent syntax error when injecting into pure PHP files without trailing close tag
        $trimmed = trim($contents);
        $isOpenPhp = false;
        $tagOpen = '<' . '?php';
        $tagClose = '?' . '>';
        $lastOpen = strrpos($trimmed, $tagOpen);
        $lastClose = strrpos($trimmed, $tagClose);
        if ($lastOpen !== false && ($lastClose === false || $lastOpen > $lastClose)) {
            $isOpenPhp = true;
        }

        $insertPos = stripos($contents, '</body>');
        if ($insertPos !== false) {
            $snippet = PHP_EOL
                . $tagOpen . PHP_EOL
                . "require_once __DIR__ . '/../includes/landing_checkout_helper.php';" . PHP_EOL
                . "baby_katha_render_landing_checkout(__FILE__);" . PHP_EOL
                . $tagClose . PHP_EOL;
            $contents = substr($contents, 0, $insertPos) . $snippet . substr($contents, $insertPos);
        } else {
            $snippet = ($isOpenPhp ? (PHP_EOL . $tagClose . PHP_EOL) : PHP_EOL)
                . $tagOpen . PHP_EOL
                . "require_once __DIR__ . '/../includes/landing_checkout_helper.php';" . PHP_EOL
                . "baby_katha_render_landing_checkout(__FILE__);" . PHP_EOL
                . $tagClose . PHP_EOL;
            $contents .= $snippet;
        }

        return file_put_contents($filePath, $contents) !== false;
    }
}

if (!function_exists('lander_assign_employees_to_landing')) {
    function lander_assign_employees_to_landing(PDO $pdo, string $rawFilename, array $employeeIds, int $activeTenantId): array
    {
        $filename = basename($rawFilename);
        if ($filename === '') {
            return ['success' => false, 'message' => 'Invalid landing page filename.'];
        }

        $cleanedIds = array_values(array_unique(array_filter(
            array_map('intval', $employeeIds),
            static fn(int $id): bool => $id > 0
        )));

        $tenantId = $activeTenantId > 0 ? $activeTenantId : 1;

        // Multi-Tenant Isolation Guard: Only permit employees belonging to this tenant
        if (!empty($cleanedIds)) {
            $placeholders = implode(',', array_fill(0, count($cleanedIds), '?'));
            $valStmt = $pdo->prepare("SELECT id FROM employees WHERE id IN ($placeholders) AND tenant_id = ? AND is_active = 1");
            $valStmt->execute(array_merge($cleanedIds, [$tenantId]));
            $cleanedIds = array_map('intval', $valStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        }

        try {
            $stmt = $pdo->prepare('SELECT id FROM landing_pages WHERE filename = ? AND tenant_id = ?');
            $stmt->execute([$filename, $activeTenantId]);
            $landingPageIds = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            if (empty($landingPageIds)) {
                return ['success' => false, 'message' => 'এই ল্যান্ডিং পেজটি এই স্টোরের তালিকায় নেই।'];
            }

            // Capture previously assigned employees before wipe
            $phLp = implode(',', array_fill(0, count($landingPageIds), '?'));
            $prevEmpStmt = $pdo->prepare("SELECT DISTINCT employee_id FROM landing_page_assignments WHERE landing_page_id IN ($phLp)");
            $prevEmpStmt->execute($landingPageIds);
            $prevEmpIds = array_map('intval', $prevEmpStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

            foreach ($landingPageIds as $lpId) {
                $del = $pdo->prepare('DELETE FROM landing_page_assignments WHERE landing_page_id = ?');
                $del->execute([$lpId]);

                if (!empty($cleanedIds)) {
                    $insAssign = $pdo->prepare('INSERT INTO landing_page_assignments (landing_page_id, employee_id) VALUES (?, ?)');
                    foreach ($cleanedIds as $empId) {
                        $insAssign->execute([$lpId, $empId]);
                    }
                }
            }
            $landingPageId = (int)$landingPageIds[0];

            // Autonomous Order Ownership Sync: Instantly sync all unfulfilled/admin orders to the assigned staff (or fallback to admin if cleanedIds is empty)
            require_once dirname(__DIR__, 3) . '/includes/services/landing_order_sync_service.php';
            LandingOrderSyncService::syncOrdersForLandingPages($pdo, $landingPageIds, $tenantId);

            // Clean up any open orders for employees who were removed from this landing page
            $removedEmpIds = array_diff($prevEmpIds, $cleanedIds);
            foreach ($removedEmpIds as $remEmpId) {
                LandingOrderSyncService::syncOrphanedEmployeeOrders($pdo, (int)$remEmpId, $tenantId);
            }

            $assigned = [];
            if (!empty($cleanedIds)) {
                $placeholders = implode(',', array_fill(0, count($cleanedIds), '?'));
                $fetchStmt = $pdo->prepare("SELECT id, name FROM employees WHERE id IN ($placeholders) AND tenant_id = ? ORDER BY name ASC");
                $fetchStmt->execute(array_merge($cleanedIds, [$tenantId]));
                $assigned = $fetchStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            return [
                'success' => true,
                'message' => 'কর্মীদের সফলভাবে অ্যাসাইন করা হয়েছে!',
                'filename' => $filename,
                'landing_page_id' => $landingPageId,
                'employees' => $assigned,
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
