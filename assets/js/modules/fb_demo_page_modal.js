/**
 * Demo Facebook Page Creation & Live Attachment Modal
 * Handles on-the-fly demo page provisioning for bulk & single order wizards.
 * Strictly FAANG Rule 3 Compliant (< 130 lines).
 * 
 * @version 1.0.0
 */
(function (root) {
    'use strict';

    function getApiUrl() {
        return (typeof root.getWizardApi === 'function')
            ? root.getWizardApi()
            : (document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php');
    }

    function toast(msg, type = 'success') {
        if (typeof root.showWizardToast === 'function') {
            root.showWizardToast(msg, type);
        } else {
            alert(msg);
        }
    }

    function openDemoPageModal() {
        const modal = document.getElementById('demoFbPageModal');
        const card = document.getElementById('demoFbPageModalCard');
        const input = document.getElementById('demoFbPageInputName');
        const errEl = document.getElementById('demoFbPageError');

        if (!modal || !card) return;

        if (errEl) errEl.classList.add('hidden');
        if (input) {
            input.value = '';
            input.classList.remove('border-rose-500');
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            card.classList.remove('scale-95', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
            input?.focus();
        });
    }

    function closeDemoPageModal() {
        const modal = document.getElementById('demoFbPageModal');
        const card = document.getElementById('demoFbPageModalCard');
        if (!modal || !card) return;

        card.classList.remove('scale-100', 'opacity-100');
        card.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 180);
    }

    async function submitCreateDemoPage() {
        const input = document.getElementById('demoFbPageInputName');
        const btn = document.getElementById('btnSubmitCreateDemoPage');
        const btnText = document.getElementById('btnSubmitDemoPageText');
        const errEl = document.getElementById('demoFbPageError');
        const errText = document.getElementById('demoFbPageErrorText');

        const name = (input?.value || '').trim();
        if (!name || name.length < 2) {
            if (errEl && errText) {
                errText.textContent = 'অনুগ্রহ করে অন্তত ২ অক্ষরের পেজের নাম লিখুন।';
                errEl.classList.remove('hidden');
            }
            input?.focus();
            return;
        }

        if (errEl) errEl.classList.add('hidden');
        if (btn) btn.disabled = true;
        if (btnText) btnText.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> তৈরি হচ্ছে...';

        try {
            const res = await fetch(getApiUrl(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create_demo_page',
                    name: name
                })
            });

            const data = await res.json();

            if (!data || !data.success) {
                throw new Error(data?.message || 'ডেমো পেজ তৈরি করা যায়নি।');
            }

            const page = data.page;
            const selectEl = document.getElementById('batchFbPage');

            if (selectEl && page) {
                let opt = selectEl.querySelector(`option[value="${page.id}"]`);
                if (!opt) {
                    opt = document.createElement('option');
                    opt.value = page.id;
                    opt.textContent = page.name;
                    selectEl.appendChild(opt);
                }
                selectEl.value = String(page.id);

                if (typeof root.refreshFbPageFilter === 'function') {
                    root.refreshFbPageFilter(page.id, page.name);
                }
            }

            closeDemoPageModal();
            toast(`✅ ডেমো পেজ "${page.name}" সফলভাবে যুক্ত ও নির্বাচন করা হয়েছে!`, 'success');

        } catch (err) {
            if (errEl && errText) {
                errText.textContent = err.message || 'সার্ভার ত্রুটি হয়েছে।';
                errEl.classList.remove('hidden');
            }
        } finally {
            if (btn) btn.disabled = false;
            if (btnText) btnText.textContent = 'পেজ তৈরি ও সিলেক্ট করুন';
        }
    }

    // Attach keyboard events
    document.addEventListener('keydown', (e) => {
        const modal = document.getElementById('demoFbPageModal');
        if (!modal || modal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            closeDemoPageModal();
        } else if (e.key === 'Enter' && e.target?.id === 'demoFbPageInputName') {
            e.preventDefault();
            submitCreateDemoPage();
        }
    });

    root.openDemoPageModal = openDemoPageModal;
    root.closeDemoPageModal = closeDemoPageModal;
    root.submitCreateDemoPage = submitCreateDemoPage;

})(typeof window !== 'undefined' ? window : this);
