<?php
declare(strict_types=1);

/**
 * AffiliatePartnerService - Influencer, Affiliate & Referral Partner Tracking Engine
 * Manages partner profiles, referral codes, commission calculations, and payout ledger.
 * 
 * @version 2.0.1 (SemVer 2.0.0)
 * Line limit: strictly < 225 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/affiliate_ledger_service.php';

class AffiliatePartnerService
{
    public static function ensureSchema(PDO $pdo): void
    {
        AffiliateLedgerService::ensureSchema($pdo);
    }

    public static function resolveTenantId(?int $explicitTenantId = null): int
    {
        if ($explicitTenantId !== null && $explicitTenantId > 0) return $explicitTenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function getPartners(PDO $pdo, string $search = '', ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('', $tid);
        $sql = "SELECT * FROM `affiliate_partners` WHERE {$tcP}";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (`name` LIKE ? OR `referral_code` LIKE ? OR `phone` LIKE ? OR `channel_name` LIKE ?)";
            $params = ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"];
        }
        $sql .= " ORDER BY `id` DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function savePartner(PDO $pdo, array $data, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string)($data['referral_code'] ?? '')));
        $channel = trim((string)($data['channel_name'] ?? ''));
        $type = in_array($data['commission_type'] ?? '', ['flat', 'percentage'], true) ? $data['commission_type'] : 'flat';
        $rate = max(0.0, (float)($data['commission_rate'] ?? 50.0));
        $payChannel = trim((string)($data['payout_channel'] ?? 'bkash'));
        $payAccount = trim((string)($data['payout_account'] ?? ''));
        $status = in_array($data['status'] ?? '', ['active', 'paused'], true) ? $data['status'] : 'active';

        if ($name === '' || $phone === '' || $code === '') {
            return ['success' => false, 'message' => 'নাম, ফোন এবং রেফারেল কোড আবশ্যক।'];
        }

        $tcP = self::getTenantClause('', $tid);
        if ($id > 0) {
            $chk = $pdo->prepare("SELECT id FROM `affiliate_partners` WHERE `id` = ? AND {$tcP} LIMIT 1");
            $chk->execute([$id]);
            if (!$chk->fetchColumn()) return ['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি বা অন্য স্টোরের অধিকারভুক্ত।'];

            $dup = $pdo->prepare("SELECT id FROM `affiliate_partners` WHERE `referral_code` = ? AND `id` != ? AND {$tcP} LIMIT 1");
            $dup->execute([$code, $id]);
            if ($dup->fetchColumn()) return ['success' => false, 'message' => 'এই রেফারেল কোডটি ইতিমধ্যে ব্যবহৃত হচ্ছে। অন্য কোড দিন।'];

            $res = $pdo->prepare("UPDATE `affiliate_partners` SET `name` = ?, `phone` = ?, `channel_name` = ?, `referral_code` = ?, `commission_type` = ?, `commission_rate` = ?, `payout_channel` = ?, `payout_account` = ?, `status` = ? WHERE `id` = ? AND {$tcP}")->execute([$name, $phone, $channel, $code, $type, $rate, $payChannel, $payAccount, $status, $id]);
            return ['success' => $res, 'id' => $id, 'message' => 'পার্টনার তথ্য আপডেট হয়েছে!'];
        }

        $dup = $pdo->prepare("SELECT id FROM `affiliate_partners` WHERE `referral_code` = ? AND {$tcP} LIMIT 1");
        $dup->execute([$code]);
        if ($dup->fetchColumn()) return ['success' => false, 'message' => 'এই রেফারেল কোডটি ইতিমধ্যে ব্যবহৃত হচ্ছে। অন্য কোড দিন।'];

        $res = $pdo->prepare("INSERT INTO `affiliate_partners` (`tenant_id`, `name`, `phone`, `channel_name`, `referral_code`, `commission_type`, `commission_rate`, `payout_channel`, `payout_account`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")->execute([$tid, $name, $phone, $channel, $code, $type, $rate, $payChannel, $payAccount, $status]);
        return ['success' => $res, 'id' => (int)$pdo->lastInsertId(), 'message' => 'নতুন ইনফ্লুয়েন্সার সফলভাবে যোগ হয়েছে!'];
    }

    public static function recordOrderAffiliation(PDO $pdo, int $orderId, string $refCode, float $totalAmount, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $cleanCode = strtoupper(trim($refCode));
        if ($cleanCode === '' || $orderId <= 0) return false;

        $tid = $tenantId !== null && $tenantId > 0 ? $tenantId : 0;
        if ($tid === 0) {
            $ordStmt = $pdo->prepare("SELECT tenant_id FROM `orders` WHERE `id` = ? LIMIT 1");
            $ordStmt->execute([$orderId]);
            $t = $ordStmt->fetchColumn();
            $tid = ($t !== false && $t !== null && (int)$t > 0) ? (int)$t : self::resolveTenantId();
        }

        $tcP = self::getTenantClause('', $tid);
        $stmt = $pdo->prepare("SELECT * FROM `affiliate_partners` WHERE `referral_code` = ? AND `status` = 'active' AND {$tcP} LIMIT 1");
        $stmt->execute([$cleanCode]);
        $partner = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$partner) return false;

        $tcO = self::getTenantClause('', $tid);
        $partnerId = (int)$partner['id'];
        $comm = ($partner['commission_type'] === 'percentage') ? ($totalAmount * ((float)$partner['commission_rate'] / 100.0)) : (float)$partner['commission_rate'];

        $up = $pdo->prepare("UPDATE `orders` SET `affiliate_id` = ?, `affiliate_code` = ? WHERE `id` = ? AND {$tcO}");
        $up->execute([$partnerId, $cleanCode, $orderId]);
        if ($up->rowCount() === 0) return false;

        $ordStmt = $pdo->prepare("SELECT `order_number` FROM `orders` WHERE `id` = ? LIMIT 1");
        $ordStmt->execute([$orderId]);
        $orderNumber = (string)$ordStmt->fetchColumn() ?: (string)$orderId;

        $pdo->prepare("INSERT INTO `affiliate_commissions` (`tenant_id`, `partner_id`, `order_id`, `order_number`, `order_total`, `commission_amount`, `status`) VALUES (?, ?, ?, ?, ?, ?, 'pending')")->execute([$tid, $partnerId, $orderId, $orderNumber, $totalAmount, $comm]);
        $pdo->prepare("UPDATE `affiliate_partners` SET `total_orders` = `total_orders` + 1 WHERE `id` = ? AND {$tcP}")->execute([$partnerId]);
        return true;
    }

    public static function syncOrderStatusCommissions(PDO $pdo, int $orderId, string $newStatus, ?int $tenantId = null): void
    {
        self::ensureSchema($pdo);
        if ($orderId <= 0) return;
        $norm = strtolower(trim($newStatus));
        $newCommStatus = match (true) {
            in_array($norm, ['delivered', 'complete', 'completed'], true) => 'approved',
            in_array($norm, ['canceled', 'cancelled', 'returned'], true) => 'void',
            default => null,
        };
        if (!$newCommStatus) return;

        $tid = $tenantId !== null && $tenantId > 0 ? $tenantId : 0;
        if ($tid === 0) {
            $commStmt = $pdo->prepare("SELECT tenant_id FROM `affiliate_commissions` WHERE `order_id` = ? LIMIT 1");
            $commStmt->execute([$orderId]);
            $t = $commStmt->fetchColumn();
            $tid = ($t !== false && $t !== null && (int)$t > 0) ? (int)$t : self::resolveTenantId();
        }

        $tcC = self::getTenantClause('', $tid);
        $stmt = $pdo->prepare("SELECT `id`, `partner_id`, `commission_amount`, `status` FROM `affiliate_commissions` WHERE `order_id` = ? AND {$tcC} LIMIT 1");
        $stmt->execute([$orderId]);
        $comm = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$comm || $comm['status'] === 'paid') return;

        $pdo->prepare("UPDATE `affiliate_commissions` SET `status` = ? WHERE `id` = ? AND {$tcC}")->execute([$newCommStatus, (int)$comm['id']]);

        $partnerId = (int)$comm['partner_id'];
        $amt = (float)$comm['commission_amount'];
        $tcP = self::getTenantClause('', $tid);

        if ($newCommStatus === 'approved' && $comm['status'] !== 'approved') {
            $pdo->prepare("UPDATE `affiliate_partners` SET `total_delivered_orders` = `total_delivered_orders` + 1, `total_commission_earned` = `total_commission_earned` + ? WHERE `id` = ? AND {$tcP}")->execute([$amt, $partnerId]);
        } elseif ($newCommStatus === 'void' && $comm['status'] === 'approved') {
            $pdo->prepare("UPDATE `affiliate_partners` SET `total_delivered_orders` = GREATEST(0, `total_delivered_orders` - 1), `total_commission_earned` = GREATEST(0, `total_commission_earned` - ?) WHERE `id` = ? AND {$tcP}")->execute([$amt, $partnerId]);
        }
    }

    public static function recordPayout(PDO $pdo, int $partnerId, float $amount, string $trxId, string $method, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        if ($partnerId <= 0 || $amount <= 0 || $trxId === '') return false;
        $tid = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('', $tid);
        $tcC = self::getTenantClause('', $tid);
        return AffiliateLedgerService::recordPayout($pdo, $partnerId, $amount, $trxId, $tcP, $tcC);
    }

    public static function getMetrics(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('', $tid);
        $tcC = self::getTenantClause('', $tid);
        return AffiliateLedgerService::getMetrics($pdo, $tcP, $tcC);
    }
}
