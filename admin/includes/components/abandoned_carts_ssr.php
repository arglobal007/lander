<?php
declare(strict_types=1);

/**
 * abandoned_carts_ssr.php - Zero-Wait Server-Side Renderer for Admin Cart Recovery
 * Renders Employee Chips, Desktop Rows & Mobile Cards directly in HTML (0ms initial paint).
 * Strictly Rule 3 Compliant (< 150 lines).
 */

function abandoned_ssr_esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function abandoned_ssr_status_class(string $s): string
{
    return match ($s) {
        'abandoned' => 'bg-amber-50 text-amber-800 border-amber-200',
        'contacted' => 'bg-blue-50 text-blue-800 border-blue-200',
        'recovered' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'dismissed' => 'bg-slate-100 text-slate-600 border-slate-200',
        default     => 'bg-slate-50 text-slate-700 border-slate-200',
    };
}

function abandoned_ssr_emp_chips(array $empStats): string
{
    if (empty($empStats)) {
        return '<span class="text-slate-400">কোনো সক্রিয় কর্মী পাওয়া যায়নি</span>';
    }
    $out = '';
    foreach ($empStats as $e) {
        $eid = (int)($e['employee_id'] ?? 0);
        $name = abandoned_ssr_esc((string)($e['employee_name'] ?? ''));
        $br = abandoned_ssr_esc((string)($e['branch_label'] ?? ''));
        $p = (int)($e['pending_tasks'] ?? 0);
        $c = (int)($e['contacted_tasks'] ?? 0);
        $r = (int)($e['recovered_by_emp'] ?? 0);
        $out .= "<button type=\"button\" onclick=\"AbandonedCartsManager.setAssignFilter('emp:{$eid}')\" class=\"shrink-0 px-3 py-1.5 rounded-xl border text-left transition cursor-pointer flex items-center gap-2 bg-slate-50 hover:bg-amber-50 text-slate-700 border-slate-200\">"
            . "<div><div class=\"font-extrabold text-[11px] leading-tight\">{$name}</div>"
            . ($br !== '' ? "<div class=\"text-[9.5px] text-slate-400\">{$br}</div>" : '')
            . "</div><div class=\"flex items-center gap-1 text-[10px] font-black\">"
            . "<span class=\"px-1.5 py-0.5 rounded bg-amber-100 text-amber-800\">{$p}</span>"
            . "<span class=\"px-1.5 py-0.5 rounded bg-blue-100 text-blue-800\">{$c}</span>"
            . "<span class=\"px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800\">{$r}✓</span>"
            . "</div></button>";
    }
    return $out;
}

function abandoned_ssr_assign_badge(array $c): string
{
    $emp = trim((string)($c['assigned_employee_name'] ?? ''));
    if ($emp === '') {
        return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold">আন-অ্যাসাইন্ড</span>';
    }
    $br = trim((string)($c['branch_label'] ?? ''));
    $note = trim((string)($c['task_note'] ?? ''));
    $h = '<div class="space-y-0.5"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10.5px] font-extrabold"><i class="fa-solid fa-user-check text-[9px]"></i> ' . abandoned_ssr_esc($emp) . '</span>';
    if ($br !== '') $h .= '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9.5px] font-bold ml-1">' . abandoned_ssr_esc($br) . '</span>';
    if ($note !== '') $h .= '<p class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200/80 rounded px-1.5 py-0.5 line-clamp-1"><i class="fa-solid fa-thumbtack text-[8px] mr-1"></i>' . abandoned_ssr_esc($note) . '</p>';
    return $h . '</div>';
}

