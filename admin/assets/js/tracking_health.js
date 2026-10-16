/**
 * Tracking Health Monitor & Meta CAPI Shield Client Logic
 * @version 1.0.0
 */
async function runManualSync() {
    const btn = document.getElementById('btnRunSync');
    if (!btn) return;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Syncing...';

    try {
        const res = await fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'sync_tracking' })
        });
        const data = await res.json();
        if (data.success) {
            alert('CAPI Reconciler Finished! Synced: ' + (data.synced_count || 0) + ' orders.');
            window.location.reload();
        } else {
            alert('Sync failed: ' + (data.message || 'Unknown error'));
        }
    } catch (e) {
        alert('Network error while running CAPI sync.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}
