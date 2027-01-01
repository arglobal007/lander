<?php
declare(strict_types=1);

/** System Audit Logs: sensitive admin actions (switch-to-employee etc.). Owner only. */
require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();
require_once __DIR__ . '/../includes/services/admin_audit_log_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$rows = AdminAuditLogService::listRecent($pdo, $tenantId, 200);
$activePage = 'audit_logs';
require_once __DIR__ . '/includes/header.php';
?>
<div class="p-4 md:p-6 pb-24 lg:pb-6 space-y-6">
  <div class="bg-white p-5 md:p-6 rounded-2xl border border-slate-200 shadow-xs">
    <h1 class="text-xl md:text-2xl font-black text-slate-900">সিস্টেম অডিট লগ</h1>
    <p class="text-xs md:text-sm text-slate-500 mt-0.5">সংবেদনশীল admin অ্যাকশনের রেকর্ড (যেমন employee switch)। সর্বশেষ <?= count($rows) ?>টি।</p>
  </div>
  <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-stone-50 text-slate-600 font-bold uppercase"><tr>
        <th class="p-3">সময়</th><th class="p-3">কে করেছেন</th><th class="p-3">অ্যাকশন</th><th class="p-3">কার উপর</th><th class="p-3">IP</th>
      </tr></thead>
      <tbody class="divide-y divide-stone-100">
      <?php if (!$rows): ?><tr><td colspan="5" class="p-8 text-center text-slate-400">এখনো কোনো audit log নেই।</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="p-3"><?= htmlspecialchars((string)$r['created_at']) ?></td>
          <td class="p-3"><strong><?= htmlspecialchars((string)$r['actor_name']) ?></strong>
            <span class="text-slate-400">(<?= htmlspecialchars((string)$r['actor_role']) ?> #<?= (int)$r['actor_id'] ?>)</span></td>
          <td class="p-3"><?= htmlspecialchars((string)$r['action']) ?></td>
          <td class="p-3"><?= htmlspecialchars((string)$r['target_name']) ?>
            <span class="text-slate-400"><?= htmlspecialchars((string)$r['target_type']) ?> #<?= (int)$r['target_id'] ?></span></td>
          <td class="p-3"><?= htmlspecialchars((string)$r['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
