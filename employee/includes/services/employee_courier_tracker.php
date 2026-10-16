<?php
declare(strict_types=1);

/**
 * Employee Courier Live Tracking Sub-Service
 * Modular sub-service extracted from employee_courier_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class EmployeeCourierTracker
{
    public static function resolveLiveCourierStatus(string $provider, string $cid): array
    {
        $liveData = ['status' => 'pending', 'hub' => 'প্রসেসিং সেন্টার', 'message' => 'কুরিয়ার সিস্টেমে প্রক্রিয়াধীন'];
        if ($cid === '') {
            return $liveData;
        }

        if ($provider === 'steadfast') {
            $sf = SteadfastCourier::get_status_by_cid($cid);
            if (empty($sf['delivery_status']) || $sf['delivery_status'] === 'error') {
                $sf = SteadfastCourier::get_status_by_trackingcode($cid);
            }
            if (!empty($sf['delivery_status'])) {
                $liveData['status'] = (string)$sf['delivery_status'];
                $liveData['raw'] = $sf;
            }
        } elseif ($provider === 'pathao') {
            $pt = PathaoCourier::get_order_status($cid);
            if (!empty($pt['data']['order_status'])) {
                $liveData['status'] = (string)$pt['data']['order_status'];
                $liveData['hub'] = (string)($pt['data']['order_status_slug'] ?? '');
                $liveData['raw'] = $pt['data'];
            }
        }

        return $liveData;
    }
}
