/**
 * Status Reason Modal Module for Employee Portal
 * Handles hold/cancellation modal selection, preset reasons list, and ESC key listener.
 * 
 * @package Khajurabazar
 * @version 3.415.0
 */

(function (window) {
    'use strict';

    let pendingStatusChange = null;

    const StatusReasonModal = {
        open(orderId, newStatus, selectEl, prevStatus, executeFn) {
            const modal = document.getElementById('statusReasonModal');
            if (!modal) {
                if (typeof executeFn === 'function') executeFn(orderId, newStatus, '', selectEl);
                return;
            }

            const isHold = (newStatus === 'on_hold' || newStatus === 'hold');
            const typeKey = isHold ? 'on_hold' : 'canceled';
            const rawPrev = prevStatus || selectEl?.getAttribute('data-prev-status') || selectEl?.value || 'new';
            const normPrev = (rawPrev === 'pending' || rawPrev === 'new') ? 'new' : (rawPrev === 'confirmed' ? 'processing' : (rawPrev === 'cancelled' ? 'canceled' : rawPrev));
            pendingStatusChange = { orderId, newStatus: typeKey, selectEl, prevStatus: normPrev, executeFn };

            const titleEl = document.getElementById('statusModalActionText');
            const iconEl = document.getElementById('statusModalIcon');
            const subTitleEl = document.getElementById('statusModalSubtitle');
            const orderNum = selectEl?.getAttribute('data-order-number') || ('#' + orderId);

            if (titleEl) {
                titleEl.textContent = isHold ? 'অর্ডার অন হোল্ডে রাখার কারণ' : 'অর্ডার ক্যানসেল করার কারণ';
            }
            if (subTitleEl) {
                subTitleEl.textContent = `অর্ডার #${orderNum.replace(/^#/, '')} এর স্ট্যাটাস পরিবর্তনের জন্য কারণ নির্বাচন করুন`;
            }
            if (iconEl) {
                iconEl.className = isHold ? 'fas fa-pause-circle text-orange-500' : 'fas fa-ban text-rose-500';
            }

            const reasons = window.STATUS_REASONS?.[typeKey] || (isHold ? [
                'কল ধরছে না', 'নম্বর বন্ধ', 'পরে কল করতে বলেছে', 'ঠিকানা অসম্পূর্ণ', 'এখন টাকা নেই', 'অন্যান্য'
            ] : [
                'কাস্টমার নিতে চাচ্ছেন না', 'দাম বেশি মনে করছেন', 'ডেলিভারি চার্জ বেশি মনে করছেন',
                'ডুপ্লিকেট অর্ডার', 'ভুল করে অর্ডার দিয়েছেন', 'কল রিসিভ করে বাতিল করতে বলেছেন',
                'অন্য জায়গা থেকে কিনে ফেলেছেন', 'এখন টাকা নেই / পরে নেবেন', 'অন্যান্য'
            ]);

            const listEl = document.getElementById('statusReasonsList');
            if (listEl) {
                listEl.innerHTML = reasons.map((r, i) => `
                    <label class="flex items-center gap-2.5 p-2 rounded-xl border border-gray-200 hover:border-orange-400 hover:bg-orange-50/40 cursor-pointer transition select-none">
                        <input type="radio" name="status_reason_choice" value="${r}" ${i === 0 ? 'checked' : ''} class="w-4 h-4 text-orange-600 focus:ring-orange-400">
                        <span class="text-xs font-semibold text-gray-800">${r}</span>
                    </label>
                `).join('');
            }

            const noteInput = document.getElementById('statusCustomNote');
            if (noteInput) noteInput.value = '';

            modal.classList.remove('hidden');
            modal.style.display = 'flex';
            try { document.body.style.overflow = 'hidden'; } catch (_) {}
        },

        cancel() {
            if (pendingStatusChange?.selectEl) {
                const prev = pendingStatusChange.prevStatus;
                const norm = (prev === 'pending' || prev === 'new') ? 'new' : (prev === 'confirmed' ? 'processing' : (prev === 'cancelled' ? 'canceled' : prev));
                pendingStatusChange.selectEl.value = norm;
            }
            pendingStatusChange = null;
            const m = document.getElementById('statusReasonModal');
            if (m) {
                m.classList.add('hidden');
                m.style.display = 'none';
            }
            try { document.body.style.overflow = ''; } catch (_) {}
        },

        submit(fallbackExecuteFn) {
            if (!pendingStatusChange) return;

            const selectedReason = document.querySelector('input[name="status_reason_choice"]:checked')?.value || '';
            const customNote = document.getElementById('statusCustomNote')?.value?.trim() || '';
            const finalReason = customNote ? (selectedReason ? `${selectedReason} - ${customNote}` : customNote) : selectedReason;

            const { orderId, newStatus, selectEl, executeFn } = pendingStatusChange;
            const m = document.getElementById('statusReasonModal');
            if (m) {
                m.classList.add('hidden');
                m.style.display = 'none';
            }
            try { document.body.style.overflow = ''; } catch (_) {}
            pendingStatusChange = null;

            const runFn = executeFn || fallbackExecuteFn;
            if (typeof runFn === 'function') {
                runFn(orderId, newStatus, finalReason, selectEl);
            }
        }
    };

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const m = document.getElementById('statusReasonModal');
            if (m && !m.classList.contains('hidden')) StatusReasonModal.cancel();
        }
    });

    ['click', 'touchend'].forEach(evt => {
        document.getElementById('statusReasonModal')?.addEventListener(evt, (e) => {
            if (e.target.id === 'statusReasonModal') {
                e.preventDefault?.();
                StatusReasonModal.cancel();
            }
        });
    });

    window.StatusReasonModal = StatusReasonModal;
})(window);
