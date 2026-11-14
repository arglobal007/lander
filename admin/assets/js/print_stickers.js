/**
 * Sticker Sheet Client QR & Barcode Generator, Print Manager & Optional CSV Exporter
 * FAANG Modular Standard (< 105 lines, Rule 3 compliant).
 * @version 2.2.0 (Dual-Scan Barcode & QR Auto-Render Engine)
 */
function renderStickerCodes() {
    const list = window.stickerOrdersData || [];
    list.forEach(item => {
        const val = String(item.num || item.consignment_id || item.order_number || item.id).trim();
        const qrVal = String(item.qr_payload || val).trim();
        if (!val) return;
        const bc = document.getElementById('barcode-' + item.id);
        if (bc && window.JsBarcode && !bc.dataset.rendered) {
            try {
                JsBarcode(bc, val, { format: "CODE128", width: 1.15, height: 18, fontSize: 8.5, textMargin: 1, displayValue: true, fontOptions: "bold", font: "Inter, monospace", margin: 0 });
                bc.dataset.rendered = "1";
            } catch (_) {}
        }
        const qr = document.getElementById('qr-' + item.id);
        if (qr && window.QRious && !qr.dataset.rendered) {
            try {
                new QRious({ element: qr, value: qrVal, size: 100, level: 'M' });
                qr.dataset.rendered = "1";
            } catch (_) {}
        }
    });

    // Fallback scanner querySelector for standalone/partial renders
    document.querySelectorAll('.barcode-svg:not([data-rendered])').forEach(el => {
        const v = el.dataset.barcode;
        if (v && window.JsBarcode) {
            try {
                JsBarcode(el, v, { format: "CODE128", width: 1.15, height: 18, fontSize: 8.5, textMargin: 1, displayValue: true, fontOptions: "bold", font: "Inter, monospace", margin: 0 });
                el.dataset.rendered = "1";
            } catch (_) {}
        }
    });
    document.querySelectorAll('.qr-corner:not([data-rendered])').forEach(el => {
        const v = el.dataset.qr || el.dataset.barcode;
        if (v && window.QRious) {
            try {
                new QRious({ element: el, value: v, size: 100, level: 'M' });
                el.dataset.rendered = "1";
            } catch (_) {}
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderStickerCodes);
} else {
    renderStickerCodes();
}

document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
        e.preventDefault();
        window.print();
    }
});

function markAllAsPrinted() {
    const ids = (window.stickerOrdersData || []).map(o => o.id);
    if (!ids.length) return alert('কোনো পার্সেল পাওয়া যায়নি।');
    fetch('api_courier_hub.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_printed', order_ids: ids })
    }).then(() => alert('✓ সব পার্সেল লেবেল সফলভাবে "প্রিন্টেড" হিসেবে চিহ্নিত হয়েছে!'));
}

function exportCurrentStickersCsv() {
    const list = window.stickerOrdersData || [];
    if (!list.length) return alert('এক্সপোর্ট করার জন্য কোনো পার্সেল পাওয়া যায়নি!');
    const headers = ['ক্রমিক (SL)', 'অর্ডার নম্বর', 'কাস্টমার নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)', 'কুরিয়ার', 'কনসাইনমেন্ট ID', 'নোট'];
    const esc = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
    const rows = list.map((p, idx) => {
        const rawPhone = String(p.customer_phone || '').trim();
        const formattedPhone = rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone;
        return [idx + 1, p.order_number || p.id, p.customer_name || '', formattedPhone, p.shipping_address || '', p.items_summary || 'প্যাকেজ', Number(p.total_amount || 0), (p.courier_provider || 'Unassigned').toUpperCase(), p.consignment_id || '', p.last_note || ''].map(esc).join(',');
    });
    const blob = new Blob(['\uFEFF' + [headers.map(esc).join(','), ...rows].join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `Packing_Manifest_${new Date().toISOString().slice(0, 10)}_(${list.length}_orders).csv`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
