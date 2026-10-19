        </main>
    </div> <!-- .flex pt-16 -->

    <!-- VIP Mobile App Native Bottom Navigation Bar -->
    <?php require_once __DIR__ . '/components/bottom_nav.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/assets/js/modules/universal_clipboard_engine.js?v=<?= file_exists(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') ? filemtime(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') : time() ?>"></script>
    <script src="/assets/js/order_sync_bus.js?v=<?= file_exists(__DIR__ . '/../../assets/js/order_sync_bus.js') ? filemtime(__DIR__ . '/../../assets/js/order_sync_bus.js') : time() ?>"></script>
    <script src="/admin/assets/js/modules/admin_instant_nav.js?v=<?= file_exists(__DIR__ . '/../assets/js/modules/admin_instant_nav.js') ? filemtime(__DIR__ . '/../assets/js/modules/admin_instant_nav.js') : time() ?>"></script>
</body>
</html>


