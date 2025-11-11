<?php
// --- STEP 1: All PHP processing logic must be at the very top ---

// Include database connection FIRST
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = baby_katha_db();

// --- Set upload locations ---
$upload_dir = __DIR__ . '/../storage/uploads/products/';
$upload_url = '/All_Projects/Landing-page/Baby-katha/storage/uploads/products/';

// Ensure the upload directory exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$mediaLibraryImages = [];
$mediaDir = __DIR__ . '/../storage/uploads/media/';
$mediaDirReal = realpath($mediaDir);
if ($mediaDirReal !== false && is_dir($mediaDirReal)) {
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    $mediaEntries = @scandir($mediaDirReal);
    if (is_array($mediaEntries)) {
        foreach ($mediaEntries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = $mediaDirReal . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($fullPath)) {
                continue;
            }
            $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($extension, $imageExtensions, true)) {
                continue;
            }
            $mediaLibraryImages[] = [
                'name' => $entry,
                'url' => rtrim(BASE_URL, '/') . '/storage/uploads/media/' . rawurlencode($entry),
                'modified_at' => filemtime($fullPath) ?: time(),
            ];
        }
    }
}

if (!empty($mediaLibraryImages)) {
usort($mediaLibraryImages, static function (array $a, array $b): int {
    return $b['modified_at'] <=> $a['modified_at'];
});
    $mediaLibraryImages = array_slice($mediaLibraryImages, 0, 24);
}

$categorySuccess = [];
$categoryErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_action'])) {
    $categoryAction = $_POST['category_action'];
    try {
        if ($categoryAction === 'create_category') {
            $categoryName = trim($_POST['category_name'] ?? '');
            if ($categoryName === '') {
                $categoryErrors[] = 'Category name cannot be empty.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                $stmt->execute([$categoryName]);
                $categorySuccess[] = 'Category created successfully.';
            }
        } elseif ($categoryAction === 'update_category') {
            $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
            $categoryName = trim($_POST['category_name'] ?? '');
            if ($categoryId <= 0 || $categoryName === '') {
                $categoryErrors[] = 'Valid category and name are required.';
            } else {
                $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
                $stmt->execute([$categoryName, $categoryId]);
                $categorySuccess[] = 'Category updated successfully.';
            }
        } elseif ($categoryAction === 'delete_category') {
            $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
            if ($categoryId <= 0) {
                $categoryErrors[] = 'Invalid category selected for deletion.';
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE products SET category_id = NULL WHERE category_id = ?')->execute([$categoryId]);
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$categoryId]);
                $pdo->commit();
                $categorySuccess[] = 'Category deleted successfully.';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $categoryErrors[] = 'Database error: ' . $e->getMessage();
    }
}

// --- Handle Add/Edit Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $productIdRaw = $_POST['product_id'] ?? null;
    $product_id = is_numeric($productIdRaw) ? (int)$productIdRaw : null;
    if ($product_id === 0) {
        $product_id = null;
    }

    $name = baby_katha_array_string($_POST, 'name');
    $sku = baby_katha_array_string($_POST, 'sku');

    $categoryRaw = $_POST['category_id'] ?? null;
    $category_id = is_numeric($categoryRaw) ? (int)$categoryRaw : 0;

    $priceRaw = baby_katha_array_string($_POST, 'price');
    $price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;

    $stockRaw = baby_katha_array_string($_POST, 'stock');
    $stock = is_numeric($stockRaw) ? (int)$stockRaw : 0;

    $status = baby_katha_array_string($_POST, 'status');

    $existingImage = baby_katha_array_string($_POST, 'existing_image', '', false);
    $image_path = $existingImage !== '' ? $existingImage : null;
    $selectedMedia = baby_katha_array_string($_POST, 'media_image');
    if ($selectedMedia !== '') {
        $image_path = $selectedMedia;
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // If updating, delete the old image first
        if ($product_id && $image_path) {
            $old_image_file = $upload_dir . basename($image_path);
            if (file_exists($old_image_file)) {
                unlink($old_image_file);
            }
        }
        $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_path = $upload_url . $image_name;
        }
    }

    if ($product_id) { // Update existing product
        $stmt = $pdo->prepare("UPDATE products SET name = ?, sku = ?, category_id = ?, price = ?, stock_quantity = ?, status = ?, image_url = ? WHERE id = ?");
        $stmt->execute([$name, $sku, $category_id, $price, $stock, $status, $image_path, $product_id]);
    } else { // Add new product
        $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, price, stock_quantity, status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $sku, $category_id, $price, $stock, $status, $image_path]);
    }

    header("Location: products.php");
    exit();
}

