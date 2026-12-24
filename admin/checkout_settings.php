<?php
declare(strict_types=1);

/**
 * FAANG-Grade Checkout Settings Controller
 * Handles CRUD actions for Checkout Profiles & multi-tenant product offers.
 * Strictly < 210 lines (Rule 3 modular architecture).
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$pdo = baby_katha_db();

try {
    if (!baby_katha_table_has_column($pdo, 'checkout_profiles', 'is_free_delivery')) {
        $pdo->exec("ALTER TABLE checkout_profiles ADD COLUMN is_free_delivery TINYINT(1) NOT NULL DEFAULT 0 AFTER delivery_charge_outside");
    }
    // Auto-heal empty status products across the ecosystem
    $pdo->exec("UPDATE `products` SET `status` = 'Published' WHERE (`status` = '' OR `status` IS NULL) AND `deleted_at` IS NULL");
} catch (Throwable $e) {}

if (empty($_SESSION['checkout_settings_csrf'])) {
    $_SESSION['checkout_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['checkout_settings_csrf'];

$successMessage = null;
$errorMessage = null;

$postAction = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? baby_katha_array_string($_POST, 'action')
    : '';

/**
 * Early exit: AJAX endpoint for fetching assigned product IDs.
 */
if ($postAction === 'fetch_profile_products') {
    header('Content-Type: application/json');

    $requestToken = baby_katha_array_string($_POST, 'csrf_token');
    if (!hash_equals($csrfToken, $requestToken)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $profileId = isset($_POST['profile_id']) ? (int)$_POST['profile_id'] : 0;
    if ($profileId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid profile identifier.']);
        exit;
    }
    $curTid = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    $ownStmt = $pdo->prepare('SELECT id FROM checkout_profiles WHERE id = :id AND (tenant_id = :tid OR :is_master = 1) LIMIT 1');
    $ownStmt->execute(['id' => $profileId, 'tid' => $curTid, 'is_master' => ($curTid === 1) ? 1 : 0]);
    if (!$ownStmt->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস।']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT product_id FROM checkout_profile_products WHERE checkout_profile_id = :id ORDER BY product_id ASC');
    $stmt->execute(['id' => $profileId]);
    $productIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    echo json_encode(['success' => true, 'product_ids' => $productIds]);
    exit;
}

/**
 * Handle form submissions (create/update/delete).
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $postAction !== '') {
    $requestToken = baby_katha_array_string($_POST, 'csrf_token');
    if (!hash_equals($csrfToken, $requestToken)) {
        $errorMessage = 'Security token mismatch. Please refresh the page and try again.';
    } else {
        try {
            $currentTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

            switch ($postAction) {
                case 'save_profile':
                    $profileId = (int)($_POST['profile_id'] ?? 0); $profileName = trim((string)($_POST['profile_name'] ?? ''));
                    $slugInput = trim((string)($_POST['slug'] ?? '')); $chargeInside = (float)($_POST['delivery_charge_inside'] ?? 60.0);
                    $chargeOutside = (float)($_POST['delivery_charge_outside'] ?? 120.0); $isFreeDelivery = !empty($_POST['is_free_delivery']) ? 1 : 0;
                    $selectedProducts = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['products'] ?? [])))));
                    if ($profileName === '') throw new RuntimeException('প্রোফাইলের নাম দেওয়া আবশ্যক।');
                    if ($chargeInside < 0 || $chargeOutside < 0) throw new RuntimeException('ডেলিভারি চার্জ ঋণাত্মক হতে পারে না।');
                    if (empty($selectedProducts)) throw new RuntimeException('অনুগ্রহ করে অন্তত ১টি প্রোডাক্ট সিলেক্ট করুন।');
                    if ($slugInput === '') $slugInput = baby_katha_slugify($profileName) ?: ('checkout-profile-' . time());
                    $uniqueSlug = baby_katha_unique_slug($pdo, $slugInput, $profileId > 0 ? $profileId : null);

                    $pdo->beginTransaction();

                    if ($profileId > 0) {
                        $updateStmt = $pdo->prepare('UPDATE checkout_profiles SET profile_name = :profile_name, slug = :slug, delivery_charge_inside = :inside, delivery_charge_outside = :outside, is_free_delivery = :is_free_delivery WHERE id = :id AND (tenant_id = :tenant_id OR :is_master = 1)');
                        $updateStmt->execute(['profile_name' => $profileName, 'slug' => $uniqueSlug, 'inside' => $chargeInside, 'outside' => $chargeOutside, 'is_free_delivery' => $isFreeDelivery, 'id' => $profileId, 'tenant_id' => $currentTenantId, 'is_master' => ($currentTenantId === 1) ? 1 : 0]);
                    } else {
                        $insertStmt = $pdo->prepare('INSERT INTO checkout_profiles (tenant_id, profile_name, slug, delivery_charge_inside, delivery_charge_outside, is_free_delivery) VALUES (:tenant_id, :profile_name, :slug, :inside, :outside, :is_free_delivery)');
                        $insertStmt->execute(['tenant_id' => $currentTenantId, 'profile_name' => $profileName, 'slug' => $uniqueSlug, 'inside' => $chargeInside, 'outside' => $chargeOutside, 'is_free_delivery' => $isFreeDelivery]);
                        $profileId = (int)$pdo->lastInsertId();
                    }

                    $pdo->prepare('DELETE FROM checkout_profile_products WHERE checkout_profile_id = :id')
                        ->execute(['id' => $profileId]);

                    if (!empty($selectedProducts)) {
                        $assignmentStmt = $pdo->prepare('INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (:pid, :prod_id)');
                        foreach ($selectedProducts as $productId) {
                            if ($productId > 0) {
                                $assignmentStmt->execute(['pid' => $profileId, 'prod_id' => $productId]);
                            }
                        }
                    }

                    $pdo->commit();
                    $successMessage = 'চেকআউট অফার প্রোফাইল সফলভাবে সংরক্ষিত হয়েছে!';
                    break;

                case 'delete_profile':
                    $profileId = (int)($_POST['profile_id'] ?? 0); if ($profileId <= 0) throw new RuntimeException('সঠিক প্রোফাইল আইডি পাওয়া যায়নি।');
                    $linkedStmt = $pdo->prepare('SELECT page_filename FROM landing_page_configs WHERE checkout_profile_id = :id');
                    $linkedStmt->execute(['id' => $profileId]);
                    if ($linkedPages = $linkedStmt->fetchAll(PDO::FETCH_COLUMN)) {
                        throw new RuntimeException('এই চেকআউট প্রোফাইলটি ডিলিট করা সম্ভব নয় কারণ এটি ' . count($linkedPages) . 'টি সক্রিয় ল্যান্ডিং পেজে (' . implode(', ', array_slice($linkedPages, 0, 3)) . ') ব্যবহৃত হচ্ছে!');
                    }
                    $pdo->beginTransaction();
                    $pdo->prepare('DELETE FROM checkout_profile_products WHERE checkout_profile_id = :id')->execute(['id' => $profileId]);
                    $pdo->prepare('DELETE FROM checkout_profiles WHERE id = :id AND (tenant_id = :tid OR :is_master = 1)')->execute(['id' => $profileId, 'tid' => $currentTenantId, 'is_master' => ($currentTenantId === 1) ? 1 : 0]);
                    $pdo->commit(); $successMessage = 'চেকআউট প্রোফাইল সফলভাবে ডিলিট করা হয়েছে।'; break;

                default:
                    $errorMessage = 'অজানা রিকোয়েস্ট।';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errorMessage = $exception->getMessage();
        }
    }
}

/**
 * Data fetching for view rendering with robust multi-tenant fallback.
 */
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../includes/services/tenant_service.php';
$activeTenant = TenantService::getTenantById($pdo, $activeTenantId);
$storeName = !empty($activeTenant['name']) ? (string)$activeTenant['name'] : 'Store';
if (function_exists('baby_katha_general_settings')) {
    $gs = baby_katha_general_settings($activeTenantId);
    if (!empty($gs['site_name'])) $storeName = (string)$gs['site_name'];
}

// 1. Fetch Profiles: strictly isolated per tenant
$profileWhere = ($activeTenantId === 1)
    ? "(cp.tenant_id = 1 OR cp.tenant_id IS NULL OR cp.tenant_id = 0)"
    : "cp.tenant_id = :tenant_id";

$profilesStmt = $pdo->prepare(
    "SELECT
        cp.id,
        cp.profile_name,
        cp.slug,
        cp.delivery_charge_inside,
        cp.delivery_charge_outside,
        cp.is_free_delivery,
        cp.tenant_id,
        COALESCE(GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ', '), '—') AS product_names
     FROM checkout_profiles AS cp
     LEFT JOIN checkout_profile_products AS cpp ON cpp.checkout_profile_id = cp.id
     LEFT JOIN products AS p ON p.id = cpp.product_id AND p.deleted_at IS NULL
     WHERE {$profileWhere}
     GROUP BY cp.id
     ORDER BY cp.id DESC"
);
if ($activeTenantId === 1) {
    $profilesStmt->execute();
} else {
    $profilesStmt->execute(['tenant_id' => $activeTenantId]);
}
$checkoutProfiles = $profilesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 2. Fetch Products: strictly isolated per tenant
$prodWhere = ($activeTenantId === 1)
    ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)"
    : "tenant_id = :tenant_id";

$productsStmt = $pdo->prepare(
    "SELECT id, name, price, status, tenant_id
     FROM products
     WHERE deleted_at IS NULL
       AND (status = 'Published' OR status = 'Draft' OR status = 'active' OR status = '' OR status IS NULL)
       AND {$prodWhere}
     ORDER BY name ASC"
);
if ($activeTenantId === 1) {
    $productsStmt->execute();
} else {
    $productsStmt->execute(['tenant_id' => $activeTenantId]);
}
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components/checkout_settings_view.php';
require_once __DIR__ . '/includes/footer.php';
