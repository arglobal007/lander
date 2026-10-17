/**
 * WhatsApp Mastermind Manager - Message Templates Module
 * Dynamic template generators for order confirmation, dispatch tracking, unreachable alert & address verification.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const WA_TEMPLATES = {
        confirm: (o) => 
            `আসসালামু আলাইকুম ${o.customer_name || 'গ্রাহক'}, khajurabazar.store থেকে আপনার অর্ডার #${o.order_number} সফলভাবে কনফার্ম করা হয়েছে।\n\n` +
            `পণ্য: ${o.product_summary || '১টি আইটেম'}\n` +
            `মোট বিল: ৳${o.total_amount || 0} (ক্যাশ অন ডেলিভারি)\n\n` +
            `খুব দ্রুতই পার্সেলটি ডেলিভারির জন্য পাঠানো হবে এবং আপনি প্রোডাক্টটি হাতে পেয়ে যাবেন। ধন্যবাদ আমাদের সাথে থাকার জন্য!`,

        dispatch: (o) => {
            const prov = o.courier_provider || 'Steadfast';
            const cid = (o.consignment_id || o.tracking_code || '').trim();
            const phone = String(o.customer_phone || '').replace(/\D+/g, '');
            const trackParam = encodeURIComponent(phone || o.order_number || '');
            const trackUrl = `https://khajurabazar.store/track.php?q=${trackParam}`;
            return `আসসালামু আলাইকুম ${o.customer_name || 'সম্মানিত গ্রাহক'}! 🌸\n\n` +
                `khajurabazar.store থেকে আপনার অর্ডারকৃত পার্সেলটি (#${o.order_number || ''}) সফলভাবে ${prov}-এ বুকিং করা হয়েছে। 🚚\n\n` +
                (cid ? `📦 কুরিয়ার ট্র্যাকিং কোড: ${cid}\n` : '') +
                `💵 প্রদেয় ক্যাশ অন ডেলিভারি বিল: ৳${Number(o.total_amount || 0).toLocaleString()}\n` +
                `🔍 লাইভ পার্সেল ট্র্যাক করুন: ${trackUrl}\n\n` +
                `ডেলিভারি রাইডার আপনাকে ফোন করে পার্সেলটি পৌঁছে দেবেন। অনুগ্রহ করে আপনার মোবাইল নম্বরটি সচল রাখুন এবং ক্যাশ টাকা প্রস্তুত রাখবেন।\n\n` +
                `ধন্যবাদ আমাদের সাথে থাকার জন্য! ❤️`;
        },

        unreachable: (o) => 
            `আসসালামু আলাইকুম ${o.customer_name || 'গ্রাহক'}, khajurabazar.store থেকে আপনার অর্ডার #${o.order_number} কনফার্ম করার জন্য আপনাকে একাধিকবার কল দেওয়া হয়েছিল, কিন্তু আপনি কল রিসিভ করতে পারেননি।\n\n` +
            `অনুগ্রহ করে খুব দ্রুত আমাদের এই নম্বরে কলব্যাক করবেন অথবা একটি মিসকল দিবেন বা মেসেজে জানাবেন। আমরা আপনাকে কল দিয়ে অর্ডারটি কনফার্ম করে পার্সেল পাঠিয়ে দেবো। ধন্যবাদ!`,

        address: (o) => 
            `আসসালামু আলাইকুম ${o.customer_name || 'গ্রাহক'}, khajurabazar.store থেকে আপনার অর্ডার #${o.order_number} প্রসেস করতে আপনার পূর্ণ ঠিকানা প্রয়োজন।\n\n` +
            `অনুগ্রহ করে আপনার জেলা, থানা/উপজেলা, গ্রাম বা এলাকার বিস্তারিত ঠিকানাটি এই মেসেজে রিপ্লাই দিয়ে পাঠান। ধন্যবাদ!`,

        custom: (o) => 
            `আসসালামু আলাইকুম ${o.customer_name || 'গ্রাহক'}, khajurabazar.store থেকে আপনার অর্ডার #${o.order_number} এর বিষয়ে যোগাযোগ করছি। `
    };

    window.WA_TEMPLATES = WA_TEMPLATES;
})(window);
