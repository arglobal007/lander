<?php
/**
 * Admin Landing Page & Funnel Editor Controller (Master Hub)
 * Refactored to FAANG-grade Controller-Service Architecture
 *
 * @package Khajurabazar
 * @version 3.98.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/landing_pages_service.php';
require_once __DIR__ . '/includes/services/landing_page_editor_service.php';

baby_katha_require_admin();

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$editorService = new LandingPageEditorService();
$ctx = $editorService->resolveEditorContext($_GET, $activeTenantId);

$mode = $ctx['mode'];
$pageTitle = $ctx['page_title'];
$fileName = $ctx['file_name'];
$fileContent = $ctx['file_content'];
$pageStructureJson = $ctx['page_structure_json'];
$initialStructureForJs = $ctx['initial_structure_for_js'];
$checkoutProfiles = $ctx['checkout_profiles'];
$trackingProfiles = $ctx['tracking_profiles'];
$assignedCheckoutProfileId = $ctx['assigned_checkout_profile_id'];
$assignedTrackingProfileId = $ctx['assigned_tracking_profile_id'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto pb-20 sm:pb-8">
<div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <h1 id="editor-page-title" class="text-xl sm:text-2xl font-bold text-gray-800"><?= $pageTitle ?></h1>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="landing_pages.php" class="px-3.5 py-2 rounded-lg border border-gray-300 text-gray-700 bg-white hover:bg-gray-50 text-xs font-semibold shadow-xs transition whitespace-nowrap shrink-0">
            <i class="fa-solid fa-arrow-left mr-1"></i> ল্যান্ডিং পেজ তালিকা
        </a>
        <button type="button" id="top-save-page-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-lg text-xs shadow-md transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0">
            <i class="fa-solid fa-cloud-arrow-up"></i> <span>সেভ করুন</span>
        </button>
    </div>
</div>
<div id="save-feedback" class="hidden mb-4 rounded-lg border px-4 py-3 text-sm" role="status"></div>

<!-- External CDN Dependencies: Sortable loaded before Monaco AMD loader -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs/loader.min.js" referrerpolicy="no-referrer"></script>

<!-- Modular Form & Visual Canvas View Component -->
<?php require_once __DIR__ . '/includes/components/landing_editor/editor_form_view.php'; ?>

<!-- Initial Page Structure Bootstrapper -->
<script>
window.initialPageStructure = <?= $initialStructureForJs ?: '[]' ?>;
</script>

<!-- Modular Client-Side Engine Scripts -->
<script src="assets/js/modules/landing_editor/editor_payload_helper.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/editor_payload_helper.js') ?>"></script>
<script src="assets/js/modules/landing_editor/editor_state_manager.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/editor_state_manager.js') ?>"></script>
<script src="assets/js/modules/landing_editor/visual_canvas_interactivity.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/visual_canvas_interactivity.js') ?>"></script>
<script src="assets/js/modules/landing_editor/visual_canvas_manager.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/visual_canvas_manager.js') ?>"></script>
<script src="assets/js/modules/landing_editor/section_toolbar_builder.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/section_toolbar_builder.js') ?>"></script>
<script src="assets/js/modules/landing_editor/visual_section_builder.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/visual_section_builder.js') ?>"></script>
<script src="assets/js/modules/landing_editor/section_code_editor_modal.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/section_code_editor_modal.js') ?>"></script>
<script src="assets/js/modules/landing_editor/monaco_code_manager.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/monaco_code_manager.js') ?>"></script>
<script src="assets/js/modules/landing_editor/landing_editor_main.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/landing_editor/landing_editor_main.js') ?>"></script>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
