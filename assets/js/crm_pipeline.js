/**
 * KhajuraBazar Visual Kanban CRM Pipeline Engine
 * AiPraktor-Grade 5-Stage Drag & Drop Lead Board & Drop-off Retargeting Desk
 * Strict Line Limit: < 230 lines (FAANG Modular Rule)
 */

var CrmPipeline = {
    currentFilter: 'all',
    searchQuery: '',
    cachedColumns: null,
    draggedLeadId: null,
    draggedSourceStage: null,
    apiEndpoint: window.CRM_API_ENDPOINT || 'api_crm_pipeline.php',
    stages: ['new', 'contacted', 'hot_followup', 'won', 'lost'],

    init() {
        this.setupDropzones();
        this.loadPipeline();
    },

    setupDropzones() {
        const dropStyle = ['bg-purple-50/60', 'ring-2', 'ring-purple-400', 'rounded-xl'];
        document.querySelectorAll('.kanban-dropzone').forEach(zone => {
            zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add(...dropStyle); });
            zone.addEventListener('dragleave', () => zone.classList.remove(...dropStyle));
            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove(...dropStyle);
                const target = zone.dataset.stage;
                if (this.draggedLeadId && target && target !== this.draggedSourceStage) {
                    this.updateStage(this.draggedLeadId, target);
                }
            });
        });
    },

    async loadPipeline() {
        try {
            const res = await fetch(`${this.apiEndpoint}?action=get_pipeline&filter=${this.currentFilter}`);
            const data = await res.json();
            if (data.success) {
                this.cachedColumns = data.data.columns;
                this.renderSummary(data.data.summary);
                this.renderColumns(this.cachedColumns);
            }
        } catch (err) {
            console.error('CRM load error:', err);
        }
    },

    renderSummary(summary) {
        if (!summary) return;
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setVal('kpiTotalLeads', summary.total_leads || 0);
        setVal('kpiPipelineValue', '৳' + Number(summary.total_pipeline_value || 0).toLocaleString('en-BD'));
        setVal('kpiToChase', summary.to_chase_count || 0);
        setVal('kpiCallbacks', summary.upcoming_callbacks || 0);
        setVal('badgeChaseCount', summary.to_chase_count || 0);

        if (summary.upcoming_callbacks > 0 && window.CrmActions?.playAlarmChime) window.CrmActions.playAlarmChime();

        const banner = document.getElementById('crmOverdueBanner');
        if (banner) {
            banner.classList.toggle('hidden', !(summary.upcoming_callbacks > 0));
            const txt = document.getElementById('crmOverdueText');
            if (txt && summary.upcoming_callbacks > 0) txt.textContent = `⏰ আপনার ${summary.upcoming_callbacks}টি শিডিউল্ড কলব্যাক অপেক্ষমাণ রয়েছে!`;
        }
    },

    setSearch(q) {
        this.searchQuery = String(q || '').trim().toLowerCase();
        if (this.cachedColumns) this.renderColumns(this.cachedColumns);
    },

    renderColumns(columns) {
        const q = this.searchQuery;
        this.stages.forEach(stage => {
            const colData = columns[stage] || { leads: [], count: 0 };
            const leads = q
                ? colData.leads.filter(l =>
                    String(l.customer_name || '').toLowerCase().includes(q) ||
                    String(l.customer_phone || '').toLowerCase().includes(q) ||
                    String(l.interested_product || '').toLowerCase().includes(q) ||
                    String(l.notes || '').toLowerCase().includes(q)
                )
                : colData.leads;
            const countEl = document.getElementById(`colCount_${stage}`);
            if (countEl) countEl.textContent = leads.length;
            const container = document.getElementById(`col_${stage}`);
            if (!container) return;
            if (!leads.length) {
                container.innerHTML = '<div class="p-6 text-center text-slate-400 text-xs italic">কোনো লিড নেই</div>';
                return;
            }
            container.innerHTML = leads.map(lead => this.createLeadCardHtml(lead, stage)).join('');
            this.attachCardDragEvents(container);
        });
    },

    recalcConvertTotal() {
        if (window.CrmActions?.recalcConvertTotal) window.CrmActions.recalcConvertTotal();
    },

    onSelectProduct(el) {
        if (window.CrmActions?.onSelectProduct) window.CrmActions.onSelectProduct(el);
    },

    submitConvertToOrder() {
        if (window.CrmActions?.submitConvertToOrder) window.CrmActions.submitConvertToOrder();
    },

    createLeadCardHtml(lead, currentStage) {
        const channelIcons = {
            messenger: '<i class="fa-brands fa-facebook-messenger text-blue-500"></i>',
            whatsapp: '<i class="fa-brands fa-whatsapp text-emerald-500"></i>',
            instagram: '<i class="fa-brands fa-instagram text-pink-500"></i>',
            comment: '<i class="fa-solid fa-comments text-amber-500"></i>',
            website: '<i class="fa-solid fa-globe text-indigo-500"></i>'
        };
        const icon = channelIcons[lead.channel] || '<i class="fa-solid fa-user text-slate-400"></i>';

        const badges = [
            Number(lead.to_chase) === 1 ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 border border-rose-200 flex items-center gap-1"><i class="fa-solid fa-fire text-rose-500 animate-pulse"></i> To Chase</span>' : '',
            lead.callback_scheduled_at ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200 flex items-center gap-1"><i class="fa-solid fa-clock"></i> ${new Date(lead.callback_scheduled_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>` : '',
            lead.order_number ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1"><i class="fa-solid fa-check"></i> #${this.escape(lead.order_number)}</span>` : ''
        ].filter(Boolean).join('');

        const stageIdx = this.stages.indexOf(currentStage);
        const prevStage = stageIdx > 0 ? this.stages[stageIdx - 1] : null;
        const nextStage = stageIdx < this.stages.length - 1 ? this.stages[stageIdx + 1] : null;

        const cleanPhone = String(lead.customer_phone || '').replace(/\D+/g, '');
        const pName = this.escape(lead.interested_product || 'অনির্দিষ্ট পণ্য');
        const cName = this.escape(lead.customer_name);

        return `
            <div class="lead-card bg-white rounded-2xl p-3 border border-slate-200 shadow-xs hover:shadow-md transition cursor-pointer space-y-2 hover:border-purple-300"
                 onclick="if (!event.target.closest('button, a')) CrmDrawer.open(${lead.id})"
                 draggable="true" data-lead-id="${lead.id}" data-stage="${currentStage}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-xs shrink-0 shadow-2xs">${icon}</span>
                        <div class="min-w-0">
                            <strong class="text-xs text-slate-900 block leading-tight truncate">${cName}</strong>
                            ${cleanPhone ? `<span class="text-[10px] text-slate-400 font-mono">${cleanPhone}</span>` : ''}
                        </div>
                    </div>
                    <span class="text-[11px] font-black px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-mono shrink-0">৳${Number(lead.deal_value).toLocaleString()}</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium line-clamp-1"><i class="fa-solid fa-tag text-purple-400 text-[10px]"></i> ${pName}</div>
                ${badges ? `<div class="flex flex-wrap gap-1 items-center pt-0.5">${badges}</div>` : ''}
                ${lead.notes ? `<div class="text-[10px] text-slate-500 bg-slate-50 p-2 rounded-xl border border-slate-100 line-clamp-2">${this.escape(lead.notes)}</div>` : ''}
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-1 text-[11px]">
                    <div class="flex items-center gap-1 min-w-0">
                        ${cleanPhone ? `
                            <a href="tel:${cleanPhone}" title="সরাসরি কল করুন" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition active:scale-95 shrink-0"><i class="fa-solid fa-phone text-[10px]"></i></a>
                            <button type="button" onclick="CrmActions.openWhatsApp('${cleanPhone}', '${cName}', '${pName}')" title="১-ট্যাপ হোয়াটসঅ্যাপ অফার" class="w-6 h-6 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 flex items-center justify-center transition active:scale-95 shrink-0"><i class="fa-brands fa-whatsapp text-xs"></i></button>
                        ` : ''}
                        <button type="button" onclick="CrmActions.openConvertModal(${lead.id}, '${cName}', '${cleanPhone}', '${pName}', ${lead.deal_value})" title="১-ক্লিক অর্ডারে রূপান্তর" class="px-1.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[10px] flex items-center gap-1 shadow-xs transition active:scale-95 shrink-0"><i class="fa-solid fa-cart-shopping text-[9px]"></i> <span>অর্ডার</span></button>
                    </div>
                    <div class="flex items-center gap-0.5 shrink-0">
                        <button type="button" onclick="CrmActions.openCallbackModal(${lead.id}, '${cName}')" title="কলব্যাক অ্যালার্ম" class="w-6 h-6 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-700 flex items-center justify-center transition"><i class="fa-solid fa-clock text-[10px]"></i></button>
                        ${prevStage ? `<button type="button" onclick="CrmPipeline.updateStage(${lead.id}, '${prevStage}')" title="পূর্ববর্তী স্টেজ" class="w-5 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[9px] flex items-center justify-center">◀</button>` : ''}
                        ${nextStage ? `<button type="button" onclick="CrmPipeline.updateStage(${lead.id}, '${nextStage}')" title="পরবর্তী স্টেজ" class="w-5 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[9px] flex items-center justify-center">▶</button>` : ''}
                    </div>
                </div>
            </div>`;
    },

    attachCardDragEvents(container) {
        container.querySelectorAll('.lead-card').forEach(card => {
            card.addEventListener('dragstart', (e) => {
                this.draggedLeadId = card.dataset.leadId;
                this.draggedSourceStage = card.dataset.stage;
                card.classList.add('opacity-40');
                e.dataTransfer.setData('text/plain', card.dataset.leadId);
            });
            card.addEventListener('dragend', () => {
                card.classList.remove('opacity-40');
                this.draggedLeadId = null;
                this.draggedSourceStage = null;
            });
        });
    },

    async updateStage(leadId, newStage) {
        try {
            const formData = new FormData();
            formData.append('lead_id', leadId);
            formData.append('stage', newStage);
            const res = await fetch(`${this.apiEndpoint}?action=update_stage`, { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                this.loadPipeline();
            } else {
                alert(data.message || 'স্টেজ আপডেট ব্যর্থ হয়েছে।');
            }
        } catch (err) {
            console.error('Update stage error:', err);
        }
    },

    setFilter(filter) {
        this.currentFilter = filter;
        document.querySelectorAll('#btnFilterAll, #btnFilterChase, #btnFilterCallbacks').forEach(btn => {
            btn.className = 'px-3 py-1.5 rounded-xl text-xs font-black bg-slate-100 text-slate-700 hover:bg-slate-200 transition';
        });
        const activeBtn = filter === 'all' ? document.getElementById('btnFilterAll') :
                         (filter === 'to_chase' ? document.getElementById('btnFilterChase') : document.getElementById('btnFilterCallbacks'));
        if (activeBtn) activeBtn.className = 'px-3 py-1.5 rounded-xl text-xs font-black bg-purple-600 text-white transition';
        this.loadPipeline();
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
};

window.CrmPipeline = CrmPipeline;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => CrmPipeline.init());
} else {
    CrmPipeline.init();
}
