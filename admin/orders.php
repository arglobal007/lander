<?php
require_once __DIR__ . '/../system/bootstrap.php';
// --- STEP 1: PHP API LOGIC (NO HTML OUTPUT HERE) ---
$pdo = baby_katha_db();

// --- THE ENTIRE PHP API LOGIC SECTION REMAINS UNCHANGED ---
// --- It correctly handles all backend actions (fetch, add, update, delete). ---
if (!empty($_POST['action'])) {
    header('Content-Type: application/json');
    $action = baby_katha_array_string($_POST, 'action');
    if ($action === '') {
        echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
        exit;
    }

    try {
        switch ($action) {
            case 'fetch_orders':
                $search = baby_katha_array_string($_POST, 'search');
                $status_filter = baby_katha_array_string($_POST, 'status');
                $sql = "SELECT 
                            o.*,
                            GROUP_CONCAT(p.name SEPARATOR '||') AS product_names,
                            MAX(COALESCE(lp.id, lp_fallback.id)) AS landing_page_id,
                            MAX(COALESCE(lp.title, lp_fallback.title)) AS landing_title,
                            MAX(COALESCE(lp.filename, lp_fallback.filename, o.source_filename)) AS landing_filename
                        FROM orders AS o
                        LEFT JOIN order_items AS oi ON o.id = oi.order_id
                        LEFT JOIN products AS p ON oi.product_id = p.id
                        LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
                        LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
                        WHERE 1=1";
                $params = [];

                if (!empty($search)) {
                    $sql .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)";
                    $likeSearch = '%' . $search . '%';
                    $params[] = $likeSearch;
                    $params[] = $likeSearch;
                    $params[] = $likeSearch;
                }
                if (!empty($status_filter)) {
                    $sql .= " AND o.status = ?";
                    $params[] = $status_filter;
                }
                $sql .= " GROUP BY o.id ORDER BY o.order_date DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $summary_sql = "SELECT status, COUNT(id) as count FROM orders GROUP BY status";
                $counts = $pdo->query($summary_sql)->fetchAll(PDO::FETCH_KEY_PAIR);

                echo json_encode(['success' => true, 'orders' => $orders, 'summary' => $counts]);
                break;

            case 'fetch_products':
                $stmt = $pdo->query("SELECT id, name, price FROM products WHERE status = 'Published' AND deleted_at IS NULL ORDER BY name ASC");
                echo json_encode(['success' => true, 'products' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
                break;
            
            case 'fetch_order_details':
                $orderIdRaw = $_POST['order_id'] ?? 0;
                $order_id = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;
                $stmt = $pdo->prepare("SELECT id, customer_name, customer_email, customer_phone, shipping_address, order_number FROM orders WHERE id = ?");
                $stmt->execute([$order_id]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($order) {
                    $item_stmt = $pdo->prepare("SELECT product_id FROM order_items WHERE order_id = ?");
                    $item_stmt->execute([$order_id]);
                    $product_ids = $item_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
                    $order['product_ids'] = $product_ids;
                    echo json_encode(['success' => true, 'order' => $order]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Order not found.']);
                }
                break;

            case 'add_order':
                $pdo->beginTransaction();
                $order_number = 'ORD-' . date('ymd') . '-' . strtoupper(uniqid());

                $rawProductIds = $_POST['products'] ?? [];
                if (!is_array($rawProductIds)) {
                    $rawProductIds = [];
                }
                $product_ids = array_map('intval', array_filter(
                    $rawProductIds,
                    static function ($value): bool {
                        return is_numeric($value);
                    }
                ));

                $total_amount = 0.0;
                $prices = [];
                if (!empty($product_ids)) {
                    $in_qs = implode(',', array_fill(0, count($product_ids), '?'));
                    $price_stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($in_qs) AND deleted_at IS NULL");
                    $price_stmt->execute($product_ids);
                    while ($row = $price_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $productId = (int)$row['id'];
                        $productPrice = (float)$row['price'];
                        $prices[$productId] = $productPrice;
                        $total_amount += $productPrice;
                    }
                }

                $customerName = baby_katha_array_string($_POST, 'customer_name');
                $customerEmail = baby_katha_array_string($_POST, 'customer_email');
                $customerPhone = baby_katha_array_string($_POST, 'customer_phone');
                $shippingAddress = baby_katha_array_string($_POST, 'shipping_address', '', false);

                $stmt = $pdo->prepare("INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, shipping_address, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$order_number, $customerName, $customerEmail, $customerPhone, $shippingAddress, $total_amount, 'Pending']);
                $order_id = (int)$pdo->lastInsertId();

                if (!empty($product_ids)) {
                    $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (?, ?, 1, ?)");
                    foreach ($product_ids as $product_id) {
                        if (!array_key_exists($product_id, $prices)) {
                            continue;
                        }
                        $item_stmt->execute([$order_id, $product_id, $prices[$product_id]]);
                    }
                }
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'New order created!']);
                break;
            
            case 'update_order':
                $pdo->beginTransaction();
                $orderIdRaw = $_POST['order_id'] ?? 0;
                $order_id = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;

                $rawProductIds = $_POST['products'] ?? [];
                if (!is_array($rawProductIds)) {
                    $rawProductIds = [];
                }
                $product_ids = array_map('intval', array_filter(
                    $rawProductIds,
                    static function ($value): bool {
                        return is_numeric($value);
                    }
                ));

                $total_amount = 0.0;
                $prices = [];
                if (!empty($product_ids)) {
                    $in_qs = implode(',', array_fill(0, count($product_ids), '?'));
                    $price_stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($in_qs) AND deleted_at IS NULL");
                    $price_stmt->execute($product_ids);
                    while ($row = $price_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $productId = (int)$row['id'];
                        $productPrice = (float)$row['price'];
                        $prices[$productId] = $productPrice;
                        $total_amount += $productPrice;
                    }
                }

                $customerName = baby_katha_array_string($_POST, 'customer_name');
                $customerEmail = baby_katha_array_string($_POST, 'customer_email');
                $customerPhone = baby_katha_array_string($_POST, 'customer_phone');
                $shippingAddress = baby_katha_array_string($_POST, 'shipping_address', '', false);

                $stmt = $pdo->prepare("UPDATE orders SET customer_name=?, customer_email=?, customer_phone=?, shipping_address=?, total_amount=? WHERE id=?");
                $stmt->execute([$customerName, $customerEmail, $customerPhone, $shippingAddress, $total_amount, $order_id]);

                $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order_id]);

                if (!empty($product_ids)) {
                    $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (?, ?, 1, ?)");
                    foreach ($product_ids as $product_id) {
                        if (!array_key_exists($product_id, $prices)) {
                            continue;
                        }
                        $item_stmt->execute([$order_id, $product_id, $prices[$product_id]]);
                    }
                }
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Order updated successfully!']);
                break;

            case 'update_status':
                $status = baby_katha_array_string($_POST, 'status');
                $orderIdRaw = $_POST['order_id'] ?? 0;
                $order_id = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$status, $order_id]);
                echo json_encode(['success' => true, 'message' => 'Order status updated!']);
                break;
            
            case 'delete_order':
                $orderIdRaw = $_POST['order_id'] ?? 0;
                $order_id = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order_id]);
                $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$order_id]);
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Order deleted successfully!']);
                break;

            case 'bulk_delete_orders':
                $rawIds = $_POST['order_ids'] ?? [];
                if (!is_array($rawIds)) {
                    $rawIds = [];
                }
                $orderIds = array_values(array_unique(array_filter(
                    array_map(static function ($id) {
                        return is_numeric($id) ? (int)$id : 0;
                    }, $rawIds),
                    static function ($id) {
                        return $id > 0;
                    }
                )));

                if (empty($orderIds)) {
                    echo json_encode(['success' => false, 'message' => 'Select at least one order to delete.']);
                    break;
                }

                $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM order_items WHERE order_id IN ($placeholders)")->execute($orderIds);
                $pdo->prepare("DELETE FROM orders WHERE id IN ($placeholders)")->execute($orderIds);
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Selected orders deleted successfully!']);
                break;
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
    }
    exit();
}

