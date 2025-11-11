<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

/**
 * Ensure the specified landing page file includes the auto checkout snippet.
 *
 * @param string $filePath
 * @return bool
 */
function baby_katha_attach_checkout_snippet(string $filePath): bool
{
    if (!is_file($filePath) || !is_writable($filePath)) {
        return false;
    }

    $contents = file_get_contents($filePath);
    if ($contents === false) {
        return false;
    }

    if (strpos($contents, 'baby_katha_render_landing_checkout') !== false
        || strpos($contents, 'checkout_section.php') !== false
        || strpos($contents, 'landing_checkout_helper.php') !== false) {
        return true;
    }

    $snippet = PHP_EOL
        . '<?php' . PHP_EOL
        . "require_once __DIR__ . '/../includes/landing_checkout_helper.php';" . PHP_EOL
        . "baby_katha_render_landing_checkout(__FILE__);" . PHP_EOL
        . '?>' . PHP_EOL;

    $insertPos = stripos($contents, '</body>');
    if ($insertPos !== false) {
        $contents = substr($contents, 0, $insertPos) . $snippet . substr($contents, $insertPos);
    } else {
        $contents .= $snippet;
    }

    return file_put_contents($filePath, $contents) !== false;
}

baby_katha_require_admin(); // ✅ Ensure only logged-in admin can access

$pdo = baby_katha_db();
$landingDir = __DIR__ . '/../landing/';
$landingPages = [];
$scannedEntries = @scandir($landingDir);
if (is_array($scannedEntries)) {
    $landingPages = array_values(array_filter(
        $scannedEntries,
        static function ($entry): bool {
            return is_string($entry) && pathinfo($entry, PATHINFO_EXTENSION) === 'php';
        }
    ));
}

// ✅ Fetch Checkout Profiles
$checkoutProfiles = $pdo->query("SELECT id, profile_name FROM checkout_profiles ORDER BY profile_name ASC")
    ->fetchAll(PDO::FETCH_ASSOC);

// ✅ Fetch existing assignments (landing_page_configs)
$assignments = $pdo->query("SELECT page_filename, checkout_profile_id FROM landing_page_configs")
    ->fetchAll(PDO::FETCH_KEY_PAIR);

