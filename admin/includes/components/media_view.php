<?php declare(strict_types=1);
/**
 * Media Library View Component
 * Strictly modularized (< 255 lines, Rule 3 compliant)
 */
?>
<style>
    .media-card { cursor: pointer; user-select: none; transition: all 0.2s ease; }
    .media-card[data-selected="true"] { border-color: #4f46e5; background-color: #f5f3ff; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25); }
    .media-card:hover { box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); }
    .media-card .selection-indicator { transition: all 0.15s ease; opacity: 1; }
    .media-card[data-selected="true"] .selection-indicator { background-color: #4f46e5; color: #ffffff; transform: scale(1.08); }
</style>

<div class="pb-28">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Header -->
        <header class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Sales Funnel &amp; Landing Page Assets</p>
                <h1 class="mt-1 text-2xl sm:text-3xl font-bold text-slate-900">Media Library</h1>
                <p class="mt-1 text-sm text-slate-500">গ্যালারি থেকে একসাথে একাধিক ছবি আপলোড করুন এবং ১-ক্লিকে সব লিঙ্ক বা ট্যাগ লাইন বাই লাইন কপি করুন।</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm border border-slate-200/80">
                    <span class="h-2 w-2 rounded-full <?= $ffmpegAvailable ? 'bg-green-500' : 'bg-amber-400'; ?>"></span>
                    Auto Optimization Active
                </span>
                <?php if ($integrationMode): ?>
                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                        <i class="fa-solid fa-plug"></i> Integration Mode
                    </span>
                <?php endif; ?>
            </div>
        </header>

        <!-- Alert / Toast Notification -->
        <div id="media-alert" class="mb-5 hidden rounded-2xl border px-4 py-3.5 text-sm font-medium shadow-sm transition-all" role="status"></div>

        <!-- Copied Tags Preview Drawer (Shows when bulk copied) -->
        <div id="bulk-copy-preview-box" class="mb-6 hidden rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span id="bulk-copy-preview-title">কপি করা লিঙ্কসমূহ (লাইন বাই লাইন):</span>
                </span>
                <button type="button" id="close-copy-preview" class="text-xs font-semibold text-emerald-700 hover:text-emerald-900 px-2 py-0.5 rounded bg-emerald-100">বন্ধ করুন ✕</button>
            </div>
            <label for="bulk-copy-textarea" class="sr-only">কপি করা লিঙ্কসমূহ</label>
            <textarea id="bulk-copy-textarea" name="bulk_copied_tags" aria-label="কপি করা লিঙ্কসমূহ" readonly rows="4" class="w-full rounded-xl border border-emerald-200 bg-white p-3 font-mono text-xs text-slate-700 focus:outline-none"></textarea>
        </div>

        <?php require __DIR__ . '/media_toolbar.php'; ?>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(290px,1fr)]">
            <section class="space-y-6">
                <!-- Multi-Photo Gallery Dropzone -->
                <div id="media-drop-zone" class="relative rounded-3xl border-2 border-dashed border-indigo-300 bg-white px-6 py-8 text-center shadow-sm transition hover:border-indigo-500 hover:bg-indigo-50/20">
                    <input type="file" id="media-file-input" name="media_files[]" class="sr-only" multiple="multiple" accept="image/*,video/*,.jpg,.jpeg,.jfif,.png,.gif,.webp,.mp4,.webm" aria-label="গ্যালারি থেকে ছবি বা ভিডিও সিলেক্ট করুন">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 shadow-inner">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                    </div>
                    <h2 class="mt-3 text-base sm:text-lg font-bold text-slate-900">একের অধিক ছবি বা ভিডিও একসাথে আপলোড করুন</h2>
                    <p class="mt-1 text-xs sm:text-sm text-slate-500">গ্যালারি থেকে যত খুশি ফটো মার্ক করে একবারে সিলেক্ট করুন (<?= htmlspecialchars($allowedExtensionsLabel); ?>)</p>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                        <label for="media-file-input" class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-indigo-500 active:scale-95 transition">
                            <i class="fa-solid fa-images text-base"></i><span>গ্যালারি থেকে ছবি সিলেক্ট করুন (Multiple)</span>
                        </label>
                    </div>
                </div>

                <!-- Upload Progress Queue -->
                <div id="upload-queue" class="hidden rounded-3xl border border-indigo-100 bg-white shadow-md overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-indigo-50/50 px-6 py-3.5">
                        <div>
                            <p class="text-sm font-bold text-slate-800" id="upload-queue-heading">আপলোড প্রোগ্রেস</p>
                            <p class="text-xs text-slate-500">আপলোড শেষ হলে ছবিগুলো অটো-মার্ক হয়ে যাবে।</p>
                        </div>
                        <span id="upload-overall-counter" class="rounded-full bg-indigo-600 px-3 py-1 text-xs font-bold text-white">0/0</span>
                    </div>
                    <div id="upload-queue-items" class="divide-y divide-slate-100 max-h-60 overflow-y-auto"></div>
                </div>

                <!-- Media Grid Container -->
                <div class="rounded-3xl bg-white shadow-lg ring-1 ring-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <h2 class="text-lg font-bold text-slate-900">Library</h2>
                            <span class="rounded-full bg-slate-100 px-3 py-0.5 text-xs font-bold text-slate-600" id="media-total-badge"><?= $mediaCount; ?> items</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-slate-500 hidden sm:inline">ছবির ওপর ক্লিক করলেই মার্ক হবে</span>
                            <button type="button" class="text-xs font-bold uppercase tracking-wide text-indigo-600 hover:underline" id="refresh-media">
                                <i class="fa-solid fa-rotate-right mr-1"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="p-5">
                        <div id="media-empty-state" class="<?= $mediaCount === 0 ? '' : 'hidden'; ?> rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center">
                            <p class="text-base font-semibold text-slate-700">কোনো মিডিয়া ফাইল পাওয়া যায়নি</p>
                            <p class="mt-1 text-sm text-slate-500">উপরের বাটনে ক্লিক করে গ্যালারি থেকে ছবি আপলোড করুন।</p>
                        </div>
                        <div id="media-grid" class="grid gap-4 grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <?php foreach ($mediaItems as $item):
                                $isImage = in_array($item['extension'], BABY_KATHA_MEDIA_IMAGE_EXTENSIONS, true) && str_starts_with($item['filetype'], 'image/');
                                $dataset = htmlspecialchars(json_encode([
                                    'id' => (int)$item['id'], 'filename' => $item['filename'], 'url' => $item['url'],
                                    'filetype' => $item['filetype'], 'filesize_label' => $item['filesize_label'],
                                    'filesize_kb' => (int)$item['filesize_kb'], 'dimensions' => $item['dimensions'],
                                    'created_at_human' => $item['created_at_human'], 'extension' => $item['extension'],
                                ], JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                ?>
                                <article class="media-card group flex flex-col overflow-hidden rounded-2xl border-2 border-slate-200/80 bg-white shadow-sm" data-selected="false" data-id="<?= (int)$item['id']; ?>" data-media="<?= $dataset; ?>">
                                    <div class="relative aspect-square sm:aspect-video w-full overflow-hidden bg-slate-100">
                                        <?php if ($isImage):
                                            $mediaImgPath = ltrim((string)parse_url((string)$item['url'], PHP_URL_PATH), '/');
                                            $mediaUrlSafe = ($mediaImgPath !== '' && str_starts_with($mediaImgPath, 'storage/') && !file_exists(__DIR__ . '/../../../' . $mediaImgPath))
                                                ? "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'><rect width='100' height='100' fill='%23f1f5f9'/><text x='50%25' y='50%25' font-size='10' fill='%2394a3b8' text-anchor='middle' dominant-baseline='middle'>No Image</text></svg>"
                                                : (string)$item['url'];
                                        ?>
                                            <img src="<?= htmlspecialchars($mediaUrlSafe); ?>" alt="<?= htmlspecialchars($item['filename']); ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23f1f5f9\'/><text x=\'50%25\' y=\'50%25\' font-size=\'10\' fill=\'%2394a3b8\' text-anchor=\'middle\' dominant-baseline=\'middle\'>No Image</text></svg>';" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                                        <?php else: ?>
                                            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-slate-500">
                                                <i class="fa-solid fa-video text-3xl"></i>
                                                <span class="text-xs font-semibold uppercase tracking-wide">Video</span>
                                            </div>
                                        <?php endif; ?>
                                        <div data-select-toggle class="selection-indicator absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-slate-600 shadow-md border border-slate-200">
                                            <i class="fa-regular fa-square-check text-base"></i>
                                        </div>
                                    </div>
                                    <div class="flex flex-1 flex-col justify-between gap-2 p-2 sm:p-3">
                                        <div>
                                            <p class="truncate text-xs font-bold text-slate-800" data-filename-label title="<?= htmlspecialchars($item['filename']); ?>">
                                                <?= htmlspecialchars($item['filename']); ?>
                                            </p>
                                            <div class="mt-1 flex items-center justify-between gap-1 text-[10px] sm:text-[11px] text-slate-400 min-w-0">
                                                <span class="whitespace-nowrap shrink-0"><?= htmlspecialchars($item['filesize_label']); ?></span>
                                                <span class="truncate text-right"><?= htmlspecialchars($item['created_at_human']); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 pt-1 border-t border-slate-100">
                                            <button type="button" data-quick-copy-url class="flex-1 min-w-0 rounded-lg bg-slate-100 hover:bg-emerald-600 hover:text-white px-1.5 sm:px-2 py-1.5 text-[10px] sm:text-[11px] font-bold text-slate-700 transition flex items-center justify-center gap-1 whitespace-nowrap">
                                                <i class="fa-regular fa-copy"></i> লিঙ্ক কপি
                                            </button>
                                            <button type="button" data-quick-copy-tag class="shrink-0 rounded-lg bg-indigo-50 hover:bg-indigo-600 hover:text-white px-1.5 sm:px-2 py-1.5 text-[10px] sm:text-[11px] font-bold text-indigo-700 transition" title="Copy <img> Tag">&lt;img&gt;</button>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Right Detail Sidebar -->
            <aside id="detail-panel" class="<?= $integrationMode ? 'hidden lg:block lg:opacity-50' : ''; ?> sticky top-20 h-fit max-h-[calc(100vh-7rem)] overflow-y-auto rounded-3xl border border-slate-200/80 bg-white shadow-lg">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">File Details</h2>
                    <p class="text-xs text-slate-500">সিঙ্গেল ফাইল এডিট ও প্রিভিউ</p>
                </div>
                <div id="detail-body" class="px-5 py-6 pb-24 text-sm text-slate-500">
                    <p>যেকোনো ছবির ওপর ক্লিক করলে এখানে বিস্তারিত দেখা যাবে।</p>
                </div>
            </aside>
        </div>
    </div>

    <?php require __DIR__ . '/media_floating_bar.php'; ?>
</div>
