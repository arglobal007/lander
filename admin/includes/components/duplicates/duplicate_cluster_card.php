<?php
declare(strict_types=1);

/**
 * Enterprise Admin Duplicate Cluster Comparative Card Component
 * Renders side-by-side comparative analysis of Primary vs Duplicate orders.
 * Strictly Rule 3 Compliant (< 275 lines safe buffer).
 * 
 * @var array $c Current duplicate cluster record
 * @var string $csrfToken CSRF authentication token
 * @var array $activeEmployees Active staff list for assignments
 */

if (!isset($c) || !is_array($c)) return;
if (!isset($activeEmployees) || !is_array($activeEmployees)) $activeEmployees = [];

// 1. Phone & WhatsApp Normalization
$priPhone = preg_replace('/\D+/', '', (string)($c['pri_phone'] ?? ''));
$priWa = str_starts_with($priPhone, '880') ? $priPhone : (str_starts_with($priPhone, '0') ? ('88' . $priPhone) : ('880' . $priPhone));
$dupPhone = preg_replace('/\D+/', '', (string)($c['dup_phone'] ?? ''));
$dupWa = str_starts_with($dupPhone, '880') ? $dupPhone : (str_starts_with($dupPhone, '0') ? ('88' . $dupPhone) : ('880' . $dupPhone));

// 2. Timeline & Time Difference Calculation
$priTimeRaw = (string)($c['pri_created_at'] ?? '');
$dupTimeRaw = (string)($c['dup_created_at'] ?? '');
$priTimeStr = !empty($priTimeRaw) ? date('d M, h:i A', strtotime($priTimeRaw)) : '—';
$dupTimeStr = !empty($dupTimeRaw) ? date('d M, h:i A', strtotime($dupTimeRaw)) : '—';

$t1 = !empty($priTimeRaw) ? strtotime($priTimeRaw) : 0;
$t2 = !empty($dupTimeRaw) ? strtotime($dupTimeRaw) : 0;
$diffSec = abs($t2 - $t1);
$days = floor($diffSec / 86400); $hours = floor(($diffSec % 86400) / 3600); $mins = floor(($diffSec % 3600) / 60);

$gapParts = [];
if ($days > 0) $gapParts[] = $days . ' দিন';
if ($hours > 0) $gapParts[] = $hours . ' ঘণ্টা';
if ($mins > 0 || empty($gapParts)) $gapParts[] = $mins . ' মিনিট';
$gapStr = implode(' ', $gapParts);
$isRecent = ($diffSec <= 900);

// 3. Primary & Duplicate Logistics Status
$priStatus = (string)($c['pri_status'] ?? 'Pending');
$priStatusNorm = strtolower($priStatus);
$priIsCancelled = in_array($priStatusNorm, ['cancelled', 'canceled'], true);
$priCid = trim((string)($c['pri_consignment_id'] ?? ''));
$priHasCid = ($priCid !== '');
$priProv = strtoupper((string)($c['pri_courier_provider'] ?? ''));
$priCStat = strtolower((string)($c['pri_courier_status'] ?? ''));
$priNotes = trim((string)($c['pri_notes'] ?? ''));

$dupStatus = (string)($c['dup_status'] ?? 'Pending');
$dupStatusNorm = strtolower($dupStatus);
$dupCid = trim((string)($c['dup_consignment_id'] ?? ''));
$dupHasCid = ($dupCid !== '');
$dupProv = strtoupper((string)($c['dup_courier_provider'] ?? ''));
$dupNotes = trim((string)($c['dup_notes'] ?? ''));

