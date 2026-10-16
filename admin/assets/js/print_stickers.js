/**
 * Sticker Sheet Client QR Generator & Print Manager
 * @version 1.0.0
 */
document.addEventListener('DOMContentLoaded', () => {
    const orderList = window.stickerOrdersData || [];
    orderList.forEach(item => {
        const canvas = document.getElementById('qr-' + item.id);
        if (canvas && window.QRious) {
            new QRious({ element: canvas, value: String(item.num), size: 52, level: 'M' });
        }
    });
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        setTimeout(() => window.print(), 600);
    }
});

function markAllAsPrinted() {
    const ids = (window.stickerOrdersData || []).map(o => o.id);
    if (!ids.length) return;
    fetch('api_courier_hub.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_printed', order_ids: ids })
    }).then(() => alert('✓ সব পার্সেল লেবেল সফলভাবে "প্রিন্টেড" হিসেবে চিহ্নিত হয়েছে!'));
}
