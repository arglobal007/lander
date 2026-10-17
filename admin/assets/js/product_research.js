/**
 * Lander Product Research & Winning Hunter Engine
 * Client-Side Calculator, Meta Ad Library Spy & Winner Vault Manager
 * Strictly < 230 lines (FAANG Modular Rule 3)
 */
(function() {
    'use strict';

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
            var url = 'https://trends.google.com/trends/explore?geo=BD&q=' + encodeURIComponent(keyword);
            window.open(url, '_blank');
        },

        openTikTokSearch: function(keyword) {
            keyword = keyword || document.getElementById('researchKeywordInput')?.value || '';
            keyword = keyword.trim();
            if (!keyword) return;
            var url = 'https://www.tiktok.com/search?q=' + encodeURIComponent(keyword);
            window.open(url, '_blank');
        },

        setNicheKeyword: function(keyword, category) {
            var input = document.getElementById('researchKeywordInput');
            if (input) input.value = keyword;
            var nameInput = document.getElementById('vault_product_name');
            if (nameInput && !nameInput.value) nameInput.value = keyword;
            var catInput = document.getElementById('vault_category');
            if (catInput && category) catInput.value = category;
            this.openMetaAdLibrary(keyword);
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

            // Compute Lander Winning Potential Score (0-100)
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
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300';
                    elBadge.innerText = '🟢 Golden Winner';
                } else if (score >= 60) {
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300';
                    elBadge.innerText = '🟡 Good Potential';
                } else {
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300';
                    elBadge.innerText = '🔴 High Risk';
                }
            }

            // Sync hidden inputs for vault save
            var hScore = document.getElementById('vault_winning_score');
            if (hScore) hScore.value = score;
        },

        openSaveModal: function(editData) {
            var modal = document.getElementById('saveWinnerModal');
            if (!modal) return;

            var f = document.getElementById('saveWinnerForm');
            if (f) f.reset();

            var kw = document.getElementById('researchKeywordInput')?.value || '';
            var buy = document.getElementById('sim_buy_price')?.value || '';
            var sell = document.getElementById('sim_sell_price')?.value || '';
            var cpa = document.getElementById('sim_cpa')?.value || '';
            var del = document.getElementById('sim_del_rate')?.value || '80';
            var score = document.getElementById('vault_winning_score')?.value || '65';

            if (editData) {
                document.getElementById('vault_id').value = editData.id || 0;
                document.getElementById('vault_product_name').value = editData.product_name || '';
                document.getElementById('vault_keyword').value = editData.keyword || '';
                document.getElementById('vault_category').value = editData.category || 'General';
                document.getElementById('vault_buy_price').value = editData.target_buying_price || 0;
                document.getElementById('vault_sell_price').value = editData.target_selling_price || 0;
                document.getElementById('vault_cpa').value = editData.target_cpa || 0;
                document.getElementById('vault_delivery_rate').value = editData.delivery_rate || 80;
                document.getElementById('vault_status').value = editData.status || 'idea';
                document.getElementById('vault_notes').value = editData.competitor_notes || '';
            } else {
                document.getElementById('vault_id').value = 0;
                document.getElementById('vault_product_name').value = kw;
                document.getElementById('vault_keyword').value = kw;
                document.getElementById('vault_buy_price').value = buy;
                document.getElementById('vault_sell_price').value = sell;
                document.getElementById('vault_cpa').value = cpa;
                document.getElementById('vault_delivery_rate').value = del;
                document.getElementById('vault_status').value = 'validated';
                document.getElementById('vault_winning_score').value = score;
            }

            modal.classList.remove('hidden');
        },

        closeSaveModal: function() {
            var modal = document.getElementById('saveWinnerModal');
            if (modal) modal.classList.add('hidden');
        },

        deleteResearch: function(id) {
            if (!confirm('Are you sure you want to remove this product research from your vault?')) return;
            var form = new FormData();
            form.append('action', 'delete');
            form.append('id', id);

            fetch('product_research.php', { method: 'POST', body: form })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success) {
                        window.location.reload();
                    } else {
                        alert(res.message || 'Failed to delete');
                    }
                })
                .catch(function(err) { alert('Request failed: ' + err); });
        },

        createLandingPageForWinner: function(productName, sellPrice) {
            var url = 'edit_landing_page.php?mode=create&title=' + encodeURIComponent(productName) + '&price=' + encodeURIComponent(sellPrice);
            window.location.href = url;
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
        var simInputs = ['sim_buy_price', 'sim_sell_price', 'sim_cpa', 'sim_del_rate', 'sim_pkg_cost'];
        simInputs.forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('input', function() { window.LanderResearch.calculateMargin(); });
        });
        window.LanderResearch.calculateMargin();
    });
})();
