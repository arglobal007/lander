<?php
declare(strict_types=1);

/**
 * Enterprise 64-District Franchise Operations & Owner Panopticon Engine
 * Governs national branch deployment, district partner assignments, and emergency kill-switches.
 * Strictly < 280 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/franchise_branch_schema.php';

class DistrictFranchiseService
{
    private static bool $ensured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$ensured) return;
        self::$ensured = true;
        FranchiseBranchSchema::ensure($pdo);

        try {
            $branchCols = $pdo->query("SHOW COLUMNS FROM `business_branches`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('division', $branchCols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `division` VARCHAR(64) NULL DEFAULT 'ঢাকা' AFTER `branch_name`, ADD INDEX `idx_br_division` (`division`)");
            }
            if (!in_array('district_name', $branchCols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `district_name` VARCHAR(64) NULL DEFAULT NULL AFTER `division`, ADD INDEX `idx_br_district` (`district_name`)");
            }
            if (!in_array('is_frozen', $branchCols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `is_frozen` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`");
            }
        } catch (Throwable $e) {
            error_log('[DistrictFranchiseService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getDistrictsMasterList(): array
    {
        return [
            // ঢাকা বিভাগ (১৩)
            ['district' => 'ঢাকা', 'code' => 'dhaka', 'division' => 'ঢাকা'],
            ['district' => 'গাজীপুর', 'code' => 'gazipur', 'division' => 'ঢাকা'],
            ['district' => 'নারায়ণগঞ্জ', 'code' => 'narayanganj', 'division' => 'ঢাকা'],
            ['district' => 'টাঙ্গাইল', 'code' => 'tangail', 'division' => 'ঢাকা'],
            ['district' => 'কিশোরগঞ্জ', 'code' => 'kishoreganj', 'division' => 'ঢাকা'],
            ['district' => 'নরসিংদী', 'code' => 'narsingdi', 'division' => 'ঢাকা'],
            ['district' => 'মানিকগঞ্জ', 'code' => 'manikganj', 'division' => 'ঢাকা'],
            ['district' => 'মুন্সীগঞ্জ', 'code' => 'munshiganj', 'division' => 'ঢাকা'],
            ['district' => 'ফরিদপুর', 'code' => 'faridpur', 'division' => 'ঢাকা'],
            ['district' => 'মাদারীপুর', 'code' => 'madaripur', 'division' => 'ঢাকা'],
            ['district' => 'শরীয়তপুর', 'code' => 'shariatpur', 'division' => 'ঢাকা'],
            ['district' => 'গোপালগঞ্জ', 'code' => 'gopalganj', 'division' => 'ঢাকা'],
            ['district' => 'রাজবাড়ী', 'code' => 'rajbari', 'division' => 'ঢাকা'],
            // চট্টগ্রাম বিভাগ (১১)
            ['district' => 'চট্টগ্রাম', 'code' => 'chattogram', 'division' => 'চট্টগ্রাম'],
            ['district' => 'কুমিল্লা', 'code' => 'cumilla', 'division' => 'চট্টগ্রাম'],
            ['district' => 'নোয়াখালী', 'code' => 'noakhali', 'division' => 'চট্টগ্রাম'],
            ['district' => 'ফেনী', 'code' => 'feni', 'division' => 'চট্টগ্রাম'],
            ['district' => 'ব্রাহ্মণবাড়িয়া', 'code' => 'brahmanbaria', 'division' => 'চট্টগ্রাম'],
            ['district' => 'চাঁদপুর', 'code' => 'chandpur', 'division' => 'চট্টগ্রাম'],
            ['district' => 'লক্ষ্মীপুর', 'code' => 'lakshmipur', 'division' => 'চট্টগ্রাম'],
            ['district' => 'কক্সবাজার', 'code' => 'coxsbazar', 'division' => 'চট্টগ্রাম'],
            ['district' => 'রাঙ্গামাটি', 'code' => 'rangamati', 'division' => 'চট্টগ্রাম'],
            ['district' => 'বান্দরবান', 'code' => 'bandarban', 'division' => 'চট্টগ্রাম'],
            ['district' => 'খাগড়াছড়ি', 'code' => 'khagrachhari', 'division' => 'চট্টগ্রাম'],
            // রাজশাহী বিভাগ (৮)
            ['district' => 'রাজশাহী', 'code' => 'rajshahi', 'division' => 'রাজশাহী'],
            ['district' => 'বগুড়া', 'code' => 'bogura', 'division' => 'রাজশাহী'],
            ['district' => 'পাবনা', 'code' => 'pabna', 'division' => 'রাজশাহী'],
            ['district' => 'সিরাজগঞ্জ', 'code' => 'sirajganj', 'division' => 'রাজশাহী'],
            ['district' => 'নাটোর', 'code' => 'natore', 'division' => 'রাজশাহী'],
            ['district' => 'নওগাঁ', 'code' => 'naogaon', 'division' => 'রাজশাহী'],
            ['district' => 'চাঁপাইনবাবগঞ্জ', 'code' => 'chapainawabganj', 'division' => 'রাজশাহী'],
            ['district' => 'জয়পুরহাট', 'code' => 'joypurhat', 'division' => 'রাজশাহী'],
            // খুলনা বিভাগ (১০)
            ['district' => 'খুলনা', 'code' => 'khulna', 'division' => 'খুলনা'],
            ['district' => 'যশোর', 'code' => 'jashore', 'division' => 'খুলনা'],
            ['district' => 'কুষ্টিয়া', 'code' => 'kushtia', 'division' => 'খুলনা'],
            ['district' => 'ঝিনাইদহ', 'code' => 'jhenaidah', 'division' => 'খুলনা'],
            ['district' => 'চুয়াডাঙ্গা', 'code' => 'chuadanga', 'division' => 'খুলনা'],
            ['district' => 'মেহেরপুর', 'code' => 'meherpur', 'division' => 'খুলনা'],
            ['district' => 'মাগুরা', 'code' => 'magura', 'division' => 'খুলনা'],
            ['district' => 'নড়াইল', 'code' => 'narail', 'division' => 'খুলনা'],
            ['district' => 'সাতক্ষীরা', 'code' => 'satkhira', 'division' => 'খুলনা'],
            ['district' => 'বাগেরহাট', 'code' => 'bagerhat', 'division' => 'খুলনা'],
            // বরিশাল বিভাগ (৬)
            ['district' => 'বরিশাল', 'code' => 'barishal', 'division' => 'বরিশাল'],
            ['district' => 'পটুয়াখালী', 'code' => 'patuakhali', 'division' => 'বরিশাল'],
            ['district' => 'ভোলা', 'code' => 'bhola', 'division' => 'বরিশাল'],
            ['district' => 'পিরোজপুর', 'code' => 'pirojpur', 'division' => 'বরিশাল'],
            ['district' => 'ঝালকাঠি', 'code' => 'jhalokati', 'division' => 'বরিশাল'],
            ['district' => 'বরগুনা', 'code' => 'barguna', 'division' => 'বরিশাল'],
            // সিলেট বিভাগ (৪)
            ['district' => 'সিলেট', 'code' => 'sylhet', 'division' => 'সিলেট'],
            ['district' => 'মৌলভীবাজার', 'code' => 'moulvibazar', 'division' => 'সিলেট'],
            ['district' => 'হবিগঞ্জ', 'code' => 'habiganj', 'division' => 'সিলেট'],
            ['district' => 'সুনামগঞ্জ', 'code' => 'sunamganj', 'division' => 'সিলেট'],
            // রংপুর বিভাগ (৮)
            ['district' => 'রংপুর', 'code' => 'rangpur', 'division' => 'রংপুর'],
            ['district' => 'দিনাজপুর', 'code' => 'dinajpur', 'division' => 'রংপুর'],
            ['district' => 'কুড়িগ্রাম', 'code' => 'kurigram', 'division' => 'রংপুর'],
            ['district' => 'গাইবান্ধা', 'code' => 'gaibandha', 'division' => 'রংপুর'],
            ['district' => 'নীলফামারী', 'code' => 'nilphamari', 'division' => 'রংপুর'],
            ['district' => 'লালমনিরহাট', 'code' => 'lalmonirhat', 'division' => 'রংপুর'],
            ['district' => 'ঠাকুরগাঁও', 'code' => 'thakurgaon', 'division' => 'রংপুর'],
            ['district' => 'পঞ্চগড়', 'code' => 'panchagarh', 'division' => 'রংপুর'],
            // ময়মনসিংহ বিভাগ (৪)
            ['district' => 'ময়মনসিংহ', 'code' => 'mymensingh', 'division' => 'ময়মনসিংহ'],
            ['district' => 'জামালপুর', 'code' => 'jamalpur', 'division' => 'ময়মনসিংহ'],
            ['district' => 'শেরপুর', 'code' => 'sherpur', 'division' => 'ময়মনসিংহ'],
            ['district' => 'নেত্রকোনা', 'code' => 'netrokona', 'division' => 'ময়মনসিংহ'],
        ];
    }

    public static function seed64Districts(PDO $pdo, int $tenantId = 1): int
    {
        self::ensureSchema($pdo);
        $master = self::getDistrictsMasterList();
        $ins = $pdo->prepare("INSERT INTO `business_branches` 
            (tenant_id, branch_code, branch_name, district_name, division, is_active)
            VALUES (?, ?, ?, ?, ?, 1)");

        $existing = $pdo->query("SELECT branch_code FROM `business_branches` WHERE tenant_id = {$tenantId}")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $upd = $pdo->prepare("UPDATE `business_branches` SET district_name = ?, division = ? WHERE tenant_id = ? AND branch_code = ? AND (district_name IS NULL OR division IS NULL)");
        $added = 0;

        foreach ($master as $d) {
            if (in_array($d['code'], $existing, true)) {
                $upd->execute([$d['district'], $d['division'], $tenantId, $d['code']]);
            } else {
                $branchName = $d['district'] . ' ব্রাঞ্চ (' . ucfirst($d['code']) . ')';
                $ins->execute([$tenantId, $d['code'], $branchName, $d['district'], $d['division']]);
                $added++;
            }
        }
        return $added;
    }

    public static function get64DistrictsPanopticon(PDO $pdo, ?string $startDate = null, ?string $endDate = null, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        self::seed64Districts($pdo, $tenantId);

        $startDate = $startDate ?: date('Y-m-01');
        $endDate   = $endDate ?: date('Y-m-d');
        $startDt   = $startDate . ' 00:00:00';
        $endDt     = $endDate . ' 23:59:59';

        $sql = "SELECT 
            b.id as branch_id,
            b.branch_code,
            b.branch_name,
            b.district_name,
            b.division,
            b.pathao_store_id,
            b.profit_share_pct,
            b.is_frozen,
            b.is_active,
            p.id as partner_id,
            p.name as partner_name,
            p.phone as partner_phone,
            p.email as partner_email,
            (SELECT COUNT(*) FROM employees e WHERE e.parent_employee_id = p.id AND e.is_active = 1) as active_sub_staff_count,
            (SELECT COUNT(*) FROM orders o WHERE (o.branch_id = b.id OR o.assigned_employee_id = p.id) AND o.order_date BETWEEN ? AND ? AND o.deleted_at IS NULL) as total_orders,
            (SELECT COUNT(*) FROM orders o WHERE (o.branch_id = b.id OR o.assigned_employee_id = p.id) AND LOWER(o.status) IN ('delivered','complete','completed') AND o.order_date BETWEEN ? AND ? AND o.deleted_at IS NULL) as delivered_orders,
            (SELECT COUNT(*) FROM orders o WHERE (o.branch_id = b.id OR o.assigned_employee_id = p.id) AND LOWER(o.status) = 'returned' AND o.order_date BETWEEN ? AND ? AND o.deleted_at IS NULL) as returned_orders,
            (SELECT COALESCE(SUM(o.total_amount), 0.0) FROM orders o WHERE (o.branch_id = b.id OR o.assigned_employee_id = p.id) AND LOWER(o.status) IN ('delivered','complete','completed') AND o.order_date BETWEEN ? AND ? AND o.deleted_at IS NULL) as delivered_revenue,
            (SELECT COALESCE(SUM(be.amount), 0.0) FROM branch_expenses be WHERE be.partner_employee_id = p.id AND be.expense_date BETWEEN ? AND ?) as total_logged_expenses
        FROM `business_branches` b
        LEFT JOIN `employees` p ON p.id = b.partner_employee_id
        WHERE b.tenant_id = ?
        ORDER BY delivered_revenue DESC, total_orders DESC, b.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $startDt, $endDt,
            $startDt, $endDt,
            $startDt, $endDt,
            $startDt, $endDt,
            $startDate, $endDate,
            $tenantId
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $list = [];
        foreach ($rows as $r) {
            $tot = (int)$r['total_orders'];
            $del = (int)$r['delivered_orders'];
            $ret = (int)$r['returned_orders'];
            $rev = (float)$r['delivered_revenue'];
            $exp = (float)$r['total_logged_expenses'];
            $concluded = $del + $ret;

            $delRate = $concluded > 0 ? round(($del / $concluded) * 100, 1) : 0.0;
            $retRate = $concluded > 0 ? round(($ret / $concluded) * 100, 1) : 0.0;

            // Risk level evaluation
            $risk = 'normal';
            if ($retRate >= 20.0 && $concluded >= 5) {
                $risk = 'high_return_risk';
            } elseif ($exp > ($rev * 0.45) && $rev > 0) {
                $risk = 'high_expense_flag';
            } elseif (empty($r['partner_id'])) {
                $risk = 'vacant';
            }

            $r['delivery_rate_pct'] = $delRate;
            $r['return_rate_pct']   = $retRate;
            $r['risk_level']        = $risk;
            $r['is_frozen']         = (int)$r['is_frozen'];
            $list[] = $r;
        }

        return $list;
    }

    public static function assignDistrictPartner(PDO $pdo, int $branchId, int $partnerEmployeeId, float $sharePct = 50.00, ?int $pathaoStoreId = null): array
    {
        self::ensureSchema($pdo);
        $branch = $pdo->prepare("SELECT id, branch_name FROM `business_branches` WHERE id = ? LIMIT 1");
        $branch->execute([$branchId]);
        $bRow = $branch->fetch(PDO::FETCH_ASSOC);
        if (!$bRow) {
            return ['success' => false, 'message' => 'ব্রাঞ্চ পাওয়া যায়নি।'];
        }

        $emp = $pdo->prepare("SELECT id, name FROM `employees` WHERE id = ? LIMIT 1");
        $emp->execute([$partnerEmployeeId]);
        $eRow = $emp->fetch(PDO::FETCH_ASSOC);
        if (!$eRow) {
            return ['success' => false, 'message' => 'এমপ্লয়ি / পার্টনার পাওয়া যায়নি।'];
        }

        try {
            $updBr = $pdo->prepare("UPDATE `business_branches` SET partner_employee_id = ?, profit_share_pct = ?, pathao_store_id = COALESCE(?, pathao_store_id) WHERE id = ?");
            $updBr->execute([$partnerEmployeeId, $sharePct, $pathaoStoreId, $branchId]);

            $updEmp = $pdo->prepare("UPDATE `employees` SET is_partner = 1, branch_id = ?, profit_share_pct = ?, role_key = 'partner_admin', pathao_store_id = COALESCE(?, pathao_store_id) WHERE id = ?");
            $updEmp->execute([$branchId, $sharePct, $pathaoStoreId, $partnerEmployeeId]);

            return [
                'success' => true,
                'message' => "✓ '{$bRow['branch_name']}'-এ পার্টনার হিসেবে '{$eRow['name']}' সফলভাবে দায়িত্বপ্রাপ্ত হয়েছেন!"
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'অ্যাসাইন ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function toggleDistrictFreeze(PDO $pdo, int $branchId, bool $freeze): array
    {
        self::ensureSchema($pdo);
        $val = $freeze ? 1 : 0;
        try {
            $stmt = $pdo->prepare("UPDATE `business_branches` SET is_frozen = ? WHERE id = ?");
            $stmt->execute([$val, $branchId]);

            // If frozen, also deactivate partner and their staff logins immediately
            if ($freeze) {
                $pId = $pdo->query("SELECT partner_employee_id FROM `business_branches` WHERE id = {$branchId}")->fetchColumn();
                if ($pId) {
                    $pdo->prepare("UPDATE `employees` SET is_active = 0 WHERE id = ? OR parent_employee_id = ?")->execute([$pId, $pId]);
                }
            } else {
                $pId = $pdo->query("SELECT partner_employee_id FROM `business_branches` WHERE id = {$branchId}")->fetchColumn();
                if ($pId) {
                    $pdo->prepare("UPDATE `employees` SET is_active = 1 WHERE id = ? OR parent_employee_id = ?")->execute([$pId, $pId]);
                }
            }

            $actionText = $freeze ? 'ফ্রিজ ও সাসপেন্ড' : 'পুনরায় সক্রিয়';
            return ['success' => true, 'message' => "✓ ব্রাঞ্চ সফলভাবে {$actionText} করা হয়েছে!"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function onboardNewPartner(PDO $pdo, int $branchId, array $data, int $tenantId = 1): array
    {
        require_once __DIR__ . '/district_partner_onboarding_service.php';
        return DistrictPartnerOnboardingService::onboardNewPartner($pdo, $branchId, $data, $tenantId);
    }
}