// --- Handle "Soft Delete" (Archiving) ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    // Update status to 'Archived' instead of permanently deleting
    $stmt = $pdo->prepare("UPDATE products SET status = 'Archived' WHERE id = ?");
    $stmt->execute([$product_id]);

    header("Location: products.php");
    exit();
}


// --- STEP 2: Include the header AFTER all processing is done ---
require_once __DIR__ . '/includes/header.php';


// --- STEP 3: Fetch data for displaying on the page ---

// Fetch products for the table (excluding archived ones)
$products_stmt = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status != 'Archived' ORDER BY p.created_at DESC");
$products = $products_stmt->fetchAll();

// Fetch categories for the modal dropdown
$categories_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $categories_stmt->fetchAll();

$categoryProductCounts = [];
$countStmt = $pdo->query("SELECT category_id, COUNT(*) AS total FROM products WHERE category_id IS NOT NULL GROUP BY category_id");
if ($countStmt) {
    foreach ($countStmt as $row) {
        $categoryProductCounts[(int)$row['category_id']] = (int)$row['total'];
    }
}

// --- NEW: Fetch data for Summary Cards ---
$total_products = $pdo->query("SELECT COUNT(id) FROM products WHERE status != 'Archived'")->fetchColumn();
$total_stock_value = $pdo->query("SELECT SUM(price * stock_quantity) FROM products WHERE status != 'Archived'")->fetchColumn();
$out_of_stock_count = $pdo->query("SELECT COUNT(id) FROM products WHERE stock_quantity = 0 AND status != 'Archived'")->fetchColumn();
$category_count = count($categories); // More efficient than a separate query


