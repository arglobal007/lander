/**
 * Winner Vault & WhatsApp Report Manager
 * Modular sub-module (< 120 lines, Rule 3)
 */
(function() {
    'use strict';

    window.LanderResearchVault = {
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
        },

        copyWhatsAppFeasibilityReport: function() {
            var kw = document.getElementById('researchKeywordInput')?.value || 'New Winning Product';
            var buy = document.getElementById('sim_buy_price')?.value || '0';
            var sell = document.getElementById('sim_sell_price')?.value || '0';
            var cpa = document.getElementById('sim_cpa')?.value || '0';
            var del = document.getElementById('sim_del_rate')?.value || '80';
            var profit = document.getElementById('out_net_profit')?.innerText || '৳0';
            var margin = document.getElementById('out_margin_pct')?.innerText || '0%';
            var score = document.getElementById('out_winning_score')?.innerText || '0/100';

            var report = '📊 *উইনিং প্রোডাক্ট ফিজিবিলিটি ও মার্জিন রিপোর্ট*\n' +
                         '━━━━━━━━━━━━━━━━━━━━\n' +
                         '📦 প্রোডাক্ট: *' + kw + '*\n' +
                         '💰 বিক্রয়মূল্য: ৳' + sell + '\n' +
                         '🏷️ পাইকারি ক্রয়মূল্য: ৳' + buy + '\n' +
                         '🎯 টার্গেট অ্যাড খরচ (CPA): ৳' + cpa + '\n' +
                         '🚚 কুরিয়ার ডেলিভারি রেট: ' + del + '%\n' +
                         '────────────────────\n' +
                         '💵 নিট পকেট লাভ (অর্ডার প্রতি): *' + profit + '*\n' +
                         '📈 প্রফিট মার্জিন: *' + margin + '*\n' +
                         '🏆 উইনার স্কোর: *' + score + '*\n' +
                         '━━━━━━━━━━━━━━━━━━━━\n' +
                         '💡 _Generated via KhajuraBazar Research Intelligence_';

            navigator.clipboard.writeText(report).then(function() {
                alert('হোয়াটসঅ্যাপ ফিজিবিলিটি রিপোর্ট ক্লিপবোর্ডে কপি হয়েছে! যে কারো সাথে শেয়ার করুন।');
            }).catch(function() {
                alert('ক্লিপবোর্ডে কপি করতে সমস্যা হয়েছে।');
            });
        }
    };
})();
