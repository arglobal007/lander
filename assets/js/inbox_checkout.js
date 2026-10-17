/**
 * KhajuraBazar In-Chat Checkout & Product Card Controller
 * Handles 0.1s Zero-Latency Bottom Sheet Checkout & Product Card Drops
 * 
 * Strict Line Limit: < 220 lines
 */

const InboxCheckout = {
    currentProduct: null,
    deliveryCharge: 70,
    quantity: 1,

    openCheckout(prod) {
        this.currentProduct = prod;
        this.quantity = 1;
        this.deliveryCharge = 70;

        document.getElementById('chkProdId').value = prod.id;
        document.getElementById('chkProdName').innerText = prod.name;
        document.getElementById('chkProdPrice').innerText = '৳' + prod.price;
        document.getElementById('chkProdCode').innerText = 'কোড: ' + (prod.code || 'P-' + prod.id);

        const imgEl = document.getElementById('chkProdImg');
        if (imgEl) {
            imgEl.innerHTML = prod.image_url 
                ? `<img src="${prod.image_url}" class="w-full h-full object-cover">` 
                : '👗';
        }

        // Prefill from active dossier
        const activeConv = InboxDesk.activeDossier?.conversation || {};
        const custNameInput = document.getElementById('chkCustomerName');
        const custPhoneInput = document.getElementById('chkCustomerPhone');
        if (custNameInput && activeConv.customer_name) custNameInput.value = activeConv.customer_name;
        if (custPhoneInput && activeConv.customer_phone) custPhoneInput.value = activeConv.customer_phone;

        this.selectSize('L');
        this.setDeliveryArea('inside', 70);
        this.recalcTotal();

        const modal = document.getElementById('modalInChatCheckout');
        if (modal) modal.classList.remove('hidden');
    },

    closeCheckout() {
        const modal = document.getElementById('modalInChatCheckout');
        if (modal) modal.classList.add('hidden');
    },

    selectSize(size) {
        document.getElementById('chkSelectedSize').value = size;
        document.querySelectorAll('.chk-size-btn').forEach(btn => {
            if (btn.innerText.trim() === size || (size === 'Free Size' && btn.innerText.includes('ফ্রি'))) {
                btn.className = 'chk-size-btn px-3.5 py-1.5 rounded-xl border-2 border-emerald-500 font-black bg-emerald-50 text-emerald-800 shadow-xs';
            } else {
                btn.className = 'chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500';
            }
        });
    },

    setDeliveryArea(area, charge) {
        this.deliveryCharge = charge;
        document.getElementById('chkDeliveryCharge').value = charge;
        const btnIn = document.getElementById('btnAreaInside');
        const btnOut = document.getElementById('btnAreaOutside');

        if (area === 'inside') {
            btnIn.className = 'py-1.5 text-center font-bold rounded-lg bg-white text-emerald-700 shadow-xs';
            btnOut.className = 'py-1.5 text-center font-bold rounded-lg text-slate-600';
        } else {
            btnOut.className = 'py-1.5 text-center font-bold rounded-lg bg-white text-emerald-700 shadow-xs';
            btnIn.className = 'py-1.5 text-center font-bold rounded-lg text-slate-600';
        }
        this.recalcTotal();
    },

    stepQty(delta) {
        const input = document.getElementById('chkQuantity');
        let val = parseInt(input.value) || 1;
        val = Math.max(1, Math.min(50, val + delta));
        input.value = val;
        this.quantity = val;
        this.recalcTotal();
    },

    recalcTotal() {
        if (!this.currentProduct) return;
        const price = parseFloat(this.currentProduct.price) || 0;
        const total = (price * this.quantity) + this.deliveryCharge;
        document.getElementById('chkTotalDisplay').innerText = '৳' + total.toLocaleString();
    },

    async submitOrder() {
        if (!InboxDesk.activeConvId || !this.currentProduct) return;
        const btn = document.getElementById('btnConfirmInChatOrder');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> অর্ডার প্রসেস হচ্ছে...';

        try {
            const form = document.getElementById('inChatCheckoutForm');
            const formData = new FormData(form);
            formData.append('conversation_id', InboxDesk.activeConvId);

            const res = await fetch('api_inbox_checkout.php?action=place_order', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                this.closeCheckout();
                form.reset();
                // Reload chat stream & dossier immediately
                await InboxDesk.loadMessages(InboxDesk.activeConvId);
                InboxDesk.loadConversations();
            } else {
                alert(data.message || 'অর্ডার করতে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
            }
        } catch (e) {
            console.error('Order submit error', e);
            alert('সার্ভার এরর। অনুগ্রহ করে আবার চেষ্টা করুন।');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    },

    openProductPicker() {
        const modal = document.getElementById('modalProductPicker');
        if (modal) {
            modal.classList.remove('hidden');
            this.searchProducts('');
        }
    },

    async searchProducts(query) {
        try {
            const res = await fetch(`api_inbox_checkout.php?action=search_products&q=${encodeURIComponent(query)}`);
            const data = await res.json();
            const listContainer = document.getElementById('pickerProductList');
            if (!listContainer) return;

            if (!data.products || data.products.length === 0) {
                listContainer.innerHTML = '<p class="text-xs text-slate-400 py-4 text-center">কোনো প্রোডাক্ট পাওয়া যায়নি</p>';
                return;
            }

            listContainer.innerHTML = data.products.map(p => `
                <div class="p-2.5 bg-slate-50 hover:bg-slate-100 rounded-2xl flex items-center justify-between gap-3 transition">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-slate-200 overflow-hidden shrink-0 flex items-center justify-center text-xs">
                            ${p.image_url ? `<img src="${p.image_url}" class="w-full h-full object-cover">` : '👗'}
                        </div>
                        <div class="min-w-0">
                            <strong class="text-xs text-slate-900 block truncate">${InboxUI.escapeHtml(p.name)}</strong>
                            <span class="text-[11px] font-black text-rose-600">৳${p.price}</span>
                            <span class="text-[10px] text-slate-400 font-mono">(${p.code})</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="InboxCheckout.sendProductCard(${p.id})" class="px-2.5 py-1.5 bg-white border border-slate-200 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 font-bold rounded-xl text-[11px] transition">
                            কার্ড ড্রপ
                        </button>
                        <button type="button" onclick="InboxCheckout.openCheckout(${JSON.stringify(p).replace(/"/g, '&quot;')}); document.getElementById('modalProductPicker').classList.add('hidden');" class="px-2.5 py-1.5 bg-emerald-600 text-white font-bold rounded-xl text-[11px] hover:bg-emerald-700 transition">
                            অর্ডার নিন
                        </button>
                    </div>
                </div>
            `).join('');
        } catch (e) {
            console.error('Search error', e);
        }
    },

    async sendProductCard(productId) {
        if (!InboxDesk.activeConvId) return;
        const formData = new FormData();
        formData.append('conversation_id', InboxDesk.activeConvId);
        formData.append('product_id', productId);

        await fetch('api_inbox_checkout.php?action=send_product_card', {
            method: 'POST',
            body: formData
        });
        document.getElementById('modalProductPicker').classList.add('hidden');
        await InboxDesk.loadMessages(InboxDesk.activeConvId);
    }
};
