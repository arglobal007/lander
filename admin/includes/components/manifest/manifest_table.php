<?php
declare(strict_types=1);

/**
 * Enterprise Manifest Parcel Table Component Partial
 * @var array $orders
 */
?>
<!-- Detailed Parcel Table for Packer -->
<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse print-table">
        <thead>
            <tr class="bg-slate-900 text-white text-xs uppercase font-extrabold">
                <th class="p-2.5 text-center w-10">ক্র.</th>
                <th class="p-2.5 w-32">কনসাইনমেন্ট নং (CID)</th>
                <th class="p-2.5">গ্রাহক ও এলাকা</th>
                <th class="p-2.5">পণ্য ও সাইজ (Packer Focus)</th>
                <th class="p-2.5">প্যাকিং নোট</th>
                <th class="p-2.5 text-right w-24">নিট COD</th>
                <th class="p-2.5 text-center w-14">চেক</th>
            </tr>
        </thead>
        <tbody class="text-xs divide-y divide-slate-200">
            <?php 
            $sl = 1;
            foreach ($orders as $ord): 
                $cid = htmlspecialchars((string)($ord['consignment_id'] ?: 'N/A'));
                $ordNum = htmlspecialchars((string)($ord['order_number'] ?? ''));
                $name = htmlspecialchars((string)($ord['customer_name'] ?? ''));
                $phone = htmlspecialchars((string)($ord['customer_phone'] ?? ''));
                $addr = htmlspecialchars((string)($ord['shipping_address'] ?? ''));
                $items = htmlspecialchars((string)($ord['items_summary'] ?: 'Diaper Package'));
                $note = trim((string)($ord['notes'] ?? ''));
                $cod = number_format((float)($ord['total_amount'] ?? 0), 0);
                $empId = (int)($ord['assigned_employee_id'] ?? 0);
                $empBadge = $empId === 21 ? 'যশোর (হুরায়রা)' : ($empId === 19 ? 'ঢাকা (রানা)' : 'ঢাকা (মারুফ)');
            ?>
            <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                <td class="p-2.5 text-center font-bold text-slate-600"><?= $sl++ ?></td>
                <td class="p-2.5">
                    <span class="font-mono font-black text-slate-900 block text-[11px]"><?= $cid ?></span>
                    <span class="text-[10px] font-mono text-slate-500">#<?= $ordNum ?></span>
                    <span class="inline-block text-[9px] font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-700"><?= $empBadge ?></span>
                </td>
                <td class="p-2.5">
                    <div class="font-extrabold text-slate-900"><?= $name ?></div>
                    <div class="font-mono font-bold text-slate-700"><?= $phone ?></div>
                    <div class="text-[10px] text-slate-500 line-clamp-1"><?= $addr ?></div>
                </td>
                <td class="p-2.5">
                    <div class="font-black text-slate-900 text-sm leading-snug"><?= $items ?></div>
                </td>
                <td class="p-2.5">
                    <?php if ($note !== ''): ?>
                        <div class="bg-amber-50 border border-amber-300 rounded px-2 py-1 text-rose-800 font-extrabold text-[11px] leading-snug">
                            <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-1"></i><?= $note ?>
                        </div>
                    <?php else: ?>
                        <span class="text-slate-400 italic">কোনো বিশেষ নোট নেই</span>
                    <?php endif; ?>
                </td>
                <td class="p-2.5 text-right font-mono font-black text-emerald-800 text-sm">৳<?= $cod ?></td>
                <td class="p-2.5 text-center">
                    <div class="w-5 h-5 mx-auto border-2 border-slate-400 rounded"></div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
