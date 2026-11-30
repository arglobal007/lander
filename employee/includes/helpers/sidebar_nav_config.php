<?php
declare(strict_types=1);

/**
 * Employee Sidebar Navigation Configuration Helper
 * Modularized configuration for Employee Sidebar navigation.
 * Strictly < 140 lines (FAANG Modular Rule).
 *
 * @param string $currentScript
 * @param string $currentQuery
 * @param string $currentTab
 * @param array|null $csSummary
 * @return array
 */
function employee_get_sidebar_nav_sections(string $currentScript, string $currentQuery, string $currentTab, ?array $csSummary): array
{
    $emp = baby_katha_current_employee() ?? [];
    $isPartner = !empty($emp['is_partner']) || (($emp['role_key'] ?? '') === 'owner') || ((int)($emp['role_id'] ?? 0) === 99) || !empty($_SESSION['admin_impersonating']);

    $orderItems = [
        [
            'label' => 'অল অর্ডার',
            'i18n'  => 'all_orders',
            'icon'  => 'fas fa-boxes-stacked',
            'href'  => 'orders.php',
            'active'=> ($currentScript === 'orders.php' && !str_contains($currentQuery, 'tab=bulk')),
            'color' => 'text-indigo-600',
        ],
    ];

    if ($isPartner) {
        $orderItems[] = [
            'label' => 'পার্টনার লাভ-ক্ষতি (P&L)',
            'i18n'  => 'partner_pnl',
            'icon'  => 'fas fa-handshake',
            'href'  => 'partner_pnl.php',
            'active'=> ($currentScript === 'partner_pnl.php'),
            'color' => 'text-amber-600',
        ];
    }

    $orderItems[] = [
        'label' => 'মাই কুরিয়ার হাব',
        'i18n'  => 'my_courier',
        'icon'  => 'fas fa-truck-fast',
        'href'  => 'courier.php',
        'active'=> ($currentScript === 'courier.php'),
        'color' => 'text-blue-600',
        'submenu' => [
            ['label' => 'সকল পার্সেল ও অর্ডার', 'i18n' => 'all_parcels', 'icon' => 'fas fa-boxes-stacked', 'href' => 'courier.php?tab=all', 'active' => ($currentScript === 'courier.php' && ($currentTab === 'all' || $currentTab === '')), 'color' => 'text-slate-700', 'badge' => (int)($csSummary['all_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-slate-900 text-white'],
            ['label' => 'বুকিং বাকি (নতুন)', 'i18n' => 'ready_booking', 'icon' => 'fas fa-boxes-packing', 'href' => 'courier.php?tab=ready', 'active' => ($currentScript === 'courier.php' && $currentTab === 'ready'), 'color' => 'text-purple-600', 'badge' => (int)($csSummary['ready_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-purple-100 text-purple-900'],
            ['label' => 'ইন-ট্রানজিট (পথে আছে)', 'i18n' => 'in_transit', 'icon' => 'fas fa-truck-moving', 'href' => 'courier.php?tab=transit', 'active' => ($currentScript === 'courier.php' && $currentTab === 'transit'), 'color' => 'text-cyan-600', 'badge' => (int)($csSummary['transit_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-cyan-100 text-cyan-800'],
            ['label' => '১ম ডেলিভারি চেষ্টা', 'i18n' => 'attempt_1', 'icon' => 'fas fa-bullseye', 'href' => 'courier.php?tab=attempt_1', 'active' => ($currentScript === 'courier.php' && $currentTab === 'attempt_1'), 'color' => 'text-blue-500', 'badge' => (int)($csSummary['attempt_1_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-blue-100 text-blue-800'],
            ['label' => '২য় ডেলিভারি চেষ্টা (আর্জেন্ট)', 'i18n' => 'attempt_2', 'icon' => 'fas fa-triangle-exclamation', 'href' => 'courier.php?tab=attempt_2', 'active' => ($currentScript === 'courier.php' && $currentTab === 'attempt_2'), 'color' => 'text-amber-500', 'badge' => (int)($csSummary['attempt_2_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-amber-100 text-amber-900'],
            ['label' => '৩য়+ ডেলিভারি চেষ্টা (রিটার্ন রিস্ক)', 'i18n' => 'attempt_3', 'icon' => 'fas fa-bell', 'href' => 'courier.php?tab=attempt_3', 'active' => ($currentScript === 'courier.php' && $currentTab === 'attempt_3'), 'color' => 'text-rose-500', 'badge' => (int)($csSummary['attempt_3_count'] ?? 0), 'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-rose-500 text-white animate-pulse'],
        ]
    ];

    $recCount = (int)($csSummary['recovery_count'] ?? 0);
    $orderItems[] = [
        'label' => 'হাফ অর্ডার রিকভারি',
        'i18n'  => 'leads_recovery',
        'icon'  => 'fas fa-cart-arrow-down',
        'href'  => 'leads_recovery.php',
        'active'=> ($currentScript === 'leads_recovery.php'),
        'color' => 'text-amber-500',
        'badge' => $recCount > 0 ? $recCount : null,
        'badge_class' => 'px-1.5 py-0.2 rounded-full text-[9px] font-black bg-amber-500 text-white animate-pulse',
    ];

    $orderItems[] = [
        'label' => 'ডেইলি ডেস্ক',
        'i18n'  => 'daily_desk',
        'icon'  => 'fas fa-clipboard-check',
        'href'  => 'daily_desk.php',
        'active'=> ($currentScript === 'daily_desk.php'),
        'color' => 'text-emerald-600',
    ];
    $orderItems[] = [
        'label' => 'ফলোআপ ডেস্ক',
        'i18n'  => 'followup_desk',
        'icon'  => 'fas fa-phone-volume',
        'href'  => 'followups.php',
        'active'=> ($currentScript === 'followups.php'),
        'color' => 'text-purple-600',
    ];
    $orderItems[] = [
        'label' => 'মেগা পেস্ট (বাল্ক)',
        'i18n'  => 'mega_paste',
        'icon'  => 'fas fa-bolt',
        'href'  => 'bulk_orders.php?tab=bulk',
        'active'=> ($currentScript === 'bulk_orders.php'),
        'color' => 'text-rose-600',
    ];

    return [
        'sec_orders' => [
            'title' => 'অর্ডার ও কুরিয়ার ম্যানেজমেন্ট',
            'items' => $orderItems,
        ],
        'sec_support' => [
            'title' => 'অমনিচ্যানেল সাপোর্ট',
            'items' => [
                [
                    'label' => 'ফেসবুক চ্যাট হাব',
                    'i18n'  => 'facebook_chat',
                    'icon'  => 'fa-brands fa-facebook-messenger',
                    'href'  => 'facebook.php',
                    'active'=> ($currentScript === 'facebook.php'),
                    'color' => 'text-blue-500',
                ],
            ]
        ],
        'sec_catalog' => [
            'title' => 'সেলস ও স্টক ক্যাটালগ',
            'items' => [
                [
                    'label' => 'আমার ল্যান্ডিং পেজ',
                    'i18n'  => 'my_landing_pages',
                    'icon'  => 'fas fa-layer-group',
                    'href'  => 'landing_pages.php',
                    'active'=> ($currentScript === 'landing_pages.php'),
                    'color' => 'text-amber-600',
                ],
                [
                    'label' => 'প্রোডাক্ট ও স্টক',
                    'i18n'  => 'products_stock',
                    'icon'  => 'fas fa-tag',
                    'href'  => 'products.php',
                    'active'=> ($currentScript === 'products.php'),
                    'color' => 'text-emerald-600',
                ],
                [
                    'label' => 'কাস্টমার ট্রাস্ট রাডার',
                    'i18n'  => 'trust_radar',
                    'icon'  => 'fas fa-satellite-dish',
                    'href'  => 'trust_radar.php',
                    'active'=> ($currentScript === 'trust_radar.php'),
                    'color' => 'text-indigo-600',
                ],
            ]
        ],
        'sec_guidelines' => [
            'title' => 'সাপোর্ট ও গাইডলাইন',
            'items' => [
                [
                    'label' => 'রুলস ও এসওপি (SOP)',
                    'i18n'  => 'rules_sop',
                    'icon'  => 'fas fa-book-bookmark',
                    'href'  => 'rules.php',
                    'active'=> ($currentScript === 'rules.php'),
                    'color' => 'text-teal-600',
                ],
            ]
        ],
        'sec_account' => [
            'title' => 'পার্সোনাল অ্যাকাউন্ট',
            'items' => [
                [
                    'label' => 'আমার প্রোফাইল ও সেটিংস',
                    'i18n'  => 'profile_settings',
                    'icon'  => 'fas fa-user-gear',
                    'href'  => 'profile.php',
                    'active'=> ($currentScript === 'profile.php'),
                    'color' => 'text-cyan-600',
                ],
                [
                    'label' => 'ফোনে অ্যাপ ইনস্টল',
                    'i18n'  => 'app_install',
                    'icon'  => 'fas fa-mobile-screen-button',
                    'href'  => 'javascript:(typeof window.triggerKbAppInstall===\'function\'?window.triggerKbAppInstall():alert(\'আপনার ব্রাউজারের থ্রি-ডট মেনু থেকে Install App বা Add to Home Screen নির্বাচন করুন।\'))',
                    'active'=> false,
                    'color' => 'text-rose-600 font-bold',
                ],
            ]
        ],
    ];
}
