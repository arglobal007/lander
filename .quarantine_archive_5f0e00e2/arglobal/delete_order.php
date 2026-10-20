<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// URL থেকে ID নেওয়া
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // ডাটাবেস থেকে মুছে ফেলা
    $sql = "DELETE FROM orders WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        header("Location: orders.php"); // সাকসেস হলে লিস্টে ফেরত যাবে
    } else {
        echo "Error deleting record: " . $conn->error;
    }
} else {
    header("Location: orders.php");
}
?>