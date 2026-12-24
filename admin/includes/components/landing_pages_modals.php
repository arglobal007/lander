<?php
declare(strict_types=1);

/**
 * Landing Pages Modals Component
 * Renders Delete modal, Slug Rename modal, and includes Phone Preview modal.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */
?>

<!-- Delete Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-[9999] flex justify-center items-center">
    <div class="bg-white p-6 rounded-xl shadow-lg w-80 text-center">
        <h3 class="text-lg font-semibold mb-3">Delete Landing Page</h3>
        <p class="text-sm text-gray-600 mb-4" id="deleteMessage"></p>
        <div class="flex justify-center gap-4">
            <button id="confirmDelete" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 text-sm font-semibold transition">Delete</button>
            <button id="cancelDelete" class="bg-gray-300 px-4 py-2 rounded-md hover:bg-gray-400 text-sm font-medium transition">Cancel</button>
        </div>
    </div>
</div>

<!-- Rename Slug Modal -->
<div id="renameModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-xs z-[9999] flex justify-center items-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 text-left animate-in fade-in zoom-in duration-200">
        <h3 class="text-base font-bold text-gray-800 mb-1 flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-sm">
                <i class="fa-solid fa-pen-nib"></i>
            </span>
            <span>ল্যান্ডিং পেজের নাম পরিবর্তন (Rename)</span>
        </h3>
        <p class="text-xs text-gray-500 mb-4">ফাইলের নাম বা স্লাগ পরিবর্তন করলে নতুন সাইট লিংক স্বয়ংক্রিয়ভাবে কার্যকর হবে।</p>
        
        <input type="hidden" id="renameOldFile" value="">
        <div class="mb-3">
            <span class="block text-xs font-semibold text-gray-700 mb-1">বর্তমান ফাইল:</span>
            <div id="renameCurrentLabel" class="text-xs font-mono bg-slate-100 p-2.5 rounded-xl text-slate-800 break-all border border-slate-200"></div>
        </div>
        <div class="mb-4">
            <label for="renameNewSlugInput" class="block text-xs font-semibold text-gray-700 mb-1">নতুন নাম / স্লাগ:</label>
            <input type="text" id="renameNewSlugInput" name="new_slug" aria-label="নতুন নাম বা স্লাগ" placeholder="যেমন: sukdeb-999-katha-new" class="w-full text-sm border border-gray-300 rounded-xl p-2.5 font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
            <p class="text-[11px] text-gray-400 mt-1">💡 শুধুমাত্র ইংরেজি অক্ষর, সংখ্যা ও হাইফেন (-) ব্যবহার করুন। স্পেস দিলে স্বয়ংক্রিয়ভাবে হাইফেন হবে।</p>
            <div id="renameLivePreview" class="text-xs text-indigo-600 mt-1 font-mono font-medium truncate"></div>
        </div>
        
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button id="cancelRename" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200 transition">বাতিল</button>
            <button id="confirmRename" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-check"></i>
                <span>রিনেম ও সেভ</span>
            </button>
        </div>
    </div>
</div>

