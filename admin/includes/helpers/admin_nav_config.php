<?php
declare(strict_types=1);

/**
 * Admin Navigation Configuration Helper
 * FAANG-grade categorized navigation registry with strict English default and bilingual support.
 * Strictly < 140 lines (FAANG Modular Rule 3).
 *
 * @param int $pendingOrdersCount
 * @return array<string, array{key: string, label: string, links: array<int, array<string, mixed>>}>
 */
function admin_get_nav_groups(int $pendingOrdersCount = 0): array
{
    $formattedPending = number_format($pendingOrdersCount);
    $isBn = function_exists('lander_current_lang') && lander_current_lang() === 'bn';

    $isMasterSuperAdmin = false;
    try {
        $curTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $adminUser = function_exists('baby_katha_current_admin') ? (baby_katha_current_admin() ?? []) : [];
        $adminEmail = strtolower(trim((string)($adminUser['email'] ?? '')));
        if ($curTenantId === 1 && $adminEmail === 'aminurverifyfbid@gmail.com' && empty($_SESSION['superadmin_impersonating'])) {
            $isMasterSuperAdmin = true;
        }
    } catch (Throwable $_) {}

    $t = static function(string $en, string $bn) use ($isBn): string {
        return $isBn ? $bn : $en;
    };

    $systemItems = [
        ['key' => 'nav_billing',       'label' => $t('Subscription & Billing', 'সাবস্ক্রিপশন ও বিলিং'), 'icon' => 'fa-solid fa-credit-card', 'href' => 'billing.php',        'match' => ['billing.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
        ['key' => 'nav_settings',      'label' => $t('Admin Settings', 'অ্যাডমিন সেটিংস'),           'icon' => 'fa-solid fa-gear',            'href' => 'settings.php',        'match' => ['settings.php'], 'box' => 'bg-slate-100 text-slate-700 border border-slate-200/60'],
        ['key' => 'nav_employees',     'label' => $t('Staff & Roles', 'কর্মচারী ও রোলস'),             'icon' => 'fa-solid fa-user-shield',     'href' => 'employees.php',       'match' => ['employees.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
        ['key' => 'nav_staff_portal',  'label' => $t('Employee Portal', 'এমপ্লয়ি পোর্টাল'),          'icon' => 'fa-solid fa-boxes-packing',   'href' => 'switch_employee.php', 'match' => [], 'target' => '_blank', 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
        ['key' => 'nav_anti_fraud',    'label' => $t('Anti-Fraud Shield', 'অ্যান্টি-ফ্রড শিল্ড'),      'icon' => 'fa-solid fa-shield-halved',   'href' => 'fraud_manager.php',   'match' => ['fraud_manager.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
        ['key' => 'nav_webhook_radar', 'label' => $t('Meta Webhook Radar', 'মেটা ওয়েবহুক রাডার'),     'icon' => 'fa-solid fa-tower-broadcast', 'href' => 'webhook_radar.php',   'match' => ['webhook_radar.php'], 'box' => 'bg-cyan-50 text-cyan-600 border border-cyan-200/60'],
        ['key' => 'nav_error_radar',   'label' => $t('Auto Error Radar', 'অটো এরর রাডার'),           'icon' => 'fa-solid fa-radar',           'href' => 'error_radar.php',     'match' => ['error_radar.php'],   'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
        ['key' => 'nav_trash',         'label' => $t('Recycle Bin', 'রিসাইকেল বিন'),                 'icon' => 'fa-solid fa-trash-can',       'href' => 'trash.php',           'match' => ['trash.php'], 'box' => 'bg-slate-100 text-slate-600 border border-slate-200/60'],
        ['key' => 'nav_system_logs',   'label' => $t('System Audit Logs', 'সিস্টেম অডিট লগ'),         'icon' => 'fa-solid fa-file-waveform',   'href' => 'system_logs.php',     'match' => ['system_logs.php'], 'box' => 'bg-slate-100 text-slate-600 border border-slate-200/60'],
    ];

    if ($isMasterSuperAdmin) {
        $systemItems[] = ['key' => 'nav_superadmin_hub', 'label' => $t('Super-Admin Hub', 'সুপার-অ্যাডমিন হাব'), 'icon' => 'fa-solid fa-crown', 'href' => '../superadmin/', 'match' => [], 'target' => '_blank', 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'];
    }

    $groups = [
        'grp_dashboard' => [
            'key' => 'grp_dashboard', 'label' => $t('Dashboard & Overview', 'ড্যাশবোর্ড ও ওভারভিউ'),
            'links' => [
                ['key' => 'nav_dashboard',   'label' => $t('Dashboard', 'ড্যাশবোর্ড'),           'icon' => 'fa-solid fa-house',           'href' => 'index.php',           'match' => ['index.php'], 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
                ['key' => 'nav_ceo_cockpit', 'label' => $t('AI CEO Cockpit', 'AI সিইও ককপিট'),    'icon' => 'fa-solid fa-chess-king',      'href' => 'ceo_cockpit.php',     'match' => ['ceo_cockpit.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
            ]
        ],
        'grp_orders' => [
            'key' => 'grp_orders', 'label' => $t('Orders & Sales Hub', 'অর্ডার ও সেলস হাব'),
            'links' => [
                ['key' => 'nav_orders',          'label' => $t('All Orders', 'অল অর্ডার'),              'icon' => 'fa-solid fa-box-archive',     'href' => 'orders.php',          'match' => ['orders.php'], 'badge' => $pendingOrdersCount > 0 ? $formattedPending : null, 'badge_class' => 'bg-rose-500 text-white font-black animate-pulse shadow-xs', 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
                ['key' => 'nav_bulk_orders',     'label' => $t('⚡ AI Mega Paste', '⚡ AI মেগা পেস্ট ডেস্ক'), 'icon' => 'fa-solid fa-bolt',            'href' => 'bulk_orders.php',     'match' => ['bulk_orders.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
                ['key' => 'nav_duplicates',      'label' => $t('Duplicate Check', 'ডুপ্লিকেট চেক'),      'icon' => 'fa-solid fa-clone',           'href' => 'duplicates.php',      'match' => ['duplicates.php'], 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
                ['key' => 'nav_abandoned_carts', 'label' => $t('Cart Recovery', 'কার্ট রিকভারি'),        'icon' => 'fa-solid fa-cart-arrow-down', 'href' => 'abandoned_carts.php', 'match' => ['abandoned_carts.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
            ]
        ],
        'grp_crm' => [
            'key' => 'grp_crm', 'label' => $t('Social & CRM', 'সোশ্যাল ও সিআরএম'),
            'links' => [
                ['key' => 'nav_inbox',        'label' => $t('Social Inbox', 'সোশ্যাল ইনবক্স'),   'icon' => 'fa-solid fa-inbox',           'href' => 'inbox.php',           'match' => ['inbox.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
                ['key' => 'nav_facebook',     'label' => $t('Facebook Hub', 'ফেসবুক হাব'),       'icon' => 'fa-brands fa-facebook',       'href' => 'facebook_hub.php',    'match' => ['facebook_hub.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
                ['key' => 'nav_google_ads',   'label' => $t('Google Ads Hub', 'গুগল অ্যাডস হাব'), 'icon' => 'fa-brands fa-google',         'href' => 'google_hub.php',      'match' => ['google_hub.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_whatsapp',     'label' => $t('WhatsApp Hub', 'হোয়াটসঅ্যাপ হাব'),   'icon' => 'fa-brands fa-whatsapp',       'href' => 'whatsapp_hub.php',    'match' => ['whatsapp_hub.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
                ['key' => 'nav_comments',     'label' => $t('Auto-Comment Hub', 'অটো-কমেন্ট হাব'), 'icon' => 'fa-solid fa-comments',        'href' => 'comments_hub.php',    'match' => ['comments_hub.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
                ['key' => 'nav_crm_pipeline', 'label' => $t('Lead CRM', 'লিড সিআরএম'),           'icon' => 'fa-solid fa-table-columns',   'href' => 'crm_pipeline.php',    'match' => ['crm_pipeline.php'], 'box' => 'bg-purple-50 text-purple-600 border border-purple-200/60'],
            ]
        ],
        'grp_courier' => [
            'key' => 'grp_courier', 'label' => $t('Courier & Logistics', 'কুরিয়ার ও লজিস্টিকস'),
            'links' => [
                ['key' => 'nav_courier_hub',        'label' => $t('Courier Hub', 'কুরিয়ার হাব'),           'icon' => 'fa-solid fa-truck-fast',          'href' => 'courier_hub.php',        'match' => ['courier_hub.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
                ['key' => 'nav_64_districts',       'label' => $t('64-District Panopticon', '৬৪ জেলা কমান্ড ডেক'), 'icon' => 'fa-solid fa-map-location-dot', 'href' => 'district_franchise_hub.php', 'match' => ['district_franchise_hub.php'], 'box' => 'bg-indigo-50 text-indigo-700 border border-indigo-200/60'],
                ['key' => 'nav_partner_monitor',   'label' => $t('Partner Portfolio (50/50)', '৫০/৫০ পার্টনার পোর্টফোলিও'), 'icon' => 'fa-solid fa-handshake', 'href' => 'partner_monitor.php', 'match' => ['partner_monitor.php', 'partner_settlement_slip.php'], 'box' => 'bg-amber-50 text-amber-700 border border-amber-200/60'],
                ['key' => 'nav_branch_analytics',   'label' => $t('Branch P&L & Anti-Fraud', 'ব্রাঞ্চ P&L ও অ্যান্টি-ফ্রড'), 'icon' => 'fa-solid fa-code-branch', 'href' => 'branch_analytics.php', 'match' => ['branch_analytics.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_rto_radar',          'label' => $t('RTO Return Radar', 'RTO রিটার্ন রাডার'), 'icon' => 'fa-solid fa-rotate-left',         'href' => 'rto_radar.php',          'match' => ['rto_radar.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
                ['key' => 'nav_delivery_alerts',    'label' => $t('Delivery Alerts', 'ডেলিভারি অ্যালার্ট'), 'icon' => 'fa-solid fa-bell-concierge',     'href' => 'delivery_alerts.php',    'match' => ['delivery_alerts.php'], 'box' => 'bg-sky-50 text-sky-600 border border-sky-200/60'],
                ['key' => 'nav_delivery_rescue',    'label' => $t('Delivery Rescue', 'ডেলিভারি রেসকিউ'), 'icon' => 'fa-solid fa-truck-medical',      'href' => 'delivery_rescue.php',    'match' => ['delivery_rescue.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
                ['key' => 'nav_comment_agent',    'label' => $t('AI Comment Agent', 'AI কমেন্ট এজেন্ট'), 'icon' => 'fa-solid fa-robot',      'href' => 'comment_agent.php',    'match' => ['comment_agent.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-rose-200/60'],
                ...((($curTenantId ?? 1) === 6) ? [['key' => 'nav_ayan_hub_desk', 'label' => $t('Ayan Dual-Hub Desk', 'আয়ান ডুয়েল-হাব ডেস্ক'), 'icon' => 'fa-solid fa-code-compare', 'href' => 'ayan_hub_desk.php', 'match' => ['ayan_hub_desk.php'], 'box' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/60']] : []),
                ['key' => 'nav_courier_pathao',     'label' => $t('Pathao Merchant', 'পাঠাও মার্চেন্ট পোর্টাল'), 'icon' => 'fa-solid fa-motorcycle', 'href' => 'courier_merchant.php?portal=pathao', 'match' => ['courier_merchant.php'], 'box' => 'bg-red-50 text-[#EA0029] border border-red-200/60'],
                ['key' => 'nav_print_stickers',     'label' => $t('Print Stickers', 'স্টিকার শিট প্রিন্ট'), 'icon' => 'fa-solid fa-print',               'href' => 'print_stickers.php',     'match' => ['print_stickers.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_scanner_desk',       'label' => $t('Scanner Desk', 'ওয়্যারহাউস স্ক্যানার'),  'icon' => 'fa-solid fa-barcode',             'href' => 'scanner_desk.php',       'match' => ['scanner_desk.php'], 'box' => 'bg-purple-50 text-purple-600 border border-purple-200/60'],
                ['key' => 'nav_courier_entry',      'label' => $t('⚡ AI Parcel Entry', '⚡ AI পার্সেল এন্ট্রি'), 'icon' => 'fa-solid fa-wand-magic-sparkles', 'href' => 'courier_entry.php', 'match' => ['courier_entry.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
                ['key' => 'nav_courier_tracking',   'label' => $t('Tracking Radar', 'লাইভ ট্র্যাকিং রাডার'),'icon' => 'fa-solid fa-location-crosshairs', 'href' => 'courier_tracking.php',   'match' => ['courier_tracking.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
                ['key' => 'nav_fraud_disputes',     'label' => $t('Claims & Disputes', 'কুরিয়ার বিরোধ'),    'icon' => 'fa-solid fa-scale-balanced',     'href' => 'fraud_disputes.php',     'match' => ['fraud_disputes.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
                ['key' => 'nav_courier_remittance', 'label' => $t('Remittance Hub', 'কুরিয়ার রেম্যাটেন্স'), 'icon' => 'fa-solid fa-money-check-dollar', 'href' => 'courier_remittance.php', 'match' => ['courier_remittance.php', 'courier_reconciliation.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
                ['key' => 'nav_courier_ledger',     'label' => $t('Courier Ledger', 'কুরিয়ার লেজার'),      'icon' => 'fa-solid fa-wallet',             'href' => 'courier_ledger.php',     'match' => ['courier_ledger.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
                ['key' => 'nav_courier_settings',   'label' => $t('Courier Settings', 'কুরিয়ার সেটিংস'),   'icon' => 'fa-solid fa-sliders',            'href' => 'courier_merchant.php?open_settings=1', 'match' => ['courier_merchant.php', 'currire.php'], 'box' => 'bg-slate-100 text-slate-600 border border-slate-200/60'],
            ]
        ],
        'grp_products' => [
            'key' => 'grp_products', 'label' => $t('Products & Funnel', 'প্রোডাক্ট ও সেলস ফানেল'),
            'links' => [
                ['key' => 'nav_products',          'label' => $t('Products & Inventory', 'প্রোডাক্ট ও ইনভেন্টরি'), 'icon' => 'fa-solid fa-tags',         'href' => 'products.php',           'match' => ['products.php', 'website_products.php', 'website_product_edit.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
                ['key' => 'nav_product_research',  'label' => $t('Product Research Spy', 'উইনিং প্রোডাক্ট রিসার্চ'), 'icon' => 'fa-solid fa-crosshairs',     'href' => 'product_research.php',   'match' => ['product_research.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_checkout_settings', 'label' => $t('Checkout Builder', 'চেকআউট পেজ বিল্ডার'),       'icon' => 'fa-solid fa-dolly',        'href' => 'checkout_settings.php',  'match' => ['checkout_settings.php'], 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
                ['key' => 'nav_landing_pages',     'label' => $t('Landing Pages', 'ল্যান্ডিং পেজসমূহ'),            'icon' => 'fa-solid fa-file-lines',   'href' => 'landing_pages.php',      'match' => ['landing_pages.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60', 'extra_attrs' => 'data-no-turbo="true"'],
                ['key' => 'nav_new_landing',       'label' => $t('Create Landing Page', 'নতুন ল্যান্ডিং পেজ'),     'icon' => 'fa-solid fa-circle-plus', 'href' => 'edit_landing_page.php?mode=create', 'match' => ['edit_landing_page.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
                ['key' => 'nav_tracking_profiles', 'label' => $t('Pixel & Tracking', 'পিক্সেল ও ট্র্যাকিং'),       'icon' => 'fa-solid fa-id-card',     'href' => 'tracking_profiles.php',  'match' => ['tracking_profiles.php', 'manage_tracking_profile.php'], 'box' => 'bg-purple-50 text-purple-600 border border-purple-200/60'],
                ['key' => 'nav_media',             'label' => $t('Media Library', 'মিডিয়া লাইব্রেরি'),            'icon' => 'fa-solid fa-photo-film',   'href' => 'media.php',              'match' => ['media.php'], 'box' => 'bg-pink-50 text-pink-600 border border-pink-200/60'],
                ['key' => 'nav_reviews',           'label' => $t('Customer Reviews', 'কাস্টমার রিভিউ'),           'icon' => 'fa-solid fa-award',        'href' => 'reviews.php',            'match' => ['reviews.php'], 'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'],
            ]
        ],
        'grp_growth' => [
            'key' => 'grp_growth', 'label' => $t('Growth & Marketing', 'গ্রোথ ও মার্কেটিং'),
            'links' => [
                ['key' => 'nav_customers',       'label' => $t('Customers (RFM)', 'কাস্টমারস (RFM)'),        'icon' => 'fa-solid fa-users',             'href' => 'customers.php',      'match' => ['customers.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_coupons',         'label' => $t('Coupons & Discounts', 'কুপন ও ডিসকাউন্ট'),    'icon' => 'fa-solid fa-ticket',            'href' => 'coupons.php',        'match' => ['coupons.php'], 'box' => 'bg-rose-50 text-rose-600 border border-rose-200/60'],
                ['key' => 'nav_pnl',             'label' => $t('Profit & Loss (P&L)', 'লাভ-ক্ষতি ও P&L'),     'icon' => 'fa-solid fa-chart-line',        'href' => 'pnl.php',            'match' => ['pnl.php'], 'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'],
                ['key' => 'nav_warehouse_radar', 'label' => $t('Warehouse Stock Radar', 'গোডাউন স্টক রাডার'),'icon' => 'fa-solid fa-boxes-stacked',     'href' => 'warehouse_radar.php','match' => ['warehouse_radar.php', 'inventory.php'], 'box' => 'bg-indigo-50 text-indigo-600 border border-indigo-200/60'],
                ['key' => 'nav_marketing_roi',   'label' => $t('Ad Spend & ROI', 'অ্যাড স্পেন্ড ও ROI'),     'icon' => 'fa-solid fa-bullhorn',          'href' => 'marketing_roi.php',  'match' => ['marketing_roi.php'], 'box' => 'bg-pink-50 text-pink-600 border border-pink-200/60'],
                ['key' => 'nav_daily_hishab',     'label' => $t('Daily Ad & Order Ledger', 'দৈনিক হিসাব খাতা (ডলার ও অর্ডার)'), 'icon' => 'fa-solid fa-book-open', 'href' => 'daily_hishab.php', 'match' => ['daily_hishab.php'], 'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'],
                ['key' => 'nav_push_campaigns',  'label' => $t('Push & Spin Funnel', 'পুশ ও স্পিন ফানেল'),   'icon' => 'fa-solid fa-bell',              'href' => 'push_campaigns.php', 'match' => ['push_campaigns.php'], 'box' => 'bg-teal-50 text-teal-600 border border-teal-200/60'],
                ['key' => 'nav_affiliates',      'label' => $t('Affiliate Network', 'অ্যাফিলিয়েট নেটওয়ার্ক'), 'icon' => 'fa-solid fa-users-viewfinder', 'href' => 'affiliates_hub.php',  'match' => ['affiliates_hub.php'], 'box' => 'bg-purple-50 text-purple-600 border border-purple-200/60'],
                ['key' => 'nav_suppliers',       'label' => $t('Vendors & Suppliers', 'ভেন্ডর ও সাপ্লায়ার্স'),'icon' => 'fa-solid fa-handshake',        'href' => 'suppliers.php',       'match' => ['suppliers.php'], 'box' => 'bg-cyan-50 text-cyan-600 border border-cyan-200/60'],
                ['key' => 'nav_marketing_portal','label' => $t('Marketing Portal', 'মার্কেটিং পোর্টাল'),      'icon' => 'fa-solid fa-rocket',           'href' => '../marketing/',      'match' => [], 'target' => '_blank', 'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'],
            ]
        ],
        'grp_ai' => [
            'key' => 'grp_ai', 'label' => $t('AI & Automation', 'এআই ও অটোমেশন'),
            'links' => [
                ['key' => 'nav_ai_brain',     'label' => $t('AI Knowledge Brain', 'এআই নলেজ ব্রেন'), 'icon' => 'fa-solid fa-brain',      'href' => 'ai_brain.php',     'match' => ['ai_brain.php', 'ai_knowledge.php'], 'box' => 'bg-teal-50 text-teal-600 border border-teal-200/60'],
                ['key' => 'nav_ai_telemetry', 'label' => $t('AI Telemetry', 'এআই টেলিমেট্রি'),       'icon' => 'fa-solid fa-gauge-high', 'href' => 'ai_telemetry.php', 'match' => ['ai_telemetry.php'], 'box' => 'bg-cyan-50 text-cyan-600 border border-cyan-200/60'],
                ['key' => 'nav_voice_orders', 'label' => $t('Voice Order Desk', 'ভয়েস অর্ডার ডেস্ক'),'icon' => 'fa-solid fa-microphone', 'href' => 'voice_orders.php', 'match' => ['voice_orders.php'], 'box' => 'bg-purple-50 text-purple-600 border border-purple-200/60'],
            ]
        ],
        'grp_system' => [
            'key' => 'grp_system', 'label' => $t('System & Settings', 'সিস্টেম ও কনফিগারেশন'),
            'links' => $systemItems
        ]
    ];

    $role = strtolower((string)($adminUser['role'] ?? 'admin'));
    $isFullOwner = in_array($role, ['super_admin', 'owner', 'admin', 'general_manager', 'co_owner'], true);
    $isImpersonating = !empty($_SESSION['admin_impersonating']) && !empty($_SESSION['employee_id']);
    $isPartner = !empty($adminUser['is_partner']) 
        || $role === 'partner_admin'
        || !empty($_SESSION['is_partner'])
        || (!$isFullOwner && !empty($_SESSION['partner_data']))
        || (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'partner_admin');
    $isEmployee = !$isFullOwner && !$isPartner && (
        !empty($adminUser['is_employee']) 
        || (!empty($_SESSION['is_employee']) && !empty($_SESSION['employee_id']))
        || $isImpersonating
        || in_array($role, ['employee', 'order_manager', 'caller', 'staff'], true)
    );
    $isOwnerOrSuper = $isFullOwner && !$isPartner && !$isImpersonating;

    if ($isPartner && isset($groups['grp_growth']['links'])) {
        foreach ($groups['grp_growth']['links'] as &$lnk) {
            if (($lnk['key'] ?? '') === 'nav_pnl') {
                $lnk['href'] = '../partner/pnl.php';
                $lnk['label'] = $t('Partner 50/50 P&L', '৫০/৫০ পার্টনার P&L');
                $lnk['match'] = ['pnl.php', 'partner/pnl.php'];
                break;
            }
        }
        unset($lnk);
    }

    if (!$isOwnerOrSuper) {
        if ($isPartner) {
            $allowedKeys = [
                'nav_dashboard', 'nav_orders', 'nav_bulk_orders', 'nav_duplicates',
                'nav_inbox', 'nav_facebook', 'nav_whatsapp',
                'nav_courier_hub', 'nav_ayan_hub_desk', 'nav_courier_entry', 'nav_courier_pathao', 'nav_courier_steadfast',
                'nav_print_stickers', 'nav_courier_tracking', 'nav_products', 'nav_pnl', 'nav_employees'
            ];
        } elseif (in_array($role, ['manager', 'sub_manager'], true)) {
            $allowedKeys = [
                'nav_dashboard', 'nav_orders', 'nav_bulk_orders', 'nav_duplicates', 'nav_abandoned_carts',
                'nav_inbox', 'nav_facebook', 'nav_whatsapp', 'nav_comments', 'nav_crm_pipeline',
                'nav_courier_hub', 'nav_ayan_hub_desk', 'nav_courier_entry', 'nav_courier_pathao', 'nav_courier_steadfast',
                'nav_print_stickers', 'nav_scanner_desk', 'nav_courier_tracking', 'nav_fraud_disputes',
                'nav_products', 'nav_customers', 'nav_coupons', 'nav_pnl', 'nav_warehouse_radar',
                'nav_employees', 'nav_voice_orders'
            ];
        } else {
            $allowedKeys = [
                'nav_dashboard', 'nav_orders', 'nav_bulk_orders', 'nav_duplicates',
                'nav_inbox', 'nav_courier_entry', 'nav_print_stickers', 'nav_courier_tracking',
                'nav_courier_hub'
            ];
        }

        foreach ($groups as $gKey => $gData) {
            $filteredLinks = array_values(array_filter($gData['links'], static function($lnk) use ($allowedKeys) {
                return in_array($lnk['key'] ?? '', $allowedKeys, true);
            }));
            if (empty($filteredLinks)) {
                unset($groups[$gKey]);
            } else {
                $groups[$gKey]['links'] = $filteredLinks;
            }
        }
    }

    if ($isImpersonating) {
        $empPortalGroup = [
            'key' => 'grp_employee_portal',
            'label' => $t('Employee Portal Live Hub', 'এমপ্লয়ি পোর্টাল লাইভ হাব'),
            'links' => [
                [
                    'key' => 'nav_emp_dashboard',
                    'label' => $t('🖥️ Employee Dashboard', '🖥️ এমপ্লয়ি ড্যাশবোর্ড'),
                    'icon' => 'fa-solid fa-desktop',
                    'href' => '../employee/dashboard.php',
                    'match' => [],
                    'box' => 'bg-orange-50 text-orange-600 border border-orange-200/60'
                ],
                [
                    'key' => 'nav_emp_courier',
                    'label' => $t('🚚 My Courier Hub', '🚚 মাই কুরিয়ার হাব'),
                    'icon' => 'fa-solid fa-truck-fast',
                    'href' => '../employee/courier.php',
                    'match' => [],
                    'box' => 'bg-blue-50 text-blue-600 border border-blue-200/60'
                ],
                [
                    'key' => 'nav_emp_recovery',
                    'label' => $t('🛒 Leads Recovery', '🛒 হাফ অর্ডার রিকভারি'),
                    'icon' => 'fa-solid fa-cart-arrow-down',
                    'href' => '../employee/leads_recovery.php',
                    'match' => [],
                    'box' => 'bg-amber-50 text-amber-600 border border-amber-200/60'
                ],
                [
                    'key' => 'nav_emp_orders',
                    'label' => $t('📦 Push Dispatch Desk', '📦 এমপ্লয়ি অর্ডার ও পুশ'),
                    'icon' => 'fa-solid fa-boxes-packing',
                    'href' => '../employee/orders.php',
                    'match' => [],
                    'box' => 'bg-emerald-50 text-emerald-600 border border-emerald-200/60'
                ],
            ]
        ];
        $groups = array_merge(['grp_employee_portal' => $empPortalGroup], $groups);
    }

    return $groups;
}
