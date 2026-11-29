<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Tenant Workspace Context Helper
 * Determines active workspace identity, branch badge, role tier & branding.
 * Strictly < 100 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

if (!function_exists('baby_katha_get_workspace_context')) {
    function baby_katha_get_workspace_context(?array $adminUser = null, ?PDO $pdo = null): array
    {
        $user = $adminUser ?? (function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : []);
        $role = strtolower(trim((string)($user['role'] ?? '')));
        $isPartner = !empty($user['is_partner']) || $role === 'partner_admin';
        $isEmployee = !empty($user['is_employee']) || $role === 'employee' || in_array($role, ['order_manager', 'caller', 'staff'], true);

        $branchId = (int)($user['branch_id'] ?? 0);
        $pathaoStoreId = (int)($user['pathao_store_id'] ?? 0);
        $branchName = '';

        if ($branchId > 0) {
            try {
                $db = $pdo ?? (function_exists('baby_katha_db') ? baby_katha_db() : null);
                if ($db instanceof PDO) {
                    $stmt = $db->prepare("SELECT branch_name, branch_code, pathao_store_id FROM business_branches WHERE id = ? LIMIT 1");
                    $stmt->execute([$branchId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row && !empty($row['branch_name'])) {
                        $branchName = (string)$row['branch_name'];
                        if (!$pathaoStoreId && !empty($row['pathao_store_id'])) {
                            $pathaoStoreId = (int)$row['pathao_store_id'];
                        }
                    }
                }
            } catch (Throwable) {}
        }

        $userName = trim((string)($user['name'] ?? 'Admin'));

        if ($isPartner) {
            $tier = 'partner';
            $tierBadge = 'ব্রাঞ্চ ম্যানেজার (৫০% শেয়ার)';
            $tierIcon = 'fa-briefcase';
            $isLimon = $branchId === 72 || stripos($userName, 'Limon') !== false;
            $primaryName = $branchName !== '' ? $branchName : ($isLimon ? 'Shadipur Branch' : 'কোঠুরাকান্দি ব্রাঞ্চ');
            $subTitle = 'ম্যানেজার: ' . $userName;
            $themeColor = 'indigo';
        } elseif ($isEmployee && !$isPartner) {
            $tier = 'employee';
            $tierBadge = 'এমপ্লয়ি ওয়ার্কস্পেস';
            $tierIcon = 'fa-briefcase';
            $primaryName = $branchName !== '' ? $branchName : 'ব্রাঞ্চ ওয়ার্কস্পেস';
            $subTitle = 'কর্মী: ' . $userName;
            $themeColor = 'sky';
        } else {
            $curTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : null;
            $curTenantId = (int)($curTenant['id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));
            $curTenantName = !empty($curTenant['name']) ? (string)$curTenant['name'] : 'Store';

            if ($curTenantId > 1) {
                $tier = 'store_owner';
                $tierBadge = 'বিজনেস ওনার';
                $tierIcon = 'fa-store';
                $primaryName = $curTenantName;
                $subTitle = 'ওনার: ' . $userName;
                $themeColor = 'orange';
            } else {
                $tier = 'owner';
                $tierBadge = 'সুপার অ্যাডমিন';
                $tierIcon = 'fa-crown';
                $primaryName = 'সেন্ট্রাল প্ল্যাটফর্ম (HQ)';
                $subTitle = 'সাস প্ল্যাটফর্ম ও কেন্দ্রীয় কমান্ড';
                $themeColor = 'amber';
            }
        }

        return [
            'tier'            => $tier,
            'is_partner'      => $isPartner,
            'is_employee'     => $isEmployee,
            'tier_badge'      => $tierBadge,
            'tier_icon'       => $tierIcon,
            'primary_name'    => $primaryName,
            'sub_title'       => $subTitle,
            'branch_id'       => $branchId,
            'branch_name'     => $branchName,
            'pathao_store_id' => $pathaoStoreId,
            'theme_color'     => $themeColor,
        ];
    }
}
