/**
 * KhajuraBazar Omnichannel Social Inbox - UI Renderer Component
 * Lightweight UI templates for Triage List, Message Stream & Customer 360 Dossier
 * FAANG Modular Architecture: Strictly < 240 lines (Rule 3 compliant)
 */
const InboxUI = {
    escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m]);
    },
    formatTime(str) {
        if (!str) return '';
        const d = new Date(str);
        return isNaN(d) ? str : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    },

    renderEmptyList() {
        return `
            <div class="py-12 px-4 text-center text-slate-400 text-xs">
                <i class="fa-solid fa-inbox text-3xl mb-2 text-slate-300"></i>
                <p class="font-bold">কোনো চ্যাট পাওয়া যায়নি</p>
                <p class="text-[11px] text-slate-400 mt-1">সব কাস্টমার হ্যান্ডল করা হয়েছে (Inbox Zero)!</p>
                <button type="button" onclick="InboxDesk.seedDemo()" class="mt-3 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold rounded-xl text-xs transition">+ ডেমো চ্যাট লোড করুন</button>
            </div>`;
    },

    renderConversations(list, activeConvId) {
        if (!list || list.length === 0) return this.renderEmptyList();
        const channelIcons = {
            messenger: '<i class="fa-brands fa-facebook-messenger text-blue-500"></i>', instagram: '<i class="fa-brands fa-instagram text-pink-500"></i>',
            whatsapp: '<i class="fa-brands fa-whatsapp text-emerald-500"></i>', website: '<i class="fa-solid fa-globe text-indigo-500"></i>',
            comment: '<i class="fa-solid fa-comments text-amber-500"></i>'
        };

        return list.map(c => {
            const isActive = activeConvId == c.id, isUnread = parseInt(c.unread_count) > 0;
            const chIcon = channelIcons[c.channel] || channelIcons.messenger;
            const aiBadge = c.ai_mode === 'ai_active' 
                ? '<span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">🤖 AI</span>'
                : '<span class="px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700 font-bold">👤 Human</span>';

            return `
                <div onclick="InboxDesk.selectConversation(${c.id})" class="p-3.5 border-b border-slate-100 cursor-pointer transition ${isActive ? 'bg-amber-50/70 border-l-4 border-l-amber-500' : 'hover:bg-slate-50'}">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <div class="flex items-center gap-2">${chIcon}<strong class="text-xs font-bold text-slate-900 ${isUnread ? 'font-black' : ''}">${this.escapeHtml(c.customer_name)}</strong></div>
                        <span class="text-[10px] text-slate-400">${this.formatTime(c.last_message_at)}</span>
                    </div>
                    <p class="text-xs text-slate-600 line-clamp-1 mb-1.5 ${isUnread ? 'font-bold text-slate-900' : ''}">${this.escapeHtml(c.last_message_text || 'মেসেজ নেই')}</p>
                    <div class="flex items-center justify-between gap-1 text-[10px]">
                        <div class="flex items-center gap-1.5">${aiBadge}${c.assigned_agent_name ? `<span class="text-slate-400">∙ ${this.escapeHtml(c.assigned_agent_name)}</span>` : ''}</div>
                        ${isUnread ? `<span class="w-4 h-4 rounded-full bg-rose-500 text-white flex items-center justify-center font-bold text-[9px]">${c.unread_count}</span>` : ''}
                    </div>
                </div>`;
        }).join('');
    },

    renderHeader(conv) {
        return `
            <div class="flex items-center justify-between w-full">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-xs uppercase shadow-xs">${(conv.customer_name || 'C').substring(0, 2)}</div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-slate-900 text-sm">${this.escapeHtml(conv.customer_name || 'Customer')}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${conv.ai_mode === 'ai_active' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                                ${conv.ai_mode === 'ai_active' ? '🤖 AI উত্তর দিচ্ছে' : '👤 হিউম্যান টেকওভার'}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400">${conv.customer_phone || 'নম্বর নেই'} • চ্যানেল: ${conv.channel || 'Messenger'}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="InboxDesk.setStatus('done')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition active:scale-95 flex items-center gap-1.5"><i class="fa-solid fa-check"></i> <span>Done</span></button>
                    <button type="button" onclick="InboxDesk.openSnoozeModal()" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5"><i class="fa-solid fa-clock"></i> <span>Later...</span></button>
                    <button type="button" onclick="InboxDesk.toggleAiMode('${conv.ai_mode === 'ai_active' ? 'human_takeover' : 'ai_active'}')" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-solid ${conv.ai_mode === 'ai_active' ? 'fa-pause' : 'fa-play'}"></i> <span>${conv.ai_mode === 'ai_active' ? 'Take Over' : 'Back to AI'}</span>
                    </button>
                </div>
            </div>`;
    },

    renderSpecialCard(meta) {
        if (!meta) return '';
        if (meta.type === 'card') {
            const prodObj = JSON.stringify({ id: meta.product_id || 0, name: meta.product_name, price: meta.price, code: meta.code, image_url: meta.image_url || '' }).replace(/"/g, '&quot;');
            return `
                <div class="mt-2.5 p-3 bg-white rounded-2xl border border-slate-200 shadow-sm max-w-xs text-slate-800">
                    <div class="h-28 bg-slate-100 rounded-xl mb-2 flex items-center justify-center text-slate-400 font-bold text-xs overflow-hidden">
                        ${meta.image_url ? `<img src="${meta.image_url}" class="w-full h-full object-cover" onerror="this.style.display='none';this.parentElement.textContent='👗 '+this.alt;" alt="${this.escapeHtml(meta.product_name || 'Product Image')}">` : `👗 ${this.escapeHtml(meta.product_name || 'Product Image')}`}
                    </div>
                    <h4 class="font-bold text-slate-900 text-xs">${this.escapeHtml(meta.product_name)}</h4>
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
                        <p class="truncate"><strong class="text-white">${this.escapeHtml(meta.product_name || 'পণ্য')}</strong> ${meta.size ? `<span class="text-amber-300 font-mono">(${meta.size})</span>` : ''} x ${meta.quantity || 1}</p>
                        <p class="text-slate-400 text-[10px] truncate">🚚 ${this.escapeHtml(meta.address || 'ঠিকানা')}</p>
                        <p class="text-xs pt-1 flex items-center justify-between font-bold"><span>মোট টাকা (COD):</span><span class="text-emerald-400 text-sm font-black">৳${meta.total}</span></p>
                    </div>
                    <div class="pt-2 border-t border-slate-800">
                        <div class="flex items-center justify-between text-[9px] text-slate-400 mb-1"><span class="text-emerald-400 font-bold">✓ কনফার্ম</span><span>প্যাকিং</span><span>কুরিয়ার</span><span>ডেলিভারি</span></div>
                        <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden"><div class="bg-emerald-500 h-full w-1/4 rounded-full"></div></div>
                        <div class="mt-2 text-right"><a href="../track.php?order=${meta.order_number || meta.order_id}" target="_blank" class="text-[10px] text-amber-400 hover:text-amber-300 font-bold inline-flex items-center gap-1"><span>লাইভ ট্র্যাকিং দেখুন</span> <i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>
                    </div>
                </div>`;
        }
        if (meta.type === 'audio') {
            return `
                <div class="mt-2 p-2.5 bg-rose-50/90 rounded-2xl border border-rose-100 max-w-xs text-xs text-rose-950 flex items-center gap-2.5 shadow-xs">
                    <div class="w-8 h-8 rounded-full bg-rose-500 text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-microphone text-xs"></i></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between text-[10px] text-rose-600 font-bold mb-0.5"><span>ভয়েস নোট (০:১২)</span><span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 font-mono">বাংলা AI</span></div>
                        <p class="text-[11px] text-slate-700 italic font-medium">"${this.escapeHtml(meta.transcription || '')}"</p>
                    </div>
                </div>`;
        }
        if (meta.type === 'image') {
            return `
                <div class="mt-2 p-2.5 bg-sky-50/90 rounded-2xl border border-sky-100 max-w-xs text-xs text-sky-950 shadow-xs">
                    <div class="flex items-center justify-between text-[10px] text-sky-700 font-bold mb-1"><span class="flex items-center gap-1"><i class="fa-solid fa-camera"></i> এআই ভিশন ডিটেকশন</span><span class="px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">${meta.confidence || 95}% ম্যাচ</span></div>
                    <p class="text-[11px] text-slate-700 font-medium">🎯 শনাক্ত: ${this.escapeHtml(meta.features || 'ক্যাটালগ পণ্য')}</p>
                </div>`;
        }
        return '';
    },

    renderMessages(messages) {
        return messages.map(m => {
            const isCust = m.sender_type === 'customer', isAi = m.sender_type === 'ai';
            let meta = null;
            try { meta = m.metadata_json ? JSON.parse(m.metadata_json) : null; } catch(e){}

            return `
                <div class="flex ${isCust ? 'justify-start' : 'justify-end'} mb-3">
                    <div class="max-w-[78%]">
                        <div class="text-[10px] mb-0.5 ${isCust ? 'text-slate-400' : 'text-right text-slate-400'}">${this.escapeHtml(m.sender_name || (isCust ? 'কাস্টমার' : (isAi ? 'AiPraktor' : 'মডারেটর')))} • ${this.formatTime(m.created_at)}</div>
                        <div class="px-4 py-2.5 rounded-2xl text-xs leading-relaxed shadow-xs ${
                            isCust ? 'bg-white text-slate-800 border border-slate-200 rounded-bl-xs' : 
                            (isAi ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-br-xs' : 'bg-amber-600 text-white rounded-br-xs')
                        }">
                            ${this.escapeHtml(m.message_text)}
                            ${this.renderSpecialCard(meta)}
                        </div>
                    </div>
                </div>`;
        }).join('');
    },

    renderDossier(dossier) {
        const conv = dossier.conversation || {}, orders = dossier.orders || [];
        return `
            <div class="space-y-4">
                <div class="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">কুরিয়ার ট্রাস্ট রেডার</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-black ${dossier.trust_score >= 80 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${dossier.trust_score}% ট্রাস্ট</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="p-2 bg-slate-50 rounded-xl"><span class="block text-[10px] text-slate-400">মোট অর্ডার</span><strong class="font-bold text-slate-800">${dossier.total_orders}</strong></div>
                        <div class="p-2 bg-emerald-50 rounded-xl"><span class="block text-[10px] text-emerald-600">ডেলিভার্ড</span><strong class="font-bold text-emerald-700">${dossier.delivered_count}</strong></div>
                        <div class="p-2 bg-rose-50 rounded-xl"><span class="block text-[10px] text-rose-500">রিটার্ন</span><strong class="font-bold text-rose-600">${dossier.returned_count}</strong></div>
                    </div>
                </div>
                <div class="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <h4 class="text-[11px] font-bold text-slate-500 uppercase mb-2">টিম নোট (Team Note)</h4>
                    <textarea id="dossierTeamNote" onblur="InboxDesk.saveNote(this.value)" rows="3" placeholder="কাস্টমার সম্পর্কে কোনো বিশেষ নির্দেশনা লিখুন..." class="w-full text-xs p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">${this.escapeHtml(conv.team_note || '')}</textarea>
                </div>
                <div class="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500 uppercase flex items-center gap-1"><i class="fa-solid fa-square-kanban text-purple-600"></i> সিআরএম লিড পাইপলাইন</span>
                        <a href="crm_pipeline.php" target="_blank" class="text-[10px] text-purple-600 font-bold hover:underline">বোর্ড দেখুন ↗</a>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="InboxDesk.pushToCrm('hot_followup')" class="flex-1 py-1.5 px-2 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-xl font-bold text-[10px] border border-amber-200 transition text-center active:scale-95">🔥 হট লিডে পুশ</button>
                        <button type="button" onclick="InboxDesk.pushToCrm('new')" class="flex-1 py-1.5 px-2 bg-purple-50 hover:bg-purple-100 text-purple-800 rounded-xl font-bold text-[10px] border border-purple-200 transition text-center active:scale-95">📥 লিড তালিকায় যোগ</button>
                    </div>
                </div>
                <div class="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-[11px] font-bold text-slate-500 uppercase">সাম্প্রতিক অর্ডার (${orders.length})</h4>
                        <a href="orders.php" class="text-[11px] text-amber-600 font-bold hover:underline">সব দেখুন ↗</a>
                    </div>
                    ${orders.length === 0 ? '<p class="text-xs text-slate-400">কোনো পূর্ববর্তী অর্ডার নেই।</p>' : orders.map(o => `
                        <div class="p-2 bg-slate-50 rounded-xl text-xs mb-1.5 flex items-center justify-between">
                            <div><strong class="text-slate-900 block">#${o.order_number || o.id}</strong><span class="text-[10px] text-slate-400">${this.formatTime(o.created_at)}</span></div>
                            <div class="text-right"><span class="font-black text-slate-800 block">৳${o.total_amount}</span><span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">${o.status}</span></div>
                        </div>
                    `).join('')}
                </div>
            </div>`;
    }
};
