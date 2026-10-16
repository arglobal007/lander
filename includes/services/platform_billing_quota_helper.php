<?php
declare(strict_types=1);

/**
 * Platform Billing Quota & Tenant Guard Helper
 * Handles tenant lock guard, overdue grace periods, invoice records, and billing history.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 * 
 * @version 2.0.0
 */
class PlatformBillingQuotaHelper
{
    public static function checkTenantGuard(PDO $pdo, int $tenantId): array
    {
        if ($tenantId <= 1) return ['status' => 'active', 'locked' => false];
        PlatformBillingService::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("SELECT status, billing_status, monthly_fee, billing_due_date FROM `tenants` WHERE `id` = ?");
            $stmt->execute([$tenantId]);
            $t = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$t) return ['status' => 'active', 'locked' => false];

            $status = $t['billing_status'] ?? 'paid';
            $mainStatus = $t['status'] ?? 'active';
            $dueDate = $t['billing_due_date'] ?? null;
            $fee = (float)($t['monthly_fee'] ?? 2000.0);

            if ($mainStatus === 'suspended' || $status === 'suspended') {
                return [
                    'status'    => 'suspended', 'locked' => true, 'fee' => $fee, 'due_date' => $dueDate,
                    'message'   => 'আপনার মাসিক প্ল্যাটফর্ম সাবস্ক্রিপশন মেয়াদোত্তীর্ণ হওয়ায় ড্যাশবোর্ড সাময়িকভাবে স্থগিত রাখা হয়েছে।',
                ];
            }

            if ($dueDate !== null) {
                $today = new DateTimeImmutable('today');
                $due = new DateTimeImmutable($dueDate);
                $diff = (int)$today->diff($due)->format('%r%a');

                if ($diff < 0) {
                    return [
                        'status' => 'overdue', 'locked' => false, 'days_over' => abs($diff),
                        'fee' => $fee, 'due_date' => $dueDate,
                        'message' => "আপনার সাবস্ক্রিপশন বিল ({$dueDate}) পরিশোধের সময় পার হয়ে গেছে। অনুগ্রহ করে দ্রুত বিল পরিশোধ করুন।",
                    ];
                } elseif ($diff <= 3) {
                    return [
                        'status' => 'due_soon', 'locked' => false, 'days_left' => $diff,
                        'fee' => $fee, 'due_date' => $dueDate,
                        'message' => "আপনার মাসিক সাবস্ক্রিপশন বিল আগামী {$diff} দিনের মধ্যে পরিশোধের অনুরোধ করা হচ্ছে।",
                    ];
                }
            }
            return ['status' => 'active', 'locked' => false];
        } catch (Throwable $e) {
            return ['status' => 'active', 'locked' => false];
        }
    }

    public static function getInvoiceData(PDO $pdo, int $historyId, ?int $scopedTenantId = null): ?array
    {
        PlatformBillingService::ensureSchema($pdo);
        try {
            $sql = "SELECT h.*, t.name as store_name, t.company_name, COALESCE(t.custom_domain, t.subdomain) as domain, 
                           t.phone, t.admin_email as email, h.notes as payment_notes
                    FROM `tenant_billing_history` h JOIN `tenants` t ON t.id = h.tenant_id WHERE h.id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$historyId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return null;
            if ($scopedTenantId !== null && $scopedTenantId > 1 && (int)$row['tenant_id'] !== $scopedTenantId) {
                return null;
            }
            return $row;
        } catch (Throwable $e) {
            error_log('[PlatformBillingQuotaHelper::getInvoiceData] ' . $e->getMessage());
            return null;
        }
    }

    public static function getTenantHistory(PDO $pdo, int $tenantId): array
    {
        PlatformBillingService::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("SELECT * FROM `tenant_billing_history` WHERE `tenant_id` = ? ORDER BY `paid_at` DESC LIMIT 50");
            $stmt->execute([$tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
