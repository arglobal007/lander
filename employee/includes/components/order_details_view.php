<?php
declare(strict_types=1);

/**
 * Employee Order Details View Component
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 280 lines (FAANG Modular Rule 3)
 */

if (empty($orderData) || empty($orderData['order'])) return;

$order = $orderData['order'];
$items = $orderData['items'] ?? [];
$notes = $orderData['notes'] ?? [];
$statusKey = strtolower((string)($order['status'] ?? 'pending'));
$orderCode = $order['order_number'] ?: ('#' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT));

$statusMeta = [
    'pending' => ['b' => 'bg-amber-100 text-amber-800 border-amber-300', 'l' => 'নতুন অর্ডার (Pending)'],
    'processing' => ['b' => 'bg-indigo-100 text-indigo-800 border-indigo-300', 'l' => 'কনফার্ম (Confirmed)'],
    'confirmed' => ['b' => 'bg-indigo-100 text-indigo-800 border-indigo-300', 'l' => 'কনফার্ম (Confirmed)'],
    'shipped' => ['b' => 'bg-blue-100 text-blue-800 border-blue-300', 'l' => 'শিপড (Shipped)'],
    'delivered' => ['b' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'l' => 'ডেলিভার্ড (Delivered)'],
    'canceled' => ['b' => 'bg-rose-100 text-rose-800 border-rose-300', 'l' => 'বাতিল (Canceled)'],
    'cancelled' => ['b' => 'bg-rose-100 text-rose-800 border-rose-300', 'l' => 'বাতিল (Canceled)'],
    'on_hold' => ['b' => 'bg-purple-100 text-purple-800 border-purple-300', 'l' => 'অন হোল্ড (On Hold)'],
    'hold' => ['b' => 'bg-purple-100 text-purple-800 border-purple-300', 'l' => 'অন হোল্ড (On Hold)']
];
$badgeClass = $statusMeta[$statusKey]['b'] ?? 'bg-slate-100 text-slate-800 border-slate-300';
$statusLabel = $statusMeta[$statusKey]['l'] ?? strtoupper($statusKey);

$cleanPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) $cleanPhone = substr($cleanPhone, 2);
?>

