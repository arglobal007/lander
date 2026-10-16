<?php
declare(strict_types=1);

/**
 * Courier Remittance Claim Note Generator
 * Generates structured Bengali discrepancy claims for WhatsApp / email to Steadfast/Pathao.
 * FAANG Modular Rule 3 Compliant (< 40 lines).
 *
 * @version 2.0.0
 */
class CourierRemittanceClaimHelper
{
    public static function generateDiscrepancyClaimNote(array $remit, ?int $tenantId = null): string
    {
        [$courier, $inv, $date, $bank] = [ucfirst((string)($remit['courier_name'] ?? 'Steadfast')), (string)($remit['remittance_number'] ?? 'N/A'), (string)($remit['disbursement_date'] ?? date('Y-m-d')), (string)($remit['bank_account'] ?? 'Bank Account')];
        [$gross, $expCod, $net, $diff] = [number_format((float)($remit['gross_cod_collected'] ?? 0), 2), number_format((float)($remit['system_expected_cod'] ?? 0), 2), number_format((float)($remit['net_bank_disbursed'] ?? 0), 2), number_format((float)($remit['discrepancy_amount'] ?? 0), 2)];

        $shop = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $tid = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $settings = baby_katha_general_settings($tid);
            $shop = !empty($settings['site_name']) ? (string)$settings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar');
        }

        $expLine = ((float)($remit['system_expected_cod'] ?? 0) > 0) ? "• আমাদের সিস্টেমে সংগৃহীত হওয়ার কথা: ৳{$expCod}\n" : "";
        return "🚨 *কুরিয়ার পেআউট স্টেটমেন্টে অমিল ও অডিট ক্লেইম*\n"
            . "বরাবর, {$courier} একাউন্টস / বিলিং ডেস্ক,\n\n"
            . "আপনাদের ইনভয়েস/ব্যাচ *#{$inv}* (তারিখ: {$date}) এর বিপরীতে ব্যাংকে জমাকৃত টাকায় গরমিল পরিলক্ষিত হয়েছে:\n\n"
            . "• ব্যাংক অ্যাকাউন্ট: {$bank}\n• সংগৃহীত COD (আপনার হিসাব): ৳{$gross}\n"
            . $expLine . "• নিট ব্যাংক ডিপোজিট: ৳{$net}\n• মোট গরমিল / অমিল: *৳{$diff}*\n\n"
            . "অনুগ্রহ করে কনসাইনমেন্ট-ওয়ারি বিলের ব্রেকডাউন চেক করে অতিরিক্ত কর্তনকৃত টাকা অবিলম্বে রিফান্ড বা এডজাস্ট করুন।\n"
            . "ধন্যবাদান্তে,\n{$shop} একাউন্টস টিম";
    }
}
