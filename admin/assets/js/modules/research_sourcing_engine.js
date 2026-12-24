/**
 * 1-Click Sourcing, Factory Intelligence & Wholesale Negotiator Engine
 * Modular sub-module (< 140 lines, Rule 3 compliant)
 */
(function() {
    'use strict';

    var currentItem = { name: '', keyword: '', price: 990 };

    window.LanderResearchSourcing = {
        openModal: function(item, priceArg) {
            var modal = document.getElementById('sourcingModal');
            if (!modal) return;

            var isObj = (typeof item === 'object' && item !== null);
            var name = isObj ? (item.product_name || 'উইনিং প্রোডাক্ট') : (item || document.getElementById('researchKeywordInput')?.value || 'উইনিং প্রোডাক্ট');
            var kw = isObj ? (item.keyword || name) : name;
            var price = isObj ? (item.target_selling_price || 990) : (priceArg || parseFloat(document.getElementById('sim_sell_price')?.value) || 990);

            currentItem = { name: name, keyword: kw || name, price: price };

            var elTitle = document.getElementById('sourcing_prod_title');
            var elBracket = document.getElementById('sourcing_benchmark_range');

            if (elTitle) elTitle.innerText = name;
            var b = this.calculateBracket(price);
            if (elBracket) {
                elBracket.innerText = '৳' + b.min + ' - ৳' + b.max;
            }

            var lChawk = document.getElementById('src_link_chawkbazar');
            var l1688 = document.getElementById('src_link_1688');
            var lAli = document.getElementById('src_link_alibaba');
            var lDaraz = document.getElementById('src_link_daraz');

            if (lChawk) lChawk.href = 'https://www.google.com/search?q=' + encodeURIComponent(currentItem.keyword + ' পাইকারি চকবাজার ঢাকা');
            if (l1688) l1688.href = 'https://www.1688.com/huo/s.html?keywords=' + encodeURIComponent(currentItem.keyword);
            if (lAli) lAli.href = 'https://www.alibaba.com/trade/search?SearchText=' + encodeURIComponent(currentItem.keyword) + '&commercialType=trade_assurance';
            if (lDaraz) lDaraz.href = 'https://www.daraz.com.bd/catalog/?q=' + encodeURIComponent(currentItem.keyword);

            // Pre-fill Wholesale Negotiator script preview
            var elScript = document.getElementById('sourcing_wa_script_preview');
            if (elScript) {
                elScript.value = this.buildWholesaleNegotiationMsg(currentItem.name, b.target);
            }

            modal.classList.remove('hidden');
        },

        closeModal: function() {
            var modal = document.getElementById('sourcingModal');
            if (modal) modal.classList.add('hidden');
        },

        buildWholesaleNegotiationMsg: function(name, targetBuy) {
            name = name || 'প্রোডাক্ট';
            targetBuy = targetBuy || 250;
            return 'আসসালামু আলাইকুম ভাই,\n' +
                   'আমি আপনাদের শপ/ইমপোর্ট থেকে পাইকারিতে প্রোডাক্ট নিতে আগ্রহী।\n\n' +
                   '📦 প্রোডাক্ট: ' + name + '\n' +
                   '📦 পরিমাণ: ১ বা ২টি মাস্টার কার্টন (ট্রায়াল অর্ডার)\n' +
                   '🚚 ডেলিভারি: সুন্দরবন বা এসএ পরিবহন (ক্যাশ অন ডেলিভারি / আংশিক এডভান্স)\n\n' +
                   'মাস্টার কার্টন নিলে প্রতি পিসে সর্বনিম্ন পাইকারি রেট কত রাখতে পারবেন জানাবেন কি? কোয়ালিটি ভালো হলে নিয়মিত প্রতি সপ্তাহে ৫০-১০০ পিস নেওয়া হবে। ধন্যবাদ!';
        },

        openWhatsAppNegotiator: function() {
            var phoneInput = document.getElementById('sourcing_wholesaler_phone');
            var rawPhone = phoneInput ? phoneInput.value.replace(/[^0-9]/g, '') : '';
            var scriptInput = document.getElementById('sourcing_wa_script_preview');
            var msg = scriptInput ? scriptInput.value : this.buildWholesaleNegotiationMsg(currentItem.name);

            var url = '';
            if (rawPhone.length >= 10) {
                if (rawPhone.startsWith('0')) rawPhone = '88' + rawPhone;
                url = 'https://wa.me/' + rawPhone + '?text=' + encodeURIComponent(msg);
            } else {
                url = 'https://wa.me/?text=' + encodeURIComponent(msg);
            }
            window.open(url, '_blank');
        },

        copyWholesaleNegotiationMsg: function(btnElement) {
            var scriptInput = document.getElementById('sourcing_wa_script_preview');
            var msg = scriptInput ? scriptInput.value : this.buildWholesaleNegotiationMsg(currentItem.name);
            navigator.clipboard.writeText(msg).then(function() {
                var oldHtml = btnElement ? btnElement.innerHTML : '';
                if (btnElement) {
                    btnElement.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i> কপি হয়েছে!';
                    setTimeout(function() { btnElement.innerHTML = oldHtml; }, 2000);
                }
            });
        },

        openChawkbazar: function(keyword) {
            var kw = keyword || currentItem.keyword || '';
            window.open('https://www.google.com/search?q=' + encodeURIComponent(kw + ' পাইকারি চকবাজার ঢাকা'), '_blank');
        },

        open1688: function(keyword) {
            var kw = keyword || currentItem.keyword || '';
            window.open('https://www.1688.com/huo/s.html?keywords=' + encodeURIComponent(kw), '_blank');
        },

        openAlibaba: function(keyword) {
            var kw = keyword || currentItem.keyword || '';
            window.open('https://www.alibaba.com/trade/search?SearchText=' + encodeURIComponent(kw) + '&commercialType=trade_assurance', '_blank');
        },

        openDaraz: function(keyword) {
            var kw = keyword || currentItem.keyword || '';
            window.open('https://www.daraz.com.bd/catalog/?q=' + encodeURIComponent(kw), '_blank');
        },

        calculateBracket: function(sellPrice) {
            var sell = parseFloat(sellPrice) || 0;
            if (sell <= 0) return { min: 0, max: 0, target: 0 };
            return {
                min: Math.round(sell * 0.25),
                max: Math.round(sell * 0.40),
                target: Math.round(sell * 0.32)
            };
        }
    };
})();
