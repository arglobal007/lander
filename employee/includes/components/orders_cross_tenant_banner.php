<?php
declare(strict_types=1);

/**
 * Cross-Tenant Discovery Banner Component for Employee Order Hub
 * Informs employees immediately when a searched order belongs to a sister store.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 *
 * @var array|null $crossTenantOrder
 */

if (empty($crossTenantOrder)) {
    return;
}

$ctOrderNo = htmlspecialchars((string)($crossTenantOrder['order_number'] ?? ''));
$ctTenantName = htmlspecialchars((string)($crossTenantOrder['tenant_name'] ?? 'অন্য স্টোর'));
$ctCustName = htmlspecialchars((string)($crossTenantOrder['customer_name'] ?? 'গ্রাহক'));
$ctPhone = htmlspecialchars((string)($crossTenantOrder['customer_phone'] ?? ''));
$ctAmount = number_format((float)($crossTenantOrder['total_amount'] ?? 0));
$ctStatus = htmlspecialchars((string)($crossTenantOrder['status'] ?? 'processing'));
$ctStaff = htmlspecialchars((string)($crossTenantOrder['assigned_employee_name'] ?: 'স্টোর টিম'));
$ctTrackUrl = htmlspecialchars((string)($crossTenantOrder['track_url'] ?? ''));
$ctWaUrl = htmlspecialchars((string)($crossTenantOrder['wa_url'] ?? ''));
?>
<div class="mb-4 bg-gradient-to-r from-amber-500 via-orange-600 to-amber-600 text-white rounded-2xl p-4 sm:p-5 shadow-lg border border-amber-300 dark:border-amber-500 animate-fadeIn">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-lg shrink-0 shadow-inner">
                <i class="fas fa-store text-amber-100"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-white text-orange-700 shadow-2xs">
                        অন্য স্টোরে পাওয়া গেছে
                    </span>
                    <h2 class="text-sm sm:text-base font-extrabold tracking-tight">
                        অর্ডার #<?= $ctOrderNo ?> টি <span class="underline decoration-white/60 underline-offset-2"><?= $ctTenantName ?></span> স্টোরে রয়েছে
                    </h2>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-amber-50">
                    <span class="inline-flex items-center gap-1 font-semibold">
                        <i class="fas fa-user text-[11px] opacity-80"></i> <?= $ctCustName ?>
                    </span>
                    <span>•</span>
                    <span class="font-mono font-bold select-all bg-black/20 px-1.5 py-0.5 rounded">
                        <?= $ctPhone ?>
                    </span>
                    <span>•</span>
                    <span class="font-bold text-white bg-black/20 px-2 py-0.5 rounded">
                        ৳<?= $ctAmount ?>
                    </span>
                    <span>•</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-400 text-emerald-950">
                        <?= $ctStatus ?>
                    </span>
                    <span>•</span>
                    <span class="text-[11px] opacity-90">
                        👤 দায়িত্বপ্রাপ্ত: <b><?= $ctStaff ?></b>
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-white/20">
            <?php if ($ctTrackUrl !== ''): ?>
            <button type="button" onclick="copyToClipboard('<?= $ctTrackUrl ?>', this, event)" class="h-9 px-3 rounded-xl bg-white/15 hover:bg-white/25 active:scale-95 text-white font-bold text-xs flex items-center gap-1.5 transition cursor-pointer" title="কাস্টমার ট্র্যাকিং লিংক কপি করুন">
                <i class="far fa-copy"></i>
                <span class="hidden sm:inline">লিংক</span> কপি
            </button>
            <a href="<?= $ctTrackUrl ?>" target="_blank" rel="noopener noreferrer" class="h-9 px-3.5 rounded-xl bg-white text-orange-700 hover:bg-orange-50 active:scale-95 font-black text-xs flex items-center gap-1.5 shadow-md transition">
                <i class="fas fa-location-dot text-rose-600"></i>
                <span>ট্র্যাক দেখুন</span>
            </a>
            <?php endif; ?>
            <?php if ($ctWaUrl !== ''): ?>
            <a href="<?= $ctWaUrl ?>" target="_blank" rel="noopener noreferrer" class="h-9 px-3.5 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white active:scale-95 font-black text-xs flex items-center gap-1.5 shadow-md transition">
                <i class="fab fa-whatsapp text-sm"></i>
                <span>চ্যাট</span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
