<?php
declare(strict_types=1);

/**
 * leads_recovery.php - Employee Dropped Leads & Half-Order Recovery Desk
 * Re-engage dropped checkouts, send 1-click WhatsApp pitches, and convert to confirmed orders.
 * Strictly Rule 3 Compliant (200 - 300 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = trim((string)($employee['name'] ?? 'Employee'));

if ($employeeId <= 0) {
    header('Location: login.php');
    exit;
}

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_lead_recovery_service.php';
$service = new EmployeeLeadRecoveryService($pdo, $employeeId);
$assignedPages = $service->getAssignedPages();
$counts = $service->getCounts();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>হাফ অর্ডার রিকভারি ডেস্ক | <?= htmlspecialchars($employeeName) ?> | khajurabazar.store</title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') document.documentElement.classList.add('dark');
            else { document.documentElement.classList.remove('dark'); if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light'); }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-amber-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-cart-arrow-down"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">হাফ অর্ডার ও ড্রপ-অফ লিড রিকভারি</h1>
                        <p class="text-[11px] text-gray-400">আপনার ল্যান্ডিং পেজে নম্বর দেওয়া অসম্পূর্ণ অর্ডারসমূহ</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>
                <button type="button" onclick="LeadRecoveryDesk.load()" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition flex items-center gap-1.5">
                    <i class="fas fa-arrows-rotate"></i> <span class="hidden sm:inline">রিফ্রেশ</span>
                </button>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 max-w-7xl w-full mx-auto space-y-4">
            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-2xs">
                    <span class="text-[11px] font-bold text-gray-500 dark:text-slate-400 block mb-1">মোট ড্রপ-অফ লিড</span>
                    <strong id="kpiTotal" class="text-xl font-black text-gray-900 dark:text-white"><?= $counts['total'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-amber-50/70 dark:bg-amber-950/30 rounded-2xl border border-amber-200/80 dark:border-amber-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-amber-700 dark:text-amber-400 block mb-1">ফলোআপ বাকি</span>
                    <strong id="kpiAbandoned" class="text-xl font-black text-amber-600 dark:text-amber-300"><?= $counts['abandoned'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-blue-50/70 dark:bg-blue-950/30 rounded-2xl border border-blue-200/80 dark:border-blue-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-blue-700 dark:text-blue-400 block mb-1">যোগাযোগকৃত</span>
                    <strong id="kpiContacted" class="text-xl font-black text-blue-600 dark:text-blue-300"><?= $counts['contacted'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/30 rounded-2xl border border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 block mb-1">অর্ডারে কনভার্টকৃত</span>
                    <strong id="kpiRecovered" class="text-xl font-black text-emerald-600 dark:text-emerald-300"><?= $counts['recovered'] ?> টি</strong>
                </div>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 p-3 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <button onclick="LeadRecoveryDesk.setFilter('all')" data-tab="all" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-amber-600 text-white transition">সবগুলো</button>
                    <button onclick="LeadRecoveryDesk.setFilter('abandoned')" data-tab="abandoned" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition">⏳ বাকি</button>
                    <button onclick="LeadRecoveryDesk.setFilter('contacted')" data-tab="contacted" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition">💬 যোগাযোগকৃত</button>
                    <button onclick="LeadRecoveryDesk.setFilter('recovered')" data-tab="recovered" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition">✓ রিকভার্ড</button>
                </div>
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                    <input type="text" id="leadSearchInput" oninput="LeadRecoveryDesk.onSearch(this.value)" placeholder="নাম, ফোন বা পণ্য খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 font-medium">
                </div>
            </div>

            <!-- Leads Cards Container -->
            <div id="leadsListContainer" class="space-y-3">
                <div class="p-8 text-center text-gray-400 text-xs bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800">লিড তালিকা লোড হচ্ছে...</div>
            </div>
        </main>
    </div>

    <!-- Embedded FAANG Client Controller -->
    <script>
    const LeadRecoveryDesk = (() => {
        let currentTab = 'all';
        let searchQuery = '';
        let leadsCache = [];

        async function load() {
            const container = document.getElementById('leadsListContainer');
            container.innerHTML = '<div class="p-8 text-center text-gray-400 text-xs bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800"><i class="fas fa-spinner fa-spin mr-2"></i>ডাটা লোড হচ্ছে...</div>';
            try {
                const res = await fetch('ajax_lead_recovery.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'list', status: currentTab, search: searchQuery })
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'ত্রুটি ঘটেছে');
                leadsCache = data.carts || [];
                updateCounts(data.counts);
                render();
            } catch (e) {
                container.innerHTML = `<div class="p-6 text-center text-rose-500 text-xs bg-white dark:bg-slate-900 rounded-2xl border border-rose-200 dark:border-rose-900">${e.message}</div>`;
            }
        }

        function updateCounts(c) {
            if (!c) return;
            document.getElementById('kpiTotal').innerText = (c.total || 0) + ' টি';
            document.getElementById('kpiAbandoned').innerText = (c.abandoned || 0) + ' টি';
            document.getElementById('kpiContacted').innerText = (c.contacted || 0) + ' টি';
            document.getElementById('kpiRecovered').innerText = (c.recovered || 0) + ' টি';
        }

        function render() {
            const container = document.getElementById('leadsListContainer');
            if (!leadsCache.length) {
                container.innerHTML = `
                    <div class="p-12 text-center bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 shadow-2xs">
                        <i class="fas fa-clipboard-check text-4xl text-gray-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="font-bold text-gray-600 dark:text-slate-300 text-sm">কোনো ড্রপ-অফ লিড পাওয়া যায়নি</p>
                        <p class="text-xs text-gray-400 mt-1">কাস্টমাররা ল্যান্ডিং পেজে তথ্য দিলে তাৎক্ষণিকভাবে এখানে চলে আসবে</p>
                    </div>`;
                return;
            }

            container.innerHTML = leadsCache.map(lead => {
                const isRec = lead.recovery_status === 'recovered';
                const isCont = lead.recovery_status === 'contacted';
                const stBadge = isRec 
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">✓ কনভার্টকৃত</span>'
                    : (isCont 
                        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-950 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800">💬 যোগাযোগকৃত</span>'
                        : '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 animate-pulse">⏳ ফলোআপ বাকি</span>');

                return `
                <div class="bg-white dark:bg-slate-900 rounded-2xl border ${isRec ? 'border-emerald-200 dark:border-emerald-900/60' : 'border-gray-200/90 dark:border-slate-800'} p-4 shadow-2xs space-y-3 transition hover:shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl ${isRec ? 'bg-emerald-50 dark:bg-emerald-950 text-emerald-600' : 'bg-amber-50 dark:bg-amber-950 text-amber-600'} flex items-center justify-center text-sm font-black shrink-0">
                                <i class="fas ${isRec ? 'fa-check' : 'fa-user'}"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-extrabold text-xs sm:text-sm text-gray-900 dark:text-white truncate">${lead.customer_name || 'গ্রাহক'}</h3>
                                <div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-slate-400 font-mono">
                                    <span>${lead.customer_phone}</span>
                                    <span>•</span>
                                    <span class="text-[10px]">${lead.time_ago}</span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            ${stBadge}
                            <div class="text-xs font-black text-amber-600 dark:text-amber-400 mt-1">৳${Number(lead.cart_total || 0).toLocaleString('en-IN')}</div>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-slate-800/60 text-xs space-y-1">
                        <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-slate-300">
                            <i class="fas fa-box text-amber-500"></i>
                            <span>${lead.product_name || 'পণ্য'}</span>
                        </div>
                        ${lead.customer_address ? `
                        <div class="flex items-start gap-1.5 text-[11px] text-gray-500 dark:text-slate-400">
                            <i class="fas fa-location-dot text-gray-400 mt-0.5"></i>
                            <span class="line-clamp-1">${lead.customer_address}</span>
                        </div>` : ''}
                    </div>

                    <div class="flex items-center gap-2 pt-1 border-t border-gray-100 dark:border-slate-800 flex-wrap">
                        <a href="${lead.wa_url}" target="_blank" onclick="LeadRecoveryDesk.markContacted(${lead.id})" class="flex-1 min-w-[120px] py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-2xs transition active:scale-95">
                            <i class="fab fa-whatsapp text-sm"></i> <span>WhatsApp অফার</span>
                        </a>
                        <a href="tel:${lead.clean_phone}" onclick="LeadRecoveryDesk.markContacted(${lead.id})" class="py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-2xs transition active:scale-95">
                            <i class="fas fa-phone-alt"></i> <span>কল</span>
                        </a>
                        ${!isRec ? `
                        <button type="button" onclick="LeadRecoveryDesk.convert(${lead.id})" class="py-2 px-3.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 text-xs font-black flex items-center justify-center gap-1.5 shadow-xs transition active:scale-95">
                            <i class="fas fa-check-circle"></i> <span>অর্ডারে কনভার্ট</span>
                        </button>` : `
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 px-2">
                            <i class="fas fa-check-double"></i> অর্ডার #${lead.order_id || ''}
                        </span>`}
                    </div>
                </div>`;
            }).join('');
        }

        async function markContacted(id) {
            try {
                await fetch('ajax_lead_recovery.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'mark_contacted', id })
                });
            } catch (e) {}
        }

        async function convert(id) {
            if (!confirm('আপনি কি এই লিডটি কনফার্ম লাইভ অর্ডারে রূপান্তর করতে চান? অর্ডারের সমস্ত সেলস পয়েন্ট আপনার একাউন্টে যোগ হবে।')) return;
            try {
                const res = await fetch('ajax_lead_recovery.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'convert', id })
                });
                const data = await res.json();
                if (data.success) {
                    alert('সাফল্য! ' + (data.message || 'অর্ডারে কনভার্ট সম্পন্ন হয়েছে!'));
                    load();
                } else {
                    alert(data.message || 'কনভার্ট ব্যর্থ হয়েছে।');
                }
            } catch (e) {
                alert('সার্ভার যোগাযোগে সমস্যা হয়েছে।');
            }
        }

        function setFilter(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab-btn').forEach(b => {
                const act = b.getAttribute('data-tab') === tab;
                b.className = act 
                    ? 'tab-btn px-3 py-1.5 rounded-xl font-bold bg-amber-600 text-white transition' 
                    : 'tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition';
            });
            load();
        }

        let searchDebounce = null;
        function onSearch(val) {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(() => {
                searchQuery = val.trim();
                load();
            }, 300);
        }

        document.addEventListener('DOMContentLoaded', load);
        return { load, setFilter, onSearch, markContacted, convert };
    })();
    </script>
</body>
</html>
