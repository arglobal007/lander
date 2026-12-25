/**
 * Courier Parcel Fix Wizard Client Engine
 * Inspired by Air Global BD Mini ParcelFixWizard.tsx.
 * Phone Candidate Auto-Discovery, 1-Click Chip Filling & Problem Stepper.
 * Strictly < 200 lines (FAANG Rule 3).
 */

var fixWizardProblemIndices = window.fixWizardProblemIndices || [];
var currentWizardCursor = window.currentWizardCursor || 0;

function findPhoneCandidates(rawText, currentPhone) {
    if (!rawText) return [];
    const parser = window.CourierDeterministicParser;
    const enText = parser ? parser.bnToEnDigits(rawText) : rawText;
    const matches = enText.match(/(?:(?:\+?88)?01[3-9]\d{8})/g) || [];
    const seen = new Set();
    const cleanCur = (currentPhone || '').replace(/\D/g, '');
    const candidates = [];

    matches.forEach(m => {
        const p = parser ? parser.normalizeBDPhone(m) : m.replace(/\D/g, '');
        if (p.length === 11 && p !== cleanCur && !seen.has(p)) {
            seen.add(p);
            candidates.push(p);
        }
    });
    return candidates.slice(0, 3);
}

function getProblemRowIndices() {
    if (!Array.isArray(window.currentParsedBulkRows)) return [];
    const indices = [];
    window.currentParsedBulkRows.forEach((r, i) => {
        if (r.health === 'problem' || r.health === 'warning') indices.push(i);
    });
    return indices;
}

function openFixWizard(targetIdx = null) {
    fixWizardProblemIndices = getProblemRowIndices();
    if (fixWizardProblemIndices.length === 0) {
        return alert('🎉 চমৎকার! কোনো পার্সেল-এ সমস্যা নেই, সবগুলো Ready অবস্থায় রয়েছে।');
    }

    currentWizardCursor = targetIdx !== null ? fixWizardProblemIndices.indexOf(targetIdx) : 0;
    if (currentWizardCursor < 0) currentWizardCursor = 0;

    const modal = document.getElementById('modalParcelFixWizard');
    if (modal) modal.classList.remove('hidden');
    loadCurrentWizardRow();
}

function closeFixWizard() {
    const modal = document.getElementById('modalParcelFixWizard');
    if (modal) modal.classList.add('hidden');
}

function loadCurrentWizardRow() {
    if (fixWizardProblemIndices.length === 0) return closeFixWizard();
    const rowIdx = fixWizardProblemIndices[currentWizardCursor];
    const r = window.currentParsedBulkRows[rowIdx];
    if (!r) return closeFixWizard();

    const total = fixWizardProblemIndices.length;
    document.getElementById('wizardStepCounter').textContent = `পার্সেল ${currentWizardCursor + 1} / ${total}`;
    document.getElementById('wizardCustName').value = r.customer_name || '';
    document.getElementById('wizardCustPhone').value = r.customer_phone || '';
    document.getElementById('wizardAmount').value = r.amount || 0;
    document.getElementById('wizardDistrict').value = r.district || '';
    document.getElementById('wizardAddress').value = r.shipping_address || '';
    document.getElementById('wizardRawPreview').textContent = r.raw_text || '';

    // Issues notice
    const issues = (r.issues && r.issues.length > 0) ? r.issues.join(' | ') : (r.health === 'problem' ? 'ফোন নম্বর বা ঠিকানা অসম্পূর্ণ' : 'ওয়ার্নিং');
    document.getElementById('wizardIssueText').textContent = issues;

    // Phone Candidate Chips
    const candContainer = document.getElementById('wizardPhoneCandidatesContainer');
    const chipsDiv = document.getElementById('wizardPhoneChips');
    const candidates = findPhoneCandidates(r.raw_text, r.customer_phone);

    if (candidates.length > 0 && chipsDiv) {
        chipsDiv.innerHTML = candidates.map(c => `
            <button type="button" onclick="selectWizardCandidatePhone('${c}')" class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-amber-900 font-mono font-bold hover:bg-amber-100 transition flex items-center gap-1 shadow-2xs cursor-pointer">
                <i class="fa-solid fa-phone text-amber-600 text-[10px]"></i> ${c} <span class="text-[10px] text-amber-600 font-sans ml-1">(ব্যবহার)</span>
            </button>
        `).join('');
        candContainer.classList.remove('hidden');
    } else if (candContainer) {
        candContainer.classList.add('hidden');
    }

    // Prev/Next button states
    document.getElementById('btnWizardPrev').disabled = (currentWizardCursor === 0);
    document.getElementById('btnWizardPrev').classList.toggle('opacity-40', currentWizardCursor === 0);
    document.getElementById('btnWizardNext').disabled = (currentWizardCursor >= total - 1);
    document.getElementById('btnWizardNext').classList.toggle('opacity-40', currentWizardCursor >= total - 1);
}

function selectWizardCandidatePhone(ph) {
    const el = document.getElementById('wizardCustPhone');
    if (el) {
        el.value = ph;
        el.focus();
    }
}

function applyWizardFix(advanceNext = true) {
    const rowIdx = fixWizardProblemIndices[currentWizardCursor];
    const r = window.currentParsedBulkRows[rowIdx];
    if (!r) return;

    const name = document.getElementById('wizardCustName').value.trim() || 'গ্রাহক';
    let ph = document.getElementById('wizardCustPhone').value.trim();
    if (window.CourierDeterministicParser) ph = window.CourierDeterministicParser.normalizeBDPhone(ph);
    const amt = parseFloat(document.getElementById('wizardAmount').value) || 0;
    const dist = document.getElementById('wizardDistrict').value.trim();
    const addr = document.getElementById('wizardAddress').value.trim();

    r.customer_name = name;
    r.customer_phone = ph;
    r.amount = amt;
    r.district = dist;
    r.shipping_address = addr;

    const isValidPh = /^01[3-9]\d{8}$/.test(ph);
    if (!isValidPh || addr.length < 5) {
        r.health = 'problem';
        r.issues = [!isValidPh ? '১১ ডিজিটের সঠিক ফোন নম্বর দিন' : 'ঠিকানা অসম্পূর্ণ'];
    } else if (amt <= 0) {
        r.health = 'warning';
        r.issues = ['COD টাকার পরিমাণ ০'];
    } else {
        r.health = 'ready';
        r.issues = [];
    }

    if (typeof window.recalculateStats === 'function') window.recalculateStats();
    if (typeof window.renderBulkTable === 'function') window.renderBulkTable(window.currentParsedBulkRows);

    // Refresh remaining problem indices
    fixWizardProblemIndices = getProblemRowIndices();
    if (fixWizardProblemIndices.length === 0) {
        closeFixWizard();
        alert('🎉 দারুণ! সব সমস্যাযুক্ত পার্সেল সফলভাবে ফিক্স করা হয়েছে!');
    } else if (advanceNext) {
        if (currentWizardCursor >= fixWizardProblemIndices.length) currentWizardCursor = fixWizardProblemIndices.length - 1;
        loadCurrentWizardRow();
    } else {
        closeFixWizard();
    }
}

function prevWizardProblem() {
    if (currentWizardCursor > 0) {
        currentWizardCursor--;
        loadCurrentWizardRow();
    }
}

function nextWizardProblem() {
    if (currentWizardCursor < fixWizardProblemIndices.length - 1) {
        currentWizardCursor++;
        loadCurrentWizardRow();
    }
}
