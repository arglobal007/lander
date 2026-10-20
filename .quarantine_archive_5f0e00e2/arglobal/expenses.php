<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$expenses = $conn->query("SELECT * FROM expenses ORDER BY date DESC");
$total_expense_query = "SELECT SUM(amount) as total FROM expenses";
$total_expense = $conn->query($total_expense_query)->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Expenses - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white font-sans">
    <div class="flex h-screen">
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
                <a href="customers.php" class="flex items-center py-3 px-6 text-gray-400 hover:bg-gray-700 hover:text-white transition">
                    <i class="fas fa-users mr-3"></i> Customers
                </a>
                <!-- Active Expense Link -->
                <a href="expenses.php" class="flex items-center py-3 px-6 bg-gray-700 border-l-4 border-yellow-500 text-white">
                    <i class="fas fa-file-invoice-dollar mr-3"></i> Expenses
                </a>
                <a href="logout.php" class="flex items-center py-3 px-6 text-red-400 hover:bg-gray-700 mt-10">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="flex justify-between items-center py-4 px-6 bg-gray-800 border-b border-gray-700">
                <h2 class="text-xl font-semibold">Expense Management</h2>
                <a href="add_expense.php" class="bg-red-500 text-white px-4 py-2 rounded font-bold hover:bg-red-600">
                    <i class="fas fa-plus"></i> Add Expense
                </a>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-900 p-6">
                <div class="mb-6 bg-red-900 border border-red-700 p-4 rounded-lg flex justify-between items-center">
                    <h3 class="text-xl font-bold text-red-200">Total Expenses</h3>
                    <h3 class="text-2xl font-bold text-white">৳ <?php echo number_format($total_expense, 2); ?></h3>
                </div>

                <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Reason</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php while($row = $expenses->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-700 transition">
                                <td class="px-6 py-4"><?php echo $row['reason']; ?></td>
                                <td class="px-6 py-4 text-red-400 font-bold">৳ <?php echo $row['amount']; ?></td>
                                <td class="px-6 py-4 text-gray-400"><?php echo $row['date']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
</body>
</html>