<?php
declare(strict_types=1);

/**
 * Webhook Radar Simulation & Payload Modals
 * Modular component extracted from admin/webhook_radar.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Simulation Modal -->
<div id="simModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-4 shadow-xl border border-gray-100">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="font-bold text-gray-900 text-sm flex items-center gap-2"><i class="fa-solid fa-flask text-cyan-600"></i> টেস্ট ইভেন্ট সিমুলেশন</h3>
            <button onclick="closeSimModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="simForm" onsubmit="submitSimulation(event)" class="space-y-3 text-xs">
            <div>
                <label for="simChannel" class="font-bold text-gray-700 block mb-1">চ্যানেল সিলেক্ট করুন</label>
                <select id="simChannel" name="channel" aria-label="চ্যানেল সিলেক্ট করুন" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50">
                    <option value="messenger">মেসেঞ্জার ইনবক্স (Messenger)</option>
                    <option value="comment">ফেসবুক পোস্ট কমেন্ট (Feed Comment)</option>
                </select>
            </div>
            <div>
                <label for="simSenderName" class="font-bold text-gray-700 block mb-1">গ্রাহকের নাম</label>
                <input type="text" id="simSenderName" name="sender_name" autocomplete="name" aria-label="গ্রাহকের নাম" value="সিমুলেটেড টেস্ট গ্রাহক" class="w-full p-2 border border-gray-200 rounded-lg">
            </div>
            <div>
                <label for="simMessage" class="font-bold text-gray-700 block mb-1">মেসেজ টেক্সট</label>
                <textarea id="simMessage" name="message" aria-label="মেসেজ টেক্সট" rows="2" class="w-full p-2 border border-gray-200 rounded-lg">ভাইয়া এই থ্রিপিসটির প্রাইস কত? ডেলিভারি চার্জ কত?</textarea>
            </div>
            <button type="submit" id="simBtn" class="w-full py-2.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 rounded-lg shadow-sm transition">⚡ টেস্ট ফায়ার করুন</button>
        </form>
    </div>
</div>

<!-- Payload JSON Viewer Modal -->
<div id="payloadModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full p-5 space-y-3 shadow-xl">
        <div class="flex items-center justify-between border-b pb-2">
            <h3 class="font-bold text-gray-900 text-xs">Raw JSON Payload</h3>
            <button onclick="document.getElementById('payloadModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <pre id="payloadViewer" class="bg-slate-900 text-cyan-300 p-3 rounded-lg text-[11px] overflow-auto max-h-80 font-mono"></pre>
    </div>
</div>