// --- Helper Functions ---
function get_status_badge($status) {
    return $status === 'Published' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';
}
function get_stock_badge($stock) {
    return $stock > 0 ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800';
}
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
        <h1 class="text-2xl font-semibold text-gray-900">Product Management</h1>
        <button onclick="openModal()" class="w-full md:w-auto bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700 transition-transform transform hover:scale-105 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 flex items-center justify-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Add New Product
        </button>
    </div>

    <!-- ======================================================= -->
    <!-- ============= NEW: Product Summary Cards ============== -->
    <!-- ======================================================= -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Card 1: Total Products -->
        <div class="bg-white p-5 rounded-xl shadow flex items-center justify-between">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Total Products</h3>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $total_products; ?></p>
            </div>
            <div class="bg-indigo-100 rounded-full p-3">
                <i class="fas fa-boxes text-indigo-600 text-2xl"></i>
            </div>
        </div>
        <!-- Card 2: Total Stock Value -->
        <div class="bg-white p-5 rounded-xl shadow flex items-center justify-between">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Stock Value</h3>
                <p class="text-3xl font-bold text-gray-800 mt-2">৳<?php echo number_format($total_stock_value ?? 0, 0); ?></p>
            </div>
            <div class="bg-green-100 rounded-full p-3">
                <i class="fas fa-dollar-sign text-green-600 text-2xl"></i>
            </div>
        </div>
        <!-- Card 3: Out of Stock -->
        <div class="bg-white p-5 rounded-xl shadow flex items-center justify-between">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Out of Stock</h3>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $out_of_stock_count; ?></p>
            </div>
            <div class="bg-red-100 rounded-full p-3">
                <i class="fas fa-exclamation-circle text-red-600 text-2xl"></i>
            </div>
        </div>
        <!-- Card 4: Categories -->
        <div class="bg-white p-5 rounded-xl shadow flex items-center justify-between">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Categories</h3>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $category_count; ?></p>
            </div>
            <div class="bg-yellow-100 rounded-full p-3">
                <i class="fas fa-tags text-yellow-600 text-2xl"></i>
            </div>
        </div>
    </div>

    <?php if (!empty($categorySuccess)): ?>
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <?php foreach ($categorySuccess as $message): ?>
                <p><?php echo htmlspecialchars($message); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($categoryErrors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <?php foreach ($categoryErrors as $message): ?>
                <p><?php echo htmlspecialchars($message); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900">Add New Category</h2>
            <p class="text-sm text-gray-500 mb-4">Create a label to group similar products.</p>
            <form method="post" class="space-y-4">
                <input type="hidden" name="category_action" value="create_category">
                <div>
                    <label for="new-category-name" class="block text-sm font-medium text-gray-700">Category Name</label>
                    <input type="text" id="new-category-name" name="category_name" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Winter Blankets" required>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-indigo-700">
                    <i class="fas fa-plus"></i>
                    Add Category
                </button>
            </form>
        </div>
        <div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900">Existing Categories</h2>
            <p class="text-sm text-gray-500 mb-4">Rename or delete categories. Deleting a category will mark linked products as Uncategorized.</p>
            <?php if (!empty($categories)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-gray-600">
                        <thead class="text-xs uppercase text-gray-500 border-b">
                            <tr>
                                <th class="py-2 pr-3 text-left">Name</th>
                                <th class="py-2 pr-3 text-center">Products</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td class="py-3 pr-3">
                                        <form method="post" class="flex items-center gap-2">
                                            <input type="hidden" name="category_action" value="update_category">
                                            <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">
                                            <input type="text" name="category_name" value="<?php echo htmlspecialchars($category['name']); ?>" class="flex-1 rounded-lg border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                            <button type="submit" class="text-indigo-600 hover:text-indigo-800 text-xs font-semibold px-2 py-1 rounded">Save</button>
                                        </form>
                                    </td>
                                    <td class="py-3 pr-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                            <?php echo $categoryProductCounts[$category['id']] ?? 0; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <form method="post" onsubmit="return confirm('Delete this category?');" class="inline">
                                            <input type="hidden" name="category_action" value="delete_category">
                                            <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-semibold px-2 py-1 rounded">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-sm text-gray-500">No categories found yet.</p>
            <?php endif; ?>
        </div>
    </div>


    <!-- Filter and Search Bar -->
    <div class="bg-white p-4 rounded-xl shadow-md">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="text" placeholder="Search by product name or SKU..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
            <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                <option value="">All Categories</option>
                <?php foreach($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                <option value="">All Statuses</option>
                <option value="Published">Published</option>
                <option value="Draft">Draft</option>
            </select>
        </div>
    </div>

    <!-- Product Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th class="px-6 py-3">Product</th>
                        <th class="px-6 py-3">Category</th>
                        <th class="px-6 py-3">Price</th>
                        <th class="px-6 py-3">Stock</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-10 text-gray-500">
                                <i class="fas fa-box-open text-4xl mb-3"></i><br>
                                No products found. Add your first product to get started!
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                    <tr class="bg-white border-b hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <img class="w-12 h-12 rounded-lg object-cover bg-gray-100" src="<?php echo $product['image_url'] ? htmlspecialchars($product['image_url']) : 'https://placehold.co/100x100/E2E8F0/4A5568?text=No+Img'; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <div>
                                    <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="text-xs text-gray-500 font-mono">SKU: <?php echo htmlspecialchars($product['sku']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <?php if (!empty($product['category_name'])): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-medium"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-500 text-xs font-medium">Uncategorized</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 font-mono">৳<?php echo number_format($product['price'], 2); ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo get_stock_badge($product['stock_quantity']); ?>">
                                <?php echo $product['stock_quantity'] > 0 ? htmlspecialchars($product['stock_quantity']) . ' in stock' : 'Out of Stock'; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo get_status_badge($product['status']); ?>">
                                <?php echo htmlspecialchars($product['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                             <div class="flex justify-center space-x-4">
                                <button onclick='openModal(<?php echo json_encode($product); ?>)' class="text-indigo-600 hover:text-indigo-900 transition-colors" title="Edit"><i class="fas fa-pencil-alt"></i></button>
                                <button onclick="openDeleteModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>')" class="text-red-600 hover:text-red-900 transition-colors" title="Delete"><i class="fas fa-trash-alt"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Product Modal -->
<div id="product-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden transition-opacity duration-300">
    <div id="modal-content-product" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 transform scale-95 transition-transform duration-300">
        <form method="POST" action="products.php" enctype="multipart/form-data">
            <input type="hidden" name="product_id" id="product_id">
            <input type="hidden" name="existing_image" id="existing_image">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 id="modal-title" class="text-lg font-semibold text-gray-900">Add New Product</h3>
                <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-600 p-2 rounded-full">&times;</button>
            </div>
            <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                <div class="grid md:grid-cols-2 gap-4">
                    <div><label for="name" class="block text-sm font-medium">Product Name</label><input type="text" id="name" name="name" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                    <div><label for="sku" class="block text-sm font-medium">SKU</label><input type="text" id="sku" name="sku" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div><label for="category_id" class="block text-sm font-medium">Category</label><select id="category_id" name="category_id" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm"><?php foreach($categories as $category): ?><option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option><?php endforeach; ?></select></div>
                    <div><label for="status" class="block text-sm font-medium">Status</label><select id="status" name="status" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm"><option value="Published">Published</option><option value="Draft">Draft</option></select></div>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div><label for="price" class="block text-sm font-medium">Price (৳)</label><input type="number" id="price" name="price" step="0.01" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                    <div><label for="stock" class="block text-sm font-medium">Stock</label><input type="number" id="stock" name="stock" class="mt-1 w-full border-gray-300 rounded-lg shadow-sm" required></div>
                </div>
                <div>
                    <label for="image" class="block text-sm font-medium">Product Image</label>
                    <input type="file" id="image" name="image" class="mt-1 w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="mt-2 text-xs text-gray-500">Upload a new image or pick one from the media library below.</p>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="block text-sm font-medium">Use Image from Library</span>
                        <button type="button" id="clear-media-selection" class="text-xs text-gray-500 hover:text-gray-700 underline">Clear selection</button>
                    </div>
                    <?php if (empty($mediaLibraryImages)): ?>
                        <p class="text-xs text-gray-500 border border-dashed border-gray-200 rounded-lg p-3">
                            Your media library is empty. Upload images from the Media Library page to reuse them here.
                        </p>
                    <?php else: ?>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <?php foreach ($mediaLibraryImages as $media): ?>
                                <label class="media-library-option relative block border border-gray-200 rounded-lg overflow-hidden shadow-sm hover:border-indigo-400 focus-within:border-indigo-500 cursor-pointer transition">
                                    <input
                                        type="radio"
                                        name="media_image"
                                        value="<?php echo htmlspecialchars($media['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                        class="media-library-radio sr-only"
                                    >
                                    <img
                                        src="<?php echo htmlspecialchars($media['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($media['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        class="h-28 w-full object-cover"
                                    >
                                    <span class="absolute top-2 right-2 hidden text-[10px] font-semibold text-indigo-700 bg-white/90 px-2 py-0.5 rounded-full shadow" data-selected-indicator>Selected</span>
                                    <div class="px-3 py-2 bg-white text-xs text-gray-600 truncate border-t border-gray-100">
                                        <?php echo htmlspecialchars($media['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center justify-end p-4 border-t bg-gray-50 rounded-b-xl space-x-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300">Cancel</button>
                <button type="submit" name="save_product" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Deletion Confirmation Modal -->
<div id="delete-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden transition-opacity duration-300">
    <div id="modal-content-delete" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 transition-transform duration-300">
        <div class="p-6 text-center">
            <svg class="mx-auto mb-4 text-red-500 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <h3 class="mb-5 text-lg font-normal text-gray-600">Are you sure you want to archive this product?</h3>
            <p class="mb-5 text-sm text-gray-500">Product: <strong id="product-name-to-delete"></strong></p>
            <a id="confirm-delete-link" href="#" class="text-white bg-red-600 hover:bg-red-800 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">
                Yes, I'm sure
            </a>
            <button onclick="closeDeleteModal()" class="text-gray-500 bg-white hover:bg-gray-100 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                No, cancel
            </button>
        </div>
    </div>
</div>

<script>
    // --- All JavaScript remains unchanged as it functions correctly ---
    const productModal = document.getElementById('product-modal');
    const productModalContent = document.getElementById('modal-content-product');
    const modalTitle = document.getElementById('modal-title');
    const productForm = productModal.querySelector('form');
    const deleteModal = document.getElementById('delete-modal');
    const deleteModalContent = document.getElementById('modal-content-delete');
    
    let mediaRadios = [];
    let clearMediaButton = null;

    function setMediaSelectionByUrl(url) {
        mediaRadios.forEach((radio) => {
            radio.checked = url !== '' && radio.value === url;
        });
        updateMediaSelectionUI();
    }

    function openModal(product = null) {
        productForm.reset();
        if (product) {
            modalTitle.innerText = 'Edit Product';
            document.getElementById('product_id').value = product.id;
            document.getElementById('name').value = product.name;
            document.getElementById('sku').value = product.sku;
            document.getElementById('category_id').value = product.category_id;
            document.getElementById('price').value = parseFloat(product.price).toFixed(2);
            document.getElementById('stock').value = product.stock_quantity;
            document.getElementById('status').value = product.status;
            document.getElementById('existing_image').value = product.image_url;
            setMediaSelectionByUrl(product.image_url || '');
        } else {
            modalTitle.innerText = 'Add New Product';
            document.getElementById('product_id').value = '';
            document.getElementById('existing_image').value = '';
            setMediaSelectionByUrl('');
        }
        productModal.classList.remove('hidden');
        setTimeout(() => productModalContent.classList.remove('scale-95'), 10);
    }

    function closeModal() {
        productModalContent.classList.add('scale-95');
        setTimeout(() => productModal.classList.add('hidden'), 200);
    }

    function openDeleteModal(id, name) {
        document.getElementById('product-name-to-delete').innerText = name;
        document.getElementById('confirm-delete-link').href = `products.php?action=delete&id=${id}`;
        deleteModal.classList.remove('hidden');
        setTimeout(() => deleteModalContent.classList.remove('scale-95'), 10);
    }

    function closeDeleteModal() {
        deleteModalContent.classList.add('scale-95');
        setTimeout(() => deleteModal.classList.add('hidden'), 200);
    }

    mediaRadios = document.querySelectorAll('.media-library-radio');
    clearMediaButton = document.getElementById('clear-media-selection');

    function updateMediaSelectionUI() {
        mediaRadios.forEach((radio) => {
            const option = radio.closest('.media-library-option');
            if (!option) {
                return;
            }
            const indicator = option.querySelector('[data-selected-indicator]');
            if (radio.checked) {
                option.classList.add('border-indigo-500', 'ring-2', 'ring-indigo-300');
                if (indicator) {
                    indicator.classList.remove('hidden');
                }
            } else {
                option.classList.remove('border-indigo-500', 'ring-2', 'ring-indigo-300');
                if (indicator) {
                    indicator.classList.add('hidden');
                }
            }
        });
    }

    mediaRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            updateMediaSelectionUI();
        });
    });

    if (clearMediaButton) {
        clearMediaButton.addEventListener('click', () => {
            mediaRadios.forEach((radio) => { radio.checked = false; });
            updateMediaSelectionUI();
        });
    }

    updateMediaSelectionUI();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
