<?php
declare(strict_types=1);

/**
 * Orders Hub - Employee Desk & Historical Work Breakdown Component
 * Multi-Range Breakdown & Live AJAX Sorting by Courier Push, Confirmed, Leads, etc.
 * FAANG Modular Architecture (Strictly 200-300 lines - Rule 3).
 * 
 * @package Khajurabazar
 * @version 3.450.0
 */

$empSummary = $employeeBreakdown['employees'] ?? [];
$unassignedData = $employeeBreakdown['unassigned'] ?? [];
$hasUnassignedRow = !empty($employeeBreakdown['hasUnassigned']) || !empty($employeeBreakdown['has_unassigned']);
$currentRange = (string)($employeeBreakdown['range'] ?? 'today');
$currentStartDate = (string)($employeeBreakdown['start_date'] ?? date('Y-m-d'));
$currentEndDate = (string)($employeeBreakdown['end_date'] ?? date('Y-m-d'));
$rangeLabel = (string)($employeeBreakdown['range_label'] ?? 'আজকের');
$subLabel = (string)($employeeBreakdown['sub_label'] ?? 'কোন কর্মী কতটি পার্সেল কুরিয়ারে পাঠাল, কনফার্ম করল তার লাইভ র্যাংকিং ও ফিল্টার');

$isTodayParam = ($currentRange === 'today') ? 'true' : 'false';
$startParam = "'" . addslashes($currentStartDate) . "'";
$endParam = "'" . addslashes($currentEndDate) . "'";
$courierColTitle = ($currentRange === 'today') ? 'কুরিয়ার পুশ (আজ)' : (($currentRange === 'yesterday') ? 'কুরিয়ার পুশ (গতকাল)' : 'কুরিয়ার পুশ');
?>

