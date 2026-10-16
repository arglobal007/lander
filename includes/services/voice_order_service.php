<?php
declare(strict_types=1);

/**
 * voice_order_service.php - Multimodal Bengali Voice Note & Audio-to-Cart Engine
 * Empowers friction-free voice ordering for non-typing customers with instant audio processing.
 * Multi-Tenant Isolated & Store Session Protected.
 * 
 * Strict Line Limit: < 180 lines (FAANG Modular Rule 3)
 * @version 3.385.0
 */

require_once __DIR__ . '/voice_order_schema.php';
require_once __DIR__ . '/voice_order_reply_helper.php';

class VoiceOrderService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        VoiceOrderSchema::ensureSchema($pdo);
    }

    public static function saveVoiceNote(PDO $pdo, array $fileData, array $meta = []): array
    {
        self::ensureSchema($pdo);

        if (empty($fileData['tmp_name']) || !is_uploaded_file($fileData['tmp_name'])) {
            return ['success' => false, 'message' => 'অডিও ফাইল আপলোড সম্পন্ন হয়নি।'];
        }

        $uploadDir = dirname(__DIR__, 2) . '/storage/uploads/voice_notes';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'message' => 'স্টোরেজ ডিরেক্টরি তৈরি করা সম্ভব হয়নি।'];
        }

        $ext = pathinfo($fileData['name'] ?? '', PATHINFO_EXTENSION) ?: 'webm';
        $fileName = 'voice_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($fileData['tmp_name'], $targetPath)) {
            return ['success' => false, 'message' => 'অডিও সংরক্ষণ ব্যর্থ হয়েছে।'];
        }

        $t = self::resolveTenantId(isset($meta['tenant_id']) ? (int)$meta['tenant_id'] : null);
        $audioUrl = 'storage/uploads/voice_notes/' . $fileName;
        $transcript = trim((string)($meta['transcript'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($meta['phone'] ?? ''));
        $name = trim((string)($meta['name'] ?? 'ভয়েস গ্রাহক'));
        $address = trim((string)($meta['address'] ?? ''));
        $duration = max(1, (int)($meta['duration'] ?? 5));

        if ($phone === '' && preg_match('/01[3-9]\d{8}/', $transcript, $m)) {
            $phone = $m[0];
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO `voice_orders` 
                (`tenant_id`, `customer_name`, `customer_phone`, `audio_url`, `audio_duration`, `transcript_text`, `delivery_address`, `status`)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                $t,
                $name ?: 'ভয়েস গ্রাহক',
                $phone ?: null,
                $audioUrl,
                $duration,
                $transcript ?: 'কোনো ট্রান্সক্রিপ্ট পাওয়া যায়নি',
                $address ?: null
            ]);

            return [
                'success' => true,
                'voice_order_id' => (int)$pdo->lastInsertId(),
                'message' => 'আপনার ভয়েস মেসেজ সফলভাবে গৃহীত হয়েছে! আমাদের প্রতিনিধি শিগগিরই কল করবেন।'
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ডাটাবেজ সংরক্ষণ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function getVoiceOrders(PDO $pdo, string $status = 'all', string $search = '', int $limit = 50, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($activeTenantId);
        $tc = self::getTenantClause('', $t);

        $sql = "SELECT * FROM `voice_orders` WHERE {$tc}";
        $params = [];

        if ($status !== 'all' && in_array($status, ['pending', 'converted', 'rejected'], true)) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        if ($search !== '') {
            $sql .= " AND (`customer_name` LIKE ? OR `customer_phone` LIKE ? OR `transcript_text` LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $sql .= " ORDER BY id DESC LIMIT " . (int)$limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($orders as &$vo) {
            $rawPhone = preg_replace('/\D+/', '', (string)($vo['customer_phone'] ?? ''));
            $waPhone = (strlen($rawPhone) === 11 && str_starts_with($rawPhone, '01')) ? '88' . $rawPhone : $rawPhone;
            $pitch = self::buildWhatsAppReply($vo);
            $vo['wa_url'] = $waPhone ? "https://wa.me/{$waPhone}?text=" . rawurlencode($pitch) : '#';
            $vo['pitch_text'] = $pitch;
        }
        unset($vo);

        return $orders;
    }

    public static function updateStatus(PDO $pdo, int $id, string $status, ?int $orderId = null, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        if (!in_array($status, ['pending', 'converted', 'rejected'], true)) {
            return ['success' => false, 'message' => 'অবৈধ স্ট্যাটাস'];
        }

        $t = self::resolveTenantId($activeTenantId);
        $tc = self::getTenantClause('', $t);

        try {
            $chk = $pdo->prepare("SELECT id FROM `voice_orders` WHERE id = ? AND {$tc} LIMIT 1");
            $chk->execute([$id]);
            if (!$chk->fetchColumn()) {
                return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস বা ভয়েস অর্ডার পাওয়া যায়নি।'];
            }

            $stmt = $pdo->prepare("UPDATE `voice_orders` SET `status` = ?, `order_id` = ? WHERE `id` = ? AND {$tc}");
            $stmt->execute([$status, $orderId, $id]);
            return ['success' => true, 'message' => 'ভয়েস অর্ডার স্ট্যাটাস আপডেট হয়েছে।'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function getMetrics(PDO $pdo, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($activeTenantId);
        $tc = self::getTenantClause('', $t);

        $total = (int)$pdo->query("SELECT COUNT(*) FROM `voice_orders` WHERE {$tc}")->fetchColumn();
        $pending = (int)$pdo->query("SELECT COUNT(*) FROM `voice_orders` WHERE status = 'pending' AND {$tc}")->fetchColumn();
        $converted = (int)$pdo->query("SELECT COUNT(*) FROM `voice_orders` WHERE status = 'converted' AND {$tc}")->fetchColumn();
        $rate = $total > 0 ? round(($converted / $total) * 100, 1) : 0.0;

        return [
            'total_voice_orders' => $total,
            'pending_reviews'    => $pending,
            'converted_orders'   => $converted,
            'conversion_rate'    => $rate,
        ];
    }

    public static function buildWhatsAppReply(array $vo): string
    {
        return VoiceOrderReplyHelper::buildWhatsAppReply($vo);
    }
}
