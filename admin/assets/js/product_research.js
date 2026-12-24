/**
 * Lander Product Research & Winning Hunter Orchestrator
 * FAANG Modular Orchestrator (< 210 lines, Rule 3)
 */
(function() {
    'use strict';

    var currentAiProduct = { name: '', category: '', price: 0 };
    var currentSourcingKeyword = '';

    window.LanderResearch = {
        openMetaAdLibrary: function(keyword) {
            keyword = keyword || document.getElementById('researchKeywordInput')?.value || '';
            keyword = keyword.trim();
            if (!keyword) {
                alert('Please enter a product name or keyword to search.');
                return;
            }
            var url = 'https://www.facebook.com/ads/library/?active_status=active&ad_type=all&country=BD&q=' + encodeURIComponent(keyword) + '&search_type=keyword_unordered&media_type=all';
            window.open(url, '_blank');
        },

        openGoogleTrends: function(keyword) {
            keyword = keyword || document.getElementById('researchKeywordInput')?.value || '';
            keyword = keyword.trim();
            if (!keyword) return;
            window.open('https://trends.google.com/trends/explore?geo=BD&q=' + encodeURIComponent(keyword), '_blank');
        },

        openTikTokSearch: function(keyword) {
            keyword = keyword || document.getElementById('researchKeywordInput')?.value || '';
            keyword = keyword.trim();
            if (!keyword) return;
            window.open('https://www.tiktok.com/search?q=' + encodeURIComponent(keyword), '_blank');
        },

        setNicheKeyword: function(keyword, category) {
            var input = document.getElementById('researchKeywordInput');
            if (input) input.value = keyword;
            var nameInput = document.getElementById('vault_product_name');
            if (nameInput && !nameInput.value) nameInput.value = keyword;
            var catInput = document.getElementById('vault_category');
            if (catInput && category) catInput.value = category;
            var catSelect = document.getElementById('sim_category_selector');
            if (catSelect && category) {
                catSelect.value = category;
                this.applyCategoryPreset(category);
            }
            this.openMetaAdLibrary(keyword);
        },

        applyCategoryPreset: function(catKey) {
            var select = document.getElementById('sim_category_selector');
            if (!select) return;
            var opt = select.options[select.selectedIndex];
            if (!opt) return;
            var rate = opt.getAttribute('data-rate');
            var pkg = opt.getAttribute('data-pkg');
            var cpa = opt.getAttribute('data-cpa');

            if (rate) {
                var elDel = document.getElementById('sim_del_rate');
                var elDelSlider = document.getElementById('sim_del_slider');
                if (elDel) elDel.value = rate;
                if (elDelSlider) elDelSlider.value = rate;
            }
            if (pkg) {
                var elPkg = document.getElementById('sim_pkg_cost');
                if (elPkg) elPkg.value = pkg;
            }
            if (cpa) {
                var elCpa = document.getElementById('sim_cpa');
                var elCpaSlider = document.getElementById('sim_cpa_slider');
                if (elCpa) elCpa.value = cpa;
                if (elCpaSlider) elCpaSlider.value = cpa;
            }
            this.calculateMargin();
        },

        syncSlider: function(inputId, sliderId) {
            var input = document.getElementById(inputId);
            var slider = document.getElementById(sliderId);
            if (input && slider) slider.value = input.value;
            this.calculateMargin();
        },

        syncInput: function(sliderId, inputId) {
            var slider = document.getElementById(sliderId);
            var input = document.getElementById(inputId);
            if (slider && input) input.value = slider.value;
            this.calculateMargin();
        },

        calculateMargin: function() {
            var buy = parseFloat(document.getElementById('sim_buy_price')?.value) || 0;
            var sell = parseFloat(document.getElementById('sim_sell_price')?.value) || 0;
            var cpa = parseFloat(document.getElementById('sim_cpa')?.value) || 0;
            var delRate = parseInt(document.getElementById('sim_del_rate')?.value, 10) || 80;
            var pkg = parseFloat(document.getElementById('sim_pkg_cost')?.value) || 30;

            var rtoRate = (100 - delRate) / 100;
            var avgRtoLoss = 100.0 * rtoRate;
            var totalCost = buy + cpa + pkg + avgRtoLoss;
            var netProfit = sell - totalCost;
            var marginPct = sell > 0 ? ((netProfit / sell) * 100).toFixed(1) : '0';
            var breakEvenCpa = Math.max(0, sell - buy - pkg - avgRtoLoss);

            // Winning Potential Score (0-100)
            var score = 40;
            if (marginPct >= 35) score += 25;
            else if (marginPct >= 20) score += 15;
            else if (marginPct < 10) score -= 15;

            if (delRate >= 85) score += 20;
            else if (delRate >= 75) score += 10;
            else score -= 10;

            if (breakEvenCpa >= 250) score += 15;
            else if (breakEvenCpa >= 150) score += 10;

            score = Math.max(10, Math.min(99, score));

            // Update UI elements
            var elProfit = document.getElementById('out_net_profit');
            var elMargin = document.getElementById('out_margin_pct');
            var elBreakEven = document.getElementById('out_breakeven_cpa');
            var elScore = document.getElementById('out_winning_score');
            var elBadge = document.getElementById('out_score_badge');

            if (elProfit) elProfit.innerText = '৳' + Math.round(netProfit);
            if (elMargin) elMargin.innerText = marginPct + '%';
            if (elBreakEven) elBreakEven.innerText = '৳' + Math.round(breakEvenCpa);
            if (elScore) elScore.innerText = score + '/100';

            if (elBadge) {
                if (score >= 80) {
                    elBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300';
                    elBadge.innerText = '🟢 Golden Winner';
                } else if (score >= 60) {
                    elBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300';
                    elBadge.innerText = '🟡 Good Potential';
                } else {
                    elBadge.className = 'px-2.5 py-0.5 rounded text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300';
                    elBadge.innerText = '🔴 High Risk';
                }
            }

            if (window.LanderResearchChart) {
                window.LanderResearchChart.updateDonut(buy, cpa, avgRtoLoss, netProfit, sell);
            }
            var hScore = document.getElementById('vault_winning_score');
            if (hScore) hScore.value = score;
        },

        openAiCopyModal: function(itemOrName, priceArg, catArg) {
            var modal = document.getElementById('aiCopyModal');
            if (!modal) return;
            if (typeof itemOrName === 'object' && itemOrName !== null) {
                currentAiProduct = {
                    name: itemOrName.product_name || 'উইনিং প্রোডাক্ট',
                    category: itemOrName.category || 'General',
                    price: itemOrName.target_selling_price || 990
                };
            } else {
                currentAiProduct = {
                    name: itemOrName || 'উইনিং প্রোডাক্ট',
                    category: catArg || 'General',
                    price: priceArg || 990
                };
            }
            this.regenerateAiCopy();
            modal.classList.remove('hidden');
        },

        closeAiCopyModal: function() {
            var modal = document.getElementById('aiCopyModal');
            if (modal) modal.classList.add('hidden');
        },

        regenerateAiCopy: function() {
            if (!window.LanderResearchAiCopy) return;
            var res = window.LanderResearchAiCopy.generate(currentAiProduct.name, currentAiProduct.category, currentAiProduct.price);
            
            var elTitle = document.getElementById('ai_copy_prod_title');
            if (elTitle) elTitle.innerText = currentAiProduct.name + ' (' + currentAiProduct.category + ') - ৳' + currentAiProduct.price;

            var elHooks = document.getElementById('ai_hooks_content');
            if (elHooks) {
                elHooks.innerHTML = '<div class="p-2 bg-white rounded border border-indigo-100 font-medium">🎯 <b>হুক ১ (Pain Point):</b> ' + res.hook1 + '</div>' +
                                    '<div class="p-2 bg-white rounded border border-indigo-100 font-medium">🔥 <b>হুক ২ (FOMO):</b> ' + res.hook2 + '</div>' +
                                    '<div class="p-2 bg-white rounded border border-indigo-100 font-medium">⚡ <b>হুক ৩ (Demo):</b> ' + res.hook3 + '</div>';
            }

            var elFb = document.getElementById('ai_ad_copy_content');
            if (elFb) elFb.innerText = res.facebookCopy;

            var elWa = document.getElementById('ai_wa_script_content');
            if (elWa) elWa.innerText = res.whatsappScript;

            var elSb = document.getElementById('ai_storyboard_content');
            if (elSb) elSb.innerText = res.videoStoryboard || '';
        },

        copyGeneratedSection: function(elementId, btnElement) {
            this.copyToClipboard(elementId, btnElement);
        },

        copyToClipboard: function(elementId, btnElement) {
            var el = document.getElementById(elementId);
            if (!el) return;
            navigator.clipboard.writeText(el.innerText || el.textContent).then(function() {
                var oldHtml = btnElement ? btnElement.innerHTML : '';
                if (btnElement) {
                    btnElement.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i> কপি হয়েছে!';
                    setTimeout(function() { btnElement.innerHTML = oldHtml; }, 2000);
                }
            });
        },

        openSourcingModal: function(item, priceArg) {
            if (window.LanderResearchSourcing) {
                window.LanderResearchSourcing.openModal(item, priceArg);
            }
        },
        filterVault: function(statusVal) {
            var cards = document.querySelectorAll('.vault-product-card');
            var count = 0;
            cards.forEach(function(c) {
                var ok = !statusVal || (c.dataset.status || '') === statusVal;
                c.style.display = ok ? '' : 'none';
                if (ok) count++;
            });
            var lbl = document.getElementById('vaultCountLabel');
            if (lbl) lbl.textContent = count + ' টি প্রোডাক্ট ট্র্যাকিংয়ে রয়েছে';
        },

        closeSourcingModal: function() {
            if (window.LanderResearchSourcing) {
                window.LanderResearchSourcing.closeModal();
            }
        },

        openChawkbazarSearch: function() {
            if (window.LanderResearchSourcing) window.LanderResearchSourcing.openChawkbazar(currentSourcingKeyword);
        },

        open1688Search: function() {
            if (window.LanderResearchSourcing) window.LanderResearchSourcing.open1688(currentSourcingKeyword);
        },

        openAlibabaSearch: function() {
            if (window.LanderResearchSourcing) window.LanderResearchSourcing.openAlibaba(currentSourcingKeyword);
        },

        openDarazSearch: function() {
            if (window.LanderResearchSourcing) window.LanderResearchSourcing.openDaraz(currentSourcingKeyword);
        },

        // Delegations to LanderResearchVault
        openSaveModal: function(editData) {
            if (window.LanderResearchVault) window.LanderResearchVault.openSaveModal(editData);
        },
        closeSaveModal: function() {
            if (window.LanderResearchVault) window.LanderResearchVault.closeSaveModal();
        },
        deleteResearch: function(id) {
            if (window.LanderResearchVault) window.LanderResearchVault.deleteResearch(id);
        },
        createLandingPageForWinner: function(productName, sellPrice) {
            if (window.LanderResearchVault) window.LanderResearchVault.createLandingPageForWinner(productName, sellPrice);
        },
        copyWhatsAppFeasibilityReport: function() {
            if (window.LanderResearchVault) window.LanderResearchVault.copyWhatsAppFeasibilityReport();
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        var kwInput = document.getElementById('researchKeywordInput');
        if (kwInput) {
            kwInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    window.LanderResearch.openMetaAdLibrary();
                }
            });
        }
        window.LanderResearch.calculateMargin();
    });
})();
