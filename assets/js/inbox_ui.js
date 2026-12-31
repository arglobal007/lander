/**
 * KhajuraBazar Omnichannel Social Inbox - UI Renderer Component
 * Lightweight UI templates for Triage List, Message Stream & Customer 360 Dossier
 * FAANG Modular Architecture: Strictly < 240 lines (Rule 3 compliant)
 */
var InboxUI = {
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
            const needsReply = c.last_sender_type === 'customer';
            const isReplied = c.last_sender_type === 'agent' || c.last_sender_type === 'ai';
            const chIcon = channelIcons[c.channel] || channelIcons.messenger;
            const aiBadge = c.ai_mode === 'ai_active' 
                ? '<span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">🤖 AI</span>'
                : '<span class="px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700 font-bold">👤 Human</span>';
            const replyBadge = needsReply
                ? '<span class="px-1.5 py-0.5 rounded-full text-[9.5px] bg-rose-100 text-rose-700 font-black whitespace-nowrap">⏳ রিপ্লাই বাকি</span>'
                : (isReplied ? '<span class="px-1.5 py-0.5 rounded-full text-[9.5px] bg-emerald-50 text-emerald-700 font-bold whitespace-nowrap">✓ রিপ্লাই হয়েছে</span>' : '');

            return `
                <div onclick="InboxDesk.selectConversation(${c.id})" class="p-3.5 border-b border-slate-100 cursor-pointer transition ${isActive ? 'bg-amber-50/70 border-l-4 border-l-amber-500' : (needsReply ? 'bg-rose-50/25 border-l-2 border-l-rose-400 hover:bg-rose-50/40' : 'hover:bg-slate-50')}">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <div class="flex items-center gap-2 min-w-0">${chIcon}<strong class="text-xs truncate text-slate-900 ${isUnread || needsReply ? 'font-black' : 'font-bold'}">${this.escapeHtml(c.customer_name)}</strong></div>
                        <span class="text-[10px] shrink-0 ${needsReply ? 'text-rose-600 font-bold' : 'text-slate-400'}">${this.formatTime(c.last_message_at)}</span>
                    </div>
                    <p class="text-xs text-slate-600 line-clamp-1 mb-1.5 ${isUnread || needsReply ? 'font-bold text-slate-900' : ''}">${this.escapeHtml(c.last_message_text || 'মেসেজ নেই')}</p>
                    <div class="flex items-center justify-between gap-1 text-[10px]">
                        <div class="flex items-center gap-1.5 flex-wrap">${aiBadge}${replyBadge}${c.assigned_agent_name ? `<span class="text-slate-400">∙ ${this.escapeHtml(c.assigned_agent_name)}</span>` : ''}</div>
                        ${isUnread ? `<span class="w-4 h-4 rounded-full bg-rose-500 text-white flex items-center justify-center font-bold text-[9px] shrink-0">${c.unread_count}</span>` : ''}
                    </div>
                </div>`;
        }).join('');
    },

    renderHeader(conv) {
        return `
            <div class="flex flex-wrap items-center justify-between gap-2 w-full min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" onclick="InboxDesk.setMobileView('list')" class="lg:hidden w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center shrink-0 cursor-pointer" title="চ্যাট লিস্টে ফিরুন" aria-label="চ্যাট লিস্টে ফিরুন">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                    </button>
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-xs uppercase shadow-xs shrink-0">${(conv.customer_name || 'C').substring(0, 2)}</div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h3 class="font-bold text-slate-900 text-xs sm:text-sm truncate max-w-[140px] sm:max-w-none">${this.escapeHtml(conv.customer_name || 'Customer')}</h3>
                            <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${conv.ai_mode === 'ai_active' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                                ${conv.ai_mode === 'ai_active' ? '🤖 AI' : '👤 Human'}
                            </span>
                        </div>
                        <p class="text-[10.5px] sm:text-[11px] text-slate-400 truncate">${conv.customer_phone || 'নম্বর নেই'} • ${conv.channel || 'Messenger'}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <button type="button" onclick="InboxDesk.setStatus('done')" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition active:scale-95 flex items-center gap-1"><i class="fa-solid fa-check"></i> <span>Done</span></button>
                    <button type="button" onclick="InboxDesk.openSnoozeModal()" class="px-2.5 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1"><i class="fa-solid fa-clock"></i> <span>Later...</span></button>
                    <button type="button" onclick="InboxDesk.toggleAiMode('${conv.ai_mode === 'ai_active' ? 'human_takeover' : 'ai_active'}')" class="px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid ${conv.ai_mode === 'ai_active' ? 'fa-pause' : 'fa-play'}"></i> <span>${conv.ai_mode === 'ai_active' ? 'Take Over' : 'Back to AI'}</span>
                    </button>
                </div>
            </div>`;
    },

    renderSpecialCard(meta) {
        if (window.InboxSpecialCard) {
            return InboxSpecialCard.render(meta, this.escapeHtml);
        }
        return '';
    },

    renderMessages(messages) {
        return messages.map(m => {
            const isCust = m.sender_type === 'customer', isAi = m.sender_type === 'ai';
            let meta = null;
            try { meta = m.metadata_json ? JSON.parse(m.metadata_json) : null; } catch(e){}
            const hasMedia = meta && ((Array.isArray(meta.attachments) && meta.attachments.length > 0) || meta.image_url || meta.audio_url);
            const rawText = (m.message_text || '').trim();
            const showText = !(hasMedia && (rawText === '' || rawText === '[মিডিয়া অ্যাটাচমেন্ট]' || rawText === '[মিডিয়া অ্যাটাচমেন্ট]'));

            return `
                <div class="flex ${isCust ? 'justify-start' : 'justify-end'} mb-3">
                    <div class="max-w-[82%] sm:max-w-[78%]">
                        <div class="text-[10px] mb-0.5 ${isCust ? 'text-slate-400' : 'text-right text-slate-400'}">${this.escapeHtml(m.sender_name || (isCust ? 'কাস্টমার' : (isAi ? 'AiPraktor' : 'মডারেটর')))} • ${this.formatTime(m.created_at)}</div>
                        <div class="px-3.5 sm:px-4 py-2.5 rounded-2xl text-xs leading-relaxed shadow-xs whitespace-pre-wrap break-words ${
                            isCust ? 'bg-white text-slate-800 border border-slate-200 rounded-bl-xs' : 
                            (isAi ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-br-xs' : 'bg-amber-600 text-white rounded-br-xs')
                        }">${showText ? this.escapeHtml(m.message_text) : ''}${this.renderSpecialCard(meta)}</div>
                    </div>
                </div>`;
        }).join('');
    },

    renderDossier(dossier) {
        const conv = dossier.conversation || {}, orders = dossier.orders || [];
        const hasTrust = dossier.trust_score !== null && dossier.trust_score !== undefined && (conv.customer_phone || dossier.total_orders > 0);
        const trustClass = !hasTrust ? 'bg-slate-100 text-slate-600' : (dossier.trust_score >= 80 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800');
        const trustText = !hasTrust ? (conv.customer_phone ? 'নতুন কাস্টমার' : 'নম্বর নেই') : `${dossier.trust_score}% ট্রাস্ট`;
        return `
            <div class="space-y-4">
                <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wide">কুরিয়ার ট্রাস্ট রেডার</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black shrink-0 whitespace-nowrap ${trustClass}">${trustText}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1 text-center text-xs">
                        <div class="p-1.5 bg-slate-50 rounded-xl"><span class="block text-[9px] text-slate-400 leading-tight whitespace-nowrap">মোট অর্ডার</span><strong class="font-bold text-slate-800">${dossier.total_orders}</strong></div>
                        <div class="p-1.5 bg-emerald-50 rounded-xl"><span class="block text-[9px] text-emerald-600 leading-tight whitespace-nowrap">ডেলিভার্ড</span><strong class="font-bold text-emerald-700">${dossier.delivered_count}</strong></div>
                        <div class="p-1.5 bg-rose-50 rounded-xl"><span class="block text-[9px] text-rose-500 leading-tight whitespace-nowrap">রিটার্ন</span><strong class="font-bold text-rose-600">${dossier.returned_count}</strong></div>
                    </div>
                </div>
                <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <h4 class="text-[10.5px] font-bold text-slate-500 uppercase">টিম নোট (Team Note)</h4>
                        <div class="flex items-center gap-1.5">
                            <span id="teamNoteSavedBadge" class="hidden text-[10px] font-bold text-emerald-600">✓ সেভ হয়েছে</span>
                            <button type="button" onclick="InboxDesk.saveNote(document.getElementById('dossierTeamNote')?.value || '')" class="px-2 py-0.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-[10px] font-bold cursor-pointer">সেভ</button>
                        </div>
                    </div>
                    <textarea id="dossierTeamNote" onblur="InboxDesk.saveNote(this.value)" rows="3" placeholder="কাস্টমার সম্পর্কে কোনো বিশেষ নির্দেশনা লিখুন..." class="w-full text-xs p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">${this.escapeHtml(conv.team_note || '')}</textarea>
                </div>
                <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-xs space-y-2">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10.5px] font-bold text-slate-500 uppercase flex items-center gap-1 min-w-0 truncate"><i class="fa-solid fa-square-kanban text-purple-600 shrink-0"></i> সিআরএম লিড পাইপলাইন</span>
                        <a href="crm_pipeline.php" target="_blank" class="text-[10px] text-purple-600 font-bold hover:underline shrink-0 whitespace-nowrap">বোর্ড দেখুন ↗</a>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="InboxDesk.pushToCrm('hot_followup')" class="flex-1 min-w-[95px] py-1.5 px-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-xl font-bold text-[10px] border border-amber-200 transition text-center active:scale-95 whitespace-nowrap">🔥 হট লিডে পুশ</button>
                        <button type="button" onclick="InboxDesk.pushToCrm('new')" class="flex-1 min-w-[105px] py-1.5 px-1.5 bg-purple-50 hover:bg-purple-100 text-purple-800 rounded-xl font-bold text-[10px] border border-purple-200 transition text-center active:scale-95 whitespace-nowrap">📥 লিড তালিকায় যোগ</button>
                    </div>
                </div>
                <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between gap-1 mb-2">
                        <h4 class="text-[10.5px] font-bold text-slate-500 uppercase">সাম্প্রতিক অর্ডার (${orders.length})</h4>
                        <a href="orders.php" class="text-[10.5px] text-amber-600 font-bold hover:underline shrink-0 whitespace-nowrap">সব দেখুন ↗</a>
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