<?php
declare(strict_types=1);

/**
 * Settings Tab Component - Roles & Permissions
 * Role-based access control (RBAC) governance for admin accounts.
 */

$isRolesPanelActive = $activeTab === 'roles';
?>

<section id="settings-panel-roles"
         class="settings-panel <?php echo $isRolesPanelActive ? '' : 'hidden'; ?>"
         data-settings-panel="roles"
         aria-hidden="<?php echo $isRolesPanelActive ? 'false' : 'true'; ?>">
    <?php render_feedback($messages['roles']); ?>
    <?php if (empty($roles)): ?>
        <div class="settings-card">
            <p class="text-sm text-slate-600">No admin roles are defined yet. Seed the <strong>admin_roles</strong> table to start governing access.</p>
        </div>
    <?php else: ?>
        <div class="settings-card space-y-6">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-orange-500">Roles &amp; Permissions</p>
                <h2 class="text-2xl font-semibold text-slate-900">Access Control for Admins</h2>
                <p class="text-sm text-slate-500">Choose a role and toggle the precise capabilities it should retain.</p>
            </div>
            <form method="post" class="space-y-8" id="role-permissions-form">
                <input type="hidden" name="action" value="save_role_permissions">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($settingsCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <label for="role-selector" class="block text-sm font-medium text-slate-700 mb-1">Select Role</label>
                        <select id="role-selector" name="role_id" aria-label="Select Role" class="<?php echo $formSelectClasses; ?>">
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo (int)$role['id']; ?>" <?php echo $selectedRoleId === (int)$role['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-2 text-sm text-slate-500">Changes apply instantly and affect every admin assigned to this role.</p>
                    </div>
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-sm text-slate-600">
                        Extend the <code>$permissionGroups</code> array in settings to expose new toggles here.
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($permissionGroups as $groupKey => $groupMeta): ?>
                        <div class="border border-slate-200 rounded-2xl p-5 space-y-4">
                            <div>
                                <h4 class="font-semibold text-slate-900"><?php echo htmlspecialchars($groupMeta['label']); ?></h4>
                                <p class="text-sm text-slate-500">Toggle the capabilities this role can access.</p>
                            </div>
                            <div class="space-y-3">
                                <?php foreach ($groupMeta['permissions'] as $permissionKey => $permissionMeta): ?>
                                    <?php
                                    $inputId = 'permission-' . preg_replace('/[^a-z0-9]+/i', '-', $permissionKey);
                                    $isChecked = $selectedRoleId !== 0 && isset($rolePermissionsMap[$selectedRoleId][$permissionKey]);
                                    ?>
                                    <label for="<?php echo htmlspecialchars($inputId); ?>" class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox"
                                               id="<?php echo htmlspecialchars($inputId); ?>"
                                               name="permissions[]"
                                               value="<?php echo htmlspecialchars($permissionKey); ?>"
                                               data-permission-key="<?php echo htmlspecialchars($permissionKey); ?>"
                                               class="mt-1 rounded border-slate-300 text-orange-600 focus:ring-orange-500"
                                               <?php echo $isChecked ? 'checked' : ''; ?>>
                                        <span>
                                            <span class="font-medium text-slate-900"><?php echo htmlspecialchars($permissionMeta['label']); ?></span>
                                            <span class="block text-sm text-slate-500"><?php echo htmlspecialchars($permissionMeta['description']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex items-center justify-end">
                    <button type="submit" class="<?php echo $primaryButtonClasses; ?>">Save Permissions</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</section>
