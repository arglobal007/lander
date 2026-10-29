<?php
declare(strict_types=1);

/**
 * Settings Tab Component - AI Engine
 * Configures default AI providers, API keys, and custom endpoints.
 */

$isAiPanelActive = $activeTab === 'ai';
?>

<section id="settings-panel-ai"
         class="settings-panel <?php echo $isAiPanelActive ? '' : 'hidden'; ?>"
         data-settings-panel="ai"
         aria-hidden="<?php echo $isAiPanelActive ? 'false' : 'true'; ?>">
    <?php render_feedback($messages['ai']); ?>
    <form id="ai-engine-form" method="post" class="space-y-8">
        <input type="hidden" name="action" value="save_ai_engine">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($settingsCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <textarea name="custom_models_payload" id="custom-models-payload" class="hidden" aria-hidden="true" aria-label="Custom Models Payload"></textarea>

        <div class="settings-card space-y-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">AI Engine</p>
                <h2 class="text-2xl font-semibold text-slate-900">Default Provider</h2>
                <p class="text-sm text-slate-500">Select the primary provider powering the builder unless a section overrides it.</p>
            </div>
            <div>
                <label for="default_ai_provider" class="block text-sm font-medium text-slate-700 mb-1">Provider</label>
                <select id="default_ai_provider" name="default_ai_provider" class="<?php echo $formSelectClasses; ?>">
                    <option value="openai" <?php echo $aiSettings['default_provider'] === 'openai' ? 'selected' : ''; ?>>OpenAI</option>
                    <option value="gemini" <?php echo $aiSettings['default_provider'] === 'gemini' ? 'selected' : ''; ?>>Google Gemini</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="settings-card space-y-4">
                <header>
                    <h3 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                        <i class="fa-brands fa-openai text-indigo-500"></i>
                        OpenAI
                    </h3>
                    <p class="text-sm text-slate-500">Ideal for GPT-4, GPT-3.5, and Assistants API workloads.</p>
                </header>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="openai_api_key">API Key</label>
                    <input type="password" id="openai_api_key" name="openai_api_key" autocomplete="new-password" value="<?php echo htmlspecialchars($aiSettings['openai_api_key']); ?>" placeholder="sk-********************************" class="<?php echo $formControlClasses; ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="openai_default_model">Default Model</label>
                    <input type="text" id="openai_default_model" name="openai_default_model" autocomplete="off" aria-label="OpenAI Default Model" value="<?php echo htmlspecialchars($aiSettings['openai_default_model']); ?>" placeholder="gpt-4o-mini" class="<?php echo $formControlClasses; ?>">
                </div>
            </div>
            <div class="settings-card space-y-4">
                <header>
                    <h3 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-sparkles text-amber-500"></i>
                        Google Gemini
                    </h3>
                    <p class="text-sm text-slate-500">Great for long-context prompts, multi-modal experiments, and R&amp;D workflows.</p>
                </header>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="gemini_api_key">API Key</label>
                    <input type="password" id="gemini_api_key" name="gemini_api_key" autocomplete="new-password" value="<?php echo htmlspecialchars($aiSettings['gemini_api_key']); ?>" placeholder="AIza************************************" class="<?php echo $formControlClasses; ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="gemini_default_model">Default Model</label>
                    <input type="text" id="gemini_default_model" name="gemini_default_model" autocomplete="off" aria-label="Gemini Default Model" value="<?php echo htmlspecialchars($aiSettings['gemini_default_model']); ?>" placeholder="gemini-pro" class="<?php echo $formControlClasses; ?>">
                </div>
            </div>
        </div>

        <div class="settings-card space-y-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Bring Your Own Endpoint</h3>
                    <p class="text-sm text-slate-500">Register experimental providers without touching production defaults.</p>
                </div>
                <button type="button" id="add-custom-model" class="<?php echo $secondaryButtonClasses; ?>">
                    <i class="fa-solid fa-plus"></i>
                    Add Custom Model
                </button>
            </div>
            <div id="custom-models-list" class="space-y-4" data-models='<?php echo htmlspecialchars(json_encode($aiSettings['custom_models'], JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>'>
                <!-- Dynamic rows inserted by JavaScript -->
            </div>
            <div id="custom-models-placeholder" class="hidden text-center border-2 border-dashed border-slate-300 rounded-xl p-6">
                <p class="text-sm text-slate-500">No custom models have been added yet.</p>
                <p class="text-xs text-slate-400 mt-1">Click the "Add Custom Model" button to get started.</p>
            </div>
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                <i class="fa-solid fa-floppy-disk"></i>
                Save AI Settings
            </button>
        </div>
    </form>

    <template id="custom-model-row-template">
        <div class="custom-model-row border border-slate-200 rounded-2xl p-4 bg-slate-50 shadow-inner space-y-4">
            <div class="flex flex-col gap-4 md:flex-row">
                <div class="md:w-1/3">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Model Name</span>
                    <input type="text" data-field="name" aria-label="Model Name" class="<?php echo $formControlClasses; ?>" placeholder="Claude 3">
                </div>
                <div class="md:flex-1">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Endpoint</span>
                    <input type="text" data-field="endpoint" aria-label="Endpoint" class="<?php echo $formControlClasses; ?>" placeholder="https://api.example.com/v1/chat/completions">
                </div>
                <div class="md:flex-1">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">API Key</span>
                    <input type="text" data-field="api_key" aria-label="API Key" class="<?php echo $formControlClasses; ?>" placeholder="Optional">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="button" data-remove-row class="<?php echo $dangerButtonClasses; ?>">
                    <i class="fa-solid fa-trash"></i>
                    Remove
                </button>
            </div>
        </div>
    </template>
</section>
