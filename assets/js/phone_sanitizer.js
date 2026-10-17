/**
 * FAANG-Grade Phone Number Sanitizer & Live Operator Badge Engine
 * Converts Bengali digits (০-৯) to ASCII (0-9), auto-strips country code (+88/880),
 * and provides live visual validation feedback for Bangladeshi operators.
 * 
 * Strict Line Limit: < 100 lines (FAANG Modular Rule 3).
 * @version 1.0.0
 */
(function(window) {
    'use strict';

    const bnDigitsMap = {'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'};

    const KBPhoneSanitizer = {
        normalize(val) {
            let clean = String(val || '').replace(/[০-৯]/g, d => bnDigitsMap[d] || d);
            clean = clean.replace(/\D+/g, '');
            if (clean.startsWith('880') && clean.length > 11) {
                clean = clean.substring(2);
            }
            return clean.substring(0, 11);
        },

        getOperator(prefix) {
            switch(prefix) {
                case '017': case '013': return 'Grameenphone';
                case '019': case '014': return 'Banglalink';
                case '018': return 'Robi';
                case '016': return 'Airtel';
                case '015': return 'Teletalk';
                default: return '';
            }
        },

        isValid(phone) {
            const clean = this.normalize(phone);
            return clean.length === 11 && /^01[3-9]\d{8}$/.test(clean);
        },

        attach(inputEl, feedbackEl) {
            if (!inputEl) return;
            const updateState = () => {
                const raw = inputEl.value;
                const normalized = this.normalize(raw);
                if (raw !== normalized) {
                    inputEl.value = normalized;
                }
                if (!feedbackEl) return;
                const len = normalized.length;
                if (len === 0) {
                    feedbackEl.textContent = '১১ ডিজিটের সচল মোবাইল নম্বর লিখুন';
                    feedbackEl.className = 'text-[10px] sm:text-[11px] text-gray-400 block mt-0.5';
                    inputEl.classList.remove('border-green-500', 'border-red-500');
                } else if (len < 11) {
                    feedbackEl.textContent = `১১ ডিজিট লিখুন (${len}/১১)`;
                    feedbackEl.className = 'text-[10px] sm:text-[11px] text-amber-600 block mt-0.5 font-medium';
                    inputEl.classList.remove('border-green-500');
                } else {
                    const op = this.getOperator(normalized.substring(0, 3));
                    if (op) {
                        feedbackEl.innerHTML = `<span class="text-emerald-600 font-semibold">✓ সঠিক নম্বর (${op})</span>`;
                        feedbackEl.className = 'text-[10px] sm:text-[11px] block mt-0.5';
                        inputEl.classList.remove('border-red-500');
                        inputEl.classList.add('border-green-500');
                    } else {
                        feedbackEl.textContent = 'ভুল প্রিফিক্স (013-019 দিয়ে শুরু হতে হবে)';
                        feedbackEl.className = 'text-[10px] sm:text-[11px] text-red-500 block mt-0.5 font-medium';
                        inputEl.classList.remove('border-green-500');
                        inputEl.classList.add('border-red-500');
                    }
                }
            };
            inputEl.addEventListener('input', updateState);
            inputEl.addEventListener('blur', updateState);
            if (inputEl.value) updateState();
        }
    };

    window.KBPhoneSanitizer = KBPhoneSanitizer;

    document.addEventListener('DOMContentLoaded', () => {
        const pInput = document.getElementById('phone');
        const pFeedback = document.getElementById('phone-feedback');
        if (pInput) {
            KBPhoneSanitizer.attach(pInput, pFeedback);
        }
    });
})(window);
