<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// ফর্ম সাবমিট হলে এই কোড রান করবে
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['customer_name'];
    $phone = $_POST['phone'];
    $product = $_POST['product'];
    $amount = $_POST['amount'];
    $status = "Pending";

    $sql = "INSERT INTO orders (customer_name, phone, product, amount, status) VALUES ('$name', '$phone', '$product', '$amount', '$status')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: orders.php"); // অর্ডার সেভ হলে অর্ডার পেজে নিয়ে যাবে
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Order - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md border border-gray-700">
        <h2 class="text-2xl font-bold text-yellow-500 mb-6">Create New Order</h2>
        
        <form method="post">
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Customer Name</label>
                <input type="text" name="customer_name" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Phone Number</label>
                <input type="text" name="phone" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Product Name</label>
                <input type="text" name="product" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Amount (TK)</label>
                <input type="number" name="amount" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            <div class="flex justify-between">
                <a href="orders.php" class="text-gray-400 hover:text-white py-2">Cancel</a>
                <button type="submit" class="bg-yellow-500 text-black font-bold py-2 px-6 rounded hover:bg-yellow-600">Save Order</button>
            </div>
        </form>
    </div>
</body>
</html>