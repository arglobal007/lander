<?php
declare(strict_types=1);

/**
 * KhajuraBazar Shield Armor - Fraud & Blacklist Command Center
 * Manage Banned IPs, Phone Numbers, Device Fingerprints & Suspicious Activity
 * Strictly < 190 lines (FAANG Rule 3 Compliant).
 * @version 3.528.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/anti_fraud_service.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();
$pdo = baby_katha_db();
AntiFraudService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$tClause = ($activeTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . $activeTenantId;

// Blacklist counts scoped per store
$bannedIps = (int)$pdo->query("SELECT COUNT(*) FROM fraud_blacklist WHERE {$tClause} AND type = 'ip'")->fetchColumn();
$bannedPhones = (int)$pdo->query("SELECT COUNT(*) FROM fraud_blacklist WHERE {$tClause} AND type = 'phone'")->fetchColumn();
$bannedDevices = (int)$pdo->query("SELECT COUNT(*) FROM fraud_blacklist WHERE {$tClause} AND type = 'device'")->fetchColumn();
$suspiciousOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE {$tClause} AND is_suspicious = 1")->fetchColumn();

$filterType = trim((string)($_GET['type'] ?? 'all'));
$searchQ = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT * FROM fraud_blacklist WHERE {$tClause}";
$params = [];
if (in_array($filterType, ['ip', 'phone', 'device'], true)) { $sql .= " AND type = ?"; $params[] = $filterType; }
if ($searchQ !== '') { $sql .= " AND (value LIKE ? OR reason LIKE ?)"; $params[] = "%{$searchQ}%"; $params[] = "%{$searchQ}%"; }
$stmt = $pdo->prepare($sql . " ORDER BY id DESC LIMIT 100");
$stmt->execute($params);
$blacklists = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flaggedStmt = $pdo->query("SELECT id, order_number, customer_name, customer_phone, ip_address, device_fingerprint, fraud_flags, order_date FROM orders WHERE is_suspicious = 1 AND {$tClause} ORDER BY id DESC LIMIT 10");
$flaggedOrders = $flaggedStmt ? $flaggedStmt->fetchAll(PDO::FETCH_ASSOC) : [];

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 space-y-6 max-w-7xl mx-auto">
    <!-- Header Banner: Orange-White Luxury Theme Header -->
    <div class="bg-white p-5 md:p-6 rounded-2xl border border-orange-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| Shield Armor</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-orange-500"></i>
                <span>অ্যান্টি-ফ্রড ও ব্লকলিস্ট কমান্ড সেন্টার</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">ক্ষতিকারক আইপি, ফেক ফোন নম্বর ও ডিভাইস ব্লকলিস্ট পরিচালনা ও আক্রমণ প্রতিরোধ।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="fraud_disputes.php" class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 transition"><i class="fa-solid fa-scale-balanced mr-1 text-rose-500"></i> কুরিয়ার বিরোধ</a>
            <a href="orders.php" class="px-3.5 py-2 rounded-xl border border-orange-200 bg-orange-50/60 hover:bg-orange-100 text-orange-800 text-xs font-bold transition"><i class="fa-solid fa-box-archive mr-1 text-orange-600"></i> অর্ডার হাব</a>
            <button onclick="location.reload()" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold transition active:scale-95 cursor-pointer shadow-xs"><i class="fa-solid fa-rotate mr-1"></i> রিফ্রেশ</button>
        </div>
    </div>

    <!-- 4 KPI Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-blue-500"><p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">ব্যান আইপি (IPs)</p><h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1"><?= number_format($bannedIps) ?> টি</h3><p class="text-[10px] sm:text-[11px] text-blue-600 mt-0.5 font-semibold">অটো ও ম্যানুয়াল ব্লক</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-emerald-500"><p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">ব্যান ফোন (Phones)</p><h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1"><?= number_format($bannedPhones) ?> টি</h3><p class="text-[10px] sm:text-[11px] text-emerald-600 mt-0.5 font-semibold">স্প্যাম নম্বর তালিকা</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-purple-500"><p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">ব্যান ডিভাইস (Devices)</p><h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1"><?= number_format($bannedDevices) ?> টি</h3><p class="text-[10px] sm:text-[11px] text-purple-600 mt-0.5 font-semibold">ডিভাইস ফিঙ্গারপ্রিন্ট</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-rose-500"><p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">ভুয়া অর্ডার (Suspicious)</p><h3 class="text-lg sm:text-xl font-black text-rose-600 mt-1"><?= number_format($suspiciousOrdersCount) ?> টি</h3><p class="text-[10px] sm:text-[11px] text-rose-500 mt-0.5 font-semibold">শিল্ড শনাক্তকৃত</p></div>
    </div>

    <!-- Quick Ban Form -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl shadow-sm border border-stone-200">
        <h2 class="text-xs sm:text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fa-solid fa-user-slash text-rose-600"></i> ম্যানুয়ালি ব্লকলিস্টে যোগ করুন</h2>
        <form id="banForm" onsubmit="handleBan(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label for="banType" class="block text-[11px] font-bold text-slate-600 mb-1">টাইপ (Type)</label>
                <select id="banType" name="ban_type" aria-label="টাইপ (Type)" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-stone-300 bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-200">
                    <option value="ip">আইপি এড্রেস (IP Address)</option>
                    <option value="phone">ফোন নম্বর (Phone Number)</option>
                    <option value="device">ডিভাইস ফিঙ্গারপ্রিন্ট (Device Token)</option>
                </select>
            </div>
            <div>
                <label for="banValue" class="block text-[11px] font-bold text-slate-600 mb-1">মান / ভ্যালু (Value)</label>
                <input type="text" id="banValue" name="ban_value" autocomplete="off" aria-label="মান / ভ্যালু (Value)" placeholder="যেমন: 103.14.24.1 বা 017XXXXXXXX" required class="w-full text-xs px-3 py-2 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-amber-200">
            </div>
            <div>
                <label for="banReason" class="block text-[11px] font-bold text-slate-600 mb-1">ব্লক করার কারণ (Reason)</label>
                <input type="text" id="banReason" name="ban_reason" autocomplete="off" aria-label="ব্লক করার কারণ (Reason)" placeholder="যেমন: ১০+ ফেক অর্ডার, শত্রু আক্রমণ" class="w-full text-xs px-3 py-2 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-amber-200">
            </div>
            <div class="flex items-end">
                <button type="submit" id="banSubmitBtn" class="w-full py-2 px-4 rounded-xl bg-gradient-to-r from-rose-600 to-red-700 hover:from-rose-700 hover:to-red-800 text-white font-bold text-xs shadow-sm transition active:scale-95 cursor-pointer"><i class="fa-solid fa-ban mr-1"></i> + ব্যান ও ব্লকলিস্ট</button>
            </div>
        </form>
    </div>

    <!-- Blacklist Explorer Table & Mobile Cards -->
    <div class="bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
        <div class="p-4 border-b border-stone-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-stone-50/50">
            <div class="flex items-center gap-1.5 flex-wrap text-xs">
                <a href="?type=all" class="px-3 py-1.5 rounded-lg font-bold <?= $filterType === 'all' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">সকল তালিকা</a>
                <a href="?type=ip" class="px-3 py-1.5 rounded-lg font-bold <?= $filterType === 'ip' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?>">🌐 আইপি (<?= $bannedIps ?>)</a>
                <a href="?type=phone" class="px-3 py-1.5 rounded-lg font-bold <?= $filterType === 'phone' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">📱 ফোন (<?= $bannedPhones ?>)</a>
                <a href="?type=device" class="px-3 py-1.5 rounded-lg font-bold <?= $filterType === 'device' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' ?>">💻 ডিভাইস (<?= $bannedDevices ?>)</a>
            </div>
            <form method="GET" class="w-full sm:w-64" role="search">
                <input type="hidden" name="type" value="<?= htmlspecialchars($filterType) ?>">
                <div class="relative">
                    <label for="fraudSearchQ" class="sr-only">আইপি বা নম্বর খুঁজুন</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-stone-400 text-xs"></i>
                    <input type="text" id="fraudSearchQ" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="আইপি বা নম্বর খুঁজুন..." autocomplete="off" aria-label="আইপি বা নম্বর খুঁজুন" class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
            </form>
        </div>

        <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
        <div class="block lg:hidden p-4 space-y-2.5">
            <?php if (!empty($blacklists)): ?>
                <?php foreach ($blacklists as $b): ?>
                    <div class="p-3.5 rounded-xl border border-stone-200 bg-white shadow-2xs space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $b['type'] === 'ip' ? 'bg-blue-100 text-blue-800' : ($b['type'] === 'phone' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800') ?>">
                                    <?= strtoupper($b['type']) ?>
                                </span>
                                <span class="font-mono font-bold text-xs text-slate-800"><?= htmlspecialchars($b['value']) ?></span>
                            </div>
                            <button onclick="handleUnban('<?= htmlspecialchars($b['type'], ENT_QUOTES) ?>', '<?= htmlspecialchars($b['value'], ENT_QUOTES) ?>')" class="px-2.5 py-1 bg-stone-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border border-stone-200 rounded-lg font-bold text-xs transition cursor-pointer">
                                <i class="fa-solid fa-lock-open mr-1 text-[10px]"></i> আনব্যান
                            </button>
                        </div>
                        <div class="text-xs text-slate-600 bg-stone-50 p-2 rounded-lg border border-stone-100">
                            <?= htmlspecialchars($b['reason'] ?: 'Spam / Abuse Protection') ?>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-400 font-medium">
                            <span>ব্লক করেছে: <strong class="text-slate-600"><?= htmlspecialchars($b['blocked_by']) ?></strong></span>
                            <span><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="py-8 text-center text-xs text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">কোনো ব্লকলিস্ট এন্ট্রি পাওয়া যায়নি।</div>
            <?php endif; ?>
        </div>

        <!-- Desktop View (hidden lg:block) -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-stone-200">
                    <tr><th class="py-3 px-4">টাইপ</th><th class="py-3 px-4">টার্গেট ভ্যালু</th><th class="py-3 px-4">ব্লক করার কারণ</th><th class="py-3 px-3">ব্লক করেছে</th><th class="py-3 px-3">তারিখ ও সময়</th><th class="py-3 px-4 text-right">অ্যাকশন</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <?php if (!empty($blacklists)): ?>
                        <?php foreach ($blacklists as $b): ?>
                            <tr class="hover:bg-amber-50/30 transition">
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $b['type'] === 'ip' ? 'bg-blue-100 text-blue-800' : ($b['type'] === 'phone' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800') ?>"><?= strtoupper($b['type']) ?></span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800"><?= htmlspecialchars($b['value']) ?></td>
                                <td class="py-3 px-4 text-slate-600"><?= htmlspecialchars($b['reason'] ?: 'Spam / Abuse Protection') ?></td>
                                <td class="py-3 px-3 font-semibold text-slate-500"><?= htmlspecialchars($b['blocked_by']) ?></td>
                                <td class="py-3 px-3 text-slate-400 text-[11px]"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></td>
                                <td class="py-3 px-4 text-right">
                                    <button onclick="handleUnban('<?= htmlspecialchars($b['type'], ENT_QUOTES) ?>', '<?= htmlspecialchars($b['value'], ENT_QUOTES) ?>')" class="px-3 py-1 bg-stone-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border border-stone-200 rounded-lg font-bold text-xs transition cursor-pointer"><i class="fa-solid fa-lock-open mr-1"></i> আনব্যান</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">কোনো ব্লকলিস্ট এন্ট্রি পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/includes/components/fraud/fraud_flagged_orders_table.php'; ?>
</div>

<script src="assets/js/fraud_manager.js?v=<?= filemtime(__DIR__ . '/assets/js/fraud_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>