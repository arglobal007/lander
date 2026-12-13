/**
 * Employee Delivery Message Templates Module
 * FAANG Modular Architecture - Safe Buffer 40-70 Lines
 */
function buildDelivMessageText(tpl, p) {
    if (!p) return '';
    const name = (p.customer_name || 'সম্মানিত গ্রাহক').trim();
    const ord = (p.order_number || '').trim();
    const cod = Number(p.total_amount || 0).toLocaleString();
    const phone = (p.customer_phone || '').trim();
    const addr = (p.shipping_address || '').trim();
    const track = p.track_url || (window.location.origin + '/track.php?q=' + encodeURIComponent(ord || phone));
    const shop = window.location.hostname || 'mistyrani.store';
    const riderName = (p.rider_name || 'রাইডার ভাই').trim();
    const prod = (p.items_summary || 'পণ্য').trim();
    const att = Number(p.delivery_attempt || 1);

    switch (tpl) {
        case 'ofd':
            return `আসসালামু আলাইকুম ${name},\n${shop} থেকে আপনার অর্ডার #${ord} আজ ডেলিভারি হতে পারে। 🚚\n\nকুরিয়ার রাইডার আপনাকে কল করলে অনুগ্রহ করে ফোনটি রিসিভ করুন এবং ক্যাশ অন ডেলিভারি ৳${cod} টাকা প্রস্তুত রাখুন।\n\nলাইভ ট্র্যাকিং:\n${track}\n\nধন্যবাদ!`;
        case 'failed':
            return `আসসালামু আলাইকুম ${name},\n${shop} থেকে আপনার পার্সেল (#${ord}) ${att >= 2 ? att + 'য় বার' : 'আজ'} ডেলিভারির চেষ্টা করা হয়েছিল, কিন্তু রাইডার আপনার সাথে যোগাযোগ করতে পারেনি। ⚠️\n\nআগামীকাল পুনরায় ডেলিভারির ব্যবস্থা করা হবে। কোনো নির্দেশনা থাকলে আমাদের জানান।\n\nলাইভ ট্র্যাকিং:\n${track}\n\nধন্যবাদ!`;
        case 'rider':
            return `আসসালামু আলাইকুম ${riderName},\nপার্সেল #${ord} (Khajurabazar) নিয়ে জরুরি আপডেট:\n\n👤 কাস্টমার: ${name}\n📞 ফোন: ${phone}\n📍 ঠিকানা: ${addr}\n💰 COD: ৳${cod}\n\nকাস্টমার কল রিসিভ করতে প্রস্তুত আছেন। দয়া করে আজই ডেলিভারি সম্পন্ন করার অনুরোধ রইলো। ধন্যবাদ!`;
        case 'track':
            return `আসসালামু আলাইকুম ${name},\n${shop} থেকে আপনার অর্ডার #${ord} এর কুরিয়ার লাইভ ট্র্যাকিং লিঙ্ক:\n${track}\n\nধন্যবাদ!`;
        case 'feedback':
            return `আসসালামু আলাইকুম ${name},\n${shop} থেকে আপনার অর্ডার #${ord} (${prod}) সফলভাবে ডেলিভারি হয়েছে। 🎉\n\nআমাদের পণ্য পেয়ে আপনি সন্তুষ্ট তো? কোনো মতামত বা সমস্যা থাকলে আমাদের জানান। পাশে থাকার জন্য ধন্যবাদ!`;
        default:
            return '';
    }
}
window.buildDelivMessageText = buildDelivMessageText;
