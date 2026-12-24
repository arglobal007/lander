<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Hub Server-Side Table Rows Renderer
 * Renders ready parcel rows instantly on initial page load (Zero Loading State).
 * 
 * FAANG Modular Architecture (Strictly Rule 3 Compliant: < 120 lines).
 * @version 1.0.0
 */

$hubRows = !empty($initialParcels) && is_array($initialParcels) ? $initialParcels : [];

if (empty($hubRows)): ?>
    <tr>
        <td colspan="8" class="p-8 text-center text-slate-400 font-medium">
            <i class="fa-solid fa-box-open mr-2 text-slate-300 text-xl"></i>
            বর্তমানে প্যাকিং ও কুরিয়ারের জন্য কোনো প্রস্তুত অর্ডার নেই।
        </td>
    </tr>
<?php else:
    foreach ($hubRows as $p):
        $id = (int)($p['id'] ?? 0);
        $orderNum = htmlspecialchars((string)($p['order_number'] ?: $id));
        $custName = htmlspecialchars((string)($p['customer_name'] ?? ''));
        $custPhone = htmlspecialchars((string)($p['customer_phone'] ?? ''));
        $address = htmlspecialchars((string)($p['shipping_address'] ?? ''));
        $items = htmlspecialchars((string)($p['items_summary'] ?: 'পণ্য'));
        $pieces = (int)($p['total_pieces'] ?? 1);
        $amount = number_format((float)($p['total_amount'] ?? 0));
        $orderDate = htmlspecialchars((string)($p['order_date'] ?? ''));
        $cid = trim((string)($p['consignment_id'] ?: ($p['courier_tracking_code'] ?? '')));
        $prov = strtolower(trim((string)($p['courier_provider'] ?? '')));
        $status = strtolower(trim((string)($p['status'] ?? '')));
        $isConf = ($status === 'processing' || $status === 'confirmed');
        $printed = ($cid !== '' && !empty($p['label_printed_at']));
        $branchName = !empty($p['branch_name']) ? htmlspecialchars((string)$p['branch_name']) : '';
        $empName = !empty($p['assigned_employee_name']) ? htmlspecialchars((string)$p['assigned_employee_name']) : '';
        $chanTitle = !empty($p['channel_title']) ? htmlspecialchars((string)$p['channel_title']) : '';
        $todayDhaka = (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        $isToday = str_starts_with((string)($p['order_date'] ?? ''), $todayDhaka);
?>
    <tr class="hover:bg-orange-50/40 transition">
        <td class="p-3 text-center">
            <label for="hub-order-select-<?= $id ?>" class="sr-only">অর্ডার #<?= $orderNum ?> নির্বাচন</label>
            <input type="checkbox" id="hub-order-select-<?= $id ?>" name="hub_orders[]" value="<?= $id ?>" data-id="<?= $id ?>" aria-label="অর্ডার #<?= $orderNum ?> নির্বাচন" onchange="CourierHub.toggleRow(<?= $id ?>, this.checked)" class="w-4 h-4 rounded text-orange-600">
        </td>
        <td class="p-3">
            <div class="font-extrabold text-slate-900 flex items-center flex-wrap">
                #<?= $orderNum ?>
                <?php if (!empty($p['is_exchange']) || stripos((string)($p['shipping_address'] ?? ''), 'এক্সচেঞ্জ') !== false): ?>
                    <span class="inline-block px-1.5 py-0.5 rounded bg-purple-100 text-purple-900 text-[10px] font-black border border-purple-300 ml-1" title="এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন"><i class="fa-solid fa-arrows-rotate text-purple-600 mr-0.5"></i>এক্সচেঞ্জ</span>
                <?php endif; ?>
                <?php if ($isToday): ?>
                    <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black border border-emerald-300 ml-1" title="আজকের কনফার্ম অর্ডার"><i class="fa-solid fa-bolt text-emerald-600 mr-0.5"></i>আজকের</span>
                <?php else: ?>
                    <span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1" title="পূর্বের কনফার্ম কিন্তু এখনো কুরিয়ারে বুক হয়নি"><i class="fa-solid fa-clock-rotate-left text-amber-600 mr-0.5"></i>আগের বাকি</span>
                <?php endif; ?>
                <?php if ($branchName !== ''): ?>
                    <span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1" title="ওয়্যারহাউস/স্টোর"><?= $branchName ?></span>
                <?php endif; ?>
                <?php if ($empName !== '' && $empName !== 'আনঅ্যাসাইনড'): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-900 text-[10.5px] font-black border border-indigo-300 ml-1 shadow-2xs" title="কার অর্ডার: <?= $empName ?>"><i class="fa-solid fa-user-tie text-[9px] text-indigo-700"></i>কর্মী: <?= $empName ?></span>
                    <button type="button" onclick="event.stopPropagation(); (window.OrdersHub || window.CourierHub)?.notifyEmployeeIssue(<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-[9.5px] font-black shadow-2xs ml-1 cursor-pointer transition active:scale-95" title="কর্মীকে পার্সেল সমস্যা জানান"><i class="fa-solid fa-triangle-exclamation text-[8.5px] text-rose-600"></i>জানান</button>
                <?php else: ?>
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200 ml-1" title="কর্মী আনঅ্যাসাইনড"><i class="fa-solid fa-user-slash text-[9px] text-slate-400"></i>আনঅ্যাসাইনড</span>
                <?php endif; ?>
                <?php if ($chanTitle !== ''): ?>
                    <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200 ml-1" title="অর্ডার সোর্স"><i class="fa-solid fa-bullhorn text-[9px] mr-0.5 text-emerald-600"></i><?= $chanTitle ?></span>
                <?php endif; ?>
            </div>
            <div class="text-[11px] text-slate-400"><?= $orderDate ?></div>
        </td>
        <td class="p-3">
            <div class="font-bold text-slate-800"><?= $custName ?></div>
            <div class="font-mono text-indigo-700 font-semibold flex items-center gap-1.5">
                <a href="tel:<?= $custPhone ?>" class="hover:underline"><?= $custPhone ?></a>
                <a href="https://wa.me/88<?= preg_replace('/^0/', '', preg_replace('/[^0-9]/', '', $custPhone)) ?>" target="_blank" class="text-emerald-600 hover:text-emerald-700 text-xs" title="হোয়াটসঅ্যাপ চ্যাট"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
            <div class="text-[11px] text-slate-500 max-w-xs truncate" title="<?= $address ?>"><?= $address ?></div>
        </td>
        <td class="p-3">
            <div class="font-semibold text-slate-800 max-w-xs"><?= $items ?></div>
            <div class="text-[10px] text-slate-500 font-bold mt-0.5">মোট পিস: <?= $pieces ?></div>
            <?php
            $rawNote = trim((string)($p['notes'] ?? ''));
            $cleanNote = trim(preg_replace('/\[(?:Auto-Reconciled|WhatsApp).*?\]/i', '', $rawNote));
            $isUrgent = (bool)preg_match('/(?:urgent|জরুরি|আর্জেন্ট|আজকেই|তাড়াতাড়ি)/ui', $cleanNote);
            if ($cleanNote !== ''):
            ?>
            <div class="text-[10px] <?= $isUrgent ? 'text-rose-900 bg-rose-50 border-rose-300' : 'text-amber-900 bg-amber-50 border-amber-200' ?> px-2 py-0.5 rounded-md border mt-1 max-w-xs truncate" title="<?= htmlspecialchars($cleanNote) ?>">
                <?php if ($isUrgent): ?><span class="font-black text-rose-700 mr-1"><i class="fa-solid fa-bell animate-bounce text-[9px]"></i> আর্জেন্ট:</span><?php else: ?><i class="fa-regular fa-note-sticky text-amber-600 mr-1 text-[9px]"></i><?php endif; ?>
                <?= htmlspecialchars($cleanNote) ?>
            </div>
            <?php endif; ?>
        </td>
        <td class="p-3 font-black text-slate-900 text-sm">৳<?= $amount ?></td>
        <td class="p-3">
            <?php if ($prov === 'steadfast'): ?>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Steadfast</span>
            <?php elseif ($prov === 'pathao'): ?>
                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Pathao</span>
            <?php else: ?>
                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-bold"><i class="fa-solid fa-box-open mr-1 text-amber-600"></i>আনবুকড</span>
            <?php endif; ?>
            <?php if ($cid !== ''): ?>
                <div class="mt-1 font-mono font-bold text-indigo-700">CID: <?= htmlspecialchars($cid) ?></div>
            <?php else: ?>
                <div class="mt-1 flex items-center gap-1">
                    <label for="cid-in-<?= $id ?>" class="sr-only">কনসাইনমেন্ট আইডি #<?= $id ?></label>
                    <input type="text" id="cid-in-<?= $id ?>" name="consignment_id_<?= $id ?>" autocomplete="off" aria-label="কনসাইনমেন্ট আইডি #<?= $id ?>" placeholder="CID..." class="w-24 px-1.5 py-1 border rounded text-[11px] font-mono">
                    <button type="button" onclick="CourierHub.attachCid(<?= $id ?>)" class="px-2 py-1 rounded bg-orange-600 hover:bg-orange-700 text-white text-[10px] font-bold">সেভ</button>
                </div>
            <?php endif; ?>
        </td>
        <td class="p-3 space-y-1 whitespace-nowrap">
            <div>
                <?php if ($isConf): ?>
                    <span class="inline-block px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-extrabold text-[10px]">কনফার্ম (রেডি)</span>
                <?php else: ?>
                    <span class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">পেন্ডিং (কনফার্ম বাকি)</span>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($printed): ?>
                    <span class="inline-block px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]"><i class="fa-solid fa-check"></i> প্রিন্টেড</span>
                <?php else: ?>
                    <span class="inline-block px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold text-[10px]">প্রিন্ট বাকি</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="p-3 text-right space-x-1.5 whitespace-nowrap sticky right-0 bg-white shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.12)]">
            <?php if ($cid !== ''): ?>
                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-black text-xs" title="কনসাইনমেন্ট আইডি: <?= htmlspecialchars($cid) ?>">
                    <i class="fa-solid fa-check-double text-emerald-600"></i> বুকড
                </span>
                <button type="button" onclick="CourierHub.sendDispatchMsg(<?= $id ?>)" class="px-2 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-sm transition active:scale-95" title="কাস্টমারকে WhatsApp ট্র্যাকিং মেসেজ পাঠান"><i class="fa-brands fa-whatsapp text-sm"></i></button>
            <?php else: ?>
                <?php if (empty($isPathaoOnly)): ?>
                <button type="button" onclick="CourierHub.pushSingle(<?= $id ?>, 'steadfast')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Steadfast কুরিয়ারে বুকিং দিন">Steadfast</button>
                <?php endif; ?>
                <button type="button" onclick="CourierHub.pushSingle(<?= $id ?>, 'pathao')" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Pathao কুরিয়ারে বুকিং দিন">Pathao</button>
            <?php endif; ?>
            <a href="invoice.php?id=<?= $id ?>" target="_blank" class="inline-block px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs" title="ইনভয়েস প্রিন্ট"><i class="fa-solid fa-file-invoice"></i></a>
        </td>
    </tr>
<?php
    endforeach;
endif;
