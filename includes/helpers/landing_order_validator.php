<?php
declare(strict_types=1);

/**
 * Landing Order Validator
 * Handles input sanitization, anti-fraud checks, and checkout validation.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.424.0
 */
class LandingOrderValidator
{
    /**
     * Validate and sanitize checkout input.
     *
     * @return array{
     *     oldInput: array,
     *     errors: array,
     *     selectedPackageId: int,
     *     selectedSizeLabel: string,
     *     phoneDigits: string,
     *     clientIp: string,
     *     deviceFp: ?string
     * }
     */
    public static function validate(PDO $pdo, array $deliveryOptions, array $productsById, array $productSizeOptionsMap): array
    {
        $oldInput = [
            'full_name' => baby_katha_array_string($_POST, 'full_name'),
            'phone' => baby_katha_array_string($_POST, 'phone'),
            'address' => baby_katha_array_string($_POST, 'address'),
            'shipping_option' => baby_katha_array_string($_POST, 'shipping_option'),
            'note' => baby_katha_array_string($_POST, 'note'),
            'source_filename' => basename(baby_katha_array_string($_POST, 'source_filename')),
            'package' => baby_katha_array_string($_POST, 'package'),
            'size' => baby_katha_array_string($_POST, 'size') !== '' ? baby_katha_array_string($_POST, 'size') : baby_katha_array_string($_POST, 'size_summary'),
        ];
        $selectedPackageId = (int)$oldInput['package'];
        $selectedSizeLabel = '';
        $errors = [];

        if (empty($oldInput['full_name'])) $errors['full_name'] = 'অনুগ্রহ করে আপনার পূর্ণ নাম লিখুন।';
        $addressVal = trim((string)($oldInput['address'] ?? ''));
        if ($addressVal === '') {
            $errors['address'] = 'ডেলিভারি ঠিকানা লিখুন।';
        } elseif (mb_strlen($addressVal, 'UTF-8') < 10) {
            $errors['address'] = 'অনুগ্রহ করে পূর্ণ ঠিকানা লিখুন (যেমন: বাড়ি/গ্রাম, রোড/ওয়ার্ড, থানা ও জেলা - কমপক্ষে ১০ অক্ষর)।';
        }

        if (!array_key_exists($oldInput['shipping_option'], $deliveryOptions)) $errors['shipping'] = 'অনুগ্রহ করে একটি বৈধ ডেলিভারি অপশন নির্বাচন করুন।';
        if ($selectedPackageId <= 0 || !isset($productsById[$selectedPackageId])) $errors['package'] = 'অনুগ্রহ করে একটি প্যাকেজ নির্বাচন করুন।';

        $availableSizes = $productSizeOptionsMap[$selectedPackageId] ?? [];
        if (!empty($availableSizes)) {
            $allowedSizeValues = array_column($availableSizes, 'value');
            if ($oldInput['size'] === '' || !in_array($oldInput['size'], $allowedSizeValues, true)) {
                $errors['size'] = 'অনুগ্রহ করে একটি সাইজ নির্বাচন করুন।';
            } else {
                foreach ($availableSizes as $sz) {
                    if ($sz['value'] === $oldInput['size']) {
                        $selectedSizeLabel = $sz['label'];
                        break;
                    }
                }
            }
        } else {
            $oldInput['size'] = '';
        }

        $phoneDigits = preg_replace('/\D+/', '', $oldInput['phone']);
        if (strlen($phoneDigits) === 13 && str_starts_with($phoneDigits, '8801')) {
            $phoneDigits = substr($phoneDigits, 2);
        }
        if (!preg_match('/^01[3-9]\d{8}$/', $phoneDigits)) {
            $errors['phone'] = 'অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।';
        }

        // KhajuraBazar Shield Armor — Anti-Fraud & Bot Trap Verification
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $deviceFp = null;
        $antiFraudFile = __DIR__ . '/../services/anti_fraud_service.php';
        if (file_exists($antiFraudFile) && count($errors) === 0) {
            require_once $antiFraudFile;
            if (class_exists('AntiFraudService')) {
                $submittedDeviceFp = baby_katha_array_string($_POST, 'device_fingerprint');
                $fraudCheck = AntiFraudService::evaluate($pdo, $phoneDigits, $submittedDeviceFp ?: null);
                if (!$fraudCheck['allowed']) {
                    $errors['general'] = $fraudCheck['message'] ?? 'অর্ডার সাময়িকভাবে স্থগিত রাখা হয়েছে।';
                } else {
                    $clientIp = AntiFraudService::getClientIp();
                    $deviceFp = AntiFraudService::getDeviceFingerprint($submittedDeviceFp ?: null);
                }
            }
        }

        return [
            'oldInput' => $oldInput,
            'errors' => $errors,
            'selectedPackageId' => $selectedPackageId,
            'selectedSizeLabel' => $selectedSizeLabel,
            'phoneDigits' => $phoneDigits,
            'clientIp' => $clientIp,
            'deviceFp' => $deviceFp,
        ];
    }
}
