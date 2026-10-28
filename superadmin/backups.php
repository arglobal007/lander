<?php
declare(strict_types=1);

/**
 * Superadmin Central Cloud Vault & Database Backup Hub
 * 1-Click compressed SQL snapshot generator, history manager & download stream.
 * 
 * @version 1.0.0
 * Line limit: < 230 lines (Strict FAANG Rule)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_backup_service.php';

superadmin_require();
$pdo = baby_katha_db();

// Handle file download
if (isset($_GET['action']) && $_GET['action'] === 'download' && !empty($_GET['file'])) {
    PlatformBackupService::streamDownload((string)$_GET['file']);
    exit;
}

$feedback = '';
$feedbackType = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('superadmin_require_csrf')) {
        superadmin_require_csrf();
    }
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'create_backup') {
        try {
            $res = PlatformBackupService::createBackup($pdo, 'full');
            $feedback = "নতুন ডেটাবেজ ব্যাকআপ সফলভাবে সম্পন্ন হয়েছে! ({$res['filename']} - {$res['size']})";
            $feedbackType = 'success';
        } catch (Throwable $e) {
            $feedback = "ব্যাকআপ তৈরিতে ত্রুটি: " . $e->getMessage();
            $feedbackType = 'error';
        }
    } elseif ($action === 'delete_backup') {
        $file = trim((string)($_POST['filename'] ?? ''));
        if ($file !== '') {
            $ok = PlatformBackupService::deleteBackup($file);
            $feedback = $ok ? "ব্যাকআপ ফাইলটি ({$file}) সফলভাবে ডিলিট করা হয়েছে!" : "ফাইল ডিলিট করতে ব্যর্থ হয়েছে।";
            $feedbackType = $ok ? 'success' : 'error';
        }
    }
}

$backups = PlatformBackupService::getBackups();
$totalBackups = count($backups);
$totalSize = array_sum(array_column($backups, 'size'));
$formattedTotalSize = $totalSize > 1048576 ? round($totalSize / 1048576, 2) . ' MB' : round($totalSize / 1024, 1) . ' KB';
$lastBackupDate = !empty($backups) ? $backups[0]['created_at'] : 'কোনো ব্যাকআপ নেই';

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ creating: false }">
    <!-- Top Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-server text-amber-400"></i>
                <span>সেন্ট্রাল ক্লাউড ভল্ট ও ডেটাবেজ ব্যাকআপ</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল টেন্যান্ট স্টোর, কাস্টমার লেক ও ট্রানজেকশনের ১-ক্লিক সুরক্ষিত ব্যাকআপ ভল্ট</p>
        </div>
        <form method="POST" @submit="creating = true">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="create_backup">
            <button type="submit" :disabled="creating" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 font-black text-xs transition shadow-lg flex items-center gap-2 disabled:opacity-50">
                <i class="fa-solid fa-cloud-arrow-down" :class="creating ? 'animate-bounce' : ''"></i>
                <span x-text="creating ? 'ব্যাকআপ তৈরি হচ্ছে...' : '⚡ নতুন ব্যাকআপ নিন'"></span>
            </button>
        </form>
    </div>

    <?php if ($feedback !== ''): ?>
        <div class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $feedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট সংরক্ষিত ব্যাকআপ</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= $totalBackups ?> টি</h3>
            <p class="text-[11px] text-amber-400 mt-0.5 font-semibold">ক্লাউড স্ন্যাপশট রেডি</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট ভল্ট স্টোরেজ</p>
            <h3 class="text-2xl font-black text-blue-400 mt-1"><?= $formattedTotalSize ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">Gzip কমপ্রেসড সাইজ</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সর্বশেষ ব্যাকআপ</p>
            <h3 class="text-sm font-black text-emerald-400 mt-2 truncate"><?= htmlspecialchars($lastBackupDate) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">অটো রিস্টোর পয়েন্ট</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ভল্ট এনক্রিপশন</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1">সক্রিয় 🔒</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">এইচটিএক্সেস সুরক্ষিত ডিরেক্টরি</p>
        </div>
    </div>

    <!-- Backups Table -->
    <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <div>
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-amber-400"></i> ব্যাকআপ স্ন্যাপশট হিস্টোরি
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">প্রয়োজনীয় ব্যাকআপ সরাসরি কম্পিউটারে ডাউনলোড বা সার্ভার থেকে পরিষ্কার করুন</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                <?= $totalBackups ?> টি স্ন্যাপশট
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">ফাইলনেম</th>
                        <th class="py-3 px-4">টাইপ</th>
                        <th class="py-3 px-3 text-center">সাইজ</th>
                        <th class="py-3 px-4">তৈরির তারিখ ও সময়</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php if (!empty($backups)): ?>
                        <?php foreach ($backups as $b): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <span class="font-mono text-slate-200 font-bold flex items-center gap-2">
                                    <i class="fa-solid fa-file-zipper text-amber-400 text-sm"></i>
                                    <?= htmlspecialchars($b['filename']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/30">
                                    <?= htmlspecialchars($b['type']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center font-mono font-bold text-emerald-400">
                                <?= htmlspecialchars($b['size_formatted']) ?>
                            </td>
                            <td class="py-3 px-4 text-slate-300 font-mono text-[11px]">
                                <?= htmlspecialchars($b['created_at']) ?>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="?action=download&file=<?= urlencode($b['filename']) ?>" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-[11px] transition shadow-sm inline-flex items-center gap-1.5" title="ডাউনলোড">
                                    <i class="fa-solid fa-download"></i> ডাউনলোড
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত যে এই ব্যাকআপটি ডিলিট করতে চান?');">
                                    <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_backup">
                                    <input type="hidden" name="filename" value="<?= htmlspecialchars($b['filename']) ?>">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white transition border border-rose-500/30 text-[11px]" title="ডিলিট">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-cloud-arrow-down text-3xl mb-2 block text-slate-600"></i>
                                বর্তমানে কোনো ব্যাকআপ ফাইল নেই। উপরের <strong class="text-amber-400">"⚡ নতুন ব্যাকআপ নিন"</strong> বাটনে ক্লিক করে প্রথম স্ন্যাপশট তৈরি করুন।
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
