<?php
declare(strict_types=1);

/**
 * Landing Pages Table View Component
 * Renders luxury header, Media/Create buttons, and Dual-View (mobile cards + desktop table).
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */
?>

<div class="space-y-5 max-w-7xl mx-auto pb-12">
    <!-- 1. Luxury Header Banner (Dark-Orange & Slate Theme) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-orange-950 to-slate-900 border border-orange-500/30 p-5 sm:p-6 text-white shadow-xl">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-lg shadow-orange-500/30 shrink-0">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">ল্যান্ডিং পেজ ও সেলস ফানেল ডেস্ক</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-500/20 text-orange-300 border border-orange-500/40 uppercase tracking-wider"><?= htmlspecialchars($lpStoreName ?? 'Misty Rani Shop') ?></span>
                    </div>
                    <p class="text-xs text-orange-200/80 mt-0.5 font-medium">টিকটক ও মেটা অ্যাডস ফানেল, ট্র্যাকিং পিক্সেল এবং কর্মী সেলস এসাইনমেন্ট</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="media.php"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-800/80 hover:bg-slate-700 px-3.5 py-2 text-xs font-bold text-slate-200 shadow-sm transition active:scale-95">
                    <i class="fa-solid fa-photo-film text-orange-400"></i>
                    <span>মিডিয়া লাইব্রেরি</span>
                </a>
                <a href="edit_landing_page.php?mode=create"
                   class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 px-4 py-2 text-xs font-bold text-white shadow-md transition active:scale-95">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>নতুন ফানেল তৈরি</span>
                </a>
            </div>
        </div>
    </div>

    <?php if (empty($landingPages)): ?>
        <div class="rounded-2xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-500 shadow-xs">
            <i class="fa-solid fa-file-circle-plus text-3xl text-slate-300 mb-2 block"></i>
            কোনো ল্যান্ডিং পেজ পাওয়া যায়নি। নতুন পেজ তৈরি করতে "নতুন ফানেল তৈরি" বাটনে ক্লিক করুন।
        </div>
    <?php else: ?>
        <!-- 2. Dual-View: Mobile Landing Page Cards Container (block md:hidden) -->
        <div class="block md:hidden space-y-3">
            <?php foreach ($landingPages as $file):
                $trackingData = $trackingAssignments[$file] ?? [];
                $trackingProfileId = $trackingData['tracking_profile_id'] ?? '';
                $trackingDisabled = !empty($trackingData['disable_tracking']);
                $assignedStaffList = $employeeAssignments[$file] ?? [];
                $assignedStaffIds = array_column($assignedStaffList, 'id');
                $safeFileKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $file);
            ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-orange-50 text-orange-700 font-mono font-black text-xs flex items-center justify-center shrink-0 border border-orange-200">
                                <i class="fa-solid fa-file-lines text-[11px]"></i>
                            </span>
                            <span class="font-bold text-xs text-slate-900 truncate" title="<?= htmlspecialchars($file) ?>">
                                <?= htmlspecialchars($file) ?>
                            </span>
                        </div>
                        <a href="../landing/<?= urlencode($file) ?>" target="_blank" class="text-orange-600 hover:text-orange-700 text-xs shrink-0 p-1" title="লাইভ পেজ দেখুন">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    </div>

                    <!-- Assigned Staff Section -->
                    <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-slate-600 flex items-center gap-1">
                                <i class="fa-solid fa-user-tie text-orange-500"></i> নিয়োজিত কর্মী:
                            </span>
                            <button type="button"
                                    class="assign-staff-btn inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-bold rounded-lg bg-orange-100/70 text-orange-800 hover:bg-orange-200 transition"
                                    data-filename="<?= htmlspecialchars($file) ?>"
                                    data-assigned-ids="<?= htmlspecialchars(json_encode($assignedStaffIds)) ?>">
                                <i class="fa-solid fa-users text-[10px]"></i>
                                <span class="btn-staff-label"><?= !empty($assignedStaffList) ? 'পরিবর্তন (' . count($assignedStaffList) . ')' : '+ এসাইন' ?></span>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 staff-badges-box" data-file-key="<?= $safeFileKey ?>">
                            <?php if (!empty($assignedStaffList)): ?>
                                <?php foreach ($assignedStaffList as $staff): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        <i class="fa-solid fa-user-check text-[9px] text-emerald-600"></i>
                                        <?= htmlspecialchars($staff['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400 italic no-staff-label">কেউ অ্যাসাইন নেই</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Config Selectors: Checkout & Tracking -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <label for="m_co_<?= $safeFileKey ?>" class="block text-[10px] font-bold text-slate-500 mb-0.5">চেকআউট প্রোফাইল</label>
                            <select id="m_co_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                    aria-label="<?= htmlspecialchars($file) ?> চেকআউট প্রোফাইল"
                                    class="checkout-assign-select border border-slate-300 rounded-xl px-2 py-1.5 w-full text-[11px] font-semibold bg-white focus:ring-1 focus:ring-orange-500">
                                <option value="0">-- None --</option>
                                <?php foreach ($checkoutProfiles as $profile): ?>
                                    <option value="<?= $profile['id'] ?>" <?= (isset($checkoutAssignments[$file]) && $checkoutAssignments[$file] == $profile['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($profile['profile_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="m_tr_<?= $safeFileKey ?>" class="block text-[10px] font-bold text-slate-500 mb-0.5">পিক্সেল ট্র্যাকিং</label>
                            <select id="m_tr_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                    aria-label="<?= htmlspecialchars($file) ?> ট্র্যাকিং প্রোফাইল"
                                    class="tracking-assign-select border border-slate-300 rounded-xl px-2 py-1.5 w-full text-[11px] font-semibold bg-white focus:ring-1 focus:ring-orange-500">
                                <option value="">-- Profile --</option>
                                <?php foreach ($trackingProfiles as $tp): ?>
                                    <option value="<?= $tp['id'] ?>" <?= ($trackingProfileId == $tp['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tp['profile_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Action Dock -->
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" aria-label="<?= htmlspecialchars($file) ?> পিক্সেল ট্র্যাকিং সুইচ" class="sr-only peer tracking-toggle" data-filename="<?= htmlspecialchars($file) ?>" <?= !$trackingDisabled ? 'checked' : '' ?>>
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                            <span class="ml-2 text-[10px] font-bold text-slate-600 status-text"><?= !$trackingDisabled ? 'Pixel On' : 'Pixel Off' ?></span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" data-preview-file="<?= htmlspecialchars($file) ?>" data-preview-url="../landing/<?= urlencode($file) ?>" class="phone-preview-trigger px-2.5 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 cursor-pointer" title="মোবাইল ফ্রেম প্রিভিউ">
                                <i class="fa-solid fa-mobile-screen-button"></i>
                            </button>
                            <button type="button" data-copy-url="../landing/<?= urlencode($file) ?>" class="copy-link-btn px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition active:scale-95 cursor-pointer" title="অ্যাড লিংক কপি">
                                <i class="fa-solid fa-link text-emerald-600"></i>
                            </button>
                            <button type="button" data-rename-file="<?= htmlspecialchars($file) ?>" class="rename-page-btn px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition active:scale-95 cursor-pointer" title="রিনেম">
                                <i class="fa-solid fa-pen-nib text-amber-600"></i>
                            </button>
                            <a href="edit_landing_page.php?page=<?= urlencode($file) ?>&mode=edit" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition active:scale-95" title="এডিট পেজ">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <button type="button" data-duplicate-file="<?= htmlspecialchars($file) ?>" class="duplicate-page-btn px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition active:scale-95 cursor-pointer" title="ডুপ্লিকেট">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                            <button type="button" class="delete-btn px-2 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition active:scale-95 cursor-pointer" data-file="<?= htmlspecialchars($file) ?>" title="ডিলিট">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 3. Dual-View: Desktop Table Container (hidden md:block) -->
        <div class="hidden md:block rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs text-left text-slate-700">
                    <thead class="bg-slate-50 text-slate-600 uppercase font-black tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3.5 w-10 text-center">#</th>
                            <th class="px-4 py-3.5">ফাইল / ফানেল নেম</th>
                            <th class="px-4 py-3.5">চেকআউট প্রোফাইল</th>
                            <th class="px-4 py-3.5">পিক্সেল ট্র্যাকিং</th>
                            <th class="px-4 py-3.5">নিয়োজিত স্টাফ</th>
                            <th class="px-4 py-3.5 text-center">পিক্সেল স্ট্যাটাস</th>
                            <th class="px-4 py-3.5 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php $i = 1; foreach ($landingPages as $file): 
                            $trackingData = $trackingAssignments[$file] ?? [];
                            $trackingProfileId = $trackingData['tracking_profile_id'] ?? '';
                            $trackingDisabled = !empty($trackingData['disable_tracking']);
                            $assignedStaffList = $employeeAssignments[$file] ?? [];
                            $assignedStaffIds = array_column($assignedStaffList, 'id');
                            $safeFileKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $file);
                        ?>
                            <tr class="hover:bg-orange-50/30 transition">
                                <td class="px-4 py-3.5 font-bold text-slate-400 text-center"><?= $i++; ?></td>
                                <td class="px-4 py-3.5 font-bold text-slate-900"><?= htmlspecialchars($file) ?></td>
                                <td class="px-4 py-3.5">
                                    <select id="d_co_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                            aria-label="<?= htmlspecialchars($file) ?> চেকআউট প্রোফাইল"
                                            class="checkout-assign-select border border-slate-300 rounded-lg px-2 py-1 w-full text-xs font-semibold focus:ring-1 focus:ring-orange-500">
                                        <option value="0">-- None --</option>
                                        <?php foreach ($checkoutProfiles as $profile): ?>
                                            <option value="<?= $profile['id'] ?>" <?= (isset($checkoutAssignments[$file]) && $checkoutAssignments[$file] == $profile['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($profile['profile_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-3.5">
                                    <select id="d_tr_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                            aria-label="<?= htmlspecialchars($file) ?> ট্র্যাকিং প্রোফাইল"
                                            class="tracking-assign-select border border-slate-300 rounded-lg px-2 py-1 w-full text-xs font-semibold focus:ring-1 focus:ring-orange-500">
                                        <option value="">-- Profile --</option>
                                        <?php foreach ($trackingProfiles as $tp): ?>
                                            <option value="<?= $tp['id'] ?>" <?= ($trackingProfileId == $tp['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($tp['profile_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-3.5" id="staff-col-<?= $safeFileKey ?>">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1 staff-badges-box" data-file-key="<?= $safeFileKey ?>">
                                        <?php if (!empty($assignedStaffList)): ?>
                                            <?php foreach ($assignedStaffList as $staff): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    <i class="fa-solid fa-user-check text-[9px] text-emerald-600"></i>
                                                    <?= htmlspecialchars($staff['name']) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-[11px] text-slate-400 italic no-staff-label">কেউ নেই</span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button"
                                            class="assign-staff-btn inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-lg bg-orange-50 text-orange-800 hover:bg-orange-100 border border-orange-200 transition"
                                            data-filename="<?= htmlspecialchars($file) ?>"
                                            data-assigned-ids="<?= htmlspecialchars(json_encode($assignedStaffIds)) ?>">
                                        <i class="fa-solid fa-users text-[9px]"></i>
                                        <span class="btn-staff-label"><?= !empty($assignedStaffList) ? 'স্টাফ (' . count($assignedStaffList) . ')' : '+ স্টাফ' ?></span>
                                    </button>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" aria-label="<?= htmlspecialchars($file) ?> পিক্সেল ট্র্যাকিং সুইচ" class="sr-only peer tracking-toggle" data-filename="<?= htmlspecialchars($file) ?>" <?= !$trackingDisabled ? 'checked' : '' ?>>
                                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                                        <span class="ml-2 text-[10px] font-bold text-slate-600 status-text"><?= !$trackingDisabled ? 'Active' : 'Off' ?></span>
                                    </label>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" data-preview-file="<?= htmlspecialchars($file) ?>" data-preview-url="../landing/<?= urlencode($file) ?>" class="phone-preview-trigger px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 cursor-pointer" title="মোবাইল ফ্রেম প্রিভিউ">
                                            <i class="fa-solid fa-mobile-screen-button"></i> <span>প্রিভিউ</span>
                                        </button>
                                        <button type="button" data-copy-url="../landing/<?= urlencode($file) ?>" class="copy-link-btn px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition active:scale-95 cursor-pointer" title="অ্যাড লিংক কপি">
                                            <i class="fa-solid fa-link text-emerald-600"></i>
                                        </button>
                                        <button type="button" data-rename-file="<?= htmlspecialchars($file) ?>" class="rename-page-btn px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-300 transition active:scale-95 cursor-pointer inline-flex items-center gap-1" title="নাম পরিবর্তন">
                                            <i class="fa-solid fa-pen-nib text-amber-600"></i> <span>রিনেম</span>
                                        </button>
                                        <button type="button" data-duplicate-file="<?= htmlspecialchars($file) ?>" class="duplicate-page-btn px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition active:scale-95 cursor-pointer" title="ডুপ্লিকেট">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                        <a href="../landing/<?= urlencode($file) ?>" target="_blank" class="p-1 text-slate-400 hover:text-orange-600 transition" title="ওপেন নিউ ট্যাব">
                                            <i class="fas fa-external-link-alt text-xs"></i>
                                        </a>
                                        <a href="edit_landing_page.php?page=<?= urlencode($file) ?>&mode=edit" class="p-1 text-emerald-600 hover:text-emerald-700 transition" title="এডিট">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="delete-btn p-1 text-rose-500 hover:text-rose-700 transition cursor-pointer" data-file="<?= htmlspecialchars($file) ?>" title="ডিলিট">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