// --- STEP 2: HTML STRUCTURE ---
require_once __DIR__ . '/includes/header.php';
?>

<!-- UI Elements (Unchanged) -->
<div id="toast-container" class="fixed top-5 right-5 z-[100] space-y-2"></div>
<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
        <h1 class="text-2xl font-semibold text-gray-900">Order Management</h1>
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <button onclick="openAddModal()" class="flex-1 sm:flex-none bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700 transition-transform transform hover:scale-105">
                <i class="fas fa-plus mr-2"></i> Add New Order
            </button>
            <button id="bulk-delete-btn" onclick="handleBulkDelete()" class="flex-1 sm:flex-none bg-red-50 text-red-600 font-semibold px-4 py-2 rounded-lg border border-red-200 hover:bg-red-100 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                Delete Selected
            </button>
        </div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-xl shadow"><h3 class="text-sm font-medium text-gray-500">Total Orders</h3><p id="summary-total" class="text-3xl font-bold text-gray-800 mt-2">0</p></div>
        <div class="bg-white p-4 rounded-xl shadow"><h3 class="text-sm font-medium text-yellow-500">Pending</h3><p id="summary-pending" class="text-3xl font-bold text-yellow-500 mt-2">0</p></div>
        <div class="bg-white p-4 rounded-xl shadow"><h3 class="text-sm font-medium text-blue-500">Shipped</h3><p id="summary-shipped" class="text-3xl font-bold text-blue-500 mt-2">0</p></div>
        <div class="bg-white p-4 rounded-xl shadow"><h3 class="text-sm font-medium text-green-500">Delivered</h3><p id="summary-delivered" class="text-3xl font-bold text-green-500 mt-2">0</p></div>
        <div class="bg-white p-4 rounded-xl shadow"><h3 class="text-sm font-medium text-red-500">Cancelled</h3><p id="summary-cancelled" class="text-3xl font-bold text-red-500 mt-2">0</p></div>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-md">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="text" id="search-input" placeholder="Search by Order ID, Name, or Number..." class="md:col-span-2 w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <select id="status-filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option><option value="Processing">Processing</option><option value="Shipped">Shipped</option><option value="Delivered">Delivered</option><option value="Cancelled">Cancelled</option>
            </select>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto relative">
             <div id="table-loader" class="absolute inset-0 bg-white bg-opacity-75 flex items-center justify-center hidden"><i class="fas fa-spinner fa-spin text-3xl text-indigo-600"></i></div>
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr><th class="px-4 py-3 w-10"><input type="checkbox" id="select-all-checkbox" onclick="toggleSelectAll(this)" class="rounded border-gray-300 text-indigo-600"></th><th class="px-6 py-3">Order ID</th><th class="px-6 py-3">Customer</th><th class="px-6 py-3">Product(s)</th><th class="px-6 py-3">Landing Page</th><th class="px-6 py-3">Total</th><th class="px-6 py-3">Date</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-center">Actions</th></tr>
                </thead>
                <tbody id="order-table-body"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===================================================================================== -->
