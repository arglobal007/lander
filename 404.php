<?php
declare(strict_types=1);

/**
 * Universal Khajurabazar Branded 404 Error Page
 * FAANG High-Converting Recovery Experience
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 120 lines
 */

if (!headers_sent()) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>৪০৪ - পেজটি পাওয়া যায়নি | KhajuraBazar</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-8 text-center space-y-6">
        <!-- Brand Badge -->
        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 border border-emerald-200 rounded-full text-emerald-800 text-xs font-bold">
            <i class="fa-solid fa-basket-shopping text-emerald-600"></i> KhajuraBazar.store
        </div>

        <!-- 404 Graphic -->
        <div class="relative w-24 h-24 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 bg-amber-100 rounded-full animate-ping opacity-25"></div>
            <div class="relative w-20 h-20 bg-amber-50 rounded-full flex items-center justify-center border-2 border-amber-200 shadow-sm">
                <i class="fa-solid fa-compass-drafting text-amber-500 text-3xl"></i>
            </div>
        </div>

        <!-- Content -->
        <div class="space-y-2">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">পেজটি খুঁজে পাওয়া যায়নি!</h1>
            <p class="text-sm text-slate-500 leading-relaxed font-medium">
                দুঃখিত, আপনি যে লিংকটিতে প্রবেশ করেছেন তা হয়তো মেয়াদোত্তীর্ণ অথবা লিংকটি পরিবর্তন করা হয়েছে।
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-3 pt-2">
            <a href="/" class="w-full flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 px-6 rounded-2xl shadow-lg shadow-emerald-600/20 transition-all transform active:scale-95 text-base">
                <i class="fa-solid fa-store"></i> আমাদের শপ ও অফার দেখুন
            </a>

            <div class="grid grid-cols-2 gap-3 pt-1">
                <a href="tel:01836291136" class="flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-3 rounded-xl transition text-xs sm:text-sm">
                    <i class="fa-solid fa-phone text-emerald-600"></i> কল করুন
                </a>
                <a href="https://wa.me/8801836291136?text=%E0%A6%86%E0%A6%B8%E0%A6%B8%E0%A6%BE%E0%A6%B2%E0%A6%BE%E0%A6%AE%E0%A7%81%20%E0%A6%86%E0%A6%B2%E0%A6%BE%E0%A6%87%E0%A6%95%E0%A7%81%E0%A6%AE%2C%20%E0%A6%86%E0%A6%AE%E0%A6%BF%20%E0%A6%AA%E0%A6%A3%E0%A7%8D%E0%A6%AF%20%E0%A6%85%E0%A6%B0%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%20%E0%A6%95%E0%A6%B0%E0%A6%A4%E0%A7%87%20%E0%A6%9A%E0%A6%BE%E0%A6%87" target="_blank" class="flex items-center justify-center gap-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold py-3 px-3 rounded-xl transition text-xs sm:text-sm">
                    <i class="fa-brands fa-whatsapp text-emerald-600 text-base"></i> হোয়াটসঅ্যাপ
                </a>
            </div>
        </div>

        <!-- Footer Trust Note -->
        <p class="text-[11px] text-slate-400 font-medium pt-2">
            ✅ সারা বাংলাদেশে দ্রুত ক্যাশ অন ডেলিভারি সুবিধা
        </p>
    </div>
</body>
</html>
