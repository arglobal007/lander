<?php
declare(strict_types=1);

/**
 * KhajuraBazar Visual Kanban CRM Pipeline API Controller
 * Provides endpoints for lead state transitions, callback alarms, convert to order, and flash broadcast
 * 
 * Strict Line Limit: < 120 lines (FAANG Modular Rule)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/crm_lead_service.php';
require_once __DIR__ . '/../includes/services/crm_order_bridge_service.php';
require_once __DIR__ . '/../includes/services/crm_history_service.php';

header('Content-Type: application/json; charset=utf-8');

$admin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$emp = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;

$isAdmin = ($admin !== null);
$isEmp = ($emp !== null);

if (!$isAdmin && !$isEmp) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। অনুগ্রহ করে লগইন করুন।']);
    exit;
}

$pdo = baby_katha_db();
$isSuperAdmin = $isAdmin && (!empty($admin['is_super_admin']) || ($admin['role'] ?? '') === 'super_admin');
$defaultTenant = $isAdmin ? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($admin['tenant_id'] ?? 1)) : (int)($emp['tenant_id'] ?? 1);
$tenantId = ($isSuperAdmin && !empty($_REQUEST['tenant_id'])) ? (int)$_REQUEST['tenant_id'] : $defaultTenant;
if ($tenantId <= 0) $tenantId = 1;

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$currentEmpId = $isEmp ? (int)($emp['id'] ?? 0) : 0;
$staffName = $isAdmin ? 'Admin' : trim((string)($emp['name'] ?? 'Staff'));

try {
    switch ($action) {
        case 'get_pipeline':
            $filter = trim((string)($_GET['filter'] ?? 'all'));
            $scopeEmp = $isAdmin ? 0 : $currentEmpId;
            $data = CrmLeadService::getPipelineData($pdo, $tenantId, $filter, $scopeEmp);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'update_stage':
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $newStage = trim((string)($_POST['stage'] ?? ''));
            if ($leadId <= 0 || empty($newStage)) {
                throw new InvalidArgumentException("লিড আইডি এবং স্টেজ প্রদান করুন।");
            }
            $ok = CrmLeadService::updateLeadStage($pdo, $tenantId, $leadId, $newStage);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'স্টেজ সফলভাবে আপডেট করা হয়েছে।' : 'আপডেট ব্যর্থ হয়েছে।']);
            break;

        case 'schedule_callback':
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $cbAt = !empty($_POST['callback_at']) ? trim((string)$_POST['callback_at']) : null;
            $note = !empty($_POST['note']) ? trim((string)$_POST['note']) : null;
            if ($leadId <= 0) {
                throw new InvalidArgumentException("বৈধ লিড আইডি নির্বাচন করুন।");
            }
            $ok = CrmLeadService::scheduleCallback($pdo, $tenantId, $leadId, $cbAt, $note);
            echo json_encode(['success' => $ok, 'message' => 'কলব্যাক শিডিউল ও নোট সংরক্ষণ করা হয়েছে।']);
            break;

        case 'convert_to_order':
            $leadId = (int)($_POST['lead_id'] ?? 0);
            if ($leadId <= 0) {
                throw new InvalidArgumentException("বৈধ লিড আইডি নির্বাচন করুন।");
            }
            $postData = $_POST;
            $postData['created_by'] = $staffName;
            $res = CrmOrderBridgeService::convertLeadToOrder($pdo, $tenantId, $leadId, $postData);
            echo json_encode($res);
            break;

        case 'get_whatsapp_template':
            $leadId = (int)($_GET['lead_id'] ?? 0);
            $tSql = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :tenant_id";
            $stmt = $pdo->prepare("SELECT * FROM `crm_leads` WHERE id = :id AND {$tSql} LIMIT 1");
            $params = [':id' => $leadId];
            if ($tenantId !== 1) $params[':tenant_id'] = $tenantId;
            $stmt->execute($params);
            $lead = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$lead) {
                throw new InvalidArgumentException("লিড পাওয়া যায়নি।");
            }
            $msg = CrmLeadService::generateWhatsAppMessage($lead, $tenantId);
            echo json_encode(['success' => true, 'message' => $msg, 'phone' => $lead['customer_phone']]);
            break;

        case 'quick_add_lead':
            $name = trim((string)($_POST['customer_name'] ?? ''));
            if (empty($name)) {
                throw new InvalidArgumentException("গ্রাহকের নাম আবশ্যক।");
            }
            if ($currentEmpId > 0 && empty($_POST['assigned_employee_id'])) {
                $_POST['assigned_employee_id'] = $currentEmpId;
            }
            $leadId = CrmLeadService::quickAddLead($pdo, $tenantId, $_POST);
            echo json_encode(['success' => true, 'lead_id' => $leadId, 'message' => 'নতুন লিড পাইপলাইনে যোগ করা হয়েছে।']);
            break;

        case 'flash_broadcast':
            $stage = trim((string)($_POST['target_stage'] ?? 'hot_followup'));
            $offerMsg = trim((string)($_POST['offer_message'] ?? '🎉 বিশেষ অফার: আজ রাত ১২টার মধ্যে অর্ডার করলেই ফ্রি ডেলিভারি!'));
            $res = CrmLeadService::broadcastFlashOffer($pdo, $tenantId, $stage, $offerMsg);
            echo json_encode($res);
            break;

        case 'get_lead_details':
            $leadId = (int)($_GET['lead_id'] ?? 0);
            if ($leadId <= 0) throw new InvalidArgumentException("বৈধ লিড নির্বাচন করুন।");
            $details = CrmHistoryService::getLeadDetails($pdo, $tenantId, $leadId);
            echo json_encode(['success' => true, 'data' => $details]);
            break;

        case 'add_lead_note':
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $note = trim((string)($_POST['note'] ?? ''));
            if ($leadId <= 0 || $note === '') throw new InvalidArgumentException("নোট টেক্সট প্রদান করুন।");
            $actorType = $isAdmin ? 'admin' : 'staff';
            $ok = CrmHistoryService::addNote($pdo, $tenantId, $leadId, $actorType, $staffName, $note);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'নোট সংরক্ষণ করা হয়েছে।' : 'নোট সংরক্ষণ ব্যর্থ।']);
            break;

        case 'assign_lead':
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $empId = (int)($_POST['employee_id'] ?? 0);
            if ($leadId <= 0) throw new InvalidArgumentException("বৈধ লিড নির্বাচন করুন।");
            $actorType = $isAdmin ? 'admin' : 'staff';
            $ok = CrmHistoryService::assignLead($pdo, $tenantId, $leadId, $empId, $actorType, $staffName);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'স্টাফ অ্যাসাইনমেন্ট সফল হয়েছে।' : 'অ্যাসাইনমেন্ট ব্যর্থ।']);
            break;

        case 'seed_leads':
            CrmLeadService::seedDemoLeads($pdo, $tenantId);
            echo json_encode(['success' => true, 'message' => 'ডেমো লিড তৈরি করা হয়েছে।']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown CRM action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
