/**
 * Admin Checkout Settings Controller
 * Handles Create/Edit/Delete Checkout Profile modals and TomSelect product picker.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const profileModal = document.getElementById('profileModal');
        const deleteModal = document.getElementById('deleteModal');
        const profileForm = document.getElementById('profileForm');
        const profileModalTitle = document.getElementById('profileModalTitle');
        const profileIdField = document.getElementById('profileIdField');
        const profileNameField = document.getElementById('profileNameField');
        const slugField = document.getElementById('slugField');
        const chargeInsideField = document.getElementById('chargeInsideField');
        const chargeOutsideField = document.getElementById('chargeOutsideField');
        const isFreeDeliveryField = document.getElementById('isFreeDeliveryField');
        const productsSelect = document.getElementById('productsSelect');
        const deleteProfileIdField = document.getElementById('deleteProfileIdField');
        const deleteProfileName = document.getElementById('deleteProfileName');
        const createBtn = document.getElementById('createProfileBtn');

        let tsInstance = null;
        if (productsSelect && typeof window.TomSelect === 'function') {
            tsInstance = new window.TomSelect(productsSelect, {
                plugins: ['remove_button'],
                maxItems: null,
                placeholder: 'প্রোডাক্ট সার্চ করে সিলেক্ট করুন...'
            });
        }

        function setSelectedProducts(ids) {
            const strIds = (ids || []).map(String);
            if (tsInstance) {
                tsInstance.clear(true);
                strIds.forEach((id) => tsInstance.addItem(id, true));
            } else if (productsSelect) {
                Array.from(productsSelect.options).forEach((opt) => {
                    opt.selected = strIds.includes(String(opt.value));
                });
            }
        }

        function openModal(modalEl) {
            if (!modalEl) return;
            modalEl.classList.remove('hidden');
            modalEl.classList.add('flex');
        }

        function closeModal(modalEl) {
            if (!modalEl) return;
            modalEl.classList.add('hidden');
            modalEl.classList.remove('flex');
        }

        createBtn?.addEventListener('click', function () {
            if (profileForm) profileForm.reset();
            if (profileModalTitle) profileModalTitle.textContent = 'নতুন চেকআউট প্রোফাইল তৈরি করুন';
            if (profileIdField) profileIdField.value = '';
            if (chargeInsideField) chargeInsideField.value = '60';
            if (chargeOutsideField) chargeOutsideField.value = '120';
            if (isFreeDeliveryField) isFreeDeliveryField.checked = false;
            setSelectedProducts([]);
            openModal(profileModal);
        });

        document.addEventListener('click', async function (e) {
            const editBtn = e.target.closest('.profile-edit-btn');
            if (editBtn) {
                let data = {};
                try {
                    data = JSON.parse(editBtn.getAttribute('data-profile') || '{}');
                } catch (_) {}
                if (profileModalTitle) profileModalTitle.textContent = 'চেকআউট প্রোফাইল এডিট করুন';
                if (profileIdField) profileIdField.value = String(data.id || '');
                if (profileNameField) profileNameField.value = data.profile_name || '';
                if (slugField) slugField.value = data.slug || '';
                if (chargeInsideField) chargeInsideField.value = String(data.delivery_charge_inside ?? 60);
                if (chargeOutsideField) chargeOutsideField.value = String(data.delivery_charge_outside ?? 120);
                if (isFreeDeliveryField) isFreeDeliveryField.checked = Boolean(Number(data.is_free_delivery || 0));
                setSelectedProducts([]);
                openModal(profileModal);

                const csrfInput = profileForm?.querySelector('input[name="csrf_token"]');
                if (data.id && csrfInput) {
                    try {
                        const fd = new FormData();
                        fd.append('action', 'fetch_profile_products');
                        fd.append('profile_id', String(data.id));
                        fd.append('csrf_token', csrfInput.value);
                        const res = await fetch('checkout_settings.php', { method: 'POST', body: fd });
                        const json = await res.json();
                        if (json && json.success && Array.isArray(json.product_ids)) {
                            setSelectedProducts(json.product_ids);
                        }
                    } catch (_) {}
                }
                return;
            }

            const delBtn = e.target.closest('.profile-delete-btn');
            if (delBtn) {
                const pid = delBtn.getAttribute('data-profile-id') || '';
                const pname = delBtn.getAttribute('data-profile-name') || 'এই প্রোফাইল';
                if (deleteProfileIdField) deleteProfileIdField.value = pid;
                if (deleteProfileName) deleteProfileName.textContent = `আপনি কি নিশ্চিতভাবে "${pname}" প্রোফাইলটি মুছে ফেলতে চান?`;
                openModal(deleteModal);
                return;
            }

            if (e.target.closest('.modal-close') || e.target === profileModal) {
                closeModal(profileModal);
            }
            if (e.target.closest('.delete-modal-close') || e.target === deleteModal) {
                closeModal(deleteModal);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModal(profileModal);
                closeModal(deleteModal);
            }
        });
    });
})();
