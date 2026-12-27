<?php
require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();
require_once __DIR__ . '/../includes/services/error_radar_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$statusFilter = trim((string)($_GET['status'] ?? 'open'));
if (!in_array($statusFilter, ['open', 'resolved', 'ignored', 'all'], true)) {
    $statusFilter = 'open';
}

$summary = ErrorRadarService::getSummary($pdo, $tenantId);
$errors = ErrorRadarService::listErrors($pdo, $tenantId, $statusFilter, 80);

$pageTitle = 'Auto Error Radar — Live Bug & Crash Monitor';
$activePage = 'error_radar';
require_once __DIR__ . '/includes/header.php';
?>
<div class="p-4 sm:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-radar text-rose-600"></i> Auto Error Radar
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">ওয়েবসাইট, অ্যাপ, কর্মী ও অ্যাডমিন প্যানেলের সকল JS/API/নেটওয়ার্ক ত্রুটি স্বয়ংক্রিয়ভাবে এখানে জমা হয়।</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="cleanErrorNoise()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                <i class="fa-solid fa-broom mr-1"></i> Clean Noise &amp; Fixed
            </button>
            <a href="error_radar.php?status=<?= urlencode($statusFilter) ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <i class="fa-solid fa-rotate-right mr-1"></i> Refresh
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Open Unique Bugs</div>
            <div class="text-2xl font-black text-rose-600 mt-1"><?= (int)($summary['open_unique'] ?? 0) ?></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Critical Open</div>
            <div class="text-2xl font-black text-amber-600 mt-1"><?= (int)($summary['critical_open'] ?? 0) ?></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Total Open Hits</div>
            <div class="text-2xl font-black text-slate-800 mt-1"><?= (int)($summary['open_hits'] ?? 0) ?></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Resolved Bugs</div>
            <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int)($summary['resolved_count'] ?? 0) ?></div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <?php foreach (['open' => 'Open', 'resolved' => 'Resolved', 'ignored' => 'Ignored', 'all' => 'All'] as $key => $label): ?>
            <a href="?status=<?= $key ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $statusFilter === $key ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="block lg:hidden p-4 space-y-3">
            <?php if (empty($errors)): ?>
                <div class="p-6 text-center text-slate-400 text-xs font-medium"><i class="fa-solid fa-circle-check text-emerald-500 text-xl mb-1 block"></i> কোনো এরর পাওয়া যায়নি (<?= htmlspecialchars($statusFilter) ?>)।</div>
            <?php else: foreach ($errors as $row):
                $sev = (string)($row['severity'] ?? 'error');
                $badge = $sev === 'critical' ? 'bg-rose-100 text-rose-700' : ($sev === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700');
            ?>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badge ?>"><?= htmlspecialchars(strtoupper($sev)) ?> • <?= htmlspecialchars((string)$row['error_type']) ?></span>
                        <span class="font-black text-slate-700"><?= (int)$row['occurrence_count'] ?> hits</span>
                    </div>
                    <div class="font-semibold text-slate-900 break-all"><?= htmlspecialchars((string)$row['message']) ?></div>
                    <div class="text-[11px] text-slate-500 font-mono truncate"><?= htmlspecialchars((string)$row['page_url']) ?></div>
                    <div class="flex items-center justify-between gap-1.5 pt-1">
                        <span class="text-[10px] text-slate-400"><?= htmlspecialchars((string)$row['last_seen_at']) ?></span>
                        <div class="flex items-center gap-1">
                            <?php if ($row['status'] !== 'resolved'): ?><button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'resolve')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold">Resolve</button><?php endif; ?>
                            <?php if ($row['status'] !== 'ignored'): ?><button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'ignore')" class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 text-[10px] font-bold">Ignore</button><?php endif; ?>
                            <?php if ($row['status'] !== 'open'): ?><button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'reopen')" class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 text-[10px] font-bold">Reopen</button><?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold border-b border-slate-100">
                    <tr>
                        <th class="p-3.5">Severity / Type</th>
                        <th class="p-3.5">Error Message &amp; Trace</th>
                        <th class="p-3.5">Page / Role</th>
                        <th class="p-3.5 text-center">Hits</th>
                        <th class="p-3.5">Last Seen</th>
                        <th class="p-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php if (empty($errors)): ?>
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400 font-medium">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-2 block"></i>
                            কোনো এরর পাওয়া যায়নি (<?= htmlspecialchars($statusFilter) ?>)। সিস্টেম একদম সুস্থ!
                        </td>
                    </tr>
                <?php else: foreach ($errors as $row):
                    $sev = (string)($row['severity'] ?? 'error');
                    $badge = $sev === 'critical' ? 'bg-rose-100 text-rose-700' : ($sev === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700');
                ?>
                    <tr class="hover:bg-slate-50/70 align-top" data-err-id="<?= (int)$row['id'] ?>">
                        <td class="p-3.5 whitespace-nowrap">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold <?= $badge ?>"><?= htmlspecialchars(strtoupper($sev)) ?></span>
                            <div class="text-[11px] text-slate-500 mt-1 font-mono"><?= htmlspecialchars((string)$row['error_type']) ?></div>
                        </td>
                        <td class="p-3.5 max-w-[260px] lg:max-w-sm">
                            <div class="font-semibold text-slate-900 break-all"><?= htmlspecialchars((string)$row['message']) ?></div>
                            <?php if (!empty($row['api_endpoint'])): ?>
                                <div class="text-[11px] text-indigo-600 font-mono mt-0.5 break-all">API: <?= htmlspecialchars((string)$row['api_endpoint']) ?> (HTTP <?= (int)$row['http_status'] ?>)</div>
                            <?php endif; ?>
                            <?php if (!empty($row['stack_trace'])): ?>
                                <details class="mt-1.5">
                                    <summary class="cursor-pointer text-[11px] font-bold text-slate-500 hover:text-slate-800">Stack Trace</summary>
                                    <pre class="mt-1 p-2 bg-slate-900 text-slate-100 rounded-lg text-[10px] overflow-x-auto max-h-40"><?= htmlspecialchars((string)$row['stack_trace']) ?></pre>
                                </details>
                            <?php endif; ?>
                            <?php if (!empty($row['resolution_note'])): ?>
                                <div class="mt-1 text-[11px] text-emerald-700 bg-emerald-50 px-2 py-1 rounded">Note: <?= htmlspecialchars((string)$row['resolution_note']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="p-3.5">
                            <div class="text-xs text-slate-700 font-mono break-all max-w-[180px]"><?= htmlspecialchars((string)$row['page_url']) ?></div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold"><?= htmlspecialchars((string)$row['user_role']) ?></span>
                        </td>
                        <td class="p-3.5 text-center font-black text-slate-800"><?= (int)$row['occurrence_count'] ?></td>
                        <td class="p-3.5 whitespace-nowrap text-xs text-slate-500"><?= htmlspecialchars((string)$row['last_seen_at']) ?></td>
                        <td class="p-3.5 text-right whitespace-nowrap space-x-1">
                            <?php if ($row['status'] !== 'resolved'): ?>
                                <button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'resolve')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">Resolve</button>
                            <?php endif; ?>
                            <?php if ($row['status'] !== 'ignored'): ?>
                                <button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'ignore')" class="px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-bold">Ignore</button>
                            <?php endif; ?>
                            <?php if ($row['status'] !== 'open'): ?>
                                <button onclick="updateErrStatus(<?= (int)$row['id'] ?>, 'reopen')" class="px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-[11px] font-bold">Reopen</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
async function cleanErrorNoise() {
    try {
        const res = await fetch('/admin/api_error_radar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'resolve_noise' })
        });
        const data = await res.json();
        if (data && data.success) {
            window.location.reload();
        } else {
            alert((data && data.message) || 'Failed to clean noise');
        }
    } catch (e) { alert('Request error: ' + e.message); }
}
async function updateErrStatus(id, action) {
    const note = action === 'resolve' ? (prompt('Resolution note (optional):', 'Fixed') || '') : '';
    try {
        const res = await fetch('/admin/api_error_radar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: action, id: id, note: note })
        });
        const data = await res.json();
        if (data && data.success) {
            window.location.reload();
        } else {
            alert((data && data.error) || 'Failed to update status');
        }
    } catch (e) {
        alert('Request error: ' + e.message);
    }
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