<!-- ======================= NEW PROFESSIONAL ADD/EDIT ORDER MODAL ======================= -->
<!-- ===================================================================================== -->
<div id="add-order-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60 hidden">
    <div class="bg-gray-50 rounded-xl shadow-2xl w-full max-w-3xl mx-4 transform transition-all" onclick="event.stopPropagation()">
        <form id="add-order-form" class="w-full">
            <input type="hidden" name="order_id" id="edit-order-id">
            
            <!-- MODAL HEADER -->
            <div class="flex justify-between items-center p-5 border-b border-gray-200">
                <div>
                    <h3 id="modal-title" class="text-xl font-semibold text-gray-800">Create a New Order</h3>
                    <p id="modal-subtitle" class="text-sm text-gray-500">Fill in the customer and product details below</p>
                </div>
                <button type="button" onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600 p-2 rounded-full">&times;</button>
            </div>
            
            <!-- MODAL BODY -->
            <div class="p-6 max-h-[70vh] overflow-y-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <!-- LEFT COLUMN: CUSTOMER DETAILS -->
                    <div class="space-y-6">
                        <h4 class="text-lg font-medium text-gray-700 border-b pb-2">Customer Information</h4>
                        <div>
                            <label for="customer_name" class="text-sm font-medium text-gray-600">Full Name</label>
                            <div class="relative mt-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-user text-gray-400"></i></span>
                                <input type="text" name="customer_name" placeholder="e.g., John Doe" class="pl-10 w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            </div>
                        </div>
                        <div>
                            <label for="customer_phone" class="text-sm font-medium text-gray-600">Phone Number</label>
                             <div class="relative mt-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-phone text-gray-400"></i></span>
                                <input type="tel" name="customer_phone" placeholder="e.g., 01700000000" class="pl-10 w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            </div>
                        </div>
                        <div>
                            <label for="customer_email" class="text-sm font-medium text-gray-600">Email Address <span class="text-xs text-gray-400">(Optional)</span></label>
                             <div class="relative mt-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-envelope text-gray-400"></i></span>
                                <input type="email" name="customer_email" placeholder="e.g., john.doe@example.com" class="pl-10 w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>
                        <div>
                            <label for="shipping_address" class="text-sm font-medium text-gray-600">Shipping Address</label>
                            <div class="relative mt-1">
                               <span class="absolute top-3 left-0 flex items-center pl-3"><i class="fas fa-map-marker-alt text-gray-400"></i></span>
                               <textarea name="shipping_address" rows="3" placeholder="Enter full shipping address" class="pl-10 w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: PRODUCT SELECTION -->
                    <div class="space-y-6">
                         <h4 class="text-lg font-medium text-gray-700 border-b pb-2">Select Products</h4>
                         <div id="product-list-container" class="space-y-3 p-3 bg-white border border-gray-200 rounded-lg max-h-96 overflow-y-auto">
                            <!-- Product checkboxes will be injected here by JavaScript -->
                            <p class="text-center text-gray-500">Loading products...</p>
                         </div>
                    </div>
                </div>
            </div>

            <!-- MODAL FOOTER -->
            <div class="flex items-center justify-end p-5 border-t border-gray-200 bg-gray-100 rounded-b-xl">
                <button type="button" onclick="closeAddModal()" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 mr-3">Cancel</button>
                <button type="submit" id="modal-submit-btn" class="px-5 py-2.5 bg-indigo-600 text-white font-semibold rounded-lg shadow-md hover:bg-indigo-700 transition-colors">Create Order</button>
            </div>
        </form>
    </div>
