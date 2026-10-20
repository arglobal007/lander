<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// কাস্টমারদের গ্রুপ করে ডাটা আনা (স্মার্ট অ্যানালিটিক্স কোড)
// এটি ফোন নম্বর দিয়ে কাস্টমার আলাদা করবে এবং মোট কত টাকা কিনেছে তা যোগ করবে
$sql = "SELECT customer_name, phone, 
        COUNT(*) as total_orders, 
        SUM(amount) as total_spent,
        MAX(order_date) as last_order
        FROM orders 
        GROUP BY phone 
        ORDER BY total_spent DESC";

$customers = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customers - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white font-sans">
    <div class="flex h-screen">
        <!-- সাইডবার -->
        <div class="w-64 bg-gray-800 border-r border-gray-700 hidden md:block">
            <div class="p-6">
                <h1 class="text-2xl font-bold text-yellow-500"><i class="fas fa-globe"></i> AR GLOBAL</h1>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="orders.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-shopping-cart mr-3"></i> Orders
                </a>
                <a href="products.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-box-open mr-3"></i> Products
                </a>
                <!-- কাস্টমার পেজ (Active) -->
                <a href="customers.php" class="flex items-center py-3 px-6 bg-gray-700 border-l-4 border-yellow-500 text-white">
                    <i class="fas fa-users mr-3"></i> Customers
                </a>
                <a href="logout.php" class="flex items-center py-3 px-6 text-red-400 hover:bg-gray-700 mt-10">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- মেইন কন্টেন্ট -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="flex justify-between items-center py-4 px-6 bg-gray-800 border-b border-gray-700">
                <h2 class="text-xl font-semibold">Customer Database</h2>
                <button class="bg-blue-600 text-white px-4 py-2 rounded font-bold hover:bg-blue-700">
                    <i class="fas fa-download"></i> Export List
                </button>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-900 p-6">
                <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Customer Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Total Orders</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Total Spent</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Last Active</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if($customers->num_rows > 0): ?>
                                <?php while($row = $customers->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-700 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-white"><?php echo $row['customer_name']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-400"><?php echo $row['phone']; ?></td>
                                    <td class="px-6 py-4">
                                        <span class="bg-blue-900 text-blue-300 px-2 py-1 rounded text-xs font-bold">
                                            <?php echo $row['total_orders']; ?> Orders
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-yellow-500">
                                        ৳ <?php echo number_format($row['total_spent'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-400">
                                        <?php echo date('d M, Y', strtotime($row['last_order'])); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="tel:<?php echo $row['phone']; ?>" class="text-green-500 hover:text-green-400 mr-3" title="Call Now">
                                            <i class="fas fa-phone-alt"></i>
                                        </a>
                                        <a href="#" class="text-blue-500 hover:text-blue-400" title="Send SMS">
                                            <i class="fas fa-comment-dots"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="p-6 text-center text-gray-500">No customers found yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
</body>
</html>