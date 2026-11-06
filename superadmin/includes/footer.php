        </main>
    </div> <!-- .flex -->

    <!-- Global Superadmin Toast Notification -->
    <div id="toastMessage" class="fixed bottom-6 right-6 z-50 hidden px-4 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs shadow-2xl flex items-center gap-2 transition-all">
        <i class="fa-solid fa-circle-check"></i>
        <span id="toastText">ক্লিপবোর্ডে কপি করা হয়েছে!</span>
    </div>

    <script src="/assets/vendor/sweetalert2/sweetalert2.all.min.js?v=<?= htmlspecialchars($saAppVer ?? '3.873.0') ?>"></script>
    <script src="/assets/js/modules/universal_clipboard_engine.js?v=<?= htmlspecialchars($saAppVer ?? '3.873.0') ?>"></script>
    <script>
    if (typeof window.showToast !== 'function') {
        window.showToast = function(msg, isSuccess = true) {
            const t = document.getElementById('toastMessage');
            if (!t) return;
            const textEl = document.getElementById('toastText');
            if (textEl) textEl.innerText = msg;
            t.className = isSuccess 
                ? 'fixed bottom-6 right-6 z-50 px-4 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs shadow-2xl flex items-center gap-2 transition-all'
                : 'fixed bottom-6 right-6 z-50 px-4 py-2.5 rounded-xl bg-rose-500 text-white font-bold text-xs shadow-2xl flex items-center gap-2 transition-all';
            t.classList.remove('hidden');
            setTimeout(() => t.classList.add('hidden'), 3000);
        };
    }
    </script>
</body>
</html>
