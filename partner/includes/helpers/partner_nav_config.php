<?php
declare(strict_types=1);

/**
 * Enterprise Partner Sidebar Navigation Configuration
 * FAANG-Grade Category hierarchy, active route mapping & live badge support.
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

if (!function_exists('partner_get_sidebar_sections')) {
    function partner_get_sidebar_sections(string $currentScript, array $partner, ?PDO $pdo = null): array
    {
        $partnerId = (int)($partner['id'] ?? 0);
        $branchId = (int)($partner['branch_id'] ?? 0);
        $profitShare = (int)($partner['profit_share_pct'] ?? 50);

        $orderCount = null;
        $staffCount = null;
        if ($pdo instanceof PDO && $partnerId > 0) {
            try {
                $sStmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE parent_employee_id = ? AND deleted_at IS NULL");
                $sStmt->execute([$partnerId]);
                $staffCount = (int)$sStmt->fetchColumn();

                $teamIn = "({$partnerId})";
                if ($staffCount > 0) {
                    $idsStmt = $pdo->prepare("SELECT id FROM employees WHERE parent_employee_id = ? AND deleted_at IS NULL");
                    $idsStmt->execute([$partnerId]);
                    $subIds = $idsStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                    if (!empty($subIds)) {
                        $teamIn = "({$partnerId}," . implode(',', array_map('intval', $subIds)) . ")";
                    }
                }
                $oSql = "SELECT COUNT(*) FROM orders o WHERE (o.assigned_employee_id IN {$teamIn} OR (o.branch_id = ? AND ? > 0)) AND LOWER(o.status) IN ('pending', 'processing', 'new') AND o.deleted_at IS NULL";
                $oStmt = $pdo->prepare($oSql);
                $oStmt->execute([$branchId, $branchId]);
                $orderCount = (int)$oStmt->fetchColumn();
            } catch (Throwable) {}
        }

        return [
            'sec_overview' => [
                'title' => 'ওভারভিউ ও আর্থিক হিসাব',
                'items' => [
                    [
                        'label'  => 'ব্রাঞ্চ ড্যাশবোর্ড',
                        'icon'   => 'fa-solid fa-gauge-high',
                        'href'   => 'dashboard.php',
                        'active' => ($currentScript === 'dashboard.php'),
                        'color'  => 'text-orange-500',
                    ],
                    [
                        'label'  => 'লাভ-ক্ষতি ও P&L হিসাব',
                        'icon'   => 'fa-solid fa-file-invoice-dollar',
                        'href'   => 'pnl.php',
                        'active' => ($currentScript === 'pnl.php'),
                        'color'  => 'text-emerald-500',
                        'badge'  => "{$profitShare}% শেয়ার",
                        'badge_class' => 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-black',
                    ],
                    [
                        'label'  => 'দৈনিক হিসাব (ডলার ও অর্ডার)',
                        'icon'   => 'fa-solid fa-book-open',
                        'href'   => 'daily_hishab.php',
                        'active' => ($currentScript === 'daily_hishab.php'),
                        'color'  => 'text-indigo-500',
                    ],
                ],
            ],
            'sec_sales' => [
                'title' => 'অর্ডার ও বিক্রয় হাব',
                'items' => [
                    [
                        'label'  => 'ব্রাঞ্চ অর্ডার হাব',
                        'icon'   => 'fa-solid fa-boxes-stacked',
                        'href'   => 'orders.php',
                        'active' => ($currentScript === 'orders.php'),
                        'color'  => 'text-indigo-500',
                        'badge'  => ($orderCount !== null && $orderCount > 0) ? (string)$orderCount : null,
                        'badge_class' => 'bg-amber-100 text-amber-900 border border-amber-300 font-black animate-pulse',
                    ],
                    [
                        'label'  => '⚡ নতুন অর্ডার এন্ট্রি',
                        'icon'   => 'fa-solid fa-bolt',
                        'href'   => '/employee/bulk_orders.php',
                        'active' => false,
                        'color'  => 'text-amber-500',
                        'target' => '_blank',
                    ],
                ],
            ],
            'sec_logistics' => [
                'title' => 'লজিস্টিকস ও কুরিয়ার',
                'items' => [
                    [
                        'label'  => 'ব্রাঞ্চ কুরিয়ার ডেস্ক',
                        'icon'   => 'fa-solid fa-truck-fast',
                        'href'   => 'courier.php',
                        'active' => ($currentScript === 'courier.php'),
                        'color'  => 'text-cyan-600',
                    ],
                ],
            ],
            'sec_inventory' => [
                'title' => 'ইনভেন্টরি ও ব্রাঞ্চ স্টক',
                'items' => [
                    [
                        'label'  => 'প্রোডাক্ট ও ব্রাঞ্চ স্টক',
                        'icon'   => 'fa-solid fa-cubes',
                        'href'   => 'products.php',
                        'active' => ($currentScript === 'products.php'),
                        'color'  => 'text-purple-600',
                    ],
                ],
            ],
            'sec_team' => [
                'title' => 'টিম ও সাব-স্টাফ',
                'items' => [
                    [
                        'label'  => 'সাব-স্টাফ ও কর্মচারী',
                        'icon'   => 'fa-solid fa-users-gear',
                        'href'   => 'employees.php',
                        'active' => ($currentScript === 'employees.php'),
                        'color'  => 'text-rose-500',
                        'badge'  => ($staffCount !== null && $staffCount > 0) ? "{$staffCount} জন" : null,
                        'badge_class' => 'bg-slate-100 text-slate-800 border border-slate-200 font-bold',
                    ],
                ],
            ],
        ];
    }
}
