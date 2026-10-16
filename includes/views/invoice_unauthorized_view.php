<?php
declare(strict_types=1);

/**
 * Invoice Unauthorized Access 403 View
 * Anti-IDOR security guard view template.
 */
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>অননুমোদিত এক্সেস | KhajuraBazar</title>
    <link rel="stylesheet" href="assets/css/tailwind.prod.css">
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4 font-sans">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-slate-200 p-8 text-center">
        <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl font-bold">
            ⚠️
        </div>
        <h2 class="text-xl font-extrabold text-slate-800 mb-2">অননুমোদিত ইনভয়েস এক্সেস</h2>
        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
            নিরাপত্তা ও গ্রাহকের গোপনীয়তা রক্ষার স্বার্থে সঠিক সিকিউরিটি টোকেন ছাড়া সরাসরি কোনো ক্যাশ মেমো বা ইনভয়েস দেখা সম্ভব নয়।
        </p>
        <div class="flex flex-col gap-3">
            <a href="track.php" class="w-full py-2.5 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-sm transition text-center">
                অর্ডার ও পার্সেল ট্র্যাক করুন
            </a>
            <a href="/" class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-sm transition text-center">
                হোমপেজে ফিরে যান
            </a>
        </div>
    </div>
</body>
</html>
<?php
exit;
