/**
 * Fraud Manager & Blacklist Client Handlers
 * @version 1.0.0
 */
async function handleBan(e) {
    e.preventDefault();
    const type = document.getElementById('banType').value;
    const value = document.getElementById('banValue').value.trim();
    const reason = document.getElementById('banReason').value.trim();
    if (!value) return;

    try {
        const res = await fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'ban_fraud', type, value, reason })
        });
        const d = await res.json();
        if (d.success) {
            Swal.fire({ icon: 'success', title: 'সফল!', text: d.message, timer: 1500, showConfirmButton: false }).then(() => location.reload());
        } else {
            Swal.fire({ icon: 'error', title: 'ব্যর্থ!', text: d.message });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'ত্রুটি!', text: err.message });
    }
}

async function handleUnban(type, value) {
    const cf = await Swal.fire({
        title: 'নিশ্চিত তো?',
        text: `${value} ব্লকলিস্ট থেকে আনব্যান করতে চান?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'হ্যাঁ, আনব্যান করুন'
    });
    if (!cf.isConfirmed) return;

    try {
        const res = await fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'unban_fraud', type, value })
        });
        const d = await res.json();
        if (d.success) {
            Swal.fire({ icon: 'success', title: 'আনব্যান সম্পন্ন!', text: d.message, timer: 1500, showConfirmButton: false }).then(() => location.reload());
        } else {
            Swal.fire({ icon: 'error', title: 'ব্যর্থ!', text: d.message });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'ত্রুটি!', text: err.message });
    }
}

function quickBan(type, val) {
    const typeEl = document.getElementById('banType');
    const valEl = document.getElementById('banValue');
    const reasonEl = document.getElementById('banReason');
    if (typeEl) typeEl.value = type;
    if (valEl) valEl.value = val;
    if (reasonEl) reasonEl.value = 'Quick ban from suspicious order review';
    window.scrollTo({ top: 300, behavior: 'smooth' });
}
