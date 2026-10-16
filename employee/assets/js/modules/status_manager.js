/**
 * Status Manager Module for Employee Portal - FAANG Grade Workflow
 * Handles hold/cancellation modal selection, preset reasons, and zero-downtime updates.
 */

let pendingStatusChange = null;

const STATUS_BADGE_CLASSES = {
    new: ['bg-amber-50', 'text-amber-800', 'border-amber-300'],
    pending: ['bg-amber-50', 'text-amber-800', 'border-amber-300'],
    processing: ['bg-indigo-50', 'text-indigo-800', 'border-indigo-300'],
    on_hold: ['bg-orange-50', 'text-orange-800', 'border-orange-300'],
    canceled: ['bg-rose-50', 'text-rose-800', 'border-rose-300']
};

const ALL_BADGE_CLASSES = Object.values(STATUS_BADGE_CLASSES).flat();

function handleStatusChange(orderId, newStatus, selectEl) {
    const prevStatus = selectEl?.getAttribute('data-prev-status') || selectEl?.value || 'new';
    const targetStatus = String(newStatus).toLowerCase();

    const allowed = ['new', 'pending', 'processing', 'confirmed', 'on_hold', 'hold', 'canceled', 'cancelled'];
    if (!allowed.includes(targetStatus)) {
        if (typeof showToast === 'function') {
            showToast('কর্মীদের জন্য শুধুমাত্র নিউ অর্ডার, কনফার্ম, অন হোল্ড ও ক্যানসেল অনুমোদিত।', 'error');
        }
        if (selectEl) selectEl.value = prevStatus;
        return;
    }

    if (targetStatus === 'on_hold' || targetStatus === 'hold' || targetStatus === 'canceled' || targetStatus === 'cancelled') {
        openStatusModal(orderId, targetStatus, selectEl, prevStatus);
    } else {
        executeStatusUpdate(orderId, targetStatus === 'new' ? 'new' : targetStatus, '', selectEl);
    }
}

function openStatusModal(orderId, newStatus, selectEl, prevStatus) {
    const modal = document.getElementById('statusReasonModal');
    if (!modal) {
        executeStatusUpdate(orderId, newStatus, '', selectEl);
        return;
    }

    const isHold = (newStatus === 'on_hold' || newStatus === 'hold');
    const typeKey = isHold ? 'on_hold' : 'canceled';
    pendingStatusChange = { orderId, newStatus: typeKey, selectEl, prevStatus };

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
    if (noteInput) {
        noteInput.value = '';
    }

    modal.classList.remove('hidden');
}

function cancelStatusModal() {
    if (pendingStatusChange?.selectEl) {
        pendingStatusChange.selectEl.value = pendingStatusChange.prevStatus;
    }
    pendingStatusChange = null;
    document.getElementById('statusReasonModal')?.classList.add('hidden');
}

function submitStatusWithReason() {
    if (!pendingStatusChange) return;

    const selectedReason = document.querySelector('input[name="status_reason_choice"]:checked')?.value || '';
    const customNote = document.getElementById('statusCustomNote')?.value?.trim() || '';
    const finalReason = customNote ? (selectedReason ? `${selectedReason} - ${customNote}` : customNote) : selectedReason;

    const { orderId, newStatus, selectEl } = pendingStatusChange;
    document.getElementById('statusReasonModal')?.classList.add('hidden');
    pendingStatusChange = null;

    executeStatusUpdate(orderId, newStatus, finalReason, selectEl);
}

function executeStatusUpdate(orderId, newStatus, reasonNote, selectEl) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || (typeof window.csrfToken !== 'undefined' ? window.csrfToken : '');
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', newStatus);
    formData.append('note', reasonNote);
    formData.append('csrf_token', token);

    const prevStatus = selectEl?.getAttribute('data-prev-status') || selectEl?.value || 'new';

    // ★ Instant Optimistic UI Update (0ms visual feedback)
    if (selectEl) {
        selectEl.value = newStatus;
        ALL_BADGE_CLASSES.forEach(cls => selectEl.classList.remove(cls));
        const optimisticClasses = STATUS_BADGE_CLASSES[newStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
        optimisticClasses.forEach(cls => selectEl.classList.add(cls));
        selectEl.classList.add('animate-pulse', 'ring-2', 'ring-orange-400');
    }

    fetch('ajax_update_status.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(d => {
            if (selectEl) {
                selectEl.classList.remove('animate-pulse', 'ring-2', 'ring-orange-400');
            }
            if (d.success) {
                if (selectEl) {
                    selectEl.setAttribute('data-prev-status', newStatus);
                    ALL_BADGE_CLASSES.forEach(cls => selectEl.classList.remove(cls));
                    const newClasses = STATUS_BADGE_CLASSES[newStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                    newClasses.forEach(cls => selectEl.classList.add(cls));
                }

                if (typeof showToast === 'function') {
                    showToast('অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!', 'success');
                }
                if (typeof playOrderChime === 'function') {
                    playOrderChime();
                }

                if (window.OrderSyncBus) {
                    window.OrderSyncBus.broadcast('order_status_changed', { orderId, newStatus });
                }

                // If currently inside a specific filter view (e.g. pending/new), dim row
                const urlParams = new URLSearchParams(window.location.search);
                const activeFilter = urlParams.get('status');
                if (activeFilter && activeFilter !== 'all' && activeFilter !== newStatus) {
                    const rowCard = selectEl?.closest('[data-order-id]');
                    if (rowCard) {
                        rowCard.style.transition = 'all 0.4s ease-out';
                        rowCard.style.opacity = '0.35';
                        rowCard.style.filter = 'grayscale(80%)';
                    }
                }
            } else {
                // Rollback to previous state on failure
                if (selectEl) {
                    selectEl.value = prevStatus;
                    ALL_BADGE_CLASSES.forEach(cls => selectEl.classList.remove(cls));
                    const rollbackClasses = STATUS_BADGE_CLASSES[prevStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                    rollbackClasses.forEach(cls => selectEl.classList.add(cls));
                }
                if (typeof showToast === 'function') {
                    showToast(d.message || 'স্ট্যাটাস আপডেট ব্যর্থ হয়েছে', 'error');
                }
            }
        })
        .catch(() => {
            // Rollback to previous state on network error
            if (selectEl) {
                selectEl.classList.remove('animate-pulse', 'ring-2', 'ring-orange-400');
                selectEl.value = prevStatus;
                ALL_BADGE_CLASSES.forEach(cls => selectEl.classList.remove(cls));
                const rollbackClasses = STATUS_BADGE_CLASSES[prevStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                rollbackClasses.forEach(cls => selectEl.classList.add(cls));
            }
            if (typeof showToast === 'function') {
                showToast('নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।', 'error');
            }
        });
}

// Global modal backdrop close & ESC key listener
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const m = document.getElementById('statusReasonModal');
        if (m && !m.classList.contains('hidden')) {
            cancelStatusModal();
        }
    }
});

document.getElementById('statusReasonModal')?.addEventListener('click', (e) => {
    if (e.target.id === 'statusReasonModal') {
        cancelStatusModal();
    }
});