</div>



<!-- Other Modals (View, Delete) - Unchanged -->
<div id="view-order-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden"></div>
<div id="delete-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 p-6 text-center">
        <svg class="mx-auto mb-4 text-red-500 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        <h3 class="mb-5 text-lg font-normal text-gray-600">Are you sure you want to delete this order?</h3>
        <button id="confirm-delete-btn" class="text-white bg-red-600 hover:bg-red-800 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2">Yes, I'm sure</button>
        <button onclick="closeDeleteModal()" class="text-gray-500 bg-white hover:bg-gray-100 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5">No, cancel</button>
    </div>
</div>


<script>
// --- GLOBAL ELEMENTS & STATE ---
const elements = {
    searchInput: document.getElementById('search-input'), statusFilter: document.getElementById('status-filter'),
    tableBody: document.getElementById('order-table-body'), tableLoader: document.getElementById('table-loader'),
    addModal: document.getElementById('add-order-modal'), deleteModal: document.getElementById('delete-modal'),
    viewModal: document.getElementById('view-order-modal'), 
    addOrderForm: document.getElementById('add-order-form'),
    bulkDeleteBtn: document.getElementById('bulk-delete-btn'),
    // NEW: Reference to the new product list container
    productListContainer: document.getElementById('product-list-container')
};
// Global state to hold product data to avoid re-fetching
let allProducts = [];
const selectedOrderIds = new Set();


