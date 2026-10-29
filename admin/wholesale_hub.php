<?php
declare(strict_types=1);

/**
 * KhajuraBazar B2B Wholesale & Dropshipping Merchant Hub
 * Multi-Tenant Isolated Merchant Product Sourcing Desk
 * 
 * Strict Line Limit: < 180 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/b2b_wholesale_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$search = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['cat'] ?? 'all'));

$stats = B2BWholesaleService::getStats($pdo, $tenantId);
$products = B2BWholesaleService::getCatalog($pdo, $search, $category, $tenantId);

$pageTitle = 'B2B পাইকারি ও ড্রপশিপিং সোর্সিং হাব | Admin';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-6" x-data="{
    loading: false,
    async importProduct(b2bId) {
        if (!confirm('এই পণ্যটি কি আপনার স্টোরে যুক্ত করতে চান?')) return;
        this.loading = true;
        try {
            const fd = new FormData();
            fd.append('action', 'import_product');
            fd.append('b2b_id', b2bId);
            const res = await fetch('api_wholesale.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.message || 'ব্যর্থ হয়েছে');
            }
        } catch (e) {
            alert('সার্ভার এরর');
        } finally {
            this.loading = false;
        }
    },
    async unimportProduct(b2bId) {
        if (!confirm('এই পণ্যটি কি আপনার স্টোর থেকে সরাতে চান?')) return;
        this.loading = true;
        try {
            const fd = new FormData();
            fd.append('action', 'unimport_product');
            fd.append('b2b_id', b2bId);
            const res = await fetch('api_wholesale.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.message || 'ব্যর্থ হয়েছে');
            }
        } catch (e) {
            alert('সার্ভার এরর');
        } finally {
            this.loading = false;
        }
    }
}">
    <!-- Top Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 p-6 rounded-2xl border border-slate-800 shadow-xl text-white">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase tracking-wider mb-2">
                <i class="fa-solid fa-boxes-packing"></i> B2B Factory Supply Chain
            </div>
            <h1 class="text-xl sm:text-2xl font-black flex items-center gap-2.5">
                <span>পাইকারি ও ড্রপশিপিং সোর্সিং হাব</span>
            </h1>
            <p class="text-xs text-slate-300 mt-1 max-w-2xl">ফ্যাক্টরি থেকে সরাসরি পাইকারি মূল্যে উইনিং প্রোডাক্ট সোর্স করুন। কোনো অগ্রিম স্টক ইনভেস্টমেন্ট ছাড়াই ১-ক্লিকে নিজের ওয়েবসাইটে লাইভ করে সেল শুরু করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="products.php" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 border border-slate-700">
                <i class="fa-solid fa-store"></i> <span>আমার স্টোরের পণ্য</span>
            </a>
        </div>
    </div>

    <!-- 4 Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-amber-500">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">উপলব্ধ পাইকারি পণ্য</p>
            <h3 class="text-2xl font-black text-slate-900 mt-1"><?= number_format((int)($stats['available_products'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-amber-600 font-semibold mt-0.5">সরাসরি প্রস্তুতকারক থেকে সোর্সড</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-emerald-500">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">আমার শপে আমদানিকৃত</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1"><?= number_format((int)($stats['imported_products'] ?? 0)) ?> টি</h3>
            <p class="text-[11px] text-slate-500 font-semibold mt-0.5">ওয়েবসাইটে লাইভ বিক্রির জন্য প্রস্তুত</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-blue-500">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">ওয়্যারহাউজ ব্যাকআপ স্টক</p>
            <h3 class="text-2xl font-black text-slate-900 mt-1 font-mono"><?= number_format((int)($stats['stock_pcs'] ?? 0)) ?> পিস</h3>
            <p class="text-[11px] text-blue-600 font-semibold mt-0.5">রেডি ডেলিভারি ব্যাকআপ</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-purple-500">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">সম্ভাব্য ড্রপশিপ প্রফিট</p>
            <h3 class="text-2xl font-black text-purple-600 mt-1 font-mono">৳ <?= number_format((float)($stats['potential_profit'] ?? 0.0)) ?></h3>
            <p class="text-[11px] text-slate-500 font-semibold mt-0.5">প্রতি ১০ পিস সেলে সম্ভাব্য নেট মার্জিন</p>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $p): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col hover:border-slate-300 transition">
                <div class="h-48 bg-slate-100 relative overflow-hidden flex items-center justify-center">
                    <?php if (!empty($p['image_url'])): ?>
                        <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.onerror=null;this.src='/assets/img/kb_brand_mark.svg';" class="w-full h-full object-cover">
                    <?php else: ?>
                        <i class="fa-solid fa-box text-slate-300 text-5xl"></i>
                    <?php endif; ?>
                    <span class="absolute top-3 left-3 px-2 py-0.5 rounded-lg bg-slate-900/80 backdrop-blur-sm text-white text-[10px] font-mono font-bold">
                        MOQ: <?= (int)($p['moq'] ?? 5) ?> pcs
                    </span>
                    <?php if (!empty($p['is_imported'])): ?>
                        <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full bg-emerald-500 text-white text-[10px] font-bold shadow-xs">
                            <i class="fa-solid fa-check"></i> স্টোরে যুক্ত আছে
                        </span>
                    <?php endif; ?>
                </div>

                <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"><?= htmlspecialchars($p['category'] ?? 'General') ?></span>
                        <h3 class="font-bold text-slate-900 text-sm mt-0.5 line-clamp-1"><?= htmlspecialchars($p['name']) ?></h3>
                        <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?= htmlspecialchars($p['description'] ?? '') ?></p>
                    </div>

                    <!-- Price & Margin Box -->
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 grid grid-cols-3 gap-2 text-center text-xs">
                        <div>
                            <p class="text-[10px] text-slate-400 font-medium">পাইকারি রেট</p>
                            <p class="font-black text-amber-600 font-mono mt-0.5">৳ <?= number_format((float)$p['wholesale_price']) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-medium">খুচরা মূল্য</p>
                            <p class="font-bold text-slate-700 font-mono mt-0.5">৳ <?= number_format((float)$p['suggested_retail_price']) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-400 font-medium">আপনার লাভ</p>
                            <p class="font-black text-emerald-600 font-mono mt-0.5">+৳ <?= number_format((float)$p['merchant_profit']) ?></p>
                        </div>
                    </div>

                    <div class="pt-1 flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-500 font-medium font-mono">
                            স্টক: <b><?= number_format((int)$p['warehouse_stock']) ?></b> টি
                        </span>
                        <?php if (empty($p['is_imported'])): ?>
                            <button @click="importProduct(<?= (int)$p['id'] ?>)" :disabled="loading" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                                <i class="fa-solid fa-plus text-emerald-400"></i> <span>স্টোরে যুক্ত করুন</span>
                            </button>
                        <?php else: ?>
                            <button @click="unimportProduct(<?= (int)$p['id'] ?>)" :disabled="loading" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition border border-rose-200">
                                <i class="fa-solid fa-trash-can mr-1"></i> স্টোর থেকে মুছুন
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-full p-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200 text-xs">
                কোনো B2B পাইকারি প্রোডাক্ট পাওয়া যায়নি।
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
