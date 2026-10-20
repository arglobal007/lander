<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // ১. ছবি ফোল্ডার থেকে মুছে ফেলা (অপশনাল, কিন্তু ভালো প্র্যাকটিস)
    $query = $conn->query("SELECT image FROM products WHERE id=$id");
    $row = $query->fetch_assoc();
    if (!empty($row['image'])) {
        unlink("uploads/" . $row['image']);
    }

    // ২. ডাটাবেস থেকে মুছে ফেলা
    $conn->query("DELETE FROM products WHERE id=$id");
    
    header("Location: products.php");
} else {
    header("Location: products.php");
}
?>