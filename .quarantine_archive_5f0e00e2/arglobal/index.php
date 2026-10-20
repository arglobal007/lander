<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['password'];
    
    // সিম্পল সিকিউরিটি চেক (ডেমোর জন্য)
if($email == "rahadverifyfbid@gmail.com" && $pass == "a459554r"){
        $_SESSION['user'] = "AR Admin";
        header("Location: dashboard.php");
    } else {
        $error = "ভুল ইমেইল বা পাসওয়ার্ড!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-96 border border-gray-700">
        <h2 class="text-3xl font-bold text-yellow-500 text-center mb-6">AR GLOBAL</h2>
        <p class="text-gray-400 text-center mb-6">Business Automation Login</p>
        
        <?php if(isset($error)) { echo "<p class='text-red-500 text-center mb-4'>$error</p>"; } ?>

        <form method="post">
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-bold mb-2">Email</label>
                <input type="email" name="email" value="admin@arglobal.com" class="w-full p-2 rounded bg-gray-700 text-white border border-gray-600 focus:outline-none focus:border-yellow-500">
            </div>
            <div class="mb-6">
                <label class="block text-gray-300 text-sm font-bold mb-2">Password</label>
                <input type="password" name="password" placeholder="Enter 123456" class="w-full p-2 rounded bg-gray-700 text-white border border-gray-600 focus:outline-none focus:border-yellow-500">
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-black font-bold py-2 px-4 rounded transition">Login Dashboard</button>
        </form>
    </div>
</body>
</html>