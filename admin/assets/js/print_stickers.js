/**
 * Sticker Sheet Client QR Generator, Print Manager & Optional CSV Exporter
 * FAANG Modular Standard (< 100 lines).
 * @version 2.0.0
 */
document.addEventListener('DOMContentLoaded', () => {
    const orderList = window.stickerOrdersData || [];
    orderList.forEach(item => {
        // 1D Code 128 Barcode for Laser Scanner Guns
        const barcodeEl = document.getElementById('barcode-' + item.id);
        if (barcodeEl && window.JsBarcode) {
            try {
                JsBarcode(barcodeEl, String(item.num || item.order_number || item.id).trim(), {
                    format: "CODE128",
                    width: 1.1,
                    height: 18,
                    displayValue: false,
                    margin: 0
                });
            } catch (_) {}
        }

        // 2D QR Code for Mobile & 2D Imagers
        const canvas = document.getElementById('qr-' + item.id);
        if (canvas && window.QRious) {
            new QRious({
                element: canvas,
                value: String(item.num || '').trim(),
                size: 160,
                level: 'H',
                padding: 0
            });
        }
    });

    // Keyboard shortcut: Ctrl+P or Cmd+P
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
            e.preventDefault();
            window.print();
        }
    });

    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        setTimeout(() => window.print(), 600);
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

/**
 * Purely Optional CSV Download: only executes on explicit user button click!
 */
function exportCurrentStickersCsv() {
    const list = window.stickerOrdersData || [];
    if (!list.length) return alert('এক্সপোর্ট করার জন্য কোনো পার্সেল পাওয়া যায়নি!');
    const headers = ['ক্রমিক (SL)', 'অর্ডার নম্বর', 'কাস্টমার নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)', 'কুরিয়ার', 'কনসাইনমেন্ট ID', 'নোট'];
    const escapeCsv = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
    const rows = list.map((p, idx) => {
        const rawPhone = String(p.customer_phone || '').trim();
        const formattedPhone = rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone;
        return [
            idx + 1,
            p.order_number || p.id,
            p.customer_name || '',
            formattedPhone,
            p.shipping_address || '',
            p.items_summary || 'প্যাকেজ',
            Number(p.total_amount || 0),
            (p.courier_provider || 'Unassigned').toUpperCase(),
            p.consignment_id || '',
            p.last_note || ''
        ].map(escapeCsv).join(',');
    });
    const csvContent = '\uFEFF' + [headers.map(escapeCsv).join(','), ...rows].join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const now = new Date();
    const dateStr = now.toISOString().slice(0, 10);
    a.href = url;
    a.download = `Packing_Manifest_${dateStr}_(${list.length}_orders).csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
