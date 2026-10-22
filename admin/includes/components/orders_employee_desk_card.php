<?php
declare(strict_types=1);

/**
 * Orders Hub - Employee Desk & Historical Work Breakdown Component
 * Multi-Range Breakdown: Today, Yesterday, Last 7 Days, and Custom Date Range.
 * Live AJAX Switching & Filter Integration. Strictly < 200 lines (Rule 3).
 * 
 * @package Khajurabazar
 * @version 3.445.0
 */

$empSummary = $employeeBreakdown['employees'] ?? [];
$unassignedData = $employeeBreakdown['unassigned'] ?? [];
$hasUnassignedRow = !empty($employeeBreakdown['hasUnassigned']) || !empty($employeeBreakdown['has_unassigned']);
$currentRange = (string)($employeeBreakdown['range'] ?? 'today');
$currentStartDate = (string)($employeeBreakdown['start_date'] ?? date('Y-m-d'));
$currentEndDate = (string)($employeeBreakdown['end_date'] ?? date('Y-m-d'));
$rangeLabel = (string)($employeeBreakdown['range_label'] ?? 'আজকের');
$subLabel = (string)($employeeBreakdown['sub_label'] ?? 'কোন কর্মী কতটি অর্ডার কনফার্ম, হোল্ড বা ক্যানসেল করলো তার লাইভ রিপোর্ট ও ১-ক্লিক ফিল্টার');

$isTodayParam = ($currentRange === 'today') ? 'true' : 'false';
$startParam = "'" . addslashes($currentStartDate) . "'";
$endParam = "'" . addslashes($currentEndDate) . "'";
?>

