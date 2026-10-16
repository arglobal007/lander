<?php
declare(strict_types=1);

/**
 * Component: Advance Payment Submitted Success Banner
 * Modular component extracted from pay_advance.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-center space-y-3">
    <div class="w-12 h-12 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto text-xl shadow-sm">
        <i class="fa-solid fa-check"></i>
    </div>
    <h3 class="text-base font-bold text-emerald-900">পেমেন্ট তথ্য সফলভাবে জমা হয়েছে!</h3>
    <p class="text-xs text-emerald-700">
        আপনার ট্রানজেকশন আইডি: <span class="font-mono font-bold bg-white px-2 py-0.5 rounded border border-emerald-300"><?= htmlspecialchars((string)($order['rto_advance_trxid'] ?? '')) ?></span>।<br>
        আমাদের টিম যাচাই করে আপনার পার্সেলটি দ্রুত কুরিয়ারে হস্তান্তর করবে।
    </p>
    <a href="https://wa.me/88<?= preg_replace('/\D+/', '', $supportWa) ?>?text=<?= urlencode("আসসালামু আলাইকুম, আমি অর্ডার #{$order['order_number']} এর ৳{$advanceAmt} অগ্রিম চার্জ পরিশোধ করেছি। TrxID: " . ($order['rto_advance_trxid'] ?? '')) ?>" target="_blank" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl text-xs font-bold transition shadow-sm">
        <i class="fa-brands fa-whatsapp text-sm"></i> হোয়াটসঅ্যাপে নিশ্চিত করুন
    </a>
</div>