<!-- Multi-Employee Assignment Modal -->
<div id="assignStaffModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-[9999] flex justify-center items-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
        <!-- Modal Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-indigo-600 to-indigo-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center text-base">
                    <i class="fa-solid fa-users-gear"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold">কর্মী (Staff) অ্যাসাইন করুন</h3>
                    <p class="text-[11px] text-indigo-100">এক বা একাধিক কর্মী নির্বাচন করুন</p>
                </div>
            </div>
            <button type="button" id="closeAssignStaffModal" class="text-white/80 hover:text-white text-base p-1 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 flex-1 overflow-y-auto space-y-3.5">
            <input type="hidden" id="assignStaffFilename" value="">
            
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex items-center justify-between">
                <div class="truncate mr-2">
                    <span class="text-[11px] text-slate-500 font-medium block">টার্গেট ল্যান্ডিং পেজ:</span>
                    <span id="assignStaffTargetTitle" class="text-xs font-bold text-slate-800 font-mono truncate block"></span>
                </div>
                <span class="text-[11px] px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full font-semibold whitespace-nowrap" id="assignStaffSelectedCount">০ জন নির্বাচিত</span>
            </div>

            <!-- Search & Quick Selection -->
            <div class="flex items-center justify-between gap-2">
                <div class="relative flex-1" role="search">
                    <label for="staffSearchInput" class="sr-only">কর্মী খুঁজুন (নাম/ফোন)</label>
                    <i class="fa-solid fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="staffSearchInput" name="staff_search" placeholder="কর্মী খুঁজুন (নাম/ফোন)..." autocomplete="off" aria-label="কর্মী খুঁজুন (নাম/ফোন)" class="w-full pl-7 pr-2.5 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" id="btnSelectAllStaff" class="text-[11px] px-2 py-1.5 font-medium text-indigo-600 hover:bg-indigo-50 rounded-lg transition border border-indigo-200">সবাই</button>
                    <button type="button" id="btnDeselectAllStaff" class="text-[11px] px-2 py-1.5 font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition border border-slate-200">বাতিল</button>
                </div>
            </div>

            <!-- Employee Checkbox List -->
            <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-56 overflow-y-auto" id="staffCheckboxList">
                <?php if (empty($allEmployees)): ?>
                    <div class="p-5 text-center text-xs text-gray-500">
                        <i class="fa-solid fa-user-slash text-xl text-gray-300 mb-1.5 block"></i>
                        কোনো সক্রিয় কর্মী পাওয়া যায়নি।
                    </div>
                <?php else: ?>
                    <?php foreach ($allEmployees as $emp): ?>
                        <label class="staff-checkbox-item flex items-center justify-between p-2.5 hover:bg-slate-50 cursor-pointer transition select-none" data-emp-name="<?= htmlspecialchars(strtolower($emp['name'])) ?>" data-emp-meta="<?= htmlspecialchars(strtolower(($emp['email'] ?? '') . ' ' . ($emp['phone'] ?? ''))) ?>">
                            <div class="flex items-center gap-2.5 truncate mr-2">
                                <input type="checkbox" value="<?= (int)$emp['id'] ?>" class="staff-emp-checkbox w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                                <div class="truncate">
                                    <div class="text-xs font-semibold text-gray-800 truncate"><?= htmlspecialchars($emp['name']) ?></div>
                                    <div class="text-[10px] text-gray-400 truncate">
                                        <?= !empty($emp['phone']) ? htmlspecialchars($emp['phone']) : (!empty($emp['email']) ? htmlspecialchars($emp['email']) : 'ID #' . (int)$emp['id']) ?>
                                    </div>
                                </div>
                            </div>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono whitespace-nowrap">ID: <?= (int)$emp['id'] ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <p class="text-[10px] text-gray-500 italic">
                <i class="fa-solid fa-circle-info text-indigo-500 mr-1"></i> নির্বাচিত কর্মীরা তাদের প্যানেলে এই পেজের সকল অর্ডার দেখতে ও প্রসেস করতে পারবে।
            </p>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" id="cancelAssignStaff" class="px-3.5 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-100 transition">বাতিল</button>
            <button type="button" id="saveAssignStaff" class="px-4 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-semibold hover:bg-indigo-700 transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>সংরক্ষণ করুন</span>
            </button>
        </div>
    </div>
</div>

