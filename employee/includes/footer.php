</main>
</div>
<?php require_once __DIR__ . '/components/mobile_nav.php'; ?>
<script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../../assets/js/i18n.js') ?: time() ?>"></script>
<script src="/assets/js/modules/universal_clipboard_engine.js?v=<?= file_exists(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') ? filemtime(__DIR__ . '/../../assets/js/modules/universal_clipboard_engine.js') : time() ?>"></script>
<script src="/employee/assets/js/modules/employee_instant_nav.js?v=<?= file_exists(__DIR__ . '/../assets/js/modules/employee_instant_nav.js') ? filemtime(__DIR__ . '/../assets/js/modules/employee_instant_nav.js') : time() ?>"></script>
<script src="/employee/assets/js/employee_instant_nav.js?v=<?= file_exists(__DIR__ . '/../assets/js/employee_instant_nav.js') ? filemtime(__DIR__ . '/../assets/js/employee_instant_nav.js') : time() ?>"></script>
</body>
</html>
