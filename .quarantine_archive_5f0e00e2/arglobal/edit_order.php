<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$success_msg = "";

// অর্ডার আপডেট করা
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['customer_name'];
    $phone = $_POST['phone'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    $sql = "UPDATE orders SET customer_name='$name', phone='$phone', amount='$amount', status='$status' WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        header("Location: orders.php"); // আপডেট হলে অর্ডার লিস্টে ফিরে যাবে
    } else {
        echo "Error updating record: " . $conn->error;
    }
}

// বর্তমান ডাটা নিয়ে আসা (যাতে বক্সে আগে থেকেই লেখা থাকে)
$result = $conn->query("SELECT * FROM orders WHERE id=$id");
$order = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Order - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md border border-gray-700">
        <h2 class="text-2xl font-bold text-yellow-500 mb-6">Edit Order #<?php echo $id; ?></h2>
        
        <form method="post">
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Customer Name</label>
                <input type="text" name="customer_name" value="<?php echo $order['customer_name']; ?>" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Phone</label>
                <input type="text" name="phone" value="<?php echo $order['phone']; ?>" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>

            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Product</label>
                <input type="text" value="<?php echo $order['product']; ?>" disabled class="w-full p-2 bg-gray-600 rounded border border-gray-600 text-gray-400 cursor-not-allowed">
                <small class="text-gray-500">Product cannot be changed</small>
            </div>

            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Amount</label>
                <input type="number" name="amount" value="<?php echo $order['amount']; ?>" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>

            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Status</label>
                <select name="status" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
                    <option value="Pending" <?php if($order['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                    <option value="Processing" <?php if($order['status'] == 'Processing') echo 'selected'; ?>>Processing</option>
                    <option value="Completed" <?php if($order['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
                    <option value="Cancelled" <?php if($order['status'] == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                </select>
            </div>

            <div class="flex justify-between">
                <a href="orders.php" class="text-gray-400 hover:text-white py-2">Cancel</a>
                <button type="submit" class="bg-yellow-500 text-black font-bold py-2 px-6 rounded hover:bg-yellow-600">Update Order</button>
            </div>
        </form>
    </div>
</body>
</html>