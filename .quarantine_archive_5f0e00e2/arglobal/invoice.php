<?php
session_start();
include 'db.php';

if (!isset($_GET['id'])) {
    die("Invalid Invoice ID");
}

$id = $_GET['id'];
$order_query = $conn->query("SELECT * FROM orders WHERE id=$id");
$order = $order_query->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $id; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none; }
            body { background: white; color: black; }
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

    <div class="bg-white p-8 rounded shadow-lg w-full max-w-lg border border-gray-200">
        <!-- হেডার -->
        <div class="text-center border-b pb-4 mb-4">
            <h1 class="text-3xl font-bold text-gray-800">AR GLOBAL</h1>
            <p class="text-gray-500 text-sm">Automated E-commerce Business</p>
            <p class="text-gray-500 text-sm">Dhaka, Bangladesh | +8801xxxxxxxxx</p>
        </div>

        <!-- কাস্টমার ইনফো -->
        <div class="flex justify-between mb-6">
            <div>
                <p class="text-gray-600 text-sm">Bill To:</p>
                <h3 class="font-bold text-lg"><?php echo $order['customer_name']; ?></h3>
                <p class="text-gray-600 text-sm"><?php echo $order['phone']; ?></p>
            </div>
            <div class="text-right">
                <p class="text-gray-600 text-sm">Invoice No:</p>
                <h3 class="font-bold text-lg">#INV-<?php echo str_pad($order['id'], 4, '0', STR_PAD_LEFT); ?></h3>
                <p class="text-gray-600 text-sm">Date: <?php echo date('d M, Y', strtotime($order['order_date'])); ?></p>
            </div>
        </div>

        <!-- প্রোডাক্ট টেবিল -->
        <table class="w-full mb-6 border-collapse">
            <thead>
                <tr class="bg-gray-200 text-gray-700">
                    <th class="p-2 text-left text-sm">Item</th>
                    <th class="p-2 text-right text-sm">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="p-2 border-b text-gray-800"><?php echo $order['product']; ?></td>
                    <td class="p-2 border-b text-right font-bold">৳ <?php echo number_format($order['amount'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- টোটাল -->
        <div class="flex justify-between items-center border-t pt-4">
            <h3 class="text-xl font-bold">Total Amount:</h3>
            <h3 class="text-xl font-bold text-blue-600">৳ <?php echo number_format($order['amount'], 2); ?></h3>
        </div>

        <div class="mt-8 text-center text-xs text-gray-400">
            <p>Thank you for shopping with AR GLOBAL!</p>
            <p>Software Developed by AR Automation</p>
        </div>

        <!-- প্রিন্ট বাটন -->
        <div class="mt-6 text-center no-print">
            <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2 rounded font-bold hover:bg-blue-700 shadow">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <a href="orders.php" class="text-gray-500 ml-4 hover:underline">Back to Orders</a>
        </div>
    </div>

</body>
</html>