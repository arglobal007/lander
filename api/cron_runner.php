<?php
declare(strict_types=1);

/**
 * Autonomous Cron Runner & Self-Healing Automation Engine (< 190 lines).
 */
$start = microtime(true);
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/capi_recovery_service.php';
require_once __DIR__ . '/../includes/services/delivery_alert_service.php';
require_once __DIR__ . '/../includes/services/courier_sync_service.php';
require_once __DIR__ . '/../includes/services/abandoned_cart_service.php';
require_once __DIR__ . '/../includes/services/ceo_cockpit_service.php';

// 1. Security Authorization Check
$cronSecret = defined('CRON_SECRET_TOKEN') ? CRON_SECRET_TOKEN : (!empty($_ENV['CRON_SECRET_TOKEN']) ? $_ENV['CRON_SECRET_TOKEN'] : 'khajurabazar_cron_secret_2026');
$isCli = (php_sapi_name() === 'cli' && empty($_SERVER['REMOTE_ADDR']));

if (!$isCli) {
    header('Content-Type: application/json; charset=utf-8');
    $providedToken = (string)($_GET['token'] ?? $_GET['key'] ?? '');
    if (!hash_equals($cronSecret, $providedToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Forbidden: Invalid cron secret token.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$pdo = baby_katha_db();
$results = ['capi_recovery' => null, 'courier_sync' => null, 'delivery_alerts' => null, 'abandoned_carts' => null, 'ceo_pulse' => null];

// 2. Task 1: Meta CAPI Triple Shield Recovery Sweep
try {
    $capiResult = CapiRecoveryService::syncPendingOrders($pdo, 10);
    $results['capi_recovery'] = ['status' => 'success', 'synced_count' => $capiResult['synced_count'] ?? 0, 'remaining_pending' => $capiResult['remaining_pending'] ?? 0];
} catch (Throwable $e) {
    $results['capi_recovery'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 2B. Task 1B: Meta Ad Spend Auto-Sync (Yesterday final + Today 15-min live intra-day)
try {
    require_once __DIR__ . '/../includes/services/ad_spend_attribution_helper.php';
    AdSpendAttributionHelper::ensureYesterdaySynced($pdo);
    $results['ad_spend_sync'] = ['status' => 'success', 'date' => date('Y-m-d')];
} catch (Throwable $e) {
    $results['ad_spend_sync'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 3. Task 2: Real-time Courier Status & RTO Risk Auto-Sync (Batch: 80 parcels)
try {
    $syncStats = CourierSyncService::syncActiveParcels($pdo, 80);
    $results['courier_sync'] = ['status' => 'success', 'synced_count' => $syncStats['synced_count'] ?? 0, 'delivered_count' => $syncStats['delivered_count'] ?? 0, 'rto_risk_count' => $syncStats['rto_risk_count'] ?? 0, 'out_for_delivery' => $syncStats['out_for_delivery'] ?? 0];
} catch (Throwable $e) {
    $results['courier_sync'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 3.5. Task 2B: External Pathao OMS Consignments Autonomous Auto-Ingest
try {
    require_once __DIR__ . '/../includes/services/autonomous_sync_worker.php';
    $ingestStats = AutonomousSyncWorker::forceIngestPathaoParcels($pdo, 50);
    $results['pathao_oms_ingest'] = ['status' => 'success', 'processed_count' => $ingestStats['count'] ?? 0];
} catch (Throwable $e) {
    $results['pathao_oms_ingest'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 3.6. Task 2C: Zero-Latency Courier Merchant Snapshots Pre-Warming (Rotating 1 tenant/run for speed)
try {
    require_once __DIR__ . '/../includes/services/courier_merchant_service.php';
    require_once __DIR__ . '/../includes/services/courier_merchant_snapshot_service.php';
    CourierMerchantSnapshotService::ensureSchema($pdo);
    $tenants = [2, 1, 6, 5, 3];
    $rotIdx = ((int)date('i')) % count($tenants);
    $tId = $tenants[$rotIdx];
    $warmed = [];
    $dash = CourierMerchantService::getDashboardData($pdo, $tId);
    if (!empty($dash['success'])) {
        CourierMerchantSnapshotService::saveSnapshot($pdo, $tId, $dash);
        $warmed[] = $tId;
    }
    $results['courier_merchant_warmup'] = ['status' => 'success', 'warmed_tenants' => $warmed];
} catch (Throwable $e) {
    $results['courier_merchant_warmup'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 3.7. Task 2D: Autonomous Cross-Store External Courier Matcher (Pending <-> Pathao)
try {
    require_once __DIR__ . '/../includes/services/external_courier_matcher_service.php';
    $matchTenants = [2, 1, 6];
    $matchTid = $matchTenants[((int)date('i')) % count($matchTenants)];
    $matchRes = ExternalCourierMatcherService::reconcileTenant($pdo, $matchTid, 3);
    $results['external_courier_matcher'] = [
        'status' => !empty($matchRes['success']) ? 'success' : 'skipped',
        'tenant_id' => $matchTid,
        'reconciled_count' => $matchRes['reconciled_count'] ?? 0,
        'remaining_pending' => $matchRes['remaining_pending'] ?? 0,
    ];
} catch (Throwable $e) {
    $results['external_courier_matcher'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4. Task 3: Delivery-Day Smart Alert Synchronizer
try {
    $syncedCount = DeliveryAlertService::syncEligibleOrders($pdo);
    $results['delivery_alerts'] = ['status' => 'success', 'synced_parcels' => $syncedCount];
} catch (Throwable $e) {
    $results['delivery_alerts'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4.1. Task 3A: Delivery Rescue instant scan every 5 min + customer WhatsApp/SMS (Mistyrani tenant 2)
try {
    require_once __DIR__ . '/../includes/services/delivery_rescue_service.php';
    $results['delivery_rescue'] = DeliveryRescueService::runInstant($pdo);
} catch (Throwable $e) {
    $results['delivery_rescue'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4.1B. AI Comment Agent polling (tenant 2, every cron run ~5 min; no webhook needed)
try {
    require_once __DIR__ . '/../includes/services/comment_agent_service.php';
    $results['comment_agent_poll'] = CommentAgentService::runPolling($pdo, 2);
} catch (Throwable $e) {
    $results['comment_agent_poll'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4.1C. Inbox AI polling (tenant 2, opt-in per Page via fb_ai_settings.mode='on')
try {
    require_once __DIR__ . '/../includes/services/inbox_ai_poll_service.php';
    $results['inbox_ai_poll'] = InboxAiPollService::runPolling($pdo, 2);
} catch (Throwable $e) {
    $results['inbox_ai_poll'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4. Task 3: Abandoned Cart Stale Sweep
try {
    AbandonedCartService::ensureSchema($pdo);
    $staleStmt = $pdo->prepare("UPDATE `abandoned_checkouts` SET `recovery_status` = 'dismissed' WHERE `recovery_status` = 'abandoned' AND `created_at` < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $staleStmt->execute();
    $results['abandoned_carts'] = ['status' => 'success', 'stale_cleaned' => $staleStmt->rowCount()];
} catch (Throwable $e) {
    $results['abandoned_carts'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4.5. Task 3B: Autonomous Abandoned Cart WhatsApp Drip Engine
try {
    require_once __DIR__ . '/../includes/services/abandoned_cart_drip_service.php';
    $dripStats = AbandonedCartDripService::runDripSweep($pdo, 15);
    $results['abandoned_cart_drip'] = ['status' => 'success', 'scanned' => $dripStats['scanned'] ?? 0, 'dispatched' => $dripStats['dispatched'] ?? 0, 'already_ordered' => $dripStats['already_ordered'] ?? 0];
} catch (Throwable $e) {
    $results['abandoned_cart_drip'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 5. Task 4: AI CEO Executive Cockpit Pulse Computation & Cache
try {
    $pulse = CeoCockpitService::getExecutivePulse($pdo);
    $results['ceo_pulse'] = [
        'status' => 'success',
        'health_score' => $pulse['health_score'] ?? null,
        'health_tier' => $pulse['health_tier'] ?? null,
        'total_revenue' => $pulse['total_revenue'] ?? 0,
        'total_orders' => $pulse['total_orders'] ?? 0,
        'directives_count' => count($pulse['directives'] ?? []),
    ];
} catch (Throwable $e) {
    $results['ceo_pulse'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 6. Task 5: Daily Cloud Vault Database Snapshot & 7-Day Purge
try {
    require_once __DIR__ . '/../includes/services/platform_backup_service.php';
    $backups = PlatformBackupService::getBackups();
    $todayStr = date('Y-m-d');
    $hasTodayBackup = false;
    foreach ($backups as $b) {
        if (str_starts_with((string)$b['created_at'], $todayStr)) {
            $hasTodayBackup = true;
            break;
        }
    }
    if (!$hasTodayBackup) {
        $bkRes = PlatformBackupService::createBackup($pdo, 'daily_auto');
        $results['daily_backup'] = ['status' => 'success', 'filename' => $bkRes['filename'], 'size' => $bkRes['size'], 'tables' => $bkRes['tables'] ?? 0];
    } else {
        $results['daily_backup'] = ['status' => 'skipped', 'message' => 'Today snapshot already secured'];
    }
} catch (Throwable $e) {
    $results['daily_backup'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 7. Task 6: Autonomous Stale Session Garbage Collection (purge > 24 hours)
try {
    $sessionDir = __DIR__ . '/../storage/sessions';
    $cleanedSessions = 0;
    if (is_dir($sessionDir)) {
        $threshold = time() - 86400; // 24 hours
        $files = glob($sessionDir . '/sess_*');
        if ($files) {
            foreach (array_slice($files, 0, 500) as $sFile) {
                if (filemtime($sFile) < $threshold) {
                    @unlink($sFile);
                    $cleanedSessions++;
                }
            }
        }
    }
    $results['session_sweep'] = ['status' => 'success', 'cleaned' => $cleanedSessions];
} catch (Throwable $e) {
    $results['session_sweep'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 8. Task 7: Autonomous Background Facebook Pages Sync & Permanent Token Lifecycle Auto-Heal
try {
    require_once __DIR__ . '/../includes/services/fb_background_automation_service.php';
    $results['fb_background_sync'] = FbBackgroundAutomationService::runCycle($pdo, 8);
} catch (Throwable $e) {
    $results['fb_background_sync'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 9. Task 8: Autonomous GitOps Manifest Sync (_git_sync -> Live Root, zero SSH needed)
try {
    require_once __DIR__ . '/../includes/helpers/gitops_manifest_sync_helper.php';
    $liveRoot = dirname(__DIR__);
    $stageRoot = GitopsManifestSyncHelper::detectStageRoot($liveRoot);
    if ($stageRoot !== null) {
        $syncRes = GitopsManifestSyncHelper::syncFromStage($stageRoot, $liveRoot);
        $results['gitops_sync'] = [
            'status' => empty($syncRes['failed']) ? 'success' : 'partial_error',
            'synced_count' => count($syncRes['synced']),
            'unchanged_count' => count($syncRes['unchanged']),
        ];
    } else {
        $results['gitops_sync'] = ['status' => 'skipped', 'message' => 'No _git_sync stage directory'];
    }
} catch (Throwable $e) {
    $results['gitops_sync'] = ['status' => 'error', 'message' => $e->getMessage()];
}

$elapsed = round((microtime(true) - $start) * 1000, 2);
$response = ['success' => true, 'timestamp' => date('Y-m-d H:i:s'), 'execution_time_ms' => $elapsed, 'tasks' => $results];

if ($isCli) {
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} else {
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}
