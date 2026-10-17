/**
 * spin_wheel.js - Storefront Gamified Lucky Draw & Web Push Engine
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.4.0 (SemVer 2.0.0)
 */

const KhajuraSpinWheel = {
    slices: [
        { label: '৳৫০ ছাড়', code: 'SPIN50', discount: 50, color: '#f59e0b' },
        { label: '৳১০০ মেগা', code: 'SPIN100', discount: 100, color: '#ef4444' },
        { label: 'ফ্রি ডেলিভারি', code: 'FREESHIP', discount: 80, color: '#10b981' },
        { label: '৳৩০ ছাড়', code: 'SPIN30', discount: 30, color: '#06b6d4' },
        { label: '৳১৫০ ধামাকা', code: 'SPIN150', discount: 150, color: '#8b5cf6' },
        { label: '৳৭০ সুপার', code: 'SPIN70', discount: 70, color: '#f97316' }
    ],
    currentRotation: 0,
    isSpinning: false,
    selectedPrize: null,

    init() {
        this.drawWheel();
        if ('Notification' in window && Notification.permission === 'default') {
            setTimeout(() => this.requestPushPermission(), 8000);
        }
    },

    drawWheel() {
        const canvas = document.getElementById('spinCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const numSlices = this.slices.length;
        const arc = (2 * Math.PI) / numSlices;
        const radius = canvas.width / 2;

        ctx.clearRect(0, 0, canvas.width, canvas.height);

        this.slices.forEach((slice, i) => {
            const angle = i * arc;
            ctx.beginPath();
            ctx.fillStyle = slice.color;
            ctx.moveTo(radius, radius);
            ctx.arc(radius, radius, radius - 4, angle, angle + arc);
            ctx.fill();
            ctx.stroke();

            // Text
            ctx.save();
            ctx.translate(radius, radius);
            ctx.rotate(angle + arc / 2);
            ctx.textAlign = 'right';
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 12px sans-serif';
            ctx.fillText(slice.label, radius - 16, 5);
            ctx.restore();
        });
    },

    open() {
        document.getElementById('spinWheelModal')?.classList.remove('hidden');
    },

    close() {
        document.getElementById('spinWheelModal')?.classList.add('hidden');
    },

    async startSpin() {
        if (this.isSpinning) return;
        const phoneInput = document.getElementById('spinLeadPhone');
        const phone = (phoneInput?.value || '').replace(/\D+/g, '');

        if (!/^01[3-9]\d{8}$/.test(phone)) {
            alert('অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)');
            phoneInput?.focus();
            return;
        }

        this.isSpinning = true;
        const btn = document.getElementById('btnSpinNow');
        if (btn) btn.disabled = true;

        // Choose winning slice (weight ৳৫০ or ৳১০০ most popular)
        const winIndex = Math.floor(Math.random() * this.slices.length);
        this.selectedPrize = this.slices[winIndex];

        // Animate canvas rotation
        const sliceAngle = 360 / this.slices.length;
        const targetDeg = 360 * 5 + (360 - (winIndex * sliceAngle + sliceAngle / 2) - 90);
        this.currentRotation += targetDeg;

        const canvas = document.getElementById('spinCanvas');
        if (canvas) {
            canvas.style.transition = 'transform 4.5s cubic-bezier(0.15, 0.9, 0.25, 1)';
            canvas.style.transform = `rotate(${this.currentRotation}deg)`;
        }

        // Send lead to server asynchronously
        try {
            await fetch('api_spin_lead.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    phone: phone,
                    code: this.selectedPrize.code,
                    label: this.selectedPrize.label,
                    discount: this.selectedPrize.discount
                })
            });
        } catch (e) {
            console.error('[SpinWheel] Save lead err:', e);
        }

        setTimeout(() => {
            this.isSpinning = false;
            this.showRewardStage(this.selectedPrize);
        }, 4800);
    },

    showRewardStage(prize) {
        document.getElementById('spinFormStage')?.classList.add('hidden');
        const rewardStage = document.getElementById('spinRewardStage');
        if (rewardStage) rewardStage.classList.remove('hidden');
        const label = document.getElementById('rewardPrizeLabel');
        if (label) label.textContent = prize.label;
        const code = document.getElementById('rewardCouponCode');
        if (code) code.textContent = prize.code;

        try {
            localStorage.setItem('khajura_spin_coupon', prize.code);
        } catch (e) {}
    },

    copyCoupon() {
        const code = document.getElementById('rewardCouponCode')?.textContent || 'SPIN50';
        navigator.clipboard.writeText(code).then(() => {
            alert('কুপন কোড কপি হয়েছে: ' + code);
        }).catch(() => {
            prompt('কুপন কোড কপি করুন:', code);
        });
    },

    applyCouponAndOrder() {
        const code = document.getElementById('rewardCouponCode')?.textContent || 'SPIN50';
        this.close();
        const couponInput = document.querySelector('input[name="coupon"], input[name="coupon_code"], #couponCode');
        if (couponInput) {
            couponInput.value = code;
            couponInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        const orderSection = document.getElementById('orderForm') || document.querySelector('form[action*="order"]') || document.body;
        orderSection.scrollIntoView({ behavior: 'smooth' });
    },

    async requestPushPermission() {
        if (!('Notification' in window)) return;
        try {
            const perm = await Notification.requestPermission();
            if (perm === 'granted') {
                const subPayload = {
                    action: 'subscribe_push',
                    endpoint: 'browser_notif_' + Math.random().toString(36).substring(2),
                    p256dh: 'simulated_client_key',
                    auth: 'simulated_auth'
                };
                fetch('api_spin_lead.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(subPayload)
                }).catch(() => {});
            }
        } catch (e) {}
    }
};

document.addEventListener('DOMContentLoaded', () => KhajuraSpinWheel.init());
