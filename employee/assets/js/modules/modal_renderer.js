/**
 * Modal Renderer Module - FAANG Grade Interactive Order Visualizer
 * Strict File Size Policy (<200 lines)
 */

function renderModalBody(o, container) {
    const tr = o.trust || { total: 0, delivered: 0, cancelled: 0, rate: 'New', badge: 'new', guide: '' };
    const phone = (o.customer_phone || '').replace(/\D+/g, '');
    const store = (tr.breakdown && tr.breakdown.store) ? tr.breakdown.store : (tr.store || null);
    const courier = (tr.breakdown && tr.breakdown.courier) ? tr.breakdown.courier : (tr.courier || null);
    const hasCourierParcels = (courier && courier.total > 0) || (tr.total > 0 && (tr.delivered > 0 || tr.cancelled > 0));
    const isNew = (tr.badge === 'new' || tr.badge === 'unknown' || tr.rate === '0%' || tr.rate === 'New');

    const trustBadgeColors = {
        vip: 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800',
        trusted: 'bg-blue-50 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border-blue-300 dark:border-blue-800',
        warning: 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-300 dark:border-amber-800',
        danger: 'bg-rose-50 dark:bg-rose-900/40 text-rose-800 dark:text-rose-400 border-rose-300 dark:border-rose-800',
        new: 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'
    };
    const badgeColor = (isNew && tr.badge !== 'trusted' && tr.badge !== 'vip') ? trustBadgeColors.new : (trustBadgeColors[tr.badge] || trustBadgeColors.trusted);
    const badgeLabel = (isNew && tr.badge !== 'trusted' && tr.badge !== 'vip') ? 'NEW CUSTOMER' : `${tr.badge.toUpperCase()}${tr.rate && tr.rate !== 'New' && tr.rate !== '0%' ? ` (${tr.rate})` : ''}`;

    let storeHistoryHtml = '';
    if (store && store.total > 1) {
        storeHistoryHtml = `
        <!-- Store Purchase History Box -->
        <div class="rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50/80 to-indigo-50/60 p-3.5 shadow-xs">
            <div class="flex justify-between items-center mb-2">
                <span class="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-store text-blue-600"></i> আমাদের শপ অর্ডার রেকর্ড
                </span>
                <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-blue-600 text-white shadow-xs">
                    মোট ${store.total}টি অর্ডার
                </span>
            </div>
            <div class="grid grid-cols-4 gap-2 text-center text-xs">
                <div class="bg-white rounded-lg p-1.5 border border-blue-100 shadow-xs">
                    <span class="text-[10px] text-gray-500 block">মোট অর্ডার</span>
                    <strong class="text-sm font-bold text-gray-900">${store.total} টি</strong>
                </div>
                <div class="bg-white rounded-lg p-1.5 border border-blue-100 shadow-xs">
                    <span class="text-[10px] text-blue-600 block">চলমান/রানিং</span>
                    <strong class="text-sm font-bold text-blue-700">${store.active || 0} টি</strong>
                </div>
                <div class="bg-white rounded-lg p-1.5 border border-blue-100 shadow-xs">
                    <span class="text-[10px] text-emerald-600 block">সফল ডেলিভারি</span>
                    <strong class="text-sm font-bold text-emerald-700">${store.delivered || 0} টি</strong>
                </div>
                <div class="bg-white rounded-lg p-1.5 border border-blue-100 shadow-xs">
                    <span class="text-[10px] text-rose-600 block">বাতিল/রিটার্ন</span>
                    <strong class="text-sm font-bold text-rose-700">${store.cancelled || 0} টি</strong>
                </div>
            </div>
            ${store.spent ? `<div class="mt-2 text-[11px] font-semibold text-blue-900 text-right">মোট অর্ডারের মূল্য: ৳${Number(store.spent).toLocaleString()}</div>` : ''}
        </div>`;
    }

    const empIssuePayload = JSON.stringify({
        order_id: o.id,
        order_number: o.order_number || '',
        employee_id: o.assigned_employee_id || 0,
        employee_name: o.assigned_employee_name || 'আনঅ্যাসাইন্ড কর্মী',
        employee_phone: o.assigned_employee_phone || '',
        branch_label: o.branch_label || 'মেইন ব্রাঞ্চ',
        customer_name: o.customer_name || '',
        customer_phone: o.customer_phone || '',
        address: o.clean_shipping_address || o.shipping_address || '',
        product_summary: o.product_summary || '',
        consignment_id: o.consignment_id || '',
        courier_provider: o.courier_provider || '',
        total_amount: o.total_amount || 0
    }).replace(/'/g, '&#39;');

    container.innerHTML = `
        <!-- Assigned Employee & Branch Attribution Card -->
        <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/70 dark:bg-indigo-950/40 p-3 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-indigo-700 dark:text-indigo-300 uppercase">অ্যাসাইন্ড কর্মী ও ব্রাঞ্চ</p>
                <div class="flex items-center gap-2 flex-wrap mt-0.5">
                    <span class="text-xs font-black text-emerald-700 dark:text-emerald-300"><i class="fas fa-user-check mr-1"></i>${o.assigned_employee_name || 'আনঅ্যাসাইন্ড'}</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white dark:bg-slate-800 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800"><i class="fas fa-building mr-1"></i>${o.branch_label || 'মেইন ব্রাঞ্চ'}</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick='copyParcelIssueAlert(${empIssuePayload}, this)' class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-100 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-bold cursor-pointer"><i class="far fa-copy mr-1"></i>অ্যালার্ট কপি</button>
                <button type="button" onclick='openParcelIssueModal(${empIssuePayload})' class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-black shadow-xs cursor-pointer"><i class="fas fa-paper-plane mr-1"></i>টাস্ক/WA</button>
            </div>
        </div>
        ${storeHistoryHtml}

        <!-- Trust Radar Box -->
        <div class="rounded-xl border p-3.5 ${badgeColor}">
            <div class="flex justify-between items-center mb-2">
                <span class="text-xs font-bold uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved"></i> সারা বাংলাদেশ কুরিয়ার ট্রাস্ট রেটিং
                </span>
                <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-white shadow-xs border">
                    ${badgeLabel}
                </span>
            </div>
            ${hasCourierParcels ? `
            <div class="grid grid-cols-3 gap-2 text-center text-xs mb-2">
                <div class="bg-white rounded-lg p-1.5 border">
                    <span class="text-[10px] text-gray-500 block">মোট কুরিয়ার পার্সেল</span>
                    <strong class="text-sm font-bold text-gray-900">${courier ? courier.total : tr.total} টি</strong>
                </div>
                <div class="bg-white rounded-lg p-1.5 border">
                    <span class="text-[10px] text-emerald-600 block">সফল ডেলিভারি</span>
                    <strong class="text-sm font-bold text-emerald-700">${tr.delivered} টি</strong>
                </div>
                <div class="bg-white rounded-lg p-1.5 border">
                    <span class="text-[10px] text-rose-600 block">ক্যানসেল / রিটার্ন</span>
                    <strong class="text-sm font-bold text-rose-700">${tr.cancelled} টি</strong>
                </div>
            </div>` : `
            <div class="bg-white/80 rounded-lg p-2.5 text-xs text-slate-700 text-center border mb-2 font-medium">
                ${isNew ? '⚪ নতুন কাস্টমার: কোনো কুরিয়ার ব্যাড রেকর্ড বা ফ্রড হিস্ট্রি নেই।' : '⚪ সারা বাংলাদেশ কুরিয়ার রেকর্ড ক্লিন: কোনো ব্যাড রেকর্ড বা পার্সেল বাতিলে রেকর্ড নেই।'}
            </div>`}
            ${tr.guide ? `<div class="bg-white/95 rounded-lg p-2.5 text-xs text-gray-800 border border-current/20 leading-relaxed font-medium"><strong>এমপ্লয়ি গাইড:</strong> ${tr.guide}</div>` : ''}
            <div class="mt-2 text-right">
                <button onclick="refreshTrust(${o.id}, '${o.customer_phone}')" class="text-[11px] underline text-gray-600 hover:text-black">
                    <i class="fa-solid fa-sync text-[10px]"></i> রি-চেক কুরিয়ার ডেটা
                </button>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="bg-gray-50 rounded-xl p-3.5 border border-gray-200/70 text-xs space-y-2">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-gray-500 text-[10px] uppercase font-semibold">কাস্টমার নাম</p>
                    <p class="font-bold text-gray-900 text-sm">${o.customer_name}</p>
                </div>
                <div class="flex gap-2">
                    <a href="tel:${phone}" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold flex items-center gap-1 shadow-sm hover:bg-emerald-700 transition">
                        <i class="fas fa-phone-alt"></i> কল দিন
                    </a>
                    <button type="button" onclick='openWhatsAppModal(${JSON.stringify({
                        customer_name: o.customer_name,
                        customer_phone: o.customer_phone,
                        order_number: o.order_number,
                        total_amount: o.total_amount,
                        product_summary: (o.items && o.items.length) ? o.items.map(it => it.name).join(", ") : "১টি পণ্য"
                    })})' class="px-2.5 py-1 rounded-lg bg-green-600 text-white font-semibold flex items-center gap-1 shadow-sm hover:bg-green-700 transition" title="WhatsApp বার্তা ও টেম্পলেট">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </button>
                </div>
            </div>
            <div>
                <p class="text-gray-500 text-[10px] uppercase font-semibold">ডেলিভারি ঠিকানা</p>
                <p class="font-medium text-gray-800 leading-relaxed whitespace-pre-line">${o.clean_shipping_address || o.shipping_address || '-'}</p>
                ${o.delivery_label ? `<span class="inline-block mt-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">${o.delivery_label}</span>` : ''}
            </div>
            ${o.customer_note ? `
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-2.5 text-amber-900 flex items-start gap-1.5">
                <i class="fas fa-comment-dots text-amber-600 mt-0.5"></i>
                <div>
                    <strong class="text-[11px] block">গ্রাহকের বিশেষ নোট:</strong>
                    <span>${o.customer_note}</span>
                </div>
            </div>` : ''}
        </div>

        <!-- Items Table with Variants -->
        <div class="border rounded-xl overflow-hidden text-xs">
            <div class="bg-gray-50 px-3 py-2 font-bold text-gray-700 border-b">অর্ডারকৃত পণ্য ও কালার/সাইজ</div>
            <div class="divide-y divide-gray-100 max-h-48 overflow-y-auto">
                ${(o.items && o.items.length) ? o.items.map(it => `
                    <div class="px-3 py-2.5 flex justify-between items-center">
                        <div>
                            <strong class="text-gray-900">${it.name}</strong>
                            <span class="text-gray-500 font-semibold ml-1">× ${it.quantity}</span>
                            <div class="flex flex-wrap gap-1 mt-1">
                                ${it.color ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300"><i class="fas fa-palette mr-1 text-[9px]"></i> কালার: ${it.color}</span>` : ''}
                                ${it.size ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-300"><i class="fas fa-ruler mr-1 text-[9px]"></i> সাইজ: ${it.size}</span>` : ''}
                            </div>
                        </div>
                        <span class="font-bold text-gray-900">৳${Number(it.total || (it.price * it.quantity)).toLocaleString()}</span>
                    </div>`).join('') : '<div class="p-3 text-gray-400 text-center">কোনো আইটেম নেই</div>'}
            </div>
            <div class="bg-gray-50/70 p-3 border-t flex justify-between items-center">
                <span class="font-bold text-gray-800">সর্বমোট প্রদেয় বিল:</span>
                <span class="text-base font-extrabold text-orange-600">৳${Number(o.total_amount).toLocaleString()}</span>
            </div>
        </div>
    `;

    if (window.kbI18n) window.kbI18n.apply();
}

function printOrderSlip() {
    if (!window.currentOrder) return;
    const o = window.currentOrder;
    const win = window.open('', '_blank', 'width=700,height=800');
    win.document.write(`
        <html><head><title>Invoice #${o.order_number}</title><style>
        body{font-family:sans-serif;padding:24px;color:#111;font-size:13px}
        .header{display:flex;justify-content:space-between;border-bottom:2px solid #000;padding-bottom:12px;margin-bottom:16px}
        table{width:100%;border-collapse:collapse;margin:16px 0}
        th,td{border:1px solid #ccc;padding:8px;text-align:left}
        th{background:#f4f4f4}
        .total{font-size:16px;font-weight:bold;text-align:right;margin-top:12px}
        </style></head><body>
        <div class="header"><div><h2>khajurabazar.store</h2><p>অর্ডার চালান / প্যাকিং স্লিপ</p></div><div><h3>#${o.order_number}</h3><p>${o.order_date}</p></div></div>
        <p><strong>গ্রাহকের নাম:</strong> ${o.customer_name}</p>
        <p><strong>মোবাইল:</strong> ${o.customer_phone}</p>
        <p><strong>ডেলিভারি ঠিকানা:</strong> ${o.clean_shipping_address || o.shipping_address}</p>
        ${o.customer_note ? `<p><strong>নোট:</strong> ${o.customer_note}</p>` : ''}
        <table><thead><tr><th>পণ্য ও ভেরিয়েন্ট</th><th>পরিমাণ</th><th>মূল্য</th></tr></thead><tbody>
        ${(o.items || []).map(i => {
            const variantTxt = [i.color ? 'কালার: ' + i.color : '', i.size ? 'সাইজ: ' + i.size : ''].filter(Boolean).join(', ');
            const fullTitle = variantTxt ? `${i.name} (${variantTxt})` : i.name;
            return `<tr><td>${fullTitle}</td><td>${i.quantity}</td><td>৳${Number(i.total || (i.price * i.quantity)).toLocaleString()}</td></tr>`;
        }).join('')}
        </tbody></table>
        <div class="total">মোট প্রদেয়: ৳${Number(o.total_amount).toLocaleString()} (ক্যাশ অন ডেলিভারি)</div>
        </body></html>
    `);
    win.document.close();
    win.print();
}

// Global window exports
window.renderModalBody = renderModalBody;
window.printOrderSlip = printOrderSlip;
