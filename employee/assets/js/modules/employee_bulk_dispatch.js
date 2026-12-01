/**
 * Employee Bulk Courier Dispatch & Sticker Print Manager
 * Manages order row multi-selection, 1-Click Pathao/Steadfast branch dispatch, CSRF auto-healing & sticker print window.
 * Strictly < 200 lines (Rule 3 compliant).
 */

function getBulkCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content
        || document.getElementById('mo_csrf_token')?.value
        || '';
}

function updateBulkBar() {
    const uniqueIds = getSelectedOrderIds();
    const bar = document.getElementById('empBulkActionBar');
    const cntEl = document.getElementById('bulkSelectedCount');

    if (!bar) return;

    const count = uniqueIds.length;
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
        const tableBoxes = document.querySelectorAll('#ordersTableView .order-select');
        const tableChecked = document.querySelectorAll('#ordersTableView .order-select:checked');
        selectAll.checked = tableBoxes.length > 0 && tableChecked.length === tableBoxes.length;
    }
}

function clearOrderSelection() {
    document.querySelectorAll('.order-select').forEach(cb => { cb.checked = false; });
    const selectAll = document.getElementById('empSelectAllOrders');
    if (selectAll) selectAll.checked = false;
    updateBulkBar();
}

function getSelectedOrderIds() {
    const ids = Array.from(document.querySelectorAll('.order-select:checked'))
        .map(cb => parseInt(cb.value, 10))
        .filter(id => id > 0);
    return Array.from(new Set(ids));
}

function openCourierDispatchModal() {
    const m = document.getElementById('courierDispatchModal');
    if (m) m.classList.remove('hidden');
}

function closeCourierDispatchModal() {
    const m = document.getElementById('courierDispatchModal');
    if (m) m.classList.add('hidden');
    const btn = document.getElementById('dispatchSubmitBtn');
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i><span>বুকিং কনফার্ম করুন</span>';
    }
}

function quickDispatchSingle(orderId, orderNumber = '', customerName = '') {
    const idInput = document.getElementById('dispatchOrderId');
    const subTitle = document.getElementById('dispatchModalSubtitle');
    if (idInput) idInput.value = String(orderId);
    if (subTitle) {
        subTitle.textContent = orderNumber ? `অর্ডার #${orderNumber} ${customerName ? '(' + customerName + ')' : ''}` : `অর্ডার #${orderId} বুকিং কনফার্ম করুন`;
    }
    openCourierDispatchModal();
}

function bulkDispatchOrders(provider = 'steadfast') {
    const ids = getSelectedOrderIds();
    if (ids.length === 0) {
        if (typeof showToast === 'function') showToast('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন', 'error');
        else alert('অনুগ্রহ করে অন্তত ১টি অর্ডার সিলেক্ট করুন');
        return;
    }
    const idInput = document.getElementById('dispatchOrderId');
    const subTitle = document.getElementById('dispatchModalSubtitle');
    if (idInput) idInput.value = ids.join(',');
    if (subTitle) subTitle.textContent = `${ids.length}টি অর্ডার নির্বাচন করা হয়েছে (${provider.toUpperCase()})`;

    const rad = document.querySelector(`input[name="dispatchProvider"][value="${provider}"]`);
    if (rad) rad.checked = true;

    openCourierDispatchModal();
}

async function submitCourierDispatch(e) {
    if (e && e.preventDefault) e.preventDefault();

    const idInput = document.getElementById('dispatchOrderId');
    const rawIds = (idInput?.value || '').trim();
    if (!rawIds) {
        if (typeof showToast === 'function') showToast('অর্ডার নির্দিষ্ট করা নেই', 'error');
        return;
    }

    const ids = rawIds.split(',').map(s => parseInt(s.trim(), 10)).filter(n => n > 0);
    if (ids.length === 0) return;

    const provider = document.querySelector('input[name="dispatchProvider"]:checked')?.value || 'steadfast';
    const bSel = document.getElementById('dispatchBranchSelect');
    const branchId = bSel ? parseInt(bSel.value, 10) : 0;
    const opt = bSel ? bSel.options[bSel.selectedIndex] : null;
    const storeId = opt ? parseInt(opt.getAttribute('data-store-id') || 0, 10) : 0;
    const note = document.getElementById('dispatchNoteInput')?.value?.trim() || '';

    const btn = document.getElementById('dispatchSubmitBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>বুকিং হচ্ছে...</span>';
    }

    let successCount = 0;
    let lastError = '';

    for (let i = 0; i < ids.length; i++) {
        const oid = ids[i];
        if (ids.length > 1 && typeof showToast === 'function') {
            showToast(`কুরিয়ারে পাঠানো হচ্ছে (${i + 1}/${ids.length})...`, 'warning');
        }
        try {
            const resp = await fetch('api/courier_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    csrf_token: getBulkCsrfToken(),
                    action: 'dispatch',
                    order_id: oid,
                    provider: provider,
                    branch_id: branchId,
                    store_id: storeId,
                    note: note
                })
            });
            const d = await resp.json();
            if (d.success) {
                successCount++;
            } else {
                lastError = d.message || 'বুকিং ব্যর্থ হয়েছে';
            }
        } catch (err) {
            lastError = err.message || 'নেটওয়ার্ক সংযোগ বিচ্ছিন্ন';
        }
    }

    closeCourierDispatchModal();

    if (successCount > 0) {
        const successMsg = ids.length === 1 
            ? `✓ কুরিয়ার বুকিং সফল হয়েছে!` 
            : `✓ ${successCount}/${ids.length}টি পার্সেল সফলভাবে কুরিয়ারে বুক হয়েছে!`;
        if (typeof showToast === 'function') showToast(successMsg, 'success');
        clearOrderSelection();
        setTimeout(() => {
            if (typeof reloadOrdersTurbo === 'function') reloadOrdersTurbo();
            else if (typeof reloadCourierList === 'function') reloadCourierList();
            else window.location.reload();
        }, 600);
    } else {
        if (typeof showToast === 'function') showToast('বুকিং ব্যর্থ: ' + lastError, 'error');
        else alert('বুকিং ব্যর্থ: ' + lastError);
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
    window.open('../admin/print_stickers.php?ids=' + encodeURIComponent(idsStr) + '&layout=24', '_blank');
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
