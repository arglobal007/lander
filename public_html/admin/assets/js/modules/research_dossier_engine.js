/**
 * Deep Product Intelligence Dossier Client Engine
 * Sub-module (< 130 lines, Rule 3 compliant)
 */
(function() {
    'use strict';

    var currentDossier = null;

    window.LanderResearchDossier = {
        openDossier: function(keyword, category) {
            keyword = keyword || document.getElementById('researchKeywordInput')?.value || 'বেবি ডায়াপার';
            category = category || document.getElementById('sim_category_selector')?.value || 'Baby Care';
            keyword = keyword.trim();

            var modal = document.getElementById('researchDossierModal');
            if (!modal) return;

            var url = 'product_research.php?action=dossier&q=' + encodeURIComponent(keyword) + '&cat=' + encodeURIComponent(category);
            fetch(url)
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success && res.data) {
                        window.LanderResearchDossier.render(res.data);
                        modal.classList.remove('hidden');
                    } else {
                        alert('ডসিয়ার ডাটা লোড করতে সমস্যা হয়েছে।');
                    }
                })
                .catch(function(err) {
                    alert('নেটওয়ার্ক সমস্যার কারণে ডসিয়ার লোড হয়নি: ' + err);
                });
        },

        closeDossierModal: function() {
            var modal = document.getElementById('researchDossierModal');
            if (modal) modal.classList.add('hidden');
        },

        render: function(d) {
            currentDossier = d;

            var elTitle = document.getElementById('dossier_product_title');
            var elCat = document.getElementById('dossier_category_badge');
            var elDemand = document.getElementById('dossier_demand_status');
            var elPeak = document.getElementById('dossier_peak_months');
            var elActive = document.getElementById('dossier_active_ads');
            var elSpend = document.getElementById('dossier_ad_spend');
            var elWhole = document.getElementById('dossier_wholesale_range');
            var elAdv = document.getElementById('dossier_logistics_advisory');

            if (elTitle) elTitle.innerText = d.product_name;
            if (elCat) elCat.innerText = d.category;
            if (elDemand) elDemand.innerText = d.demand_status;
            if (elPeak) elPeak.innerText = d.peak_months;
            if (elActive) elActive.innerText = d.active_ads_est;
            if (elSpend) elSpend.innerText = d.avg_ad_spend;
            if (elWhole) elWhole.innerText = 'পাইকারি: ' + d.wholesale_range;
            if (elAdv) elAdv.innerText = d.logistics_advisory;

            // Render Bundle Rows
            var tbody = document.getElementById('dossier_bundle_rows');
            if (tbody) {
                var rowsHtml = '';
                (d.retail_bundles || []).forEach(function(b) {
                    rowsHtml += '<tr>' +
                        '<td class="px-1.5 sm:px-2 py-2 font-bold text-slate-800">' + b.bundle + '</td>' +
                        '<td class="px-1.5 sm:px-2 py-2 text-right font-mono font-bold text-slate-900">৳' + b.retail + '</td>' +
                        '<td class="px-1.5 sm:px-2 py-2 text-right font-mono text-slate-600">৳' + b.wholesale + '</td>' +
                        '<td class="px-1.5 sm:px-2 py-2 text-right font-mono text-orange-600">৳' + b.cpa + '</td>' +
                        '<td class="px-1.5 sm:px-2 py-2 text-right font-mono font-bold text-emerald-600">৳' + b.net_profit + '</td>' +
                    '</tr>';
                });
                tbody.innerHTML = rowsHtml;
            }

            // Render Markets List
            var mList = document.getElementById('dossier_markets_list');
            if (mList) {
                var mHtml = '';
                (d.wholesale_markets || []).forEach(function(m) {
                    mHtml += '<div class="p-2 bg-white rounded-lg border border-amber-200/50">' +
                        '<div class="font-bold text-slate-800 flex items-center gap-1">🏢 ' + m.name + '</div>' +
                        '<div class="text-[10px] text-amber-800 font-medium mt-0.5">📍 ' + m.location + '</div>' +
                        '<div class="text-[10px] text-slate-600 mt-0.5">📦 ' + m.items + '</div>' +
                    '</div>';
                });
                mList.innerHTML = mHtml;
            }

            // Render Negotiation Tips
            var tList = document.getElementById('dossier_tips_list');
            if (tList) {
                var tHtml = '';
                (d.negotiation_tips || []).forEach(function(tip) {
                    tHtml += '<li>' + tip + '</li>';
                });
                tList.innerHTML = tHtml;
            }

            // Render Top BD Competitors Watchlist
            var cList = document.getElementById('dossier_competitors_list');
            if (cList) {
                var cHtml = '';
                (d.top_competitors || []).forEach(function(comp) {
                    var adLibUrl = 'https://www.facebook.com/ads/library/?active_status=active&ad_type=all&country=BD&q=' + encodeURIComponent(comp) + '&search_type=keyword_unordered&media_type=all';
                    cHtml += '<div class="flex items-center justify-between p-2 bg-white rounded-lg border border-purple-200/60 shadow-2xs">' +
                        '<span class="font-bold text-slate-800 flex items-center gap-1.5"><i class="fa-solid fa-store text-purple-600"></i>' + comp + '</span>' +
                        '<a href="' + adLibUrl + '" target="_blank" class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 hover:bg-purple-100 font-bold text-[10px] border border-purple-200 flex items-center gap-1 transition">' +
                        '<i class="fa-brands fa-facebook"></i> মেটা অ্যাডস</a>' +
                    '</div>';
                });
                cList.innerHTML = cHtml;
            }
        },

        applyToSimulator: function() {
            if (!currentDossier || !currentDossier.simulator_preset) return;
            var p = currentDossier.simulator_preset;

            var elBuy = document.getElementById('sim_buy_price');
            var elBuyS = document.getElementById('sim_buy_slider');
            var elSell = document.getElementById('sim_sell_price');
            var elSellS = document.getElementById('sim_sell_slider');
            var elCpa = document.getElementById('sim_cpa');
            var elCpaS = document.getElementById('sim_cpa_slider');
            var elDel = document.getElementById('sim_del_rate');
            var elDelS = document.getElementById('sim_del_slider');
            var elPkg = document.getElementById('sim_pkg_cost');

            if (elBuy) elBuy.value = p.buy;
            if (elBuyS) elBuyS.value = p.buy;
            if (elSell) elSell.value = p.sell;
            if (elSellS) elSellS.value = p.sell;
            if (elCpa) elCpa.value = p.cpa;
            if (elCpaS) elCpaS.value = p.cpa;
            if (elDel) elDel.value = p.del;
            if (elDelS) elDelS.value = p.del;
            if (elPkg) elPkg.value = p.pkg;

            if (window.LanderResearch) {
                window.LanderResearch.calculateMargin();
            }

            this.closeDossierModal();
            alert('সিমুলেটরে ' + currentDossier.product_name + '-এর টার্গেট প্রাইজ ও কুরিয়ার ডাটা সফলভাবে সেট করা হয়েছে!');
        }
    };
})();
