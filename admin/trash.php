<?php
declare(strict_types=1);

/**
 * Admin Trash & Data Recovery Hub
 * Strictly < 250 lines (FAANG Modular Rule 3)
 * @version 2.2.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/trash_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$flashMsg = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));
    try {
        if ($action === 'restore') {
            $entity = trim((string)($_POST['entity'] ?? '')); $id = (int)($_POST['id'] ?? 0);
            if (TrashService::restore($pdo, $entity, $id)) $flashMsg = 'আইটেমটি সফলভাবে পুনরুদ্ধার (Restore) করা হয়েছে!';
        } elseif ($action === 'purge') {
            $entity = trim((string)($_POST['entity'] ?? '')); $id = (int)($_POST['id'] ?? 0); $pin = trim((string)($_POST['security_pin'] ?? ''));
            if (TrashService::purge($pdo, $entity, $id, $pin)) $flashMsg = 'আইটেমটি ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলা হয়েছে।';
        } elseif ($action === 'purge_expired') {
            $pin = trim((string)($_POST['security_pin'] ?? '')); $tId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
            $count = TrashService::purgeExpired($pdo, $pin, 30, $tId);
            $flashMsg = "{$count} টি মেয়াদোত্তীর্ণ আইটেম স্থায়ীভাবে মুছে ফেলা হয়েছে।";
        } elseif ($action === 'update_pin') {
            $currPin = trim((string)($_POST['current_pin'] ?? '')); $newPin = trim((string)($_POST['new_pin'] ?? ''));
            if (TrashService::updatePin($pdo, $newPin, $currPin)) $flashMsg = 'সিকিউরিটি পিন সফলভাবে আপডেট করা হয়েছে!';
        }
    } catch (Throwable $e) { $flashMsg = $e->getMessage(); $flashType = 'error'; }
}

$activeTab = trim((string)($_GET['tab'] ?? 'all'));
if (!in_array($activeTab, ['all', 'order', 'product'], true)) $activeTab = 'all';
$searchQuery = trim((string)($_GET['q'] ?? ''));

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$counts = TrashService::getCounts($pdo, $tenantId);
$items = TrashService::getTrashItems($pdo, $activeTab, $searchQuery, 100, $tenantId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8 space-y-6" x-data="{ purgeModal: false, purgeId: null, purgeEntity: '', purgeTitle: '', pinModal: false, expiredModal: false, pinInput: '' }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-trash-can text-rose-600"></i> ট্র্যাশ ও ডাটা রিকভারি হাব
            </h1>
            <p class="text-sm text-slate-500 mt-1">ভুলে মুছে ফেলা অর্ডার ও প্রোডাক্ট ৩০ দিনের মধ্যে ফিরিয়ে আনুন। পার্মানেন্ট ডিলিটে সিকিউরিটি পিন বাধ্যতামূলক।</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="pinModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg shadow-sm hover:bg-slate-50">
                <i class="fa-solid fa-shield-halved text-amber-500"></i> সিকিউরিটি পিন সেটিংস
            </button>
            <button @click="expiredModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg hover:bg-rose-100">
                <i class="fa-solid fa-fire text-rose-600"></i> মেয়াদোত্তীর্ণ ট্র্যাশ মুছুন
            </button>
        </div>
    </div>

    <?php if ($flashMsg !== ''): ?>
    <div class="p-4 rounded-xl text-sm font-medium flex items-center justify-between shadow-sm <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
        <div class="flex items-center gap-2">
            <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-rose-600' ?>"></i>
            <span><?= htmlspecialchars($flashMsg) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">মোট ট্র্যাশ আইটেম</p><p class="text-2xl font-bold text-slate-900 mt-1"><?= number_format($counts['total']) ?></p><p class="text-xs text-slate-400 mt-1">সর্বোচ্চ ৩০ দিন সংরক্ষিত</p></div>
        <div class="bg-white p-5 rounded-2xl border border-blue-200 bg-blue-50/20 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-blue-600">মুছে ফেলা অর্ডার</p><p class="text-2xl font-bold text-blue-900 mt-1"><?= number_format($counts['orders']) ?></p><p class="text-xs text-blue-600/70 mt-1">১-ক্লিকে ফিরিয়ে আনা যায়</p></div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-amber-600">মুছে ফেলা প্রোডাক্ট</p><p class="text-2xl font-bold text-amber-900 mt-1"><?= number_format($counts['products']) ?></p><p class="text-xs text-amber-600/70 mt-1">১-ক্লিকে স্টক পুনরুদ্ধার</p></div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">সিকিউরিটি পিন প্রোটেকশন</p><p class="text-sm font-bold text-emerald-900 mt-2 flex items-center gap-1.5"><i class="fa-solid fa-lock text-emerald-600"></i> সক্রিয় (ডিফল্ট: 1234)</p><p class="text-xs text-emerald-600/70 mt-1">পার্মানেন্ট ডিলিট সুরক্ষিত</p></div>
    </div>

    <!-- Filter Bar & Search -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="flex items-center gap-2 w-full md:w-auto">
            <a href="?tab=all" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">সব (<?= $counts['total'] ?>)</a>
            <a href="?tab=order" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'order' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">অর্ডার (<?= $counts['orders'] ?>)</a>
            <a href="?tab=product" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'product' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">প্রোডাক্ট (<?= $counts['products'] ?>)</a>
        </div>
        <form method="GET" class="flex items-center gap-2 w-full md:w-72">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
            <div class="relative w-full">
                <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="আইটেম বা ফোন খুঁজুন..." class="w-full text-xs pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-900 focus:outline-none">
                <i class="fa-solid fa-search absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
            </div>
            <button type="submit" class="px-3 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-200">খুঁজুন</button>
        </form>
    </div>

    <!-- Trash Items Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-semibold text-xs border-b border-slate-200">
                    <tr><th class="py-3 px-4">ধরণ</th><th class="py-3 px-4">আইটেমের বিবরণ</th><th class="py-3 px-4">মূল্য / পরিমাণ</th><th class="py-3 px-4">ডিলিটের সময়</th><th class="py-3 px-4">মেয়াদ বাকি</th><th class="py-3 px-4 text-right">অ্যাকশন</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="py-12 text-center text-slate-400"><i class="fa-solid fa-trash-can-arrow-up text-3xl mb-2 text-slate-300"></i><p class="font-medium text-slate-500">ট্র্যাশ সম্পূর্ণ খালি!</p><p class="text-xs text-slate-400">মুছে ফেলা কোনো আইটেম পাওয়া যায়নি।</p></td></tr>
                    <?php else: foreach ($items as $item): ?>
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium <?= $item['entity'] === 'order' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' ?>">
                                <i class="fa-solid <?= $item['entity'] === 'order' ? 'fa-box' : 'fa-tag' ?> text-[10px]"></i>
                                <?= $item['entity'] === 'order' ? 'অর্ডার' : 'প্রোডাক্ট' ?>
                            </span>
                        </td>
                        <td class="py-3 px-4"><p class="font-semibold text-slate-900"><?= htmlspecialchars($item['title']) ?></p><p class="text-xs text-slate-500"><?= htmlspecialchars($item['subtitle']) ?></p></td>
                        <td class="py-3 px-4 font-semibold text-slate-800">৳<?= number_format($item['amount'], 2) ?></td>
                        <td class="py-3 px-4 text-xs text-slate-500"><?= date('d M Y, h:i A', strtotime($item['deleted_at'])) ?></td>
                        <td class="py-3 px-4"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold <?= $item['days_remaining'] <= 3 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' ?>"><?= $item['days_remaining'] ?> দিন বাকি</span></td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <form method="POST" onsubmit="return confirm('এই আইটেমটি কি রিস্টোর করতে চান?');">
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="entity" value="<?= $item['entity'] ?>">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg"><i class="fa-solid fa-rotate-left"></i> রিস্টোর</button>
                                </form>
                                <button type="button" @click="purgeModal = true; purgeId = <?= $item['id'] ?>; purgeEntity = '<?= $item['entity'] ?>'; purgeTitle = '<?= htmlspecialchars($item['title'], ENT_QUOTES) ?>';" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg"><i class="fa-solid fa-trash-can"></i> পার্মানেন্ট মুছুন</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/includes/components/trash_modals.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
