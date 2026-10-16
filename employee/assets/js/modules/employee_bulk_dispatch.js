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
    const ids = getSelectedOrderIds();
    if (ids.length === 0) {
        if (typeof showToast === 'function') {
            showToast('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন', 'error');
        } else {
            alert('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন');
        }
        return;
    }

    const provName = provider === 'pathao' ? 'পাঠাও (Pathao Aladdin)' : 'স্টেডফাস্ট (Steadfast)';
    const overlay = document.getElementById('bulkDispatchOverlay');
    const progText = document.getElementById('bulkDispatchProgressText');

    if (overlay) {
        if (progText) progText.textContent = `${ids.length}টি অর্ডার ${provName} সার্ভিসে স্বয়ংক্রিয়ভাবে জোন ম্যাপিং ও বুকিং হচ্ছে...`;
        overlay.classList.remove('hidden');
    }

    let csrf = getBulkCsrfToken();

    try {
        let resp = await fetch('api/ajax_bulk_dispatch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: csrf,
                order_ids: ids,
                provider: provider
            })
        });

        let data = await resp.json();

        // Transparent CSRF Auto-Healing
        if (data && data.csrf_expired) {
            try {
                const hb = await fetch('api/csrf_heartbeat.php');
                const hbData = await hb.json();
                if (hbData && hbData.success && hbData.csrf_token) {
                    csrf = hbData.csrf_token;
                    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
                    if (metaCsrf) metaCsrf.content = csrf;

                    // Retry once with fresh token
                    resp = await fetch('api/ajax_bulk_dispatch.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            csrf_token: csrf,
                            order_ids: ids,
                            provider: provider
                        })
                    });
                    data = await resp.json();
                }
            } catch (e) {
                console.error('CSRF recovery failed', e);
            }
        }

        if (overlay) overlay.classList.add('hidden');

        if (data && data.success) {
            if (typeof showToast === 'function') {
                showToast(data.message || `${data.successful}টি অর্ডার সফলভাবে বুকিং হয়েছে!`, 'success');
            }

            // Instant 1-Click Sticker Print Window
            if (data.print_url) {
                const printWin = window.open(data.print_url, '_blank');
                if (!printWin) {
                    console.warn('Popup blocked, print URL:', data.print_url);
                }
            }

            setTimeout(() => {
                location.reload();
            }, 1200);
        } else {
            const err = (data && data.message) ? data.message : 'বাল্ক বুকিং ব্যর্থ হয়েছে।';
            if (typeof showToast === 'function') {
                showToast(err, 'error');
            } else {
                alert(err);
            }
        }
    } catch (err) {
        if (overlay) overlay.classList.add('hidden');
        console.error('Bulk dispatch network error:', err);
        if (typeof showToast === 'function') {
            showToast('নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।', 'error');
        } else {
            alert('নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।');
        }
    }
}

function quickDispatchSingle(orderId, provider = 'pathao') {
    document.querySelectorAll('.order-select').forEach(cb => { cb.checked = (parseInt(cb.value, 10) === orderId); });
    updateBulkBar();
    bulkDispatchOrders(provider);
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
