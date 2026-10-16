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

        foreach ($partners as &$p) {
            $pid = (int)$p['id'];
            $pendingStmt = $pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM `affiliate_commissions` WHERE `partner_id` = ? AND `status` = 'pending' AND {$tcC}");
            $pendingStmt->execute([$pid]);
            $p['pending_commission'] = (float)$pendingStmt->fetchColumn();

            $approvedStmt = $pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM `affiliate_commissions` WHERE `partner_id` = ? AND `status` = 'approved' AND {$tcC}");
            $approvedStmt->execute([$pid]);
            $p['unpaid_approved_commission'] = (float)$approvedStmt->fetchColumn();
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
