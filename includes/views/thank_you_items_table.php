<?php
declare(strict_types=1);

/**
 * Thank You - Order Details Itemized Table
 * Modular partial rendering purchased line items and product thumbnails.
 * Global Rule 3: < 45 lines.
 */
?>
                <!-- Order Details Itemized Table -->
                <section>
                    <h2 class="font-heading text-xl font-semibold text-[var(--secondary-color)] mb-4" data-i18n="order_summary_heading">
                        <?= lander_t('order_summary_heading', 'Order Details', 'আপনার অর্ডারের বিবরণ') ?>
                    </h2>
                    <div class="border border-[var(--border-color)] rounded-lg overflow-hidden">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold" data-i18n="th_product"><?= lander_t('th_product', 'Product', 'পণ্য') ?></th>
                                    <th class="px-4 py-3 text-right font-semibold" data-i18n="th_price"><?= lander_t('th_price', 'Price', 'মূল্য') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--border-color)]">
                                <?php foreach ($products as $product): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="p-4">
                                             <div class="flex items-center gap-4">
                                                <?php if (!empty($product['image_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" width="56" height="56" loading="lazy" decoding="async" class="h-14 w-14 rounded-md object-cover border border-gray-200">
                                                <?php endif; ?>
                                                <div>
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></p>
                                                    <p class="text-gray-500"><span data-i18n="qty_label"><?= lander_t('qty_label', 'Qty:', 'পরিমাণ:') ?></span> <?php echo htmlspecialchars((string)$product['quantity']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4 text-right font-semibold text-gray-800"><?php echo $formatCurrency($product['line_total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
