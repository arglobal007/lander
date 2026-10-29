<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM Flash Broadcast API Controller
 * Provides audience filtering, message interpolation, dispatch queue & campaign logging
 * 
 * Strict Line Limit: < 150 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/crm_broadcast_service.php';
require_once __DIR__ . '/../includes/services/crm_history_service.php';

header('Content-Type: application/json; charset=utf-8');

$admin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$emp = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;

if (!$admin && !$emp) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। অনুগ্রহ করে লগইন করুন।']);
    exit;
}

$pdo = baby_katha_db();
$isSuperAdmin = $admin && (!empty($admin['is_super_admin']) || ($admin['role'] ?? '') === 'super_admin');
$defaultTenant = $admin ? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($admin['tenant_id'] ?? 1)) : (int)($emp['tenant_id'] ?? 1);
$tenantId = ($isSuperAdmin && !empty($_REQUEST['tenant_id'])) ? (int)$_REQUEST['tenant_id'] : $defaultTenant;
if ($tenantId <= 0) $tenantId = 1;

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$actorName = $admin ? 'Admin' : trim((string)($emp['name'] ?? 'Staff'));

$shopName = 'আমাদের শপ';
if (function_exists('baby_katha_general_settings')) {
    $st = baby_katha_general_settings($tenantId);
    $shopName = !empty($st['site_name']) ? (string)$st['site_name'] : 'আমাদের শপ';
}

try {
    switch ($action) {
        case 'get_audience_count':
            $criteria = [
                'stage'          => trim((string)($_GET['stage'] ?? 'all')),
                'channel'        => trim((string)($_GET['channel'] ?? 'all')),
                'min_deal_value' => (float)($_GET['min_deal_value'] ?? 0),
                'only_to_chase'  => !empty($_GET['only_to_chase']),
            ];
            $audience = CrmBroadcastService::getAudience($pdo, $tenantId, $criteria);
            $totalVal = array_reduce($audience, fn($carry, $item) => $carry + (float)($item['deal_value'] ?? 0), 0);
            
            echo json_encode([
                'success' => true,
                'count' => count($audience),
                'total_potential_value' => $totalVal,
                'sample' => !empty($audience[0]) ? $audience[0] : null
            ]);
            break;

        case 'preview_message':
            $template = trim((string)($_POST['template'] ?? ''));
            if (empty($template)) {
                $template = "আসসালামু আলাইকুম {{customer_name}}, {{shop_name}} থেকে আপনার পছন্দের {{product}}-এর জন্য একটি বিশেষ ছাড় অপেক্ষা করছে!";
            }
            $sampleLead = [
                'customer_name'      => 'সাদিয়া সুলতানা',
                'customer_phone'     => '01712345678',
                'interested_product' => 'Blue Colour Pellow',
                'deal_value'         => 890.00
            ];
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $tSql = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :t";
            if ($leadId > 0) {
                $stmt = $pdo->prepare("SELECT * FROM `crm_leads` WHERE id = :id AND {$tSql} LIMIT 1");
                $params = [':id' => $leadId];
                if ($tenantId !== 1) $params[':t'] = $tenantId;
                $stmt->execute($params);
                $found = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($found) $sampleLead = $found;
            }
            $preview = CrmBroadcastService::interpolateMessage($template, $sampleLead, $shopName);
            echo json_encode(['success' => true, 'preview' => $preview, 'sample' => $sampleLead]);
            break;

        case 'get_dispatch_queue':
            $criteria = [
                'stage'          => trim((string)($_POST['stage'] ?? 'all')),
                'channel'        => trim((string)($_POST['channel'] ?? 'all')),
                'min_deal_value' => (float)($_POST['min_deal_value'] ?? 0),
                'only_to_chase'  => !empty($_POST['only_to_chase']),
            ];
            $template = trim((string)($_POST['template'] ?? ''));
            if (empty($template)) {
                throw new InvalidArgumentException("মেসেজ টেমপ্লেট প্রদান করুন।");
            }

            $audience = CrmBroadcastService::getAudience($pdo, $tenantId, $criteria);
            $queue = [];
            foreach ($audience as $lead) {
                $cleanPhone = preg_replace('/\D+/', '', (string)$lead['customer_phone']);
                if (strlen($cleanPhone) < 11) continue;
                $bdPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : '88' . $cleanPhone;
                $msg = CrmBroadcastService::interpolateMessage($template, $lead, $shopName);
                $waUrl = 'https://wa.me/' . $bdPhone . '?text=' . rawurlencode($msg);

                $queue[] = [
                    'lead_id' => $lead['id'], 'customer_name' => $lead['customer_name'],
                    'customer_phone' => $lead['customer_phone'], 'product' => $lead['interested_product'],
                    'deal_value' => $lead['deal_value'], 'message' => $msg, 'whatsapp_url' => $waUrl,
                ];
            }

            echo json_encode(['success' => true, 'queue' => $queue, 'total' => count($queue)]);
            break;

        case 'record_campaign':
            $total = (int)($_POST['total_recipients'] ?? 0);
            $sent = (int)($_POST['sent_count'] ?? 0);
            $name = trim((string)($_POST['name'] ?? 'ফ্ল্যাশ ব্রডকাস্ট'));
            $template = trim((string)($_POST['message_template'] ?? ''));

            $campId = CrmBroadcastService::saveCampaign($pdo, $tenantId, [
                'name' => $name, 'target_stage' => $_POST['stage'] ?? 'all',
                'target_channel' => $_POST['channel'] ?? 'all', 'min_deal_value' => $_POST['min_deal_value'] ?? 0,
                'only_to_chase' => !empty($_POST['only_to_chase']), 'message_template' => $template,
                'total_recipients' => $total, 'sent_count' => $sent, 'created_by' => $actorName,
            ]);

            // Optional: batch audit note on dispatched leads
            $leadIds = !empty($_POST['dispatched_lead_ids']) ? (array)$_POST['dispatched_lead_ids'] : [];
            foreach (array_slice($leadIds, 0, 50) as $lid) {
                CrmHistoryService::log($pdo, $tenantId, (int)$lid, $admin ? 'admin' : 'employee', $actorName, 'broadcast', "ফ্ল্যাশ রিটার্গেটিং মেসেজ পাঠানো হয়েছে: '{$name}'");
            }

            echo json_encode(['success' => true, 'campaign_id' => $campId, 'message' => 'ক্যাম্পেইন সফলভাবে সংরক্ষিত হয়েছে।']);
            break;

        case 'list_campaigns':
            $list = CrmBroadcastService::getRecentCampaigns($pdo, $tenantId, 10);
            echo json_encode(['success' => true, 'campaigns' => $list]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown broadcast action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
