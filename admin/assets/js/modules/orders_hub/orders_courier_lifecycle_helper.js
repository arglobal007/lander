/**
 * Admin Orders Hub - Courier Lifecycle Helper Module
 * Autonomously resolves real-time multi-tenant courier lifecycle stages,
 * badges, icons, and pre-transit cancellation eligibility.
 * Strictly < 120 lines (FAANG Rule 3 Compliant).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const CourierLifecycleHelper = {
        getLifecycle(order) {
            if (order && order.courier_lifecycle) {
                return order.courier_lifecycle;
            }

            const cs = (order?.courier_status || '').toLowerCase().trim();
            const cProv = (order?.courier_provider || 'Courier').toLowerCase().trim();
            const brand = cProv === 'pathao' ? 'Pathao' : (cProv === 'steadfast' ? 'Steadfast' : 'Courier');
            const icon = cProv === 'pathao' ? 'fa-motorcycle' : 'fa-truck-fast';
            const ordStatus = (order?.status || '').toLowerCase().trim();

            // 1. Pre-pickup / Pickup Requested state (Sitting at merchant warehouse waiting for rider)
            if (['pending', 'in_review', 'pickup_requested', 'order_placed', 'created', 'assigned_for_pickup', ''].includes(cs)) {
                return {
                    stage: 'pickup_requested',
                    label: 'Pickup Requested (পিকআপ রিকোয়েস্ট)',
                    badge: 'bg-amber-100 text-amber-900 border border-amber-300',
                    icon: 'fa-box-archive',
                    brand,
                    is_pickup_pending: true,
                    can_cancel_pickup: true,
                    title: `🔒 ${brand} (#${order?.consignment_id || ''}) - পিকআপ রিকোয়েস্ট (রাইডার এখনও নেয়নি, বাতিলযোগ্য) - ক্লিক করে ট্র্যাকিং বা বাতিল করুন`
                };
            }

            // 2. Real In-Transit state (Rider picked up & scanned into courier sorting hub)
            if (['in_transit', 'picked', 'picked_up', 'transit', 'at_sorting_hub', 'received_at_sorting_hub', 'shipped'].includes(cs)) {
                return {
                    stage: 'in_transit',
                    label: 'In-Transit (ইন-ট্রানজিটে)',
                    badge: 'bg-sky-100 text-sky-800 border border-sky-300',
                    icon,
                    brand,
                    is_pickup_pending: false,
                    can_cancel_pickup: false,
                    title: `🔒 ${brand} (#${order?.consignment_id || ''}) - পার্সেল কুরিয়ারে চলছে (ইন-ট্রানজিট)`
                };
            }

            // 3. Out for Delivery (Rider en-route to customer doorstep today)
            if (['assigned_for_delivery', 'out_for_delivery', 'delivering'].includes(cs) || ordStatus === 'assigned_for_delivery') {
                return {
                    stage: 'out_for_delivery',
                    label: 'Out for Delivery (ডেলিভারিম্যান)',
                    badge: 'bg-yellow-100 text-yellow-800 border border-yellow-400',
                    icon: 'fa-person-biking',
                    brand,
                    is_pickup_pending: false,
                    can_cancel_pickup: false,
                    title: `🔒 ${brand} (#${order?.consignment_id || ''}) - রাইডার ডেলিভারির উদ্দেশ্যে রওনা হয়েছে`
                };
            }

            // 4. Delivered (Successfully completed)
            if (['delivered', 'partial_delivered'].includes(cs) || ordStatus === 'delivered') {
                return {
                    stage: 'delivered',
                    label: 'Delivered (সফল ডেলিভারি)',
                    badge: 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                    icon: 'fa-circle-check',
                    brand,
                    is_pickup_pending: false,
                    can_cancel_pickup: false,
                    title: `🔒 ${brand} (#${order?.consignment_id || ''}) - ডেলিভারি সফলভাবে সম্পন্ন`
                };
            }

            // 5. Cancelled / Returned / RTO
            if (['cancelled', 'returned', 'return', 'return_in_transit', 'return_received', 'pickup_cancelled'].includes(cs) || ['returned', 'return_received'].includes(ordStatus)) {
                const isCancel = cs.includes('cancel');
                return {
                    stage: 'returned',
                    label: isCancel ? 'Pickup Cancelled (বাতিল)' : 'Returned (রিটার্ন)',
                    badge: 'bg-rose-100 text-rose-800 border border-rose-300',
                    icon: 'fa-arrow-rotate-left',
                    brand,
                    is_pickup_pending: false,
                    can_cancel_pickup: false,
                    title: `🔒 ${brand} (#${order?.consignment_id || ''}) - ` + (isCancel ? 'পিকআপ বাতিল করা হয়েছে' : 'পার্সেল রিটার্ন হয়েছে')
                };
            }

            // Fallback
            const fallbackMeta = window.OrdersHub.TableRenderer?.getStatusMeta ? window.OrdersHub.TableRenderer.getStatusMeta(order?.status) : {};
            return {
                stage: 'courier',
                label: fallbackMeta.label || 'In-Transit (কুরিয়ারে)',
                badge: fallbackMeta.badge || 'bg-sky-100 text-sky-800 border border-sky-300',
                icon,
                brand,
                is_pickup_pending: false,
                can_cancel_pickup: false,
                title: `🔒 ${brand} (#${order?.consignment_id || ''}) - লাইভ ট্র্যাকিং দেখুন`
            };
        }
    };

    window.OrdersHub.CourierLifecycleHelper = CourierLifecycleHelper;
})(window);
