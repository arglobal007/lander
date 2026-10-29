<?php
declare(strict_types=1);

/**
 * Settings Tab Component - General Settings
 * Brand identity, support contact numbers, and currency/timezone defaults.
 */

$isGeneralPanelActive = $activeTab === 'general';
$siteLogoPath = (string)($generalSettings['site_logo'] ?? '');
$siteLogoUrl = $siteLogoPath !== '' ? '/' . ltrim($siteLogoPath, '/') : null;
?>

<section id="settings-panel-general"
         class="settings-panel <?php echo $isGeneralPanelActive ? '' : 'hidden'; ?>"
         data-settings-panel="general"
         aria-hidden="<?php echo $isGeneralPanelActive ? 'false' : 'true'; ?>">
    <?php render_feedback($messages['general']); ?>
    <form method="post" class="space-y-6" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_general_settings">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($settingsCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">General</p>
            <h2 class="text-2xl font-semibold text-slate-900">Define the platform's defaults</h2>
            <p class="text-sm text-slate-500">Set the brand identity, contact channels, and localisation preferences consumed across every landing page and dashboard.</p>
        </div>
        <div class="space-y-6">
            <div class="settings-card space-y-5">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Brand Identity</p>
                    <h3 class="text-xl font-semibold text-slate-900">How the platform shows up</h3>
                    <p class="text-sm text-slate-500">Configure the name and visual mark that appear across admin chrome and outbound communications.</p>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="site_name">Site Name</label>
                        <input type="text"
                               id="site_name"
                               name="site_name"
                               value="<?php echo htmlspecialchars($generalSettings['site_name']); ?>"
                               autocomplete="off"
                               aria-label="Site Name"
                               class="<?php echo $formControlClasses; ?>"
                               required>
                    </div>
                    <div class="space-y-3">
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="site_logo">Site Logo</label>
                        <div class="flex items-center gap-4">
                            <?php if ($siteLogoUrl): ?>
                                <div class="h-16 w-16 flex items-center justify-center rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
                                    <img src="<?php echo htmlspecialchars($siteLogoUrl); ?>" alt="Current site logo" class="max-h-12 w-auto object-contain">
                                </div>
                                <span class="text-sm text-slate-500">Current mark</span>
                            <?php else: ?>
                                <div class="h-16 w-full max-w-[10rem] rounded-2xl border-2 border-dashed border-slate-200 flex items-center justify-center text-xs font-medium text-slate-400">
                                    No logo uploaded
                                </div>
                            <?php endif; ?>
                        </div>
                        <input type="file"
                               name="site_logo"
                               id="site_logo"
                               accept="image/png,image/jpeg,image/svg+xml,image/webp"
                               aria-label="Site Logo"
                               class="block w-full text-xs text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-xs file:font-bold file:text-orange-600 hover:file:bg-orange-100 cursor-pointer">
                        <p class="text-xs text-slate-500">Upload PNG, SVG, JPG, or WEBP up to 4&nbsp;MB for crisp rendering across the suite.</p>
                    </div>
                </div>
            </div>

            <div class="settings-card space-y-5">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Contact &amp; Support</p>
                    <h3 class="text-xl font-semibold text-slate-900">Surface real humans when someone needs help</h3>
                    <p class="text-sm text-slate-500">Shared across receipts, alerts, and the employee workspace.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="support_phone">Support Phone</label>
                        <input type="text"
                               id="support_phone"
                               name="support_phone"
                               value="<?php echo htmlspecialchars($generalSettings['support_phone']); ?>"
                               autocomplete="off"
                               aria-label="Support Phone"
                               class="<?php echo $formControlClasses; ?>"
                               placeholder="+880 1X XXX XXXX">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="support_whatsapp">Support WhatsApp</label>
                        <input type="text"
                               id="support_whatsapp"
                               name="support_whatsapp"
                               value="<?php echo htmlspecialchars($generalSettings['support_whatsapp']); ?>"
                               autocomplete="off"
                               aria-label="Support WhatsApp"
                               class="<?php echo $formControlClasses; ?>"
                               placeholder="+880 1X XXX XXXX">
                    </div>
                </div>
            </div>

            <div class="settings-card space-y-5">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Platform Defaults</p>
                    <h3 class="text-xl font-semibold text-slate-900">Financial &amp; timezone assumptions</h3>
                    <p class="text-sm text-slate-500">Used whenever a landing page or automation doesn't override these values.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="default_currency">Default Currency</label>
                        <select id="default_currency" name="default_currency" class="<?php echo $formSelectClasses; ?>">
                            <?php foreach ($currencyOptions as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_currency'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="default_timezone">Default Timezone</label>
                        <select id="default_timezone" name="default_timezone" class="<?php echo $formSelectClasses; ?>">
                            <?php foreach ($timezoneOptions as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_timezone'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex items-center justify-end">
            <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                <i class="fa-solid fa-floppy-disk"></i>
                Save General Settings
            </button>
        </div>
    </form>
</section>
