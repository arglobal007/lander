<?php
declare(strict_types=1);

/**
 * Superadmin Tenant Management Modals & Client Actions
 * Includes New Store Modal, Edit Store Modal, and Client Action Helpers
 * Line limit: < 200 lines (Rule 3 compliant)
 * @version 2.0.0
 */
?>

<!-- Modal: New Store -->
<div id="modalNewTenant" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4 hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-store text-amber-400"></i> নতুন স্টোর ও মার্চেন্ট অ্যাডমিন তৈরি করুন
            </h3>
            <button type="button" onclick="document.getElementById('modalNewTenant').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="create_tenant">
            <div>
                <label for="new_tenant_name" class="block text-[11px] font-semibold text-slate-400 mb-1">বিজনেস / স্টোরের নাম (Store Name) *</label>
                <input type="text" id="new_tenant_name" name="name" required placeholder="যেমন: SK Kids Mart বা আয়ান শপ" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="new_tenant_subdomain" class="block text-[11px] font-semibold text-slate-400 mb-1">সাবডোমেইন (Subdomain) *</label>
                    <input type="text" id="new_tenant_subdomain" name="subdomain" required placeholder="যেমন: skkidsmart" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <p class="text-[10px] text-slate-500 mt-0.5">.khajurabazar.store যুক্ত হবে</p>
                </div>
                <div>
                    <label for="new_tenant_custom_domain" class="block text-[11px] font-semibold text-slate-400 mb-1">কাস্টম ডোমেইন (ঐচ্ছিক)</label>
                    <input type="text" id="new_tenant_custom_domain" name="custom_domain" placeholder="যেমন: skkidsmart.com" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <p class="text-[10px] text-slate-500 mt-0.5">মালিকের নিজস্ব ডোমেইন</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="new_tenant_admin_name" class="block text-[11px] font-semibold text-slate-400 mb-1">বিজনেস ওনার / অ্যাডমিনের নাম *</label>
                    <input type="text" id="new_tenant_admin_name" name="admin_name" required placeholder="যেমন: সুখদেব পাল" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="new_tenant_phone" class="block text-[11px] font-semibold text-slate-400 mb-1">মোবাইল নম্বর</label>
                    <input type="text" id="new_tenant_phone" name="phone" placeholder="017XXXXXXXX" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="new_tenant_admin_email" class="block text-[11px] font-semibold text-slate-400 mb-1">অ্যাডমিন ইমেইল *</label>
                    <input type="email" id="new_tenant_admin_email" name="admin_email" required placeholder="owner@gmail.com" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="new_tenant_admin_password" class="block text-[11px] font-semibold text-slate-400 mb-1">অ্যাডমিন পাসওয়ার্ড *</label>
                    <input type="text" id="new_tenant_admin_password" name="admin_password" required placeholder="লগইন পাসওয়ার্ড লিখুন" value="pass<?= rand(100000, 999999) ?>" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-amber-300 font-mono focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalNewTenant').classList.add('hidden')" class="flex-1 py-2 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:text-white">বাতিল</button>
                <button type="submit" class="flex-1 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-md">✓ স্টোর তৈরি করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Store -->
