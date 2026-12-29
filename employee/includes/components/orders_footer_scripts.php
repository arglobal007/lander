<?php
declare(strict_types=1);

/**
 * Employee Orders Footer Scripts Component
 * Included by employee/orders.php
 */
?>
<script src="../assets/js/i18n.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/order_sync_bus.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/performance_widget.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/status_reason_modal.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/status_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/whatsapp_templates.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/whatsapp_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/manual_location_cascader.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/manual_order_phone_radar.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/manual_order_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/order_edit_copier.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/order_edit_items.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/order_edit_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/modal_renderer.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/modules/universal_clipboard_engine.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/employee_clipboard_engine.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/employee_dashboard.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/employee_issue_notifier.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/employee_bulk_dispatch.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/employee_instant_nav.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="assets/js/modules/employee_orders_turbo.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script src="../assets/js/modules/portal_notif_spotlight.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sp = new URLSearchParams(window.location.search);
        if (sp.has('new_order') || sp.get('action') === 'new' || window.location.hash === '#new-order') {
            setTimeout(() => {
                if (typeof openOrderChoiceModal === 'function') {
                    openOrderChoiceModal();
                } else if (typeof openManualOrderModal === 'function') {
                    openManualOrderModal(false);
                }
            }, 300);
        }
    });
</script>
