<?php
declare(strict_types=1);

/**
 * Affiliate Partner Query & Decoration Helper
 * Extracted from admin/api_affiliates.php (Rule 3 Modularization: < 80 lines).
 */
class AffiliateQueryHelper
{
    public static function enrichPartners(PDO $pdo, array $partners, int $activeTenantId): array
    {
        $tcC = AffiliatePartnerService::getTenantClause('', $activeTenantId);
        $storeName = 'আমাদের শপ';
        $domain = 'https://khajurabazar.store';

        if (function_exists('baby_katha_general_settings')) {
            $settings = baby_katha_general_settings($activeTenantId);
            if (!empty($settings['site_name'])) {
                $storeName = (string)$settings['site_name'];
            }
            if (!empty($settings['site_url'])) {
                $domain = rtrim((string)$settings['site_url'], '/');
            } elseif (!empty($_SERVER['HTTP_HOST'])) {
                $proto = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
                $domain = $proto . $_SERVER['HTTP_HOST'];
            }
        }

        $statsByPartner = [];
        if (!empty($partners)) {
            $partnerIds = array_map(fn($p) => (int)$p['id'], $partners);
            $inPlaceholders = implode(',', array_fill(0, count($partnerIds), '?'));
            $sql = "SELECT partner_id,
                           SUM(CASE WHEN `status` = 'pending' THEN commission_amount ELSE 0 END) AS pending_commission,
                           SUM(CASE WHEN `status` = 'approved' THEN commission_amount ELSE 0 END) AS unpaid_approved_commission
                    FROM `affiliate_commissions`
                    WHERE `partner_id` IN ({$inPlaceholders}) AND {$tcC}
                    GROUP BY `partner_id`";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($partnerIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $statsByPartner[(int)$row['partner_id']] = $row;
            }
        }

        foreach ($partners as &$p) {
            $pid = (int)$p['id'];
            $st = $statsByPartner[$pid] ?? null;
            $p['pending_commission'] = $st ? (float)$st['pending_commission'] : 0.0;
            $p['unpaid_approved_commission'] = $st ? (float)$st['unpaid_approved_commission'] : 0.0;
            $p['referral_url'] = $domain . '/?ref=' . urlencode((string)$p['referral_code']);
            $p['store_name'] = $storeName;
        }
        unset($p);

        return $partners;
    }

    public static function getCommissions(PDO $pdo, int $activeTenantId, array $payload): array
    {
        $partnerId = (int)($payload['partner_id'] ?? 0);
        $status = trim((string)($payload['status'] ?? ''));
        $limit = min(200, max(10, (int)($payload['limit'] ?? 50)));
        $tcC = AffiliatePartnerService::getTenantClause('c', $activeTenantId);

        $sql = "SELECT c.*, p.name as partner_name, p.referral_code, o.customer_name, o.customer_phone, o.status as order_status 
                FROM `affiliate_commissions` c
                JOIN `affiliate_partners` p ON c.partner_id = p.id
                LEFT JOIN `orders` o ON c.order_id = o.id
                WHERE {$tcC}";
        $params = [];

        if ($partnerId > 0) {
            $sql .= " AND c.partner_id = ?";
            $params[] = $partnerId;
        }
        if ($status !== '' && in_array($status, ['pending', 'approved', 'paid', 'void'], true)) {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY c.id DESC LIMIT {$limit}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
