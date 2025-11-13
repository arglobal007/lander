<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();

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
            switch ($postAction) {
                case 'save_profile':
                    $profileId = isset($_POST['profile_id']) ? (int)$_POST['profile_id'] : 0;
                    $profileName = trim((string)($_POST['profile_name'] ?? ''));
                    $slugInput = trim((string)($_POST['slug'] ?? ''));
                    $chargeInside = isset($_POST['delivery_charge_inside']) ? (float)$_POST['delivery_charge_inside'] : 0.0;
                    $chargeOutside = isset($_POST['delivery_charge_outside']) ? (float)$_POST['delivery_charge_outside'] : 0.0;
                    $rawProducts = $_POST['products'] ?? [];
                    $selectedProducts = array_values(array_unique(array_filter(
                        array_map(static function ($value) {
                            return is_numeric($value) ? (int)$value : 0;
                        }, is_array($rawProducts) ? $rawProducts : [])
                    )));

                    if ($profileName === '') {
                        throw new RuntimeException('Profile name is required.');
                    }
                    if ($chargeInside < 0 || $chargeOutside < 0) {
                        throw new RuntimeException('Delivery charges cannot be negative.');
                    }

                    if ($slugInput === '') {
                        $slugInput = baby_katha_slugify($profileName);
                    }
                    if ($slugInput === '') {
                        $slugInput = 'checkout-profile';
                    }
                    $uniqueSlug = baby_katha_unique_slug($pdo, $slugInput, $profileId > 0 ? $profileId : null);

                    $pdo->beginTransaction();

                    if ($profileId > 0) {
                        $updateStmt = $pdo->prepare(
                            'UPDATE checkout_profiles
                             SET profile_name = :profile_name,
                                 slug = :slug,
                                 delivery_charge_inside = :inside,
                                 delivery_charge_outside = :outside
                             WHERE id = :id'
                        );
                        $updateStmt->execute([
                            'profile_name' => $profileName,
                            'slug' => $uniqueSlug,
                            'inside' => $chargeInside,
                            'outside' => $chargeOutside,
                            'id' => $profileId,
                        ]);
                    } else {
                        $insertStmt = $pdo->prepare(
                            'INSERT INTO checkout_profiles (profile_name, slug, delivery_charge_inside, delivery_charge_outside)
                             VALUES (:profile_name, :slug, :inside, :outside)'
                        );
                        $insertStmt->execute([
                            'profile_name' => $profileName,
                            'slug' => $uniqueSlug,
                            'inside' => $chargeInside,
                            'outside' => $chargeOutside,
                        ]);
                        $profileId = (int)$pdo->lastInsertId();
                    }

                    $pdo->prepare('DELETE FROM checkout_profile_products WHERE checkout_profile_id = :id')
                        ->execute(['id' => $profileId]);

                    if ($selectedProducts !== []) {
                        $assignmentStmt = $pdo->prepare(
                            'INSERT INTO checkout_profile_products (checkout_profile_id, product_id)
                             VALUES (:profile_id, :product_id)'
                        );
                        foreach ($selectedProducts as $productId) {
                            if ($productId <= 0) {
                                continue;
                            }
                            $assignmentStmt->execute([
                                'profile_id' => $profileId,
                                'product_id' => $productId,
                            ]);
                        }
                    }

                    $pdo->commit();
                    $successMessage = 'Checkout profile saved successfully.';
                    break;

                case 'delete_profile':
                    $profileId = isset($_POST['profile_id']) ? (int)$_POST['profile_id'] : 0;
                    if ($profileId <= 0) {
                        throw new RuntimeException('Invalid profile identifier.');
                    }

                    $pdo->beginTransaction();
                    $pdo->prepare('DELETE FROM checkout_profile_products WHERE checkout_profile_id = :id')
                        ->execute(['id' => $profileId]);
                    $pdo->prepare('DELETE FROM checkout_profiles WHERE id = :id')
                        ->execute(['id' => $profileId]);
                    $pdo->commit();

                    $successMessage = 'Checkout profile deleted successfully.';
                    break;

                default:
                    $errorMessage = 'Unknown action requested.';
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
 * Data fetching for view rendering.
 */
$profilesStmt = $pdo->query(
    'SELECT
        cp.id,
        cp.profile_name,
        cp.slug,
        cp.delivery_charge_inside,
        cp.delivery_charge_outside,
        COALESCE(GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", "), "—") AS product_names
     FROM checkout_profiles AS cp
     LEFT JOIN checkout_profile_products AS cpp ON cpp.checkout_profile_id = cp.id
     LEFT JOIN products AS p ON p.id = cpp.product_id AND p.deleted_at IS NULL
     GROUP BY cp.id
     ORDER BY cp.id DESC'
);
$checkoutProfiles = $profilesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$productsStmt = $pdo->query(
    "SELECT id, name, price
     FROM products
     WHERE status = 'Published' AND deleted_at IS NULL
     ORDER BY name ASC"
);
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

