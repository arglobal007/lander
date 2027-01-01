<?php
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$logOptions = [
    'app' => [
        'label' => 'Application Log',
        'path' => defined('APP_LOG_FILE') ? APP_LOG_FILE : ini_get('error_log'),
    ],
    'tracking' => [
        'label' => 'Tracking Log',
        'path' => __DIR__ . '/../logs/tracking.log',
    ],
];

$activeKey = isset($_GET['log']) ? strtolower(trim($_GET['log'])) : 'app';
if (!array_key_exists($activeKey, $logOptions)) {
    $activeKey = 'app';
}

$activeLog = $logOptions[$activeKey];

if (isset($_GET['download']) && $_GET['download'] === '1') {
    $logPath = (string)($activeLog['path'] ?? '');
    if ($logPath !== '' && is_file($logPath) && is_readable($logPath)) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($logPath) . '"');
        header('X-Content-Type-Options: nosniff');
        $raw = (string)file_get_contents($logPath);
        $raw = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/-]+/i', '$1[redacted]', $raw) ?? $raw;
        $raw = preg_replace('/([?&](?:token|access_token|api_key|apikey|key|secret|password|auth|session|cookie|verify_token|signature|sig)=)[^&\s\'"]+/i', '$1[redacted]', $raw) ?? $raw;
        echo $raw;
        exit;
    }
    http_response_code(404);
    exit('Log file not found.');
}

$logLines = baby_katha_read_log_tail($activeLog['path'], 400);
$logLines = array_map(static function ($line) {
    $line = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/-]+/i', '$1[redacted]', (string)$line) ?? (string)$line;
    return preg_replace('/([?&](?:token|access_token|api_key|apikey|key|secret|password|auth|session|cookie|verify_token|signature|sig)=)[^&\s\'"]+/i', '$1[redacted]', $line) ?? $line;
}, $logLines);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <header class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="uppercase text-xs font-semibold tracking-widest text-slate-500">Diagnostics</p>
            <h1 class="text-2xl font-semibold text-slate-900">System Logs</h1>
            <p class="text-sm text-slate-500">Inspect PHP and tracking logs directly from the admin panel.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php foreach ($logOptions as $key => $info): ?>
                <a class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold whitespace-nowrap <?php echo $key === $activeKey ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'; ?>"
                   href="?log=<?php echo htmlspecialchars($key); ?>">
                    <i class="fas fa-file-alt"></i>
                    <?php echo htmlspecialchars($info['label']); ?>
                </a>
            <?php endforeach; ?>
            <a href="?log=<?php echo urlencode($activeKey); ?>&amp;download=1"
               download
               data-no-turbo="true"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 whitespace-nowrap">
                <i class="fas fa-download"></i>
                Download Raw
            </a>
        </div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
            <div>
                <p class="text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($activeLog['label']); ?></p>
                <p class="text-xs text-slate-500 font-mono"><?php echo htmlspecialchars(basename($activeLog['path'])); ?></p>
            </div>
            <span class="text-xs font-medium text-slate-500">Showing latest <?php echo count($logLines); ?> lines</span>
        </header>
        <div class="max-h-[65vh] overflow-y-auto overflow-x-hidden px-5 py-4 text-xs sm:text-sm font-mono bg-slate-900 text-slate-100 rounded-b-2xl" style="color: #f1f5f9;">
            <?php foreach ($logLines as $line): ?>
                <div class="whitespace-pre-wrap break-all border-b border-slate-800/60 py-1.5 leading-relaxed"><?php echo htmlspecialchars($line); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>



