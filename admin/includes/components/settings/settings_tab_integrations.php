<?php
declare(strict_types=1);

/**
 * Settings Tab Component - Integrations
 * Credentials for SMTP Email, Courier API, and SMS Gateways.
 */

$isIntegrationsPanelActive = $activeTab === 'integrations';
?>

<section id="settings-panel-integrations"
         class="settings-panel <?php echo $isIntegrationsPanelActive ? '' : 'hidden'; ?>"
         data-settings-panel="integrations"
         aria-hidden="<?php echo $isIntegrationsPanelActive ? 'false' : 'true'; ?>">
    <?php render_feedback($messages['integrations']); ?>
    <form method="post" class="space-y-6">
        <input type="hidden" name="action" value="save_integrations">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($settingsCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Integrations</p>
            <h2 class="text-2xl font-semibold text-slate-900">Wire up every critical dependency</h2>
            <p class="text-sm text-slate-500">Credentials are stored directly in <code>.env</code> so secrets never touch the database.</p>
        </div>
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <?php foreach ($integrationFieldGroups as $groupKey => $groupMeta): ?>
                <div class="settings-card space-y-5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Integration</p>
                            <h3 class="text-lg sm:text-xl font-bold text-slate-900"><?php echo htmlspecialchars($groupMeta['label']); ?></h3>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1"><?php echo htmlspecialchars($groupMeta['description']); ?></p>
                        </div>
                        <?php if (!empty($groupMeta['icon'])): ?>
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-orange-50 text-orange-600 border border-orange-200/60 shadow-2xs">
                                <i class="<?php echo htmlspecialchars($groupMeta['icon']); ?>"></i>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <?php foreach ($groupMeta['fields'] as $fieldKey => $fieldMeta): ?>
                            <?php
                            $fieldId = 'integration-' . $fieldKey;
                            $fieldType = $fieldMeta['type'] ?? 'text';
                            $currentValue = (string)get_env_variable($fieldMeta['env'], '');
                            ?>
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-slate-700" for="<?php echo htmlspecialchars($fieldId); ?>">
                                    <?php echo htmlspecialchars($fieldMeta['label']); ?>
                                </label>
                                <?php if ($fieldType === 'select'): ?>
                                    <select id="<?php echo htmlspecialchars($fieldId); ?>"
                                            name="<?php echo htmlspecialchars($fieldKey); ?>"
                                            aria-label="<?php echo htmlspecialchars($fieldMeta['label']); ?>"
                                            class="<?php echo $formSelectClasses; ?>">
                                        <?php foreach (($fieldMeta['options'] ?? []) as $optionValue => $optionLabel): ?>
                                            <option value="<?php echo htmlspecialchars($optionValue); ?>" <?php echo $currentValue === (string)$optionValue ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($optionLabel); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input type="<?php echo htmlspecialchars($fieldType); ?>"
                                           id="<?php echo htmlspecialchars($fieldId); ?>"
                                           name="<?php echo htmlspecialchars($fieldKey); ?>"
                                           value="<?php echo htmlspecialchars($currentValue); ?>"
                                           autocomplete="off"
                                           aria-label="<?php echo htmlspecialchars($fieldMeta['label']); ?>"
                                           class="<?php echo $formControlClasses; ?>"
                                           <?php echo !empty($fieldMeta['placeholder']) ? 'placeholder="' . htmlspecialchars($fieldMeta['placeholder']) . '"' : ''; ?>>
                                <?php endif; ?>
                                <?php if (!empty($fieldMeta['helper'])): ?>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($fieldMeta['helper']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center justify-end">
            <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                <i class="fa-solid fa-plug"></i>
                Save Integrations
            </button>
        </div>
    </form>
</section>
