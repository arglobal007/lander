<?php
declare(strict_types=1);

/**
 * Settings Tab Component - Security & Activity
 * Password policy enforcement and admin audit logs.
 */

$isSecurityPanelActive = $activeTab === 'security';
?>

<section id="settings-panel-security"
         class="settings-panel <?php echo $isSecurityPanelActive ? '' : 'hidden'; ?>"
         data-settings-panel="security"
         aria-hidden="<?php echo $isSecurityPanelActive ? 'false' : 'true'; ?>">
    <?php render_feedback($messages['security']); ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="settings-card space-y-5 lg:col-span-1">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Security</p>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Password Policy</h2>
                <p class="text-xs sm:text-sm text-slate-500">Applies across admin and moderator accounts.</p>
            </div>
            <form method="post" class="space-y-4">
                <input type="hidden" name="action" value="save_password_policy">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($settingsCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <label for="min_password_length" class="block text-sm font-medium text-slate-700 mb-1">Minimum Length</label>
                    <input type="number" id="min_password_length" name="min_password_length" min="4" value="<?php echo (int)$passwordPolicy['min_length']; ?>" autocomplete="off" aria-label="Minimum Length" class="<?php echo $formControlClasses; ?>">
                </div>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" id="require_special_character" name="require_special_character" class="mt-1 rounded border-slate-300 text-orange-600 focus:ring-orange-500" <?php echo !empty($passwordPolicy['require_special']) ? 'checked' : ''; ?>>
                    <span class="text-sm text-slate-700">Require at least one special character</span>
                </label>
                <button type="submit" class="w-full <?php echo $primaryButtonClasses; ?> justify-center">Update Policy</button>
            </form>
        </div>
        <div class="settings-card lg:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Audit Trail</p>
                    <h2 class="text-xl font-semibold text-slate-900">Recent Activity</h2>
                    <p class="text-sm text-slate-500">Showing the latest <?php echo count($activityLogs); ?> security-relevant actions.</p>
                </div>
            </div>
            <div class="overflow-hidden border border-slate-200 rounded-2xl">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">IP Address</th>
                            <th class="px-4 py-3">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        <?php if ($activityLogs === []): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-5 text-center text-slate-500 text-sm">No activity recorded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($activityLogs as $log): ?>
                                <tr>
                                    <td class="px-4 py-4 text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($log['actor_name']); ?></td>
                                    <td class="px-4 py-4 text-sm text-slate-600"><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td class="px-4 py-4 text-sm text-slate-500"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td class="px-4 py-4 text-sm text-slate-500"><?php echo $log['created_at'] ? date('M j, Y g:i A', strtotime($log['created_at'])) : 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
