<?php
declare(strict_types=1);

/**
 * ManualOrderItemHelper - Item Calculation, Stock Management & Address Formatter
 * Modular Sub-Service for ManualOrderService (<150 lines, Global Rule 3).
 */

class ManualOrderItemHelper
{
    public static function buildFullAddress(
        string $address,
        string $thana,
        string $district,
        string $size,
        string $color,
        float $shippingCharge,
        string $note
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

    public static function insertItemsAndDeductStock(PDO $pdo, int $orderId, array $cleanItems, string $tc): void
    {
        $itStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, ?, ?, ?)");
        $stockUpdate = $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");

        foreach ($cleanItems as $ci) {
            $pIdVal = (!empty($ci['product_id']) && (int)$ci['product_id'] > 0) ? (int)$ci['product_id'] : null;
            if ($pIdVal === null || $pIdVal <= 0) {
                try {
                    $fbStmt = $pdo->prepare("SELECT id FROM products WHERE {$tc} ORDER BY id ASC LIMIT 1");
                    $fbStmt->execute();
                    $pIdVal = (int)$fbStmt->fetchColumn();
                    if ($pIdVal <= 0) {
                        $pIdVal = (int)$pdo->query("SELECT id FROM products ORDER BY id ASC LIMIT 1")->fetchColumn();
                    }
                } catch (Throwable) {}
            }
            $itStmt->execute([$orderId, $pIdVal, $ci['name'], $ci['quantity'], number_format($ci['price'], 2, '.', '')]);
            if ($pIdVal > 0) {
                try {
                    $stockUpdate->execute([(int)$ci['quantity'], $pIdVal]);
                } catch (Throwable) {}
            }
        }
    }
}
