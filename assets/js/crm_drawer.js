/**
 * KhajuraBazar CRM Lead 360° Drawer Engine
 * Realtime Activity Timeline, Lifetime Order History & Staff Workload Assignment
 * 
 * Strict Line Limit: < 190 lines (FAANG Modular Rule)
 */

const CrmDrawer = {
    currentLeadId: null,
    currentLeadData: null,
    apiEndpoint: window.CRM_API_ENDPOINT || 'api_crm_pipeline.php',

    async open(leadId) {
        this.currentLeadId = leadId;
        const backdrop = document.getElementById('drawerLeadBackdrop');
        const drawer = document.getElementById('drawerLead360');
        if (!drawer || !backdrop) return;

        backdrop.classList.remove('hidden');
        setTimeout(() => backdrop.classList.remove('opacity-0'), 10);
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');

        try {
            const res = await fetch(`${this.apiEndpoint}?action=get_lead_details&lead_id=${leadId}`);
            const data = await res.json();
            if (data.success) {
                this.currentLeadData = data.data;
                this.render(data.data);
            } else {
                alert(data.message || 'লিড লোড করা যায়নি।');
            }
        } catch (err) {
            console.error('Drawer load error:', err);
        }
    },

    close() {
        const backdrop = document.getElementById('drawerLeadBackdrop');
        const drawer = document.getElementById('drawerLead360');
        if (!drawer || !backdrop) return;

        drawer.classList.add('translate-x-full');
        drawer.classList.remove('translate-x-0');
        backdrop.classList.add('opacity-0');
        setTimeout(() => backdrop.classList.add('hidden'), 300);
        this.currentLeadId = null;
        this.currentLeadData = null;
    },

    render(data) {
        const lead = data.lead;
        const history = data.order_history;
        const activities = data.activities;
        const employees = data.employees;

        document.getElementById('dLeadName').textContent = lead.customer_name || 'নাম নেই';
        document.getElementById('dLeadPhone').textContent = lead.customer_phone || 'নম্বর নেই';
        document.getElementById('dLeadChannel').textContent = lead.channel || 'social';
        document.getElementById('dLeadProduct').textContent = lead.interested_product || 'অনির্দিষ্ট পণ্য';
        document.getElementById('dLeadValue').textContent = '৳' + Number(lead.deal_value || 0).toLocaleString();

        // Stage Badge
        const stageColors = {
            new: 'bg-sky-500 text-white',
            contacted: 'bg-indigo-600 text-white',
            hot_followup: 'bg-amber-500 text-white',
            won: 'bg-emerald-600 text-white',
            lost: 'bg-slate-500 text-white'
        };
        const badge = document.getElementById('dLeadStageBadge');
        badge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase shrink-0 ${stageColors[lead.stage] || 'bg-slate-400 text-white'}`;
        badge.textContent = lead.stage;

        // Call Button
        const cleanPhone = String(lead.customer_phone || '').replace(/\D+/g, '');
        const callBtn = document.getElementById('dLeadCallBtn');
        if (cleanPhone) {
            callBtn.href = `tel:${cleanPhone}`;
            callBtn.classList.remove('hidden');
        } else {
            callBtn.classList.add('hidden');
        }

        // Lifetime Purchase History
        document.getElementById('dHistCount').textContent = history.count;
        document.getElementById('dHistSpent').textContent = '৳' + Number(history.total_spent).toLocaleString();
        const vipBadge = document.getElementById('dVipBadge');
        if (history.count >= 3) {
            vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300';
            vipBadge.textContent = '🌟 VIP কাস্টমার';
        } else if (history.count >= 1) {
            vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800';
            vipBadge.textContent = '🔄 রিপিট বায়ার';
        } else {
            vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700';
            vipBadge.textContent = 'নতুন গ্রাহক';
        }

        const ordersList = document.getElementById('dPastOrdersList');
        if (history.orders.length > 0) {
            ordersList.innerHTML = history.orders.map(o => `
                <div class="flex items-center justify-between p-1.5 bg-white/80 rounded-lg border border-slate-100">
                    <span class="font-bold font-mono text-purple-700">#${o.order_number}</span>
                    <span class="text-[10px] text-slate-500">${o.status}</span>
                    <strong class="font-mono text-slate-800">৳${Number(o.total_amount).toLocaleString()}</strong>
                </div>
            `).join('');
        } else {
            ordersList.innerHTML = `<div class="text-[10px] text-slate-400 text-center py-1">পূর্বে কোনো অর্ডার নেই</div>`;
        }

        // Staff Selection
        const staffSelect = document.getElementById('dStaffSelect');
        staffSelect.innerHTML = `<option value="0">কারো কাছে অ্যাসাইন করা নেই</option>` +
            employees.map(e => `<option value="${e.id}" ${Number(lead.assigned_employee_id) === Number(e.id) ? 'selected' : ''}>${e.name}</option>`).join('');

        // Timeline Feed
        document.getElementById('dActCount').textContent = `${activities.length} এন্ট্রি`;
        const feed = document.getElementById('dTimelineFeed');
        if (activities.length === 0) {
            feed.innerHTML = `<div class="text-slate-400 italic text-[11px]">এখনো কোনো অ্যাক্টিভিটি নেই</div>`;
        } else {
            feed.innerHTML = activities.map(a => {
                const dt = new Date(a.created_at).toLocaleString('bn-BD', { dateStyle: 'short', timeStyle: 'short' });
                return `
                    <div class="relative group">
                        <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-purple-500 ring-4 ring-white"></span>
                        <div class="bg-slate-50 p-2 rounded-xl border border-slate-200/60 space-y-0.5">
                            <div class="flex items-center justify-between text-[10px]">
                                <strong class="text-purple-900">${a.actor_name} (${a.actor_type})</strong>
                                <span class="text-slate-400 font-mono text-[9px]">${dt}</span>
                            </div>
                            <p class="text-slate-700 text-[11px] leading-snug">${this.escape(a.details || a.activity_type)}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }
    },

    openWhatsApp() {
        if (!this.currentLeadData) return;
        const lead = this.currentLeadData.lead;
        if (window.CrmActions) {
            window.CrmActions.openWhatsApp(lead.customer_phone, lead.customer_name, lead.interested_product);
        }
    },

    openConvert() {
        if (!this.currentLeadData) return;
        const lead = this.currentLeadData.lead;
        this.close();
        if (window.CrmActions) {
            window.CrmActions.openConvertModal(lead.id, lead.customer_name, lead.customer_phone, lead.interested_product, lead.deal_value);
        }
    },

    async submitNote() {
        const noteInput = document.getElementById('dNewNote');
        const note = noteInput.value.trim();
        if (!note || !this.currentLeadId) return;

        const btn = document.getElementById('btnSubmitNote');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...';

        const formData = new FormData();
        formData.append('lead_id', this.currentLeadId);
        formData.append('note', note);

        try {
            const res = await fetch(`${this.apiEndpoint}?action=add_lead_note`, { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                noteInput.value = '';
                await this.open(this.currentLeadId);
                if (window.CrmPipeline) window.CrmPipeline.loadPipeline();
            } else {
                alert(data.message || 'নোট সেভ করতে সমস্যা হয়েছে।');
            }
        } catch (e) {
            console.error('Note error:', e);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-plus"></i> <span>নোট সংরক্ষণ করুন</span>';
        }
    },

    async submitAssign() {
        const empId = document.getElementById('dStaffSelect').value;
        if (!this.currentLeadId) return;

        const formData = new FormData();
        formData.append('lead_id', this.currentLeadId);
        formData.append('employee_id', empId);

        try {
            const res = await fetch(`${this.apiEndpoint}?action=assign_lead`, { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                await this.open(this.currentLeadId);
                if (window.CrmPipeline) window.CrmPipeline.loadPipeline();
            } else {
                alert(data.message || 'অ্যাসাইনমেন্ট ব্যর্থ।');
            }
        } catch (e) {
            console.error('Assign error:', e);
        }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
};

window.CrmDrawer = CrmDrawer;