// --- CORE FUNCTION: FETCH & RENDER ORDERS (Unchanged) ---
async function fetchAndRenderOrders() {
    elements.tableLoader.classList.remove('hidden');
    const formData = new FormData();
    formData.append('action', 'fetch_orders');
    formData.append('search', elements.searchInput.value);
    formData.append('status', elements.statusFilter.value);

    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) { renderUI(data); } else { showToast(data.message, 'error'); }
    } catch (error) { showToast('An error occurred while fetching orders.', 'error'); } 
    finally { elements.tableLoader.classList.add('hidden'); }
}

// --- UI RENDER FUNCTIONS (Unchanged) ---
function renderUI(data) {
    selectedOrderIds.clear();
    renderTable(data.orders);
    updateSummary(data.summary);
    updateBulkDeleteButton();
}

function renderTable(orders) {
    if (orders.length === 0) {
        elements.tableBody.innerHTML = '<tr><td colspan="9" class="text-center p-6 text-gray-500">No orders found.</td></tr>';
        const master = document.getElementById('select-all-checkbox');
        if (master) {
            master.checked = false;
            master.indeterminate = false;
        }
        return;
    }
    elements.tableBody.innerHTML = orders.map(order => {
        const products = order.product_names ? order.product_names.split('||') : ['N/A'];
        const productDisplay = `${products[0]} ${products.length > 1 ? `<span class="text-xs text-gray-500">+${products.length - 1} more</span>` : ''}`;
        const orderDate = new Date(order.order_date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
        const isChecked = selectedOrderIds.has(order.id) ? 'checked' : '';
        const landingTitle = order.landing_title || 'Unattributed';
        const landingSlug = order.landing_filename || '—';
        
        return `
            <tr class="bg-white border-b hover:bg-gray-50 text-sm">
                <td class="px-4 py-4">
                    <input type="checkbox" class="order-checkbox rounded border-gray-300 text-indigo-600" value="${order.id}" onchange="toggleOrderSelection(this)" ${isChecked}>
                </td>
                <td class="px-6 py-4 font-mono text-gray-900">${order.order_number}</td>
                <td class="px-6 py-4">
                    <div class="font-medium">${order.customer_name}</div>
                    <div class="text-xs text-gray-500">${order.customer_phone}</div>
                    <div class="text-xs text-gray-500 truncate" style="max-width: 150px;">${order.shipping_address}</div>
                </td>
                <td class="px-6 py-4">${productDisplay}</td>
                <td class="px-6 py-4">
                    <div class="font-medium text-gray-900">${landingTitle}</div>
                    <div class="text-xs text-gray-500 truncate" title="${landingSlug}">${landingSlug}</div>
                </td>
                <td class="px-6 py-4 font-mono">৳${parseFloat(order.total_amount).toFixed(2)}</td>
                <td class="px-6 py-4">${orderDate}</td>
                <td class="px-6 py-4">
                    <select onchange="updateStatus(this, ${order.id})" class="text-xs font-semibold border-none rounded-full p-1 pr-7 focus:ring-2 focus:ring-indigo-500 ${getStatusBadgeClass(order.status)}">
                        ${['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'].map(s => `<option value="${s}" ${order.status === s ? 'selected' : ''}>${s}</option>`).join('')}
                    </select>
                </td>
                <td class="px-6 py-4 text-center">
                    <div class="flex items-center justify-center space-x-4">
                        <button onclick='openViewModal(${JSON.stringify(order)})' title="View" class="text-indigo-600 hover:text-indigo-800"><i class="fas fa-eye"></i></button>
                        <button onclick="openEditModal(${order.id})" title="Edit" class="text-blue-600 hover:text-blue-800"><i class="fas fa-pencil-alt"></i></button>
                        <button onclick="sendToCourier(${order.id})" title="Send" class="text-green-600 hover:text-green-800"><i id="send-icon-${order.id}" class="fas fa-truck"></i></button>
                        <button onclick="openDeleteModal(${order.id})" title="Delete" class="text-red-600 hover:text-red-800"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </td>
            </tr>`;
    }).join('');
    updateSelectAllState();
}
function updateSummary(summary) { /* Unchanged */
    const total = Object.values(summary).reduce((sum, count) => sum + count, 0);
    document.getElementById('summary-total').textContent = total;
    document.getElementById('summary-pending').textContent = summary.Pending || 0;
    document.getElementById('summary-shipped').textContent = summary.Shipped || 0;
    document.getElementById('summary-delivered').textContent = summary.Delivered || 0;
    document.getElementById('summary-cancelled').textContent = summary.Cancelled || 0;
}

function updateBulkDeleteButton() {
    if (!elements.bulkDeleteBtn) {
        return;
    }
    const count = selectedOrderIds.size;
    elements.bulkDeleteBtn.disabled = count === 0;
    elements.bulkDeleteBtn.textContent = count > 0 ? `Delete Selected (${count})` : 'Delete Selected';
}

function toggleOrderSelection(checkbox) {
    const id = parseInt(checkbox.value, 10);
    if (Number.isNaN(id)) {
        return;
    }
    if (checkbox.checked) {
        selectedOrderIds.add(id);
    } else {
        selectedOrderIds.delete(id);
    }
    updateSelectAllState();
    updateBulkDeleteButton();
}

function toggleSelectAll(masterCheckbox) {
    const checkboxes = document.querySelectorAll('.order-checkbox');
    if (checkboxes.length === 0) {
        masterCheckbox.checked = false;
        masterCheckbox.indeterminate = false;
        return;
    }
    selectedOrderIds.clear();
    checkboxes.forEach(cb => {
        cb.checked = masterCheckbox.checked;
        if (masterCheckbox.checked) {
            const id = parseInt(cb.value, 10);
            if (!Number.isNaN(id)) {
                selectedOrderIds.add(id);
            }
        }
    });
    updateSelectAllState();
    updateBulkDeleteButton();
}

function updateSelectAllState() {
    const master = document.getElementById('select-all-checkbox');
    if (!master) {
        return;
    }
    const checkboxes = document.querySelectorAll('.order-checkbox');
    if (checkboxes.length === 0) {
        master.checked = false;
        master.indeterminate = false;
        return;
    }
    const checkedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
    master.checked = checkedCount === checkboxes.length;
    master.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
}

async function handleBulkDelete() {
    if (selectedOrderIds.size === 0) {
        return;
    }
    if (!confirm(`Delete ${selectedOrderIds.size} selected order(s)? This cannot be undone.`)) {
        return;
    }
    const button = elements.bulkDeleteBtn;
    if (!button) {
        return;
    }
    const originalLabel = button.textContent;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';

    const formData = new FormData();
    formData.append('action', 'bulk_delete_orders');
    selectedOrderIds.forEach(id => formData.append('order_ids[]', id));

    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');
            selectedOrderIds.clear();
            await fetchAndRenderOrders();
        } else {
            showToast(data.message || 'Failed to delete orders.', 'error');
        }
    } catch (error) {
        showToast('An error occurred while deleting orders.', 'error');
    } finally {
        button.innerHTML = originalLabel;
        updateBulkDeleteButton();
    }
}

