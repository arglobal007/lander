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

function normalizeStatusValue(status) {
    const s = String(status || '').toLowerCase().trim();
    if (s === 'pending' || s === 'new') return 'new';
    if (s === 'confirmed' || s === 'processing') return 'processing';
    if (s === 'hold' || s === 'on_hold') return 'on_hold';
    if (s === 'cancelled' || s === 'canceled') return 'canceled';
    return s || 'new';
}

function handleStatusChange(orderId, newStatus, selectEl) {
    const rawPrev = selectEl?.getAttribute('data-prev-status') || selectEl?.value || 'new';
    const prevStatus = normalizeStatusValue(rawPrev);
    const targetStatus = normalizeStatusValue(newStatus);

    const allowed = ['new', 'processing', 'on_hold', 'canceled'];
    if (!allowed.includes(targetStatus)) {
        if (typeof showToast === 'function') {
            showToast('কর্মীদের জন্য শুধুমাত্র নিউ অর্ডার, কনফার্ম, অন হোল্ড ও ক্যানসেল অনুমোদিত।', 'error');
        }
        if (selectEl) selectEl.value = prevStatus;
        return;
    }

    if (targetStatus === 'on_hold' || targetStatus === 'canceled') {
        openStatusModal(orderId, targetStatus, selectEl, prevStatus);
    } else {
        executeStatusUpdate(orderId, targetStatus, '', selectEl);
    }
}

function openStatusModal(orderId, newStatus, selectEl, prevStatus) {
    window.StatusReasonModal?.open(orderId, newStatus, selectEl, prevStatus, (id, st, note, el) => executeStatusUpdate(id, st, note, el));
}

function cancelStatusModal() {
    window.StatusReasonModal?.cancel();
}

function submitStatusWithReason() {
    window.StatusReasonModal?.submit((id, st, note, el) => executeStatusUpdate(id, st, note, el));
}

function executeStatusUpdate(orderId, newStatus, reasonNote, selectEl) {
    const normTarget = normalizeStatusValue(newStatus);
    const rawPrev = selectEl?.getAttribute('data-prev-status') || selectEl?.value || 'new';
    const prevStatus = normalizeStatusValue(rawPrev);

    const token = document.querySelector('meta[name="csrf-token"]')?.content || (typeof window.csrfToken !== 'undefined' ? window.csrfToken : '');
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', normTarget);
    formData.append('note', reasonNote);
    formData.append('csrf_token', token);

    // Find all matching selects for this order (desktop table row + mobile card)
    const matchingSelects = Array.from(document.querySelectorAll(`select[onchange*="handleStatusChange(${orderId},"]`));
    if (selectEl && !matchingSelects.includes(selectEl)) {
        matchingSelects.push(selectEl);
    }

    // ★ Instant Optimistic UI Update (0ms visual feedback across both desktop & mobile)
    matchingSelects.forEach(sel => {
        sel.value = normTarget;
        ALL_BADGE_CLASSES.forEach(cls => sel.classList.remove(cls));
        const optimisticClasses = STATUS_BADGE_CLASSES[normTarget] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
        optimisticClasses.forEach(cls => sel.classList.add(cls));
        sel.classList.add('animate-pulse', 'ring-2', 'ring-orange-400');
    });

    fetch('ajax_update_status.php', { method: 'POST', body: formData })
        .then(async r => {
            const text = await r.text();
            try {
                return JSON.parse(text);
            } catch (err) {
                console.error('[status_manager] ajax_update_status.php non-JSON response:', text, err);
                throw new Error('সার্ভার থেকে সঠিক তথ্য পাওয়া যায়নি (' + r.status + ')');
            }
        })
        .then(d => {
            matchingSelects.forEach(sel => {
                sel.classList.remove('animate-pulse', 'ring-2', 'ring-orange-400');
            });

            if (d.success) {
                const confirmedStatus = normalizeStatusValue(d.new_status || normTarget);
                matchingSelects.forEach(sel => {
                    sel.setAttribute('data-prev-status', confirmedStatus);
                    sel.value = confirmedStatus;
                    ALL_BADGE_CLASSES.forEach(cls => sel.classList.remove(cls));
                    const newClasses = STATUS_BADGE_CLASSES[confirmedStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                    newClasses.forEach(cls => sel.classList.add(cls));
                });

                if (typeof showToast === 'function') {
                    showToast('অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!', 'success');
                }
                if (typeof playOrderChime === 'function') {
                    playOrderChime();
                }

                if (window.OrderSyncBus) {
                    window.OrderSyncBus.broadcast('order_status_changed', { orderId, newStatus: confirmedStatus });
                }

                // If currently inside a specific filter view (e.g. pending/new), dim row
                const urlParams = new URLSearchParams(window.location.search);
                const activeFilter = urlParams.get('status');
                if (activeFilter && activeFilter !== 'all' && activeFilter !== confirmedStatus) {
                    const rowCards = document.querySelectorAll(`[data-order-id="${orderId}"]`);
                    rowCards.forEach(card => {
                        card.style.transition = 'all 0.4s ease-out';
                        card.style.opacity = '0.35';
                        card.style.filter = 'grayscale(80%)';
                    });
                }
            } else {
                console.error('[status_manager] Status update rejected:', d);
                // Rollback to previous state on failure
                matchingSelects.forEach(sel => {
                    sel.value = prevStatus;
                    ALL_BADGE_CLASSES.forEach(cls => sel.classList.remove(cls));
                    const rollbackClasses = STATUS_BADGE_CLASSES[prevStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                    rollbackClasses.forEach(cls => sel.classList.add(cls));
                });
                if (typeof showToast === 'function') {
                    showToast(d.message || 'স্ট্যাটাস আপডেট ব্যর্থ হয়েছে', 'error');
                }
            }
        })
        .catch((err) => {
            console.error('[status_manager Network Error]', err);
            // Rollback to previous state on network error
            matchingSelects.forEach(sel => {
                sel.classList.remove('animate-pulse', 'ring-2', 'ring-orange-400');
                sel.value = prevStatus;
                ALL_BADGE_CLASSES.forEach(cls => sel.classList.remove(cls));
                const rollbackClasses = STATUS_BADGE_CLASSES[prevStatus] || ['bg-gray-50', 'text-gray-700', 'border-gray-300'];
                rollbackClasses.forEach(cls => sel.classList.add(cls));
            });
            if (typeof showToast === 'function') {
                showToast(err.message || 'নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।', 'error');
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
