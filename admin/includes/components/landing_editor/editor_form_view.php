<?php
/**
 * Landing Page Editor Form & Canvas View Component
 *
 * @package Khajurabazar
 * @version 3.98.0
 * 
 * Variables required:
 * - $mode: string ('create'|'edit')
 * - $fileName: string
 * - $pageStructureJson: string
 * - $checkoutProfiles: array
 * - $trackingProfiles: array
 * - $assignedCheckoutProfileId: int
 * - $assignedTrackingProfileId: int
 * - $fileContent: string
 */
?>
<form method="POST" id="editor-form" action="edit_landing_page.php?mode=<?= htmlspecialchars($mode) ?>" data-page-mode="<?= htmlspecialchars($mode) ?>">
    <?= baby_katha_csrf_field() ?>
    <input type="hidden" name="editor_mode" id="editor-mode-input" value="code">
    <input type="hidden" name="page_structure_json" id="page-structure-json" value="<?= htmlspecialchars($pageStructureJson ?? '') ?>">

    <div class="bg-white p-4 sm:p-6 rounded-xl shadow-md space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="min-w-0">
                <div class="flex items-center justify-between gap-1 flex-wrap">
                    <label for="filename" class="block text-sm font-medium text-gray-700">File Name (স্লাগ / ফাইলের নাম)</label>
                    <span class="text-[11px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-medium whitespace-nowrap">✏️ এডিটযোগ্য</span>
                </div>
                <div class="mt-1 flex items-center gap-1.5 min-w-0">
                    <input type="text" name="filename" id="filename" value="<?= htmlspecialchars($fileName) ?>" placeholder="e.g., baby-pillow-offer.php" class="block flex-1 min-w-0 rounded-lg border border-gray-300 px-2.5 py-2 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono" required>
                    <?php if ($mode === 'edit'): ?>
                    <button type="button" id="quick-rename-btn" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition active:scale-95 cursor-pointer whitespace-nowrap" title="সরাসরি নাম পরিবর্তন ও সেভ">
                        <i class="fa-solid fa-bolt"></i> <span>রিনেম ও সেভ</span>
                    </button>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="original_filename" id="original_filename" value="<?= htmlspecialchars($fileName) ?>">
                <div class="mt-1.5 flex flex-col gap-0.5 text-xs">
                    <span id="live-slug-preview" class="text-indigo-600 font-mono font-medium truncate">🔗 লিংক: /landing/<?= htmlspecialchars($fileName) ?></span>
                    <span class="text-gray-500">💡 নাম পরিবর্তন করে 'রিনেম ও সেভ' বাটনে ক্লিক করলেই স্বয়ংক্রিয়ভাবে নতুন লাইভ লিংক কার্যকর হবে।</span>
                </div>
            </div>

            <div>
                <label for="checkout_profile_id" class="block text-sm font-medium text-gray-700">Checkout Profile (প্রোডাক্ট প্রোফাইল)</label>
                <select name="checkout_profile_id" id="checkout_profile_id" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                    <option value="0">-- প্রোফাইল সিলেক্ট করুন --</option>
                    <?php foreach ($checkoutProfiles as $cp): ?>
                        <option value="<?= (int)$cp['id'] ?>" <?= $assignedCheckoutProfileId === (int)$cp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cp['profile_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">চেকআউট ফর্মে কোন পণ্য দেখাবে তা নির্ধারণ করুন।</p>
            </div>

            <div>
                <label for="tracking_profile_id" class="block text-sm font-medium text-gray-700">Tracking Profile (পিক্সেল ট্র্যাকিং)</label>
                <select name="tracking_profile_id" id="tracking_profile_id" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                    <option value="0">-- পিক্সেল সিলেক্ট করুন --</option>
                    <?php foreach ($trackingProfiles as $tp): ?>
                        <option value="<?= (int)$tp['id'] ?>" <?= $assignedTrackingProfileId === (int)$tp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tp['profile_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">FB/TikTok পিক্সেল ট্র্যাকিং প্রোফাইল।</p>
            </div>
        </div>

        <div>
            <span class="block text-sm font-medium text-gray-700 mb-2">Editing Mode</span>
            <div class="inline-flex rounded-lg overflow-hidden border border-indigo-200">
                <button type="button" data-editor-mode="code" class="mode-toggle-btn px-4 py-2 text-sm font-semibold text-gray-600 focus:outline-none">Code Mode</button>
                <button type="button" data-editor-mode="visual" class="mode-toggle-btn px-4 py-2 text-sm font-semibold text-gray-600 border-l border-indigo-200 focus:outline-none">Visual Mode (Phone Frame)</button>
            </div>
            <p class="text-xs text-gray-500 mt-2">💡 টিপস: Visual Mode-এ ফোনের ভেতরে যেকোনো লেখার উপর ক্লিক করে সরাসরি টাইপ করতে পারবেন এবং ছবির উপর ক্লিক করে ছবি বদলাতে পারবেন!</p>
        </div>

        <div id="code-editor-wrapper" class="space-y-3">
            <label for="content" class="block text-sm font-medium text-gray-700">Page Code (PHP & HTML)</label>
            <div id="code-editor" class="border rounded-md hidden" style="height:500px;width:100%;"></div>
            <textarea name="content" id="content" spellcheck="false" class="w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm p-3" style="min-height:500px;"><?= htmlspecialchars($fileContent) ?></textarea>
            <p id="editor-fallback" class="hidden text-xs text-amber-700 mt-2">Advanced editor failed to load. Using basic textarea instead.</p>
        </div>

        <?php include __DIR__ . '/editor_visual_canvas.php'; ?>
    </div>

    <div class="flex flex-col gap-3 mt-6 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2 text-sm text-gray-600" aria-live="polite">
            <span id="save-status-dot" class="inline-flex h-2.5 w-2.5 rounded-full bg-gray-300"></span>
            <span id="save-status-text">
                <?= $mode === 'edit' ? 'All changes saved' : 'Not saved yet' ?>
            </span>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2.5">
            <button type="button" id="live-phone-preview-btn" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-lg shadow-md transition flex items-center gap-2 whitespace-nowrap text-xs sm:text-sm cursor-pointer">
                <i class="fa-solid fa-mobile-screen-button"></i> <span>Live Phone Preview</span>
            </button>
            <button type="button" onclick="window.location.href='landing_pages.php'" class="bg-gray-200 text-gray-700 font-semibold px-4 py-2 rounded-lg whitespace-nowrap text-xs sm:text-sm cursor-pointer">Close</button>
            <button type="submit" id="save-page-btn" class="bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700 transition disabled:opacity-70 disabled:cursor-not-allowed whitespace-nowrap text-xs sm:text-sm cursor-pointer">
                Save Page
            </button>
        </div>
    </div>
</form>

<?php include __DIR__ . '/editor_modals.php'; ?>

<?php require_once __DIR__ . '/../video_section_modal.php'; ?>
<?php require_once __DIR__ . '/../image_picker_modal.php'; ?>
<?php require_once __DIR__ . '/../phone_preview_modal.php'; ?>
