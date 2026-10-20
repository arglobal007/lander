<?php
$servername = "localhost";
$username = "u156476271_ar_global"; 
$password = "A34981755r."; // আপনার পাসওয়ার্ড (নিরাপত্তার স্বার্থে পরে বদলে নেবেন)
$dbname = "u156476271_ar_global";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>