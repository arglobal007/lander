/**
 * Checkout Settings & Offer Builder Modal Logic
 * Handles TomSelect, dynamic product loading, and CRUD modal toggles.
 * Strictly < 150 lines (Rule 3).
 */
(function () {
    const profileModal = document.getElementById('profileModal');
    const deleteModal = document.getElementById('deleteModal');
    const profileForm = document.getElementById('profileForm');
    const profileIdField = document.getElementById('profileIdField');
    const profileNameField = document.getElementById('profileNameField');
    const slugField = document.getElementById('slugField');
    const chargeInsideField = document.getElementById('chargeInsideField');
    const chargeOutsideField = document.getElementById('chargeOutsideField');
    const isFreeDeliveryField = document.getElementById('isFreeDeliveryField');
    const deleteProfileName = document.getElementById('deleteProfileName');
    const deleteProfileIdField = document.getElementById('deleteProfileIdField');
    const productsSelect = document.getElementById('productsSelect');
    const csrfToken = window._checkoutCsrfToken || '';

    let tomSelectInstance = null;
    if (productsSelect && window.TomSelect) {
        tomSelectInstance = new TomSelect(productsSelect, {
            plugins: ['remove_button', 'clear_button'],
            placeholder: 'প্রোডাক্ট নির্বাচন করুন (নাম বা মূল্য দিয়ে খুঁজুন)...',
            persist: false,
            create: false,
            maxOptions: 500,
            openOnFocus: true,
            maxItems: null
        });
    }

    const toggleModal = (modal, show) => {
        if (!modal) return;
        if (show) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        } else {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }
    };

    const openProfileModal = (mode = 'create', data = null) => {
        if (!profileForm) return;
        profileForm.reset();
        if (tomSelectInstance) {
            tomSelectInstance.clear();
        }
        if (isFreeDeliveryField) {
            isFreeDeliveryField.checked = false;
        }
        const titleEl = document.getElementById('profileModalTitle');
        if (titleEl) {
            titleEl.textContent = mode === 'edit' ? 'প্রোফাইল সম্পাদন (Edit Profile)' : 'নতুন অফার প্রোফাইল তৈরি (Create Profile)';
        }
        if (profileIdField) profileIdField.value = '';

        if (mode === 'edit' && data) {
            if (profileIdField) profileIdField.value = data.id || '';
            if (profileNameField) profileNameField.value = data.profile_name || '';
            if (slugField) slugField.value = data.slug || '';
            if (chargeInsideField) chargeInsideField.value = data.delivery_charge_inside || 60;
            if (chargeOutsideField) chargeOutsideField.value = data.delivery_charge_outside || 120;
            if (isFreeDeliveryField) isFreeDeliveryField.checked = !!data.is_free_delivery;

            fetch('checkout_settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams({
                    action: 'fetch_profile_products',
                    profile_id: data.id || '',
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(payload => {
                if (payload.success && tomSelectInstance) {
                    tomSelectInstance.setValue((payload.product_ids || []).map(String));
                }
            })
            .catch(() => {});
        }

        toggleModal(profileModal, true);
    };

    if (profileForm) {
        profileForm.addEventListener('submit', (e) => {
            if (tomSelectInstance && tomSelectInstance.getValue().length === 0) {
                e.preventDefault();
                alert('অনুগ্রহ করে অফারের জন্য অন্তত ১টি প্রোডাক্ট সিলেক্ট করুন!');
                tomSelectInstance.focus();
                return false;
            }
        });
    }

    const openDeleteModal = (profileId, profileName) => {
        if (deleteProfileIdField) deleteProfileIdField.value = profileId || '';
        if (deleteProfileName) deleteProfileName.textContent = `আপনি কি নিশ্চিতভাবে “${profileName}” প্রোফাইলটি ডিলিট করতে চান?`;
        toggleModal(deleteModal, true);
    };

    document.getElementById('createProfileBtn')?.addEventListener('click', () => openProfileModal('create'));

    document.querySelectorAll('.profile-edit-btn').forEach((button) => {
        button.addEventListener('click', () => {
            const profileData = button.dataset.profile ? JSON.parse(button.dataset.profile) : null;
            openProfileModal('edit', profileData);
        });
    });

    document.querySelectorAll('.profile-delete-btn').forEach((button) => {
        button.addEventListener('click', () => {
            openDeleteModal(button.dataset.profileId, button.dataset.profileName);
        });
    });

    document.querySelectorAll('.modal-close').forEach((button) => {
        button.addEventListener('click', () => toggleModal(profileModal, false));
    });

    document.querySelectorAll('.delete-modal-close').forEach((button) => {
        button.addEventListener('click', () => toggleModal(deleteModal, false));
    });

    profileModal?.addEventListener('click', (event) => {
        if (event.target === profileModal) toggleModal(profileModal, false);
    });
    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) toggleModal(deleteModal, false);
    });
})();
