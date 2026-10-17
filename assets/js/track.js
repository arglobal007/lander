/**
 * Interactive Client Engine for Live Parcel Tracking
 * Enterprise grade, responsive mobile-friendly UI.
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('tracking-form');
    const emptyState = document.getElementById('empty-state');
    const loadingState = document.getElementById('loading-state');
    const errorState = document.getElementById('error-state');
    const errorMessage = document.getElementById('error-message');
    const resultSection = document.getElementById('tracking-result');

    const orderIdLabel = document.getElementById('order-id-label');
    const statusBadge = document.getElementById('status-badge');
    const timeline = document.getElementById('timeline');
    const invoiceNo = document.getElementById('invoice-no');
    const courierName = document.getElementById('courier-name');
    const codAmount = document.getElementById('cod-amount');
    const customerName = document.getElementById('customer-name');
    const productSummary = document.getElementById('product-summary');
    const billBtn = document.getElementById('bill-link');
    const whatsappLink = document.getElementById('whatsapp-link');

    const badgeClasses = {
        'Pending': 'bg-amber-500 text-white',
        'Picked': 'bg-indigo-600 text-white',
        'Transit': 'bg-blue-600 text-white',
        'Out for Delivery': 'bg-sky-600 text-white',
        'Delivered': 'bg-emerald-600 text-white',
        'Returned': 'bg-purple-600 text-white',
        'Cancelled': 'bg-rose-600 text-white',
    };

    const icons = {
        'Pending': 'fa-clock',
        'Picked': 'fa-box-open',
        'Transit': 'fa-truck-fast',
        'Out for Delivery': 'fa-location-dot',
        'Delivered': 'fa-circle-check',
        'Returned': 'fa-rotate-left',
        'Cancelled': 'fa-ban',
    };

    function toggleState(state) {
        emptyState.classList.add('hidden');
        loadingState.classList.add('hidden');
        errorState.classList.add('hidden');
        resultSection.classList.add('hidden');

        if (state === 'empty') emptyState.classList.remove('hidden');
        if (state === 'loading') loadingState.classList.remove('hidden');
        if (state === 'error') errorState.classList.remove('hidden');
        if (state === 'result') resultSection.classList.remove('hidden');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        const orderId = (fd.get('order_id') || '').toString().trim();
        const phone = (fd.get('phone') || '').toString().trim();

        if (!orderId && !phone) {
            errorMessage.textContent = 'অনুগ্রহ করে অর্ডার আইডি অথবা মোবাইল নম্বর দিন।';
            toggleState('error');
            return;
        }

        toggleState('loading');

        try {
            const params = new URLSearchParams();
            if (orderId) params.append('order_id', orderId);
            if (phone) params.append('phone', phone);

            const res = await fetch(`track.php?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();

            if (!res.ok || !json.success) {
                errorMessage.textContent = json.message || 'অর্ডারটি খুঁজে পাওয়া যায়নি। তথ্য সঠিক কিনা চেক করুন।';
                toggleState('error');
                return;
            }

            renderData(json.data);
        } catch (err) {
            errorMessage.textContent = 'নেটওয়ার্ক সংযোগে সমস্যা হচ্ছে। কিছুক্ষণ পর আবার চেষ্টা করুন।';
            toggleState('error');
        }
    });

    function renderData(data) {
        orderIdLabel.textContent = data.order_id || '—';
        const st = data.status || 'Pending';
        const badgeColor = badgeClasses[st] || 'bg-slate-700 text-white';
        const ic = icons[st] || 'fa-clock';

        statusBadge.className = `inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-xs font-bold shadow-sm ${badgeColor}`;
        statusBadge.innerHTML = `<i class="fa-solid ${ic}"></i> <span>${data.status_label_bn || st}</span>`;

        if (invoiceNo) invoiceNo.textContent = data.invoice || '—';
        if (courierName) courierName.textContent = data.courier || 'Steadfast / Pathao';
        if (codAmount) codAmount.textContent = `৳ ${Number(data.cod_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
        if (customerName) customerName.textContent = data.customer_name || 'গ্রাহক';
        if (productSummary) productSummary.textContent = data.product_summary || 'পণ্য প্যাকেজ';

        if (billBtn && data.bill_url) {
            billBtn.href = data.bill_url;
            billBtn.classList.remove('hidden');
        }

        if (whatsappLink) {
            const supportPhone = '8801810184511';
            const msg = encodeURIComponent(`সালাম! আমার অর্ডার (${data.order_id}) সম্পর্কে জানতে চাচ্ছি।`);
            whatsappLink.href = `https://wa.me/${supportPhone}?text=${msg}`;
        }

        // Timeline
        timeline.innerHTML = '';
        (data.steps || []).forEach((s) => {
            const li = document.createElement('li');
            li.className = 'relative pl-6 pb-6 last:pb-0';

            let dotClass = 'bg-slate-200 text-slate-400 border-slate-300';
            let titleClass = 'text-slate-400 font-medium';
            let lineClass = 'bg-slate-200';

            if (s.state === 'completed') {
                dotClass = 'bg-emerald-500 text-white border-emerald-500';
                titleClass = 'text-slate-900 font-bold';
                lineClass = 'bg-emerald-500';
            } else if (s.state === 'current') {
                dotClass = 'bg-rose-600 text-white ring-4 ring-rose-100 border-rose-600 animate-pulse';
                titleClass = 'text-rose-600 font-bold text-sm';
            }

            li.innerHTML = `
                <div class="absolute left-0 top-1 -ml-3 flex h-6 w-6 items-center justify-center rounded-full border-2 text-[10px] ${dotClass}">
                    <i class="${s.icon}"></i>
                </div>
                <div class="flex flex-col">
                    <span class="${titleClass}">${s.title_bn}</span>
                    <span class="text-xs text-slate-500 mt-0.5">${s.description_bn}</span>
                </div>
            `;
            timeline.appendChild(li);
        });

        toggleState('result');
    }
});
