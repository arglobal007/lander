<?php
declare(strict_types=1);

/**
 * Enterprise National Branch Inventory Radar & Communication Service
 * Orchestrates national stock heatmaps, low-stock radar, and WhatsApp restock dispatches.
 * Strictly < 180 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/branch_inventory_service.php';

class BranchInventoryRadarService
{
    public static function getNationalInventoryHealth(PDO $pdo, int $tenantId = 1): array
    {
        BranchInventoryService::ensureSchema($pdo);
        $tCond = ($tenantId === 1) ? "(b.tenant_id = 1 OR b.tenant_id IS NULL OR b.tenant_id = 0)" : "b.tenant_id = {$tenantId}";

        $sql = "SELECT 
                    b.id as branch_id,
                    b.branch_code,
                    b.branch_name,
                    b.district_name,
                    b.division,
                    p.id as partner_id,
                    p.name as partner_name,
                    p.phone as partner_phone,
                    COALESCE(SUM(bsa.allocated_qty), 0) as total_allocated,
                    COALESCE(SUM(bsa.sold_qty), 0) as total_sold,
                    COALESCE(SUM(GREATEST(0, bsa.allocated_qty - bsa.sold_qty)), 0) as total_available,
                    SUM(CASE WHEN bsa.allocated_qty > 0 AND (bsa.allocated_qty - bsa.sold_qty) <= bsa.alert_threshold THEN 1 ELSE 0 END) as low_stock_items
                FROM `business_branches` b
                LEFT JOIN `employees` p ON p.id = b.partner_employee_id
                LEFT JOIN `branch_stock_allocations` bsa ON bsa.branch_id = b.id
                WHERE {$tCond} AND b.is_active = 1
                GROUP BY b.id, b.branch_code, b.branch_name, b.district_name, b.division, p.id, p.name, p.phone
                ORDER BY low_stock_items DESC, total_available ASC, b.id ASC";

        try {
            $branches = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[BranchInventoryRadarService::getNationalInventoryHealth] ' . $e->getMessage());
            $branches = [];
        }

        $summary = [
            'total_branches'      => count($branches),
            'total_allocated'     => 0,
            'total_sold'          => 0,
            'total_available'     => 0,
            'critical_branches'   => 0,
            'branches_with_stock' => 0,
            'branches'            => $branches
        ];

        foreach ($branches as $br) {
            $avail = (int)$br['total_available'];
            $alloc = (int)$br['total_allocated'];
            $sold  = (int)$br['total_sold'];
            $low   = (int)$br['low_stock_items'];

            $summary['total_allocated'] += $alloc;
            $summary['total_sold']      += $sold;
            $summary['total_available'] += $avail;

            if ($alloc > 0) $summary['branches_with_stock']++;
            if ($low > 0 || ($alloc > 0 && $avail <= 5)) {
                $summary['critical_branches']++;
            }
        }

        return $summary;
    }

    public static function getBranchLowStockItems(PDO $pdo, int $branchId): array
    {
        BranchInventoryService::ensureSchema($pdo);
        $sql = "SELECT 
                    bsa.product_id,
                    p.name as product_name,
                    p.sku,
                    p.price,
                    bsa.allocated_qty,
                    bsa.sold_qty,
                    GREATEST(0, bsa.allocated_qty - bsa.sold_qty) as available_qty,
                    bsa.alert_threshold
                FROM `branch_stock_allocations` bsa
                JOIN `products` p ON p.id = bsa.product_id
                WHERE bsa.branch_id = ? AND bsa.allocated_qty > 0 AND (bsa.allocated_qty - bsa.sold_qty) <= bsa.alert_threshold
                ORDER BY available_qty ASC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$branchId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function formatRestockWhatsAppLink(string $partnerPhone, string $partnerName, string $districtName, string $productName, int $allocatedQty, int $totalAvailable): string
    {
        $cleanPhone = preg_replace('/\D+/', '', $partnerPhone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '88' . $cleanPhone;
        } elseif (!str_starts_with($cleanPhone, '88')) {
            $cleanPhone = '880' . $cleanPhone;
        }

        $msg = "আসসালামু আলাইকুম {$partnerName} ভাই, শুভেচ্ছা জানবেন!\n\n"
             . "📦 *নতুন স্টক বরাদ্দ নোটিশ ({$districtName} ব্রাঞ্চ)*\n"
             . "আপনার ব্রাঞ্চের জন্য সেন্ট্রাল ওয়্যারহাউস থেকে পণ্য কোটা সফলভাবে বরাদ্দ করা হয়েছে:\n\n"
             . "▫️ *পণ্য:* {$productName}\n"
             . "▫️ *নতুন স্টক বরাদ্দ:* +{$allocatedQty} পিস\n"
             . "▫️ *ব্রাঞ্চের বর্তমান মোট কোটা:* {$totalAvailable} পিস\n\n"
             . "আপনার পার্টনার ড্যাশবোর্ডে লগইন করে বিস্তারিত চেক করতে পারেন:\n"
             . "🔗 https://khajurabazar.store/employee/partner_pnl.php\n\n"
             . "যেকোনো সহযোগিতায় সেন্ট্রাল ডেস্কে যোগাযোগ করুন। শুভকামনা!";

        return "https://wa.me/{$cleanPhone}?text=" . rawurlencode($msg);
    }

    public static function quickAllocateStock(PDO $pdo, int $branchId, int $productId, int $qty, ?string $notes = null, int $tenantId = 1): array
    {
        if ($branchId <= 0 || $productId <= 0 || $qty <= 0) {
            return ['success' => false, 'message' => 'বৈধ ব্রাঞ্চ, পণ্য এবং কোয়ান্টিটি প্রদান করুন।'];
        }

        $res = BranchInventoryService::allocateStock($pdo, $branchId, $productId, $qty, $notes, $tenantId);
        if (!$res['success']) return $res;

        $stmt = $pdo->prepare("SELECT b.district_name, p.name as partner_name, p.phone as partner_phone, pr.name as product_name 
                               FROM business_branches b 
                               LEFT JOIN employees p ON p.id = b.partner_employee_id 
                               LEFT JOIN products pr ON pr.id = ? 
                               WHERE b.id = ?");
        $stmt->execute([$productId, $branchId]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        $waLink = '';
        if (!empty($info['partner_phone'])) {
            $inv = BranchInventoryService::getBranchInventory($pdo, $branchId);
            $avail = 0;
            foreach ($inv as $it) {
                if ((int)$it['product_id'] === $productId) { $avail = (int)$it['available_qty']; break; }
            }
            $waLink = self::formatRestockWhatsAppLink(
                (string)$info['partner_phone'],
                (string)$info['partner_name'],
                (string)$info['district_name'],
                (string)$info['product_name'],
                $qty,
                $avail
            );
        }

        return [
            'success'       => true,
            'message'       => $res['message'],
            'partner_name'  => $info['partner_name'] ?? '',
            'district_name' => $info['district_name'] ?? '',
            'product_name'  => $info['product_name'] ?? '',
            'allocated_qty' => $qty,
            'whatsapp_link' => $waLink
        ];
    }
}
