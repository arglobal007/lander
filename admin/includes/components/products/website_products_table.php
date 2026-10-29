<?php
declare(strict_types=1);

/**
 * Enterprise Website Products Table Component Partial
 * @var array $products
 */
?>
<!-- Products Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
            <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3">ছবি ও নাম</th>
                    <th class="px-4 py-3">ক্যাটাগরি ও ব্র্যান্ড</th>
                    <th class="px-4 py-3">মূল্য</th>
                    <th class="px-4 py-3 text-center">স্টক</th>
                    <th class="px-4 py-3 text-center">স্ট্যাটাস</th>
                    <th class="px-4 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">কোনো প্রোডাক্ট পাওয়া যায়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="<?= htmlspecialchars((string)($p['thumbnail_url'] ?: 'https://placehold.co/80x80?text=No+Image')) ?>" class="w-12 h-12 object-cover rounded-lg border border-gray-200 bg-gray-50 flex-shrink-0" alt="">
                                    <div>
                                        <p class="font-bold text-gray-900 line-clamp-1"><?= htmlspecialchars((string)$p['name']) ?></p>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[11px] font-mono text-gray-500"><?= htmlspecialchars((string)($p['sku'] ?? 'N/A')) ?></span>
                                            <?php if (!empty($p['is_flash_sale'])): ?>
                                                <span class="px-1.5 py-0.2 bg-rose-100 text-rose-700 text-[10px] font-bold rounded">ফ্ল্যাশ সেল</span>
                                            <?php endif; ?>
                                            <?php if (!empty($p['badge'])): ?>
                                                <span class="px-1.5 py-0.2 bg-indigo-50 text-indigo-700 text-[10px] font-bold rounded"><?= htmlspecialchars((string)$p['badge']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-xs font-medium"><?= htmlspecialchars((string)($p['category_name'] ?? 'অন্যান্য')) ?></span>
                                <?php if (!empty($p['brand_name'])): ?>
                                    <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-certificate text-[10px] text-amber-500"></i> <?= htmlspecialchars((string)$p['brand_name']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900">৳<?= number_format((float)($p['sale_price'] ?: $p['regular_price'])) ?></div>
                                <?php if (!empty($p['sale_price']) && (float)$p['regular_price'] > (float)$p['sale_price']): ?>
                                    <div class="text-xs text-gray-400 line-through">৳<?= number_format((float)$p['regular_price']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 text-xs font-bold rounded <?= (int)$p['stock_quantity'] <= 5 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
                                    <?= (int)$p['stock_quantity'] ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <form method="POST" class="inline">
                                    <?= baby_katha_csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="status" value="<?= htmlspecialchars((string)$p['status']) ?>">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold rounded-full border transition <?= $p['status'] === 'Published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-600 border-gray-300 hover:bg-gray-200' ?>">
                                        <?= $p['status'] === 'Published' ? '✓ Published' : 'Draft' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="../product.php?id=<?= (int)$p['id'] ?>" target="_blank" class="p-1.5 text-gray-500 hover:text-blue-600 rounded transition" title="সাইটে দেখুন"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    <a href="website_product_edit.php?id=<?= (int)$p['id'] ?>" class="p-1.5 text-gray-500 hover:text-orange-600 rounded transition" title="এডিট করুন"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <form method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত যে এই প্রোডাক্টটি ট্র্যাশে সরাতে চান?');" class="inline">
                                        <?= baby_katha_csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded transition" title="মুছে ফেলুন"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
