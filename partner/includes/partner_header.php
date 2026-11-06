<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Executive Header Component
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 */
$pageTitle = $pageTitle ?? 'পার্টনার অ্যাডমিন কনসোল | KhajuraBazar';
$csrfToken = partner_csrf_token();
$appVer = function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : '3.873.0');
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-slate-900 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <meta name="app-version" content="<?= htmlspecialchars((string)$appVer) ?>">
    
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=<?= htmlspecialchars($appVer) ?>" />
    <link rel="alternate icon" href="../favicon.ico?v=<?= htmlspecialchars($appVer) ?>" />
    <script src="/assets/js/brand_icon_engine.js?v=<?= htmlspecialchars($appVer) ?>" defer></script>
    
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= htmlspecialchars($appVer) ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'" />
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Hind Siliguri', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #0b1120;
            color: #f1f5f9;
        }
        .executive-glass {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .executive-card {
            background: #111827;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.5);
        }
        .executive-gradient {
            background: linear-gradient(135deg, #059669 0%, #0d9488 50%, #0284c7 100%);
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #0f172a;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
    </style>
</head>
<body class="h-full flex flex-col antialiased selection:bg-emerald-500 selection:text-white custom-scrollbar">
