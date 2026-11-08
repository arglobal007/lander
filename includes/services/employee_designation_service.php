<?php
declare(strict_types=1);

/**
 * Employee Designation & Branch Manager Role Resolver Service
 * Dynamically determines employee role title, branch manager designation, and dashboard scope.
 * FAANG Modular Architecture - Strictly < 100 lines (Rule 3 Compliant).
 *
 * @version 1.0.1 (SemVer 2.0.0)
 */

class EmployeeDesignationService
{
    /**
     * Resolves official designation string (e.g. 'কোটুরাকান্দি ব্রাঞ্চ ম্যানেজার', 'শাদিপুর ব্রাঞ্চ ম্যানেজার', 'অর্ডার ম্যানেজার')
     *
     * @param array $emp
     * @param PDO|null $pdo
     * @return string
     */
    public static function resolveDesignation(array $emp, ?PDO $pdo = null): string
    {
        $isPartner = !empty($emp['is_partner']) && (int)$emp['is_partner'] === 1;
        $roleKey = strtolower(trim((string)($emp['role_key'] ?? '')));
        $isBM = $isPartner || $roleKey === 'partner_admin';

        if ($isBM) {
            $district = trim((string)($emp['district_name'] ?? ''));
            $branch = trim((string)($emp['branch_name'] ?? ''));
            $branchId = (int)($emp['branch_id'] ?? 0);

            if ($district === '' && $branch === '' && $branchId > 0) {
                if ($pdo === null && function_exists('baby_katha_db')) {
                    try { $pdo = baby_katha_db(); } catch (Throwable $_) {}
                }
                if ($pdo !== null) {
                    try {
                        $bStmt = $pdo->prepare("SELECT branch_name, district_name FROM business_branches WHERE id = ? LIMIT 1");
                        $bStmt->execute([$branchId]);
                        $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
                        if ($bRow) {
                            $district = trim((string)($bRow['district_name'] ?? ''));
                            $branch = trim((string)($bRow['branch_name'] ?? ''));
                        }
                    } catch (Throwable $_) {}
                }
            }

            $branchClean = trim(str_ireplace([' ব্রাঞ্চ', ' Branch'], '', $branch));
            $districtClean = trim(str_ireplace([' ব্রাঞ্চ', ' Branch'], '', $district));
            $prefix = ($branchClean !== '') ? $branchClean : $districtClean;
            return $prefix !== '' ? ($prefix . ' ব্রাঞ্চ ম্যানেজার') : 'ব্রাঞ্চ ম্যানেজার';
        }

        if ($roleKey === 'owner' || (int)($emp['role_id'] ?? 0) === 99) {
            return 'Business Owner (মালিক)';
        }

        if ($roleKey === 'order_manager' || (int)($emp['role_id'] ?? 0) === 1) {
            return 'অর্ডার ম্যানেজার';
        }

        return !empty($emp['role_name']) ? (string)$emp['role_name'] : 'অর্ডার ম্যানেজার';
    }
}

if (!function_exists('baby_katha_resolve_employee_designation')) {
    function baby_katha_resolve_employee_designation(array $emp, ?PDO $pdo = null): string
    {
        return EmployeeDesignationService::resolveDesignation($emp, $pdo);
    }
}
