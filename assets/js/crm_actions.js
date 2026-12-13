/**
 * KhajuraBazar Visual Kanban CRM Actions & Modals Engine
 * Handles Convert to Order, 1-Tap WhatsApp, Callback Alarms & Broadcasts
 * Strict Line Limit: < 170 lines (FAANG Modular Rule 3).
 * @version 3.397.0
 */

const CrmActions = {
    audioContext: null,

    playAlarmChime() {
        try {
            if (!this.audioContext) this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            if (this.audioContext.state === 'suspended') this.audioContext.resume();
            const osc = this.audioContext.createOscillator(), gain = this.audioContext.createGain();
            osc.connect(gain); gain.connect(this.audioContext.destination);
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, this.audioContext.currentTime);
            osc.frequency.setValueAtTime(880.00, this.audioContext.currentTime + 0.15);
            gain.gain.setValueAtTime(0.3, this.audioContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, this.audioContext.currentTime + 0.5);
            osc.start(); osc.stop(this.audioContext.currentTime + 0.5);
        } catch (_) {}
    },

    openWhatsApp(phone, name, product) {
        const clean = String(phone || '').replace(/\D+/g, '');
        if (!clean) return alert('গ্রাহকের কোনো ফোন নম্বর নেই।');
        const intlPhone = clean.startsWith('880') ? clean : (clean.startsWith('0') ? '88' + clean : '880' + clean);
        const msg = `আসসালামু আলাইকুম ${name || 'গ্রাহক'} আপু/ভাইয়া, আপনি আমাদের "${product || 'পছন্দের পণ্য'}" পছন্দ করেছিলেন। আজ কনফার্ম করলে ফ্রি ডেলিভারি পাচ্ছেন! আপনার নাম ও ঠিকানা দিলে পার্সেল রেডি করে দেব। ধন্যবাদ - খজুরাবাজার`;
        window.open(`https://wa.me/${intlPhone}?text=${encodeURIComponent(msg)}`, '_blank');
    },

    async post(action, formData) {
        const endpoint = window.CRM_API_ENDPOINT || 'api_crm_pipeline.php';
        return await (await fetch(`${endpoint}?action=${action}`, { method: 'POST', body: formData })).json();
    },

    openConvertModal(leadId, name, phone, product, dealValue) {
        document.getElementById('convLeadId').value = leadId;
        document.getElementById('convName').value = name || '';
        document.getElementById('convPhone').value = phone || '';
        document.getElementById('convProductName').value = product || '';
        document.getElementById('convUnitPrice').value = Math.max(0, Number(dealValue) || 890);
        document.getElementById('convQuantity').value = 1;
        document.getElementById('convDiscount').value = 0;
        document.getElementById('convAddress').value = '';
        document.getElementById('convNote').value = '';
        this.recalcConvertTotal();
        document.getElementById('modalConvertOrder').classList.remove('hidden');
    },

    onSelectProduct(select) {
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            document.getElementById('convProductName').value = opt.value;
            document.getElementById('convProductId').value = opt.dataset.id || 0;
            if (opt.dataset.price) document.getElementById('convUnitPrice').value = opt.dataset.price;
            this.recalcConvertTotal();
        }
    },

    recalcConvertTotal() {
        const price = Number(document.getElementById('convUnitPrice').value) || 0;
        const qty = Math.max(1, Number(document.getElementById('convQuantity').value) || 1);
        const discount = Number(document.getElementById('convDiscount').value) || 0;
        const checkedRadio = document.querySelector('input[name="convDeliveryZone"]:checked');
        const shipping = checkedRadio ? (Number(checkedRadio.value) || 0) : 70;
        const total = Math.max(0, (price * qty) + shipping - discount);
        const display = document.getElementById('convTotalCodDisplay');
        if (display) display.textContent = '৳' + total.toLocaleString('en-BD');
    },

    async submitConvertToOrder() {
        const leadId = document.getElementById('convLeadId').value, name = document.getElementById('convName').value.trim();
        const phone = document.getElementById('convPhone').value.trim(), address = document.getElementById('convAddress').value.trim();
        if (!name || phone.length < 11 || !address) return alert('গ্রাহকের নাম, ১১ ডিজিটের মোবাইল নম্বর এবং ঠিকানা আবশ্যক।');

        const btn = document.getElementById('btnSubmitConvert');
        btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> অর্ডার তৈরি হচ্ছে...';

        const checkedRadio = document.querySelector('input[name="convDeliveryZone"]:checked');
        const formData = new FormData();
        formData.append('lead_id', leadId);
        formData.append('customer_name', name);
        formData.append('customer_phone', phone);
        formData.append('shipping_address', address);
        formData.append('product_name', document.getElementById('convProductName').value.trim());
        formData.append('product_id', document.getElementById('convProductId').value);
        formData.append('unit_price', document.getElementById('convUnitPrice').value);
        formData.append('quantity', document.getElementById('convQuantity').value);
        formData.append('shipping_charge', checkedRadio ? checkedRadio.value : '70');
        formData.append('discount_amount', document.getElementById('convDiscount').value);
        formData.append('note', document.getElementById('convNote').value.trim());

        try {
            const data = await this.post('convert_to_order', formData);
            if (data.success) {
                alert(`🎉 অভিনন্দন! অর্ডার ${data.order_number} সফলভাবে তৈরি হয়েছে! মোট COD: ৳${Number(data.total_amount).toLocaleString()}`);
                document.getElementById('modalConvertOrder').classList.add('hidden');
                if (window.CrmPipeline?.loadPipeline) window.CrmPipeline.loadPipeline();
            } else alert(data.message || 'অর্ডার রূপান্তর ব্যর্থ হয়েছে।');
        } catch (err) {
            console.error('Convert order error:', err);
            alert('সার্ভার এরর। আবার চেষ্টা করুন।');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>কনফার্ম ও অর্ডার প্লেস করুন (AR-XXXXX)</span>';
        }
    },

    openAddLeadModal() {
        const modal = document.getElementById('modalAddLead');
        if (modal) modal.classList.remove('hidden');
        if (!this._escBound) {
            this._escBound = true;
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    document.getElementById('modalAddLead')?.classList.add('hidden');
                }
            });
        }
    },

    async submitAddLead() {
        const formData = new FormData();
        formData.append('customer_name', document.getElementById('addLeadName').value.trim());
        formData.append('customer_phone', document.getElementById('addLeadPhone').value.trim());
        formData.append('channel', document.getElementById('addLeadChannel').value);
        formData.append('interested_product', document.getElementById('addLeadProduct').value);
        formData.append('deal_value', document.getElementById('addLeadValue').value);
        formData.append('stage', document.getElementById('addLeadStage').value);
        formData.append('notes', document.getElementById('addLeadNote').value.trim());

        try {
            const data = await this.post('quick_add_lead', formData);
            if (data.success) {
                document.getElementById('modalAddLead').classList.add('hidden');
                document.getElementById('addLeadName').value = '';
                document.getElementById('addLeadPhone').value = '';
                document.getElementById('addLeadNote').value = '';
                if (window.CrmPipeline?.loadPipeline) window.CrmPipeline.loadPipeline();
            } else alert(data.message || 'লিড যোগ করতে সমস্যা হয়েছে।');
        } catch (err) { console.error('Add lead error:', err); }
    },

    openCallbackModal(leadId, name) {
        document.getElementById('cbLeadId').value = leadId;
        const now = new Date(); now.setHours(now.getHours() + 2);
        document.getElementById('cbDatetime').value = now.toISOString().slice(0, 16);
        document.getElementById('modalCallback').classList.remove('hidden');
    },

    async submitCallback() {
        const formData = new FormData();
        formData.append('lead_id', document.getElementById('cbLeadId').value);
        formData.append('callback_at', document.getElementById('cbDatetime').value);
        formData.append('note', document.getElementById('cbNote').value.trim());

        try {
            const data = await this.post('schedule_callback', formData);
            if (data.success) {
                document.getElementById('modalCallback').classList.add('hidden');
                if (window.CrmPipeline?.loadPipeline) window.CrmPipeline.loadPipeline();
            } else alert(data.message || 'কলব্যাক শিডিউল ব্যর্থ হয়েছে।');
        } catch (err) { console.error('Callback error:', err); }
    },

    openBroadcastModal() {
        if (window.CrmBroadcast?.openModal) return window.CrmBroadcast.openModal();
        document.getElementById('modalBroadcast')?.classList.remove('hidden');
    },

    async submitBroadcast() {
        const stage = document.getElementById('bcTargetStage').value, msg = document.getElementById('bcOfferMessage').value.trim();
        const btn = document.getElementById('btnSendBroadcast');
        btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ব্রডকাস্ট পাঠানো হচ্ছে...';

        const formData = new FormData();
        formData.append('target_stage', stage); formData.append('offer_message', msg);
        try {
            const data = await this.post('flash_broadcast', formData);
            if (data.success) {
                alert(`সাফল্য! ${data.sent_count} জন গ্রাহককে সফলভাবে ফ্ল্যাশ অফার পাঠানো হয়েছে।`);
                document.getElementById('modalBroadcast').classList.add('hidden');
            } else alert(data.message || 'ব্রডকাস্ট পাঠাতে সমস্যা হয়েছে।');
        } catch (err) { console.error('Broadcast error:', err); }
        finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> <span>ব্রডকাস্ট পুশ করুন</span>';
        }
    }
};

window.CrmActions = CrmActions;
