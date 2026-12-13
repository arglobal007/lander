<?php
declare(strict_types=1);
?>
    <!-- Toast Notification Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <!-- Portal Footer -->
    <footer class="mt-auto py-4 px-6 border-t border-slate-800 text-center text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
        <div>
            <?php echo htmlspecialchars($mktBrand ?? 'Khajurabazar'); ?> Growth Suite &copy; <?php echo date('Y'); ?> &bull; FAANG-Grade Marketing Engine
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="text-slate-400 font-medium">SemVer v0.65.0 Active</span>
        </div>
    </footer>
</div>

<script src="../assets/js/marketing_portal.js?v=<?php echo time(); ?>"></script>
</body>
</html>
