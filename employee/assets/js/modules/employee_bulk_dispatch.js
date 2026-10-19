/**
 * Employee Bulk Courier Dispatch & Sticker Print Manager
 * Manages order row multi-selection, 1-Click Pathao/Steadfast bulk dispatch, CSRF auto-healing & sticker print window.
 * Strictly < 170 lines (Rule 3 compliant).
 */

function getBulkCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content
        || document.getElementById('mo_csrf_token')?.value
        || '';
}

function updateBulkBar() {
    const checked = Array.from(document.querySelectorAll('.order-select:checked'));
    const bar = document.getElementById('empBulkActionBar');
    const cntEl = document.getElementById('bulkSelectedCount');

    if (!bar) return;

    const count = checked.length;
    if (cntEl) cntEl.textContent = count;

    if (count > 0) {
        bar.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
        bar.classList.add('translate-y-0', 'opacity-100', 'pointer-events-auto');
    } else {
        bar.classList.remove('translate-y-0', 'opacity-100', 'pointer-events-auto');
        bar.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
    }

    const selectAll = document.getElementById('empSelectAllOrders');
    if (selectAll) {
        const allBoxes = document.querySelectorAll('.order-select');
        selectAll.checked = allBoxes.length > 0 && checked.length === allBoxes.length;
    }
}

function clearOrderSelection() {
    document.querySelectorAll('.order-select').forEach(cb => { cb.checked = false; });
    const selectAll = document.getElementById('empSelectAllOrders');
    if (selectAll) selectAll.checked = false;
    updateBulkBar();
}

function getSelectedOrderIds() {
    return Array.from(document.querySelectorAll('.order-select:checked'))
        .map(cb => parseInt(cb.value, 10))
        .filter(id => id > 0);
}

async function bulkDispatchOrders(provider = 'pathao') {
    const msg = 'কুরিয়ারে পার্সেল বুকিং শুধুমাত্র অ্যাডমিন প্যানেল থেকে সম্পন্ন করা যায়।';
    if (typeof showToast === 'function') {
        showToast(msg, 'warning');
    } else {
        alert(msg);
    }
}

function quickDispatchSingle(orderId, provider = 'pathao') {
    const msg = 'কুরিয়ারে পার্সেল বুকিং শুধুমাত্র অ্যাডমিন প্যানেল থেকে সম্পন্ন করা যায়।';
    if (typeof showToast === 'function') {
        showToast(msg, 'warning');
    } else {
        alert(msg);
    }
}

function bulkPrintStickers() {
    const ids = getSelectedOrderIds();
    if (ids.length === 0) {
        if (typeof showToast === 'function') {
            showToast('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন', 'error');
        } else {
            alert('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন');
        }
        return;
    }
    const idsStr = ids.join(',');
    window.open('../admin/print_stickers.php?ids=' + encodeURIComponent(idsStr), '_blank');
}

// Global Event Delegation for Row Checkboxes
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('change', (e) => {
        if (e.target && (e.target.classList.contains('order-select') || e.target.id === 'empSelectAllOrders')) {
            updateBulkBar();
        }
    });
    updateBulkBar();
});