<!-- Multi-Pixel Tracking Profile Assignment Modal -->
<div id="assignTrackingModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex justify-center items-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
        <!-- Modal Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-blue-700 via-indigo-700 to-blue-800 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center text-base">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold">পিক্সেল ও ট্র্যাকিং প্রোফাইল অ্যাসাইন</h3>
                    <p class="text-[11px] text-blue-100">এক বা একাধিক পিক্সেল নির্বাচন করুন (মাল্টি-পিক্সেল ফায়ার)</p>
                </div>
            </div>
            <button type="button" id="closeAssignTrackingModal" class="text-white/80 hover:text-white text-base p-1 transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 flex-1 overflow-y-auto space-y-3.5">
            <input type="hidden" id="assignTrackingFilename" value="">
            
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex items-center justify-between">
                <div class="truncate mr-2">
                    <span class="text-[11px] text-slate-500 font-medium block">টার্গেট ল্যান্ডিং পেজ:</span>
                    <span id="assignTrackingTargetTitle" class="text-xs font-bold text-slate-800 font-mono truncate block"></span>
                </div>
                <span class="text-[11px] px-2.5 py-1 bg-blue-100 text-blue-800 rounded-full font-semibold whitespace-nowrap" id="assignTrackingSelectedCount">০টি নির্বাচিত</span>
            </div>

            <!-- Search & Quick Selection -->
            <div class="flex items-center justify-between gap-2">
                <div class="relative flex-1" role="search">
                    <label for="trackingSearchInput" class="sr-only">পিক্সেল বা প্রোফাইল খুঁজুন</label>
                    <i class="fa-solid fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="trackingSearchInput" name="tracking_search" placeholder="প্রোফাইল বা পিক্সেল খুঁজুন..." autocomplete="off" aria-label="পিক্সেল বা প্রোফাইল খুঁজুন" class="w-full pl-7 pr-2.5 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" id="btnSelectAllTracking" class="text-[11px] px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition border border-blue-200 cursor-pointer">সবগুলো</button>
                    <button type="button" id="btnDeselectAllTracking" class="text-[11px] px-2 py-1.5 font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition border border-slate-200 cursor-pointer">ক্লিয়ার</button>
                </div>
            </div>

            <!-- Tracking Profiles Checkbox List -->
            <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-56 overflow-y-auto" id="trackingCheckboxList">
                <?php if (empty($trackingProfiles)): ?>
                    <div class="p-5 text-center text-xs text-gray-500">
                        <i class="fa-solid fa-bullseye text-xl text-gray-300 mb-1.5 block"></i>
                        কোনো সক্রিয় ট্র্যাকিং প্রোফাইল পাওয়া যায়নি।
                    </div>
                <?php else: ?>
                    <?php foreach ($trackingProfiles as $tp):
                        $cfg = json_decode((string)($tp['platform_config'] ?? '{}'), true) ?: [];
                        $hasMeta = !empty($cfg['meta']['enabled']);
                        $hasTiktok = !empty($cfg['tiktok']['enabled']);
                        $hasGoogle = !empty($cfg['google']['enabled']);
                        $pixelId = (string)($cfg['meta']['data']['pixel_id'] ?? '');
                    ?>
                        <label class="tracking-checkbox-item flex items-center justify-between p-2.5 hover:bg-slate-50 cursor-pointer transition select-none" data-tp-name="<?= htmlspecialchars(strtolower($tp['profile_name'])) ?>" data-tp-pixel="<?= htmlspecialchars(strtolower($pixelId)) ?>">
                            <div class="flex items-center gap-2.5 truncate mr-2">
                                <input type="checkbox" value="<?= (int)$tp['id'] ?>" class="tracking-profile-checkbox w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                <div class="truncate">
                                    <div class="text-xs font-semibold text-gray-800 truncate"><?= htmlspecialchars($tp['profile_name']) ?></div>
                                    <div class="flex items-center gap-1 mt-0.5">
                                        <?php if ($hasMeta): ?>
                                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                <i class="fa-brands fa-facebook text-[8px]"></i> Meta <?= $pixelId ? '(' . htmlspecialchars(substr($pixelId, -4)) . ')' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($hasTiktok): ?>
                                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                                <i class="fa-brands fa-tiktok text-[8px]"></i> TikTok
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($hasGoogle): ?>
                                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fa-brands fa-google text-[8px]"></i> Google
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono whitespace-nowrap">#<?= (int)$tp['id'] ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <p class="text-[10px] text-gray-500 italic">
                <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i> একাধিক পিক্সেল নির্বাচন করলে পেজ ভিউ, চেকআউট এবং পারচেজ ইভেন্ট একসাথে সবগুলো পিক্সেলে এবং সার্ভার CAPI-তে ফায়ার হবে।
            </p>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" id="cancelAssignTracking" class="px-3.5 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-100 transition cursor-pointer">বাতিল</button>
            <button type="button" id="saveAssignTracking" class="px-4 py-1.5 bg-blue-600 text-white rounded-lg text-xs font-semibold hover:bg-blue-700 transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                <i class="fa-solid fa-check"></i>
                <span>সংরক্ষণ করুন</span>
            </button>
        </div>
    </div>
</div>

<!-- Universal Phone Frame Preview Modal Component -->
<?php require_once __DIR__ . '/phone_preview_modal.php'; ?>
