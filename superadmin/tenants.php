<?php
declare(strict_types=1);

/**
 * Superadmin Tenant Management Suite
 * Manage Stores, Custom Domains, Subdomains & Status
 * 
 * @version 1.1.0
 * Line limit: < 220 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';

superadmin_require();
$pdo = baby_katha_db();
$flashMsg = '';
$newlyCreated = null;

require_once __DIR__ . '/includes/tenant_action_handler.php';
$postRes = ($_SERVER['REQUEST_METHOD'] === 'POST')
    ? TenantActionHandler::handle($pdo, $_POST)
    : ['flash_msg' => '', 'newly_created' => null];
$flashMsg = $postRes['flash_msg'];
$newlyCreated = $postRes['newly_created'];

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$tenants = TenantService::getTenants($pdo, $search, $statusFilter);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Action -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-store text-amber-400"></i>
                <span>স্টোর ও মার্চেন্ট অ্যাডমিন হাব</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">কাস্টম ডোমেইন, সাবডোমেইন ও পৃথক মার্চেন্ট পরিচালনা</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('modalDnsGuide').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300 transition border border-slate-700">
                <i class="fa-solid fa-network-wired text-blue-400 mr-1"></i> DNS গাইড
            </button>
            <button type="button" onclick="document.getElementById('modalNewTenant').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs transition shadow-md">
                <i class="fa-solid fa-plus mr-1"></i> + নতুন স্টোর ও অ্যাডমিন খুলুন
            </button>
        </div>
    </div>

    <?php if ($newlyCreated): ?>
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 rounded-2xl space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-emerald-400"><i class="fa-solid fa-circle-check mr-1"></i> <?= htmlspecialchars($flashMsg) ?></p>
                <button type="button" onclick="copyCredentials('<?= htmlspecialchars($newlyCreated['name']) ?>', '<?= htmlspecialchars($newlyCreated['owner']) ?>', '<?= htmlspecialchars($newlyCreated['email']) ?>', '<?= htmlspecialchars($newlyCreated['sub']) ?>')" class="px-3 py-1 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                    <i class="fa-solid fa-copy mr-1"></i> সম্পূর্ণ মেসেজ কপি করুন
                </button>
            </div>
            <div class="bg-slate-950/70 p-3 rounded-xl border border-slate-800 font-mono text-[11px] text-slate-300 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <p><span class="text-slate-500">লগইন লিংক:</span> <a href="../admin/login.php" target="_blank" class="text-amber-400 underline font-bold">https://khajurabazar.store/admin/login.php</a></p>
                <p><span class="text-slate-500">ইমেইল:</span> <strong class="text-white"><?= htmlspecialchars($newlyCreated['email']) ?></strong></p>
                <p><span class="text-slate-500">পাসওয়ার্ড:</span> <strong class="text-amber-300"><?= htmlspecialchars($newlyCreated['password']) ?></strong></p>
                <p><span class="text-slate-500">সাবডোমেইন:</span> <span class="text-blue-400"><?= htmlspecialchars($newlyCreated['sub']) ?>.khajurabazar.store</span></p>
            </div>
        </div>
    <?php elseif ($flashMsg): ?>
        <div class="p-3 bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-bold rounded-xl"><?= htmlspecialchars($flashMsg) ?></div>
    <?php endif; ?>

    <!-- Filter & Search Bar -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-900 p-3.5 rounded-2xl border border-slate-800">
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="?status=all" class="px-3 py-1.5 rounded-xl font-bold <?= $statusFilter === 'all' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">সকল স্টোর (<?= count($tenants) ?>)</a>
            <a href="?status=active" class="px-3 py-1.5 rounded-xl font-bold <?= $statusFilter === 'active' ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">সক্রিয় স্টোর</a>
            <a href="?status=suspended" class="px-3 py-1.5 rounded-xl font-bold <?= $statusFilter === 'suspended' ? 'bg-rose-500 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">স্থগিত (Suspended)</a>
        </div>
        <form method="GET" class="w-full sm:w-64" role="search">
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
            <div class="relative">
                <label for="tenantSearchInput" class="sr-only">স্টোর বা ডোমেইন খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-500 text-xs"></i>
                <input type="text" id="tenantSearchInput" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="স্টোর বা ডোমেইন খুঁজুন..." autocomplete="off" aria-label="স্টোর বা ডোমেইন খুঁজুন" class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
        </form>
    </div>

    <!-- Tenants Table Component -->
    <?php require_once __DIR__ . '/includes/components/tenants_table_view.php'; ?>
</div>

<?php 
require_once __DIR__ . '/includes/tenant_modals.php';
require_once __DIR__ . '/includes/hostinger_modal.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