// 4. Smart Decision Intelligence Beacon
if ($priCStat === 'delivered' || $priStatusNorm === 'delivered') {
    $decisionTip = '💡 পরামর্শ: আগের পার্সেলটি সফলভাবে ডেলিভারি হয়েছে! কাস্টমার সম্ভবত সন্তুষ্ট হয়ে আবার নতুন অর্ডার করেছেন (রিপিট কাস্টমার)। নিশ্চিত হয়ে "বৈধ" ঘোষণা করুন।';
    $decisionClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
} elseif (in_array($priCStat, ['in_transit', 'transit', 'picked_up'], true) || $priStatusNorm === 'shipped') {
    $decisionTip = '🚚 সতর্কতা: আগের পার্সেলটি বর্তমানে কুরিয়ারে ডেলিভারির পথে আছে! মার্জ করার সুযোগ নেই। কাস্টমারকে কল করে নিশ্চিত হোন তিনি দ্বিতীয় পার্সেলটিও নিতে চান কিনা।';
    $decisionClass = 'bg-amber-50 text-amber-800 border-amber-200';
} elseif ($priIsCancelled) {
    $decisionTip = 'ℹ️ পরামর্শ: পূর্ববর্তী অর্ডারটি বাতিল হয়েছিল! কাস্টমার হয়তো ভুল সংশোধন করে পুনরায় নতুন অর্ডার করেছেন। নতুন অর্ডারটি চেক করে কনফার্ম করা নিরাপদ।';
    $decisionClass = 'bg-blue-50 text-blue-800 border-blue-200';
} elseif ($isRecent) {
    $decisionTip = '⚡ সতর্কতা: মাত্র কয়েক মিনিটের ব্যবধানে একই কাস্টমারের দুটি অর্ডার! আগেরটি মুছে নতুনটি রাখতে পারেন বা ১টি রেখে মার্জ/বাতিল করুন।';
    $decisionClass = 'bg-rose-50 text-rose-800 border-rose-200';
} else {
    $decisionTip = '📋 পরামর্শ: গ্রাহকের দুটি অর্ডার পেন্ডিং রয়েছে। আগেরটি মুছে নতুনটি রাখতে পারেন, কর্মচারীকে অ্যাসাইন করতে পারেন অথবা মার্জ করতে পারেন।';
    $decisionClass = 'bg-slate-50 text-slate-800 border-slate-200';
}
?>
<div class="bg-white rounded-2xl border border-orange-200/90 shadow-2xs overflow-hidden">
    <!-- Header Banner: Reason & Relative Time Gap -->
    <div class="bg-orange-50/80 px-4 py-2.5 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 bg-orange-600 text-white rounded-md text-[10px] font-black uppercase tracking-wider shadow-2xs">
                <i class="fa-solid fa-triangle-exclamation mr-0.5"></i> ডুপ্লিকেট সতর্কতা
            </span>
            <span class="text-xs text-slate-700 font-bold">ম্যাচ: <?= htmlspecialchars(DuplicateService::REASONS[$c['duplicate_reason'] ?? ''] ?? 'একই কাস্টমার/ফোন') ?></span>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($isRecent): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 border border-rose-200 animate-pulse flex items-center gap-1"><i class="fa-solid fa-bolt"></i> মাত্র <?= htmlspecialchars($gapStr) ?> ব্যবধানে!</span>
            <?php else: ?>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200 flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left text-slate-400"></i> ব্যবধান: <?= htmlspecialchars($gapStr) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Side-by-Side 360° Order Comparative Matrix -->
    <div class="p-3.5 sm:p-5 grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-5">
        <!-- 1. Primary Original Order -->
        <div class="bg-slate-50/80 p-4 rounded-xl border border-slate-200/90 relative space-y-2.5 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 pb-2">
                    <div>
                        <h4 class="font-black text-slate-900 text-xs flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> ১. পূর্ববর্তী মূল অর্ডার (Primary)</h4>
                        <span class="text-[10px] text-slate-400 flex items-center gap-1 mt-0.5"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($priTimeStr) ?></span>
                    </div>
                    <a href="orders.php?search=<?= urlencode((string)($c['pri_order_no'] ?? $c['pri_id'])) ?>" target="_blank" class="text-xs font-mono font-black text-emerald-800 bg-emerald-100/90 hover:bg-emerald-200 px-2.5 py-1 rounded-lg border border-emerald-300 transition shadow-2xs">
                        #<?= htmlspecialchars((string)($c['pri_order_no'] ?? $c['pri_id'])) ?>
                    </a>
                </div>

                <div class="text-xs space-y-1.5 text-slate-700">
                    <p class="truncate"><span class="text-slate-400 font-medium">নাম:</span> <strong class="text-slate-900"><?= htmlspecialchars((string)($c['pri_name'] ?? 'N/A')) ?></strong></p>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 font-medium">ফোন:</span> 
                        <strong class="font-mono text-slate-900"><?= htmlspecialchars((string)($c['pri_phone'] ?? 'N/A')) ?></strong>
                        <?php if ($priPhone !== ''): ?>
                            <a href="tel:<?= $priPhone ?>" class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200 flex items-center justify-center text-[10px] transition shadow-2xs" title="সরাসরি কল"><i class="fa-solid fa-phone"></i></a>
                            <a href="https://wa.me/<?= $priWa ?>" target="_blank" class="w-6 h-6 rounded-lg bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white border border-emerald-200 flex items-center justify-center text-xs transition shadow-2xs" title="WhatsApp চ্যাট"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-slate-600 bg-white/70 p-2 rounded-lg border border-slate-200/60 leading-relaxed"><span class="text-slate-400 font-bold block text-[10px]">ডেলিভারি ঠিকানা:</span><?= htmlspecialchars((string)($c['pri_address'] ?? 'N/A')) ?></p>
                    <p class="text-[11px] truncate"><span class="text-slate-400 font-medium">পণ্য:</span> <strong class="text-slate-800"><?= htmlspecialchars((string)($c['pri_items'] ?: 'আইটেম')) ?></strong></p>
                </div>

                <!-- Logistics & Courier Status Banner -->
                <div class="p-2.5 rounded-xl bg-white border border-slate-200/90 text-xs space-y-1 shadow-2xs">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-400 font-bold">কুরিয়ার ও ডেলিভারি:</span>
                        <?php if ($priHasCid): ?>
                            <span class="font-mono font-bold text-slate-800 cursor-pointer hover:text-orange-600" onclick="navigator.clipboard.writeText('<?= $priCid ?>'); alert('কনসাইনমেন্ট আইডি কপি হয়েছে: <?= $priCid ?>');">
                                <span class="bg-slate-100 text-slate-700 px-1 py-0.2 rounded text-[9px] font-black uppercase"><?= htmlspecialchars($priProv ?: 'COURIER') ?></span> #<?= htmlspecialchars($priCid) ?>
                            </span>
                        <?php else: ?><span class="text-slate-400 text-[10px] italic">বুকিং করা হয়নি</span><?php endif; ?>
                    </div>
                    <div class="pt-0.5">
                        <?php if ($priHasCid && ($priCStat === 'delivered' || $priStatusNorm === 'delivered')): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-black border border-emerald-200"><i class="fa-solid fa-circle-check"></i> ডেলিভার্ড (ডেলিভারি সম্পন্ন)</span>
                        <?php elseif ($priHasCid && in_array($priCStat, ['in_transit', 'transit', 'picked_up'], true)): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-100 text-blue-800 text-[10px] font-black border border-blue-200"><i class="fa-solid fa-truck-moving"></i> ইন-ট্রানজিট (পথে আছে)</span>
                        <?php elseif ($priHasCid && in_array($priCStat, ['returned', 'return_received'], true)): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10px] font-black border border-rose-200"><i class="fa-solid fa-rotate-left"></i> পার্সেল রিটার্ন</span>
                        <?php elseif ($priHasCid): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-200"><i class="fa-solid fa-clock"></i> কুরিয়ারে বুকিং সম্পন্ন</span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium"><i class="fa-solid fa-box-open text-slate-400"></i> কুরিয়ারে পাঠানো হয়নি</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cancellation Reason Callout (if cancelled) -->
                <?php if ($priIsCancelled): ?>
                    <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs space-y-1">
                        <span class="font-black text-rose-700 flex items-center gap-1 text-[11px]"><i class="fa-solid fa-ban"></i> পূর্ববর্তী অর্ডার বাতিল করা হয়েছিল</span>
                        <p class="text-[10px] text-rose-900 font-medium"><?= htmlspecialchars($priNotes ?: 'কারণ উল্লেখ করা হয়নি') ?></p>
                    </div>
                <?php endif; ?>

                <!-- Inline Employee Re-assignment Control -->
                <?php if (!empty($activeEmployees)): ?>
                <form method="POST" class="flex items-center gap-1 pt-1.5 border-t border-slate-200/60">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="action" value="assign_employee">
                    <input type="hidden" name="target_order_id" value="<?= (int)($c['pri_id'] ?? 0) ?>">
                    <label for="emp-assign-pri-<?= (int)($c['pri_id'] ?? 0) ?>" class="sr-only">কর্মী নির্বাচন করুন</label>
                    <select id="emp-assign-pri-<?= (int)($c['pri_id'] ?? 0) ?>" name="employee_id" aria-label="কর্মী নির্বাচন করুন" class="text-[10px] bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-700 font-semibold flex-1 focus:outline-none focus:border-orange-500">
                        <option value="">-- কর্মী নির্বাচন করুন --</option>
                        <?php foreach ($activeEmployees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>" <?= (!empty($c['pri_assigned_name']) && $c['pri_assigned_name'] === $emp['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="h-6 px-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-md text-[9px] font-bold transition shrink-0 cursor-pointer">
                        <i class="fa-solid fa-user-check"></i>
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Footer: Bill, Status & Staff -->
            <div class="pt-2 border-t border-slate-200/80 flex items-center justify-between text-xs">
                <span class="text-slate-400 font-medium">বিল: <strong class="text-slate-900 font-mono font-black">৳<?= htmlspecialchars((string)($c['pri_amount'] ?? '0.00')) ?></strong></span>
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-bold border border-slate-200"><?= htmlspecialchars($priStatus) ?></span>
                    <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded text-[10px] font-bold border border-indigo-200" title="দায়িত্বপ্রাপ্ত কর্মী"><i class="fa-solid fa-user-check text-[9px] mr-0.5"></i> <?= htmlspecialchars((string)($c['pri_assigned_name'] ?: 'অ্যাসাইনড নেই')) ?></span>
                </div>
            </div>
        </div>

        <!-- 2. Secondary Suspected Duplicate Order -->
        <div class="bg-rose-50/40 p-4 rounded-xl border border-rose-200/90 relative space-y-2.5 flex flex-col justify-between">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 border-b border-rose-100 pb-2">
                    <div>
                        <h4 class="font-black text-rose-900 text-xs flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> ২. পুনরাবৃত্ত অর্ডার (Duplicate)</h4>
                        <span class="text-[10px] text-slate-400 flex items-center gap-1 mt-0.5"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($dupTimeStr) ?></span>
                    </div>
                    <a href="orders.php?search=<?= urlencode((string)($c['dup_order_no'] ?? $c['dup_id'])) ?>" target="_blank" class="text-xs font-mono font-black text-rose-800 bg-rose-100 hover:bg-rose-200 px-2.5 py-1 rounded-lg border border-rose-300 transition shadow-2xs">
                        #<?= htmlspecialchars((string)($c['dup_order_no'] ?? $c['dup_id'])) ?>
                    </a>
                </div>

                <div class="text-xs space-y-1.5 text-slate-700">
                    <p class="truncate"><span class="text-slate-400 font-medium">নাম:</span> <strong class="text-slate-900"><?= htmlspecialchars((string)($c['dup_name'] ?? 'N/A')) ?></strong></p>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 font-medium">ফোন:</span> 
                        <strong class="font-mono text-slate-900"><?= htmlspecialchars((string)($c['dup_phone'] ?? 'N/A')) ?></strong>
                        <?php if ($dupPhone !== ''): ?>
                            <a href="tel:<?= $dupPhone ?>" class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200 flex items-center justify-center text-[10px] transition shadow-2xs" title="সরাসরি কল"><i class="fa-solid fa-phone"></i></a>
                            <a href="https://wa.me/<?= $dupWa ?>" target="_blank" class="w-6 h-6 rounded-lg bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white border border-emerald-200 flex items-center justify-center text-xs transition shadow-2xs" title="WhatsApp চ্যাট"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-slate-600 bg-white/70 p-2 rounded-lg border border-rose-100 leading-relaxed"><span class="text-slate-400 font-bold block text-[10px]">ডেলিভারি ঠিকানা:</span><?= htmlspecialchars((string)($c['dup_address'] ?? 'N/A')) ?></p>
                    <p class="text-[11px] truncate"><span class="text-slate-400 font-medium">পণ্য:</span> <strong class="text-slate-800"><?= htmlspecialchars((string)($c['dup_items'] ?: 'আইটেম')) ?></strong></p>
                </div>

                <!-- Duplicate Current State Alert -->
                <div class="p-2.5 rounded-xl bg-white border border-rose-200/80 text-xs space-y-1 shadow-2xs">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-400 font-bold">বর্তমান অবস্থা:</span>
                        <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded text-[10px] font-bold border border-rose-200"><?= htmlspecialchars($dupStatus) ?></span>
                    </div>
                    <div class="pt-0.5">
                        <?php if ($dupHasCid): ?>
                            <div class="p-1.5 rounded-lg bg-rose-100 text-rose-900 text-[10px] font-black border border-rose-300">🚨 সতর্কতা: এই ডুপ্লিকেট অর্ডারটিও কুরিয়ারে বুক হয়ে গেছে (#<?= htmlspecialchars($dupCid) ?>)!</div>
                        <?php else: ?><span class="text-[10px] text-slate-500 font-medium">কুরিয়ারে এখনও বুক করা হয়নি (সুরক্ষিত)</span><?php endif; ?>
                    </div>
                </div>

                <?php if ($dupNotes !== ''): ?>
                    <p class="text-[10px] text-slate-500 italic bg-white/60 p-2 rounded-lg border border-rose-100">নোট: <?= htmlspecialchars($dupNotes) ?></p>
                <?php endif; ?>

                <!-- Inline Employee Re-assignment Control -->
                <?php if (!empty($activeEmployees)): ?>
                <form method="POST" class="flex items-center gap-1 pt-1.5 border-t border-rose-200/60">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="action" value="assign_employee">
                    <input type="hidden" name="target_order_id" value="<?= (int)($c['dup_id'] ?? 0) ?>">
                    <label for="emp-assign-dup-<?= (int)($c['dup_id'] ?? 0) ?>" class="sr-only">কর্মী নির্বাচন করুন</label>
                    <select id="emp-assign-dup-<?= (int)($c['dup_id'] ?? 0) ?>" name="employee_id" aria-label="কর্মী নির্বাচন করুন" class="text-[10px] bg-white border border-rose-200 rounded-lg px-2 py-1 text-slate-700 font-semibold flex-1 focus:outline-none focus:border-orange-500">
                        <option value="">-- কর্মী নির্বাচন করুন --</option>
                        <?php foreach ($activeEmployees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>" <?= (!empty($c['dup_assigned_name']) && $c['dup_assigned_name'] === $emp['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="h-6 px-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-md text-[9px] font-bold transition shrink-0 cursor-pointer">
                        <i class="fa-solid fa-user-check"></i>
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Footer: Bill & Staff -->
            <div class="pt-2 border-t border-rose-100 flex items-center justify-between text-xs">
                <span class="text-slate-400 font-medium">বিল: <strong class="text-rose-600 font-mono font-black">৳<?= htmlspecialchars((string)($c['dup_amount'] ?? '0.00')) ?></strong></span>
                <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded text-[10px] font-bold border border-indigo-200" title="দায়িত্বপ্রাপ্ত কর্মী"><i class="fa-solid fa-user-check text-[9px] mr-0.5"></i> <?= htmlspecialchars((string)($c['dup_assigned_name'] ?: 'অ্যাসাইনড নেই')) ?></span>
            </div>
        </div>
    </div>

    <!-- Smart AI Decision Guidance Beacon -->
    <div class="mx-3.5 sm:mx-5 mb-3 p-2.5 sm:p-3 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $decisionClass ?>"><?= $decisionTip ?></div>

    <!-- Action Bar: 1-Row Responsive Dock with 1-Click Delete, Merge & Dismiss -->
    <?php require __DIR__ . '/duplicate_cluster_action_dock.php'; ?>
</div>
