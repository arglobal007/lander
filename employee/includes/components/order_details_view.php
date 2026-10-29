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
    'pending' => ['b' => 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-300 dark:border-amber-700', 'l' => 'নতুন অর্ডার (Pending)'],
    'processing' => ['b' => 'bg-indigo-100 dark:bg-indigo-950/60 text-indigo-800 dark:text-indigo-300 border-indigo-300 dark:border-indigo-700', 'l' => 'কনফার্ম (Confirmed)'],
    'confirmed' => ['b' => 'bg-indigo-100 dark:bg-indigo-950/60 text-indigo-800 dark:text-indigo-300 border-indigo-300 dark:border-indigo-700', 'l' => 'কনফার্ম (Confirmed)'],
    'shipped' => ['b' => 'bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border-blue-300 dark:border-blue-700', 'l' => 'শিপড (Shipped)'],
    'delivered' => ['b' => 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700', 'l' => 'ডেলিভার্ড (Delivered)'],
    'canceled' => ['b' => 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border-rose-300 dark:border-rose-700', 'l' => 'বাতিল (Canceled)'],
    'cancelled' => ['b' => 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border-rose-300 dark:border-rose-700', 'l' => 'বাতিল (Canceled)'],
    'on_hold' => ['b' => 'bg-purple-100 dark:bg-purple-950/60 text-purple-800 dark:text-purple-300 border-purple-300 dark:border-purple-700', 'l' => 'অন হোল্ড (On Hold)'],
    'hold' => ['b' => 'bg-purple-100 dark:bg-purple-950/60 text-purple-800 dark:text-purple-300 border-purple-300 dark:border-purple-700', 'l' => 'অন হোল্ড (On Hold)']
];
$badgeClass = $statusMeta[$statusKey]['b'] ?? 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700';
$statusLabel = $statusMeta[$statusKey]['l'] ?? strtoupper($statusKey);

$cleanPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) $cleanPhone = substr($cleanPhone, 2);
?>

<div class="max-w-6xl mx-auto p-3 sm:p-5 lg:p-6 space-y-5">
    <!-- Top Bar with Back Button & Order Code -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-200 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <a href="dashboard.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-750 text-gray-700 dark:text-slate-200 text-xs font-bold transition shadow-2xs">
                <i class="fa-solid fa-arrow-left"></i> <span>ড্যাশবোর্ডে ফিরুন</span>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-slate-100 flex items-center gap-2">
                    <span>অর্ডার <?= htmlspecialchars((string)$orderCode) ?></span>
                    <span class="<?= $badgeClass ?> px-2.5 py-0.5 rounded-full text-xs font-bold border"><?= htmlspecialchars($statusLabel) ?></span>
                </h1>
                <p class="text-[11px] text-gray-400 dark:text-slate-500 mt-0.5">অর্ডার গ্রহণের তারিখ: <?= htmlspecialchars((string)($order['order_date'] ?? 'N/A')) ?></p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.copyFullOrder()" class="px-3 py-1.5 bg-orange-50 dark:bg-orange-950/40 hover:bg-orange-100 dark:hover:bg-orange-900/50 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800 rounded-xl text-xs font-bold transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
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
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 p-4 rounded-2xl flex items-start gap-3 shadow-2xs">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-lg mt-0.5"></i>
            <div>
                <h4 class="font-bold text-xs uppercase tracking-wider">সতর্কতা: সম্ভাব্য সন্দেহজনক অর্ডার (Fraud Risk)</h4>
                <p class="text-xs mt-0.5 text-rose-700 dark:text-rose-300"><?= htmlspecialchars((string)($order['fraud_flags'] ?: 'অস্বাভাবিক অর্ডারিং প্যাটার্ন সনাক্ত হয়েছে। কাস্টমারকে কল করে নিশ্চিত হোন।')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main 2-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Left: Customer Details & Product Items (8 cols) -->
        <div class="lg:col-span-8 space-y-5">
            <!-- Customer Information Card -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-slate-800">
                    <h3 class="text-xs font-black text-gray-700 dark:text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-user text-orange-600"></i> গ্রাহকের তথ্য (Customer Details)
                    </h3>
                    <?php if (!empty($cleanPhone)): ?>
                        <a href="https://wa.me/88<?= htmlspecialchars($cleanPhone) ?>" target="_blank" rel="noopener" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 flex items-center gap-1"><i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp</a>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-gray-400 dark:text-slate-500 block mb-0.5">গ্রাহকের নাম:</span>
                        <strong class="text-gray-900 dark:text-slate-100 text-sm font-extrabold"><?= htmlspecialchars((string)($order['customer_name'] ?: '—')) ?></strong>
                    </div>

                    <div>
                        <span class="text-gray-400 dark:text-slate-500 block mb-0.5">মোবাইল নম্বর:</span>
                        <div class="flex items-center gap-2">
                            <strong class="text-gray-900 dark:text-slate-100 font-mono font-bold text-sm"><?= htmlspecialchars((string)($order['customer_phone'] ?: '—')) ?></strong>
                            <?php if (!empty($order['customer_phone'])): ?>
                                <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars((string)$order['customer_phone']) ?>', 'মোবাইল নম্বর কপি হয়েছে!', event)" class="text-gray-400 dark:text-slate-500 hover:text-orange-600 dark:hover:text-orange-400 p-1 cursor-pointer" title="কপি করুন"><i class="fa-regular fa-copy"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-gray-400 dark:text-slate-500">ডেলিভারি ঠিকানা:</span>
                            <?php if (!empty($order['shipping_address'])): ?>
                                <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars(addslashes((string)$order['shipping_address'])) ?>', 'ঠিকানা কপি হয়েছে!', event)" class="text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:text-orange-700 flex items-center gap-1 cursor-pointer"><i class="fa-regular fa-copy"></i> ঠিকানা কপি</button>
                            <?php endif; ?>
                        </div>
                        <div class="bg-gray-50 dark:bg-slate-850 p-3 rounded-xl border border-gray-200 dark:border-slate-800 text-gray-800 dark:text-slate-200 leading-relaxed font-medium"><?= nl2br(htmlspecialchars((string)($order['shipping_address'] ?: 'ঠিকানা প্রদান করা হয়নি'))) ?></div>
                    </div>

                    <?php if (!empty($order['notes'])): ?>
                        <div class="sm:col-span-2">
                            <span class="text-gray-400 dark:text-slate-500 block mb-0.5">কাস্টমার নোট / রিমার্কস:</span>
                            <div class="bg-amber-50/60 dark:bg-amber-950/30 p-2.5 rounded-xl border border-amber-200/60 dark:border-amber-800/50 text-amber-900 dark:text-amber-300 text-xs"><?= htmlspecialchars((string)$order['notes']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php require __DIR__ . '/order_details_items_table.php'; ?>
        </div>

        <?php require __DIR__ . '/order_details_sidebar_panel.php'; ?>
    </div>
</div>
