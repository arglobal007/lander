<!-- Modal: Bulk Knowledge Import (JSON / CSV) -->
<div id="modalBulkImport" onclick="if(event.target===this)AiBrainDesk.closeBulkModal()" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 p-4 hidden backdrop-blur-xs">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h4 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-file-import text-indigo-600"></i> নলেজ রুলস বাল্ক ইমপোর্ট (JSON / CSV)
            </h4>
            <button type="button" onclick="AiBrainDesk.closeBulkModal()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-3 bg-indigo-50/70 rounded-xl border border-indigo-100 text-xs text-indigo-900 space-y-1">
            <p class="font-bold"><i class="fa-solid fa-circle-info"></i> একসাথে ৫০+ সাধারণ পলিসি বা এফএকিউ আপলোড করুন:</p>
            <p class="text-[11px] text-indigo-800">CSV ফরম্যাট: <code>Category, Topic, Keywords, Content</code></p>
        </div>

        <form id="formBulkImport" onsubmit="AiBrainDesk.submitBulkImport(event)" class="space-y-3 text-xs">
            <div>
                <label for="bulkFile" class="block font-bold text-slate-700 mb-1">CSV বা JSON ফাইল সিলেক্ট করুন:</label>
                <input type="file" id="bulkFile" name="bulk_file" aria-label="CSV বা JSON ফাইল সিলেক্ট করুন" accept=".json,.csv" class="w-full p-2 border border-slate-200 rounded-xl bg-slate-50 text-xs">
            </div>

            <div class="relative flex py-1 items-center">
                <div class="flex-grow border-t border-slate-200"></div>
                <span class="flex-shrink mx-2 text-[10px] text-slate-400 font-bold uppercase">অথবা সরাসরি JSON পেস্ট করুন</span>
                <div class="flex-grow border-t border-slate-200"></div>
            </div>

            <div>
                <label for="bulkText" class="sr-only">JSON টেক্সট পেস্ট করুন</label>
                <textarea id="bulkText" name="bulk_text" aria-label="JSON টেক্সট পেস্ট করুন" rows="4" placeholder='[{"category":"shipping","topic":"...","keywords":"...","content":"..."}]' class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-mono text-[11px]"></textarea>
            </div>

            <div id="bulkImportResult" class="hidden p-3 rounded-xl text-xs font-bold"></div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <div class="flex items-center gap-2 text-[11px]">
                    <a href="api_ai_brain.php?action=export_knowledge&format=json" download class="text-indigo-600 font-bold hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-download"></i> <span>JSON ব্যাকআপ</span>
                    </a>
                    <span class="text-slate-300">•</span>
                    <a href="api_ai_brain.php?action=export_knowledge&format=csv" download class="text-indigo-600 font-bold hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-download"></i> <span>CSV ব্যাকআপ</span>
                    </a>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="AiBrainDesk.closeBulkModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">বাতিল</button>
                    <button type="submit" id="btnSubmitBulk" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-upload"></i> <span>ইমপোর্ট করুন</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
