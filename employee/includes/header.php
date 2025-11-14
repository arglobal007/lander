<?php
declare(strict_types=1);

require_once __DIR__ . '/../../system/bootstrap.php';

$employeeData = baby_katha_current_employee();
$employeeName = $employeeData['name'] ?? 'Employee';
$pageTitle = isset($pageTitle) && is_string($pageTitle) && trim($pageTitle) !== ''
    ? trim($pageTitle)
    : 'Employee Dashboard';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#FF6FA5', light: '#FFC8DD', dark: '#E2568D' },
                        accent: { orange: '#FF9F1C', green: '#35B36B' },
                        base: { bg: '#FFF8FB', text: '#2B2B2B' }
                    },
                    boxShadow: {
                        soft: '0 20px 60px rgba(255, 111, 165, 0.25)'
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script src="https://kit.fontawesome.com/a2e0bf0e4f.js" crossorigin="anonymous"></script>
    <style>
        :root {
            --employee-heading-font: 'Hind Siliguri', sans-serif;
            --employee-body-font: 'Anek Bangla', sans-serif;
        }
        body {
            font-family: var(--employee-body-font);
            background-color: #FFF8FB;
            color: #2B2B2B;
        }
        h1, h2, h3, h4, h5, h6,
        .font-hind,
        .btn,
        button,
        .button-text,
        .headline {
            font-family: var(--employee-heading-font);
        }
        .font-anek {
            font-family: var(--employee-body-font);
        }
        .btn-primary {
            background-image: linear-gradient(90deg, #FF6FA5, #FF9F1C);
            color: #fff;
        }
        .status-btn-active,
        .view-toggle-btn-active {
            background-color: #FF6FA5;
            color: #fff;
            border-color: transparent;
        }
        .order-card {
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 45px rgba(255, 111, 165, 0.25);
        }
    </style>
</head>
<body class="bg-base-bg text-base-text antialiased">
<div class="min-h-screen bg-base-bg flex flex-col">
    <header class="bg-gradient-to-r from-brand via-brand-dark to-accent-orange text-white shadow-soft">
        <div class="mx-auto flex w-full max-w-7xl flex-col gap-3 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs uppercase tracking-[0.25em] text-white/70 font-hind">Employee Portal</p>
                <h1 class="text-3xl font-semibold font-hind">স্বাগতম, <?= htmlspecialchars($employeeName, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="text-sm text-white/80 font-anek">আপনার নিজস্ব ড্যাশবোর্ড থেকে অর্ডার ম্যানেজ করুন।</p>
            </div>
            <nav class="flex items-center gap-3 font-hind text-sm">
                <a href="dashboard.php" class="btn-primary rounded-full px-4 py-2 shadow-lg hover:opacity-90 transition text-white flex items-center gap-2">
                    <i class="fa-solid fa-table-cells-large"></i>
                    ড্যাশবোর্ড
                </a>
                <a href="logout.php" class="rounded-full border border-white/40 px-4 py-2 text-white hover:bg-white/15 transition flex items-center gap-2">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    লগআউট
                </a>
            </nav>
        </div>
    </header>
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
