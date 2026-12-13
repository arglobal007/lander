<?php
declare(strict_types=1);

/**
 * Enterprise Franchise Operations Action Handler
 * Orchestrates POST actions for Owner Panopticon Hub.
 * Strictly < 140 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class FranchiseActionHandler
{
    public static function handle(PDO $pdo, int $tenantId): string
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return '';
        }

        baby_katha_require_csrf();
        $action = (string)($_POST['action'] ?? '');
        $flash = '';

        if ($action === 'create_branch') {
            require_once __DIR__ . '/../../../includes/services/branch_service.php';
            $res = BranchService::createBranch($pdo, $_POST, $tenantId);
            $flash = $res['message'] ?? 'ব্রাঞ্চ তৈরি হয়েছে!';
        } elseif ($action === 'sync_pathao_stores') {
            require_once __DIR__ . '/../../../includes/services/branch_service.php';
            $res = BranchService::syncPathaoStores($pdo, $tenantId);
            $flash = $res['message'] ?? 'পাঠাও স্টোর সিঙ্ক সম্পন্ন হয়েছে!';
        } elseif ($action === 'assign_partner') {
            $bId = (int)($_POST['branch_id'] ?? 0);
            $pId = (int)($_POST['partner_id'] ?? 0);
            $pct = (float)($_POST['profit_share_pct'] ?? 50.0);
            $stId= !empty($_POST['pathao_store_id']) ? (int)$_POST['pathao_store_id'] : null;
            if ($bId > 0 && $pId > 0) {
                $res = DistrictFranchiseService::assignDistrictPartner($pdo, $bId, $pId, $pct, $stId);
                $flash = $res['message'] ?? 'পার্টনার অ্যাসাইন সফল হয়েছে!';
            }
        } elseif ($action === 'toggle_freeze') {
            $bId = (int)($_POST['branch_id'] ?? 0);
            $freeze = !empty($_POST['freeze_state']) && (int)$_POST['freeze_state'] === 1;
            if ($bId > 0) {
                $res = DistrictFranchiseService::toggleDistrictFreeze($pdo, $bId, $freeze);
                $flash = $res['message'] ?? 'ব্রাঞ্চ স্ট্যাটাস পরিবর্তন হয়েছে!';
            }
        } elseif ($action === 'reassign_orders') {
            $fromId = (int)($_POST['from_branch_id'] ?? 0);
            if ($fromId > 0) {
                $res = BranchSurveillanceService::reassignOrdersToHQ($pdo, $fromId, 1);
                $flash = $res['message'] ?? 'অর্ডার রি-রুট সফল হয়েছে!';
            }
        } elseif ($action === 'fast_onboard') {
            $bId = (int)($_POST['branch_id'] ?? 0);
            if ($bId > 0) {
                $res = DistrictFranchiseService::onboardNewPartner($pdo, $bId, $_POST, $tenantId);
                $flash = $res['message'] ?? 'পার্টনার অনবোর্ড সফল হয়েছে!';
                if (!empty($res['whatsapp_link'])) $_SESSION['partner_onboard_result'] = $res;
            }
        } elseif ($action === 'approve_restock') {
            require_once __DIR__ . '/../../../includes/services/branch_inventory_service.php';
            $rId = (int)($_POST['request_id'] ?? 0);
            if ($rId > 0) {
                $res = BranchInventoryService::approveStockTransfer($pdo, $rId, 1);
                $flash = $res['message'] ?? 'রিস্টক আবেদন অনুমোদিত হয়েছে!';
            }
        } elseif ($action === 'quick_allocate_stock') {
            require_once __DIR__ . '/../../../includes/services/branch_inventory_radar_service.php';
            $res = BranchInventoryRadarService::quickAllocateStock($pdo, (int)($_POST['branch_id'] ?? 0), (int)($_POST['product_id'] ?? 0), (int)($_POST['quantity'] ?? 0), trim((string)($_POST['notes'] ?? '')), $tenantId);
            $flash = $res['message'] ?? 'স্টক বরাদ্দ সম্পন্ন হয়েছে!';
            if (!empty($res['whatsapp_link'])) $_SESSION['quick_quota_wa'] = $res;
        } elseif ($action === 'add_ad_spend') {
            require_once __DIR__ . '/../../../includes/services/partner_finance_schema.php';
            PartnerFinanceSchema::ensure($pdo);
            $bId = (int)($_POST['branch_id'] ?? 0);
            $pId = (int)($_POST['partner_id'] ?? 0);
            $spendDate = trim((string)($_POST['spend_date'] ?? date('Y-m-d')));
            $usd = (float)($_POST['amount_usd'] ?? 0.0);
            $rate = (float)($_POST['exchange_rate'] ?? (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0));
            $bdt = round($usd * $rate, 2);
            $plat = trim((string)($_POST['platform'] ?? 'facebook'));
            $notes = trim((string)($_POST['notes'] ?? 'District Branch Ad Spend'));

            if ($usd > 0.0 && ($bId > 0 || $pId > 0)) {
                $st = $pdo->prepare("INSERT INTO `ad_spend_entries` 
                    (tenant_id, branch_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, employee_id, notes, created_by) 
                    VALUES (?, ?, ?, 'Branch Boost', ?, ?, ?, ?, ?, ?, 'OwnerCommandDeck')");
                $st->execute([$tenantId, $bId > 0 ? $bId : null, $spendDate, $plat, $bdt, $usd, $rate, $pId > 0 ? $pId : null, $notes]);
                $flash = "✓ ব্রাঞ্চের জন্য \${$usd} (৳" . number_format($bdt, 2) . ") বিজ্ঞাপন খরচ সফলভাবে যুক্ত হয়েছে!";
            } else {
                $flash = 'ডলার পরিমাণ এবং ব্রাঞ্চ/পার্টনার সঠিকভাবে প্রদান করুন।';
            }
        } elseif ($action === 'reset_staff_password') {
            require_once __DIR__ . '/../../../includes/services/branch_staff_service.php';
            $res = BranchStaffService::resetStaffPassword($pdo, 1, (int)($_POST['staff_id'] ?? 0), null, true);
            $flash = $res['message'] ?? 'পাসওয়ার্ড রিসেট হয়েছে!';
            if (!empty($res['whatsapp_link'])) $_SESSION['staff_password_wa'] = $res;
        }

        return $flash;
    }
}
