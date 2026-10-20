<?php
/**
 * Tracking Hub Sidebar Component
 * Actions, Configuration Scope, and Plan Selector
 *
 * @package Khajurabazar
 * @version 3.124.0
 */
?>
<aside class="space-y-6 h-fit lg:sticky lg:top-6">
    <!-- Actions Card -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
        <h3 class="font-semibold text-lg mb-4 text-slate-800">Actions</h3>
        <div class="space-y-3">
            <button type="button" id="tool-generate-artifacts" data-loading-text="Generating..." class="w-full flex items-center justify-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold py-2.5 px-4 rounded-lg transition-colors">
                <i class="fas fa-cogs"></i> <span data-label>Generate Assets</span>
            </button>
            
            <button type="button" id="export-gtm-btn" class="w-full flex items-center justify-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold py-2.5 px-4 rounded-lg transition-colors opacity-50 cursor-not-allowed" disabled>
                <i class="fas fa-download"></i> Export GTM JSON
            </button>
            
            <button type="button" id="tool-run-verification" data-loading-text="Verifying..." class="w-full flex items-center justify-center gap-2 bg-[var(--accent-color)] text-white hover:bg-[#067a96] font-semibold py-2.5 px-4 rounded-lg transition-colors shadow-sm">
                <i class="fas fa-check-double"></i> <span data-label>Run Verification</span>
            </button>
        </div>
    </div>

    <hr class="border-slate-200">

    <!-- Configuration Scope -->
    <div>
        <label for="tracking_scope" class="block font-semibold text-slate-700 mb-2">Configuration Scope</label>
        <select id="tracking_scope" class="w-full bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-[var(--accent-color)] focus:border-[var(--accent-color)] block p-2.5">
            <option value="">Global Defaults (All Pages)</option>
            <?php foreach ($landingPages as $page): ?>
                <option value="<?php echo htmlspecialchars($page['filename']); ?>">
                    <?php echo htmlspecialchars($page['title'] ?? $page['filename']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="text-xs text-slate-500 mt-1">Select a page to override global settings.</p>
    </div>

    <!-- Tracking Plan Selector -->
    <div>
        <label class="block font-semibold text-slate-700 mb-2">Tracking Plan</label>
        <div class="space-y-3" id="level-selector">
            <?php foreach ($levels as $level): ?>
                <?php
                $slug = strtolower($level['slug']);
                $isActive = $slug === $currentSlug;
                ?>
                <div data-level="<?php echo htmlspecialchars($slug); ?>" class="plan-card <?php echo $isActive ? 'active' : ''; ?>">
                    <input type="radio" name="tracking_plan_choice" value="<?php echo htmlspecialchars($slug); ?>" class="sr-only plan-input" <?php echo $isActive ? 'checked' : ''; ?>>
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="font-bold text-slate-800 block"><?php echo htmlspecialchars($level['title']); ?></span>
                            <span class="text-xs text-slate-500"><?php echo $slug === 'elite' ? 'Pixel + CAPI + GTM + GA4' : ($slug === 'robust' ? 'Pixel + CAPI' : 'Pixel Only'); ?></span>
                        </div>
                        <div class="plan-indicator h-5 w-5 rounded-full border-2 <?php echo $isActive ? 'bg-[var(--accent-color)] border-transparent' : 'bg-slate-200 border-slate-300'; ?> flex items-center justify-center">
                            <?php if($isActive): ?><i class="fas fa-check text-white text-[10px]"></i><?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</aside>