function abandoned_ssr_table_rows(array $carts): string
{
    if (empty($carts)) {
        return '<tr><td colspan="8" class="p-8 text-center text-slate-400 text-xs">কোনো ড্রপ-অফ লিড পাওয়া যায়নি।</td></tr>';
    }
    $html = '';
    foreach ($carts as $c) {
        $id = (int)$c['id'];
        $name = trim((string)($c['customer_name'] ?? '')) ?: 'গ্রাহক';
        $initial = strtoupper(mb_substr($name, 0, 1));
        $phone = (string)($c['customer_phone'] ?? '');
        $clean = preg_replace('/\D+/', '', $phone);
        $rawPhone = str_starts_with($clean, '88') ? substr($clean, 2) : $clean;
        $prod = trim((string)($c['product_name'] ?? '')) ?: 'পণ্য';
        $addr = trim((string)($c['customer_address'] ?? '')) ?: 'ঠিকানা দেওয়া হয়নি';
        $st = (string)($c['recovery_status'] ?? 'abandoned');
        $selCls = abandoned_ssr_status_class($st);
        $waUrl = abandoned_ssr_esc((string)($c['wa_url'] ?? '#'));
        $jsonAttr = abandoned_ssr_esc(json_encode($c, JSON_UNESCAPED_UNICODE) ?: '{}');
        $actHtml = ($st === 'recovered')
            ? '<span class="px-2 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px] inline-flex items-center gap-1 shrink-0"><i class="fa-solid fa-check"></i> <span>#' . (int)($c['order_id'] ?? 0) . '</span></span>'
            : '<button onclick="AbandonedCartsManager.convertToOrder(' . $id . ')" class="px-2.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-xs shadow-xs transition active:scale-95 flex items-center gap-1 shrink-0" title="১-ক্লিকে নিশ্চিত অর্ডার"><i class="fa-solid fa-cart-plus"></i></button>';

        $html .= '<tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs">'
            . '<td class="px-2 py-2 text-center"><input type="checkbox" onchange="AbandonedCartsManager.toggleSelect(' . $id . ', this.checked)" class="cart-row-chk rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer"></td>'
            . '<td class="px-2 py-2"><div class="flex items-center gap-1.5"><div class="w-7 h-7 rounded-full bg-amber-100 text-amber-700 font-black flex items-center justify-center text-[11px] shrink-0">' . abandoned_ssr_esc($initial) . '</div><div class="min-w-0"><div class="font-bold text-slate-900 truncate" style="max-width:98px;">' . abandoned_ssr_esc($name) . '</div><div class="text-[10.5px] text-slate-500 font-mono">' . abandoned_ssr_esc($phone) . '</div></div></div></td>'
            . '<td class="px-2 py-2" style="max-width:130px;"><div class="font-bold text-slate-800 line-clamp-1">' . abandoned_ssr_esc($prod) . '</div><div class="text-[10px] text-slate-400 line-clamp-1">' . abandoned_ssr_esc($addr) . '</div></td>'
            . '<td class="px-2 py-2" style="max-width:130px;">' . abandoned_ssr_assign_badge($c) . '</td>'
            . '<td class="px-2 py-2 text-right font-mono font-black text-amber-600 text-xs whitespace-nowrap">৳' . number_format((float)($c['cart_total'] ?? 0)) . '</td>'
            . '<td class="px-2 py-2 text-slate-500 font-mono text-[10.5px] whitespace-nowrap">' . abandoned_ssr_esc((string)($c['time_ago'] ?? '')) . '</td>'
            . '<td class="px-2 py-2 text-center whitespace-nowrap"><select onchange="AbandonedCartsManager.handleStatusChange(' . $id . ', this.value)" style="min-width:94px;" class="px-1.5 py-1 rounded-xl text-[10px] font-bold border whitespace-nowrap focus:outline-none ' . $selCls . '">'
            . '<option value="abandoned"' . ($st === 'abandoned' ? ' selected' : '') . '>⏳ ড্রপ-অফ</option>'
            . '<option value="contacted"' . ($st === 'contacted' ? ' selected' : '') . '>💬 যোগাযোগ</option>'
            . '<option value="recovered"' . ($st === 'recovered' ? ' selected' : '') . '>✓ রিকভার্ড</option>'
            . '<option value="dismissed"' . ($st === 'dismissed' ? ' selected' : '') . '>✕ বাতিল</option>'
            . '</select></td>'
            . '<td class="px-2 py-2 text-right whitespace-nowrap"><div class="flex items-center justify-end gap-1">' . $actHtml
            . '<a href="' . $waUrl . '" target="_blank" onclick="AbandonedCartsManager.onWhatsAppClick(' . $id . ')" class="px-2 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>'
            . '<button onclick="AbandonedCartsManager.showPitchModal(' . $jsonAttr . ')" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="মেসেজ প্রিভিউ"><i class="fa-solid fa-eye"></i></button>'
            . '<a href="tel:' . abandoned_ssr_esc($rawPhone) . '" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-blue-600 transition" title="কল করুন"><i class="fa-solid fa-phone"></i></a>'
            . '</div></td></tr>';
    }
    return $html;
}

