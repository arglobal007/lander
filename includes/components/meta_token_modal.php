<!-- Meta Token Lifecycle & Diagnostics Modal Component -->
<div id="metaTokenModal" class="fixed inset-0 z-50 hidden bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl max-w-xl w-full max-h-[92vh] flex flex-col overflow-hidden text-slate-800 dark:text-slate-100 font-sans transition-all">
        <!-- Modal Header -->
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-900/80">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-sm">
                    <i class="fa-brands fa-facebook text-base"></i>
                </div>
                <div>
                    <h3 class="font-black text-sm text-slate-900 dark:text-white flex items-center gap-2">
                        <span>মেটা টোকেন লাইফসাইকেল গার্ড</span>
                        <span id="metaTokenBadge" class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300">চেকিং...</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Meta Graph API v21.0 কানেকশন ও স্বয়ংক্রিয় স্বাস্থ্য পর্যবেক্ষণ</p>
                </div>
            </div>
            <button type="button" onclick="MetaTokenManager.closeModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 space-y-4 overflow-y-auto flex-1 text-xs">
            <!-- Live Status Alert Card -->
            <div id="metaTokenStatusCard" class="p-3.5 rounded-xl border bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700 space-y-2">
                <div class="flex items-center justify-between font-bold">
                    <span class="flex items-center gap-1.5" id="metaTokenStatusTitle">
                        <i class="fa-solid fa-circle-notch fa-spin text-blue-500"></i> টোকেন স্বাস্থ্য যাচাই করা হচ্ছে...
                    </span>
                    <span id="metaTokenLastChecked" class="text-[10px] text-slate-400 font-mono"></span>
                </div>
                <div id="metaTokenDetails" class="text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                    <div>কানেক্টেড ইউজার: <b id="metaTokenUserName">—</b></div>
                    <div>অ্যাড অ্যাকাউন্টস: <b id="metaTokenAdCount">—</b></div>
                    <div id="metaTokenPerms" class="text-[10px] text-slate-400 truncate">পারমিশনস: —</div>
                </div>
            </div>

            <!-- Input Form -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="metaTokenInput" class="font-bold text-slate-700 dark:text-slate-300">
                        নতুন মেটা ইউজার / সিস্টেম এক্সেস টোকেন দিন:
                    </label>
                    <button type="button" onclick="MetaTokenManager.toggleMask()" class="text-[11px] text-blue-600 dark:text-blue-400 hover:underline">
                        <i class="fa-solid fa-eye mr-0.5"></i> টোকেন দেখুন
                    </button>
                </div>
                <div class="relative">
                    <textarea id="metaTokenInput" rows="3" placeholder="EAAM... (আপনার মেটা টোকেন এখানে পেস্ট করুন)" class="w-full text-xs font-mono p-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"></textarea>
                </div>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">টোকেন সংরক্ষণ করলে তা তাৎক্ষণিকভাবে ডাটাবেজে সংরক্ষিত হবে এবং ফেসবুক পেজ ও বুস্ট ক্যাম্পেইন সচল হবে।</p>
            </div>

            <!-- Permanent System User Token Guide -->
            <details class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 p-3 text-[11px]">
                <summary class="font-bold cursor-pointer text-slate-700 dark:text-slate-300 flex items-center justify-between">
                    <span>💡 কখনো মেয়াদ শেষ না হওয়া (Never-Expiring) সিস্টেম টোকেন কীভাবে পাবেন?</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 transition group-open:rotate-180"></i>
                </summary>
                <div class="mt-2.5 pt-2 border-t border-slate-200 dark:border-slate-800 space-y-1.5 text-slate-600 dark:text-slate-400 leading-relaxed">
                    <div><b>১.</b> <a href="https://business.facebook.com/settings/system-users" target="_blank" class="text-blue-600 dark:text-blue-400 hover:underline">Meta Business Settings &rarr; System Users</a> এ যান।</div>
                    <div><b>২.</b> <b>Add System User</b> এ ক্লিক করে Role দিন <b>Admin</b>।</div>
                    <div><b>৩.</b> <b>Generate New Token</b> এ চাপ দিন এবং অ্যাপটি সিলেক্ট করুন।</div>
                    <div><b>৪.</b> <b>Token Expiration: Never</b> দিন এবং পারমিশন টিক দিন: <code>ads_management</code>, <code>pages_messaging</code>, <code>pages_read_engagement</code>, <code>pages_show_list</code>।</div>
                    <div><b>৫.</b> টোকেনটি কপি করে উপরের বক্সে পেস্ট করে সেভ করুন!</div>
                </div>
            </details>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-900/80">
            <button type="button" onclick="MetaTokenManager.testTokenOnly()" id="metaTokenTestBtn" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-stethoscope"></i> কেবল টেস্ট করুন
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="MetaTokenManager.closeModal()" class="px-3.5 py-2 rounded-xl text-slate-500 hover:text-slate-700 dark:hover:text-white text-xs font-semibold">বাতিল</button>
                <button type="button" onclick="MetaTokenManager.saveAndVerify()" id="metaTokenSaveBtn" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> টেস্ট ও সেভ করুন
                </button>
            </div>
        </div>
    </div>
</div>
