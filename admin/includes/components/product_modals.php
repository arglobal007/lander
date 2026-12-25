<?php
declare(strict_types=1);

/**
 * Product Modals Component
 * Renders Add/Edit Product Modal (#productModal) and Delete Confirmation Modal (#deleteModal).
 *
 * FAANG Modular Architecture - khajurabazar.store
 */
?>

<!-- Add / Edit Product Modal -->
<div id="productModal" class="fixed inset-0 z-[9999] hidden items-center justify-center p-3 sm:p-4">
    <div class="modal-backdrop-close fixed inset-0 bg-gray-900/60 backdrop-blur-xs"></div>
    <div class="relative w-full max-w-3xl max-h-[94vh] flex flex-col rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="flex items-start justify-between px-4 sm:px-6 pt-3.5 sm:pt-4 pb-2.5 border-b border-gray-100 shrink-0 bg-white">
            <div>
                <h2 id="productModalTitle" class="text-lg sm:text-xl font-semibold text-gray-900">Add New Product</h2>
                <p class="text-xs sm:text-sm text-gray-500">Upload product details, pricing, and availability.</p>
            </div>
            <button type="button" class="product-modal-close text-gray-400 hover:text-gray-600 p-1 cursor-pointer">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="productForm" method="POST" enctype="multipart/form-data" class="flex-1 min-h-0 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-3 space-y-3">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" id="productAction" value="create_product">
            <input type="hidden" name="product_id" id="productId" value="">
            <input type="hidden" name="existing_image" id="existingImage" value="">

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productName" class="text-sm font-medium text-gray-700">Product Name</label>
                    <input id="productName"
                           name="name"
                           type="text"
                           autocomplete="off"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="productSku" class="text-sm font-medium text-gray-700">SKU</label>
                    <input id="productSku"
                           name="sku"
                           type="text"
                           autocomplete="off"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productCategory" class="text-sm font-medium text-gray-700">Category</label>
                    <select id="productCategory"
                            name="category_id"
                            autocomplete="off"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Unassigned</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo (int)$category['id']; ?>">
                                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($categories)): ?>
                        <p class="mt-2 text-xs text-red-600">No categories found. Create categories first.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="productStatus" class="text-sm font-medium text-gray-700">Status</label>
                    <select id="productStatus"
                            name="status"
                            autocomplete="off"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <?php foreach ($productStatuses as $statusKey => $statusLabel): ?>
                            <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label for="productDescription" class="text-sm font-medium text-gray-700">Description</label>
                <textarea id="productDescription"
                          name="description"
                          rows="4"
                          autocomplete="off"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="productSizes" class="text-sm font-medium text-gray-700">Size Options (one per line)</label>
                <textarea id="productSizes"
                          name="size_options_raw"
                          rows="4"
                          autocomplete="off"
                          placeholder="0-3 Months | s&#10;3-15 Months | m&#10;15-36 Months | l"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
                <p class="mt-1 text-xs text-gray-500">
                    Define each size on its own line using <strong>Label</strong> or <strong>Label | value</strong>. The value is optional and can be a short code like <code>m</code> or <code>l</code>.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productPrice" class="text-sm font-medium text-gray-700">Price (<?php echo htmlspecialchars($currencyCode, ENT_QUOTES, 'UTF-8'); ?>)</label>
                    <input id="productPrice"
                           name="price"
                           type="number"
                           step="0.01"
                           min="0"
                           autocomplete="off"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="productStock" class="text-sm font-medium text-gray-700">Stock Quantity</label>
                    <input id="productStock"
                           name="stock_quantity"
                           type="number"
                           min="0"
                           autocomplete="off"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-700" for="productImage">Product Image</label>
                    <input id="productImage"
                           name="image"
                           type="file"
                           accept="image/*"
                           class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-600 hover:file:bg-indigo-100">
                    <p class="mt-1 text-xs text-gray-500">Accepted formats: JPG, PNG, GIF, WEBP. Max 5MB.</p>
                </div>
                <div id="productImagePreviewWrapper" class="hidden">
                    <span class="text-sm font-medium text-gray-700">Preview</span>
                    <div class="mt-2 h-32 w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                        <img id="productImagePreview" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'/%3E" alt="Product preview" class="h-full w-full rounded-lg object-cover">
                    </div>
                </div>
            </div>

            </div>
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3 sm:py-4 border-t border-gray-100 bg-gray-50/70 shrink-0">
                <button type="button" id="copyModalProductBtn" class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200 transition cursor-pointer" title="এই প্রোডাক্টের বিবরণ কপি করুন">
                    <i class="fa-regular fa-copy"></i> <span>বিবরণ কপি</span>
                </button>
                <div class="flex items-center gap-3 ml-auto">
                    <button type="button" class="product-modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        Save Product
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Delete Product Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-[9999] hidden items-center justify-center p-4">
    <div class="modal-backdrop-close absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Delete Product</h2>
                <p class="text-sm text-gray-500">This action permanently removes the product from the catalog.</p>
            </div>
            <button type="button" class="delete-modal-close text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            Are you sure you want to delete <span id="deleteProductName" class="font-semibold"></span>?
        </div>
        <form id="deleteProductForm" method="POST" class="mt-6 space-y-4">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="delete_product">
            <input type="hidden" name="product_id" id="deleteProductId" value="">
            <div class="flex items-center justify-end gap-3">
                <button type="button" class="delete-modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                    Delete
                </button>
            </div>
        </form>
    </div>
</div>
