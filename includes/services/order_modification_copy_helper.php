<?php
declare(strict_types=1);

/**
 * Order Modification Copy Generator & Schema Helper
 * Modular component extracted from includes/services/order_modification_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class OrderModificationCopyHelper
{
    public static function ensureSchema(PDO $pdo): void
    {
        if ($pdo->inTransaction()) return;
        static $checked = false;
        if ($checked) return;
        $checked = true;

        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `order_items` LIKE 'product_name'");
            if (!$stmt || !$stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec("ALTER TABLE `order_items` ADD COLUMN `product_name` VARCHAR(255) NULL AFTER `product_id`");
            }
            $stmt = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'discount_amount'");
            if (!$stmt || !$stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `total_amount`");
            }
            $pdo->exec("CREATE TABLE IF NOT EXISTS `order_notes` (`id` INT AUTO_INCREMENT PRIMARY KEY, `order_id` INT, `admin_id` INT NULL, `note` TEXT, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        } catch (Throwable $e) {}
    }

    public static function buildMessengerCopy(array $order, array $items, float $shipping, float $discount, float $total, string $note = ''): string
    {
        $num = (string)($order['order_number'] ?? '');
        $name = (string)($order['customer_name'] ?? '');
        $phone = preg_replace('/^880?/', '0', (string)($order['customer_phone'] ?? ''));
        $addr = trim((string)($order['shipping_address'] ?? ''));

        $lines = ["📦 অর্ডার নং: #{$num}", "👤 গ্রাহকের নাম: {$name}", "📞 মোবাইল: {$phone}", "📍 ঠিকানা: {$addr}", "🛒 পণ্য তালিকা:"];
        foreach ($items as $it) {
            $pName = (string)($it['name'] ?? 'Product');
            $qty = (int)($it['quantity'] ?? 1);
            $pr = (float)($it['price'] ?? 0);
            $lines[] = "  • {$pName} × {$qty} = ৳" . number_format($pr * $qty, 0);
        }
        $lines[] = "🚚 ডেলিভারি চার্জ: " . ($shipping <= 0 ? 'ফ্রি (৳০)' : "৳" . number_format($shipping, 0));
        if ($discount > 0) $lines[] = "🎁 ডিসকাউন্ট: -৳" . number_format($discount, 0);
        $lines[] = "💰 সর্বমোট প্রদেয় COD: ৳" . number_format($total, 0);
        if ($note !== '') $lines[] = "📝 নোট: {$note}";
        return implode("
", $lines);
    }

    public static function buildCourierCopy(string $name, string $phone, string $addr, array $items, float $total, string $note = '', string $size = '', string $color = ''): string
    {
        $cleanName = preg_replace('/^(?:নাম|গ্রাহকের নাম|গ্রাহক|কাস্টমার|Name)\s*[-:：ঃ=]?\s*/iu', '', trim($name));
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($cleanPhone, '880') || str_starts_with($cleanPhone, '88')) $cleanPhone = substr($cleanPhone, 2);
        if (!str_starts_with($cleanPhone, '0')) $cleanPhone = '0' . $cleanPhone;

        $cleanAddr = preg_replace('/^(?:ঠিকানা|এড্রেস|Address)\s*[-:：ঃ=]?\s*/iu', '', trim($addr));

        $pLines = [];
        foreach ($items as $it) {
            $pn = preg_replace('/(?:-\s*)?https?:\/\/[^\s\]\)\>]+/iu', '', (string)($it['name'] ?? 'Product'));
            $q = (int)($it['quantity'] ?? 1);
            $line = trim($pn) . " × {$q}";
            if ($size !== '' && !preg_match('/^https?:\/\//i', $size)) $line .= " [সাইজ: {$size}]";
            if ($color !== '' && !preg_match('/^https?:\/\//i', $color)) $line .= " [কালার: {$color}]";
            $pLines[] = $line;
        }
        $parts = [$cleanName, $cleanPhone, $cleanAddr, implode("\n", $pLines), "COD: ৳" . number_format($total, 0)];
        if ($note !== '') {
            $cleanNote = preg_replace('/(?:কর্মী|পেজ|স্টোর|Employee|Store|Landing Page)\s*:\s*[^|]+(?:\|\s*)?/iu', '', $note);
            $cleanNote = trim($cleanNote, " |-\t\n\r");
            if ($cleanNote !== '') $parts[] = "নোট: {$cleanNote}";
        }
        return implode("\n", array_filter($parts, static fn($v) => trim((string)$v) !== ''));
    }
}
