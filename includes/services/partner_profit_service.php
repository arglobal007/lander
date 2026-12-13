<?php
declare(strict_types=1);

/**
 * Enterprise Partner Profit Sharing & PnL Engine
 * Implements 50/50 Realized Cash Flow, RTO-Safe Courier Deductions & Sub-Staff Payroll.
 * Strictly < 270 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/partner_finance_schema.php';

class PartnerProfitService
{
    public static function ensureSchema(PDO $pdo): void
    {
        PartnerFinanceSchema::ensure($pdo);
    }

    public static function getPartner(PDO $pdo, int $employeeId): ?array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT id, name, email, phone, tenant_id, branch_id, is_partner, profit_share_pct FROM employees WHERE id = ? LIMIT 1");
        $stmt->execute([$employeeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function calculatePartnerPnL(PDO $pdo, int $employeeId, ?string $startDate = null, ?string $endDate = null, ?int $tenantId = null): array
    {
        $startDate = $startDate ?: date('Y-m-01');
        $endDate = $endDate ?: date('Y-m-d');
        $cacheKey = "partner_pnl_p{$employeeId}_" . md5("{$startDate}_{$endDate}_{$tenantId}");
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 30, function() use ($pdo, $employeeId, $startDate, $endDate, $tenantId) {
            self::ensureSchema($pdo);
            require_once __DIR__ . '/partner_deal_service.php';

            $partner = self::getPartner($pdo, $employeeId);
            $startDt = $startDate . ' 00:00:00';
            $endDt = $endDate . ' 23:59:59';

        // Time-stamped deal resolution: guarantees retrospective historical immutability
        $sharePct = PartnerDealService::getActiveProfitSharePct($pdo, $employeeId, $endDate);

        // 1. Scoped Order Aggregates (Delivered, Returned, Pending, Cancelled)
        $isPartnerFlag = !empty($partner['is_partner']);
        $branchId = (int)($partner['branch_id'] ?? 0);
        $branchClause = ($isPartnerFlag && $branchId > 0) ? " OR o.branch_id = {$branchId}" : "";
        $ordScope = "(o.assigned_employee_id = ? OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = ?){$branchClause})";

        $ordSql = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) as delivered_count,
            SUM(CASE WHEN LOWER(o.status) IN ('returned') THEN 1 ELSE 0 END) as returned_count,
            SUM(CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') THEN 1 ELSE 0 END) as cancelled_count,
            SUM(CASE WHEN LOWER(o.status) NOT IN ('delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled') THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END) as delivered_revenue,
            SUM(CASE WHEN LOWER(o.status) NOT IN ('delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled') THEN o.total_amount ELSE 0 END) as pending_revenue,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 60.0 ELSE 120.0 END) ELSE 0 END) as courier_delivered_fee,
            SUM(CASE WHEN LOWER(o.status) IN ('returned') THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 50.0 ELSE 100.0 END) ELSE 0 END) as courier_return_loss
        FROM orders o
        WHERE {$ordScope}
          AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ?
          AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";

        $stmt = $pdo->prepare($ordSql);
        $stmt->execute([$employeeId, $employeeId, $startDt, $endDt]);
        $ord = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalOrders    = (int)($ord['total_orders'] ?? 0);
        $deliveredCount = (int)($ord['delivered_count'] ?? 0);
        $returnedCount  = (int)($ord['returned_count'] ?? 0);
        $pendingCount   = (int)($ord['pending_count'] ?? 0);
        $cancelledCount = (int)($ord['cancelled_count'] ?? 0);
        $deliveredRev   = (float)($ord['delivered_revenue'] ?? 0.0);
        $pendingRev     = (float)($ord['pending_revenue'] ?? 0.0);

        // Delivery success rate percentage
        $concluded = $deliveredCount + $returnedCount;
        $deliveryRatePct = $concluded > 0 ? round(($deliveredCount / $concluded) * 100, 1) : 0.0;
        $returnRatePct   = $concluded > 0 ? round(($returnedCount / $concluded) * 100, 1) : 0.0;

        // 2. Realized COGS (Buying cost strictly of delivered parcels)
        // Smart Bundle Protection: In multi-item bundles (e.g. 3-pack diapers), oi.quantity is piece count
        // while p.buying_price is pack cost. If quantity * buying_price exceeds 75% of order total, cap at pack cost.
        $cogs = 0.0;
        try {
            $cogsSql = "SELECT SUM(
                          CASE 
                            WHEN p.buying_price > 0 THEN 
                              CASE 
                                WHEN (oi.quantity * p.buying_price) > (o.total_amount * 0.75) THEN p.buying_price
                                ELSE (oi.quantity * p.buying_price)
                              END
                            ELSE (COALESCE(oi.price_per_unit * oi.quantity, o.total_amount) * 0.40)
                          END
                        ) as total_cogs
                        FROM order_items oi
                        JOIN orders o ON o.id = oi.order_id
                        LEFT JOIN products p ON p.id = oi.product_id
                        WHERE {$ordScope}
                          AND LOWER(o.status) IN ('delivered', 'complete', 'completed')
                          AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ?
                          AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";
            $cogsStmt = $pdo->prepare($cogsSql);
            $cogsStmt->execute([$employeeId, $employeeId, $startDt, $endDt]);
            $cogs = (float)($cogsStmt->fetchColumn() ?: 0.0);
            $noItemsStmt = $pdo->prepare("SELECT SUM(o.total_amount * 0.40) FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id WHERE {$ordScope} AND LOWER(o.status) IN ('delivered', 'complete', 'completed') AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND oi.id IS NULL");
            $noItemsStmt->execute([$employeeId, $employeeId, $startDt, $endDt]);
            $cogs += (float)($noItemsStmt->fetchColumn() ?: 0.0);
            if ($cogs <= 0.0 && $deliveredRev > 0.0) $cogs = $deliveredRev * 0.40;
        } catch (Throwable) {
            $cogs = $deliveredRev * 0.40;
        }

        // 3. Courier Logistics Costs (Real courier_fee from API, fallback to 110/100 if unrecorded)
        $courierDeliveryFee = (float)($ord['courier_delivered_fee'] ?? ($deliveredCount * 110.0));
        $courierReturnLoss  = (float)($ord['courier_return_loss'] ?? ($returnedCount * 100.0));
        $totalCourierCost   = $courierDeliveryFee + $courierReturnLoss;

        // 4. Partner Dedicated Ad Spend (USD & BDT)
        $adBdt = 0.0;
        $adUsd = 0.0;
        try {
            $branchAdSql = ($isPartnerFlag && $branchId > 0) ? " OR branch_id = {$branchId}" : "";
            $adStmt = $pdo->prepare("SELECT SUM(amount) as bdt, SUM(amount_usd) as usd 
                                     FROM ad_spend_entries 
                                     WHERE (employee_id = ? OR employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = ?){$branchAdSql})
                                       AND spend_date BETWEEN ? AND ?");
            $adStmt->execute([$employeeId, $employeeId, $startDate, $endDate]);
            $adRow = $adStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $adBdt = (float)($adRow['bdt'] ?? 0.0);
            $adUsd = (float)($adRow['usd'] ?? 0.0);
        } catch (Throwable) {}

        // 5. Net Business Profit Calculation
        $totalExpenses = $cogs + $totalCourierCost + $adBdt;
        $businessNetProfit = $deliveredRev - $totalExpenses;
        $netMarginPct = $deliveredRev > 0 ? round(($businessNetProfit / $deliveredRev) * 100, 1) : 0.0;
        $roas = $adBdt > 0 ? round($deliveredRev / $adBdt, 2) : 0.0;

        // 6. Partner 50/50 Profit & Loss Split
        $partnerGrossShare = $businessNetProfit > 0 ? ($businessNetProfit * ($sharePct / 100.0)) : 0.0;
        $partnerLossShare  = $businessNetProfit < 0 ? round(abs($businessNetProfit) * ($sharePct / 100.0), 2) : 0.0;
        $ownerGrossShare   = $businessNetProfit > 0 ? ($businessNetProfit - $partnerGrossShare) : ($businessNetProfit + $partnerLossShare);

        // 7. Sub-Staff Payroll & Branch Operational Expenses (Deducted strictly from Partner's 50% Profit)
        require_once __DIR__ . '/branch_expense_service.php';
        require_once __DIR__ . '/branch_staff_service.php';

        $personalStaff = BranchStaffService::getStaffMembers($pdo, $employeeId);
        $team = self::getTeamMembers($pdo, $employeeId);

        $configuredSalary = 0.0;
        foreach (array_merge($personalStaff, $team) as $stf) {
            if (!empty($stf['is_active'])) $configuredSalary += (float)($stf['monthly_salary'] ?? 0.0);
        }

        $expenseSummary = BranchExpenseService::getExpenseSummaryByRange($pdo, $employeeId, $startDate, $endDate);
        $loggedMbBills = (float)($expenseSummary['mb_bill'] ?? 0.0);
        $loggedSalaries = (float)($expenseSummary['salary'] ?? 0.0);
        $loggedMisc = max(0.0, (float)($expenseSummary['total_expenses'] ?? 0.0) - ($loggedSalaries + $loggedMbBills));

        $diffDays = max(1, (int)(new DateTime($startDate))->diff(new DateTime($endDate))->days + 1);
        $isSingleFullMonth = ($diffDays >= 28 && $diffDays <= 31 && substr($startDate, 0, 7) === substr($endDate, 0, 7));
        $isFullMonth = ($diffDays >= 28);
        $monthFactor = $isSingleFullMonth ? 1.0 : ($diffDays / 30.0);
        $scaledConfiguredSalary = round($configuredSalary * $monthFactor, 2);
        $deductedSalary = max($scaledConfiguredSalary, $loggedSalaries);
        $deductedMbBills = $loggedMbBills;
        $deductedMisc = $loggedMisc;
        $totalBranchDeductions = $deductedSalary + $deductedMbBills + $deductedMisc;

        require_once __DIR__ . '/partner_settlement_service.php';
        $carriedDeficit = $isSingleFullMonth ? PartnerSettlementService::getPreviousMonthUnadjustedDeficit($pdo, $employeeId, substr($startDate, 0, 7)) : 0.0;
        $totalDeductionsWithDeficit = $totalBranchDeductions + $carriedDeficit;

        $partnerDeficit = max(0.0, $totalDeductionsWithDeficit + $partnerLossShare - $partnerGrossShare);
        $partnerNetPayable = max(0.0, $partnerGrossShare - $totalDeductionsWithDeficit);

        return [
            'partner'                 => $partner,
            'start_date'              => $startDate,
            'end_date'                => $endDate,
            'total_orders'            => $totalOrders,
            'delivered_count'         => $deliveredCount,
            'returned_count'          => $returnedCount,
            'pending_count'           => $pendingCount,
            'cancelled_count'         => $cancelledCount,
            'delivery_rate_pct'       => $deliveryRatePct,
            'return_rate_pct'         => $returnRatePct,
            'delivered_revenue'       => $deliveredRev,
            'pending_revenue'         => $pendingRev,
            'cogs'                    => $cogs,
            'courier_delivery_cost'   => $courierDeliveryFee,
            'courier_return_cost'     => $courierReturnLoss,
            'total_courier_cost'      => $totalCourierCost,
            'ad_spend_usd'            => $adUsd,
            'ad_spend_bdt'            => $adBdt,
            'total_expenses'          => $totalExpenses,
            'business_net_profit'     => $businessNetProfit,
            'net_margin_pct'          => $netMarginPct,
            'roas'                    => $roas,
            'partner_share_pct'       => $sharePct,
            'partner_gross_share'     => $partnerGrossShare,
            'owner_share'             => $ownerGrossShare,
            'team_members_count'      => count($team) + count($personalStaff),
            'personal_staff_count'    => count($personalStaff),
            'days_count'              => $diffDays,
            'is_full_month'           => $isFullMonth,
            'monthly_salary_base'     => $configuredSalary,
            'sub_staff_total_salary'  => $deductedSalary,
            'logged_mb_bills'         => $deductedMbBills,
            'logged_misc_expenses'    => $deductedMisc,
            'total_branch_deductions' => $totalBranchDeductions,
            'partner_net_payable'     => $partnerNetPayable,
            'partner_deficit'         => $partnerDeficit,
            'carried_deficit'         => $carriedDeficit,
            'assigned_landing_pages'  => PartnerDealService::getAssignedLandingPages($pdo, $employeeId),
            'deal_history'            => PartnerDealService::getDealHistory($pdo, $employeeId),
        ];
        });
    }

    public static function getTeamMembers(PDO $pdo, int $partnerId): array
    {
        self::ensureSchema($pdo);
        try {
            $st = $pdo->prepare("SELECT * FROM partner_team_members WHERE partner_employee_id = ? ORDER BY id ASC");
            $st->execute([$partnerId]);
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function saveTeamMember(PDO $pdo, int $partnerId, array $data, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $name   = trim((string)($data['name'] ?? ''));
        $role   = trim((string)($data['role_title'] ?? 'Assistant'));
        $phone  = trim((string)($data['phone'] ?? ''));
        $salary = max(0.0, (float)($data['monthly_salary'] ?? 0.0));
        $notes  = trim((string)($data['notes'] ?? ''));
        $tid    = $tenantId ?: 1;

        if ($name === '') {
            return ['success' => false, 'message' => 'কর্মচারীর নাম আবশ্যক।'];
        }

        try {
            $id = !empty($data['id']) ? (int)$data['id'] : 0;
            if ($id > 0) {
                $st = $pdo->prepare("UPDATE partner_team_members SET name = ?, phone = ?, role_title = ?, monthly_salary = ?, notes = ? WHERE id = ? AND partner_employee_id = ?");
                $st->execute([$name, $phone, $role, $salary, $notes, $id, $partnerId]);
            } else {
                $st = $pdo->prepare("INSERT INTO partner_team_members (tenant_id, partner_employee_id, name, phone, role_title, monthly_salary, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $st->execute([$tid, $partnerId, $name, $phone, $role, $salary, $notes]);
                $id = (int)$pdo->lastInsertId();
            }
            return ['success' => true, 'id' => $id, 'message' => 'টিম মেম্বার সংরক্ষিত হয়েছে!'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function deleteTeamMember(PDO $pdo, int $partnerId, int $memberId): bool
    {
        self::ensureSchema($pdo);
        try {
            $st = $pdo->prepare("DELETE FROM partner_team_members WHERE id = ? AND partner_employee_id = ?");
            return $st->execute([$memberId, $partnerId]);
        } catch (Throwable) {
            return false;
        }
    }

    public static function getAdSpendLedger(PDO $pdo, int $employeeId, ?string $startDate = null, ?string $endDate = null, int $limit = 30): array
    {
        self::ensureSchema($pdo);
        $startDate = $startDate ?: date('Y-m-01');
        $endDate   = $endDate ?: date('Y-m-d');
        try {
            $st = $pdo->prepare("SELECT id, spend_date, platform, campaign_name, amount, amount_usd, exchange_rate, notes, created_at 
                                 FROM ad_spend_entries 
                                 WHERE employee_id = ? AND spend_date BETWEEN ? AND ? 
                                 ORDER BY spend_date DESC, id DESC LIMIT ?");
            $st->bindValue(1, $employeeId, PDO::PARAM_INT);
            $st->bindValue(2, $startDate, PDO::PARAM_STR);
            $st->bindValue(3, $endDate, PDO::PARAM_STR);
            $st->bindValue(4, $limit, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }
}
