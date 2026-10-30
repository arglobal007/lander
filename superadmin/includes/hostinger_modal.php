<?php
declare(strict_types=1);

/**
 * Superadmin Hostinger 1-Click Domain Automation Modal
 * Handles live parking, SSL verification, and status monitoring.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 150 lines
 */
?>

<!-- Modal: Hostinger Automation & SSL Radar -->
<div id="modalHostingerAction" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4 hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-cloud text-amber-400"></i> Hostinger ডোমেইন অটোমেশন
            </h3>
            <button type="button" onclick="closeHostingerModal()" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 space-y-1.5">
                <p class="text-slate-400">টার্গেট ডোমেইন:</p>
                <p class="font-mono font-bold text-amber-300 text-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-globe text-blue-400"></i>
                    <span id="hDomainName">—</span>
                </p>
            </div>

            <!-- Status Indicator -->
            <div id="hStatusLoading" class="py-4 text-center text-slate-400 space-y-2">
                <i class="fa-solid fa-circle-notch fa-spin text-amber-400 text-lg"></i>
                <p class="text-[11px]">Hostinger API থেকে স্ট্যাটাস চেক হচ্ছে...</p>
            </div>

            <div id="hStatusResult" class="hidden space-y-2">
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 space-y-1.5 font-mono text-[11px]">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400">Parked Status:</span>
                        <span id="hParkedBadge" class="font-bold px-2 py-0.5 rounded text-[10px]">—</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400">SSL Certificate:</span>
                        <span id="hSslBadge" class="font-bold px-2 py-0.5 rounded text-[10px]">—</span>
                    </div>
                </div>

                <div id="hActionContainer" class="pt-2">
                    <button type="button" id="btnDoPark" onclick="doParkDomain()" class="w-full py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-bolt"></i> ১-ক্লিকে Hostinger-এ পার্ক করুন
                    </button>
                </div>
            </div>

            <div id="hApiMessage" class="hidden p-2.5 rounded-xl text-xs font-semibold"></div>
        </div>

        <div class="pt-2">
            <button type="button" onclick="closeHostingerModal()" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>

<script>
let currentTargetDomain = '';

function openHostingerModal(domain) {
    if (!domain) return;
    currentTargetDomain = domain.trim().toLowerCase();
    document.getElementById('hDomainName').innerText = currentTargetDomain;
    document.getElementById('hStatusLoading').classList.remove('hidden');
    document.getElementById('hStatusResult').classList.add('hidden');
    document.getElementById('hApiMessage').classList.add('hidden');
    document.getElementById('modalHostingerAction').classList.remove('hidden');

    fetchStatus(currentTargetDomain);
}

function closeHostingerModal() {
    document.getElementById('modalHostingerAction').classList.add('hidden');
}

function fetchStatus(domain) {
    fetch('api_hostinger.php?action=status&domain=' + encodeURIComponent(domain))
        .then(r => r.json())
        .then(data => {
            document.getElementById('hStatusLoading').classList.add('hidden');
            document.getElementById('hStatusResult').classList.remove('hidden');

            const pBadge = document.getElementById('hParkedBadge');
            const sBadge = document.getElementById('hSslBadge');
            const btnPark = document.getElementById('btnDoPark');

            if (data.is_parked) {
                pBadge.className = 'font-bold px-2 py-0.5 rounded text-[10px] bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                pBadge.innerText = '✓ PARKED ACTIVE';
                btnPark.classList.add('hidden');
            } else {
                pBadge.className = 'font-bold px-2 py-0.5 rounded text-[10px] bg-rose-500/20 text-rose-400 border border-rose-500/30';
                pBadge.innerText = '✗ NOT PARKED';
                btnPark.classList.remove('hidden');
            }

            const sslStatus = (data.ssl && data.ssl.status) ? data.ssl.status : 'unknown';
            if (sslStatus === 'active') {
                sBadge.className = 'font-bold px-2 py-0.5 rounded text-[10px] bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                sBadge.innerText = '✓ SSL ACTIVE';
            } else {
                sBadge.className = 'font-bold px-2 py-0.5 rounded text-[10px] bg-amber-500/20 text-amber-400 border border-amber-500/30';
                sBadge.innerText = sslStatus.toUpperCase();
            }
        })
        .catch(err => {
            document.getElementById('hStatusLoading').classList.add('hidden');
            showApiMessage('স্ট্যাটাস লোড করা সম্ভব হয়নি: ' + err.message, false);
        });
}

function doParkDomain() {
    const btn = document.getElementById('btnDoPark');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Hostinger-এ পার্ক করা হচ্ছে...';

    const fd = new FormData();
    fd.append('csrf_token', '<?= superadmin_csrf_token() ?>');
    fd.append('action', 'park');
    fd.append('domain', currentTargetDomain);

    fetch('api_hostinger.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-bolt"></i> ১-ক্লিকে Hostinger-এ পার্ক করুন';
            showApiMessage(res.message, res.success);
            if (res.success) {
                setTimeout(() => fetchStatus(currentTargetDomain), 1500);
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-bolt"></i> ১-ক্লিকে Hostinger-এ পার্ক করুন';
            showApiMessage('পার্ক ব্যর্থ: ' + err.message, false);
        });
}

function showApiMessage(msg, isSuccess) {
    const box = document.getElementById('hApiMessage');
    box.innerText = msg;
    box.className = isSuccess 
        ? 'p-2.5 rounded-xl text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30'
        : 'p-2.5 rounded-xl text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/30';
    box.classList.remove('hidden');
}
</script>
