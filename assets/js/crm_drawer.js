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
        window.CrmDrawerRenderer?.render(data, s => this.escape(s));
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
