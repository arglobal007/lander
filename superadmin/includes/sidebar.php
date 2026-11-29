<?php
declare(strict_types=1);

/**
 * Superadmin Sidebar Navigation Component
 * Strictly modularized (< 100 lines, FAANG Rule 3 compliant)
 */
?>
<!-- Sidebar Navigation -->
<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'" class="fixed md:static inset-y-0 left-0 top-16 z-40 w-64 bg-slate-900 border-r border-slate-800 transition-transform duration-200 ease-in-out flex flex-col justify-between">
    <div class="p-4 space-y-6">
        <div>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">প্ল্যাটফর্ম পরিচালনা</p>
            <ul class="space-y-1">
                <li>
                    <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'index.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-chart-pie w-4"></i> ড্যাশবোর্ড ওভারভিউ
                    </a>
                </li>
                <li>
                    <a href="tenants.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'tenants.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-store w-4"></i> স্টোর ও অ্যাডমিন তালিকা
                    </a>
                </li>
                <li>
                    <a href="trends.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'trends.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-fire w-4 text-amber-400"></i> উইনিং প্রোডাক্ট রাডার
                    </a>
                </li>
                <li>
                    <a href="data_lake.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'data_lake.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-database w-4 text-blue-400"></i> সেন্ট্রাল কাস্টমার লেক
                    </a>
                </li>
                <li>
                    <a href="fraud_shield.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'fraud_shield.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-shield-halved w-4 text-rose-400"></i> সেন্ট্রাল ফ্রড শিল্ড
                    </a>
                </li>
                <li>
                    <a href="billing.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'billing.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-credit-card w-4 text-emerald-400"></i> সাবস্ক্রিপশন ও বিলিং
                    </a>
                </li>
                <li>
                    <a href="sms_wallet.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'sms_wallet.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-comment-sms w-4 text-cyan-400"></i> এসএমএস ও ওয়ালেট
                    </a>
                </li>
                <li>
                    <a href="ai_gateway.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'ai_gateway.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-robot w-4 text-violet-400"></i> এআই মাস্টার গেটওয়ে
                    </a>
                </li>
                <li>
                    <a href="b2b_catalog.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'b2b_catalog.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-boxes-stacked w-4 text-amber-400"></i> B2B হোলসেল হাব
                    </a>
                </li>
                <li>
                    <a href="courier_arbitrage.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'courier_arbitrage.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-truck-fast w-4 text-blue-400"></i> কুরিয়ার আরবিট্রেজ
                    </a>
                </li>
                <li>
                    <a href="employees.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'employees.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-users-gear w-4 text-purple-400"></i> স্টাফ ও এমপ্লয়ি হাব
                    </a>
                </li>
                <li>
                    <a href="backups.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition <?= $currentScript === 'backups.php' ? 'bg-amber-500 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' ?>">
                        <i class="fa-solid fa-server w-4 text-emerald-400"></i> ক্লাউড ব্যাকআপ ও ভল্ট
                    </a>
                </li>
            </ul>
        </div>

        <div>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">সিস্টেম ইনফরমেশন</p>
            <div class="bg-slate-950/60 p-3 rounded-xl border border-slate-800 text-[11px] space-y-1.5 text-slate-400">
                <p class="flex justify-between"><span>Core Engine:</span> <span class="font-bold text-slate-200"><?= 'v' . (function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : '3.763.0')) ?></span></p>
                <p class="flex justify-between"><span>Architecture:</span> <span class="font-bold text-amber-400">Multi-Tenant SaaS</span></p>
                <p class="flex justify-between"><span>Cloud Host:</span> <span class="font-bold text-emerald-400">Hostinger Live</span></p>
            </div>
        </div>
    </div>

    <div class="p-4 border-t border-slate-800">
        <a href="logout.php" class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-rose-400 hover:bg-rose-500/10 rounded-xl transition">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> সুপার-অ্যাডমিন সাইনআউট
        </a>
    </div>
</aside>
