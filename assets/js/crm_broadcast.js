/**
 * KhajuraBazar CRM Flash Broadcast & Retargeting Client Engine
 * Strict Line Limit: Rule 3 Compliant (< 215 lines safe buffer)
 * 
 * @version 3.362.0
 */

window.CrmBroadcast = {
    apiEndpoint: window.CRM_BROADCAST_ENDPOINT || (window.location.pathname.includes('/employee/') ? '../admin/api_crm_broadcast.php' : 'api_crm_broadcast.php'),
    queue: [],
    currentIndex: 0,
    sampleLead: null,
    campaignName: 'ফ্ল্যাশ অফার ক্যাম্পেইন',
    dispatchedLeadIds: [],

    $: id => document.getElementById(id),

    getFilterData() {
        return {
            stage: this.$('bFilterStage')?.value || 'all',
            channel: this.$('bFilterChannel')?.value || 'all',
            min_deal_value: this.$('bFilterMinValue')?.value || 0,
            only_to_chase: this.$('bFilterOnlyChase')?.checked ? 1 : 0,
            template: this.$('bMessageTemplate')?.value || ''
        };
    },

    openModal() {
        const modal = this.$('crmBroadcastModal'), backdrop = this.$('crmBroadcastBackdrop');
        if (!modal || !backdrop) return;
        backdrop.classList.remove('hidden'); modal.classList.remove('hidden');
        setTimeout(() => { backdrop.classList.remove('opacity-0'); modal.classList.remove('opacity-0'); }, 10);
        this.refreshAudienceCount();
        this.updateLivePreview();
    },

    closeModal() {
        const modal = this.$('crmBroadcastModal'), backdrop = this.$('crmBroadcastBackdrop');
        if (!modal || !backdrop) return;
        backdrop.classList.add('opacity-0'); modal.classList.add('opacity-0');
        setTimeout(() => { backdrop.classList.add('hidden'); modal.classList.add('hidden'); }, 300);
    },

    async refreshAudienceCount() {
        const f = this.getFilterData(), pill = this.$('bAudiencePill');
        try {
            const url = `${this.apiEndpoint}?action=get_audience_count&stage=${f.stage}&channel=${f.channel}&min_deal_value=${f.min_deal_value}&only_to_chase=${f.only_to_chase}`;
            const res = await fetch(url);
            const data = await res.json();
            if (data.success && pill) {
                this.sampleLead = data.sample;
                pill.textContent = `🎯 টার্গেট অডিয়েন্স: ${data.count} জন (৳${Number(data.total_potential_value).toLocaleString('en-BD')})`;
                this.updateLivePreview();
            }
        } catch (err) { console.error('Audience count error:', err); }
    },

    insertTag(tag) {
        const textarea = this.$('bMessageTemplate');
        if (!textarea) return;
        const s = textarea.selectionStart, e = textarea.selectionEnd, txt = textarea.value;
        textarea.value = txt.substring(0, s) + tag + txt.substring(e);
        textarea.selectionStart = textarea.selectionEnd = s + tag.length;
        textarea.focus();
        this.updateLivePreview();
    },

    async updateLivePreview() {
        const previewEl = this.$('bLivePreview');
        if (!previewEl) return;
        const template = this.$('bMessageTemplate')?.value || '';
        const sample = this.sampleLead || { customer_name: 'সাদিয়া সুলতানা', customer_phone: '01712345678', interested_product: 'Blue Colour Pellow', deal_value: 890 };
        const custName = sample.customer_name || 'গ্রাহক', product = sample.interested_product || 'বিশেষ পণ্য';
        const dealVal = sample.deal_value ? '৳' + Number(sample.deal_value).toLocaleString('en-BD') : 'বিশেষ ছাড়';

        previewEl.textContent = template
            .replace(/{{customer_name}}|{{নাম}}|{{name}}/g, custName)
            .replace(/{{product}}|{{পণ্য}}/g, product)
            .replace(/{{deal_value}}|{{দাম}}|{{price}}/g, dealVal)
            .replace(/{{shop_name}}|{{শপ}}/g, (window.CRM_SHOP_NAME || 'Misty Rani Shop'))
            .replace(/{{phone}}/g, sample.customer_phone || '');
    },

    async startRunner() {
        const f = this.getFilterData(), btn = this.$('btnStartRunner');
        if (btn) btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('action', 'get_dispatch_queue');
            Object.entries(f).forEach(([k, v]) => fd.append(k, v));

            const res = await fetch(this.apiEndpoint, { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success || !data.queue?.length) {
                alert(data.message || 'টার্গেটে কোনো বৈধ মোবাইল নম্বরযুক্ত লিড পাওয়া যায়নি।');
                return;
            }

            this.queue = data.queue;
            this.currentIndex = 0;
            this.dispatchedLeadIds = [];
            this.$('bRunnerBox')?.classList.remove('hidden');
            this.updateRunnerProgress();
            this.sendNextInQueue();
        } catch (err) {
            console.error('Runner start error:', err);
            alert('ব্রডকাস্ট লোড করতে ত্রুটি হয়েছে।');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    sendNextInQueue() {
        if (this.currentIndex >= this.queue.length) {
            this.completeCampaign();
            return;
        }
        const item = this.queue[this.currentIndex];
        window.open(item.whatsapp_url, '_blank');
        this.dispatchedLeadIds.push(item.lead_id);
        this.currentIndex++;
        this.updateRunnerProgress();
        if (this.currentIndex >= this.queue.length) this.completeCampaign();
    },

    updateRunnerProgress() {
        const total = this.queue.length, curr = this.currentIndex;
        const percent = total > 0 ? Math.round((curr / total) * 100) : 0;
        const curEl = this.$('bRunCurrent'), totEl = this.$('bRunTotal'), pctEl = this.$('bRunPercent');
        const barEl = this.$('bRunBar'), infoEl = this.$('bRunLeadInfo'), btnNext = this.$('btnNextLead');

        if (curEl) curEl.textContent = curr;
        if (totEl) totEl.textContent = total;
        if (pctEl) pctEl.textContent = `${percent}%`;
        if (barEl) barEl.style.width = `${percent}%`;

        if (curr < total) {
            const nextItem = this.queue[curr];
            if (infoEl) infoEl.textContent = `পরবর্তী: ${nextItem.customer_name} (${nextItem.customer_phone})`;
            if (btnNext) btnNext.innerHTML = `<span>${nextItem.customer_name}-কে পাঠান ➔</span>`;
        } else {
            if (infoEl) infoEl.textContent = `🎉 সম্পন্ন! সকল ${total}টি মেসেজ ওপেন করা হয়েছে।`;
            if (btnNext) btnNext.classList.add('hidden');
        }
    },

    async completeCampaign() {
        try {
            const f = this.getFilterData(), fd = new FormData();
            fd.append('action', 'record_campaign');
            fd.append('name', `ফ্ল্যাশ অফার - ${new Date().toLocaleDateString('bn-BD')}`);
            fd.append('stage', f.stage);
            fd.append('channel', f.channel);
            fd.append('min_deal_value', f.min_deal_value);
            fd.append('only_to_chase', f.only_to_chase);
            fd.append('message_template', f.template);
            fd.append('total_recipients', this.queue.length);
            fd.append('sent_count', this.dispatchedLeadIds.length);
            this.dispatchedLeadIds.forEach(id => fd.append('dispatched_lead_ids[]', id));

            await fetch(this.apiEndpoint, { method: 'POST', body: fd });
            alert(`🎉 ক্যাম্পেইন সফলভাবে সম্পন্ন! ${this.dispatchedLeadIds.length}টি লিডের কাছে অফার পাঠানো ও লগ সংরক্ষণ করা হয়েছে।`);
        } catch (e) {
            console.error('Failed to log campaign:', e);
        }
    },

    async exportCsv() {
        const f = this.getFilterData(), fd = new FormData();
        fd.append('action', 'get_dispatch_queue');
        Object.entries(f).forEach(([k, v]) => fd.append(k, v));

        const res = await fetch(this.apiEndpoint, { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success || !data.queue?.length) {
            alert('এক্সপোর্টের জন্য কোনো লিড পাওয়া যায়নি।');
            return;
        }

        const headers = ["Lead ID", "Customer Name", "Customer Phone", "Product", "Deal Value", "Personalized Message"];
        const rows = data.queue.map(q => [
            q.lead_id,
            `"${(q.customer_name || '').replace(/"/g, '""')}"`,
            `"${q.customer_phone}"`,
            `"${(q.product || '').replace(/"/g, '""')}"`,
            q.deal_value,
            `"${(q.message || '').replace(/"/g, '""')}"`
        ]);

        const csvContent = "\uFEFF" + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `crm_broadcast_leads_${new Date().toISOString().slice(0, 10)}.csv`;
        link.click();
    }
};
