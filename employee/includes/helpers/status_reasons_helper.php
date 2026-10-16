<?php
declare(strict_types=1);

/**
 * Employee Status & Cancellation/Hold Reasons Helper
 * Matches Misty Rani Shop operational workflows.
 */

class EmployeeStatusReasons
{
    public const HOLD_REASONS = [
        'কল ধরছে না',
        'নম্বর বন্ধ',
        'পরে কল করতে বলেছে',
        'ঠিকানা অসম্পূর্ণ',
        'এখন টাকা নেই',
        'অন্যান্য',
    ];

    public const CANCEL_REASONS = [
        'কাস্টমার নিতে চাচ্ছেন না',
        'দাম বেশি মনে করছেন',
        'ডেলিভারি চার্জ বেশি মনে করছেন',
        'ডুপ্লিকেট অর্ডার',
        'ভুল করে অর্ডার দিয়েছেন',
        'কল রিসিভ করে বাতিল করতে বলেছেন',
        'অন্য জায়গা থেকে কিনে ফেলেছেন',
        'এখন টাকা নেই / পরে নেবেন',
        'অন্যান্য',
    ];

    public static function getReasons(string $status): array
    {
        $st = strtolower($status);
        if ($st === 'on_hold' || $st === 'hold') {
            return self::HOLD_REASONS;
        }
        if ($st === 'canceled' || $st === 'cancelled') {
            return self::CANCEL_REASONS;
        }
        return [];
    }
}
