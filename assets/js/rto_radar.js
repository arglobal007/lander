/**
 * RTO Radar & COD Advance Gateway Client Controller
 * Reactive Alpine.js Application for Real-Time RTO Prevention & Fraud Shield
 * @version 1.1.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */

window.createRtoRadarApp = window.createRtoRadarApp || (() => ({
        tab: 'all',
        searchQuery: '',
        loading: false,
        scanning: false,
        advanceModalOpen: false,
        selectedOrder: {},
        advanceForm: { amount: 100, method: 'bkash', trxid: '', notes: '' },
        stats: { total_orders: 0, scanned_count: 0, high_risk_count: 0, moderate_risk_count: 0, hold_advance_count: 0, advance_submitted_count: 0, cleared_count: 0, total_advance_collected: 0, prevented_loss_est: 0 },
        orders: [],

        init() {
            this.fetchData();
            this.fetchOrders();
        },

        async postApi(action, payload = {}) {
            const res = await fetch('api_rto_radar.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...payload })
            });
            return res.json();
        },

        async fetchData() {
            try {
                const data = await this.postApi('get_stats');
                if (data.success && data.stats) this.stats = data.stats;
            } catch (err) {
                console.error('[rtoRadarApp:fetchData]', err);
            }
        },

        async fetchOrders() {
            this.loading = true;
            try {
                const data = await this.postApi('list', { tab: this.tab, search: this.searchQuery, limit: 60 });
                if (data.success) this.orders = data.orders || [];
            } catch (err) {
                console.error('[rtoRadarApp:fetchOrders]', err);
            } finally {
                this.loading = false;
            }
        },

        setTab(newTab) {
            this.tab = newTab;
            this.fetchOrders();
        },

        async triggerBulkScan() {
            this.scanning = true;
            try {
                const data = await this.postApi('bulk_scan');
                if (data.success) {
                    alert(`সফল! ${data.scanned_count || 0}টি সাম্প্রতিক অর্ডার স্ক্যান সম্পন্ন হয়েছে।`);
                    this.fetchData();
                    this.fetchOrders();
                } else {
                    alert(data.message || 'স্ক্যান ব্যর্থ হয়েছে।');
                }
            } catch (_) {
                alert('সার্ভার যোগাযোগে সমস্যা হয়েছে।');
            } finally {
                this.scanning = false;
            }
        },

        openAdvanceModal(order) {
            this.selectedOrder = order;
            this.advanceForm = {
                amount: parseFloat(order.rto_advance_required || 100) || 100,
                method: order.rto_advance_method || 'bkash',
                trxid: order.rto_advance_trxid || '',
                notes: ''
            };
            this.advanceModalOpen = true;
        },

        async submitAdvance() {
            if (!this.advanceForm.trxid || this.advanceForm.trxid.trim().length < 5) {
                alert('অনুগ্রহ করে সঠিক TrxID লিখুন।');
                return;
            }
            try {
                const data = await this.postApi('record_advance', {
                    order_id: this.selectedOrder.id,
                    amount: this.advanceForm.amount,
                    method: this.advanceForm.method,
                    trxid: this.advanceForm.trxid.trim(),
                    notes: this.advanceForm.notes.trim()
                });
                if (data.success) {
                    this.advanceModalOpen = false;
                    alert('অগ্রিম পেমেন্ট রেকর্ড সম্পন্ন এবং পার্সেল কুরিয়ারের জন্য আনলক হয়েছে!');
                    this.fetchData();
                    this.fetchOrders();
                } else {
                    alert(data.message || 'পেমেন্ট সংরক্ষণ ব্যর্থ হয়েছে।');
                }
            } catch (_) {
                alert('নেটওয়ার্ক সমস্যা। আবার চেষ্টা করুন।');
            }
        },

        async clearHold(order) {
            if (!confirm(`আপনি কি নিশ্চিত যে অর্ডার #${order.order_number || order.id} এর হোল্ড লক ক্লিয়ার করতে চান?`)) return;
            try {
                const data = await this.postApi('clear_hold', { order_id: order.id, reason: 'ম্যানুয়াল অ্যাডমিন অনুমোদন' });
                if (data.success) {
                    this.fetchData();
                    this.fetchOrders();
                } else {
                    alert(data.message || 'হোল্ড ক্লিয়ার ব্যর্থ হয়েছে।');
                }
            } catch (_) {
                alert('নেটওয়ার্ক সমস্যা।');
            }
        },

        formatMoney(amount) {
            return parseFloat(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
        },

        getTrustBadgeClass(badge) {
            const map = { vip: 'bg-emerald-50 text-emerald-800 border-emerald-300', trusted: 'bg-blue-50 text-blue-800 border-blue-300', warning: 'bg-amber-50 text-amber-800 border-amber-300', danger: 'bg-rose-50 text-rose-800 border-rose-300' };
            return map[badge] || 'bg-slate-50 text-slate-700 border-slate-300';
        },

        getScoreColor(score) {
            const s = parseInt(score || 0, 10);
            return s >= 70 ? 'bg-rose-500' : (s >= 45 ? 'bg-amber-500' : (s >= 25 ? 'bg-blue-500' : 'bg-emerald-500'));
        },

        getScoreTextColor(score) {
            const s = parseInt(score || 0, 10);
            return s >= 70 ? 'text-rose-600' : (s >= 45 ? 'text-amber-600' : (s >= 25 ? 'text-blue-600' : 'text-emerald-600'));
        },

        getHoldBadgeClass(status) {
            const map = { hold_advance: 'bg-rose-100 text-rose-800 border-rose-300', advance_submitted: 'bg-amber-100 text-amber-800 border-amber-300', hold_phone_confirm: 'bg-amber-50 text-amber-800 border-amber-300', cleared: 'bg-emerald-100 text-emerald-800 border-emerald-300' };
            return map[status] || 'bg-slate-100 text-slate-700 border-slate-300';
        },

        getHoldLabel(status, paid) {
            switch (status) {
                case 'hold_advance': return '🔴 ১০০৳ অগ্রিম হোল্ড';
                case 'advance_submitted': return '⏳ TrxID জমা হয়েছে';
                case 'hold_phone_confirm': return '🟡 ফোন কনফার্মেশন';
                case 'cleared': return paid > 0 ? `🟢 অগ্রিম ৳${this.formatMoney(paid)} পেইড` : '🟢 ক্লিয়ারড / রেডি';
                default: return '⚪ সাধারণ';
            }
        }
    }));

(function registerRtoRadarAlpine() {
    const activateRoot = () => {
        const root = document.querySelector('[data-rto-radar-root]');
        if (!root) return null;
        root.removeAttribute('x-ignore');
        if (!root.hasAttribute('x-data')) {
            root.setAttribute('x-data', 'rtoRadarApp()');
            root.setAttribute('x-init', 'init()');
        }
        return root;
    };
    if (window.Alpine && typeof window.Alpine.data === 'function') {
        window.Alpine.data('rtoRadarApp', window.createRtoRadarApp);
        const root = activateRoot();
        if (root && !root._x_dataStack && typeof window.Alpine.initTree === 'function') {
            window.Alpine.initTree(root);
        }
    } else if (!window.__rtoRadarAlpineBound) {
        window.__rtoRadarAlpineBound = true;
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('rtoRadarApp', window.createRtoRadarApp);
            activateRoot();
        });
    }
})();
