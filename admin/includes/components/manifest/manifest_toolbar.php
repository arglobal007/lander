<?php
declare(strict_types=1);

/**
 * Enterprise Manifest Top Action Toolbar
 * Modular component extracted from print_manifest.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Top Action Toolbar (Hidden in Print) -->
<div class="no-print max-w-5xl mx-auto bg-slate-900 text-white rounded-2xl p-4 mb-6 shadow-xl flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <a href="courier_hub.php" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold transition flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> কুরিয়ার হাব
        </a>
        <div>
            <h1 class="text-base font-black flex items-center gap-2">
                <span>📦 মাল প্যাকিং চালান ও পিকলিস্ট</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold">মোট: <?= $totalParcels ?> টি পার্সেল</span>
            </h1>
            <p class="text-xs text-slate-400">প্যাকারদের জন্য স্পেশাল সাইজ ও ক্যাশ কালেকশন ভিউ। কোনো কাস্টমাইজেশন ছাড়া ১-ক্লিকেই প্রিন্ট রেডি।</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Hub Switchers -->
        <div class="bg-slate-800 p-1 rounded-xl flex items-center text-xs font-bold">
            <a href="print_manifest.php?hub=all" class="px-2.5 py-1.5 rounded-lg <?= $hub === 'all' ? 'bg-orange-600 text-white' : 'text-slate-400 hover:text-white' ?>">সবগুলো (১৬)</a>
            <a href="print_manifest.php?hub=dhaka" class="px-2.5 py-1.5 rounded-lg <?= $hub === 'dhaka' ? 'bg-orange-600 text-white' : 'text-slate-400 hover:text-white' ?>">ঢাকা হাব (১২)</a>
            <a href="print_manifest.php?hub=jashore" class="px-2.5 py-1.5 rounded-lg <?= $hub === 'jashore' ? 'bg-orange-600 text-white' : 'text-slate-400 hover:text-white' ?>">যশোর হাব (৪)</a>
        </div>

        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black shadow-lg transition flex items-center gap-2">
            <i class="fa-solid fa-print"></i> A4 প্রিন্ট / সেভ PDF
        </button>
        <a href="print_stickers.php?hub=<?= $hub ?>" target="_blank" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black transition flex items-center gap-1.5">
            <i class="fa-solid fa-tags"></i> ১২-পিস স্টিকার
        </a>
        <button onclick="copyShareLink()" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-500 text-white text-xs font-black transition flex items-center gap-1.5">
            <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp শেয়ার লিংক
        </button>
    </div>
</div>
