<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = $_POST['product_id'];
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    
    $name = $_POST['customer_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $status = "Pending";

    $stock_check = $conn->query("SELECT stock FROM products WHERE id=$product_id")->fetch_assoc();
    
    if($stock_check['stock'] > 0){
        $sql = "INSERT INTO orders (customer_name, phone, address, product, amount, status) 
                VALUES ('$name', '$phone', '$address', '$product_name', '$price', '$status')";
        
        if ($conn->query($sql) === TRUE) {
            $conn->query("UPDATE products SET stock = stock - 1 WHERE id=$product_id");
            $success_msg = "অর্ডার সফল হয়েছে! আমরা শীঘ্রই কল করব।";
        } else {
            $error_msg = "সমস্যা হয়েছে, আবার চেষ্টা করুন।";
        }
    } else {
        $error_msg = "দুঃখিত! এই পণ্যটি স্টকে নেই।";
    }
}

$products = $conn->query("SELECT * FROM products WHERE stock > 0 ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AR GLOBAL - Online Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans">

    <!-- Navbar -->
    <nav class="bg-gray-900 text-white p-4 shadow-lg sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold text-yellow-500">AR GLOBAL</h1>
            <a href="shop.php" class="text-white hover:text-yellow-500"><i class="fas fa-home"></i> Home</a>
        </div>
    </nav>

    <!-- Hero -->
    <div class="bg-yellow-500 py-12 text-center text-black">
        <h2 class="text-4xl font-bold mb-2">সেরা পণ্য, সেরা দামে!</h2>
        <p class="text-lg">বিশ্বাস আর আস্থার সাথে কেনাকাটা করুন</p>
    </div>

    <!-- Messages -->
    <?php if(isset($success_msg)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded m-4 text-center">
            <strong class="font-bold">ধন্যবাদ!</strong> <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>
    <?php if(isset($error_msg)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded m-4 text-center">
            <strong class="font-bold">ত্রুটি!</strong> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <!-- Product Grid -->
    <div class="container mx-auto p-6">
        <h3 class="text-2xl font-bold text-gray-800 mb-6 border-l-4 border-yellow-500 pl-4">আমাদের কালেকশন</h3>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php while($row = $products->fetch_assoc()): ?>
            <div class="bg-white rounded-lg shadow-xl overflow-hidden hover:shadow-2xl transition border border-gray-200">
                
                <!-- ছবির সেকশন (আপডেট করা) -->
                <div class="h-56 bg-white flex items-center justify-center overflow-hidden border-b">
                    <?php if(!empty($row['image'])): ?>
                        <img src="uploads/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="text-gray-400 flex flex-col items-center">
                            <i class="fas fa-image text-4xl mb-2"></i>
                            <span>No Image</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="p-6">
                    <h4 class="text-xl font-bold text-gray-800 mb-2"><?php echo $row['name']; ?></h4>
                    <p class="text-gray-600 text-sm mb-4 h-12 overflow-hidden"><?php echo $row['details'] ? $row['details'] : 'সেরা মানের পণ্য।'; ?></p>
                    
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-2xl font-bold text-yellow-600">৳<?php echo $row['price']; ?></span>
                        <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">স্টক: <?php echo $row['stock']; ?></span>
                    </div>

                    <button onclick="openModal('<?php echo $row['id']; ?>', '<?php echo $row['name']; ?>', '<?php echo $row['price']; ?>')" 
                        class="w-full bg-gray-900 text-white font-bold py-2 px-4 rounded hover:bg-yellow-500 hover:text-black transition">
                        অর্ডার করুন
                    </button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <footer class="bg-gray-800 text-white text-center py-6 mt-12">
        <p>&copy; 2026 AR GLOBAL. All rights reserved.</p>
    </footer>

    <!-- Order Modal -->
    <div id="orderModal" class="fixed inset-0 bg-black bg-opacity-60 hidden flex items-center justify-center z-50">
        <div class="bg-white p-8 rounded-lg shadow-2xl w-96 relative transform transition-all scale-100">
            <button onclick="closeModal()" class="absolute top-2 right-4 text-gray-500 hover:text-red-500 text-3xl">&times;</button>
            
            <h3 class="text-xl font-bold text-center mb-4 text-gray-800">অর্ডার কনফার্ম করুন</h3>
            <div class="bg-yellow-100 p-2 rounded mb-4 text-center">
                <p class="text-sm text-gray-600">পণ্য:</p>
                <p class="font-bold text-black text-lg" id="modalProductName"></p>
                <p class="text-yellow-700 font-bold" id="modalProductPriceDisplay"></p>
            </div>
            
            <form method="post">
                <input type="hidden" name="product_id" id="modalProductId">
                <input type="hidden" name="product_name" id="modalProductNameInput">
                <input type="hidden" name="price" id="modalPrice">

                <div class="mb-3">
                    <label class="block text-sm font-bold mb-1 text-gray-700">আপনার নাম</label>
                    <input type="text" name="customer_name" required class="w-full border-2 border-gray-300 p-2 rounded focus:outline-none focus:border-yellow-500">
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-bold mb-1 text-gray-700">মোবাইল নম্বর</label>
                    <input type="tel" name="phone" required class="w-full border-2 border-gray-300 p-2 rounded focus:outline-none focus:border-yellow-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-bold mb-1 text-gray-700">পূর্ণ ঠিকানা</label>
                    <textarea name="address" required placeholder="বাসা নং, রোড, এলাকা..." class="w-full border-2 border-gray-300 p-2 rounded focus:outline-none focus:border-yellow-500 h-20"></textarea>
                </div>
                
                <button type="submit" class="w-full bg-yellow-500 text-black font-bold py-3 rounded hover:bg-yellow-600 shadow-md">
                    অর্ডার কনফার্ম করুন
                </button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id, name, price) {
            document.getElementById('orderModal').classList.remove('hidden');
            document.getElementById('modalProductId').value = id;
            document.getElementById('modalProductName').innerText = name;
            document.getElementById('modalProductNameInput').value = name;
            document.getElementById('modalPrice').value = price;
            document.getElementById('modalProductPriceDisplay').innerText = "মূল্য: ৳" + price;
        }

        function closeModal() {
            document.getElementById('orderModal').classList.add('hidden');
        }
    </script>
</body>
</html>