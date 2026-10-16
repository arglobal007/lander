<?php
declare(strict_types=1);

/**
 * Universal Image Picker & Banner Builder Modal for Sales Funnel Phone Frame
 * Supports 1-click image replacement on existing <img> tags & inserting new image sections
 */

$recentMediaUrls = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $mStmt = $pdo->query("SELECT filename FROM media_library WHERE filetype LIKE 'image/%' ORDER BY id DESC LIMIT 18");
        if ($mStmt !== false) {
            $baseUrlClean = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
            foreach ($mStmt->fetchAll(PDO::FETCH_COLUMN) as $fn) {
                if (is_string($fn) && trim($fn) !== '') {
                    $recentMediaUrls[] = $baseUrlClean . '/storage/uploads/media/' . rawurlencode(trim($fn));
                }
            }
        }
    }
} catch (Throwable $e) {
    $recentMediaUrls = [];
}
?>
<div id="image-picker-modal" class="fixed inset-0 bg-slate-950/80 z-[105] hidden items-center justify-center p-3 sm:p-4 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl overflow-hidden my-auto flex flex-col border border-slate-200">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-indigo-600 to-violet-700 text-white">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-image text-xl text-indigo-200"></i>
                <div>
                    <h3 id="image-modal-heading" class="text-base font-bold">ছবি ও ব্যানার যুক্ত করুন</h3>
                    <p class="text-xs text-indigo-100">ছবির লিংক পেস্ট করুন অথবা মিডিয়া গ্যালারি থেকে সিলেক্ট করুন</p>
                </div>
            </div>
            <button type="button" id="image-modal-close-btn" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="image-url-input" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        ছবির ডাইরেক্ট লিংক (Image URL) <span class="text-rose-500">*</span>
                    </label>
                    <a href="media.php" target="_blank" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                        <i class="fa-solid fa-cloud-arrow-up"></i> নতুন ছবি আপলোড করুন
                    </a>
                </div>
                <input
                    type="text"
                    id="image-url-input"
                    placeholder="https://khajurabazar.store/storage/uploads/media/..."
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition"
                >
            </div>

            <!-- Section Options (Hidden when just replacing a single <img>) -->
            <div id="image-section-extra-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="image-section-caption" class="block text-xs font-semibold text-slate-600 mb-1">ছবির উপরের শিরোনাম (ঐচ্ছিক)</label>
                    <input type="text" id="image-section-caption" placeholder="যেমন: ১০০% অরিজিনাল প্রোডাক্টের ছবি" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label for="image-section-cta" class="block text-xs font-semibold text-slate-600 mb-1">নিচে অর্ডার বাটন টেক্সট</label>
                    <input type="text" id="image-section-cta" value="অর্ডার করতে এখানে ক্লিক করুন" placeholder="ফাঁকা রাখলে বাটন দেখাবে না" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 outline-none">
                </div>
            </div>

            <!-- Live Image Preview -->
            <div class="bg-slate-900 rounded-2xl p-3 flex flex-col items-center justify-center min-h-[160px] border border-slate-800">
                <p id="image-empty-hint" class="text-xs text-slate-400 py-6 text-center">ছবির লিংক দিলে বা নিচের গ্যালারি থেকে ক্লিক করলে এখানে প্রিভিউ দেখাবে</p>
                <img id="image-live-preview" src="" alt="Preview" class="hidden max-h-56 w-auto rounded-xl object-contain border border-slate-700 shadow-lg">
            </div>

            <!-- Quick Gallery from Media Library -->
            <?php if (!empty($recentMediaUrls)): ?>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">আপনার মিডিয়া গ্যালারি থেকে ১-ক্লিকে বেছে নিন:</p>
                    <div class="grid grid-cols-4 sm:grid-cols-6 gap-2 max-h-40 overflow-y-auto p-1">
                        <?php foreach ($recentMediaUrls as $mUrl): ?>
                            <button type="button" data-gallery-url="<?= htmlspecialchars($mUrl, ENT_QUOTES, 'UTF-8') ?>" class="gallery-thumb-btn group relative aspect-square rounded-xl overflow-hidden border-2 border-slate-200 hover:border-indigo-600 focus:border-indigo-600 transition bg-slate-100">
                                <img src="<?= htmlspecialchars($mUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Thumb" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="flex items-center justify-end gap-3 px-6 py-4 bg-slate-50 border-t border-slate-200">
            <button type="button" id="image-modal-cancel-btn" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 transition">
                বাতিল করুন
            </button>
            <button type="button" id="image-modal-submit-btn" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg transition flex items-center gap-2 disabled:opacity-50" disabled>
                <i class="fa-solid fa-check-circle"></i>
                <span id="image-modal-submit-label">সেকশনে যুক্ত করুন</span>
            </button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/image_picker_script.php'; ?>

