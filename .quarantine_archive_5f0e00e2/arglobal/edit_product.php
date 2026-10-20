<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$msg = "";

// আপডেট লজিক
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $details = $_POST['details'];
    
    // ছবি আপডেট লজিক
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // নতুন ছবি দিলে ডাটাবেস আপডেট হবে
            $conn->query("UPDATE products SET image='$file_name' WHERE id=$id");
        }
    }

    // বাকি তথ্য আপডেট
    $sql = "UPDATE products SET name='$name', price='$price', stock='$stock', details='$details' WHERE id=$id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: products.php"); // সাকসেস হলে লিস্টে যাবে
    } else {
        $msg = "Error updating product: " . $conn->error;
    }
}

// বর্তমান ডাটা আনা
$result = $conn->query("SELECT * FROM products WHERE id=$id");
$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md border border-gray-700">
        <h2 class="text-2xl font-bold text-yellow-500 mb-6">Edit Product</h2>
        
        <form method="post" enctype="multipart/form-data">
            
            <!-- বর্তমান ছবি প্রিভিউ -->
            <div class="mb-4 text-center">
                <?php if(!empty($product['image'])): ?>
                    <img src="uploads/<?php echo $product['image']; ?>" class="h-20 mx-auto rounded border border-gray-600">
                <?php else: ?>
                    <p class="text-gray-500">No Image</p>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Change Image</label>
                <input type="file" name="image" class="w-full p-2 bg-gray-700 rounded border border-gray-600 text-gray-300">
            </div>

            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Product Name</label>
                <input type="text" name="name" value="<?php echo $product['name']; ?>" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
            </div>
            
            <div class="flex gap-4 mb-4">
                <div class="w-1/2">
                    <label class="block text-gray-400 text-sm mb-2">Price (TK)</label>
                    <input type="number" name="price" value="<?php echo $product['price']; ?>" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
                </div>
                <div class="w-1/2">
                    <label class="block text-gray-400 text-sm mb-2">Stock Qty</label>
                    <input type="number" name="stock" value="<?php echo $product['stock']; ?>" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none">
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Details</label>
                <textarea name="details" class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-yellow-500 outline-none"><?php echo $product['details']; ?></textarea>
            </div>
            
            <div class="flex justify-between">
                <a href="products.php" class="text-gray-400 hover:text-white py-2">Cancel</a>
                <button type="submit" class="bg-yellow-500 text-black font-bold py-2 px-6 rounded hover:bg-yellow-600">Update</button>
            </div>
        </form>
    </div>
</body>
</html>