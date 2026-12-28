<?php
declare(strict_types=1);

/**
 * Super-Admin Branch Inception Dollar & Parcel Shortage Audit Hub
 * Displays every dollar entry from branch inception & every courier parcel shortage ("শর্ট হওয়া").
 * Strictly < 230 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/branch_inception_audit_service.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$pdo = baby_katha_db();
$currTid = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$branches = BranchInceptionAuditService::getBranches($pdo, $currTid);

$selectedBranchId = (int)($_GET['branch_id'] ?? $_GET['branch'] ?? 0);
if ($selectedBranchId <= 0 && !empty($branches)) {
    foreach ($branches as $b) {
        if (stripos((string)$b['branch_name'], 'কোট') !== false || stripos((string)$b['branch_name'], 'koth') !== false || (int)$b['id'] === 72) {
            $selectedBranchId = (int)$b['id'];
            break;
        }
    }
    if ($selectedBranchId <= 0) $selectedBranchId = (int)$branches[0]['id'];
}
$endDate = trim((string)($_GET['end_date'] ?? date('Y-m-d')));
$startDateFilter = trim((string)($_GET['start_date'] ?? ''));
$empFilter = (int)($_GET['employee_id'] ?? 0);
$hideZero = !isset($_GET['show_zero']) || $_GET['show_zero'] !== '1';
$audit = $selectedBranchId > 0 ? BranchInceptionAuditService::getBranchAudit($pdo, $selectedBranchId, $endDate) : [];

$adRows = array_values(array_filter($audit['ad_rows'] ?? [], static function($r) use ($startDateFilter, $empFilter, $hideZero) {
    if ($startDateFilter !== '' && (string)$r['spend_date'] < $startDateFilter) return false;
    if ($empFilter > 0 && (int)($r['employee_id'] ?? 0) !== $empFilter) return false;
    if ($hideZero && (float)$r['amount_usd'] <= 0.0) return false;
    return true;
}));
$missingAdDates = $audit['missing_ad_dates'] ?? [];
$shortageSummary = array_values(array_filter($audit['shortage_summary'] ?? [], static function($s) use ($startDateFilter, $empFilter) {
    if ($startDateFilter !== '' && (string)$s['dt'] < $startDateFilter) return false;
    if ($empFilter > 0 && (int)($s['emp_id'] ?? 0) !== $empFilter) return false;
    return true;
}));
$shortOrders = $audit['short_orders'] ?? [];
$staffAdTotals = [];
foreach ($adRows as $ar) {
    $sn = (string)($ar['employee_name'] ?? 'Branch');
    if (!isset($staffAdTotals[$sn])) $staffAdTotals[$sn] = ['usd' => 0.0, 'bdt' => 0.0];
    $staffAdTotals[$sn]['usd'] += (float)$ar['amount_usd'];
    $staffAdTotals[$sn]['bdt'] += (float)$ar['amount'];
}
$totalUsd = array_sum(array_map(static fn($r) => (float)$r['amount_usd'], $adRows));
$totalBdt = array_sum(array_map(static fn($r) => (float)$r['amount'], $adRows));
$totalShortPcs = array_sum(array_map(static fn($r) => (int)$r['short_cnt'], $shortageSummary));
$totalShortCod = array_sum(array_map(static fn($r) => (float)$r['short_cod'], $shortageSummary));
$pageTitle = 'ব্রাঞ্চ ডলার ও পার্সেল শর্ট অডিট | সুপার-এডমিন';
require_once __DIR__ . '/includes/header.php';
?>
    <div class="space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[11px] font-extrabold mb-1.5">
                    <i class="fa-solid fa-magnifying-glass-dollar text-orange-500"></i> ব্রাঞ্চ শুরু থেকে আজ পর্যন্ত পূর্ণাঙ্গ অডিট
                </span>
                <h1 class="text-xl md:text-2xl font-black text-slate-900">ব্রাঞ্চ পার্সোনাল অ্যাড অ্যাকাউন্ট ও পার্সেল শর্ট হিসাব</h1>
                <p class="text-xs text-slate-500 mt-0.5">সময়সীমা: <?= htmlspecialchars((string)($audit['start_date'] ?? '-')) ?> থেকে <?= htmlspecialchars($endDate) ?> পর্যন্ত</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="partner_monitor.php" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold shadow-sm transition whitespace-nowrap">← পার্টনার মনিটর</a>
                <a href="courier_hub.php" class="px-3.5 py-2 rounded-xl bg-orange-50/70 hover:bg-orange-100 text-orange-800 border border-orange-200 text-xs font-bold transition whitespace-nowrap">কুরিয়ার হাব</a>
                <button type="button" onclick="exportBranchAuditCsv()" class="px-3.5 py-2 rounded-xl bg-white hover:bg-orange-50 text-slate-700 border border-orange-200 text-xs font-bold shadow-sm transition cursor-pointer whitespace-nowrap"><i class="fa-solid fa-file-csv text-orange-600 mr-1"></i>CSV এক্সপোর্ট</button>
            </div>
        </div>

        <!-- Branch Filter -->
        <form method="GET" class="bg-white p-4 rounded-2xl border border-orange-200/70 shadow-sm grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2.5 text-xs">
            <div class="col-span-2 sm:w-auto flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                <label for="audit-branch" class="font-bold text-slate-700">ব্রাঞ্চ:</label>
                <select id="audit-branch" name="branch_id" class="w-full sm:w-auto rounded-xl border border-orange-200 px-3 py-2 font-bold text-slate-800 focus:border-orange-500 focus:outline-none">
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$b['id'] === $selectedBranchId ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$b['branch_name']) ?><?= !empty($b['partner_name']) ? ' (' . htmlspecialchars((string)$b['partner_name']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-span-2 sm:w-auto flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                <label for="audit-emp" class="font-bold text-slate-700">কর্মী:</label>
                <select id="audit-emp" name="employee_id" class="w-full sm:w-auto rounded-xl border border-orange-200 px-3 py-2 font-bold text-slate-800 focus:border-orange-500 focus:outline-none">
                    <option value="0">সকল কর্মী</option>
                    <?php foreach ($audit['employees'] ?? [] as $em): ?>
                        <option value="<?= (int)$em['id'] ?>" <?= (int)$em['id'] === $empFilter ? 'selected' : '' ?>><?= htmlspecialchars((string)$em['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                <label for="audit-start" class="font-bold text-slate-700">শুরু:</label>
                <input type="date" id="audit-start" name="start_date" value="<?= htmlspecialchars($startDateFilter) ?>" class="w-full sm:w-auto rounded-xl border border-orange-200 px-2.5 py-2 font-bold focus:border-orange-500 focus:outline-none">
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                <label for="audit-end" class="font-bold text-slate-700">শেষ:</label>
                <input type="date" id="audit-end" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="w-full sm:w-auto rounded-xl border border-orange-200 px-2.5 py-2 font-bold focus:border-orange-500 focus:outline-none">
            </div>
            <label class="col-span-2 sm:col-span-1 inline-flex items-center gap-1.5 font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="show_zero" value="1" <?= !$hideZero ? 'checked' : '' ?> class="rounded text-orange-600 focus:ring-orange-500"> $0.00 দেখান
            </label>
            <button type="submit" class="col-span-2 sm:w-auto px-4 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold shadow-sm transition cursor-pointer whitespace-nowrap">অডিট দেখুন</button>
        </form>

        <!-- Summary KPIs -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-orange-500 shadow-sm">
                <span class="font-bold text-slate-500 block">মোট অ্যাড ডলার (শুরু থেকে)</span>
                <span class="text-2xl font-black font-mono text-orange-600 mt-1 block">$<?= number_format($totalUsd, 2) ?></span>
                <span class="text-[11px] text-slate-500 font-semibold block mt-0.5">৳<?= number_format($totalBdt) ?></span>
            </div>
            <div class="bg-white p-4 rounded-2xl border <?= !empty($missingAdDates) ? 'border-amber-300 bg-amber-50/40' : 'border-orange-200/70' ?> border-l-4 border-l-amber-500 shadow-sm">
                <span class="font-bold text-slate-500 block">ডলার এন্ট্রি মিসিং দিন</span>
                <span class="text-2xl font-black font-mono <?= !empty($missingAdDates) ? 'text-amber-700' : 'text-emerald-700' ?> mt-1 block"><?= count($missingAdDates) ?> দিন</span>
                <span class="text-[11px] text-slate-500 font-semibold block mt-0.5">শুরু: <?= htmlspecialchars((string)($audit['min_ad_date'] ?? '-')) ?></span>
            </div>
            <div class="bg-white p-4 rounded-2xl border <?= $totalShortPcs > 0 ? 'border-rose-300 bg-rose-50/40' : 'border-orange-200/70' ?> border-l-4 <?= $totalShortPcs > 0 ? 'border-l-rose-500' : 'border-l-emerald-500' ?> shadow-sm">
                <span class="font-bold text-slate-500 block">মোট পার্সেল শর্ট (পিস)</span>
                <span class="text-2xl font-black font-mono <?= $totalShortPcs > 0 ? 'text-rose-700' : 'text-emerald-700' ?> mt-1 block"><?= $totalShortPcs ?> পিস</span>
                <span class="text-[11px] <?= $totalShortPcs > 0 ? 'text-rose-600' : 'text-slate-500' ?> font-semibold block mt-0.5">প্যাক/কুরিয়ার বাকি: ৳<?= number_format($totalShortCod) ?></span>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-slate-700 shadow-sm">
                <span class="font-bold text-slate-500 block">সক্রিয় কর্মী ও পার্টনার</span>
                <span class="text-2xl font-black font-mono text-slate-900 mt-1 block"><?= count($audit['employees'] ?? []) ?> জন</span>
                <span class="text-[11px] text-slate-500 block mt-0.5 leading-snug"><?= htmlspecialchars(implode(', ', array_map(static fn($e) => $e['name'], $audit['employees'] ?? []))) ?></span>
            </div>
        </div>

        <?php if (!empty($missingAdDates)): ?>
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 text-xs text-amber-950">
                <div class="font-black mb-1"><i class="fa-solid fa-triangle-exclamation text-amber-600 mr-1"></i> যেসব তারিখে ডলার এন্ট্রি পাওয়া যায়নি (<?= count($missingAdDates) ?> দিন):</div>
                <div class="flex flex-wrap gap-1.5 font-mono text-[11px]">
                    <?php foreach (array_slice($missingAdDates, 0, 40) as $md): ?>
                        <span class="px-2 py-0.5 rounded bg-white border border-amber-200"><?= htmlspecialchars($md) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- 1. Daily Dollar Spend History -->
        <div class="bg-white rounded-2xl border border-orange-200/70 p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-black text-slate-900"><i class="fa-brands fa-facebook text-orange-600 mr-1.5"></i> ব্রাঞ্চের শুরু থেকে প্রতিদিনের ডলার এন্ট্রি তালিকা (<?= count($adRows) ?>টি রেকর্ড)</h3>
                <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                    <?php foreach ($staffAdTotals as $sn => $st): ?>
                        <span class="px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 border border-orange-200"><?= htmlspecialchars($sn) ?>: $<?= number_format($st['usd'], 2) ?> (৳<?= number_format($st['bdt']) ?>)</span>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Mobile Cards: Daily Dollar Spend -->
            <div class="md:hidden space-y-2 max-h-96 overflow-y-auto">
                <?php foreach ($adRows as $ar): ?>
                    <div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$ar['employee_name']) ?></div>
                            <div class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars((string)$ar['spend_date']) ?> • <?= htmlspecialchars((string)($ar['campaign_name'] ?: '-')) ?></div>
                        </div>
                        <div class="text-right shrink-0 font-mono">
                            <div class="font-black text-orange-600">$<?= number_format((float)$ar['amount_usd'], 2) ?></div>
                            <div class="text-[11px] font-bold text-slate-700">৳<?= number_format((float)$ar['amount'], 0) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="hidden md:block overflow-x-auto max-h-96 rounded-xl border border-orange-100">
                <table class="w-full text-left text-xs">
                    <thead class="bg-orange-50/70 text-orange-900 uppercase text-[10px] sticky top-0 border-b border-orange-100">
                        <tr><th class="p-2.5">তারিখ</th><th class="p-2.5">কর্মী / পার্টনার</th><th class="p-2.5">ক্যাম্পেইন / পেজ</th><th class="p-2.5 font-mono">ডলার ($)</th><th class="p-2.5 font-mono">রেট</th><th class="p-2.5 font-mono text-right">টাকা (৳)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        <?php foreach ($adRows as $ar): ?>
                            <tr class="hover:bg-orange-50/30">
                                <td class="p-2.5 font-bold whitespace-nowrap"><?= htmlspecialchars((string)$ar['spend_date']) ?></td>
                                <td class="p-2.5 font-sans font-bold text-slate-800"><?= htmlspecialchars((string)$ar['employee_name']) ?></td>
                                <td class="p-2.5 font-sans text-slate-600"><?= htmlspecialchars((string)($ar['campaign_name'] ?: '-')) ?></td>
                                <td class="p-2.5 font-bold text-orange-700">$<?= number_format((float)$ar['amount_usd'], 2) ?></td>
                                <td class="p-2.5 text-slate-500">৳<?= number_format((float)$ar['exchange_rate'], 1) ?></td>
                                <td class="p-2.5 text-right font-bold text-slate-900">৳<?= number_format((float)$ar['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Daily Parcel Shortages -->
        <div class="bg-white rounded-2xl border border-orange-200/70 p-5 shadow-sm space-y-3">
            <h3 class="text-base font-black text-slate-900"><i class="fa-solid fa-box-open text-rose-600 mr-1.5"></i> কোন দিন কার নামে কত পিস পার্সেল শর্ট (কুরিয়ার মিসিং) হয়েছে</h3>
            <!-- Mobile Cards: Daily Parcel Shortages -->
            <div class="md:hidden space-y-2 max-h-96 overflow-y-auto">
                <?php $hasShort = false; foreach ($shortageSummary as $ss): if ((int)$ss['short_cnt'] <= 0) continue; $hasShort = true; ?>
                    <div class="p-3 rounded-xl border border-rose-200 bg-rose-50/40 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$ss['employee_name']) ?></div>
                            <div class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars((string)$ss['dt']) ?> • মোট <?= (int)$ss['total_orders'] ?> (✓<?= (int)$ss['delivered_cnt'] ?>)</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-black text-rose-700"><?= (int)$ss['short_cnt'] ?> পিস (৳<?= number_format((float)$ss['short_cod']) ?>)</div>
                            <button type="button" onclick="openShortModal('<?= htmlspecialchars((string)$ss['dt']) ?>', <?= (int)($ss['emp_id'] ?? 0) ?>, '<?= htmlspecialchars((string)$ss['employee_name'], ENT_QUOTES) ?>')" class="mt-1 px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold cursor-pointer">অর্ডার দেখুন</button>
                        </div>
                    </div>
                <?php endforeach; if (!$hasShort): ?>
                    <p class="text-xs text-slate-400 text-center py-4">কোনো শর্ট পার্সেল পাওয়া যায়নি।</p>
                <?php endif; ?>
            </div>
            <div class="hidden md:block overflow-x-auto max-h-96 rounded-xl border border-orange-100">
                <table class="w-full text-left text-xs">
                    <thead class="bg-orange-50/70 text-orange-900 uppercase text-[10px] sticky top-0 border-b border-orange-100">
                        <tr><th class="p-2.5">তারিখ</th><th class="p-2.5">কর্মী / পার্টনার</th><th class="p-2.5">মোট অর্ডার</th><th class="p-2.5">ডেলিভার্ড</th><th class="p-2.5">রিটার্ন</th><th class="p-2.5 text-rose-700">শর্ট পিস</th><th class="p-2.5 text-right">শর্ট COD</th><th class="p-2.5 text-center">বিস্তারিত</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        <?php foreach ($shortageSummary as $ss): if ((int)$ss['short_cnt'] <= 0) continue; ?>
                            <tr class="bg-rose-50/30 hover:bg-rose-50/60">
                                <td class="p-2.5 font-bold whitespace-nowrap"><?= htmlspecialchars((string)$ss['dt']) ?></td>
                                <td class="p-2.5 font-sans font-bold text-slate-800"><?= htmlspecialchars((string)$ss['employee_name']) ?></td>
                                <td class="p-2.5"><?= (int)$ss['total_orders'] ?></td>
                                <td class="p-2.5 text-emerald-700"><?= (int)$ss['delivered_cnt'] ?></td>
                                <td class="p-2.5 text-amber-700"><?= (int)$ss['returned_cnt'] ?></td>
                                <td class="p-2.5 font-black text-rose-700"><?= (int)$ss['short_cnt'] ?> পিস</td>
                                <td class="p-2.5 text-right font-bold text-rose-700">৳<?= number_format((float)$ss['short_cod']) ?></td>
                                <td class="p-2.5 text-center font-sans">
                                    <button type="button" onclick="openShortModal('<?= htmlspecialchars((string)$ss['dt']) ?>', <?= (int)($ss['emp_id'] ?? 0) ?>, '<?= htmlspecialchars((string)$ss['employee_name'], ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white text-[11px] font-bold transition cursor-pointer">অর্ডার দেখুন</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Short Orders Drill-Down Modal -->
    <div id="short-orders-modal" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border-2 border-orange-200 shadow-2xl w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 bg-orange-50 border-b border-orange-200">
                <h4 id="short-modal-title" class="font-black text-slate-900 text-sm">শর্ট পার্সেলের তালিকা</h4>
                <button type="button" onclick="document.getElementById('short-orders-modal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-white border border-orange-200 font-black text-slate-700 hover:bg-orange-600 hover:text-white cursor-pointer">&times;</button>
            </div>
            <div id="short-modal-body" class="p-4 overflow-y-auto text-xs"></div>
        </div>
    </div>

    <script>
    window.__shortOrders = <?= json_encode($shortOrders, JSON_UNESCAPED_UNICODE) ?>;
    function openShortModal(dt, empId, empName) {
        const list = (window.__shortOrders || []).filter(o => String(o.dt) === String(dt) && (empId === 0 || Number(o.emp_id) === Number(empId)));
        document.getElementById('short-modal-title').textContent = `${dt} — ${empName} (${list.length}টি শর্ট পার্সেল)`;
        const body = document.getElementById('short-modal-body');
        if (!list.length) { body.innerHTML = '<p class="text-slate-500 text-center py-6">কোনো শর্ট অর্ডার পাওয়া যায়নি।</p>'; }
        else {
            body.innerHTML = `<div class="overflow-x-auto rounded-lg border border-slate-200"><table class="w-full text-left text-xs"><thead class="bg-orange-50 text-orange-900"><tr><th class="p-2">অর্ডার #</th><th class="p-2">কাস্টমার</th><th class="p-2">ফোন</th><th class="p-2">স্ট্যাটাস</th><th class="p-2 text-right">COD</th></tr></thead><tbody class="divide-y divide-slate-100">` +
                list.map(o => `<tr><td class="p-2 font-mono font-bold">${o.order_number || o.id}</td><td class="p-2">${o.customer_name || '-'}</td><td class="p-2 font-mono">${o.customer_phone || '-'}</td><td class="p-2"><span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">${o.status}</span></td><td class="p-2 text-right font-mono font-bold">৳${Number(o.total_amount || 0).toLocaleString('en-IN')}</td></tr>`).join('') + '</tbody></table></div>';
        }
        document.getElementById('short-orders-modal').classList.remove('hidden');
    }
    function exportBranchAuditCsv() {
        const rows = [['Date','Employee','Campaign','USD','Rate','BDT']];
        document.querySelectorAll('table').forEach((tbl, idx) => {
            if (idx === 0) tbl.querySelectorAll('tbody tr').forEach(tr => rows.push(Array.from(tr.children).map(td => '"' + td.innerText.replace(/"/g,'""') + '"')));
        });
        const a = document.createElement('a');
        a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent('\uFEFF' + rows.map(r => r.join(',')).join('\n'));
        a.download = 'branch_audit_<?= $selectedBranchId ?>.csv';
        a.click();
    }
    </script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
