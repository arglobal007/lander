/**
 * Sector: Pixel & Tracking Profiles Hub Client Engine
 * @version 1.0.0
 */
var profiles = window.trackingProfilesData || [];
var profileToDeleteId = null;

function escHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function renderProfiles(list = profiles) {
    const container = document.getElementById('profileListContainer');
    const badge = document.getElementById('profileCountBadge');
    if (badge) badge.textContent = list.length;
    if (!container) return;

    if (list.length === 0) {
        container.innerHTML = `
            <div class="col-span-full p-12 text-center bg-white rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl"><i class="fa-solid fa-folder-open"></i></div>
                <p class="text-sm font-bold text-slate-600">কোনো ট্র্যাকিং প্রোফাইল পাওয়া যায়নি।</p>
                <a href="manage_tracking_profile.php" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-orange-600 text-white text-xs font-bold hover:bg-orange-700 transition shadow-xs">+ নতুন প্রোফাইল যোগ করুন</a>
            </div>`;
        return;
    }

    container.innerHTML = list.map(p => {
        const metaBadge = p.platforms.meta 
            ? `<span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1" title="Meta CAPI Active"><i class="fa-brands fa-facebook"></i> Meta</span>` 
            : `<span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-400 opacity-60 flex items-center gap-1"><i class="fa-brands fa-facebook"></i> Off</span>`;
        const googleBadge = p.platforms.google 
            ? `<span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1" title="Google Active"><i class="fa-brands fa-google"></i> Google</span>` 
            : '';
        const tiktokBadge = p.platforms.tiktok 
            ? `<span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-slate-900 text-white flex items-center gap-1" title="TikTok Active"><i class="fa-brands fa-tiktok"></i> TikTok</span>` 
            : '';

        const testCodeBadge = p.test_event_code 
            ? `<div class="text-[10px] font-mono text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200/80 font-bold flex items-center gap-1"><i class="fa-solid fa-flask text-[9px]"></i> Test: <span class="select-all font-black">${escHtml(p.test_event_code)}</span></div>` 
            : '';

        const pixelSnippet = p.pixel_id 
            ? `<div class="space-y-1.5">
                <div class="text-[11px] font-mono text-slate-600 font-bold flex items-center justify-between bg-slate-50 px-2 py-1 rounded-lg border border-slate-200/60 flex-wrap gap-1">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-hashtag text-[10px] text-orange-500"></i> Pixel: <span class="text-slate-900 select-all font-black">${escHtml(p.pixel_id)}</span></span>
                    ${testCodeBadge}
                </div>
               </div>`
            : `<div class="text-[11px] text-slate-400 font-medium italic">কোনো পিক্সেল আইডি নেই</div>`;

        return `
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs hover:shadow-md transition flex flex-col justify-between gap-4 group">
                <div class="space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[10px] font-black font-mono px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200/60">ID #${Number(p.id)}</span>
                        <div class="flex items-center gap-1.5 flex-wrap">${metaBadge}${googleBadge}${tiktokBadge}</div>
                    </div>
                    <h3 class="font-extrabold text-sm text-slate-900 group-hover:text-orange-600 transition leading-snug break-words">${escHtml(p.name)}</h3>
                    ${pixelSnippet}
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <span class="text-[11px] text-slate-400 font-semibold flex items-center gap-1"><i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i> রেডি</span>
                    <div class="flex items-center gap-1.5">
                        <a href="manage_tracking_profile.php?id=${Number(p.id)}" class="px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 font-bold text-xs border border-orange-200/60 transition flex items-center gap-1" title="এডিট করুন"><i class="fa-solid fa-pen-to-square"></i> এডিট</a>
                        <button type="button" onclick="openDeleteModal(${Number(p.id)})" class="p-1.5 rounded-xl hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer" title="মুছে ফেলুন"><i class="fa-solid fa-trash-can text-xs"></i></button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

function filterProfiles(q) {
    const term = (q || '').toLowerCase().trim();
    if (!term) return renderProfiles(profiles);
    renderProfiles(profiles.filter(p => (p.name || '').toLowerCase().includes(term) || (p.pixel_id || '').toLowerCase().includes(term) || String(p.id).includes(term)));
}

function openDeleteModal(id) {
    profileToDeleteId = id;
    const p = profiles.find(item => item.id === id);
    const targetName = document.getElementById('deleteProfileName');
    if (targetName) targetName.textContent = `"${p ? p.name : id}"`;
    document.getElementById('deleteModal')?.classList.remove('hidden');
}

function closeModal() {
    document.getElementById('deleteModal')?.classList.add('hidden');
    profileToDeleteId = null;
}

async function confirmDelete() {
    if (!profileToDeleteId) return;
    try {
        const csrf = window.trackingProfilesCsrf || '';
        const res = await fetch('ajax_delete_profile.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf 
            },
            body: JSON.stringify({ 
                id: profileToDeleteId,
                csrf_token: csrf 
            })
        });
        const d = await res.json();
        if (d.success) {
            profiles = profiles.filter(p => p.id !== profileToDeleteId);
            renderProfiles();
            closeModal();
        } else {
            alert('❌ ' + (d.message || 'মুছে ফেলতে সমস্যা হয়েছে।'));
        }
    } catch (e) {
        alert('❌ সার্ভার ত্রুটি: ' + e.message);
    }
}

function initTrackingProfiles() {
    profiles = window.trackingProfilesData || [];
    renderProfiles(profiles);
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initTrackingProfiles);
else initTrackingProfiles();
if (!window.__trackingProfilesEscBound) {
    window.__trackingProfilesEscBound = true;
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
}
