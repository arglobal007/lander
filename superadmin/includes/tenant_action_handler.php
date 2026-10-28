<?php
declare(strict_types=1);

/**
 * TenantActionHandler - Superadmin Tenant Mutations Handler
 * Modular sub-controller for superadmin/tenants.php (< 90 lines, Global Rule 3).
 */

class TenantActionHandler
{
    public static function handle(PDO $pdo, array $post): array
    {
        if (function_exists('superadmin_require_csrf')) {
            superadmin_require_csrf();
        }

        $flashMsg = '';
        $newlyCreated = null;
        $action = $post['action'] ?? '';

        if ($action === 'create_tenant') {
            try {
                $newId = TenantService::createTenant($pdo, $post);
                $newlyCreated = [
                    'id'       => $newId,
                    'name'     => trim((string)($post['name'] ?? '')),
                    'owner'    => trim((string)($post['admin_name'] ?? '')),
                    'email'    => strtolower(trim((string)($post['admin_email'] ?? ''))),
                    'password' => trim((string)($post['admin_password'] ?? '')),
                    'sub'      => trim((string)($post['subdomain'] ?? '')),
                ];
                $flashMsg = "নতুন স্টোর ও অ্যাডমিন সফলভাবে তৈরি হয়েছে! (ID: #{$newId})";
            } catch (Throwable $e) {
                $flashMsg = "ত্রুটি: " . $e->getMessage();
            }
        } elseif ($action === 'update_tenant') {
            try {
                $tId = (int)($post['tenant_id'] ?? 0);
                if ($tId > 0) {
                    TenantService::updateTenant($pdo, $tId, $post);
                    $flashMsg = "স্টোর ও ক্রেডেনশিয়াল তথ্য সফলভাবে আপডেট হয়েছে! (ID: #{$tId})";
                }
            } catch (Throwable $e) {
                $flashMsg = "ত্রুটি: " . $e->getMessage();
            }
        } elseif ($action === 'delete_tenant') {
            $tId = (int)($post['tenant_id'] ?? 0);
            if ($tId > 1) {
                try {
                    TenantService::deleteTenant($pdo, $tId);
                    $flashMsg = "স্টোর এবং এর যাবতীয় সংশ্লিষ্ট ডেটা সফলভাবে ডিলিট করা হয়েছে! (ID: #{$tId})";
                } catch (Throwable $e) {
                    $flashMsg = "ত্রুটি: " . $e->getMessage();
                }
            } else {
                $flashMsg = "মাস্টার স্টোর (#1) ডিলিট করা সম্পূর্ণ নিষিদ্ধ!";
            }
        } elseif ($action === 'toggle_status') {
            $tId = (int)($post['tenant_id'] ?? 0);
            $newStatus = ($post['status'] ?? '') === 'active' ? 'suspended' : 'active';
            if ($tId > 1) {
                TenantService::setTenantStatus($pdo, $tId, $newStatus);
                $flashMsg = "স্টোরের স্ট্যাটাস আপডেট সম্পন্ন হয়েছে!";
            }
        }

        return [
            'flash_msg' => $flashMsg,
            'newly_created' => $newlyCreated,
        ];
    }
}
