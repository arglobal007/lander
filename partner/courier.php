<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Branch Courier Booking Desk
 * Direct Pathao / Steadfast Dispatch Locked to Partner Store
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/manual_order_service.php';
require_once __DIR__ . '/../includes/services/branch_courier_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$storeId = (int)$partner['pathao_store_id'];
$tenantId = (int)$partner['tenant_id'];

$pdo = baby_katha_db();
$flash = '';
$flashType = 'success';

// Handle Single Order Courier Dispatch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $action = (string)($_POST['action'] ?? 'single_order');
    if ($action === 'single_order') {
        $name    = trim((string)($_POST['customer_name'] ?? ''));
        $phone   = trim((string)($_POST['customer_phone'] ?? ''));
        $address = trim((string)($_POST['shipping_address'] ?? ''));
        $amount  = (float)($_POST['total_amount'] ?? 0);
        $desc    = trim((string)($_POST['item_description'] ?? 'Baby Product'));
        
        if (strlen($name) >= 2 && strlen($phone) >= 10 && strlen($address) >= 5) {
            $prods = ManualOrderService::getProducts($pdo, $tenantId, $partnerId);
            $pId = !empty($prods[0]['id']) ? (int)$prods[0]['id'] : 1;
            $pName = !empty($desc) ? $desc : (!empty($prods[0]['name']) ? (string)$prods[0]['name'] : 'Standard Item');

            $payload = [
                'customer_name'        => $name,
                'customer_phone'       => $phone,
                'shipping_address'     => $address,
                'items'                => [
                    [
                        'product_id' => $pId,
                        'name'       => $pName,
                        'quantity'   => 1,
                        'price'      => $amount,
                    ]
                ],
                'push_courier'         => true,
                'courier_provider'     => 'pathao',
                'branch_id'            => $branchId,
                'courier_store_id'     => $storeId,
                'assigned_employee_id' => $partnerId,
                'tenant_id'            => $tenantId,
                'created_by'           => (string)($partner['name'] ?? 'Partner Admin'),
                'source_filename'      => 'Partner Courier Desk',
                'note'                 => $desc,
            ];
            $res = ManualOrderService::createOrder($pdo, $payload);
            if (!empty($res['success'])) {
                $flash = (string)($res['message'] ?? 'অর্ডার তৈরি ও কুরিয়ারে সফলভাবে এন্ট্রি হয়েছে!');
                if (!empty($res['courier_result']) && empty($res['courier_result']['success'])) {
                    $flash .= ' (কুরিয়ার নোট: ' . ($res['courier_result']['message'] ?? 'পিকআপ পেন্ডিং') . ')';
                }
            } else {
                $flash = 'ত্রুটি: ' . ($res['message'] ?? 'অর্ডার তৈরি করা যায়নি');
                $flashType = 'error';
            }
        } else {
            $flash = 'অনুগ্রহ করে গ্রাহকের নাম, সঠিক ফোন নাম্বার ও বিস্তারিত ঠিকানা দিন।';
            $flashType = 'error';
        }
    }
}

