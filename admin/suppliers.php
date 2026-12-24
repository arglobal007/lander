<?php
declare(strict_types=1);

/**
 * KhajuraBazar Enterprise Supplier & Purchase Order Command Center
 * 
 * @version 3.376.0 (SemVer 2.0.0)
 * Rule 3 Compliant: Line limit < 170 lines safe buffer
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/supplier_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$flashMsg = '';
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_supplier') {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($name !== '' && $phone !== '') {
            SupplierService::addSupplier($pdo, $name, $phone, trim((string)($_POST['company_name'] ?? '')), trim((string)($_POST['address'] ?? '')), trim((string)($_POST['notes'] ?? '')), $activeTenantId);
            $flashMsg = "সাপ্লায়ার '{$name}' সফলভাবে সংরক্ষিত হয়েছে!";
        }
    } elseif ($action === 'delete_supplier') {
        $supId = (int)($_POST['supplier_id'] ?? 0);
        if ($supId > 0) {
            SupplierService::deleteSupplier($pdo, $supId, $activeTenantId);
            $flashMsg = "সাপ্লায়ার সফলভাবে মুছে ফেলা হয়েছে!";
        }
    } elseif ($action === 'add_purchase') {
        $supId = (int)($_POST['supplier_id'] ?? 0);
        $prodName = trim((string)($_POST['product_name'] ?? ''));
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        if ($supId > 0 && $prodName !== '') {
            $payStatus = in_array($_POST['payment_status'] ?? '', ['paid', 'due', 'partial'], true) ? $_POST['payment_status'] : 'paid';
            SupplierService::recordPurchase($pdo, $supId, (int)($_POST['product_id'] ?? 0), $prodName, $qty, max(0.0, (float)($_POST['unit_cost'] ?? 0.0)), $payStatus, !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : date('Y-m-d'), trim((string)($_POST['notes'] ?? '')), $activeTenantId);
            $flashMsg = "পারচেজ চালান সফলভাবে সংরক্ষিত হয়েছে এবং স্টকে +{$qty} পিস যুক্ত হয়েছে!";
        }
    }
}

$kpis = SupplierService::getKpis($pdo, $activeTenantId);
$suppliers = SupplierService::getSuppliers($pdo, $activeTenantId);
$pTenantWhere = ($activeTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$activeTenantId;
$productsList = $pdo->query("SELECT id, name, buying_price, stock_quantity as stock FROM products WHERE {$pTenantWhere} AND deleted_at IS NULL ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
$recentPurchases = SupplierService::getRecentPurchases($pdo, 40, $activeTenantId);
$activeTab = $_GET['tab'] ?? 'suppliers';

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-handshake text-orange-500"></i> <span>সাপ্লায়ার ও ভেন্ডর ডিরেক্টরি</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">পাইকারি মহাজনদের তথ্য, মাল ক্রয়ের হিসাব ও ইনভেন্টরি অটো-রিফিল হাব</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="inventory.php" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                <i class="fa-solid fa-boxes-stacked mr-1"></i> ইনভেন্টরি
            </a>
            <button onclick="document.getElementById('modalAddSupplier').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-xl bg-orange-600 text-white text-xs font-semibold hover:bg-orange-700 transition shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> নতুন সাপ্লায়ার
            </button>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold"><?= htmlspecialchars($flashMsg) ?></div>
    <?php endif; ?>

    <!-- 3 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-orange-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase">মোট রেজিস্টার্ড সাপ্লায়ার</p>
            <h3 class="text-xl font-black text-slate-900 mt-1"><?= number_format($kpis['total_suppliers']) ?> জন</h3>
            <p class="text-[11px] text-orange-600 mt-0.5 font-semibold">ভেন্ডর ও মহাজন বুক</p>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase">মোট মালামাল ক্রয় ব্যয়</p>
            <h3 class="text-xl font-black text-emerald-600 mt-1">৳ <?= number_format($kpis['total_spent']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5">গোডাউনে মোট পারচেজ</p>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase">মোট পারচেজ চালান (PO)</p>
            <h3 class="text-xl font-black text-slate-900 mt-1"><?= number_format($kpis['total_pos']) ?> টি</h3>
            <p class="text-[11px] text-blue-600 mt-0.5 font-semibold">স্টক রিফিল রেকর্ড</p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
        <a href="?tab=suppliers" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'suppliers' ? 'bg-orange-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-address-book mr-1.5"></i> সাপ্লায়ার তালিকা (<?= $kpis['total_suppliers'] ?>)
        </a>
        <a href="?tab=purchases" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'purchases' ? 'bg-orange-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-receipt mr-1.5"></i> পারচেজ চালান ও রিফিল (<?= $kpis['total_pos'] ?>)
        </a>
    </div>

    <?php if ($activeTab === 'suppliers'): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($suppliers)): ?>
            <?php foreach ($suppliers as $s): 
                $cleanPhone = preg_replace('/[^0-9]/', '', (string)$s['phone']);
                $waPhone = str_starts_with($cleanPhone, '0') ? ('88' . $cleanPhone) : $cleanPhone;
            ?>
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($s['name']) ?></h3>
                        <p class="text-xs text-orange-600 font-semibold mt-0.5"><?= htmlspecialchars($s['company_name'] ?: 'ব্যক্তিগত ভেন্ডর') ?></p>
                    </div>
                    <form method="POST" onsubmit="return confirm('সাপ্লায়ার ডিলিট করতে চান?')">
                        <?= baby_katha_csrf_field() ?>
                        <input type="hidden" name="action" value="delete_supplier"><input type="hidden" name="supplier_id" value="<?= $s['id'] ?>">
                        <button type="submit" class="text-slate-400 hover:text-rose-500 text-xs p-1" title="ডিলিট"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 text-xs space-y-1 text-slate-600">
                    <p><i class="fa-solid fa-phone text-slate-400 mr-1.5"></i> <a href="tel:<?= htmlspecialchars($s['phone']) ?>" class="hover:underline font-mono"><?= htmlspecialchars($s['phone']) ?></a></p>
                    <p><i class="fa-solid fa-location-dot text-slate-400 mr-1.5"></i> <?= htmlspecialchars($s['address'] ?: 'ঠিকানা নেই') ?></p>
                    <p><i class="fa-solid fa-money-bill-wave text-slate-400 mr-1.5"></i> মোট কেনা: <span class="font-bold text-slate-900">৳ <?= number_format((float)$s['total_bought']) ?></span> (<?= $s['orders_count'] ?> টি PO)</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-2">
                    <a href="tel:<?= htmlspecialchars($s['phone']) ?>" class="flex-1 py-1.5 text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition"><i class="fa-solid fa-phone mr-1"></i> কল</a>
                    <a href="https://wa.me/<?= htmlspecialchars($waPhone) ?>" target="_blank" class="flex-1 py-1.5 text-center bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition"><i class="fa-brands fa-whatsapp mr-1"></i> চ্যাট</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-full bg-white p-8 rounded-2xl text-center text-slate-400 border border-slate-200">কোনো সাপ্লায়ার এখনো যুক্ত করা হয়নি। উপরে "+ নতুন সাপ্লায়ার" বাটনে ক্লিক করুন।</div>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <!-- Purchases Tab Component -->
        <?php require __DIR__ . '/includes/components/suppliers/supplier_purchases_tab.php'; ?>
    <?php endif; ?>
</div>

<!-- Add Supplier Modal Component -->
<?php require __DIR__ . '/includes/components/suppliers/supplier_add_modal.php'; ?>

<script>
function syncProdName(sel) {
    const opt = sel.options[sel.selectedIndex];
    const name = opt.getAttribute('data-name') || '';
    const cost = opt.getAttribute('data-cost');
    const nameInput = document.getElementById('poProdName');
    const manualWrap = document.getElementById('poManualNameWrap');
    if (sel.value === '0') {
        if (manualWrap) manualWrap.classList.remove('hidden');
        if (nameInput) nameInput.required = true;
    } else {
        if (manualWrap) manualWrap.classList.add('hidden');
        if (nameInput) { nameInput.value = name; nameInput.required = false; }
    }
    if (cost && parseFloat(cost) > 0) document.getElementById('poCost').value = parseFloat(cost);
}
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('poProdId');
    if (sel) syncProdName(sel);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
