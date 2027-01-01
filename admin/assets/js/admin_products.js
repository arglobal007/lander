/**
 * Admin Products Hub Client Controller
 * Handles add/edit modals, image preview, deletion confirmation, and form safeguards.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.389.0
 */

function initAdminProducts() {
    'use strict';
    const $ = id => document.getElementById(id);
    const productModal = $('productModal');
    if (!productModal || productModal.dataset.productsBound) return;
    productModal.dataset.productsBound = '1';
    const productForm = $('productForm'), productActionField = $('productAction');
    const productIdField = $('productId'), existingImageField = $('existingImage'), productModalTitle = $('productModalTitle');
    const productImageInput = $('productImage'), productImagePreview = $('productImagePreview'), productImagePreviewWrapper = $('productImagePreviewWrapper');
    const productSizesInput = $('productSizes'), addProductBtn = $('addProductBtn'), deleteModal = $('deleteModal');
    const deleteProductName = $('deleteProductName'), deleteProductId = $('deleteProductId'), deleteProductForm = $('deleteProductForm');

    const baseUrl = (window.ADMIN_PRODUCTS_CONFIG?.baseUrl) ? window.ADMIN_PRODUCTS_CONFIG.baseUrl.replace(/\/+$/, '') : window.location.origin;

    const toggleModal = (modalEl, open) => {
        if (!modalEl) return;
        modalEl.classList.toggle('hidden', !open);
        modalEl.classList.toggle('flex', open);
        document.body.classList.toggle('overflow-hidden', open);
    };
    const closeModal = modalEl => toggleModal(modalEl, false);
    const openModal = modalEl => toggleModal(modalEl, true);

    const clearPreview = () => {
        if (productImagePreviewWrapper) productImagePreviewWrapper.classList.add('hidden');
        if (productImagePreview) productImagePreview.src = '';
    };

    const setPreview = (path) => {
        if (!path) return clearPreview();
        const isAbs = path.startsWith('http://') || path.startsWith('https://');
        if (productImagePreview) productImagePreview.src = isAbs ? path : `${baseUrl}/${path.replace(/^\/+/, '')}`;
        if (productImagePreviewWrapper) productImagePreviewWrapper.classList.remove('hidden');
    };

    const resetForm = () => {
        productForm?.reset();
        if (productActionField) productActionField.value = 'create_product';
        if (productIdField) productIdField.value = '';
        if (existingImageField) existingImageField.value = '';
        if (productSizesInput) productSizesInput.value = '';
        clearPreview();
    };

    const copyModalProductBtn = $('copyModalProductBtn');

    const openCreateModal = () => {
        resetForm();
        if (copyModalProductBtn) copyModalProductBtn.classList.add('hidden');
        if (productModalTitle) productModalTitle.textContent = 'Add New Product';
        openModal(productModal);
        $('productName')?.focus();
    };

    const openEditModal = (btn) => {
        resetForm();
        if (productActionField) productActionField.value = 'update_product';
        if (productModalTitle) productModalTitle.textContent = 'Edit Product';

        const fields = [
            [productIdField, 'id'], [$('productName'), 'name'], [$('productSku'), 'sku'],
            [$('productCategory'), 'category'], [$('productDescription'), 'description'],
            [$('productPrice'), 'price'], [$('productStock'), 'stock'], [$('productStatus'), 'status'],
            [productSizesInput, 'sizes'], [existingImageField, 'image']
        ];
        fields.forEach(([el, key]) => { if (el) el.value = btn.dataset[key] || ''; });
        setPreview(btn.dataset.image || '');

        if (copyModalProductBtn) {
            copyModalProductBtn.classList.remove('hidden');
            copyModalProductBtn.onclick = (e) => {
                const name = $('productName')?.value?.trim() || '';
                const sku = $('productSku')?.value?.trim() || '';
                const price = $('productPrice')?.value?.trim() || '';
                const stock = Number($('productStock')?.value || 0);
                const sizes = productSizesInput?.value?.trim() || '';
                const desc = $('productDescription')?.value?.trim() || '';
                const text = [
                    `🛍️ প্রোডাক্ট: ${name}`,
                    `💰 বিক্রয় মূল্য: ৳${price}`,
                    `📦 SKU: ${sku}`,
                    `📊 স্টক: ${stock > 0 ? `ইন-স্টক (${stock} টি)` : 'স্টক আউট'}`,
                    sizes ? `📏 সাইজ/ভ্যারিয়েন্ট: ${sizes}` : '',
                    desc ? `📝 বিবরণ: ${desc}` : '',
                    '🚚 ক্যাশ অন ডেলিভারি (পণ্য দেখে মূল্য পরিশোধ) সুবিধা রয়েছে।'
                ].filter(Boolean).join('\n');
                window.copyToClipboard?.(text, copyModalProductBtn, e);
            };
        }

        openModal(productModal);
    };

    const openDeleteModal = (btn) => {
        if (deleteProductId) deleteProductId.value = btn.dataset.id || '';
        if (deleteProductName) deleteProductName.textContent = btn.dataset.name || 'this product';
        openModal(deleteModal);
    };

    document.querySelectorAll('.product-modal-close').forEach(b => b.addEventListener('click', () => closeModal(productModal)));
    document.querySelectorAll('.delete-modal-close').forEach(b => b.addEventListener('click', () => closeModal(deleteModal)));

    [productModal, deleteModal].forEach(m => m?.addEventListener('click', e => {
        if (e.target === m || e.target.classList.contains('modal-backdrop-close')) closeModal(m);
    }));
    if (!window.__adminProductsEscapeBound) {
        window.__adminProductsEscapeBound = true;
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeModal(document.getElementById('productModal'));
                closeModal(document.getElementById('deleteModal'));
            }
        });
    }

    const filterProducts = () => {
        const q = ($('productSearchInput')?.value || '').trim().toLowerCase();
        const catId = $('productCategoryFilter')?.value || '';
        const st = $('productStatusFilter')?.value || '';
        const rows = document.querySelectorAll('.product-table-row');
        const cards = document.querySelectorAll('.product-card-item');
        const totalCount = rows.length || cards.length;
        let visibleCount = 0;

        const matches = (el) => {
            const okQ = !q || el.textContent.toLowerCase().includes(q);
            const okCat = !catId || (catId === '__unassigned' ? !(el.dataset.categoryId || '') : (el.dataset.categoryId || '') === catId);
            const okSt = !st || (el.dataset.status || '') === st;
            return okQ && okCat && okSt;
        };

        rows.forEach(r => { const ok = matches(r); r.style.display = ok ? '' : 'none'; if (ok) visibleCount++; });
        cards.forEach(c => { const ok = matches(c); c.style.display = ok ? '' : 'none'; if (!rows.length && ok) visibleCount++; });
        const cnt = $('productSearchCount');
        if (cnt) cnt.textContent = (q || catId || st) ? `${visibleCount}টি পাওয়া গেছে` : `মোট ${totalCount}টি প্রোডাক্ট`;
    };
    $('productSearchInput')?.addEventListener('input', filterProducts);
    $('productCategoryFilter')?.addEventListener('change', filterProducts);
    $('productStatusFilter')?.addEventListener('change', filterProducts);

    addProductBtn?.addEventListener('click', openCreateModal);
    document.querySelectorAll('.edit-product-btn').forEach(b => b.addEventListener('click', () => openEditModal(b)));
    document.querySelectorAll('.delete-product-btn').forEach(b => b.addEventListener('click', () => openDeleteModal(b)));

    productImageInput?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file) { if (!existingImageField?.value) clearPreview(); return; }
        const reader = new FileReader();
        reader.onload = e => {
            if (productImagePreview) productImagePreview.src = e.target?.result || '';
            if (productImagePreviewWrapper) productImagePreviewWrapper.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    const attachSubmitSpinner = (form, label) => {
        form?.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-2"></i>${label}`; }
        });
    };
    attachSubmitSpinner(productForm, 'Saving...');
    attachSubmitSpinner(deleteProductForm, 'Deleting...');

    if (!window.__adminProductsCopyBound) {
        window.__adminProductsCopyBound = true;
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.copy-product-btn');
            if (btn && btn.dataset.copy) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof window.copyToClipboard === 'function') {
                    window.copyToClipboard(btn.dataset.copy, btn, e);
                } else if (navigator.clipboard?.writeText) {
                    navigator.clipboard.writeText(btn.dataset.copy).then(() => {
                        const orig = btn.innerHTML;
                        btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span>কপি হয়েছে!</span>';
                        setTimeout(() => { btn.innerHTML = orig; }, 1600);
                    });
                }
            }
        });
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAdminProducts);
else initAdminProducts();
