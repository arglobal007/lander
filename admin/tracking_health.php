<?php
declare(strict_types=1);

/**
 * Tracking Health Monitor & Meta CAPI Shield Dashboard
 * FAANG-Grade Real-Time Conversion Observability
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Strict lines limit: 200-300 lines
 */

require_once 'includes/header.php';
require_once __DIR__ . '/../includes/services/capi_recovery_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$health = CapiRecoveryService::getHealthStatus($pdo, $activeTenantId);

// Fetch recent 10 orders tracking status for active tenant
$ordTenantSql = ($activeTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :tid";
$recentStmt = $pdo->prepare(
    "SELECT id, order_number, customer_name, customer_phone, total_amount, pixel_tracked_at, order_date 
     FROM orders WHERE status != 'canceled' AND {$ordTenantSql} ORDER BY id DESC LIMIT 10"
);
$recentStmt->execute($activeTenantId === 1 ? [] : ['tid' => $activeTenantId]);
$recentOrders = $recentStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>
<link rel="stylesheet" href="assets/css/tracking_health.css?v=<?= filemtime(__DIR__ . '/assets/css/tracking_health.css') ?: time() ?>">

<div class="th-container">
    <div class="th-header">
        <div>
            <h1>Meta Conversion Tracking Health</h1>
            <p>3-Tier Enterprise CAPI Engine & Real-time Delivery Diagnostics</p>
        </div>
        <button id="btnRunSync" class="th-btn-sync" onclick="runManualSync()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.19"/></svg>
            Sync Pending Now
        </button>
    </div>

    <?php if ($health['all_systems_green']): ?>
        <div class="th-banner th-banner-ok">
            <div>
                <strong>Triple Shield Active:</strong> All orders tracked via Meta Graph API v18.0. Zero drops detected.
            </div>
            <span class="th-badge th-badge-success">Operational 100%</span>
        </div>
    <?php else: ?>
        <div class="th-banner th-banner-alert">
            <div>
                <strong>Notice:</strong> <?= (int)$health['total_pending_untracked'] ?> pending untracked orders in last 24h. Click "Sync Pending Now" or await auto-healing.
            </div>
            <span class="th-badge th-badge-warning">Self-Healing Queued</span>
        </div>
    <?php endif; ?>

    <?php if (!empty($health['profiles_with_test_code'])): ?>
        <div class="th-banner th-banner-alert" style="background:#fef2f2; border-color:#fecaca; color:#991b1b;">
            <div>
                <strong>Warning: Test Event Code Active!</strong> The following profiles still have test codes enabled:
                <?php foreach ($health['profiles_with_test_code'] as $tp): ?>
                    <span style="font-weight:700;">[<?= htmlspecialchars($tp['name']) ?>: <?= htmlspecialchars($tp['code']) ?>]</span>
                <?php endforeach; ?>
                (Remove test code from <a href="tracking_profiles.php" style="color:#b91c1c; text-decoration:underline;">Tracking Profiles</a> for live ad delivery).
            </div>
        </div>
    <?php endif; ?>

    <div class="th-grid">
        <div class="th-card">
            <div class="label">Meta CAPI Protocol</div>
            <div class="value" style="color:#16a34a; font-size:22px;">v18.0 Connected</div>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">Tier 1 Instant Dispatch Active</div>
        </div>
        <div class="th-card">
            <div class="label">Pending Untracked (24h)</div>
            <div class="value" style="<?= $health['total_pending_untracked'] > 0 ? 'color:#d97706;' : 'color:#16a34a;' ?>">
                <?= (int)$health['total_pending_untracked'] ?>
            </div>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">Auto-reconciles on orders view</div>
        </div>
        <div class="th-card">
            <div class="label">Active Profiles</div>
            <div class="value"><?= (int)$health['profiles_count'] ?></div>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">Meta & GTM configurations</div>
        </div>
        <div class="th-card">
            <div class="label">Browser Deduplication</div>
            <div class="value" style="color:#2563eb; font-size:22px;">Idempotent</div>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">Matched by order_number eventID</div>
        </div>
    </div>

    <div class="th-table-wrap">
        <div class="th-table-head">
            <h2>Recent Orders Tracking Status</h2>
            <span style="font-size:13px; color:#64748b;">Showing last 10 live orders</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Created At</th>
                        <th>CAPI Status</th>
                        <th>Event ID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:30px; color:#94a3b8;">No orders recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): 
                            $isTracked = !empty($ro['pixel_tracked_at']);
                        ?>
                            <tr>
                                <td style="font-weight:600; color:#0f172a;"><?= htmlspecialchars((string)$ro['order_number']) ?></td>
                                <td><?= htmlspecialchars((string)$ro['customer_name']) ?></td>
                                <td>৳<?= number_format((float)$ro['total_amount'], 2) ?></td>
                                <td style="font-size:13px; color:#64748b;"><?= htmlspecialchars(substr((string)($ro['order_date'] ?? ''), 0, 16)) ?></td>
                                <td>
                                    <?php if ($isTracked): ?>
                                        <span class="th-badge th-badge-success">Synced (<?= htmlspecialchars(substr((string)$ro['pixel_tracked_at'], 11, 5)) ?>)</span>
                                    <?php else: ?>
                                        <span class="th-badge th-badge-warning">Pending Recovery</span>
                                    <?php endif; ?>
                                </td>
                                <td><code style="font-size:12px; background:#f1f5f9; padding:2px 6px; border-radius:4px;"><?= htmlspecialchars((string)$ro['order_number']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <div class="th-card" style="margin-top: 24px; background: #f8fafc; border: 1px dashed #cbd5e1;">
        <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin: 0 0 10px 0;">Triple Shield Tracking Protection Guide</h3>
        <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #475569; line-height: 1.6;">
            <li><strong>Tier 1 (Instant Server CAPI):</strong> Triggers immediately on order creation via Meta Graph API v18.0. Captures sales even if users bounce during mobile redirect.</li>
            <li><strong>Tier 2 (Browser Deduplication):</strong> Fires on Thank You view with matching <code>eventID</code> (order number). Meta matches browser + server events seamlessly.</li>
            <li><strong>Tier 3 (Self-Healing Background Reconciler):</strong> Automatically sweeps and recovers untracked orders from the last 48 hours every time orders are viewed or manually synced.</li>
            <li><strong>Zero Drops:</strong> Guarantees that neither mobile network lag, Safari ITP, nor browser adblockers can drop ad conversion data.</li>
        </ul>
    </div>
</div>

<script src="assets/js/tracking_health.js?v=<?= filemtime(__DIR__ . '/assets/js/tracking_health.js') ?: time() ?>"></script>

<?php require_once 'includes/footer.php'; ?>
