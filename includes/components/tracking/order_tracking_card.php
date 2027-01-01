<?php
declare(strict_types=1);

/**
 * Customer Order Tracking Result Card Component
 * FAANG Mobile-First Responsive Design (< 160 lines)
 * 
 * @var array $ord
 */

$trackStore = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$trackTenantId = (int)($trackStore['id'] ?? 0);
$trackHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$trackIsJsKids = $trackTenantId === 3 || $trackHost === 'jskidsmart.com' || $trackHost === 'www.jskidsmart.com';
// Tenant-aware helpline (was hardcoded to the Misty Rani number for every
// shop). Tenant 2 keeps its own number via store info / fallback.
$trackIsMayaMoni = $trackTenantId === 5 || $trackHost === 'mayamonibd.com' || $trackHost === 'www.mayamonibd.com';
$trackPhone = !empty($trackStore['phone']) ? (string)$trackStore['phone'] : ($trackIsMayaMoni ? '01777239330' : ($trackIsJsKids ? '01344054883' : '01836291136'));
$trackPhoneAlt = !empty($trackStore['phone_alt']) ? (string)$trackStore['phone_alt'] : ($trackIsJsKids ? '01341004204' : '');

$statusGuide = $ord['status_guide'] ?? [
    'badge' => 'bg-blue-100 text-blue-900 border-blue-300',
    'icon' => 'fa-solid fa-box-open',
    'title' => 'অর্ডার প্রসেসিং চলছে',
    'desc' => 'আপনার অর্ডারটি নিরাপদে প্রস্তুত করা হচ্ছে।'
];
?>
<div class="bg-white rounded-2xl border border-slate-200 shadow-md overflow-hidden transition-all duration-200">
    <!-- Card Header: Order Number, Customer, Badges & Quick Copy Actions -->
    <div class="bg-slate-50/90 px-4 sm:px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm sm:text-base font-black text-rose-600 font-mono tracking-tight bg-rose-50 px-2.5 py-0.5 rounded-lg border border-rose-200">
                    #<?= htmlspecialchars($ord['order_number']) ?>
                </span>
                <button 
                    type="button" 
                    onclick="navigator.clipboard.writeText('<?= htmlspecialchars($ord['order_number']) ?>').then(()=>{this.innerHTML='<i class=\'fa-solid fa-check text-emerald-600\'></i> কপি হয়েছে'; setTimeout(()=>{this.innerHTML='<i class=\'fa-regular fa-copy\'></i> কপি'}, 2000);})"
                    class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs transition cursor-pointer flex items-center gap-1 active:scale-95"
                    title="অর্ডার কোড কপি করুন"
                >
                    <i class="fa-regular fa-copy"></i> <span>কপি</span>
                </button>
                <button 
                    type="button" 
                    onclick="navigator.clipboard.writeText('<?= htmlspecialchars($ord['direct_track_url']) ?>').then(()=>{this.innerHTML='<i class=\'fa-solid fa-check text-emerald-600\'></i> লিংক কপি হয়েছে'; setTimeout(()=>{this.innerHTML='<i class=\'fa-solid fa-link\'></i> লিংক কপি'}, 2000);})"
                    class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-white hover:bg-slate-100 text-indigo-700 border border-indigo-200 shadow-2xs transition cursor-pointer flex items-center gap-1 active:scale-95"
                    title="সরাসরি ট্র্যাকিং লিংক কপি করুন"
                >
                    <i class="fa-solid fa-link"></i> <span>লিংক কপি</span>
                </button>
            </div>
            <p class="text-xs sm:text-sm font-bold text-slate-800 mt-1.5 flex items-center gap-1.5">
                <i class="fa-solid fa-user text-slate-400 text-xs"></i>
                <span><?= htmlspecialchars($ord['customer_name']) ?></span>
                <span class="text-slate-400 font-normal font-mono text-xs">(<?= htmlspecialchars($ord['customer_phone']) ?>)</span>
            </p>
        </div>
        
        <div class="flex items-center gap-2 flex-wrap">
            <span class="px-3 py-1 rounded-full text-xs font-black border <?= htmlspecialchars($statusGuide['badge']) ?> flex items-center gap-1.5 shadow-2xs">
                <i class="<?= htmlspecialchars($statusGuide['icon']) ?> text-xs"></i>
                <span><?= htmlspecialchars($ord['status_bangla']) ?></span>
            </span>
        </div>
    </div>

    <div class="p-4 sm:p-6 space-y-5">
        <!-- Friendly Reassuring Status Explanation Box -->
        <div class="p-3.5 sm:p-4 rounded-xl border <?= htmlspecialchars($statusGuide['badge']) ?> flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-white/70 shadow-2xs flex items-center justify-center text-base shrink-0 mt-0.5">
                <i class="<?= htmlspecialchars($statusGuide['icon']) ?>"></i>
            </div>
            <div class="min-w-0 flex-1">
                <h4 class="text-xs sm:text-sm font-black tracking-tight"><?= htmlspecialchars($statusGuide['title']) ?></h4>
                <p class="text-xs mt-0.5 opacity-90 leading-relaxed"><?= htmlspecialchars($statusGuide['desc']) ?></p>
            </div>
        </div>

        <!-- 5-Step Visual Timeline Progress Stepper -->
        <div>
            <h4 class="text-[11px] font-extrabold uppercase text-slate-400 tracking-wider mb-3 flex items-center gap-1.5">
                <i class="fa-solid fa-route text-rose-500"></i>
                <span>ডেলিভারি ট্র্যাকিং ধাপসমূহ (Live Timeline)</span>
            </h4>
            
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                <?php foreach ($ord['timeline']['steps'] as $idx => $step): ?>
                    <div class="flex sm:flex-col items-center sm:items-center gap-3 sm:gap-2 p-2.5 sm:p-3 rounded-xl border <?= $step['done'] ? 'bg-emerald-50/80 border-emerald-300 text-emerald-950 font-bold shadow-2xs' : 'bg-slate-50/60 border-slate-200 text-slate-400' ?> transition-colors">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs font-black shrink-0 <?= $step['done'] ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-200 text-slate-500' ?>">
                            <?= $step['done'] ? '<i class="fa-solid fa-check text-[10px]"></i>' : ($idx + 1) ?>
                        </div>
                        <div class="text-left sm:text-center min-w-0">
                            <p class="text-xs leading-tight font-extrabold"><?= htmlspecialchars($step['label']) ?></p>
                            <p class="text-[10px] mt-0.5 opacity-80 leading-snug hidden sm:block"><?= htmlspecialchars($step['desc']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Courier Consignment & Live Dispatch Status Box -->
        <?php if (!empty($ord['consignment_id'])): ?>
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50/80 border border-blue-200 rounded-xl p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg shrink-0 shadow-xs">
                        <i class="fa-solid fa-truck-ramp-box"></i>
                    </div>
                    <div>
                        <p class="text-xs text-blue-700 font-bold">কুরিয়ার ট্র্যাকিং কোড (Consignment ID)</p>
                        <p class="text-sm sm:text-base font-black text-blue-950 font-mono">
                            <?= htmlspecialchars($ord['consignment_id']) ?> 
                            <span class="text-xs font-semibold text-blue-700">(<?= htmlspecialchars(ucfirst($ord['courier_provider'])) ?>)</span>
                        </p>
                    </div>
                </div>
                <?php if (!empty($ord['tracking_url'])): ?>
                    <a href="<?= htmlspecialchars($ord['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 shadow-xs shrink-0 cursor-pointer">
                        <span>কুরিয়ারে লাইভ দেখুন</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Order Items, Shipping Address & Financial Summary -->
        <div class="border-t border-slate-100 pt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="space-y-2">
                <p class="font-extrabold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-bag-shopping text-rose-500"></i>
                    <span>অর্ডারকৃত পণ্যসমূহ:</span>
                </p>
                <div class="space-y-1.5 pl-4 border-l-2 border-rose-200">
                    <?php foreach ($ord['items'] as $it): ?>
                        <div class="flex justify-between items-center text-slate-700 font-medium">
                            <span>• <?= htmlspecialchars($it['name']) ?></span>
                            <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">× <?= (int)$it['quantity'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($ord['shipping_address'])): ?>
                    <div class="pt-2">
                        <p class="font-extrabold text-slate-800 flex items-center gap-1.5 mb-1">
                            <i class="fa-solid fa-location-dot text-rose-500"></i>
                            <span>ডেলিভারি ঠিকানা:</span>
                        </p>
                        <p class="text-slate-600 leading-relaxed whitespace-pre-line pl-4 text-[11px]"><?= htmlspecialchars(trim($ord['shipping_address'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flex flex-col justify-between items-start md:items-end gap-3 bg-slate-50/60 p-3.5 rounded-xl border border-slate-100">
                <div class="md:text-right w-full">
                    <span class="text-slate-500 block text-xs">ক্যাশ অন ডেলিভারি (মূল্য পরিশোধ):</span>
                    <span class="text-xl sm:text-2xl font-black text-rose-600 font-mono">৳<?= number_format($ord['total_amount'], 2) ?></span>
                    <p class="text-[10px] text-slate-400 mt-0.5">পার্সেল রিসিভ করার সময় ডেলিভারিম্যানকে দিন</p>
                </div>
                
                <div class="flex items-center gap-2 w-full md:w-auto flex-wrap">
                    <?php if (!empty($ord['access_token'])): ?>
                        <a href="invoice.php?token=<?= urlencode($ord['access_token']) ?>" target="_blank" class="flex-1 md:flex-none px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white transition flex items-center justify-center gap-1.5 shadow-2xs">
                            <i class="fa-solid fa-file-invoice"></i> <span>ক্যাশ মেমো</span>
                        </a>
                    <?php endif; ?>
                    <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $trackPhone)) ?>" class="flex-1 md:flex-none px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition flex items-center justify-center gap-1.5 border border-slate-300 shadow-2xs">
                        <i class="fa-solid fa-phone text-rose-600 text-xs"></i> <span>হেল্পলাইন <?= htmlspecialchars($trackPhone) ?></span>
                    </a>
                    <?php if ($trackPhoneAlt !== ''): ?>
                    <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $trackPhoneAlt)) ?>" class="flex-1 md:flex-none px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition flex items-center justify-center gap-1.5 border border-slate-300 shadow-2xs">
                        <i class="fa-solid fa-phone text-rose-600 text-xs"></i> <span><?= htmlspecialchars($trackPhoneAlt) ?></span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
