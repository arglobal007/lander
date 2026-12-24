<?php
declare(strict_types=1);

/**
 * Admin Trash & Data Recovery Hub
 * Strictly < 230 lines (FAANG Modular Rule 3)
 * Full Admin Authority: Direct Purge & Bulk Select-All Power without PIN road blocks.
 * @version 3.0.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/trash_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$flashMsg = '';
$flashType = 'success';
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));
    try {
        baby_katha_require_csrf(true);
        if ($action === 'restore') {
            $entity = trim((string)($_POST['entity'] ?? '')); $id = (int)($_POST['id'] ?? 0);
            if (TrashService::restore($pdo, $entity, $id)) $flashMsg = 'আইটেমটি সফলভাবে পুনরুদ্ধার (Restore) করা হয়েছে!';
        } elseif ($action === 'purge') {
            $entity = trim((string)($_POST['entity'] ?? '')); $id = (int)($_POST['id'] ?? 0);
            if (TrashService::purge($pdo, $entity, $id)) $flashMsg = 'আইটেমটি ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলা হয়েছে।';
        } elseif ($action === 'bulk_purge') {
            $items = (array)($_POST['items'] ?? []);
            $count = TrashService::purgeBulk($pdo, $items, $tenantId);
            $flashMsg = "{$count} টি আইটেম স্থায়ীভাবে মুছে ফেলা হয়েছে।";
        } elseif ($action === 'bulk_restore') {
            $items = (array)($_POST['items'] ?? []);
            $count = TrashService::restoreBulk($pdo, $items, $tenantId);
            $flashMsg = "{$count} টি আইটেম সফলভাবে পুনরুদ্ধার করা হয়েছে!";
        } elseif ($action === 'purge_expired') {
            $count = TrashService::purgeExpired($pdo, 30, $tenantId);
            $flashMsg = "{$count} টি মেয়াদোত্তীর্ণ আইটেম স্থায়ীভাবে মুছে ফেলা হয়েছে।";
        }
    } catch (Throwable $e) { $flashMsg = $e->getMessage(); $flashType = 'error'; }
}

$activeTab = trim((string)($_GET['tab'] ?? 'all'));
if (!in_array($activeTab, ['all', 'order', 'product'], true)) $activeTab = 'all';
$searchQuery = trim((string)($_GET['q'] ?? ''));

$counts = TrashService::getCounts($pdo, $tenantId);
$items = TrashService::getTrashItems($pdo, $activeTab, $searchQuery, 100, $tenantId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8 pb-20 md:pb-8 max-w-7xl mx-auto space-y-6" x-data="{
    purgeModal: false,
    purgeId: null,
    purgeEntity: '',
    purgeTitle: '',
    bulkPurgeModal: false,
    expiredModal: false,
    selectedItems: [],
    toggleAll(e) {
        const cbs = Array.from(document.querySelectorAll('.trash-row-checkbox'));
        this.selectedItems = e.target.checked ? cbs.map(cb => cb.value) : [];
    },
    clearSelection() {
        this.selectedItems = [];
    }
}" @keydown.escape.window="purgeModal = false; bulkPurgeModal = false; expiredModal = false">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-trash-can text-rose-600"></i> ট্র্যাশ ও ডাটা রিকভারি হাব
            </h1>
            <p class="text-sm text-slate-500 mt-1">ভুলে মুছে ফেলা অর্ডার ও প্রোডাক্ট ৩০ দিনের মধ্যে ফিরিয়ে আনুন। এডমিনের সম্পূর্ণ ক্ষমতায় ১-ক্লিকে রিস্টোর বা পার্মানেন্ট ডিলিট করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="expiredModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg hover:bg-rose-100 transition shadow-xs">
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
        <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">এডমিন পাওয়ার কন্ট্রোল</p><p class="text-sm font-bold text-emerald-900 mt-2 flex items-center gap-1.5"><i class="fa-solid fa-unlock-keyhole text-emerald-600"></i> ফুল এক্সেস (আনলকড)</p><p class="text-xs text-emerald-600/70 mt-1">সরাসরি ১-ক্লিকে পার্মানেন্ট রিমুভ</p></div>
    </div>

    <!-- Filter Bar & Search -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <a href="?tab=all" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'all' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">সব (<?= $counts['total'] ?>)</a>
            <a href="?tab=order" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'order' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">অর্ডার (<?= $counts['orders'] ?>)</a>
            <a href="?tab=product" class="px-4 py-2 text-xs font-semibold rounded-lg <?= $activeTab === 'product' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">প্রোডাক্ট (<?= $counts['products'] ?>)</a>
        </div>
        <form method="GET" class="flex items-center gap-2 w-full md:w-72" role="search">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
            <div class="relative w-full">
                <label for="trashSearchInput" class="sr-only">আইটেম বা ফোন খুঁজুন</label>
                <input type="text" id="trashSearchInput" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="আইটেম বা ফোন খুঁজুন..." autocomplete="off" aria-label="আইটেম বা ফোন খুঁজুন" class="w-full text-xs pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-slate-900 focus:outline-none">
                <i class="fa-solid fa-search absolute left-2.5 top-2.5 text-slate-400 text-xs" aria-hidden="true"></i>
            </div>
            <button type="submit" class="px-3 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-200">খুঁজুন</button>
        </form>
    </div>

    <!-- Floating Bulk Action Toolbar -->
    <div x-cloak x-show="selectedItems.length > 0" x-transition class="bg-slate-900 text-white p-3 sm:p-4 rounded-2xl shadow-xl flex flex-wrap items-center justify-between gap-3 border border-slate-800">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-rose-500/20 text-rose-400 font-bold text-xs flex items-center justify-center">
                <i class="fa-solid fa-check-double"></i>
            </span>
            <span class="text-xs sm:text-sm font-semibold">নির্বাচিত আইটেম: <strong class="text-amber-400" x-text="selectedItems.length"></strong> টি</span>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" onsubmit="return confirm('নির্বাচিত সব আইটেম কি রিস্টোর করতে চান?');" class="inline">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="bulk_restore">
                <template x-for="item in selectedItems" :key="item">
                    <input type="hidden" name="items[]" :value="item">
                </template>
                <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-emerald-300 bg-emerald-950/80 border border-emerald-600/40 rounded-xl hover:bg-emerald-900 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate-left"></i> একবারে রিস্টোর
                </button>
            </form>
            <button type="button" @click="bulkPurgeModal = true" class="px-3 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-trash-can"></i> একবারে পার্মানেন্ট মুছুন
            </button>
            <button type="button" @click="clearSelection()" class="px-2.5 py-1.5 text-xs text-slate-400 hover:text-white transition">
                <i class="fa-solid fa-xmark"></i> বাতিল
            </button>
        </div>
    </div>

    <!-- Trash Items Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="block lg:hidden p-4 space-y-3">
            <?php if (empty($items)): ?>
                <div class="py-10 text-center text-slate-400 text-xs">ট্র্যাশ সম্পূর্ণ খালি!</div>
            <?php else: foreach ($items as $item): ?>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <label class="flex items-start gap-2 min-w-0 cursor-pointer">
                            <input type="checkbox" class="trash-row-checkbox w-4 h-4 mt-0.5 rounded text-rose-600 border-slate-300" value="<?= $item['entity'] . ':' . $item['id'] ?>" x-model="selectedItems">
                            <div class="min-w-0"><p class="font-bold text-slate-900 truncate"><?= htmlspecialchars($item['title']) ?></p><p class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($item['subtitle']) ?></p></div>
                        </label>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= $item['entity'] === 'order' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' ?>"><?= $item['entity'] === 'order' ? 'অর্ডার' : 'প্রোডাক্ট' ?></span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                        <strong class="text-slate-800">৳<?= number_format($item['amount'], 2) ?></strong>
                        <span><?= $item['days_remaining'] ?> দিন বাকি</span>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <form method="POST" onsubmit="return confirm('এই আইটেমটি কি রিস্টোর করতে চান?');" class="flex-1">
                            <?= baby_katha_csrf_field() ?>
                            <input type="hidden" name="action" value="restore"><input type="hidden" name="entity" value="<?= $item['entity'] ?>"><input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="w-full py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 rounded-lg">রিস্টোর</button>
                        </form>
                        <button type="button" @click="purgeModal = true; purgeId = <?= $item['id'] ?>; purgeEntity = '<?= $item['entity'] ?>'; purgeTitle = '<?= htmlspecialchars($item['title'], ENT_QUOTES) ?>';" class="flex-1 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 rounded-lg">পার্মানেন্ট মুছুন</button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div id="trashTableWrap" class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-semibold text-xs border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-10 text-center">
                            <input type="checkbox" id="trashSelectAll" name="select_all_trash" aria-label="সব আইটেম নির্বাচন করুন" @change="toggleAll($event)" title="সব সিলেক্ট করুন" class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-slate-300 cursor-pointer">
                        </th>
                        <th class="py-3 px-4">ধরণ</th>
                        <th class="py-3 px-4">আইটেমের বিবরণ</th>
                        <th class="py-3 px-4">মূল্য / পরিমাণ</th>
                        <th class="py-3 px-4">ডিলিটের সময়</th>
                        <th class="py-3 px-4">মেয়াদ বাকি</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="py-12 text-center text-slate-400"><i class="fa-solid fa-trash-can-arrow-up text-3xl mb-2 text-slate-300"></i><p class="font-medium text-slate-500">ট্র্যাশ সম্পূর্ণ খালি!</p><p class="text-xs text-slate-400">মুছে ফেলা কোনো আইটেম পাওয়া যায়নি।</p></td></tr>
                    <?php else: foreach ($items as $item): ?>
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-4 text-center">
                            <input type="checkbox" aria-label="<?= htmlspecialchars((string)$item['title']) ?> নির্বাচন করুন" class="trash-row-checkbox w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-slate-300 cursor-pointer" value="<?= $item['entity'] . ':' . $item['id'] ?>" x-model="selectedItems">
                        </td>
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
                                    <?= baby_katha_csrf_field() ?>
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="entity" value="<?= $item['entity'] ?>">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition"><i class="fa-solid fa-rotate-left"></i> রিস্টোর</button>
                                </form>
                                <button type="button" @click="purgeModal = true; purgeId = <?= $item['id'] ?>; purgeEntity = '<?= $item['entity'] ?>'; purgeTitle = '<?= htmlspecialchars($item['title'], ENT_QUOTES) ?>';" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition"><i class="fa-solid fa-trash-can"></i> পার্মানেন্ট মুছুন</button>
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