<div id="modalEditTenant" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4 hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-amber-400"></i> স্টোর ও অ্যাডমিন তথ্য পরিবর্তন
            </h3>
            <button type="button" onclick="document.getElementById('modalEditTenant').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="update_tenant">
            <input type="hidden" name="tenant_id" id="edit_tenant_id" value="">
            <div>
                <label for="edit_name" class="block text-[11px] font-semibold text-slate-400 mb-1">স্টোরের নাম (Store Name) *</label>
                <input type="text" name="name" id="edit_name" required class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_subdomain" class="block text-[11px] font-semibold text-slate-400 mb-1">সাবডোমেইন *</label>
                    <input type="text" name="subdomain" id="edit_subdomain" required class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="edit_custom_domain" class="block text-[11px] font-semibold text-slate-400 mb-1">কাস্টম ডোমেইন</label>
                    <input type="text" name="custom_domain" id="edit_custom_domain" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_admin_name" class="block text-[11px] font-semibold text-slate-400 mb-1">ওনার / অ্যাডমিনের নাম *</label>
                    <input type="text" name="admin_name" id="edit_admin_name" required class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none">
                </div>
                <div>
                    <label for="edit_phone" class="block text-[11px] font-semibold text-slate-400 mb-1">মোবাইল নম্বর</label>
                    <input type="text" name="phone" id="edit_phone" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_admin_email" class="block text-[11px] font-semibold text-slate-400 mb-1">অ্যাডমিন ইমেইল *</label>
                    <input type="email" name="admin_email" id="edit_admin_email" required class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none">
                </div>
                <div>
                    <label for="edit_admin_password" class="block text-[11px] font-semibold text-slate-400 mb-1">নতুন পাসওয়ার্ড (ঐচ্ছিক)</label>
                    <input type="text" name="admin_password" id="edit_admin_password" placeholder="খালি রাখলে আগেরটি থাকবে" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-amber-300 font-mono focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_status" class="block text-[11px] font-semibold text-slate-400 mb-1">স্ট্যাটাস (Status)</label>
                    <select name="status" id="edit_status" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none">
                        <option value="active">Active (সক্রিয়)</option>
                        <option value="suspended">Suspended (স্থগিত)</option>
                    </select>
                </div>
                <div>
                    <label for="edit_plan" class="block text-[11px] font-semibold text-slate-400 mb-1">সাবস্ক্রিপশন প্ল্যান</label>
                    <select name="plan" id="edit_plan" class="w-full text-xs px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none">
                        <option value="pro">Pro</option>
                        <option value="enterprise">Enterprise</option>
                        <option value="starter">Starter</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalEditTenant').classList.add('hidden')" class="flex-1 py-2 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:text-white">বাতিল</button>
                <button type="submit" class="flex-1 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-md">✓ তথ্য সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/tenant_guide_and_delete_modals.php'; ?>

<script>
function showToast(msg) {
    const t = document.getElementById('toastMessage');
    document.getElementById('toastText').innerText = msg;
    t.classList.remove('hidden');
    setTimeout(() => t.classList.add('hidden'), 3000);
}

function copyCredentials(name, owner, email, subdomain, btn, evt) {
    const text = `🛍️ স্টোর: ${name}\n👤 ওনার / অ্যাডমিন: ${owner}\n🔗 অ্যাডমিন লগইন লিংক: https://khajurabazar.store/admin/login.php\n📧 লগইন ইমেইল: ${email}\n🌐 স্টোর ওয়েবসাইট: https://${subdomain}.khajurabazar.store`;
    if (typeof window.copyToClipboard === 'function') {
        window.copyToClipboard(text, btn || 'লগইন লিংক ও ক্রেডেনশিয়াল কপি হয়েছে!', evt);
    } else if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('লগইন লিংক ও ক্রেডেনশিয়াল কপি হয়েছে!');
        }).catch(() => {
            alert(text);
        });
    } else {
        alert(text);
    }
}

function openEditTenant(tenant) {
    document.getElementById('edit_tenant_id').value = tenant.id || '';
    document.getElementById('edit_name').value = tenant.name || '';
    document.getElementById('edit_admin_name').value = tenant.admin_name || '';
    document.getElementById('edit_subdomain').value = tenant.subdomain || '';
    document.getElementById('edit_custom_domain').value = tenant.custom_domain || '';
    document.getElementById('edit_admin_email').value = tenant.admin_email || '';
    document.getElementById('edit_phone').value = tenant.phone || '';
    if (document.getElementById('edit_status')) document.getElementById('edit_status').value = tenant.status || 'active';
    if (document.getElementById('edit_plan')) document.getElementById('edit_plan').value = tenant.plan || 'pro';
    document.getElementById('edit_admin_password').value = '';
    document.getElementById('modalEditTenant').classList.remove('hidden');
}

function confirmDeleteTenant(id, name) {
    document.getElementById('delete_tenant_id').value = id;
    document.getElementById('delete_tenant_name').innerText = name + ' (#' + id + ')';
    document.getElementById('modalDeleteTenant').classList.remove('hidden');
}

function activateTenantStock(tenantId) {
    if (!confirm('আপনি কি এই স্টোরের সকল পণ্যের স্টক সক্রিয় (৫০ ইউনিট) করতে চান?')) return;
    const fd = new FormData();
    fd.append('csrf_token', '<?= superadmin_csrf_token() ?>');
    fd.append('action', 'activate_stock');
    fd.append('tenant_id', tenantId);
    fetch('api_hostinger.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            showToast(res.message);
            if (res.success) {
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch(err => alert('ত্রুটি: ' + err.message));
}
</script>