// --- SUBMIT HANDLER (Unchanged logic) ---
elements.addOrderForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = document.getElementById('modal-submit-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

    const formData = new FormData(this);
    const orderId = formData.get('order_id');
    
    const action = orderId ? 'update_order' : 'add_order';
    formData.append('action', action);
    
    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if(data.success) {
            closeAddModal();
            fetchAndRenderOrders();
        }
    } catch(e) { 
        showToast(`Error ${action === 'add_order' ? 'adding' : 'updating'} order.`, 'error'); 
    } finally {
        submitBtn.disabled = false;
        // The text will be reset by openAddModal/openEditModal
    }
});


// --- EVENT LISTENERS (Unchanged)---
elements.searchInput.addEventListener('input', () => debounce(fetchAndRenderOrders, 400)());
elements.statusFilter.addEventListener('change', fetchAndRenderOrders);
document.addEventListener('DOMContentLoaded', () => {
    fetchAndRenderOrders();
    // Fetch products once on page load for the modal
    loadProductsIntoState(); 
});

// --- MODAL & UTILITY FUNCTIONS ---

// --- NEW HELPER: Fetch products and store them in the `allProducts` array ---
async function loadProductsIntoState() {
    if (allProducts.length > 0) return Promise.resolve();
    
    const formData = new FormData();
    formData.append('action', 'fetch_products');
    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            allProducts = data.products; // Store products in our global state
        } else {
            elements.productListContainer.innerHTML = '<p class="text-red-500">Could not load products.</p>';
        }
    } catch (e) {
        elements.productListContainer.innerHTML = '<p class="text-red-500">Error loading products.</p>';
    }
}