// ✅ Handle AJAX Assign Profile (auto save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_profile') {
    $rawFilename = baby_katha_array_string($_POST, 'filename');
    if ($rawFilename === '') {
        echo json_encode(['success' => false, 'message' => 'Invalid landing page filename supplied.']);
        exit;
    }

    $filename = basename($rawFilename);
    $profileIdRaw = $_POST['profile_id'] ?? 0;
    $profileId = is_numeric($profileIdRaw) ? (int)$profileIdRaw : 0;

    // Convert 0 → NULL (for safe DB insert)
    $profileId = $profileId === 0 ? null : $profileId;

    try {
        $stmt = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id)
                               VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE checkout_profile_id = VALUES(checkout_profile_id)");
        $stmt->execute([$filename, $profileId]);

        if ($profileId) {
            $targetFile = $landingDir . $filename;
            baby_katha_attach_checkout_snippet($targetFile);
        }

        echo json_encode(['success' => true, 'message' => 'Profile assigned successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ✅ Handle Delete Landing Page
if (isset($_GET['action'], $_GET['file']) && $_GET['action'] === 'delete') {
    $rawFile = baby_katha_array_string($_GET, 'file');
    if ($rawFile === '') {
        baby_katha_set_flash('error', 'Invalid landing page selection.');
        baby_katha_redirect('admin/landing_pages.php');
        exit;
    }

    $file = basename($rawFile);
    $filePath = $landingDir . $file;

    if (is_file($filePath)) {
        unlink($filePath);
        $pdo->prepare("DELETE FROM landing_page_configs WHERE page_filename = ?")->execute([$file]);
        baby_katha_set_flash('success', 'Landing page deleted successfully!');
    }
    // Redirect back to the admin listing (baby_katha_redirect prepends BASE_URL)
    baby_katha_redirect('admin/landing_pages.php');
    exit;
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="p-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Landing Page Management</h1>
        <a href="edit_landing_page.php?mode=create"
           class="bg-indigo-600 text-white px-4 py-2 rounded-lg shadow hover:bg-indigo-700 transition">
            <i class="fas fa-plus"></i> Create New Page
        </a>
    </div>

    <?php if (empty($landingPages)): ?>
        <div class="p-6 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-700">
            No landing pages found. Click “Create New Page” to start.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto bg-white rounded-xl shadow-md">
            <table class="min-w-full text-sm text-left text-gray-700">
                <thead class="bg-gray-100 text-gray-700 uppercase text-xs">
                    <tr>
                        <th class="px-6 py-3">#</th>
                        <th class="px-6 py-3">File Name</th>
                        <th class="px-6 py-3">Assigned Checkout Profile</th>
                        <th class="px-6 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($landingPages as $file): ?>
                        <tr class="border-b hover:bg-gray-50 transition">
                            <td class="px-6 py-3 font-semibold text-gray-600"><?= $i++; ?></td>
                            <td class="px-6 py-3"><?= htmlspecialchars($file) ?></td>
                            <td class="px-6 py-3">
                                <select data-filename="<?= htmlspecialchars($file) ?>"
                                        class="profile-assign-select border border-gray-300 rounded-md px-2 py-1 
                                               focus:ring-indigo-500 focus:border-indigo-500 w-full">
                                    <option value="0">-- None --</option>
                                    <?php foreach ($checkoutProfiles as $profile): ?>
                                        <option value="<?= $profile['id'] ?>"
                                            <?= (isset($assignments[$file]) && $assignments[$file] == $profile['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($profile['profile_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="px-6 py-3 flex justify-center gap-3">
                                <a href="../landing/<?= urlencode($file) ?>" target="_blank"
                                   class="text-blue-500 hover:text-blue-700" title="Preview">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit_landing_page.php?page=<?= urlencode($file) ?>&mode=edit"
                                   class="text-green-500 hover:text-green-700" title="Edit Page">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="text-red-500 hover:text-red-700 delete-btn"
                                        data-file="<?= htmlspecialchars($file) ?>" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex justify-center items-center">
    <div class="bg-white p-6 rounded-xl shadow-lg w-80 text-center">
        <h3 class="text-lg font-semibold mb-3">Delete Landing Page</h3>
        <p class="text-sm text-gray-600 mb-4" id="deleteMessage"></p>
        <div class="flex justify-center gap-4">
            <button id="confirmDelete" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">Delete</button>
            <button id="cancelDelete" class="bg-gray-300 px-4 py-2 rounded-md hover:bg-gray-400">Cancel</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {

    // ✅ Auto Save on profile select change
    document.querySelectorAll('.profile-assign-select').forEach(select => {
        select.addEventListener('change', async (e) => {
            const filename = e.target.dataset.filename;
            const profile_id = e.target.value;

            const res = await fetch('landing_pages.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'assign_profile',
                    filename,
                    profile_id
                })
            });

            const data = await res.json();
            if (data.success) {
                showToast('✅ ' + data.message, 'success');
            } else {
                showToast('❌ ' + data.message, 'error');
            }
        });
    });

    // ✅ Delete modal logic
    const modal = document.getElementById('deleteModal');
    const confirmBtn = document.getElementById('confirmDelete');
    const cancelBtn = document.getElementById('cancelDelete');
    const message = document.getElementById('deleteMessage');
    let targetFile = '';

    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            targetFile = btn.dataset.file;
            message.textContent = `Are you sure you want to delete "${targetFile}"?`;
            modal.classList.remove('hidden');
        });
    });

    cancelBtn.addEventListener('click', () => modal.classList.add('hidden'));
    confirmBtn.addEventListener('click', () => {
        if (targetFile) window.location.href = `landing_pages.php?action=delete&file=${encodeURIComponent(targetFile)}`;
    });

    // ✅ Simple toast notification
    function showToast(msg, type='info') {
        const toast = document.createElement('div');
        toast.textContent = msg;
        toast.className = `fixed bottom-5 right-5 px-4 py-2 rounded-lg text-white shadow-lg ${
            type === 'success' ? 'bg-green-600' : 'bg-red-600'
        }`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2500);
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