<div class="max-w-6xl mx-auto p-3 sm:p-5 lg:p-6 space-y-5">
    <!-- Top Bar with Back Button & Order Code -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-200">
        <div class="flex items-center gap-3">
            <a href="dashboard.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-bold transition shadow-2xs">
                <i class="fa-solid fa-arrow-left"></i> <span>ড্যাশবোর্ডে ফিরুন</span>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-gray-900 flex items-center gap-2">
                    <span>অর্ডার <?= htmlspecialchars((string)$orderCode) ?></span>
                    <span class="<?= $badgeClass ?> px-2.5 py-0.5 rounded-full text-xs font-bold border"><?= htmlspecialchars($statusLabel) ?></span>
                </h1>
                <p class="text-[11px] text-gray-400 mt-0.5">অর্ডার গ্রহণের তারিখ: <?= htmlspecialchars((string)($order['order_date'] ?? 'N/A')) ?></p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.copyFullOrder()" class="px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 rounded-xl text-xs font-bold transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
                <i class="fa-regular fa-copy"></i> <span>সম্পূর্ণ বিবরণ কপি</span>
            </button>
            <?php if (!empty($cleanPhone)): ?>
                <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-2xs flex items-center gap-1.5">
                    <i class="fa-solid fa-phone"></i> <span>কল দিন</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Suspicious Alert Banner (if flagged) -->
    <?php if (!empty($order['is_suspicious'])): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl flex items-start gap-3 shadow-2xs">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-lg mt-0.5"></i>
            <div>
                <h4 class="font-bold text-xs uppercase tracking-wider">সতর্কতা: সম্ভাব্য সন্দেহজনক অর্ডার (Fraud Risk)</h4>
                <p class="text-xs mt-0.5 text-rose-700"><?= htmlspecialchars((string)($order['fraud_flags'] ?: 'অস্বাভাবিক অর্ডারিং প্যাটার্ন সনাক্ত হয়েছে। কাস্টমারকে কল করে নিশ্চিত হোন।')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main 2-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Left: Customer Details & Product Items (8 cols) -->
        <div class="lg:col-span-8 space-y-5">
            <!-- Customer Information Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-user text-orange-600"></i> গ্রাহকের তথ্য (Customer Details)
                    </h3>
                    <?php if (!empty($cleanPhone)): ?>
                        <a href="https://wa.me/88<?= htmlspecialchars($cleanPhone) ?>" target="_blank" rel="noopener" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1"><i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp</a>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-gray-400 block mb-0.5">গ্রাহকের নাম:</span>
                        <strong class="text-gray-900 text-sm font-extrabold"><?= htmlspecialchars((string)($order['customer_name'] ?: '—')) ?></strong>
                    </div>

                    <div>
                        <span class="text-gray-400 block mb-0.5">মোবাইল নম্বর:</span>
                        <div class="flex items-center gap-2">
                            <strong class="text-gray-900 font-mono font-bold text-sm"><?= htmlspecialchars((string)($order['customer_phone'] ?: '—')) ?></strong>
                            <?php if (!empty($order['customer_phone'])): ?>
                                <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars((string)$order['customer_phone']) ?>', 'মোবাইল নম্বর কপি হয়েছে!', event)" class="text-gray-400 hover:text-orange-600 p-1" title="কপি করুন"><i class="fa-regular fa-copy"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-gray-400">ডেলিভারি ঠিকানা:</span>
                            <?php if (!empty($order['shipping_address'])): ?>
                                <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars(addslashes((string)$order['shipping_address'])) ?>', 'ঠিকানা কপি হয়েছে!', event)" class="text-[11px] font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1"><i class="fa-regular fa-copy"></i> ঠিকানা কপি</button>
                            <?php endif; ?>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 text-gray-800 leading-relaxed font-medium"><?= nl2br(htmlspecialchars((string)($order['shipping_address'] ?: 'ঠিকানা প্রদান করা হয়নি'))) ?></div>
                    </div>

                    <?php if (!empty($order['notes'])): ?>
                        <div class="sm:col-span-2">
                            <span class="text-gray-400 block mb-0.5">কাস্টমার নোট / রিমার্কস:</span>
                            <div class="bg-amber-50/60 p-2.5 rounded-xl border border-amber-200/60 text-amber-900 text-xs"><?= htmlspecialchars((string)$order['notes']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ordered Items Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-box text-orange-600"></i> অর্ডারকৃত পণ্যসামগ্রী (Order Items)
                    </h3>
                    <span class="text-[11px] font-black text-gray-600 bg-gray-200 px-2 py-0.5 rounded-full font-mono"><?= count($items) ?> আইটেম</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-gray-50 text-gray-500 font-bold uppercase text-[10px] tracking-wider border-b border-gray-200">
                            <tr>
                                <th class="px-5 py-3">পণ্য</th>
                                <th class="px-5 py-3 text-center">পরিমাণ</th>
                                <th class="px-5 py-3 text-right">একক মূল্য</th>
                                <th class="px-5 py-3 text-right">মোট টাকা</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-medium">
                            <?php if (empty($items)): ?>
                                <tr><td colspan="4" class="px-5 py-8 text-center text-gray-400">কোনো পণ্যের বিবরণ পাওয়া যায়নি।</td></tr>
                            <?php else: ?>
                                <?php foreach ($items as $item): ?>
                                    <tr class="hover:bg-gray-50/80 transition">
                                        <td class="px-5 py-3.5 font-bold text-gray-800"><?= htmlspecialchars((string)$item['product_name']) ?></td>
                                        <td class="px-5 py-3.5 text-center"><span class="inline-block px-2.5 py-0.5 bg-gray-100 text-gray-700 rounded-md font-mono font-bold text-xs"><?= (int)$item['quantity'] ?></span></td>
                                        <td class="px-5 py-3.5 text-right font-mono text-gray-600"><?= htmlspecialchars((string)$item['formatted_price']) ?></td>
                                        <td class="px-5 py-3.5 text-right font-mono font-bold text-gray-900"><?= htmlspecialchars((string)$item['formatted_line_total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Status Control & Billing Summary (4 cols) -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
            <!-- Status Update Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs space-y-4">
                <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate text-indigo-600"></i> স্ট্যাটাস আপডেট করুন
                </h3>

                <div class="space-y-3">
                    <div>
                        <label class="block text-gray-500 text-xs mb-1 font-bold">বর্তমান স্ট্যাটাস:</label>
                        <select id="orderStatusSelect" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-xs font-extrabold text-gray-800 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <option value="pending" <?= in_array($statusKey, ['new', 'pending']) ? 'selected' : '' ?>>নতুন অর্ডার (Pending)</option>
                            <option value="processing" <?= in_array($statusKey, ['confirmed', 'processing']) ? 'selected' : '' ?>>কনফার্ম (Confirmed)</option>
                            <option value="on_hold" <?= in_array($statusKey, ['hold', 'on_hold']) ? 'selected' : '' ?>>অন হোল্ড (On Hold)</option>
                            <option value="canceled" <?= in_array($statusKey, ['cancel', 'canceled', 'cancelled']) ? 'selected' : '' ?>>বাতিল (Canceled)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-gray-500 text-xs mb-1 font-bold">নোট / কারণ (ঐচ্ছিক):</label>
                        <input type="text" id="statusChangeNote" placeholder="e.g. কাস্টমার ফোন ধরেননি / কনফার্মড" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <button type="button" onclick="window.updateOrderStatus()" id="btnSaveStatus" class="w-full py-2.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-98 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-check"></i> <span>স্ট্যাটাস পরিবর্তন সেভ করুন</span>
                    </button>
                </div>
            </div>

            <!-- Financial Summary Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs space-y-3">
                <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider flex items-center gap-2 pb-2 border-b border-gray-100">
                    <i class="fa-solid fa-calculator text-emerald-600"></i> বিলিং সারসংক্ষেপ (Billing)
                </h3>

                <div class="space-y-2 text-xs divide-y divide-gray-100">
                    <div class="flex items-center justify-between pt-1"><span class="text-gray-500">সাবটোটাল (পণ্যমূল্য):</span><strong class="font-mono text-gray-800"><?= htmlspecialchars((string)$orderData['formatted_subtotal']) ?></strong></div>
                    <div class="flex items-center justify-between pt-2"><span class="text-gray-500">ডেলিভারি চার্জ:</span><strong class="font-mono text-gray-800"><?= htmlspecialchars((string)$orderData['formatted_shipping']) ?></strong></div>
                    <div class="flex items-center justify-between pt-2 text-sm"><span class="font-black text-gray-900">সর্বমোট প্রদেয়:</span><strong class="font-black font-mono text-orange-600 text-base"><?= htmlspecialchars((string)$orderData['formatted_total']) ?></strong></div>
                </div>
            </div>
        </div>
    </div>
</div>