// --- NEW HELPER: Render the product checklist from the `allProducts` array ---
function renderProductChecklist(selectedIds = []) {
    if(allProducts.length === 0) {
         elements.productListContainer.innerHTML = '<p class="text-center text-gray-500">No products available.</p>';
         return;
    }

    elements.productListContainer.innerHTML = allProducts.map(p => `
        <label for="product-${p.id}" class="flex items-center p-3 rounded-lg hover:bg-indigo-50 cursor-pointer transition-colors">
            <input type="checkbox" id="product-${p.id}" name="products[]" value="${p.id}" 
                   class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                   ${selectedIds.includes(String(p.id)) ? 'checked' : ''}>
            <span class="ml-3 text-sm font-medium text-gray-800">${p.name}</span>
            <span class="ml-auto text-sm text-gray-500">৳${parseFloat(p.price).toFixed(2)}</span>
        </label>
    `).join('');
}


// --- MODIFIED: Open modal in "Add" mode ---
async function openAddModal() {
    await loadProductsIntoState(); // Ensure products are loaded
    
    // Reset form and render checklist with nothing selected
    elements.addOrderForm.reset();
    renderProductChecklist(); 
    
    document.getElementById('modal-title').textContent = 'Create a New Order';
    document.getElementById('modal-subtitle').textContent = 'Fill in the customer and product details below';
    document.getElementById('modal-submit-btn').textContent = 'Create Order';
    document.getElementById('edit-order-id').value = ''; 
    
    elements.addModal.classList.remove('hidden');
}

// --- MODIFIED: Open modal in "Edit" mode ---
async function openEditModal(orderId) {
    await loadProductsIntoState(); // Ensure products are loaded

    const formData = new FormData();
    formData.append('action', 'fetch_order_details');
    formData.append('order_id', orderId);

    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            const order = data.order;
            const form = elements.addOrderForm;

            document.getElementById('modal-title').textContent = `Edit Order`;
            document.getElementById('modal-subtitle').textContent = `Updating details for order #${order.order_number}`;
            document.getElementById('modal-submit-btn').textContent = 'Update Order';
            
            // Populate form fields
            form.querySelector('[name="order_id"]').value = order.id;
            form.querySelector('[name="customer_name"]').value = order.customer_name;
            form.querySelector('[name="customer_email"]').value = order.customer_email || '';
            form.querySelector('[name="customer_phone"]').value = order.customer_phone;
            form.querySelector('[name="shipping_address"]').value = order.shipping_address;
            
            // Render checklist with the correct products checked
            renderProductChecklist(order.product_ids);

            elements.addModal.classList.remove('hidden');
        } else {
            showToast(data.message, 'error');
        }
    } catch(e) {
        showToast('Failed to fetch order details.', 'error');
    }
}


function closeAddModal() { 
    elements.addOrderForm.reset(); 
    elements.addModal.classList.add('hidden'); 
}

function openDeleteModal(id) { /* Unchanged */
    elements.deleteModal.classList.remove('hidden');
    document.getElementById('confirm-delete-btn').onclick = () => handleDelete(id);
}
function closeDeleteModal() { /* Unchanged */
    elements.deleteModal.classList.add('hidden'); 
}

