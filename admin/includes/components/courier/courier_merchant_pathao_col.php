<?php
declare(strict_types=1);

/**
 * Component: Pathao Courier Official 100% Clone Dashboard
 * 100% Authentic Clone of merchant.pathao.com/courier/dashboard.
 * Strictly < 120 lines (FAANG Rule 3 Compliant).
 * @version 3.0.0
 */

$ptStats = $ptSnapshot['stats'] ?? [];
$ptStores = $ptSnapshot['stores'] ?? [];
$activeStoreId = (string)($ptSnapshot['primary_store_id'] ?? '258728');
$primaryStoreName = (string)($ptSnapshot['primary_store'] ?? 'Misty Rani Shop(Jashore)');
$storeAddress = (string)($ptSnapshot['store_address'] ?? 'JASHORE, BAGHERPARA, KHAJURA BAZAR');
$hubId = (int)($ptSnapshot['hub_id'] ?? 67);
?>

<!-- PATHAO OFFICIAL MERCHANT DASHBOARD (100% merchant.pathao.com CLONE) -->
<div class="space-y-6" id="colPathao">
    <!-- Top Store Switcher Bar -->
    <div class="bg-white p-4 rounded-2xl border border-gray-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="w-10 h-10 rounded-xl bg-red-50 text-rose-600 flex items-center justify-center text-lg font-black shrink-0 border border-red-100 shadow-2xs">
                <i class="fa-solid fa-store"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-gray-500">Active Store:</span>
                    <select id="ptStoreSelect" name="pickup_store" aria-label="পিকআপ স্টোর" onchange="MerchantPanel.onStoreChange(this.value)" class="w-full sm:w-auto max-w-full bg-gray-50 font-black text-xs py-1 px-2.5 rounded-lg border border-gray-200 text-gray-900 focus:outline-hidden focus:bg-white focus:border-rose-500 transition cursor-pointer">
                        <?php if (!empty($ptStores)): ?>
                            <?php foreach ($ptStores as $st): ?>
                                <option value="<?= htmlspecialchars((string)($st['store_id'] ?? '')) ?>" <?= (string)($st['store_id'] ?? '') === $activeStoreId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)($st['store_name'] ?? 'Store')) ?> (#<?= htmlspecialchars((string)($st['store_id'] ?? '')) ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= htmlspecialchars($activeStoreId) ?>" selected><?= htmlspecialchars($primaryStoreName) ?> (#<?= htmlspecialchars($activeStoreId) ?>)</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="text-[11px] text-gray-500 truncate max-w-md mt-0.5" id="ptStoreAddressDisplay">
                    <i class="fa-solid fa-location-dot text-gray-400 text-[10px] mr-1"></i>
                    <?= htmlspecialchars($storeAddress) ?> (Hub #<?= $hubId ?>)
                </div>
            </div>
        </div>
        <div class="flex items-center gap-3 self-end sm:self-auto text-right">
            <div>
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Merchant Store ID</div>
                <div class="text-base font-black text-gray-900 font-mono" id="ptStoreIdDisplay">#<?= htmlspecialchars($activeStoreId) ?></div>
            </div>
            <div class="w-px h-8 bg-gray-200 hidden sm:block"></div>
            <div>
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Dispatch Helpline</div>
                <div class="text-xs font-black text-[#EA0029] font-mono">01325178712</div>
            </div>
        </div>
    </div>

    <!-- Main Pathao Merchant Sub-Nav + Full-Width Workspace -->
    <div class="space-y-5">
        <?php include __DIR__ . '/pathao_merchant_sidebar.php'; ?>

        <div class="w-full space-y-6">
            <div id="ptSecDashboard" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column: Pending Actions + Order Insight Donut + COD Earnings (8 cols) -->
                <div class="lg:col-span-8 space-y-6">
                    <?php include __DIR__ . '/pathao_pending_actions.php'; ?>
                    <?php include __DIR__ . '/pathao_donut_insight.php'; ?>
                    <?php include __DIR__ . '/pathao_cod_earnings.php'; ?>
                </div>

                <!-- Right Column: Pick-up summary + Auto-sync Widgets (4 cols) -->
                <div class="lg:col-span-4 space-y-6">
                    <?php include __DIR__ . '/pathao_right_widgets.php'; ?>
                </div>
            </div>

            <div id="ptSecDeliveries">
                <?php include __DIR__ . '/pathao_deliveries_table.php'; ?>
            </div>

            <?php include __DIR__ . '/pathao_parity_panels.php'; ?>
        </div>
    </div>

    <!-- Floating Live Agent Chat Button (Official Pathao Red Bubble) -->
    <button type="button" onclick="alert('পাঠাও লাইভ মার্চেন্ট সাপোর্ট ২৪/৭ সক্রিয় রয়েছে।');" class="fixed bottom-6 right-6 z-40 w-13 h-13 rounded-full bg-[#EA0029] hover:bg-[#c90023] text-white shadow-xl hover:shadow-2xl flex items-center justify-center text-xl transition-all duration-200 hover:scale-105 cursor-pointer border-2 border-white/60" title="পাঠাও সাপোর্ট চ্যাট">
        <i class="fa-solid fa-comment-dots"></i>
    </button>
</div>
