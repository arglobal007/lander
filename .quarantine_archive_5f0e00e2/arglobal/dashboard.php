<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// ১. মোট অর্ডার
$total_orders_query = "SELECT COUNT(*) as total FROM orders";
$total_orders = $conn->query($total_orders_query)->fetch_assoc()['total'];

// ২. মোট আয় (Total Revenue)
$total_sales_query = "SELECT SUM(amount) as total FROM orders WHERE status='Completed'";
$total_sales_result = $conn->query($total_sales_query)->fetch_assoc();
$total_sales = $total_sales_result['total'] ?? 0;

// ৩. মোট খরচ (Total Expenses) - নতুন যোগ করা হয়েছে
$total_expenses_query = "SELECT SUM(amount) as total FROM expenses";
$total_expenses_result = $conn->query($total_expenses_query)->fetch_assoc();
$total_expenses = $total_expenses_result['total'] ?? 0;

// ৪. নিট লাভ (Net Profit) - নতুন যোগ করা হয়েছে
$net_profit = $total_sales - $total_expenses;

// ৫. পেন্ডিং অর্ডার
$pending_orders_query = "SELECT COUNT(*) as total FROM orders WHERE status='Pending'";
$pending_orders = $conn->query($pending_orders_query)->fetch_assoc()['total'];

// ৬. রিসেন্ট অর্ডার
$recent_orders = $conn->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - AR GLOBAL</title>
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
                <a href="dashboard.php" class="flex items-center py-3 px-6 bg-gray-700 border-l-4 border-yellow-500 text-white">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="orders.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-shopping-cart mr-3"></i> Orders
                </a>
                <a href="products.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-box-open mr-3"></i> Products
                </a>
                <a href="customers.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-users mr-3"></i> Customers
                </a>
                <!-- Expenses Link Added -->
                <a href="expenses.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-file-invoice-dollar mr-3"></i> Expenses
                </a>
                <a href="logout.php" class="flex items-center py-3 px-6 text-red-400 hover:bg-gray-700 mt-10">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- মেইন কন্টেন্ট -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="flex justify-between items-center py-4 px-6 bg-gray-800 border-b border-gray-700">
                <h2 class="text-xl font-semibold ml-4">Business Overview</h2>
                <div class="flex items-center">
                    <span class="mr-4">Welcome, <span class="text-yellow-500 font-bold"><?php echo $_SESSION['user']; ?></span></span>
                    <div class="h-8 w-8 rounded-full bg-yellow-500 flex items-center justify-center text-black font-bold">AG</div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-900 p-6">
                <!-- কার্ডস -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <!-- Orders -->
                    <div class="bg-gray-800 p-6 rounded-lg shadow-lg border-l-4 border-blue-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-400">Total Orders</p>
                                <h3 class="text-3xl font-bold"><?php echo $total_orders; ?></h3>
                            </div>
                            <i class="fas fa-box text-blue-500 text-3xl opacity-80"></i>
                        </div>
                    </div>
                    
                    <!-- Revenue -->
                    <div class="bg-gray-800 p-6 rounded-lg shadow-lg border-l-4 border-green-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-400">Revenue</p>
                                <h3 class="text-2xl font-bold">৳ <?php echo number_format($total_sales, 2); ?></h3>
                            </div>
                            <i class="fas fa-money-bill-wave text-green-500 text-3xl opacity-80"></i>
                        </div>
                    </div>
                    
                    <!-- Expenses (New) -->
                    <div class="bg-gray-800 p-6 rounded-lg shadow-lg border-l-4 border-red-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-400">Expenses</p>
                                <h3 class="text-2xl font-bold">৳ <?php echo number_format($total_expenses, 2); ?></h3>
                            </div>
                            <i class="fas fa-arrow-down text-red-500 text-3xl opacity-80"></i>
                        </div>
                    </div>

                    <!-- Net Profit (New) -->
                    <div class="bg-gray-800 p-6 rounded-lg shadow-lg border-l-4 border-indigo-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-400">Net Profit</p>
                                <h3 class="text-2xl font-bold text-indigo-400">৳ <?php echo number_format($net_profit, 2); ?></h3>
                            </div>
                            <i class="fas fa-chart-line text-indigo-500 text-3xl opacity-80"></i>
                        </div>
                    </div>
                </div>

                <!-- রিসেন্ট অর্ডার -->
                <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-4 border-b border-gray-700 flex justify-between items-center">
                        <h3 class="font-bold text-lg">Recent Orders</h3>
                        <a href="orders.php" class="bg-yellow-500 text-black px-4 py-1 rounded text-sm font-bold hover:bg-yellow-600">View All</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Order ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700">
                                <?php while($row = $recent_orders->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4">#<?php echo $row['id']; ?></td>
                                    <td class="px-6 py-4 font-bold"><?php echo $row['customer_name']; ?></td>
                                    <td class="px-6 py-4 font-bold">৳ <?php echo $row['amount']; ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full 
                                        <?php echo ($row['status']=='Completed') ? 'bg-green-900 text-green-300' : 'bg-yellow-900 text-yellow-300'; ?>">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>