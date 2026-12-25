<?php
declare(strict_types=1);

/**
 * Enterprise Warehouse Pack Confirmation & Return Intake Scanner Desk
 * Fast-action terminal with audio chimes, mobile camera QR/barcode scanner & auto restock.
 * Strictly < 240 lines (FAANG modular architecture, Rule 3 compliant).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$currentAdmin = baby_katha_current_admin() ?? [];
$actorName = htmlspecialchars(trim((string)($currentAdmin['name'] ?? 'Warehouse Staff')));

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6 max-w-6xl mx-auto pb-16 sm:pb-0">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-barcode"></i> Warehouse Logistics Terminal
            </div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                ওয়্যারহাউস প্যাকিং সিল ও রিটার্ন স্ক্যানার ডেস্ক
            </h1>
            <p class="text-xs text-slate-500">পার্সেল স্টিকার QR/বারকোড স্ক্যানে ১-সেকেন্ডে প্যাকিং সিল বা রিটার্ন গ্রহণ ও অটো স্টক রিস্টোর।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="courier_hub.php" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition inline-flex items-center whitespace-nowrap shrink-0">
                <i class="fa-solid fa-truck mr-1"></i> কুরিয়ার হাব
            </a>
            <a href="print_stickers.php" target="_blank" class="px-3.5 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-sm transition inline-flex items-center whitespace-nowrap shrink-0">
                <i class="fa-solid fa-print mr-1"></i> স্টিকার প্রিন্ট
            </a>
        </div>
    </div>

    <!-- Live KPI Stats Bar -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-between">
            <div><span class="text-xs font-bold text-emerald-700 uppercase">আজ প্যাকড ও সিল</span><div class="text-3xl font-black text-slate-900 mt-1" id="stat-packed">0</div></div>
            <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold"><i class="fa-solid fa-circle-check"></i></div>
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-between">
            <div><span class="text-xs font-bold text-amber-700 uppercase">আজ রিটার্ন গৃহীত</span><div class="text-3xl font-black text-slate-900 mt-1" id="stat-returned">0</div></div>
            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold"><i class="fa-solid fa-rotate-left"></i></div>
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-between">
            <div><span class="text-xs font-bold text-indigo-700 uppercase">প্যাকিং অপেক্ষমাণ</span><div class="text-3xl font-black text-slate-900 mt-1" id="stat-pending">0</div></div>
            <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl font-bold"><i class="fa-solid fa-dolly"></i></div>
        </div>
    </div>

    <!-- Mode Selector & Input Command Terminal -->
    <div class="bg-white rounded-3xl border-2 border-slate-200 p-4 sm:p-6 shadow-sm space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
            <button type="button" id="modeBtn-pack" onclick="setScannerMode('pack')" class="p-3.5 rounded-2xl border-2 border-emerald-500 bg-emerald-50 text-left transition flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-base shrink-0"><i class="fa-solid fa-truck-fast"></i></div>
                <div><div class="text-xs font-black text-emerald-950">📦 ১. যাওয়া স্ক্যান (ডিসপ্যাচ)</div><div class="text-[10px] text-emerald-700">স্ক্যান করে সিল ও রাইডারে হ্যান্ডওভার নিশ্চিত</div></div>
            </button>
            <button type="button" id="modeBtn-inspect" onclick="setScannerMode('inspect')" class="p-3.5 rounded-2xl border-2 border-slate-200 bg-white hover:bg-indigo-50 text-left transition flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-base shrink-0"><i class="fa-solid fa-magnifying-glass-chart"></i></div>
                <div><div class="text-xs font-black text-slate-900">🔍 ২. পার্সেল তথ্য তদন্ত ও যাচাই</div><div class="text-[10px] text-slate-500">ভুল/মিসিং সন্দেহ হলে আনমাস্কড হিস্ট্রি চেক</div></div>
            </button>
            <button type="button" id="modeBtn-return" onclick="setScannerMode('return')" class="p-3.5 rounded-2xl border-2 border-slate-200 bg-white hover:bg-amber-50 text-left transition flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center text-base shrink-0"><i class="fa-solid fa-boxes-packing"></i></div>
                <div><div class="text-xs font-black text-slate-900">↩️ ৩. রিটার্ন স্ক্যান (ইনটেক)</div><div class="text-[10px] text-slate-500">ফেরত পার্সেল গ্রহণ ও ইনভেন্টরি স্টক রিস্টোর</div></div>
            </button>
        </div>

        <!-- Scan Input Field & Camera Scanner Toggle -->
        <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-700">
                <label for="scanner-input" class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>স্ক্যানার ইনপুট (Ready to Scan)</span>
                </label>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleCameraScanner()" class="px-3 py-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-black transition flex items-center gap-1.5 shadow-xs">
                        <i class="fa-solid fa-camera"></i> <span id="cam-btn-text">মোবাইল ক্যামেরা স্ক্যানার অন</span>
                    </button>
                    <div class="flex items-center gap-1 text-slate-500">
                        <input type="checkbox" id="soundToggle" checked class="rounded text-emerald-600">
                        <label for="soundToggle" class="cursor-pointer text-[11px]"><i class="fa-solid fa-volume-high"></i> বিপ অন</label>
                    </div>
                </div>
            </div>

            <!-- Mobile Camera Live Viewport -->
            <div id="qr-reader-container" class="hidden my-3 max-w-sm mx-auto overflow-hidden rounded-2xl border-2 border-indigo-500 bg-black shadow-lg">
                <div id="qr-reader" class="w-full"></div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch gap-2.5">
                <input type="text" id="scanner-input" autocomplete="off" placeholder="বারকোড/QR স্ক্যান করুন বা অর্ডার নং / কনসাইনমেন্ট লিখুন..." class="flex-1 min-w-0 text-sm sm:text-lg font-mono font-black text-slate-900 px-4 sm:px-5 py-3.5 sm:py-4 rounded-2xl border-2 border-slate-300 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 focus:outline-none transition bg-slate-50 focus:bg-white" />
                <button type="button" onclick="submitCurrentScan()" class="px-6 py-3.5 sm:py-4 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-black transition flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap">
                    <span>কনফার্ম</span> <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- Live Scan Result Card -->
        <div id="scan-result-card" class="hidden rounded-2xl p-5 border-2 transition-all duration-300 space-y-3"></div>
    </div>

    <!-- Recent Session Scans Stream -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i> এই সেশনের স্ক্যান হিস্ট্রি
        </h3>
        <div id="scan-history-empty" class="p-4 text-center text-xs text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
            এখনো কোনো স্ক্যান করা হয়নি।
        </div>
        <div id="scan-history-mobile" class="hidden md:hidden space-y-2"></div>
        <div id="scanHistoryTableWrap" class="hidden overflow-x-auto">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                    <tr>
                        <th class="p-2.5">সময়</th><th class="p-2.5">অর্ডার #</th><th class="p-2.5">গ্রাহকের নাম ও ফোন</th>
                        <th class="p-2.5">পণ্য</th><th class="p-2.5">COD বিল</th><th class="p-2.5">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="scan-history-tbody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script src="assets/js/scanner_desk.js?v=<?= filemtime(__DIR__ . '/assets/js/scanner_desk.js') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
