<?php
declare(strict_types=1);

/**
 * Component: Landing Editor Modals (Section Library, Code Editor, Delete Confirm)
 * Extracted from editor_form_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- Section Library Modal -->
<div id="section-library-modal" class="fixed inset-0 bg-black/60 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-5xl h-[80vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Section Library</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700" data-close-section-library>&times;</button>
        </div>
        <iframe id="section-library-frame" src="about:blank" class="flex-1 w-full border-0"></iframe>
    </div>
</div>

<!-- Section Editor Code Modal -->
<div id="section-editor-modal" class="fixed inset-0 bg-black/70 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-4xl h-[80vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Edit Section Code</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700" data-close-section-editor>&times;</button>
        </div>
        <div class="flex-1 relative bg-gray-50">
            <div id="section-editor-container" class="absolute inset-0"></div>
        </div>
        <div class="flex justify-end gap-3 px-5 py-4 border-t bg-gray-50">
            <button type="button" class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-100" data-close-section-editor>Cancel</button>
            <button type="button" id="section-editor-save" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg shadow hover:bg-indigo-700 focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Save Changes
            </button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-confirmation-modal" class="fixed inset-0 bg-black/70 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Delete section?</h3>
        </div>
        <div class="px-6 py-5 text-gray-600 space-y-3">
            <p class="text-sm">This section and its content will be removed from the canvas. This action cannot be undone.</p>
            <p class="text-sm font-semibold text-gray-800">Are you sure you want to continue?</p>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t bg-gray-50">
            <button type="button" id="cancel-delete-section" class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                Cancel
            </button>
            <button type="button" id="confirm-delete-section" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg shadow hover:bg-red-700 focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                Delete
            </button>
        </div>
    </div>
</div>
