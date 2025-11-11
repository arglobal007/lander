<?php
// --- STEP 1: PHP LOGIC & DATA FETCHING ---
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php'; // For slugify function

$pdo = baby_katha_db();

// --- API Endpoint for fetching product IDs for a profile (used by JavaScript) ---
if (isset($_POST['action']) && $_POST['action'] === 'get_profile_products') {
    header('Content-Type: application/json');
    $profile_id = $_POST['profile_id'] ?? 0;
    $stmt = $pdo->prepare("SELECT product_id FROM checkout_profile_products WHERE checkout_profile_id = ?");
    $stmt->execute([$profile_id]);
    $product_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    echo json_encode(['success' => true, 'product_ids' => $product_ids]);
    exit();
}


// --- Handle Form Submissions (Add/Edit Profile) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $profileIdRaw = $_POST['profile_id'] ?? null;
    $profile_id = is_numeric($profileIdRaw) ? (int)$profileIdRaw : null;
    if ($profile_id === 0) {
        $profile_id = null;
    }

    $profile_name = baby_katha_array_string($_POST, 'profile_name');
    $slugInput = baby_katha_array_string($_POST, 'slug');
    $slug = $slugInput !== '' ? baby_katha_slugify($slugInput) : baby_katha_slugify($profile_name);

    $delivery_inside_raw = baby_katha_array_string($_POST, 'delivery_charge_inside');
    $delivery_outside_raw = baby_katha_array_string($_POST, 'delivery_charge_outside');
    $delivery_inside = is_numeric($delivery_inside_raw) ? (float)$delivery_inside_raw : 0.0;
    $delivery_outside = is_numeric($delivery_outside_raw) ? (float)$delivery_outside_raw : 0.0;

    $product_ids = $_POST['products'] ?? [];
    if (!is_array($product_ids)) {
        $product_ids = [];
    }

    if ($profile_id) { // Update existing profile
        $stmt = $pdo->prepare("UPDATE checkout_profiles SET profile_name=?, slug=?, delivery_charge_inside=?, delivery_charge_outside=? WHERE id=?");
        $stmt->execute([$profile_name, $slug, $delivery_inside, $delivery_outside, $profile_id]);
    } else { // Insert new profile
        $stmt = $pdo->prepare("INSERT INTO checkout_profiles (profile_name, slug, delivery_charge_inside, delivery_charge_outside) VALUES (?, ?, ?, ?)");
        $stmt->execute([$profile_name, $slug, $delivery_inside, $delivery_outside]);
        $profile_id = $pdo->lastInsertId();
    }

    // Sync products
    $pdo->prepare("DELETE FROM checkout_profile_products WHERE checkout_profile_id = ?")->execute([$profile_id]);
    if (!empty($product_ids)) {
        $item_stmt = $pdo->prepare("INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (?, ?)");
        foreach ($product_ids as $product_id) {
            $item_stmt->execute([$profile_id, $product_id]);
        }
    }
    header("Location: checkout_settings.php");
    exit();
}

// --- Handle Delete ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $pdo->prepare("DELETE FROM checkout_profiles WHERE id = ?")->execute([$_GET['id']]);
    header("Location: checkout_settings.php");
    exit();
}

// --- Include header after all logic ---
require_once __DIR__ . '/includes/header.php';

