<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $details = $_POST['details'];
    
    // ছবি আপলোড লজিক
    $image_name = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        $file_name = time() . "_" . basename($_FILES["image"]["name"]); // ইউনিক নাম দেওয়ার জন্য time() যোগ করা হলো
        $target_file = $target_dir . $file_name;
        
        // ছবি ফোল্ডারে সরানো
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_name = $file_name;
        }
    }

    // ডাটাবেসে সেভ করা
    $sql = "INSERT INTO products (name, price, stock, details, image) VALUES ('$name', '$price', '$stock', '$details', '$image_name')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: products.php");
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Product - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md border border-gray-700">
        <h2 class="text-2xl font-bold text-yellow-500 mb-6">Add New Product</h2>
        
        <!-- enctype="multipart/form-data" ছবি আপলোডের জন্য বাধ্যতামূলক -->
        <form method="post" enctype="multipart/form-data">
            
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Product Image</label>
                <input type="file" name="image" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 text-gray-300">
            </div>

            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Product Name</label>
                <input type="text" name="name" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            
            <div class="flex gap-4 mb-4">
                <div class="w-1/2">
                    <label class="block text-gray-400 text-sm mb-2">Price (TK)</label>
                    <input type="number" name="price" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
                </div>
                <div class="w-1/2">
                    <label class="block text-gray-400 text-sm mb-2">Stock Qty</label>
                    <input type="number" name="stock" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Details (Optional)</label>
                <textarea name="details" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none"></textarea>
            </div>
            
            <div class="flex justify-between">
                <a href="products.php" class="text-gray-400 hover:text-white py-2">Cancel</a>
                <button type="submit" class="bg-yellow-500 text-black font-bold py-2 px-6 rounded hover:bg-yellow-600">Save Product</button>
            </div>
        </form>
    </div>
</body>
</html>