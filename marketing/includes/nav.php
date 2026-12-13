<?php
declare(strict_types=1);

$currentFile = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$navLinks = [
    [
        'label' => 'ড্যাশবোর্ড ও ROAS',
        'href'  => 'dashboard.php',
        'icon'  => 'fa-solid fa-chart-pie text-orange-400',
        'desc'  => 'রিয়েলটাইম বিক্রয় ও রিটার্ন'
    ],
    [
        'label' => 'মেটা অ্যাড অ্যাকাউন্টস ও বুস্ট',
        'href'  => 'ad_accounts.php',
        'icon'  => 'fa-brands fa-meta text-blue-400',
        'desc'  => 'লাইভ অ্যাকাউন্ট ও ১-ক্লিক বুস্ট'
    ],
    [
        'label' => 'টিকটক অ্যাডস ও বুস্ট',
        'href'  => 'tiktok_campaigns.php',
        'icon'  => 'fa-brands fa-tiktok text-pink-400',
        'desc'  => '১-ক্লিক বুস্ট ও কনভার্সন হাব'
    ],
    [
        'label' => 'বিজ্ঞাপন ও বুস্টিং খরচ',
        'href'  => 'boost.php',
        'icon'  => 'fa-solid fa-bullhorn text-blue-400',
        'desc'  => 'ফেসবুক/টিকটক অ্যাড লেজার'
    ],
    [
        'label' => 'স্মার্ট UTM ক্যাম্পেইন লিঙ্ক',
        'href'  => 'utm.php',
        'icon'  => 'fa-solid fa-link text-emerald-400',
        'desc'  => '১-ট্যাপ ট্র্যাকিং লিঙ্ক বিল্ডার'
    ],
    [
        'label' => 'পিক্সেল ও CAPI রাডার',
        'href'  => 'pixel_health.php',
        'icon'  => 'fa-solid fa-wave-square text-purple-400',
        'desc'  => 'মেটা ও টিকটক সার্ভার হেলথ'
    ],
    [
        'label' => 'অসম্পূর্ণ চেকআউট রিকভারি',
        'href'  => 'abandoned.php',
        'icon'  => 'fa-solid fa-cart-arrow-down text-amber-400',
        'desc'  => 'হোয়াটসঅ্যাপ ১-ট্যাপ সেলস'
    ],
    [
        'label' => 'হোয়াটসঅ্যাপ ও SMS ব্রডকাস্ট',
        'href'  => 'broadcast.php',
        'icon'  => 'fa-solid fa-comments text-teal-400',
        'desc'  => 'কাস্টমার প্রমোশন ও ব্লাস্ট'
    ],
    [
        'label' => 'ইনফ্লুয়েন্সার ও পার্টনার্স',
        'href'  => 'affiliates.php',
        'icon'  => 'fa-solid fa-handshake text-pink-400',
        'desc'  => 'কমিশন ও কোড ট্র্যাকিং'
    ],
];
?>
<!-- Navigation Sidebar -->
<aside id="sidebarNav" class="w-64 bg-slate-900 border-r border-slate-800 flex-shrink-0 flex flex-col justify-between fixed md:static inset-y-0 left-0 z-40 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out">
    <div>
        <!-- Brand Header -->
        <div class="h-16 flex items-center px-6 border-b border-slate-800 gap-3">
            <div class="w-9 h-9 rounded-xl gradient-brand flex items-center justify-center text-white shadow-lg shadow-orange-500/20 font-black text-lg">
                <i class="fa-solid fa-rocket"></i>
            </div>
            <div>
                <span class="font-extrabold text-sm tracking-tight text-white block truncate max-w-[165px]"><?php echo htmlspecialchars($mktBrand ?? 'Khajurabazar'); ?></span>
                <span class="text-[10px] uppercase font-bold tracking-widest text-orange-400 block -mt-1">Growth Suite</span>
            </div>
        </div>

        <!-- Menu Navigation Items -->
        <div class="p-3 space-y-1.5 overflow-y-auto max-h-[calc(100vh-140px)]">
            <div class="px-3 py-1.5 text-[10px] font-bold tracking-wider uppercase text-slate-500">মার্কেটিং সেক্টরস</div>
            <?php foreach ($navLinks as $item): 
                $isActive = ($currentFile === $item['href']);
            ?>
                <a href="<?php echo htmlspecialchars($item['href']); ?>" 
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition group <?php echo $isActive ? 'bg-orange-500/15 text-orange-400 border border-orange-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/80'; ?>">
                    <span class="w-7 h-7 rounded-lg bg-slate-800/80 group-hover:bg-slate-800 flex items-center justify-center text-sm transition">
                        <i class="<?php echo $item['icon']; ?>"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="font-bold truncate"><?php echo htmlspecialchars($item['label']); ?></div>
                        <div class="text-[10px] text-slate-400 truncate font-normal"><?php echo htmlspecialchars($item['desc']); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Quick Footer Widget -->
    <div class="p-4 border-t border-slate-800/80 bg-slate-950/40">
        <div class="p-3 rounded-xl bg-slate-800/60 border border-slate-700/60 text-xs">
            <div class="flex items-center justify-between text-slate-400 text-[11px] mb-1">
                <span>আজকের বুস্ট স্ট্যাটাস</span>
                <span class="text-emerald-400 font-bold">Active</span>
            </div>
            <div class="text-[11px] text-slate-300 font-medium truncate">
                মেটা CAPI ও টিকটক রানিং
            </div>
        </div>
    </div>
</aside>

<!-- Mobile Overlay Backdrop -->
<div id="mobileBackdrop" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-30 hidden md:hidden"></div>