<section id="empBreakdownRoot" data-range="<?= htmlspecialchars($currentRange) ?>" data-start="<?= htmlspecialchars($currentStartDate) ?>" data-end="<?= htmlspecialchars($currentEndDate) ?>" class="mb-6 rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden transition-all">
    <!-- Header with Live Date Filter & Accordion -->
    <div class="p-3.5 sm:p-4 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-b border-slate-100 space-y-3">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 text-sm shrink-0">
                    <i class="fa-solid fa-users-gear"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-800 flex items-center gap-2 flex-wrap">
                        <span id="empDeskTitleText"><?= htmlspecialchars($rangeLabel) ?> এমপ্লয়ি ওয়ার্কডেস্ক ও কেস ব্রেকডাউন</span>
                        <span id="empDeskStaffBadge" class="text-[10px] font-black uppercase tracking-wider bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full shrink-0"><?= count($empSummary) ?> স্টাফ</span>
                    </h2>
                    <p id="empDeskSubtitleText" class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($subLabel) ?></p>
                </div>
            </div>

            <!-- Compact Date Filter Pills & Collapse -->
            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap self-end sm:self-auto shrink-0">
                <div id="empBreakdownLoader" class="hidden text-xs font-bold text-indigo-600 items-center gap-1.5 animate-pulse mr-1">
                    <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                    <span class="hidden sm:inline">হালনাগাদ হচ্ছে...</span>
                </div>
                <div class="inline-flex flex-wrap p-0.5 bg-orange-50/70 border border-orange-200/70 rounded-xl shadow-sm gap-0.5 sm:gap-1 text-xs">
                    <button type="button" data-range="today" onclick="switchEmpBreakdownRange('today')" class="emp-pill-btn px-2.5 py-1 sm:px-3 sm:py-1 rounded-lg font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === 'today') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">আজ (Today)</button>
                    <button type="button" data-range="yesterday" onclick="switchEmpBreakdownRange('yesterday')" class="emp-pill-btn px-2.5 py-1 sm:px-3 sm:py-1 rounded-lg font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === 'yesterday') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">গতকাল (Yesterday)</button>
                    <button type="button" data-range="7days" onclick="switchEmpBreakdownRange('7days')" class="emp-pill-btn px-2.5 py-1 sm:px-3 sm:py-1 rounded-lg font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === '7days') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">৭ দিন (7 Days)</button>
                    <button type="button" data-range="custom" onclick="toggleDeskCustomDate()" class="emp-pill-btn px-2.5 py-1 sm:px-3 sm:py-1 rounded-lg font-bold transition cursor-pointer active:scale-95 flex items-center gap-1.5 <?= ($currentRange === 'custom') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">
                        <i class="fa-regular fa-calendar-days text-[11px]"></i><span>তারিখ ফিল্টার</span>
                    </button>
                </div>
                <button type="button" onclick="const c = document.getElementById('empBreakdownContent'); c.classList.toggle('hidden'); this.querySelector('.emp-chev').classList.toggle('rotate-180');" class="inline-flex items-center gap-1 px-2.5 py-1 sm:py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 active:scale-95 transition shadow-2xs cursor-pointer" title="প্যানেল সংকুচিত / প্রসারিত">
                    <span class="hidden md:inline">সংকুচিত</span>
                    <i class="fa-solid fa-chevron-up emp-chev transition-transform duration-200 text-slate-400 text-[10px]"></i>
                </button>
            </div>
        </div>

        <!-- Micro Custom Date Bar -->
        <div id="deskCustomDateBar" class="<?= ($currentRange === 'custom') ? 'flex' : 'hidden' ?> flex-wrap items-center justify-between gap-2 p-2.5 bg-indigo-50/50 rounded-xl border border-indigo-100 text-xs transition-all">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="font-extrabold text-indigo-900 flex items-center gap-1"><i class="fa-solid fa-sliders text-indigo-600"></i> তারিখ ফিল্টার:</span>
                <div class="flex items-center gap-1 bg-white px-2 py-1 rounded-lg border border-slate-200 shadow-2xs">
                    <label for="deskBreakdownStart" class="text-[10px] font-bold text-slate-400">শুরু / ফিক্সড তারিখ:</label>
                    <input type="date" id="deskBreakdownStart" value="<?= htmlspecialchars($currentStartDate) ?>" class="text-xs font-bold text-slate-700 bg-transparent border-0 focus:outline-none cursor-pointer">
                </div>
                <div class="flex items-center gap-1 bg-white px-2 py-1 rounded-lg border border-slate-200 shadow-2xs">
                    <label for="deskBreakdownEnd" class="text-[10px] font-bold text-slate-400">শেষ (ঐচ্ছিক):</label>
                    <input type="date" id="deskBreakdownEnd" value="<?= htmlspecialchars($currentEndDate) ?>" placeholder="ঐচ্ছিক" class="text-xs font-bold text-slate-700 bg-transparent border-0 focus:outline-none cursor-pointer">
                </div>
                <button type="button" onclick="applyDeskCustomDate()" class="inline-flex items-center gap-1 px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded-lg font-black shadow-2xs active:scale-95 transition cursor-pointer">
                    <i class="fa-solid fa-check text-[10px]"></i><span>ফিল্টার করুন</span>
                </button>
            </div>
            <p class="text-[11px] text-indigo-700 font-medium hidden sm:block">💡 ফিক্সড ১ দিন চাইলে শুধু শুরুর তারিখ দিন, ডেট রেঞ্জের জন্য দুটোই দিন</p>
        </div>
    </div>

    <!-- Quick Sorting & Filter Bar -->
    <div class="px-4 py-2 bg-slate-50/80 border-b border-slate-200/70 flex items-center justify-between gap-2 flex-wrap text-xs">
        <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-[11px] font-black text-slate-500 uppercase tracking-wide flex items-center gap-1"><i class="fa-solid fa-arrow-down-wide-short text-indigo-600"></i> সর্টিং:</span>
            <button type="button" onclick="sortEmpDeskTable('courier', this)" class="emp-sort-btn active-sort px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer bg-sky-600 text-white border-sky-600 shadow-2xs" data-sort="courier">
                <i class="fa-solid fa-truck-fast mr-1"></i> কুরিয়ার পুশ (সর্বোচ্চ)
            </button>
            <button type="button" onclick="sortEmpDeskTable('confirmed', this)" class="emp-sort-btn px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-slate-100" data-sort="confirmed">
                <i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i> কনফার্ম
            </button>
            <button type="button" onclick="sortEmpDeskTable('assigned', this)" class="emp-sort-btn px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-slate-100" data-sort="assigned">
                <i class="fa-solid fa-inbox text-slate-500 mr-1"></i> লিড
            </button>
            <button type="button" onclick="sortEmpDeskTable('pending', this)" class="emp-sort-btn px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-slate-100" data-sort="pending">
                <i class="fa-solid fa-clock text-amber-500 mr-1"></i> নিউ অর্ডার
            </button>
            <button type="button" onclick="sortEmpDeskTable('name', this)" class="emp-sort-btn px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-slate-100" data-sort="name">
                <i class="fa-solid fa-user text-indigo-500 mr-1"></i> নাম (A-Z)
            </button>
        </div>
        <div class="hidden sm:inline-flex items-center gap-1 text-[11px] text-slate-400">
            <span>💡 যেকোনো কলামের হেডারে ক্লিক করেও সর্ট করা যাবে</span>
        </div>
    </div>

    <!-- Breakdown Content -->
    <div id="empBreakdownContent" class="transition-all duration-300">
        <div class="hidden md:block overflow-x-auto">
        <table id="empDeskTable" class="w-full divide-y divide-slate-100 text-[11px]">
            <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500 select-none">
                <tr>
                    <th scope="col" onclick="sortEmpDeskTable('name')" class="px-2 py-2 text-left cursor-pointer hover:text-indigo-600 transition" title="নামানুসারে সাজান">কর্মী / স্টাফ <i id="sortIcon_name" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('assigned')" class="px-1.5 py-2 text-center cursor-pointer hover:text-indigo-600 transition" title="লিড অনুসারে সাজান"><span id="thLeadLabel"><?= ($currentRange === 'today') ? 'লিড' : (($currentRange === 'yesterday') ? 'গতকাল' : 'মোট লিড') ?></span> <i id="sortIcon_assigned" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('confirmed')" class="px-1.5 py-2 text-center cursor-pointer hover:text-indigo-600 transition" title="কনফার্ম অনুসারে সাজান"><span id="thConfLabel"><?= ($currentRange === 'today') ? 'কনফার্ম' : (($currentRange === 'yesterday') ? 'কনফার্ম' : 'কনফার্ম') ?></span> <i id="sortIcon_confirmed" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('courier')" class="px-1.5 py-2 text-center cursor-pointer hover:text-sky-700 transition bg-sky-50/50" title="কুরিয়ার পুশ অনুসারে সাজান"><span id="thCourierLabel" class="text-sky-900"><?= ($currentRange === 'today') ? 'কুরিয়ার' : $courierColTitle ?></span> <i id="sortIcon_courier" class="fa-solid fa-sort-down text-[11px] text-sky-600 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('hold')" class="px-1.5 py-2 text-center cursor-pointer hover:text-indigo-600 transition" title="হোল্ড অনুসারে সাজান"><span id="thHoldLabel">হোল্ড</span> <i id="sortIcon_hold" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('canceled')" class="px-1.5 py-2 text-center cursor-pointer hover:text-indigo-600 transition" title="বাতিল অনুসারে সাজান"><span id="thCancLabel">বাতিল</span> <i id="sortIcon_canceled" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" onclick="sortEmpDeskTable('pending')" class="px-1.5 py-2 text-center cursor-pointer hover:text-amber-600 transition" title="নিউ অর্ডার অনুসারে সাজান"><span>নিউ বাকি</span> <i id="sortIcon_pending" class="fa-solid fa-sort text-[9px] text-slate-300 ml-0.5"></i></th>
                    <th scope="col" class="px-2 py-2 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody id="empBreakdownTableBody" class="divide-y divide-slate-100 bg-white transition-opacity duration-200">
                <?php if (empty($empSummary)): ?>
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">কোনো সক্রিয় এমপ্লয়ি রেকর্ড পাওয়া যায়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($empSummary as $emp): 
                        $eId = (int)$emp['employee_id'];
                        $name = (string)($emp['employee_name'] ?? 'Employee');
                        $email = (string)($emp['employee_email'] ?? '');
                        $assigned = (int)($emp['period_assigned'] ?? $emp['today_assigned'] ?? 0);
                        $confirmed = (int)($emp['period_confirmed'] ?? $emp['today_confirmed'] ?? 0);
                        $activeConfirmed = (int)($emp['active_confirmed'] ?? $emp['total_confirmed'] ?? $confirmed);
                        $courier = (int)($emp['period_courier'] ?? $emp['today_courier'] ?? 0);
                        $onHold = (int)($emp['period_on_hold'] ?? $emp['today_on_hold'] ?? 0);
                        $canceled = (int)($emp['period_canceled'] ?? $emp['today_canceled'] ?? 0);
                        $periodPending = (int)($emp['period_pending'] ?? $emp['total_pending'] ?? 0);
                        $totalPending = (int)($emp['total_pending'] ?? $periodPending);
                    ?>
                        <tr class="emp-row hover:bg-slate-50/80 transition" data-id="<?= $eId ?>" data-name="<?= htmlspecialchars(strtolower($name), ENT_QUOTES, 'UTF-8') ?>" data-assigned="<?= $assigned ?>" data-confirmed="<?= $confirmed ?>" data-courier="<?= $courier ?>" data-hold="<?= $onHold ?>" data-canceled="<?= $canceled ?>" data-pending="<?= $totalPending ?>" data-period-pending="<?= $periodPending ?>">
                            <td class="px-2 py-2">
                                <div class="font-bold text-slate-900 truncate max-w-[125px]" title="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[9.5px] text-slate-400 truncate max-w-[125px]"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="px-1.5 py-2 text-center font-bold text-slate-700 whitespace-nowrap">
                                <span class="bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded-full"><?= number_format($assigned) ?></span>
                            </td>
                            <td class="px-1.5 py-2 text-center whitespace-nowrap">
                                <div class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50/80 p-0.5 shadow-2xs whitespace-nowrap">
                                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'processing', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-emerald-800 hover:bg-emerald-100 font-bold text-[10px] transition active:scale-95 cursor-pointer whitespace-nowrap" title="আজকের <?= $confirmed ?>টি কনফার্ম অর্ডার">
                                        <i class="fa-solid fa-circle-check text-[8.5px] text-emerald-600"></i><span>আজ: <?= number_format($confirmed) ?></span>
                                    </button>
                                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'processing', false, '', '')" class="text-[9.5px] font-black bg-emerald-600 hover:bg-emerald-700 text-white px-1.5 py-0.5 rounded-full transition active:scale-95 cursor-pointer shadow-2xs whitespace-nowrap" title="আগের ব্যাকলগসহ কুরিয়ারে যাওয়ার অপেক্ষায় মোট <?= number_format($activeConfirmed) ?>টি পার্সেল">
                                        মোট: <?= number_format($activeConfirmed) ?>
                                    </button>
                                </div>
                            </td>
                            <td class="px-1.5 py-2 text-center whitespace-nowrap">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'courier', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300 px-2 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর কুরিয়ার পুশ পার্সেল দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-truck-fast text-[9px] text-sky-600"></i><span><?= number_format($courier) ?></span>
                                </button>
                            </td>
                            <td class="px-1.5 py-2 text-center whitespace-nowrap">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'on_hold', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200/80 px-2 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর অন হোল্ড পার্সেল দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-phone-slash text-[9px] text-orange-600"></i><span><?= number_format($onHold) ?></span>
                                </button>
                            </td>
                            <td class="px-1.5 py-2 text-center whitespace-nowrap">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'canceled', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200/80 px-2 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর বাতিল অর্ডার দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-ban text-[9px] text-rose-600"></i><span><?= number_format($canceled) ?></span>
                                </button>
                            </td>
                            <td class="px-1.5 py-2 text-center whitespace-nowrap">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'new', false, '', '')" class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 px-1.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer whitespace-nowrap" title="আজকের <?= $periodPending ?>টি, আগের ব্যাকলগসহ মোট <?= $totalPending ?>টি নিউ অর্ডার বাকি। দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-clock text-[9px] text-amber-600"></i><span><?= number_format($periodPending) ?></span>
                                    <?php if ($totalPending > $periodPending): ?>
                                        <span class="text-[9.5px] font-black bg-amber-200 text-amber-950 px-1 rounded-sm" title="আগের ব্যাকলগসহ মোট <?= $totalPending ?>টি">(মোট <?= number_format($totalPending) ?>)</span>
                                    <?php endif; ?>
                                </button>
                            </td>
                            <td class="px-2 py-2 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1 justify-end">
                                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[10.5px] font-bold text-slate-700 shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর সকল অর্ডার দেখুন"><i class="fa-solid fa-filter text-indigo-600 mr-0.5"></i> ফিল্টার</button>
                                    <a href="switch_employee.php?id=<?= $eId ?>" target="_blank" class="px-2 py-1 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[10.5px] font-bold shadow-2xs transition active:scale-95 flex items-center gap-1" title="এই কর্মীর পোর্টালে সুইচ করুন"><i class="fa-solid fa-bolt text-[9.5px]"></i> ডেস্কে ঢুকুন</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($hasUnassignedRow): 
                    $uAssigned = (int)($unassignedData['period_assigned'] ?? $unassignedData['today_assigned'] ?? 0);
                    $uConfirmed = (int)($unassignedData['period_confirmed'] ?? $unassignedData['today_confirmed'] ?? 0);
                    $uActiveConfirmed = (int)($unassignedData['active_confirmed'] ?? $unassignedData['total_confirmed'] ?? $uConfirmed);
                    $uCourier = (int)($unassignedData['period_courier'] ?? $unassignedData['today_courier'] ?? 0);
                    $uOnHold = (int)($unassignedData['period_on_hold'] ?? $unassignedData['today_on_hold'] ?? 0);
                    $uCanceled = (int)($unassignedData['period_canceled'] ?? $unassignedData['today_canceled'] ?? 0);
                    $uPeriodPending = (int)($unassignedData['period_pending'] ?? $unassignedData['total_pending'] ?? 0);
                    $uTotalPending = (int)($unassignedData['total_pending'] ?? $uPeriodPending);
                ?>
                    <tr class="emp-row unassigned-row bg-amber-50/30 hover:bg-amber-50/50 transition border-t-2 border-slate-200" data-id="-1" data-name="unassigned" data-assigned="<?= $uAssigned ?>" data-confirmed="<?= $uConfirmed ?>" data-courier="<?= $uCourier ?>" data-hold="<?= $uOnHold ?>" data-canceled="<?= $uCanceled ?>" data-pending="<?= $uTotalPending ?>" data-period-pending="<?= $uPeriodPending ?>">
                        <td class="px-4 py-2.5">
                            <div class="font-bold text-slate-800 flex items-center gap-1"><i class="fa-solid fa-store text-amber-600"></i><span><?= htmlspecialchars((string)($unassignedData['employee_name'] ?? 'সরাসরি স্টোর / আন-অ্যাসাইনড')) ?></span></div>
                            <div class="text-[10px] text-slate-400"><?= htmlspecialchars((string)($unassignedData['employee_email'] ?? 'কোনো নির্দিষ্ট কর্মীর অধীন নয়')) ?></div>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-slate-700"><span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full"><?= number_format($uAssigned) ?></span></td>
                        <td class="px-3 py-2.5 text-center font-bold text-emerald-700">
                            <div class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50/80 p-0.5 shadow-2xs">
                                <button type="button" onclick="filterByEmployeeAndStatus(-1, 'processing', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-emerald-800 hover:bg-emerald-100 font-bold transition active:scale-95 cursor-pointer" title="আজকের <?= $uConfirmed ?>টি আন-অ্যাসাইনড কনফার্ম"><i class="fa-solid fa-circle-check text-[9px] text-emerald-600"></i><span>আজ: <?= number_format($uConfirmed) ?></span></button>
                                <button type="button" onclick="filterByEmployeeAndStatus(-1, 'processing', false, '', '')" class="text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white px-1.5 py-0.5 rounded-full transition active:scale-95 cursor-pointer shadow-2xs" title="মোট <?= number_format($uActiveConfirmed) ?>টি পার্সেল">মোট: <?= number_format($uActiveConfirmed) ?></button>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <button type="button" onclick="filterByEmployeeAndStatus(-1, 'courier', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আন-অ্যাসাইনড কুরিয়ার পার্সেল দেখতে ক্লিক করুন">
                                <i class="fa-solid fa-truck-fast text-[9px] text-sky-600"></i><span><?= number_format($uCourier) ?></span>
                            </button>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-orange-700"><?= number_format($uOnHold) ?></td>
                        <td class="px-3 py-2.5 text-center font-bold text-rose-700"><?= number_format($uCanceled) ?></td>
                        <td class="px-3 py-2.5 text-center font-bold text-amber-700">
                            <button type="button" onclick="filterByEmployeeAndStatus(-1, 'new', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আজকের <?= $uPeriodPending ?>টি, আগের ব্যাকলগসহ মোট <?= $uTotalPending ?>টি আন-অ্যাসাইনড নিউ অর্ডার বাকি">
                                <i class="fa-solid fa-clock text-[9px] text-amber-600"></i><span><?= number_format($uPeriodPending) ?></span>
                                <?php if ($uTotalPending > $uPeriodPending): ?>
                                    <span class="text-[10px] font-black bg-amber-200 text-amber-950 px-1 rounded-sm">(মোট <?= number_format($uTotalPending) ?>)</span>
                                <?php endif; ?>
                            </button>
                        </td>
                        <td class="px-4 py-2.5 text-right"><button type="button" onclick="filterByEmployeeAndStatus(-1, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-100/60 hover:bg-amber-100 text-[11px] font-bold text-amber-900 shadow-2xs transition active:scale-95 cursor-pointer">আন-অ্যাসাইনড দেখুন</button></td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <?php
            $totalsData = $employeeBreakdown['totals'] ?? [];
            $uRowCourier = (int)($unassignedData['period_courier'] ?? $unassignedData['today_courier'] ?? 0);
            $totAssigned = isset($totalsData['period_assigned']) ? (int)$totalsData['period_assigned'] : (array_sum(array_column($empSummary, 'today_assigned')) + ($uAssigned ?? 0));
            $totConfirmed = isset($totalsData['period_confirmed']) ? (int)$totalsData['period_confirmed'] : (array_sum(array_column($empSummary, 'today_confirmed')) + ($uConfirmed ?? 0));
            $totActiveConfirmed = isset($totalsData['active_confirmed']) ? (int)$totalsData['active_confirmed'] : (array_sum(array_column($empSummary, 'active_confirmed')) + ($uActiveConfirmed ?? 0));
            $totCourier = isset($totalsData['period_courier']) ? (int)$totalsData['period_courier'] : (array_sum(array_column($empSummary, 'today_courier')) + $uRowCourier);
            $totOnHold = isset($totalsData['period_on_hold']) ? (int)$totalsData['period_on_hold'] : (array_sum(array_column($empSummary, 'today_on_hold')) + ($uOnHold ?? 0));
            $totCanceled = isset($totalsData['period_canceled']) ? (int)$totalsData['period_canceled'] : (array_sum(array_column($empSummary, 'today_canceled')) + ($uCanceled ?? 0));
            $totPeriodPending = isset($totalsData['period_pending']) ? (int)$totalsData['period_pending'] : (array_sum(array_column($empSummary, 'period_pending')) + ($uPeriodPending ?? 0));
            $totTotalPending = isset($totalsData['total_pending']) ? (int)$totalsData['total_pending'] : (array_sum(array_column($empSummary, 'total_pending')) + ($uTotalPending ?? 0));
            ?>
            <tfoot id="empBreakdownTableFoot" class="bg-slate-100/90 font-black border-t-2 border-slate-300 text-xs text-slate-800">
                <tr>
                    <td class="px-4 py-3"><div class="flex items-center gap-1.5"><i class="fa-solid fa-calculator text-indigo-600"></i><span class="font-extrabold uppercase tracking-wide">সর্বমোট (Total)</span></div></td>
                    <td class="px-3 py-3 text-center"><span class="bg-white border border-slate-200 text-slate-900 px-2.5 py-0.5 rounded-full font-black shadow-2xs"><?= number_format($totAssigned) ?></span></td>
                    <td class="px-3 py-3 text-center">
                        <div class="inline-flex items-center rounded-full border border-emerald-400 bg-emerald-100/90 p-0.5 shadow-2xs">
                            <button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-emerald-900 hover:bg-emerald-200 font-black transition active:scale-95 cursor-pointer" title="আজকের সর্বমোট <?= $totConfirmed ?>টি কনফার্ম পার্সেল">
                                <i class="fa-solid fa-circle-check text-[9px] text-emerald-700"></i><span>আজ: <?= number_format($totConfirmed) ?></span>
                            </button>
                            <button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', false, '', '')" class="text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-0.5 rounded-full transition active:scale-95 cursor-pointer shadow-2xs" title="পুরো টিমের কুরিয়ারে যাওয়ার অপেক্ষায় মোট <?= number_format($totActiveConfirmed) ?>টি কনফার্ম পার্সেল">
                                মোট: <?= number_format($totActiveConfirmed) ?>
                            </button>
                        </div>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'courier', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল কুরিয়ার পুশ পার্সেল দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-truck-fast text-[9px] text-sky-700"></i><span><?= number_format($totCourier) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'on_hold', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-orange-100 hover:bg-orange-200 text-orange-900 border border-orange-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল অন হোল্ড পার্সেল দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-phone-slash text-[9px] text-orange-700"></i><span><?= number_format($totOnHold) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'canceled', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল বাতিল অর্ডার দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-ban text-[9px] text-rose-700"></i><span><?= number_format($totCanceled) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'new', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white border border-amber-600 px-3 py-1 rounded-full font-black shadow-xs transition active:scale-95 cursor-pointer ring-2 ring-amber-300" title="আজকের <?= $totPeriodPending ?>টি, আগের ব্যাকলগসহ পুরো টিমের মোট <?= $totTotalPending ?>টি নিউ অর্ডার বাকি">
                            <i class="fa-solid fa-clock text-[10px]"></i>
                            <span id="empDeskTotalPending"><?= number_format($totPeriodPending) ?></span>
                            <?php if ($totTotalPending > $totPeriodPending): ?>
                                <span class="text-[10px] font-black bg-amber-200 text-amber-950 px-1.5 py-0.2 rounded-md">(মোট <?= number_format($totTotalPending) ?>)</span>
                            <?php endif; ?>
                        </button>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-3 py-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-black shadow-2xs transition active:scale-95 cursor-pointer inline-flex items-center gap-1">
                            <i class="fa-solid fa-list-check text-[10px]"></i><span>সকল অর্ডার দেখুন</span>
                        </button>
                    </td>
                </tr>
            </tfoot>
        </table>
        </div>
        <?php require __DIR__ . '/orders_employee_desk_mobile.php'; ?>
    </div>
</section>