$pageTitle = 'কুরিয়ার ও পার্সেল বুকিং ডেস্ক | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Top Header Banner -->
    <div class="executive-card rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 border-cyan-500/30">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                    🚚 স্বয়ংক্রিয় কুরিয়ার রাউটিং
                </span>
                <span class="text-xs text-slate-400">পাঠাও OMS সরাসরি সংযুক্ত</span>
            </div>
            <h1 class="text-2xl font-black text-white">ব্রাঞ্চ কুরিয়ার ও পার্সেল বুকিং ডেস্ক</h1>
            <p class="text-sm text-slate-300 mt-1">
                এখানে বুক করা প্রতিটি পার্সেল সরাসরি আপনার ব্রাঞ্চ (<span class="text-emerald-400 font-semibold"><?= htmlspecialchars($partner['branch_name']) ?></span>) এবং পাঠাও স্টোর (<span class="text-cyan-400 font-bold">Store #<?= $storeId ?></span>) থেকে পিকআপের জন্য নিবন্ধিত হবে।
            </p>
        </div>

        <div class="px-4 py-3 rounded-xl bg-slate-900 border border-slate-800 text-xs text-slate-300">
            <div class="text-slate-400 text-[11px]">নির্ধারিত পিকআপ ঠিকানা:</div>
            <div class="font-bold text-white mt-0.5"><?= htmlspecialchars($partner['branch_name']) ?></div>
            <div class="text-cyan-400 font-mono mt-0.5">Pathao Store ID: #<?= $storeId ?></div>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold flex items-center gap-3 <?= $flashType === 'success' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' ?>">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-400' : 'fa-circle-xmark text-rose-400' ?>"></i>
        <span><?= htmlspecialchars($flash) ?></span>
    </div>
    <?php endif; ?>

    <!-- Single Order Courier Booking Form -->
    <div class="executive-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white flex items-center gap-2 pb-4 border-b border-slate-800">
            <i class="fa-solid fa-paper-plane text-emerald-400"></i>
            ১-ক্লিক দ্রুত পার্সেল এন্ট্রি (Single Booking)
        </h2>

        <form method="POST" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <input type="hidden" name="action" value="single_order">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">গ্রাহকের নাম *</label>
                <input type="text" name="customer_name" required placeholder="যেমন: রাশেদুল ইসলাম" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">গ্রাহকের মোবাইল নাম্বার *</label>
                <input type="text" name="customer_phone" required placeholder="017xxxxxxxx" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">আদায়ের পরিমাণ (COD ৳) *</label>
                <input type="number" step="1" name="total_amount" required placeholder="যেমন: 1250" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">সম্পূর্ণ ডেলিভারি ঠিকানা (জেলা ও থানা সহ) *</label>
                <textarea name="shipping_address" rows="2" required placeholder="যেমন: বাড়ি ১২, রোড ৫, মিরপুর ১০, ঢাকা" 
                          class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">পণ্যের বিবরণ (Item Description)</label>
                <input type="text" name="item_description" value="বাটন ডায়াপার ৪-পিস" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2 lg:col-span-3 pt-2">
                <button type="submit" class="px-8 py-3 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30 flex items-center gap-2.5 transition-all">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                    <span>কনফার্ম করুন ও পাঠাও স্টোর #<?= $storeId ?>-এ বুক করুন</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Quick Info Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="executive-card rounded-2xl p-6">
            <h3 class="text-sm font-bold text-white flex items-center gap-2 mb-3">
                <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                কুরিয়ার সিকিউরিটি ও স্টোর আইসোলেশন
            </h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                আপনার ব্রাঞ্চের সকল পার্সেল স্বয়ংক্রিয়ভাবে পাঠাওয়ের নিজস্ব এপিআই-র মাধ্যমে নির্দিষ্ট ব্রাঞ্চ অ্যাকাউন্টে অ্যাসাইন হয়। আপনার বা আপনার সাব-স্টাফের কোনো পার্সেল অন্য কোনো স্টোরে মিক্স হওয়ার সম্ভাবনা প্রযুক্তিগতভাবে শূন্য।
            </p>
        </div>

        <div class="executive-card rounded-2xl p-6">
            <h3 class="text-sm font-bold text-white flex items-center gap-2 mb-3">
                <i class="fa-solid fa-clock-rotate-left text-cyan-400"></i>
                রিটার্ন ও ডেলিভারি ট্র্যাকিং
            </h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                পার্সেল ডেলিভারি সম্পন্ন হলে সাথে সাথে আপনার P&L লেজারে ৫০% প্রফিট জমা হয়। আর কোনো পার্সেল রিটার্ন আসলে কুরিয়ার রিটার্ন চার্জ স্বচ্ছভাবে লেজার থেকে প্রদর্শিত হয়।
            </p>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
