<?php
declare(strict_types=1);

require_once __DIR__ . '/../../system/bootstrap.php';

$employeeData = $_SESSION['employee_data'] ?? [];
$employeeName = is_array($employeeData) && !empty($employeeData['name'])
    ? (string)$employeeData['name']
    : 'Employee';

$pageTitle = isset($pageTitle) && is_string($pageTitle) && trim($pageTitle) !== ''
    ? trim($pageTitle)
    : 'Employee Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@3.4.1/dist/tailwind.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-M9Nw6vB2l9tc3qT+cO1eSqcrQq6DQzH0zgJCGFZPpLEdoAuCEi0aKBslZx2drXr/7EQo1gChX2NDVYB+XJIsVg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
<div class="min-h-screen flex flex-col">
    <header class="bg-slate-900 text-white shadow-lg">
        <div class="max-w-6xl mx-auto flex flex-col md:flex-row items-center justify-between gap-3 px-6 py-4">
            <div>
                <p class="text-sm uppercase tracking-widest text-slate-300">Lander Employee Area</p>
                <h1 class="text-xl font-semibold">Hello, <?= htmlspecialchars($employeeName, ENT_QUOTES, 'UTF-8'); ?></h1>
            </div>
            <nav class="flex items-center gap-4 text-sm font-semibold">
                <a href="dashboard.php" class="flex items-center gap-2 hover:text-slate-300 transition">
                    <i class="fa-solid fa-table-columns"></i>
                    Dashboard
                </a>
                <a href="logout.php" class="flex items-center gap-2 text-rose-200 hover:text-white transition">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    Logout
                </a>
            </nav>
        </div>
    </header>
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