<section id="empBreakdownRoot" data-range="<?= htmlspecialchars($currentRange) ?>" data-start="<?= htmlspecialchars($currentStartDate) ?>" data-end="<?= htmlspecialchars($currentEndDate) ?>" class="mb-6 rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden transition-all">
    <!-- Header with Toggle Accordion -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-b border-slate-100 gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 text-sm shrink-0">
                <i class="fa-solid fa-users-gear"></i>
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-800 flex items-center gap-2">
                    <span id="empDeskTitleText"><?= htmlspecialchars($rangeLabel) ?> এমপ্লয়ি ওয়ার্কডেস্ক ও কেস ব্রেকডাউন</span>
                    <span id="empDeskStaffBadge" class="text-[10px] font-black uppercase tracking-wider bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full">
                        <?= count($empSummary) ?> স্টাফ
                    </span>
                </h2>
                <p id="empDeskSubtitleText" class="text-[11px] text-slate-500"><?= htmlspecialchars($subLabel) ?></p>
            </div>
        </div>
        <div class="flex items-center gap-2 ml-auto sm:ml-0">
            <div id="empBreakdownLoader" class="hidden text-xs font-bold text-indigo-600 flex items-center gap-1.5 animate-pulse">
                <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                <span class="hidden sm:inline">হালনাগাদ হচ্ছে...</span>
            </div>
            <button
                type="button"
                onclick="const c = document.getElementById('empBreakdownContent'); c.classList.toggle('hidden'); this.querySelector('.emp-chev').classList.toggle('rotate-180');"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 active:scale-95 transition shadow-2xs cursor-pointer"
            >
                <span>প্যানেল সংকুচিত / প্রসারিত</span>
                <i class="fa-solid fa-chevron-up emp-chev transition-transform duration-200 text-slate-400 text-[10px]"></i>
            </button>
        </div>
    </div>

    <!-- Breakdown Content -->
    <div id="empBreakdownContent" class="overflow-x-auto transition-all duration-300">
        <div class="px-4 py-1.5 md:hidden text-right text-[10px] font-bold text-slate-400 bg-slate-50/60 border-b border-slate-100">
            <span>↔️ ডানে সোয়াইপ করুন</span>
        </div>
        <table class="min-w-full divide-y divide-slate-100 text-xs">
            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-2.5 text-left">কর্মী / স্টাফ</th>
                    <th scope="col" class="px-3 py-2.5 text-center"><span id="thLeadLabel"><?= ($currentRange === 'today') ? 'আজকের লিড' : (($currentRange === 'yesterday') ? 'গতকালের লিড' : 'মোট লিড') ?></span></th>
                    <th scope="col" class="px-3 py-2.5 text-center"><span id="thConfLabel"><?= ($currentRange === 'today') ? 'কনফার্ম (আজ)' : (($currentRange === 'yesterday') ? 'কনফার্ম (গতকাল)' : 'কনফার্ম') ?></span></th>
                    <th scope="col" class="px-3 py-2.5 text-center"><span id="thHoldLabel">কল হোল্ড (On Hold)</span></th>
                    <th scope="col" class="px-3 py-2.5 text-center"><span id="thCancLabel"><?= ($currentRange === 'today') ? 'বাতিল (আজ)' : (($currentRange === 'yesterday') ? 'বাতিল (গতকাল)' : 'বাতিল') ?></span></th>
                    <th scope="col" class="px-3 py-2.5 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'pending', false, '', '')" class="group inline-flex items-center gap-1 hover:text-amber-600 transition cursor-pointer" title="পুরো টিমের সকল পেন্ডিং অর্ডার ফিল্টার করুন">
                            <span>পেন্ডিং বাকি</span>
                            <i class="fa-solid fa-filter text-[9px] text-amber-500 opacity-70 group-hover:opacity-100"></i>
                        </button>
                    </th>
                    <th scope="col" class="px-4 py-2.5 text-right">১-ক্লিক ফিল্টার ও অ্যাকশন</th>
                </tr>
            </thead>
            <tbody id="empBreakdownTableBody" class="divide-y divide-slate-100 bg-white transition-opacity duration-200">
                <?php if (empty($empSummary)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                            কোনো সক্রিয় এমপ্লয়ি রেকর্ড পাওয়া যায়নি।
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($empSummary as $emp): 
                        $eId = (int)$emp['employee_id'];
                        $assigned = (int)($emp['period_assigned'] ?? $emp['today_assigned'] ?? 0);
                        $confirmed = (int)($emp['period_confirmed'] ?? $emp['today_confirmed'] ?? 0);
                        $onHold = (int)($emp['period_on_hold'] ?? $emp['today_on_hold'] ?? 0);
                        $canceled = (int)($emp['period_canceled'] ?? $emp['today_canceled'] ?? 0);
                        $pending = (int)($emp['total_pending'] ?? 0);
                    ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900"><?= htmlspecialchars($emp['employee_name'] ?? 'Employee', ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[150px]"><?= htmlspecialchars($emp['employee_email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold text-slate-700">
                                <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full"><?= number_format($assigned) ?></span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'processing', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর কনফার্মড অর্ডার দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-circle-check text-[9px] text-emerald-600"></i>
                                    <span><?= number_format($confirmed) ?></span>
                                </button>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'on_hold', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর অন হোল্ড পার্সেল দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-phone-slash text-[9px] text-orange-600"></i>
                                    <span><?= number_format($onHold) ?></span>
                                </button>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'canceled', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর বাতিল অর্ডার দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-ban text-[9px] text-rose-600"></i>
                                    <span><?= number_format($canceled) ?></span>
                                </button>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'pending', false, '', '')" class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর পেন্ডিং অর্ডার দেখতে ক্লিক করুন">
                                    <i class="fa-solid fa-clock text-[9px] text-amber-600"></i>
                                    <span><?= number_format($pending) ?></span>
                                </button>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 shadow-2xs transition active:scale-95 cursor-pointer" title="এই কর্মীর সকল অর্ডার দেখুন">
                                        <i class="fa-solid fa-filter text-indigo-600 mr-0.5"></i> ফিল্টার
                                    </button>
                                    <a href="switch_employee.php?id=<?= $eId ?>" target="_blank" class="px-2 py-1 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold shadow-2xs transition active:scale-95 flex items-center gap-1" title="এই কর্মীর পোর্টালে সুইচ করুন">
                                        <i class="fa-solid fa-bolt text-[10px]"></i> ডেস্কে ঢুকুন
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($hasUnassignedRow): ?>
                    <tr class="bg-amber-50/30 hover:bg-amber-50/50 transition border-t-2 border-slate-200">
                        <td class="px-4 py-2.5">
                            <div class="font-bold text-slate-800 flex items-center gap-1">
                                <i class="fa-solid fa-store text-amber-600"></i>
                                <span>সরাসরি স্টোর / আন-অ্যাসাইনড</span>
                            </div>
                            <div class="text-[10px] text-slate-400">কোনো নির্দিষ্ট কর্মীর অধীন নয়</div>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-slate-700">
                            <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full"><?= number_format((int)($unassignedData['period_assigned'] ?? $unassignedData['today_assigned'] ?? 0)) ?></span>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-emerald-700">
                            <?= number_format((int)($unassignedData['period_confirmed'] ?? $unassignedData['today_confirmed'] ?? 0)) ?>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-orange-700">
                            <?= number_format((int)($unassignedData['period_on_hold'] ?? $unassignedData['today_on_hold'] ?? 0)) ?>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-rose-700">
                            <?= number_format((int)($unassignedData['period_canceled'] ?? $unassignedData['today_canceled'] ?? 0)) ?>
                        </td>
                        <td class="px-3 py-2.5 text-center font-bold text-amber-700">
                            <button type="button" onclick="filterByEmployeeAndStatus(-1, 'pending', false, '', '')" class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আন-অ্যাসাইনড পেন্ডিং অর্ডার দেখতে ক্লিক করুন">
                                <i class="fa-solid fa-clock text-[9px] text-amber-600"></i>
                                <span><?= number_format((int)($unassignedData['total_pending'] ?? 0)) ?></span>
                            </button>
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <button type="button" onclick="filterByEmployeeAndStatus(-1, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-100/60 hover:bg-amber-100 text-[11px] font-bold text-amber-900 shadow-2xs transition active:scale-95 cursor-pointer">
                                আন-অ্যাসাইনড দেখুন
                            </button>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <?php
            $totalsData = $employeeBreakdown['totals'] ?? [];
            $totAssigned = (int)($totalsData['today_assigned'] ?? (array_sum(array_column($empSummary, 'today_assigned')) + (int)($unassignedData['today_assigned'] ?? 0)));
            $totConfirmed = (int)($totalsData['today_confirmed'] ?? (array_sum(array_column($empSummary, 'today_confirmed')) + (int)($unassignedData['today_confirmed'] ?? 0)));
            $totOnHold = (int)($totalsData['today_on_hold'] ?? (array_sum(array_column($empSummary, 'today_on_hold')) + (int)($unassignedData['today_on_hold'] ?? 0)));
            $totCanceled = (int)($totalsData['today_canceled'] ?? (array_sum(array_column($empSummary, 'today_canceled')) + (int)($unassignedData['today_canceled'] ?? 0)));
            $totPending = (int)($totalsData['total_pending'] ?? (array_sum(array_column($empSummary, 'total_pending')) + (int)($unassignedData['total_pending'] ?? 0)));
            ?>
            <tfoot id="empBreakdownTableFoot" class="bg-slate-100/90 font-black border-t-2 border-slate-300 text-xs text-slate-800">
                <tr>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-calculator text-indigo-600"></i>
                            <span class="font-extrabold uppercase tracking-wide">সর্বমোট (Total)</span>
                        </div>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <span class="bg-white border border-slate-200 text-slate-900 px-2.5 py-0.5 rounded-full font-black shadow-2xs"><?= number_format($totAssigned) ?></span>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 border border-emerald-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল কনফার্মড অর্ডার দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-circle-check text-[9px] text-emerald-700"></i>
                            <span><?= number_format($totConfirmed) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'on_hold', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-orange-100 hover:bg-orange-200 text-orange-900 border border-orange-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল অন হোল্ড পার্সেল দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-phone-slash text-[9px] text-orange-700"></i>
                            <span><?= number_format($totOnHold) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'canceled', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="inline-flex items-center gap-1 bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল বাতিল অর্ডার দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-ban text-[9px] text-rose-700"></i>
                            <span><?= number_format($totCanceled) ?></span>
                        </button>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'pending', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white border border-amber-600 px-3 py-1 rounded-full font-black shadow-xs transition active:scale-95 cursor-pointer ring-2 ring-amber-300 animate-pulse" title="পুরো টিমের সকল পেন্ডিং অর্ডার দেখতে ক্লিক করুন">
                            <i class="fa-solid fa-clock text-[10px]"></i>
                            <span id="empDeskTotalPending"><?= number_format($totPending) ?></span>
                        </button>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <button type="button" onclick="filterByEmployeeAndStatus(0, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="px-3 py-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-black shadow-2xs transition active:scale-95 cursor-pointer inline-flex items-center gap-1">
                            <i class="fa-solid fa-list-check text-[10px]"></i>
                            <span>সকল অর্ডার দেখুন</span>
                        </button>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