// --- Fetch data for displaying ---
$all_products = $pdo->query("SELECT id, name, price FROM products WHERE status = 'Published' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$profiles = $pdo->query("
    SELECT cp.*, GROUP_CONCAT(p.name SEPARATOR ', ') as product_names 
    FROM checkout_profiles cp
    LEFT JOIN checkout_profile_products cpp ON cp.id = cpp.checkout_profile_id
    LEFT JOIN products p ON cpp.product_id = p.id
    GROUP BY cp.id ORDER BY cp.profile_name ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
        <h1 class="text-2xl font-semibold text-gray-900">Checkout Settings</h1>
        <button type="button" onclick="openProfileModal()" class="w-full md:w-auto bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i> Create New Profile
        </button>
    </div>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th class="px-6 py-3">Profile Name</th>
                        <th class="px-6 py-3">Products in Offer</th>
                        <th class="px-6 py-3">Delivery Charges</th>
                        <th class="px-6 py-3">Slug / Identifier</th>
                        <th class="px-6 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($profiles)): ?>
                        <tr><td colspan="5" class="text-center py-10 text-gray-500">No checkout profiles found. Click 'Create New Profile' to start.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($profiles as $profile): ?>
                    <tr class="bg-white border-b hover:bg-gray-50">
                        <td class="px-6 py-4 font-medium text-gray-900"><?php echo htmlspecialchars($profile['profile_name']); ?></td>
                        <td class="px-6 py-4 text-xs" style="max-width: 300px;"><?php echo htmlspecialchars($profile['product_names'] ?? 'No products'); ?></td>
                        <td class="px-6 py-4 text-xs">
                            In Dhaka: ৳<?php echo htmlspecialchars($profile['delivery_charge_inside']); ?><br>
                            Out Dhaka: ৳<?php echo htmlspecialchars($profile['delivery_charge_outside']); ?>
                        </td>
                        <td class="px-6 py-4 font-mono text-xs bg-gray-50"><?php echo htmlspecialchars($profile['slug']); ?></td>
                        <td class="px-6 py-4 text-center">
                            <button onclick='openProfileModal(<?php echo json_encode($profile); ?>)' class="text-indigo-600 hover:text-indigo-900 mr-4" title="Edit"><i class="fas fa-pencil-alt"></i></button>
                            <a href="checkout_settings.php?action=delete&id=<?php echo $profile['id']; ?>"
                               class="text-red-600 hover:text-red-900 delete-profile-link"
                               data-profile-id="<?php echo $profile['id']; ?>"
                               data-profile-name="<?php echo htmlspecialchars($profile['profile_name'], ENT_QUOTES); ?>"
                               title="Delete"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Profile Modal -->
<div id="profile-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4">
        <form method="POST">
            <input type="hidden" name="profile_id" id="profile_id">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 id="modal-title" class="text-lg font-semibold">Create Checkout Profile</h3>
                <button type="button" onclick="closeProfileModal()" class="text-gray-400">&times;</button>
            </div>
            <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                <div><label for="profile_name" class="block text-sm font-medium">Profile Name</label><input type="text" id="profile_name" name="profile_name" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required placeholder="e.g., Combo Offer for Landing Page"></div>
                <div><label for="slug" class="block text-sm font-medium">Slug (Identifier)</label><input type="text" id="slug" name="slug" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" placeholder="auto-generated if left blank"></div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div><label for="delivery_charge_inside" class="block text-sm font-medium">Delivery Inside Dhaka (৳)</label><input type="number" step="0.01" id="delivery_charge_inside" name="delivery_charge_inside" value="60" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                    <div><label for="delivery_charge_outside" class="block text-sm font-medium">Delivery Outside Dhaka (৳)</label><input type="number" step="0.01" id="delivery_charge_outside" name="delivery_charge_outside" value="120" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                </div>
                <div>
                    <label for="products" class="block text-sm font-medium">Select Products for this Offer</label>
                    <select id="products" name="products[]" multiple>
                        <?php foreach($all_products as $product): ?>
                            <option value="<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end p-4 border-t bg-gray-50 rounded-b-xl">
                <button type="button" onclick="closeProfileModal()" class="px-4 py-2 bg-gray-200 rounded-lg mr-2">Cancel</button>
                <button type="submit" name="save_profile" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save Profile</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Profile Modal -->
<div id="delete-profile-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 text-center">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Delete Checkout Profile</h3>
            <p class="text-sm text-gray-600 mb-6" id="delete-profile-message"></p>
            <div class="flex justify-center gap-3">
                <button type="button" id="confirm-delete-profile" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Delete</button>
                <button type="button" id="cancel-delete-profile" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
let tomSelectInstance = null;
let productsSelectEl = null;
let deleteProfileTargetId = null;

function ensureTomSelect() {
    if (!productsSelectEl) {
        productsSelectEl = document.getElementById('products');
    }

    if (!tomSelectInstance && typeof TomSelect !== 'undefined' && productsSelectEl) {
        tomSelectInstance = new TomSelect(productsSelectEl, {
            plugins: ['remove_button'],
            create: false,
            placeholder: 'Select one or more products...'
        });
    }

    return tomSelectInstance;
}

document.addEventListener('DOMContentLoaded', () => {
    ensureTomSelect();

    const deleteModal = document.getElementById('delete-profile-modal');
    const deleteMessage = document.getElementById('delete-profile-message');
    const confirmDeleteBtn = document.getElementById('confirm-delete-profile');
    const cancelDeleteBtn = document.getElementById('cancel-delete-profile');

    if (deleteModal && deleteMessage && confirmDeleteBtn && cancelDeleteBtn) {
        const closeDeleteModal = () => {
            deleteModal.classList.add('hidden');
            deleteProfileTargetId = null;
        };

        document.querySelectorAll('.delete-profile-link').forEach(link => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                deleteProfileTargetId = link.dataset.profileId || null;
                const profileName = link.dataset.profileName || 'this profile';
                deleteMessage.textContent = `Are you sure you want to delete "${profileName}"?`;
                deleteModal.classList.remove('hidden');
            });
        });

        cancelDeleteBtn.addEventListener('click', closeDeleteModal);

        confirmDeleteBtn.addEventListener('click', () => {
            if (!deleteProfileTargetId) {
                closeDeleteModal();
                return;
            }
            window.location.href = `checkout_settings.php?action=delete&id=${encodeURIComponent(deleteProfileTargetId)}`;
        });

        deleteModal.addEventListener('click', (event) => {
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }
});

async function openProfileModal(profile = null) {
    const form = document.querySelector('#profile-modal form');
    form.reset();
    const tomSelect = ensureTomSelect();
    if (tomSelect) {
        tomSelect.clear();
    } else if (productsSelectEl) {
        Array.from(productsSelectEl.options).forEach(option => option.selected = false);
    }
    
    if (profile) {
        document.getElementById('modal-title').innerText = 'Edit Checkout Profile';
        document.getElementById('profile_id').value = profile.id;
        document.getElementById('profile_name').value = profile.profile_name;
        document.getElementById('slug').value = profile.slug;
        document.getElementById('delivery_charge_inside').value = profile.delivery_charge_inside;
        document.getElementById('delivery_charge_outside').value = profile.delivery_charge_outside;
        
        // Fetch product IDs for this profile and set them in TomSelect
        const formData = new FormData();
        formData.append('action', 'get_profile_products');
        formData.append('profile_id', profile.id);

        try {
            const response = await fetch('checkout_settings.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                const selectInstance = ensureTomSelect();
                if (selectInstance) {
                    selectInstance.setValue(data.product_ids);
                } else if (productsSelectEl) {
                    const ids = new Set(data.product_ids.map(String));
                    Array.from(productsSelectEl.options).forEach(option => {
                        option.selected = ids.has(option.value);
                    });
                }
            }
        } catch(e) { console.error("Could not fetch product IDs"); }

    } else {
        document.getElementById('modal-title').innerText = 'Create Checkout Profile';
        document.getElementById('profile_id').value = '';
    }
    document.getElementById('profile-modal').classList.remove('hidden');
}

function closeProfileModal() {
    document.getElementById('profile-modal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
