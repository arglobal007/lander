<?php
declare(strict_types=1);

/**
 * ManualOrderItemHelper - Item Calculation, Stock Management & Address Formatter
 * Modular Sub-Service for ManualOrderService (<150 lines, Global Rule 3).
 */

class ManualOrderItemHelper
{
    public static function detectExchange(string ...$texts): bool {
        $pattern = '/(?:exchange|এক্সচেঞ্জ|এক্সেঞ্জ|রিপ্লেস|replace|সাইজ\s*চেঞ্জ|বদল|আগের\s*পার্সেল|ফেরত)/iu';
        foreach ($texts as $t) {
            if ($t !== '' && preg_match($pattern, $t)) {
                return true;
            }
        }
        return false;
    }

    public static function buildFullAddress(
        string $address,
        string $thana,
        string $district,
        string $size,
        string $color,
        float $shippingCharge,
        string $note,
        bool $isExchange = false,
        string $exchangeNote = ''
    ): string {
        $fullAddress = $address;
        if ($thana !== '' || $district !== '') {
            $loc = trim($thana . ($thana !== '' && $district !== '' ? ', ' : '') . $district);
            if ($loc !== '' && !str_contains($fullAddress, $loc)) {
                $fullAddress .= "\n" . $loc;
            }
        }
        if ($size !== '') {
            $fullAddress .= "\nসাইজ: " . $size;
        }
        if ($color !== '') {
            $fullAddress .= " | কালার: " . $color;
        }
        $fullAddress .= ($shippingCharge <= 0)
            ? "\nফ্রি ডেলিভারি"
            : ("\nডেলিভারি চার্জ: ৳" . number_format($shippingCharge, 0));
        if ($note !== '') {
            $fullAddress .= "\nগ্রাহকের নোট: " . $note;
        }
        if ($isExchange) {
            $fullAddress .= "\n⚠️ [এক্সচেঞ্জ ডেলিভারি]: আগের পার্সেল ফেরত নিয়ে এটি দিন" . ($exchangeNote !== '' ? " ({$exchangeNote})" : "");
        }
        return $fullAddress;
    }

    public static function processItems(PDO $pdo, array $items, string $tc): array
    {
        $subtotal = 0.0;
        $cleanItems = [];
        $summaryParts = [];

        foreach ($items as $item) {
            $pid = max(0, (int)($item['product_id'] ?? 0));
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $price = max(0.0, (float)($item['price'] ?? 0));
            $pName = trim((string)($item['name'] ?? 'Product'));
            $itemSize = trim((string)($item['size'] ?? ''));

            if ($pid <= 0 && $pName === '') {
                continue;
            }
            if ($pid > 0 && $pName === '') {
                try {
                    $pStmt = $pdo->prepare("SELECT name, price FROM products WHERE id = ? AND {$tc}");
                    $pStmt->execute([$pid]);
                    $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                    if ($pRow) {
                        $pName = (string)$pRow['name'];
                        if ($price <= 0) {
                            $price = (float)$pRow['price'];
                        }
                    }
                } catch (Throwable) {}
            }
            if ($pName === '') $pName = 'কাস্টম পণ্য';

            if ($itemSize !== '' && !preg_match('/\b(size|সাইজ)\b/i', $pName)) {
                $displayName = "{$pName} (Size: {$itemSize})";
            } else {
                $displayName = $pName;
            }

            $subtotal += ($price * $qty);
            $cleanItems[] = [
                'product_id' => $pid,
                'quantity' => $qty,
                'price' => $price,
                'name' => $displayName,
                'raw_name' => $pName,
                'size' => $itemSize,
            ];
            $summaryParts[] = "{$qty}x {$displayName}";
        }

        return [
            'subtotal' => $subtotal,
            'clean_items' => $cleanItems,
            'summary_parts' => $summaryParts,
        ];
    }

    public static function insertItems(PDO $pdo, int $orderId, array $cleanItems, string $tc): void
    {
        $itStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, ?, ?, ?)");
        require_once __DIR__ . '/product_catalog_matching_engine.php';
        $tId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

        foreach ($cleanItems as $ci) {
            $pIdVal = (!empty($ci['product_id']) && (int)$ci['product_id'] > 0) ? (int)$ci['product_id'] : null;
            if ($pIdVal === null || $pIdVal <= 0) {
                $match = ProductCatalogMatchingEngine::matchProduct($pdo, (string)($ci['name'] ?? ''), $tId);
                $pIdVal = $match['product_id'] ?? null;
            }
            $itStmt->execute([$orderId, $pIdVal, $ci['name'], $ci['quantity'], number_format($ci['price'], 2, '.', '')]);
        }
    }

    public static function deductStock(PDO $pdo, int $orderId, int $tenantId = 1): void
    {
        try {
            require_once __DIR__ . '/warehouse_godown_deduction_service.php';
            WarehouseGodownDeductionService::deductOrderStock($pdo, $orderId, $tenantId, 'ManualOrderEntry');
        } catch (Throwable $e) {
            error_log('[ManualOrderItemHelper::deductStock] ' . $e->getMessage());
        }
    }

    public static function insertItemsAndDeductStock(PDO $pdo, int $orderId, array $cleanItems, string $tc): void
    {
        self::insertItems($pdo, $orderId, $cleanItems, $tc);
        $tId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        self::deductStock($pdo, $orderId, $tId);
    }
}
