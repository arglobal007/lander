<?php
declare(strict_types=1);

/**
 * Admin Role & Owner Access Guard Service
 * Enforces strict controller-level access control for store owners vs partners/employees.
 * FAANG Modular Architecture (Strictly Rule 3 Compliant: < 80 lines).
 *
 * @version 1.0.0
 */

if (!function_exists('baby_katha_is_owner')) {
    /**
     * Determine if current user is full Master Super Admin or Store Owner (not partner/staff).
     */
    function baby_katha_is_owner(): bool
    {
        $admin = function_exists('baby_katha_current_admin') ? (baby_katha_current_admin() ?? []) : [];
        if (empty($admin['id'])) {
            return false;
        }

        $role = strtolower(trim((string)($admin['role'] ?? '')));
        $isPartner = !empty($admin['is_partner']) || $role === 'partner_admin';
        $isEmployee = !empty($admin['is_employee']);
        $isImpersonating = !empty($_SESSION['admin_impersonating']);

        if ($isPartner || $isEmployee || $isImpersonating) {
            return false;
        }

        return in_array($role, ['super_admin', 'owner', 'admin'], true);
    }
}

if (!function_exists('baby_katha_require_owner')) {
    /**
     * Enforce that the requesting user must be the Store Owner / Super Admin.
     * Blocks partners and employees with an informative redirect to index.php.
     */
    function baby_katha_require_owner(string $redirect = 'index.php'): void
    {
        if (function_exists('baby_katha_require_admin')) {
            baby_katha_require_admin();
        }

        if (!baby_katha_is_owner()) {
            if (function_exists('baby_katha_request_is_ajax') && baby_katha_request_is_ajax()) {
                if (function_exists('baby_katha_json_response')) {
                    baby_katha_json_response([
                        'success' => false,
                        'message' => 'এই অ্যাকশনটিতে শুধুমাত্র স্টোর ওনার/সুপার অ্যাডমিনের অনুমতি রয়েছে।'
                    ], 403);
                }
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Unauthorized access.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            if (function_exists('baby_katha_set_flash')) {
                baby_katha_set_flash('error', 'এই পেজটিতে শুধুমাত্র স্টোর ওনার/সুপার অ্যাডমিনের অ্যাক্সেস রয়েছে।');
            }

            header('Location: ' . $redirect);
            exit;
        }
    }
}