require_once __DIR__ . '/includes/header.php';
?>
<div class="space-y-6">
    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Checkout Settings</h1>
            <p class="text-sm text-slate-500">Create and manage reusable checkout offers for your landing pages.</p>
        </div>
        <button
            type="button"
            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            id="createProfileBtn">
            <i class="fa-solid fa-plus mr-2 text-xs"></i>
            Create New Profile
        </button>
    </div>

    <?php if ($successMessage): ?>
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto rounded-2xl border border-slate-100 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-4 py-3">Profile Name</th>
                <th class="px-4 py-3">Products in Offer</th>
                <th class="px-4 py-3">Delivery Charges</th>
                <th class="px-4 py-3">Slug</th>
                <th class="px-4 py-3 text-center">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (empty($checkoutProfiles)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                        No checkout profiles found. Click “Create New Profile” to get started.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($checkoutProfiles as $profile): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-4 font-medium text-slate-900">
                            <?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td class="px-4 py-4 text-slate-600">
                            <?= htmlspecialchars($profile['product_names'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td class="px-4 py-4 text-slate-600">
                            <div>Inside: <?= number_format((float)$profile['delivery_charge_inside'], 2); ?></div>
                            <div>Outside: <?= number_format((float)$profile['delivery_charge_outside'], 2); ?></div>
                        </td>
                        <td class="px-4 py-4 text-slate-600 font-mono">
                            <?= htmlspecialchars($profile['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 profile-edit-btn"
                                    data-profile='<?= json_encode([
                                        'id' => (int)$profile['id'],
                                        'profile_name' => $profile['profile_name'],
                                        'slug' => $profile['slug'],
                                        'delivery_charge_inside' => (float)$profile['delivery_charge_inside'],
                                        'delivery_charge_outside' => (float)$profile['delivery_charge_outside'],
                                    ], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG); ?>'>
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 profile-delete-btn"
                                    data-profile-id="<?= (int)$profile['id']; ?>"
                                    data-profile-name="<?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Profile Modal -->
<div id="profileModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-slate-900/60"></div>
    <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 id="profileModalTitle" class="text-xl font-semibold text-slate-900">Create Profile</h2>
                <p class="text-sm text-slate-500">Define product bundles and delivery charges for checkout pages.</p>
            </div>
            <button type="button" class="modal-close text-slate-400 hover:text-slate-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="profileForm" method="POST" class="mt-6 space-y-4">
            <input type="hidden" name="action" value="save_profile">
            <input type="hidden" name="profile_id" id="profileIdField" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-medium text-slate-700">
                    Profile Name
                    <input type="text" name="profile_name" id="profileNameField" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Slug (optional)
                    <input type="text" name="slug" id="slugField" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Delivery Charge (Inside City)
                    <input type="number" step="0.01" min="0" name="delivery_charge_inside" id="chargeInsideField" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Delivery Charge (Outside City)
                    <input type="number" step="0.01" min="0" name="delivery_charge_outside" id="chargeOutsideField" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </label>
            </div>

            <label class="block text-sm font-medium text-slate-700">
                Products in Offer
                <select name="products[]" id="productsSelect" multiple required class="mt-1 w-full">
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int)$product['id']; ?>">
                            <?= htmlspecialchars($product['name'] ?? 'Product', ENT_QUOTES, 'UTF-8'); ?> —
                            <?= number_format((float)($product['price'] ?? 0), 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mt-1 block text-xs text-slate-500">Use Ctrl/Cmd to select multiple products.</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-4">
                <button type="button" class="modal-close rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Save Profile
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-slate-900/60"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Delete Profile</h2>
                <p class="text-sm text-slate-500">This action cannot be undone.</p>
            </div>
            <button type="button" class="delete-modal-close text-slate-400 hover:text-slate-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="deleteForm" method="POST" class="mt-6 space-y-4">
            <input type="hidden" name="action" value="delete_profile">
            <input type="hidden" name="profile_id" id="deleteProfileIdField" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <p id="deleteProfileName" class="text-sm text-slate-600"></p>
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" class="delete-modal-close rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- Tom Select -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<script>
    (function () {
        const profileModal = document.getElementById('profileModal');
        const deleteModal = document.getElementById('deleteModal');
        const profileForm = document.getElementById('profileForm');
        const deleteForm = document.getElementById('deleteForm');
        const profileIdField = document.getElementById('profileIdField');
        const profileNameField = document.getElementById('profileNameField');
        const slugField = document.getElementById('slugField');
        const chargeInsideField = document.getElementById('chargeInsideField');
        const chargeOutsideField = document.getElementById('chargeOutsideField');
        const deleteProfileName = document.getElementById('deleteProfileName');
        const deleteProfileIdField = document.getElementById('deleteProfileIdField');
        const productsSelect = document.getElementById('productsSelect');
        const csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>;

        let tomSelectInstance = null;
        if (productsSelect) {
            tomSelectInstance = new TomSelect(productsSelect, {
                plugins: ['remove_button'],
                placeholder: 'Select products',
                persist: false,
                create: false,
            });
        }

        const toggleModal = (modal, show) => {
            if (!modal) return;
            if (show) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            } else {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }
        };

        const openProfileModal = (mode = 'create', data = null) => {
            profileForm.reset();
            if (tomSelectInstance) {
                tomSelectInstance.clear();
            }
            document.getElementById('profileModalTitle').textContent = mode === 'edit' ? 'Edit Profile' : 'Create Profile';
            profileIdField.value = '';

            if (mode === 'edit' && data) {
                profileIdField.value = data.id || '';
                profileNameField.value = data.profile_name || '';
                slugField.value = data.slug || '';
                chargeInsideField.value = data.delivery_charge_inside || 0;
                chargeOutsideField.value = data.delivery_charge_outside || 0;

                fetch('checkout_settings.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new URLSearchParams({
                        action: 'fetch_profile_products',
                        profile_id: data.id || '',
                        csrf_token: csrfToken
                    })
                })
                    .then(response => response.json())
                    .then(payload => {
                        if (payload.success && tomSelectInstance) {
                            tomSelectInstance.setValue((payload.product_ids || []).map(String));
                        }
                    })
                    .catch(() => {
                        // Silently ignore errors, admin can retry.
                    });
            }

            toggleModal(profileModal, true);
        };

        const openDeleteModal = (profileId, profileName) => {
            deleteProfileIdField.value = profileId || '';
            deleteProfileName.textContent = `Are you sure you want to delete “${profileName}”?`;
            toggleModal(deleteModal, true);
        };

        document.getElementById('createProfileBtn')?.addEventListener('click', () => openProfileModal('create'));

        document.querySelectorAll('.profile-edit-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const profileData = button.dataset.profile ? JSON.parse(button.dataset.profile) : null;
                openProfileModal('edit', profileData);
            });
        });

        document.querySelectorAll('.profile-delete-btn').forEach((button) => {
            button.addEventListener('click', () => {
                openDeleteModal(button.dataset.profileId, button.dataset.profileName);
            });
        });

        document.querySelectorAll('.modal-close').forEach((button) => {
            button.addEventListener('click', () => toggleModal(profileModal, false));
        });

        document.querySelectorAll('.delete-modal-close').forEach((button) => {
            button.addEventListener('click', () => toggleModal(deleteModal, false));
        });

        profileModal?.addEventListener('click', (event) => {
            if (event.target === profileModal) {
                toggleModal(profileModal, false);
            }
        });

        deleteModal?.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                toggleModal(deleteModal, false);
            }
        });
    })();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
