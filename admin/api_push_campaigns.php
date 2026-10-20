<?php
declare(strict_types=1);

/**
 * api_push_campaigns.php - Admin API Controller for Push Campaigns & Spin-Wheel Leads
 * Serves live funnel metrics, push broadcast dispatch, spin leads, and WhatsApp sync.
 * Multi-Tenant Isolated
 * 
 * Strict Line Limit: strictly < 130 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/gamified_funnel_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
GamifiedFunnelService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = GamifiedFunnelService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_leads':
            $limit = max(1, min(200, (int)($payload['limit'] ?? 50)));
            $search = trim((string)($payload['search'] ?? ''));
            $leads = GamifiedFunnelService::getSpinLeads($pdo, $limit, $search, $activeTenantId);
            echo json_encode(['success' => true, 'leads' => $leads], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_campaigns':
            $limit = max(1, min(100, (int)($payload['limit'] ?? 20)));
            $campaigns = GamifiedFunnelService::getCampaigns($pdo, $limit, $activeTenantId);
            echo json_encode(['success' => true, 'campaigns' => $campaigns], JSON_UNESCAPED_UNICODE);
            break;

        case 'create_campaign':
            $res = GamifiedFunnelService::createCampaign($pdo, $payload, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'mark_lead_redeemed':
            $leadId = (int)($payload['lead_id'] ?? 0);
            $res = GamifiedFunnelService::markLeadRedeemed($pdo, $leadId, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . htmlspecialchars($action)], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