function abandoned_ssr_mobile_cards(array $carts): string
{
    if (empty($carts)) {
        return '<div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center text-slate-400 text-xs">কোনো ড্রপ-অফ লিড পাওয়া যায়নি।</div>';
    }
    $html = '';
    foreach ($carts as $c) {
        $id = (int)$c['id'];
        $name = trim((string)($c['customer_name'] ?? '')) ?: 'গ্রাহক';
        $phone = (string)($c['customer_phone'] ?? '');
        $clean = preg_replace('/\D+/', '', $phone);
        $rawPhone = str_starts_with($clean, '88') ? substr($clean, 2) : $clean;
        $prod = trim((string)($c['product_name'] ?? '')) ?: 'পণ্য';
        $addr = trim((string)($c['customer_address'] ?? '')) ?: 'ঠিকানা দেওয়া হয়নি';
        $st = (string)($c['recovery_status'] ?? 'abandoned');
        $waUrl = abandoned_ssr_esc((string)($c['wa_url'] ?? '#'));
        $jsonAttr = abandoned_ssr_esc(json_encode($c, JSON_UNESCAPED_UNICODE) ?: '{}');
        $html .= '<div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2.5">'
            . '<div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2"><div class="flex items-center gap-2 min-w-0">'
            . '<input type="checkbox" onchange="AbandonedCartsManager.toggleSelect(' . $id . ', this.checked)" class="w-4 h-4 rounded border-slate-300 text-orange-600 shrink-0 cursor-pointer">'
            . '<div class="min-w-0"><h4 class="font-extrabold text-xs text-slate-900 truncate">' . abandoned_ssr_esc($name) . '</h4><span class="text-[10px] text-slate-400 font-mono">' . abandoned_ssr_esc((string)($c['time_ago'] ?? '')) . '</span></div></div>'
            . '<span class="font-black text-sm text-amber-600 font-mono shrink-0">৳' . number_format((float)($c['cart_total'] ?? 0)) . '</span></div>'
            . '<div>' . abandoned_ssr_assign_badge($c) . '</div>'
            . '<div class="bg-slate-50/80 rounded-xl p-2.5 border border-slate-100 flex items-center justify-between gap-2"><div class="min-w-0 flex-1">'
            . '<p class="font-bold text-xs text-slate-800 truncate">' . abandoned_ssr_esc($prod) . '</p>'
            . '<p class="text-[10px] text-slate-400 truncate mt-0.5">' . abandoned_ssr_esc($addr) . '</p>'
            . '<span class="font-mono text-xs font-black text-slate-900 mt-1 block">' . abandoned_ssr_esc($phone) . '</span></div>'
            . '<div class="flex items-center gap-1.5 shrink-0"><a href="tel:' . abandoned_ssr_esc($rawPhone) . '" class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-xs"><i class="fa-solid fa-phone"></i></a>'
            . '<button onclick="AbandonedCartsManager.showPitchModal(' . $jsonAttr . ')" class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-xs cursor-pointer"><i class="fa-solid fa-eye"></i></button></div></div>'
            . '<div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">'
            . '<button onclick="AbandonedCartsManager.convertToOrder(' . $id . ')" class="min-h-[36px] px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-black text-xs rounded-xl flex items-center gap-1 shrink-0 cursor-pointer"><i class="fa-solid fa-cart-plus"></i> অর্ডারে নিন</button>'
            . '<a href="' . $waUrl . '" target="_blank" onclick="AbandonedCartsManager.onWhatsAppClick(' . $id . ')" class="min-h-[36px] flex-1 py-1.5 px-2.5 bg-emerald-600 text-white font-black text-xs rounded-xl flex items-center justify-center gap-1"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>'
            . '</div></div>';
    }
    return $html;
}
