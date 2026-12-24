/**
 * Omnichannel Inbox Special Card Renderer
 * FAANG Modular Architecture - Safe Buffer 60-90 Lines
 */
var InboxSpecialCard = {
    render(meta, esc) {
        if (!meta) return '';
        const escapeHtml = esc || (s => String(s || ''));

        if (meta.type === 'card') {
            const prodObj = JSON.stringify({ id: meta.product_id || 0, name: meta.product_name, price: meta.price, code: meta.code, image_url: meta.image_url || '' }).replace(/"/g, '&quot;');
            return `
                <div class="mt-2.5 p-3 bg-white rounded-2xl border border-slate-200 shadow-sm max-w-xs text-slate-800">
                    <div class="h-28 bg-slate-100 rounded-xl mb-2 flex items-center justify-center text-slate-400 font-bold text-xs overflow-hidden">
                        ${meta.image_url ? `<img src="${meta.image_url}" class="w-full h-full object-cover" onerror="this.style.display='none';this.parentElement.textContent='👗 '+this.alt;" alt="${escapeHtml(meta.product_name || 'Product Image')}">` : `👗 ${escapeHtml(meta.product_name || 'Product Image')}`}
                    </div>
                    <h4 class="font-bold text-slate-900 text-xs">${escapeHtml(meta.product_name)}</h4>
                    <p class="text-xs font-black text-rose-600 mt-0.5">৳${meta.price} <span class="text-[10px] text-slate-400 font-normal">কোড: ${meta.code}</span></p>
                    <div class="flex gap-1.5 mt-2.5">
                        <button type="button" onclick="InboxCheckout.openCheckout(${prodObj})" class="flex-1 py-1.5 bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-[11px] font-black rounded-xl hover:from-emerald-700 hover:to-teal-700 transition shadow-xs flex items-center justify-center gap-1"><i class="fa-solid fa-cart-shopping"></i> <span>এটি নিতে চাই</span></button>
                        <button type="button" onclick="InboxDesk.sendQuick('${meta.product_name}-এর বিস্তারিত বিবরণ ও সাইজ চার্ট দিন')" class="px-2.5 py-1.5 bg-slate-100 text-slate-700 text-[11px] font-bold rounded-xl hover:bg-slate-200 transition">বিস্তারিত</button>
                    </div>
                </div>`;
        }
        if (meta.type === 'receipt') {
            return `
                <div class="mt-2.5 p-3.5 bg-slate-900 text-white rounded-2xl border border-slate-800 shadow-md max-w-xs text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800 mb-2">
                        <span class="font-bold text-amber-400 flex items-center gap-1.5"><i class="fa-solid fa-receipt"></i> <span>অর্ডার #${meta.order_number || meta.order_id}</span></span>
                        <span class="px-2 py-0.5 bg-emerald-500/20 text-emerald-400 text-[10px] rounded-full font-bold">Confirmed</span>
                    </div>
                    <div class="space-y-1 mb-2.5 text-[11px] text-slate-300">
                        <p class="truncate"><strong class="text-white">${escapeHtml(meta.product_name || 'পণ্য')}</strong> ${meta.size ? `<span class="text-amber-300 font-mono">(${meta.size})</span>` : ''} x ${meta.quantity || 1}</p>
                        <p class="text-slate-400 text-[10px] truncate">🚚 ${escapeHtml(meta.address || 'ঠিকানা')}</p>
                        <p class="text-xs pt-1 flex items-center justify-between font-bold"><span>মোট টাকা (COD):</span><span class="text-emerald-400 text-sm font-black">৳${meta.total}</span></p>
                    </div>
                    <div class="pt-2 border-t border-slate-800">
                        <div class="flex items-center justify-between text-[9px] text-slate-400 mb-1"><span class="text-emerald-400 font-bold">✓ কনফার্ম</span><span>প্যাকিং</span><span>কুরিয়ার</span><span>ডেলিভারি</span></div>
                        <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden"><div class="bg-emerald-500 h-full w-1/4 rounded-full"></div></div>
                        <div class="mt-2 text-right"><a href="../track.php?order=${meta.order_number || meta.order_id}" target="_blank" class="text-[10px] text-amber-400 hover:text-amber-300 font-bold inline-flex items-center gap-1"><span>লাইভ ট্র্যাকিং দেখুন</span> <i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>
                    </div>
                </div>`;
        }
        if (Array.isArray(meta.attachments) && meta.attachments.length > 0) {
            return meta.attachments.map(att => {
                const url = escapeHtml(att?.payload?.url || att?.url || '');
                if (!url) return '';
                if (att.type === 'image') {
                    return `<a href="${url}" target="_blank" class="block mt-1.5"><img src="${url}" alt="Attachment" loading="lazy" class="max-w-[230px] max-h-56 rounded-xl border border-slate-200 object-cover"></a>`;
                }
                if (att.type === 'audio') {
                    return `<div class="mt-1.5"><audio controls preload="none" style="min-width: 220px; width: 230px; max-width: 100%; height: 36px;"><source src="${url}"></audio></div>`;
                }
                if (att.type === 'video') {
                    return `<div class="mt-1.5"><video controls preload="none" class="max-w-[230px] rounded-xl"><source src="${url}"></video></div>`;
                }
                return `<a href="${url}" target="_blank" class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold hover:bg-slate-200"><i class="fa-solid fa-paperclip"></i> ফাইল দেখুন</a>`;
            }).join('');
        }

        if (meta.type === 'audio') {
            const audioTag = meta.audio_url ? `<audio controls preload="none" class="w-full h-8 mt-1.5"><source src="${escapeHtml(meta.audio_url)}"></audio>` : '';
            return `
                <div class="mt-2 p-2.5 bg-rose-50/90 rounded-2xl border border-rose-100 max-w-xs text-xs text-rose-950 flex items-center gap-2.5 shadow-xs">
                    <div class="w-8 h-8 rounded-full bg-rose-500 text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-microphone text-xs"></i></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between text-[10px] text-rose-600 font-bold mb-0.5"><span>ভয়েস নোট</span><span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 font-mono">বাংলা AI</span></div>
                        ${meta.transcription ? `<p class="text-[11px] text-slate-700 italic font-medium">"${escapeHtml(meta.transcription)}"</p>` : ''}
                        ${audioTag}
                    </div>
                </div>`;
        }
        if (meta.type === 'image') {
            const imgTag = meta.image_url ? `<a href="${escapeHtml(meta.image_url)}" target="_blank" class="block mb-1.5"><img src="${escapeHtml(meta.image_url)}" alt="Customer Photo" loading="lazy" class="max-w-full max-h-48 rounded-xl border border-sky-200 object-cover"></a>` : '';
            return `
                <div class="mt-2 p-2.5 bg-sky-50/90 rounded-2xl border border-sky-100 max-w-xs text-xs text-sky-950 shadow-xs">
                    ${imgTag}
                    <div class="flex items-center justify-between text-[10px] text-sky-700 font-bold mb-1"><span class="flex items-center gap-1"><i class="fa-solid fa-camera"></i> এআই ভিশন ডিটেকশন</span><span class="px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">${meta.confidence || 95}% ম্যাচ</span></div>
                    <p class="text-[11px] text-slate-700 font-medium">🎯 শনাক্ত: ${escapeHtml(meta.features || 'ক্যাটালগ পণ্য')}</p>
                </div>`;
        }
        return '';
    }
};
window.InboxSpecialCard = InboxSpecialCard;