function openViewModal(order) { /* Unchanged */
    const products = order.product_names ? order.product_names.split('||') : ['N/A'];
    const productsHtml = products.map(p => `<li class="text-sm text-gray-600">${p}</li>`).join('');
    const landingTitle = order.landing_title || 'Unattributed';
    const landingSlug = order.landing_filename || '—';
    
    elements.viewModal.innerHTML = `
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4">
            <div class="flex justify-between items-center p-4 border-b"><h3 class="text-lg font-semibold">Order Details: ${order.order_number}</h3><button type="button" onclick="closeViewModal()" class="text-gray-400">&times;</button></div>
            <div class="p-6 grid grid-cols-2 gap-4">
                <div><strong class="block text-sm">Customer:</strong> ${order.customer_name}</div>
                <div><strong class="block text-sm">Phone:</strong> ${order.customer_phone}</div>
                <div class="col-span-2"><strong class="block text-sm">Landing Page:</strong>
                    <div class="text-sm text-gray-700">${landingTitle}</div>
                    <div class="text-xs text-gray-500">${landingSlug}</div>
                </div>
                <div class="col-span-2"><strong class="block text-sm">Address:</strong> ${order.shipping_address}</div>
                <div class="col-span-2"><strong class="block text-sm">Products:</strong><ul class="list-disc list-inside mt-1">${productsHtml}</ul></div>
                <div><strong class="block text-sm">Total:</strong> ৳${parseFloat(order.total_amount).toFixed(2)}</div>
                <div><strong class="block text-sm">Status:</strong> <span class="px-2 py-1 text-xs font-semibold rounded-full ${getStatusBadgeClass(order.status)}">${order.status}</span></div>
            </div>
            <div class="flex items-center justify-end p-4 border-t"><button type="button" onclick="closeViewModal()" class="px-4 py-2 bg-gray-200 rounded-lg">Close</button></div>
        </div>
    `;
    elements.viewModal.classList.remove('hidden');
}
function closeViewModal() { /* Unchanged */
    elements.viewModal.classList.add('hidden'); 
}

let debounceTimer;
const debounce = (func, delay) => { return (...args) => { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => func.apply(this, args), delay); }; };

function showToast(message, type = 'success') { /* Unchanged */
    const toastContainer = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `p-4 rounded-lg text-white shadow-lg transform transition-all duration-300 translate-x-full ${type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'}`;
    toast.innerText = message;
    toastContainer.appendChild(toast);
    setTimeout(() => toast.classList.remove('translate-x-full'), 100);
    setTimeout(() => { toast.classList.add('translate-x-full'); setTimeout(() => toast.remove(), 300); }, 4000);
}


// --- Full functions (Unchanged) ---
async function updateStatus(selectElement, orderId) { /* Unchanged */
    selectElement.disabled = true;
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('order_id', orderId);
    formData.append('status', selectElement.value);
    
    try {
        const response = await fetch('orders.php', { method: 'POST', body: formData });
        const data = await response.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if(data.success) fetchAndRenderOrders(); // Refresh table and summary
    } catch(e) { showToast('Error updating status.', 'error'); } 
    finally { selectElement.disabled = false; }
}

function handleDelete(orderId) { /* Unchanged */
    const formData = new FormData();
    formData.append('action', 'delete_order');
    formData.append('order_id', orderId);

    fetch('orders.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showToast(data.message, data.success ? 'success' : 'error');
            if(data.success) {
                closeDeleteModal();
                fetchAndRenderOrders();
            }
        });
}

function sendToCourier(orderId) { /* Unchanged */
    const icon = document.getElementById(`send-icon-${orderId}`);
    icon.className = 'fas fa-spinner fa-spin';
    showToast('Sending order to courier...');

    setTimeout(() => {
        const isSuccess = Math.random() > 0.2;
        if (isSuccess) {
            showToast('Order sent successfully!', 'success');
            icon.className = 'fas fa-check-circle text-green-500';
        } else {
            showToast('Courier API failed. Please try again.', 'error');
            icon.className = 'fas fa-truck';
        }
    }, 1500);
}
function getStatusBadgeClass(status) { /* Unchanged */
    const classes = { 'Delivered': 'bg-green-100 text-green-800', 'Processing': 'bg-indigo-100 text-indigo-800', 'Shipped': 'bg-blue-100 text-blue-800', 'Pending': 'bg-yellow-100 text-yellow-800', 'Cancelled': 'bg-red-100 text-red-800' };
    return classes[status] || 'bg-gray-100 text-gray-800';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


