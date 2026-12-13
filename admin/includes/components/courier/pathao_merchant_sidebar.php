<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Merchant Sub-Sidebar Navigation
 * Mirrors merchant.pathao.com sidebar sections inside courier_merchant.php.
 * Strictly < 70 lines (Rule 3 Compliant).
 */
$ptNavItems = [
    ['id' => 'dashboard',  'icon' => 'fa-gauge-high',      'label' => 'Dashboard'],
    ['id' => 'deliveries', 'icon' => 'fa-boxes-stacked',   'label' => 'Deliveries'],
    ['id' => 'invoices',   'icon' => 'fa-file-invoice-dollar', 'label' => 'Invoices & Pay'],
    ['id' => 'stores',     'icon' => 'fa-store',           'label' => 'Stores (' . count($ptStores) . ')'],
    ['id' => 'requests',   'icon' => 'fa-bell',            'label' => 'Requests'],
    ['id' => 'coverage',   'icon' => 'fa-map-location-dot','label' => 'Coverage & Price'],
];
?>
<nav id="ptParityAside" class="w-full" aria-label="Pathao Merchant Menu">
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-2 flex flex-nowrap items-center gap-1.5 overflow-x-auto">
        <?php foreach ($ptNavItems as $idx => $item): $isFirst = ($idx === 0); ?>
            <button type="button" data-pt-nav="<?= $item['id'] ?>" onclick="MerchantParity.switchSection('<?= $item['id'] ?>')"
                class="pt-nav-btn shrink-0 flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer <?= $isFirst ? 'bg-[#EA0029] text-white shadow-xs' : 'text-gray-700 hover:bg-red-50 hover:text-[#EA0029]' ?>">
                <i class="fa-solid <?= $item['icon'] ?> text-center"></i>
                <span class="whitespace-nowrap"><?= $item['label'] ?></span>
            </button>
        <?php endforeach; ?>
    </div>
</nav>
