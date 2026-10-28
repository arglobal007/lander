<?php
declare(strict_types=1);

/**
 * Superadmin Hostinger Automation API Endpoint
 * Handles 1-click domain parking & live status lookups.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 90 lines
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/hostinger_service.php';

superadmin_require();

$action = trim((string)($_REQUEST['action'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!superadmin_verify_csrf()) {
        echo json_encode(['success' => false, 'message' => 'CSRF Security Verification Failed. Please reload and retry.']);
        exit;
    }
}

try {
    if ($action === 'park') {
        $domain = trim((string)($_POST['domain'] ?? ''));
        if ($domain === '') {
            echo json_encode(['success' => false, 'message' => 'ডোমেইন নাম প্রদান করা হয়নি।']);
            exit;
        }

        $res = HostingerService::parkDomain($domain);
        echo json_encode($res);
        exit;
    }

    if ($action === 'status') {
        $domain = trim((string)($_GET['domain'] ?? ''));
        if ($domain === '') {
            echo json_encode(['success' => false, 'message' => 'ডোমেইন নাম প্রদান করা হয়নি।']);
            exit;
        }

        $isParked = HostingerService::isDomainParked($domain);
        $ssl = HostingerService::getSslStatus($domain);

        echo json_encode([
            'success' => true,
            'domain' => $domain,
            'is_parked' => $isParked,
            'ssl' => $ssl
        ]);
        exit;
    }

    if ($action === 'activate_stock') {
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        if ($tenantId > 0) {
            require_once __DIR__ . '/../includes/services/tenant_demo_seeder.php';
            $pdo = baby_katha_db();
            $affected = TenantDemoSeeder::activateTenantStock($pdo, $tenantId, 50);
            echo json_encode([
                'success' => true,
                'affected' => $affected,
                'message' => "স্টোর #{$tenantId}-এর {$affected}টি প্রোডাক্টের স্টক সফলভাবে ৫০ ইউনিটে সক্রিয় করা হয়েছে!"
            ]);
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'অজানা অ্যাকশন।']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
