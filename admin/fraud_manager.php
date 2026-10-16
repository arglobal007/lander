<?php
declare(strict_types=1);

/**
 * KhajuraBazar Shield Armor - Fraud & Blacklist Command Center
 * Manage Banned IPs, Phone Numbers, Device Fingerprints & Suspicious Activity
 * @version 1.1.0 (Strict Rule 3 < 250 lines)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/anti_fraud_service.php';

baby_katha_require_admin();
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

<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-rose-500"></i>
                <span>অ্যান্টি-ফ্রড ও ব্লকলিস্ট কমান্ড সেন্টার</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">ক্ষতিকারক আইপি, ফেক ফোন নম্বর ও ডিভাইস ব্লকলিস্ট পরিচালনা ও আক্রমণ প্রতিরোধ</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="fraud_disputes.php" class="px-3.5 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"><i class="fa-solid fa-scale-balanced mr-1"></i> কুরিয়ার ডিসপিউট</a>
            <a href="orders.php" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"><i class="fa-solid fa-box-archive mr-1"></i> অর্ডার হাব</a>
            <button onclick="location.reload()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition"><i class="fa-solid fa-rotate mr-1"></i> রিফ্রেশ</button>
        </div>
    </div>

    <!-- 4 KPI Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500"><p class="text-[11px] font-bold text-slate-400 uppercase">ব্যান করা আইপি (Banned IPs)</p><h3 class="text-xl font-black text-slate-900 mt-1"><?= number_format($bannedIps) ?> টি</h3><p class="text-[11px] text-blue-600 mt-0.5 font-semibold">অটো ও ম্যানুয়াল আইপি ব্লক</p></div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500"><p class="text-[11px] font-bold text-slate-400 uppercase">ব্যান করা ফোন (Banned Phones)</p><h3 class="text-xl font-black text-slate-900 mt-1"><?= number_format($bannedPhones) ?> টি</h3><p class="text-[11px] text-emerald-600 mt-0.5 font-semibold">ফেক ও স্প্যাম নম্বর</p></div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-purple-500"><p class="text-[11px] font-bold text-slate-400 uppercase">ব্যান করা ডিভাইস (Devices)</p><h3 class="text-xl font-black text-slate-900 mt-1"><?= number_format($bannedDevices) ?> টি</h3><p class="text-[11px] text-purple-600 mt-0.5 font-semibold">ফিঙ্গারপ্রিন্ট ট্র্যাকার</p></div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-rose-500"><p class="text-[11px] font-bold text-slate-400 uppercase">ফ্ল্যাগড ভুয়া অর্ডার (Suspicious)</p><h3 class="text-xl font-black text-rose-600 mt-1"><?= number_format($suspiciousOrdersCount) ?> টি</h3><p class="text-[11px] text-rose-500 mt-0.5 font-semibold">শিল্ড দ্বারা শনাক্তকৃত</p></div>
    </div>

    <!-- Quick Ban Form -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <h2 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fa-solid fa-user-slash text-rose-600"></i> ম্যানুয়ালি ব্লকলিস্টে যোগ করুন</h2>
        <form id="banForm" onsubmit="handleBan(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">টাইপ (Type)</label>
                <select id="banType" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="ip">আইপি এড্রেস (IP Address)</option>
                    <option value="phone">ফোন নম্বর (Phone Number)</option>
                    <option value="device">ডিভাইস ফিঙ্গারপ্রিন্ট (Device Token)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">মান / ভ্যালু (Value)</label>
                <input type="text" id="banValue" placeholder="যেমন: 103.14.24.1 বা 017XXXXXXXX" required class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">ব্লক করার কারণ (Reason)</label>
                <input type="text" id="banReason" placeholder="যেমন: ১০+ ফেক অর্ডার, শত্রু আক্রমণ" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>
            <div class="flex items-end">
                <button type="submit" id="banSubmitBtn" class="w-full py-2 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition active:scale-95"><i class="fa-solid fa-ban mr-1"></i> + ব্যান ও ব্লকলিস্ট</button>
            </div>
        </form>
    </div>

    <!-- Blacklist Explorer Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="flex items-center gap-1.5 flex-wrap text-xs">
                <a href="?type=all" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">সকল তালিকা</a>
                <a href="?type=ip" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'ip' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?>">🌐 আইপি (<?= $bannedIps ?>)</a>
                <a href="?type=phone" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'phone' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">📱 ফোন (<?= $bannedPhones ?>)</a>
                <a href="?type=device" class="px-3 py-1.5 rounded-xl font-bold <?= $filterType === 'device' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' ?>">💻 ডিভাইস (<?= $bannedDevices ?>)</a>
            </div>
            <form method="GET" class="w-full sm:w-64">
                <input type="hidden" name="type" value="<?= htmlspecialchars($filterType) ?>">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="আইপি বা নম্বর খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr><th class="py-3 px-4">টাইপ</th><th class="py-3 px-4">টার্গেট ভ্যালু</th><th class="py-3 px-4">ব্লক করার কারণ</th><th class="py-3 px-3">ব্লক করেছে</th><th class="py-3 px-3">তারিখ ও সময়</th><th class="py-3 px-4 text-right">অ্যাকশন</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($blacklists)): ?>
                        <?php foreach ($blacklists as $b): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $b['type'] === 'ip' ? 'bg-blue-100 text-blue-800' : ($b['type'] === 'phone' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800') ?>"><?= strtoupper($b['type']) ?></span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800"><?= htmlspecialchars($b['value']) ?></td>
                                <td class="py-3 px-4 text-slate-600"><?= htmlspecialchars($b['reason'] ?: 'Spam / Abuse Protection') ?></td>
                                <td class="py-3 px-3 font-semibold text-slate-500"><?= htmlspecialchars($b['blocked_by']) ?></td>
                                <td class="py-3 px-3 text-slate-400 text-[11px]"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></td>
                                <td class="py-3 px-4 text-right">
                                    <button onclick="handleUnban('<?= htmlspecialchars($b['type']) ?>', '<?= htmlspecialchars($b['value']) ?>')" class="px-3 py-1 bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border border-slate-200 rounded-lg font-bold text-xs transition"><i class="fa-solid fa-lock-open mr-1"></i> আনব্যান</button>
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
