/**
 * SVG Donut Chart Engine for Unit Economics Simulator
 * Modular sub-module (< 100 lines, Rule 3)
 */
(function() {
    'use strict';

    window.LanderResearchChart = {
        updateDonut: function(buy, cpa, rtoLoss, profit, sellPrice) {
            var total = buy + cpa + rtoLoss + Math.max(0, profit);
            if (total <= 0) total = 1;

            var pBuy = (buy / total) * 100;
            var pCpa = (cpa / total) * 100;
            var pRto = (rtoLoss / total) * 100;
            var pProfit = (Math.max(0, profit) / total) * 100;

            var elBuy = document.getElementById('donut_buy');
            var elCpa = document.getElementById('donut_cpa');
            var elRto = document.getElementById('donut_rto');
            var elProfit = document.getElementById('donut_profit');
            var elCenter = document.getElementById('donut_center_pct');

            // Circumference of SVG circle with r=15.915 is exactly 100 (2 * pi * 15.915)
            var offset = 0;
            if (elBuy) {
                elBuy.setAttribute('stroke-dasharray', pBuy.toFixed(1) + ' ' + (100 - pBuy).toFixed(1));
                elBuy.setAttribute('stroke-dashoffset', (-offset).toFixed(1));
            }
            offset += pBuy;

            if (elCpa) {
                elCpa.setAttribute('stroke-dasharray', pCpa.toFixed(1) + ' ' + (100 - pCpa).toFixed(1));
                elCpa.setAttribute('stroke-dashoffset', (-offset).toFixed(1));
            }
            offset += pCpa;

            if (elRto) {
                elRto.setAttribute('stroke-dasharray', pRto.toFixed(1) + ' ' + (100 - pRto).toFixed(1));
                elRto.setAttribute('stroke-dashoffset', (-offset).toFixed(1));
            }
            offset += pRto;

            if (elProfit) {
                elProfit.setAttribute('stroke-dasharray', pProfit.toFixed(1) + ' ' + (100 - pProfit).toFixed(1));
                elProfit.setAttribute('stroke-dashoffset', (-offset).toFixed(1));
            }

            if (elCenter) {
                var marginPct = sellPrice > 0 ? ((profit / sellPrice) * 100).toFixed(0) : '0';
                elCenter.innerText = marginPct + '%';
            }

            // Update legends
            var lBuy = document.getElementById('leg_buy_val');
            var lCpa = document.getElementById('leg_cpa_val');
            var lRto = document.getElementById('leg_rto_val');
            var lProfit = document.getElementById('leg_profit_val');

            if (lBuy) lBuy.innerText = '৳' + Math.round(buy);
            if (lCpa) lCpa.innerText = '৳' + Math.round(cpa);
            if (lRto) lRto.innerText = '৳' + Math.round(rtoLoss);
            if (lProfit) lProfit.innerText = '৳' + Math.round(profit);
        }
    };
})();
