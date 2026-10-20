<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reason = $_POST['reason'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];

    $sql = "INSERT INTO expenses (reason, amount, date) VALUES ('$reason', '$amount', '$date')";
    if ($conn->query($sql) === TRUE) {
        header("Location: expenses.php");
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Expense - AR GLOBAL</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white font-sans flex items-center justify-center h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md border border-gray-700">
        <h2 class="text-2xl font-bold text-red-500 mb-6">Add New Expense</h2>
        <form method="post">
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Reason</label>
                <input type="text" name="reason" placeholder="e.g. Office Rent" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-red-500 outline-none">
            </div>
            <div class="mb-4">
                <label class="block text-gray-400 text-sm mb-2">Amount (TK)</label>
                <input type="number" name="amount" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-red-500 outline-none">
            </div>
            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Date</label>
                <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:border-red-500 outline-none">
            </div>
            <div class="flex justify-between">
                <a href="expenses.php" class="text-gray-400 hover:text-white py-2">Cancel</a>
                <button type="submit" class="bg-red-500 text-white font-bold py-2 px-6 rounded hover:bg-red-600">Save</button>
            </div>
        </form>
    </div>
</body>
</html>