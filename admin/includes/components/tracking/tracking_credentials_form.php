<?php
/**
 * Tracking Hub Credentials Form & Help Box
 *
 * @package Khajurabazar
 * @version 3.124.0
 */
?>
<main class="space-y-6">
    <form id="tracking-form">
        <!-- Hidden Inputs -->
        <input type="hidden" name="tracking_level_slug" id="tracking_level_slug" value="<?php echo htmlspecialchars($currentSlug); ?>">
        <input type="hidden" name="csrf_token" id="tracking-csrf-token" value="<?php echo htmlspecialchars($trackingCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

        <!-- Credentials Card -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-semibold text-slate-800">Credentials</h2>
            </div>
            
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Meta Pixel ID (Always Visible) -->
                <div class="col-span-1">
                    <label for="pixel_id" class="block mb-2 text-sm font-medium text-slate-900">Meta Pixel ID</label>
                    <input type="text" id="pixel_id" name="pixel_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="Ex: 1234567890">
                </div>

                <!-- Currency (Always Visible) -->
                <div class="col-span-1">
                    <label for="currency_code" class="block mb-2 text-sm font-medium text-slate-900">Currency</label>
                    <select id="currency_code" name="currency_code" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5">
                        <option value="BDT">BDT (Bangladeshi Taka)</option>
                        <option value="USD">USD (US Dollar)</option>
                    </select>
                </div>

                <!-- CAPI Token (Robust & Elite) -->
                <div class="col-span-1 md:col-span-2" data-scope="robust,elite">
                    <label for="pixel_access_token" class="block mb-2 text-sm font-medium text-slate-900">Meta CAPI Access Token</label>
                    <div class="relative">
                        <input type="password" id="pixel_access_token" name="pixel_access_token" autocomplete="new-password" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5 pr-12 font-mono text-xs" placeholder="EAAG... (Server-side token)">
                        <button type="button" id="toggle-pixel-access-token" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700 focus:outline-none" aria-label="Show access token">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Required for Server-Side Tracking.</p>
                </div>

                <!-- GTM ID (Elite Only) -->
                <div class="col-span-1" data-scope="elite">
                    <label for="gtm_id" class="block mb-2 text-sm font-medium text-slate-900">GTM Container ID</label>
                    <input type="text" id="gtm_id" name="gtm_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="GTM-XXXXXXX">
                </div>

                <!-- GA4 ID (Elite Only) -->
                <div class="col-span-1" data-scope="elite">
                    <label for="analytics_measurement_id" class="block mb-2 text-sm font-medium text-slate-900">GA4 Measurement ID</label>
                    <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="G-XXXXXXXXXX">
                </div>

                <!-- Ads Conversion ID (All) -->
                <div class="col-span-1">
                    <label for="ads_conv_id" class="block mb-2 text-sm font-medium text-slate-900">Ads Conversion ID <span class="text-gray-400 font-normal">(Optional)</span></label>
                    <input type="text" id="ads_conv_id" name="ads_conv_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="AW-XXXXXXX">
                </div>

                <!-- Ads Label (All) -->
                <div class="col-span-1">
                    <label for="ads_conv_label" class="block mb-2 text-sm font-medium text-slate-900">Ads Conversion Label <span class="text-gray-400 font-normal">(Optional)</span></label>
                    <input type="text" id="ads_conv_label" name="ads_conv_label" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="XXXX-XXXX">
                </div>
            </div>

            <!-- Form Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="submit" id="save-config" data-loading-text="Saving..." data-global-label="Save Global Settings" data-landing-label="Save Page Override" class="text-white bg-[var(--accent-color)] hover:bg-[#067a96] focus:ring-4 focus:outline-none focus:ring-cyan-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center inline-flex items-center gap-2">
                    <i class="fas fa-save"></i>
                    <span data-label>Save Global Settings</span>
                </button>
            </div>
        </div>
    </form>
    
    <!-- Information / Help Section -->
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800">
        <div class="flex items-start gap-3">
            <i class="fas fa-info-circle mt-1 text-blue-600"></i>
            <div>
                <p class="font-semibold">Tips:</p>
                <ul class="list-disc list-inside mt-1 space-y-1 text-blue-700">
                    <li>Changes are not live until you click <b>Generate Assets</b>.</li>
                    <li><b>Elite</b> mode requires a GTM container. You can export ours using the button on the left.</li>
                </ul>
            </div>
        </div>
    </div>
</main>
