<?php
declare(strict_types=1);

/**
 * Order Modification Items & Audit Logging Helper
 * Handles order item replacement and employee mutation notes.
 * Extracted from OrderModificationService (Rule 3 Modularization: < 60 lines).
 */
class OrderModificationItemsHelper
{
    /**
     * Replace existing order items with cleanItems and record employee audit note.
     */
    public static function syncItemsAndLog(
        PDO $pdo,
        int $orderId,
        array $cleanItems,
        string $tc,
        bool $isAdmin,
        string $employeeName,
        string $newStatus,
        string $summaryList,
        float $shippingCharge,
        float $discountAmount,
        float $totalAmount
    ): void {
        $delStmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $delStmt->execute([$orderId]);

        $insStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, ?, ?, ?)");
        foreach ($cleanItems as $ci) {
            $pIdVal = null;
            if (!empty($ci['product_id']) && (int)$ci['product_id'] > 0) {
                try {
                    $pChk = $pdo->prepare("SELECT id FROM products WHERE id = ? LIMIT 1");
                    $pChk->execute([(int)$ci['product_id']]);
                    if ($pChk->fetchColumn()) $pIdVal = (int)$ci['product_id'];
                } catch (Throwable $e) {}
            }
            if ($pIdVal === null || $pIdVal <= 0) {
                try {
                    $fbStmt = $pdo->prepare("SELECT id FROM products WHERE {$tc} ORDER BY id ASC LIMIT 1");
                    $fbStmt->execute();
                    $pIdVal = (int)$fbStmt->fetchColumn();
                    if ($pIdVal <= 0) $pIdVal = (int)$pdo->query("SELECT id FROM products ORDER BY id ASC LIMIT 1")->fetchColumn();
                } catch (Throwable $e) {}
            }
            $insStmt->execute([$orderId, $pIdVal, $ci['name'], $ci['quantity'], number_format($ci['price'], 2, '.', '')]);
        }

        try {
            $roleLabel = $isAdmin ? 'অ্যাডমিন' : 'কর্মী';
            $logMsg = "[অর্ডার এডিট] {$roleLabel}: {$employeeName} | স্ট্যাটাস: {$newStatus} | পণ্য: {$summaryList} | ডেলিভারি: ৳{$shippingCharge} | ডিসকাউন্ট: ৳{$discountAmount} | মোট COD: ৳{$totalAmount}";
            $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, note) VALUES (?, ?)");
            $noteStmt->execute([$orderId, $logMsg]);
        } catch (Throwable $e) {}
    }
}
