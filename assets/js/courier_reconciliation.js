/**
 * courier_reconciliation.js - Client Script for Tri-State Courier Reconciliation
 * Handles missing parcel claims, single/bulk return intake, and courier tracking sync.
 * Strictly < 120 lines (FAANG Modular Rule 3 compliant).
 * @version 3.397.0
 */

function copyClaimNotice() {
    const text = document.getElementById('claimNoticeText')?.value || '';
    navigator.clipboard.writeText(text).then(() => {
        alert('✓ কুরিয়ার ম্যানেজারের হোয়াটসঅ্যাপ ক্লেইম নোটিশ ক্লিপবোর্ডে কপি হয়েছে!\n\nহোয়াটসঅ্যাপে পেস্ট করে এখনই রাইডার বা হাব ইনচার্জকে পাঠান।');
    }).catch(() => {
        prompt('নিচের লেখাটি কপি করে হোয়াটসঅ্যাপে পাঠান:', text);
    });
}

function syncSingleParcel(orderId, btn) {
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    btn.disabled = true;
    fetch('api_courier_hub.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'sync_parcel', order_id: orderId })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ পার্সেল স্ট্যাটাস সিঙ্ক হয়েছে: ' + (data.courier_status || 'Updated'));
            window.location.reload();
        } else {
            alert('সিঙ্ক ব্যর্থ: ' + (data.message || 'Error'));
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
    }).finally(() => {
        btn.innerHTML = oldHtml;
        btn.disabled = false;
    });
}

function intakeSingleReturn(orderId, btn) {
    if (!confirm('আপনি কি নিশ্চিত যে এই পার্সেলটি ওয়্যারহাউসে ফেরত পেয়ে রিস্টক করতে চান?')) return;
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    btn.disabled = true;
    fetch('api_courier_reconciliation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'intake_return', order_id: orderId })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            window.location.reload();
        } else {
            alert(data.message || 'ব্যর্থ হয়েছে');
            btn.innerHTML = oldHtml;
            btn.disabled = false;
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
        btn.innerHTML = oldHtml;
        btn.disabled = false;
    });
}

function toggleSelectAllReturns(master) {
    document.querySelectorAll('.return-checkbox').forEach(cb => cb.checked = master.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const selected = document.querySelectorAll('.return-checkbox:checked').length;
    const btn = document.getElementById('bulkIntakeBtn');
    const span = document.getElementById('selectedCount');
    if (span) span.textContent = selected;
    if (btn) btn.classList.toggle('hidden', selected === 0);
}

function bulkIntakeSelected() {
    const checked = Array.from(document.querySelectorAll('.return-checkbox:checked')).map(cb => cb.value);
    if (!checked.length || !confirm(`আপনি কি নিশ্চিত যে নির্বাচিত ${checked.length}টি পার্সেল একসাথে রিস্টক ইনটেক করতে চান?`)) return;
    const btn = document.getElementById('bulkIntakeBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেস হচ্ছে...';
    fetch('api_courier_reconciliation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'bulk_intake', 'order_ids[]': checked })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            window.location.reload();
        } else {
            alert(data.message || 'ব্যর্থ হয়েছে');
            btn.disabled = false;
            btn.innerHTML = `<i class="fa-solid fa-check-double mr-1"></i> সিলেক্টেড রিস্টক ইনটেক (${checked.length})`;
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
        btn.disabled = false;
    });
}

function copyOverdueClaimNotice() {
    const text = document.getElementById('overdueClaimText')?.value || '';
    if (!text) { alert('কোনো বকেয়া রিটার্ন পার্সেল নেই।'); return; }
    navigator.clipboard.writeText(text).then(() => {
        alert('✓ বকেয়া রিটার্ন ক্ষতিপূরণ দাবির নোটিশ ক্লিপবোর্ডে কপি হয়েছে!\n\nহোয়াটসঅ্যাপে পেস্ট করে কুরিয়ার ম্যানেজারকে পাঠান।');
    }).catch(() => {
        prompt('নিচের লেখাটি কপি করে হোয়াটসঅ্যাপে পাঠান:', text);
    });
}
