/**
 * ai_brain_bulk.js - Bulk Knowledge Rules Import & Export Client (Sector 2)
 * Strict Line Limit: < 100 lines (Global Rule 3).
 */

const AiBrainBulk = {
    openModal() {
        const modal = document.getElementById('modalBulkImport');
        if (modal) {
            modal.classList.remove('hidden');
            const resBox = document.getElementById('bulkImportResult');
            if (resBox) resBox.classList.add('hidden');
        }
    },

    closeModal() {
        const modal = document.getElementById('modalBulkImport');
        if (modal) modal.classList.add('hidden');
    },

    async submitImport(e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btnSubmitBulk');
        const resBox = document.getElementById('bulkImportResult');
        const fileInput = document.getElementById('bulkFile');
        const textInput = document.getElementById('bulkText');

        const file = fileInput?.files?.[0];
        const text = textInput?.value?.trim();

        if (!file && !text) {
            alert('অনুগ্রহ করে একটি JSON/CSV ফাইল সিলেক্ট করুন অথবা টেক্সট বক্সে JSON পেস্ট করুন।');
            return;
        }

        const fd = new FormData();
        if (file) {
            fd.append('file', file);
        } else {
            fd.append('content', text);
            fd.append('format', 'json');
        }

        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ইমপোর্ট হচ্ছে...';
        }

        try {
            const res = await fetch('api_ai_brain.php?action=import_knowledge', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();

            if (data.success && data.result?.ok) {
                if (resBox) {
                    resBox.className = 'p-3 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200';
                    resBox.innerHTML = `✅ সফলভাবে <strong>${data.result.imported}</strong> টি নলেজ রুল যুক্ত হয়েছে! (বাদ পড়েছে/ডুপ্লিকেট: ${data.result.skipped} টি)`;
                    resBox.classList.remove('hidden');
                }
                if (fileInput) fileInput.value = '';
                if (textInput) textInput.value = '';
                if (typeof AiBrainDesk !== 'undefined' && typeof AiBrainDesk.loadRules === 'function') {
                    AiBrainDesk.loadRules();
                }
            } else {
                if (resBox) {
                    resBox.className = 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200';
                    resBox.textContent = '❌ ' + (data.result?.error || data.message || 'ইমপোর্ট ব্যর্থ হয়েছে।');
                    resBox.classList.remove('hidden');
                }
            }
        } catch (err) {
            alert('সার্ভার এরর: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }
};

window.AiBrainBulk = AiBrainBulk;
// Proxy shortcuts on AiBrainDesk if needed
if (typeof AiBrainDesk !== 'undefined') {
    AiBrainDesk.openBulkModal = () => AiBrainBulk.openModal();
    AiBrainDesk.closeBulkModal = () => AiBrainBulk.closeModal();
    AiBrainDesk.submitBulkImport = (e) => AiBrainBulk.submitImport(e);
}
