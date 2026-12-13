/**
 * Reverse Profit Goal Planner Engine
 * Sub-module (< 110 lines, Rule 3 compliant)
 */
(function() {
    'use strict';

    window.LanderReversePlanner = {
        calculate: function() {
            var goal = parseFloat(document.getElementById('plan_monthly_profit')?.value) || 100000;
            var sellPrice = parseFloat(document.getElementById('sim_sell_price')?.value) || 650;
            var buyPrice = parseFloat(document.getElementById('sim_buy_price')?.value) || 250;
            var cpa = parseFloat(document.getElementById('sim_cpa')?.value) || 120;
            var delRate = parseInt(document.getElementById('sim_del_rate')?.value, 10) || 85;
            var pkg = parseFloat(document.getElementById('sim_pkg_cost')?.value) || 30;

            var rtoRate = (100 - delRate) / 100;
            var avgRtoLoss = 100.0 * rtoRate;
            var netProfitPerOrder = Math.max(1, sellPrice - buyPrice - cpa - pkg - avgRtoLoss);

            var totalOrdersNeeded = Math.ceil(goal / netProfitPerOrder);
            var dailyOrdersNeeded = Math.ceil(totalOrdersNeeded / 30);
            var dailyAdBudgetBdt = Math.round(dailyOrdersNeeded * cpa);
            var dailyAdBudgetUsd = (dailyAdBudgetBdt / 135).toFixed(1);
            var rotationStockCapital = Math.round((totalOrdersNeeded / 2) * buyPrice);
            var totalRevenue = Math.round(totalOrdersNeeded * sellPrice);

            // Update UI elements
            var elDailyOrd = document.getElementById('plan_out_daily_orders');
            var elTotalOrd = document.getElementById('plan_out_total_orders');
            var elAdBdt = document.getElementById('plan_out_daily_ad_bdt');
            var elAdUsd = document.getElementById('plan_out_daily_ad_usd');
            var elStock = document.getElementById('plan_out_stock_capital');
            var elRev = document.getElementById('plan_out_total_revenue');
            var elNetUnit = document.getElementById('plan_out_net_unit');

            if (elDailyOrd) elDailyOrd.innerText = dailyOrdersNeeded + ' টি';
            if (elTotalOrd) elTotalOrd.innerText = totalOrdersNeeded + ' টি পার্সেল';
            if (elAdBdt) elAdBdt.innerText = '৳' + dailyAdBudgetBdt;
            if (elAdUsd) elAdUsd.innerText = '$' + dailyAdBudgetUsd + '/দিন';
            if (elStock) elStock.innerText = '৳' + rotationStockCapital.toLocaleString();
            if (elRev) elRev.innerText = '৳' + totalRevenue.toLocaleString();
            if (elNetUnit) elNetUnit.innerText = '৳' + Math.round(netProfitPerOrder);
        },

        setGoal: function(amount) {
            var el = document.getElementById('plan_monthly_profit');
            if (el) el.value = amount;
            this.calculate();
        },

        switchTab: function(tabName) {
            var unitPanel = document.getElementById('sim_unit_panel');
            var planPanel = document.getElementById('sim_planner_panel');
            var btnUnit = document.getElementById('tab_btn_unit');
            var btnPlan = document.getElementById('tab_btn_planner');

            if (tabName === 'planner') {
                if (unitPanel) unitPanel.classList.add('hidden');
                if (planPanel) planPanel.classList.remove('hidden');
                if (btnPlan) {
                    btnPlan.className = 'px-3 py-1.5 rounded-lg bg-orange-600 text-white font-bold text-xs shadow-xs cursor-pointer';
                }
                if (btnUnit) {
                    btnUnit.className = 'px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer';
                }
                this.calculate();
            } else {
                if (planPanel) planPanel.classList.add('hidden');
                if (unitPanel) unitPanel.classList.remove('hidden');
                if (btnUnit) {
                    btnUnit.className = 'px-3 py-1.5 rounded-lg bg-orange-600 text-white font-bold text-xs shadow-xs cursor-pointer';
                }
                if (btnPlan) {
                    btnPlan.className = 'px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer';
                }
            }
        },

        copyPlanReport: function() {
            var goal = document.getElementById('plan_monthly_profit')?.value || '100000';
            var dailyOrd = document.getElementById('plan_out_daily_orders')?.innerText || '0 টি';
            var totalOrd = document.getElementById('plan_out_total_orders')?.innerText || '0 টি';
            var adUsd = document.getElementById('plan_out_daily_ad_usd')?.innerText || '$0';
            var stock = document.getElementById('plan_out_stock_capital')?.innerText || '৳0';
            var rev = document.getElementById('plan_out_total_revenue')?.innerText || '৳0';

            var report = '🎯 *উইনিং প্রোডাক্ট মাসিক প্রফিট গোল রোডম্যাপ*\n' +
                         '━━━━━━━━━━━━━━━━━━━━\n' +
                         '💰 টার্গেট মাসিক লাভ: *৳' + Number(goal).toLocaleString() + '*\n' +
                         '📦 দৈনিক ডেলিভারি টার্গেট: *' + dailyOrd + '*\n' +
                         '📦 মাসে মোট ডেলিভারি: *' + totalOrd + '*\n' +
                         '💸 ফেসবুক দৈনিক অ্যাড বাজেট: *' + adUsd + '*\n' +
                         '🏷️ ১৫ দিনের চক্রীয় ইনভেন্টরি ক্যাপিটাল: *' + stock + '*\n' +
                         '💵 মাসিক সম্ভাব্য গ্রস সেলস: *' + rev + '*\n' +
                         '━━━━━━━━━━━━━━━━━━━━\n' +
                         '💡 _KhajuraBazar AI Reverse Profit Planner_';

            navigator.clipboard.writeText(report).then(function() {
                alert('টার্গেট প্রফিট রোডম্যাপ ক্লিপবোর্ডে কপি হয়েছে! যে কারো সাথে শেয়ার করতে পারেন।');
            });
        }
    };
})();
