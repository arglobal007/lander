<?php
declare(strict_types=1);

/**
 * Commercial SaaS Subscription Receipt & Tax Invoice Generator
 * Generates enterprise print-ready A4 receipts for verified merchant subscription payments.
 * 
 * Line limit: < 250 lines (Strict Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/platform_billing_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$admin = baby_katha_current_admin() ?? [];
$currentTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    die('ভুল ইনভয়েস আইডি দেওয়া হয়েছে।');
}

$invoice = PlatformBillingService::getInvoiceData($pdo, $id, $currentTenantId > 1 ? $currentTenantId : null);
if (!$invoice) {
    http_response_code(404);
    die('ইনভয়েস পাওয়া যায়নি অথবা আপনার এই ইনভয়েস দেখার অনুমতি নেই।');
}

$invNumber = 'KB-SUB-' . date('Ym', strtotime($invoice['paid_at'])) . '-' . str_pad((string)$invoice['id'], 5, '0', STR_PAD_LEFT);
$amount = (float)$invoice['amount'];
$paidDate = date('d M Y, h:i A', strtotime($invoice['paid_at']));
$nextDueDate = !empty($invoice['next_due_date']) ? date('d M Y', strtotime($invoice['next_due_date'])) : 'N/A';
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaaS Invoice <?= htmlspecialchars($invNumber) ?> | BebshaBD Network</title>
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .print-card { box-shadow: none !important; border: 1px solid #e2e8f0 !important; max-width: 100% !important; border-radius: 0 !important; }
        }
    </style>
</head>
<body class="p-3 sm:p-6 text-slate-800 antialiased font-sans">
    <!-- Top Floating Actions Bar -->
    <div class="max-w-3xl mx-auto mb-4 flex items-center justify-between no-print">
        <a href="billing.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-700 shadow-2xs transition">
            <i class="fa-solid fa-arrow-left"></i> বিলিং ড্যাশবোর্ডে ফিরুন
        </a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-print"></i> রিসিট প্রিন্ট / PDF সংরক্ষণ
            </button>
        </div>
    </div>

    <!-- Official Invoice Paper Sheet -->
    <div class="max-w-3xl mx-auto bg-white rounded-3xl border border-slate-200/90 shadow-xl overflow-hidden print-card">
        <!-- Header Banner -->
        <div class="p-6 sm:p-8 bg-linear-to-r from-slate-900 via-slate-800 to-indigo-950 text-white relative">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-700/60 pb-6">
                <div>
                    <div class="text-xs font-mono font-bold tracking-widest text-indigo-400 uppercase">ENTERPRISE SAAS INVOICE</div>
                    <h1 class="text-2xl font-black tracking-tight text-white mt-1">BebshaBD Platform</h1>
                    <div class="text-xs text-slate-400 mt-0.5">ক্লাউড ই-কমার্স অবকাঠামো ও মাল্টি-টেন্যান্ট ইঞ্জিন</div>
                </div>
                <!-- Paid Stamp Badge -->
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-mono font-black tracking-wider uppercase">
                    <i class="fa-solid fa-circle-check text-emerald-400"></i> PAYMENT VERIFIED
                </div>
            </div>

            <!-- Invoice Meta Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 text-xs">
                <div>
                    <div class="text-slate-400 font-medium">ইনভয়েস নম্বর:</div>
                    <div class="font-mono font-extrabold text-white mt-0.5 select-all"><?= htmlspecialchars($invNumber) ?></div>
                </div>
                <div>
                    <div class="text-slate-400 font-medium">পরিশোধের তারিখ:</div>
                    <div class="font-mono font-semibold text-white mt-0.5"><?= htmlspecialchars($paidDate) ?></div>
                </div>
                <div>
                    <div class="text-slate-400 font-medium">পরবর্তী বিলিং ডেট:</div>
                    <div class="font-mono font-semibold text-emerald-300 mt-0.5"><?= htmlspecialchars($nextDueDate) ?></div>
                </div>
                <div>
                    <div class="text-slate-400 font-medium">পেমেন্ট মেথড:</div>
                    <div class="font-mono font-bold text-amber-300 mt-0.5"><?= htmlspecialchars((string)$invoice['payment_method']) ?></div>
                </div>
            </div>
        </div>

        <!-- Bill Details & Merchant Profile -->
        <div class="p-6 sm:p-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50/80 p-4 sm:p-5 rounded-2xl border border-slate-100">
                <div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">বিল প্রাপক (Billed To):</div>
                    <div class="text-base font-extrabold text-slate-900 mt-1"><?= htmlspecialchars((string)$invoice['store_name']) ?></div>
                    <div class="text-xs text-slate-600 font-medium mt-0.5">রেফারেন্স কোড: <span class="font-mono font-bold text-indigo-700">STORE-<?= (int)$invoice['tenant_id'] ?></span></div>
                    <div class="text-xs text-slate-500 font-mono mt-0.5"><?= htmlspecialchars((string)($invoice['domain'] ?: (function_exists('baby_katha_master_domain') ? baby_katha_master_domain() : 'Online Store'))) ?></div>
                    <?php if (!empty($invoice['phone'])): ?>
                        <div class="text-xs text-slate-500 mt-0.5"><i class="fa-solid fa-phone text-[10px] text-slate-400"></i> <?= htmlspecialchars((string)$invoice['phone']) ?></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">পেমেন্ট অডিট রেফারেন্স:</div>
                    <div class="text-xs text-slate-700 mt-1 space-y-1">
                        <div>ট্রানজাকশন আইডি (TrxID): <span class="font-mono font-black text-slate-900 bg-white px-2 py-0.5 rounded border border-slate-200"><?= htmlspecialchars((string)($invoice['trx_id'] ?: 'N/A')) ?></span></div>
                        <div>স্ট্যাটাস: <span class="font-bold text-emerald-700">সম্পূর্ণ পরিশোধিত (Paid)</span></div>
                        <div>অডিট টাইমস্ট্যাম্প: <span class="font-mono text-slate-500"><?= htmlspecialchars((string)$invoice['paid_at']) ?></span></div>
                    </div>
                </div>
            </div>

            <!-- Items Breakdown Table -->
            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">সেবার বিবরণ (Description)</th>
                            <th class="py-3 px-4 text-center">মেয়াদ</th>
                            <th class="py-3 px-4 text-right">পরিমাণ (Amount)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-4 px-4 space-y-1">
                                <div class="font-extrabold text-slate-900 text-sm">মাসিক এন্টারপ্রাইজ SaaS প্ল্যাটফর্ম সাবস্ক্রিপশন ফি</div>
                                <div class="text-xs text-slate-500 leading-relaxed">
                                    হোস্টিং, মাল্টি-টেন্যান্ট ডেটাবেজ আইসোলেশন, উচ্চগতির চেকআউট ল্যান্ডার, OMS অর্ডার ম্যানেজমেন্ট, ফ্রড অ্যালার্ট এবং অটোমেটেড কুরিয়ার ব্রিজ সার্ভিস।
                                </div>
                                <?php 
                                    $dispNote = !empty($invoice['payment_notes']) ? $invoice['payment_notes'] : (!empty($invoice['notes']) ? $invoice['notes'] : '');
                                    if (!empty($dispNote)): 
                                ?>
                                    <div class="text-[11px] font-medium text-indigo-700 bg-indigo-50/80 inline-block px-2 py-0.5 rounded mt-1">
                                        নোট: <?= htmlspecialchars((string)$dispNote) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4 text-center font-mono font-medium text-slate-700 whitespace-nowrap">
                                ৩০ দিন (পরবর্তী বিল: <?= htmlspecialchars($nextDueDate) ?>)
                            </td>
                            <td class="py-4 px-4 text-right font-mono font-extrabold text-slate-900 text-sm whitespace-nowrap">
                                ৳<?= number_format($amount, 2) ?>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200">
                        <tr>
                            <td colspan="2" class="py-3 px-4 text-right font-bold text-slate-600">সর্বমোট প্রদেয়:</td>
                            <td class="py-3 px-4 text-right font-mono font-black text-base text-slate-900">৳<?= number_format($amount, 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="2" class="py-3 px-4 text-right font-bold text-emerald-700">পরিশোধিত অর্থ (Paid via <?= htmlspecialchars((string)$invoice['payment_method']) ?>):</td>
                            <td class="py-3 px-4 text-right font-mono font-black text-base text-emerald-600">৳<?= number_format($amount, 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="2" class="py-2.5 px-4 text-right font-bold text-slate-500">অবশিষ্ট বকেয়া (Due Balance):</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-sm text-slate-500">৳০.০০</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Footer Notice & Signature Authority -->
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 text-xs text-slate-500">
                <div class="space-y-0.5">
                    <div class="font-bold text-slate-700">BebshaBD প্ল্যাটফর্ম অথরিটি</div>
                    <div>এটি একটি কম্পিউটারাইজড মানি রিসিট। কোনো ফিজিক্যাল স্বাক্ষরের প্রয়োজন নেই।</div>
                    <div>পেমেন্ট সাপোর্ট: <span class="font-mono font-bold text-slate-800">01836-291136</span> (WhatsApp / Call)</div>
                </div>
                <div class="text-right sm:self-end">
                    <div class="w-32 border-b border-slate-400 pb-1 text-center font-script text-xs font-serif text-slate-700">Verified System</div>
                    <div class="text-[10px] text-slate-400 mt-0.5 text-center">Authorized Digital Stamp</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
