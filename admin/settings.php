<?php declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin();
$currentAdminId = (int)($currentAdmin['id'] ?? 0);
$currentAdminRole = $currentAdmin['role'] ?? 'super_admin';

const PERMISSION_CATEGORIES = [
    'orders'     => 'Orders & Fulfilment',
    'catalog'    => 'Catalog & Inventory',
    'customers'  => 'Customers & Support',
    'marketing'  => 'Marketing & Tracking',
    'finance'    => 'Finance & Reconciliation',
    'reports'    => 'Reporting & Insights',
    'team'       => 'Team & HR',
    'settings'   => 'Platform Settings',
];

$permissionCatalog = [
    'orders.view'        => ['label' => 'View Orders',            'category' => 'orders',    'description' => 'View orders list and read basic order details.'],
    'orders.fulfill'     => ['label' => 'Fulfil / Update Orders', 'category' => 'orders',    'description' => 'Update order statuses, assign couriers, or cancel orders.'],
    'catalog.manage'     => ['label' => 'Manage Catalog',         'category' => 'catalog',   'description' => 'Create and edit products, bundles, and landing pages.'],
    'inventory.adjust'   => ['label' => 'Adjust Inventory',       'category' => 'catalog',   'description' => 'Change stock levels and batches.'],
    'customers.manage'   => ['label' => 'Manage Customers',       'category' => 'customers', 'description' => 'Edit customer profiles, notes, or blacklist entries.'],
    'support.escalate'   => ['label' => 'Escalate Support Cases', 'category' => 'customers', 'description' => 'Escalate complaints and issue refunds or replacements.'],
    'marketing.manage'   => ['label' => 'Manage Campaign Assets', 'category' => 'marketing', 'description' => 'Update pixels, GTM IDs, coupons, and automations.'],
    'finance.view'       => ['label' => 'View Finance Dashboard', 'category' => 'finance',   'description' => 'View COD reconciliation, payout status, and invoices.'],
    'finance.manage'     => ['label' => 'Manage Finance',         'category' => 'finance',   'description' => 'Approve payouts, edit COD adjustments, download statements.'],
    'reports.view'       => ['label' => 'View BI Reports',        'category' => 'reports',   'description' => 'View dashboards, KPIs, and performance analytics.'],
    'reports.export'     => ['label' => 'Export Reports',         'category' => 'reports',   'description' => 'Download CSV/Excel data exports.'],
    'team.manage'        => ['label' => 'Manage Team Accounts',   'category' => 'team',      'description' => 'Create accounts, update roles, and disable access.'],
    'team.invite'        => ['label' => 'Invite New Admins',      'category' => 'team',      'description' => 'Send invite links to new managers and moderators.'],
    'settings.manage'    => ['label' => 'Platform Settings',      'category' => 'settings',  'description' => 'Change global configs, integrations, and automation rules.'],
];

$defaultRoleMatrix = [
    'super_admin' => array_keys($permissionCatalog),
    'manager'     => ['orders.view','orders.fulfill','catalog.manage','inventory.adjust','customers.manage','marketing.manage','finance.view','reports.view','reports.export','team.invite'],
    'moderator'   => ['orders.view','orders.fulfill','customers.manage','support.escalate','catalog.manage','marketing.manage','reports.view'],
    'editor'      => ['catalog.manage','marketing.manage','reports.view'],
    'viewer'      => ['orders.view','reports.view'],
];

bootstrap_admin_tables($pdo, $permissionCatalog, $defaultRoleMatrix);

$hasRoleColumn      = table_has_column($pdo, 'admin_users', 'role');
$hasAvatarColumn    = table_has_column($pdo, 'admin_users', 'avatar_url');
$hasUpdatedAtColumn = table_has_column($pdo, 'admin_users', 'updated_at');
$hasLastLoginColumn = table_has_column($pdo, 'admin_users', 'last_login_at');

$roleSuccess = $roleErrors = $permSuccess = $permErrors = $inviteSuccess = $inviteErrors = [];
$teamAssignSuccess = $teamAssignErrors = [];
$teamCreateSuccess = $teamCreateErrors = [];
$profileErrors = [];
$profileSuccess = null;

$action = $_POST['action'] ?? null;

function log_admin_event(PDO $pdo, int $adminId, string $action, array $meta = []): void
{
    $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, action, meta, created_at) VALUES (:admin_id, :action, :meta, NOW())')
        ->execute([
            'admin_id' => $adminId,
            'action'   => $action,
            'meta'     => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
}

function sync_role_permissions(PDO $pdo, string $roleSlug, array $permissionKeys): void
{
    $pdo->prepare('DELETE FROM admin_role_permissions WHERE role_slug = :role')->execute(['role' => $roleSlug]);
    if (empty($permissionKeys)) {
        return;
    }
    $insert = $pdo->prepare('INSERT INTO admin_role_permissions (role_slug, permission_key) VALUES (:role, :permission)');
    foreach (array_unique($permissionKeys) as $key) {
        $insert->execute(['role' => $roleSlug, 'permission' => $key]);
    }
}

function table_has_column(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . ':' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        $cache[$key] = false;
        return false;
    }

    $quotedColumn = $pdo->quote($column);
    $sql = sprintf('SHOW COLUMNS FROM `%s` LIKE %s', $table, $quotedColumn);
    $stmt = $pdo->query($sql);
    $cache[$key] = $stmt && $stmt->fetchColumn();
    return (bool)$cache[$key];
}

function bootstrap_admin_tables(PDO $pdo, array $permissionCatalog, array $defaultRoleMatrix): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_roles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, slug VARCHAR(50) NOT NULL UNIQUE, description VARCHAR(255) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_permissions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, key_name VARCHAR(100) NOT NULL UNIQUE, label VARCHAR(120) NOT NULL, category VARCHAR(50) NOT NULL, description VARCHAR(255) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_role_permissions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, role_slug VARCHAR(50) NOT NULL, permission_key VARCHAR(100) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_role_permission (role_slug, permission_key), CONSTRAINT fk_role_permission_role FOREIGN KEY (role_slug) REFERENCES admin_roles (slug) ON DELETE CASCADE, CONSTRAINT fk_role_permission_perm FOREIGN KEY (permission_key) REFERENCES admin_permissions (key_name) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_activity_logs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT UNSIGNED NULL, action VARCHAR(120) NOT NULL, meta JSON NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_admin (admin_id), INDEX idx_action (action), CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES admin_users (id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_invitations (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL, role_slug VARCHAR(50) NOT NULL, token VARCHAR(64) NOT NULL UNIQUE, status ENUM('pending','accepted','expired') NOT NULL DEFAULT 'pending', invited_by INT UNSIGNED NULL, expires_at DATETIME NULL, accepted_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, CONSTRAINT fk_invite_role FOREIGN KEY (role_slug) REFERENCES admin_roles (slug) ON DELETE CASCADE, CONSTRAINT fk_invite_admin FOREIGN KEY (invited_by) REFERENCES admin_users (id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $upsertRole = $pdo->prepare("INSERT INTO admin_roles (name, slug, description) VALUES (:name, :slug, :description) ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)");
    foreach ($defaultRoleMatrix as $slug => $permissions) {
        $label = ucwords(str_replace('_', ' ', $slug));
        $upsertRole->execute(['name' => $label, 'slug' => $slug, 'description' => ucfirst($label) . ' role']);
    }

    $insertPermission = $pdo->prepare("INSERT INTO admin_permissions (key_name, label, category, description) VALUES (:key, :label, :category, :description) ON DUPLICATE KEY UPDATE label = VALUES(label), category = VALUES(category), description = VALUES(description)");
    foreach ($permissionCatalog as $key => $meta) {
        $insertPermission->execute(['key' => $key, 'label' => $meta['label'], 'category' => $meta['category'], 'description' => $meta['description']]);
    }

    $roleHasPerm = $pdo->prepare('SELECT COUNT(*) FROM admin_role_permissions WHERE role_slug = :role');
    foreach ($defaultRoleMatrix as $slug => $permissions) {
        $roleHasPerm->execute(['role' => $slug]);
        if ((int)$roleHasPerm->fetchColumn() === 0) {
            sync_role_permissions($pdo, $slug, $permissions);
        }
    }
}

function fetch_roles(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, slug, description FROM admin_roles ORDER BY name');
    return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

function fetch_role_permissions(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT role_slug, permission_key FROM admin_role_permissions');
    $map = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $map[$row['role_slug']][] = $row['permission_key'];
    }
    return $map;
}

function fetch_admin_users(PDO $pdo): array
{
    $select = 'id, name, email';
    if (table_has_column($pdo, 'admin_users', 'role')) {
        $select .= ', role';
    }
    if (table_has_column($pdo, 'admin_users', 'last_login_at')) {
        $select .= ', last_login_at';
    }
    $stmt = $pdo->query("SELECT {$select} FROM admin_users ORDER BY name");
    return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

function fetch_admin_invitations(PDO $pdo, int $limit = 20): array
{
    $sql = "SELECT inv.*, inviter.name AS inviter_name FROM admin_invitations AS inv LEFT JOIN admin_users AS inviter ON inviter.id = inv.invited_by ORDER BY inv.created_at DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function fetch_activity_logs(PDO $pdo, int $limit = 15): array
{
    $sql = "SELECT l.id, l.admin_id, l.action, l.meta, l.created_at, u.name AS admin_name FROM admin_activity_logs AS l LEFT JOIN admin_users AS u ON u.id = l.admin_id ORDER BY l.created_at DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

if (!function_exists('baby_katha_admin_role_display_name')) {
    function baby_katha_admin_role_display_name(string $roleSlug, array $roles): string
    {
        foreach ($roles as $roleRow) {
            if (($roleRow['slug'] ?? '') === $roleSlug) {
                return (string)($roleRow['name'] ?? $roleSlug);
            }
        }
        if ($roleSlug === '') {
            return 'Admin';
        }
        $fallback = str_replace(['_', '-'], ' ', $roleSlug);
        $fallback = preg_replace('/\s+/', ' ', $fallback);
        return ucwords(trim((string)$fallback));
    }
}

$rolePermissionsMap = fetch_role_permissions($pdo);
$roles = fetch_roles($pdo);
$adminUsers = fetch_admin_users($pdo);
$invitations = fetch_admin_invitations($pdo);
$activityLogs = fetch_activity_logs($pdo);

$currentRolePermissions = $rolePermissionsMap[$currentAdminRole] ?? [];
$canManageTeam = in_array('team.manage', $currentRolePermissions, true) || $currentAdminRole === 'super_admin';
$canInvite = in_array('team.invite', $currentRolePermissions, true) || $currentAdminRole === 'super_admin';

$avatarUrl = $currentAdmin['avatar_url'] ?? null;
$name = $currentAdmin['name'] ?? '';
$email = $currentAdmin['email'] ?? '';


$profileSuccess = null;

if (($action === 'update_profile')) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if ($name === '') {
        $profileErrors[] = 'Name is required.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profileErrors[] = 'A valid email is required.';
    }
    if ($password !== '' && $password !== $passwordConfirmation) {
        $profileErrors[] = 'Passwords do not match.';
    }

    if ($hasAvatarColumn && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];
        $sizeLimit = 2 * 1024 * 1024;
        $allowedTypes = ['image/jpeg','image/png','image/gif'];
        if (!in_array($file['type'], $allowedTypes, true) || $file['size'] > $sizeLimit) {
            $profileErrors[] = 'Avatar must be JPG, PNG, or GIF under 2MB.';
        } else {
            $uploadDir = __DIR__ . '/../storage/uploads/avatars';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $avatarFile = 'admin_' . $currentAdminId . '_' . time() . '.' . $ext;
            $destination = $uploadDir . '/' . $avatarFile;
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                $profileErrors[] = 'Failed to upload avatar.';
            } else {
                $avatarUrl = 'storage/uploads/avatars/' . $avatarFile;
            }
        }
    }

    if ($hasAvatarColumn && isset($_POST['remove_avatar'])) {
        $avatarUrl = null;
    }

    if (empty($profileErrors)) {
        $sql = 'UPDATE admin_users SET name = :name, email = :email';
        $params = ['name' => $name, 'email' => $email, 'id' => $currentAdminId];
        if ($password !== '') {
            $sql .= ', password_hash = :password_hash';
            $params['password_hash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        }
        if ($hasAvatarColumn) {
            $sql .= ', avatar_url = :avatar_url';
            $params['avatar_url'] = $avatarUrl;
        }
        if ($hasUpdatedAtColumn) {
            $sql .= ', updated_at = CURRENT_TIMESTAMP';
        }
        $sql .= ' WHERE id = :id';
        $pdo->prepare($sql)->execute($params);
        $profileSuccess = 'Profile updated successfully.';
        log_admin_event($pdo, $currentAdminId, 'profile.updated');
    }
}

if ($action === 'create_role' && $canManageTeam) {
    $roleName = trim($_POST['role_name'] ?? '');
    $roleSlug = trim($_POST['role_slug'] ?? '');
    $roleDescription = trim($_POST['role_description'] ?? '');
    $selectedPermissions = $_POST['permissions'] ?? [];
    if ($roleName === '') {
        $roleErrors[] = 'Role name is required.';
    }
    if ($roleSlug === '') {
        $roleSlug = baby_katha_slugify($roleName);
    } else {
        $roleSlug = baby_katha_slugify($roleSlug);
    }
    if (empty($roleErrors)) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM admin_roles WHERE slug = :slug');
        $exists->execute(['slug' => $roleSlug]);
        if ($exists->fetchColumn() > 0) {
            $roleErrors[] = 'Role slug already exists.';
        }
    }
    if (empty($roleErrors)) {
        $pdo->prepare('INSERT INTO admin_roles (name, slug, description) VALUES (:name, :slug, :description)')
            ->execute([
                'name' => $roleName,
                'slug' => $roleSlug,
                'description' => $roleDescription !== '' ? $roleDescription : null,
            ]);
        sync_role_permissions($pdo, $roleSlug, $selectedPermissions);
        $roleSuccess[] = 'Role created successfully.';
        log_admin_event($pdo, $currentAdminId, 'role.created', ['role' => $roleSlug]);
    }
}

if ($action === 'update_role_permissions' && $canManageTeam) {
    $targetRole = $_POST['target_role'] ?? '';
    $selectedPerms = $_POST['role_permissions'] ?? [];
    if ($targetRole === '') {
        $permErrors[] = 'Select a role to update.';
    } else {
        sync_role_permissions($pdo, $targetRole, $selectedPerms);
        $permSuccess[] = 'Permissions updated.';
        log_admin_event($pdo, $currentAdminId, 'role.permissions_updated', ['role' => $targetRole]);
    }
}

if ($action === 'assign_user_role' && $canManageTeam && $hasRoleColumn) {
    $userId = (int)($_POST['user_id'] ?? 0);
    $roleSlug = $_POST['role_slug'] ?? '';
    if ($userId === 0 || $roleSlug === '') {
        $teamAssignErrors[] = 'User and role are required.';
    } else {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM admin_roles WHERE slug = :slug');
        $exists->execute(['slug' => $roleSlug]);
        if ($exists->fetchColumn() == 0) {
            $teamAssignErrors[] = 'Invalid role selected.';
        } else {
            $pdo->prepare('UPDATE admin_users SET role = :role WHERE id = :id')->execute(['role' => $roleSlug, 'id' => $userId]);
            $teamAssignSuccess[] = 'User role updated.';
            log_admin_event($pdo, $currentAdminId, 'user.role_updated', ['user_id' => $userId, 'role' => $roleSlug]);
        }
    }
}

if ($action === 'create_admin_user' && $canManageTeam) {
    $newName = trim($_POST['new_admin_name'] ?? '');
    $newEmail = trim($_POST['new_admin_email'] ?? '');
    $newPassword = $_POST['new_admin_password'] ?? '';
    $newRole = $_POST['new_admin_role'] ?? '';

    if ($newName === '') {
        $teamCreateErrors[] = 'Full name is required.';
    }
    if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $teamCreateErrors[] = 'A valid email address is required.';
    }
    if ($newPassword === '' || strlen($newPassword) < 6) {
        $teamCreateErrors[] = 'Password must be at least 6 characters.';
    }

    if ($hasRoleColumn) {
        $validRoleSlugs = array_map(static function (array $role): string {
            return (string)($role['slug'] ?? '');
        }, $roles);
        if ($newRole === '' || !in_array($newRole, $validRoleSlugs, true)) {
            $newRole = $validRoleSlugs[0] ?? 'viewer';
        }
    }

    if (empty($teamCreateErrors)) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email = :email');
        $exists->execute(['email' => $newEmail]);
        if ($exists->fetchColumn() > 0) {
            $teamCreateErrors[] = 'An account with that email already exists.';
        }
    }

    if (empty($teamCreateErrors)) {
        $insertSql = 'INSERT INTO admin_users (name, email, password_hash';
        $placeholders = 'VALUES (:name, :email, :password_hash';
        $params = [
            'name' => $newName,
            'email' => $newEmail,
            'password_hash' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
        ];

        if ($hasRoleColumn) {
            $insertSql .= ', role';
            $placeholders .= ', :role';
            $params['role'] = $newRole;
        }

        $insertSql .= ') ';
        $placeholders .= ')';
        $finalSql = $insertSql . $placeholders;
        $pdo->prepare($finalSql)->execute($params);

        $teamCreateSuccess[] = 'Administrator account created for ' . $newEmail . '.';
        log_admin_event($pdo, $currentAdminId, 'user.created', ['email' => $newEmail, 'role' => $params['role'] ?? null]);
    }
}

if ($action === 'create_invite' && $canInvite) {
    $inviteEmail = trim($_POST['invite_email'] ?? '');
    $inviteRole  = trim($_POST['invite_role'] ?? '');
    $expiresIn   = (int)($_POST['invite_expiry'] ?? 7);
    if ($inviteEmail === '' || !filter_var($inviteEmail, FILTER_VALIDATE_EMAIL)) {
        $inviteErrors[] = 'A valid email address is required for invitations.';
    }
    if ($inviteRole === '') {
        $inviteErrors[] = 'Select a role for the invite.';
    }
    if (empty($inviteErrors)) {
        $token = bin2hex(random_bytes(16));
        $expiresAt = (new DateTimeImmutable("+{$expiresIn} days"))->format('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO admin_invitations (email, role_slug, token, invited_by, expires_at) VALUES (:email, :role, :token, :invited_by, :expires_at)')
            ->execute([
                'email' => $inviteEmail,
                'role' => $inviteRole,
                'token' => $token,
                'invited_by' => $currentAdminId ?: null,
                'expires_at' => $expiresAt,
            ]);
        $inviteSuccess[] = 'Invitation created. Share: ' . rtrim(BASE_URL, '/') . '/admin/accept-invite.php?token=' . $token;
        log_admin_event($pdo, $currentAdminId, 'invite.created', ['email' => $inviteEmail, 'role' => $inviteRole]);
    }
}

$rolePermissionsMap = fetch_role_permissions($pdo);
$roles = fetch_roles($pdo);
$adminUsers = fetch_admin_users($pdo);
$invitations = fetch_admin_invitations($pdo);
$activityLogs = fetch_activity_logs($pdo);

$lastLoginLabel = ($hasLastLoginColumn && !empty($currentAdmin['last_login_at'] ?? null))
    ? date('M d, Y g:i A', strtotime($currentAdmin['last_login_at']))
    : 'Never';

require_once __DIR__ . '/includes/header.php';
?>


<div class="space-y-8">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Control Room</p>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Administrator Settings</h1>
        <p class="text-sm text-slate-600">Maintain your profile, assign roles, and orchestrate advanced permissions for the entire commerce operations team.</p>
    </div>

    <div class="border-b border-gray-200">
        <nav class="-mb-px flex flex-wrap gap-4 text-sm font-medium" aria-label="Tabs">
            <a href="#" data-panel="profile" class="tab-btn border-indigo-500 text-indigo-600 whitespace-nowrap py-3 border-b-2">Profile & Security</a>
            <a href="#" data-panel="roles" class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-3 border-b-2">Roles & Permissions</a>
            <a href="#" data-panel="team" class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-3 border-b-2">Team & Invitations</a>
            <a href="#" data-panel="activity" class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-3 border-b-2">Security & Activity</a>
        </nav>
    </div>

    <div id="panel-profile" class="panel space-y-8">
        <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <input type="hidden" name="action" value="update_profile">
            <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl shadow-sm p-6 space-y-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Profile & Credentials</h2>
                    <p class="text-sm text-slate-500">Keep your login and contact information accurate.</p>
                </div>
                <?php if (!empty($profileSuccess)): ?>
                    <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3"><?php echo htmlspecialchars($profileSuccess); ?></div>
                <?php endif; ?>
                <?php if (!empty($profileErrors)): ?>
                    <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 space-y-1">
                        <?php foreach ($profileErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="grid gap-4">
                    <label class="block text-sm font-medium text-slate-700">Full Name
                        <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Email Address
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block text-sm font-medium text-slate-700">New Password
                            <input type="password" name="password" placeholder="Leave blank to keep current" class="mt-1 block w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Confirm Password
                            <input type="password" name="password_confirmation" class="mt-1 block w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </label>
                    </div>
                </div>
            </div>
            <div class="space-y-6">
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-slate-900">Account Snapshot</h3>
                    <dl class="mt-4 space-y-3 text-sm text-slate-600">
                        <div class="flex justify-between">
                            <dt class="font-medium">Role</dt>
                            <dd class="text-slate-900 font-semibold"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $currentAdminRole))); ?></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="font-medium">Last Login</dt>
                            <dd class="text-slate-900 font-semibold"><?php echo htmlspecialchars($lastLoginLabel); ?></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="font-medium">MFA</dt>
                            <dd class="text-amber-600 font-medium">Disabled</dd>
                        </div>
                    </dl>
                </div>
                <?php if ($hasAvatarColumn): ?>
                    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 space-y-4 text-center">
                        <div class="flex justify-center">
                            <img id="avatar-preview" src="<?php echo $avatarUrl ? htmlspecialchars($avatarUrl) : 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random'; ?>" class="h-24 w-24 rounded-full object-cover border border-gray-100" alt="Avatar">
                        </div>
                        <input type="file" name="avatar" id="avatar-input" class="hidden">
                        <div class="flex flex-col gap-2">
                            <button type="button" onclick="document.getElementById('avatar-input').click()" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Change Picture</button>
                            <?php if ($avatarUrl): ?>
                                <label class="text-xs text-slate-600 inline-flex items-center justify-center gap-2">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-gray-300 text-indigo-600">
                                    Remove current photo
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <button type="submit" class="w-full inline-flex justify-center items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Save Profile</button>
            </div>
        </form>
    </div>

    <div id="panel-roles" class="panel hidden space-y-8">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <div class="xl:col-span-1 bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-slate-900">Create New Role</h2>
                <p class="text-sm text-slate-500">Define a role for operations such as Warehouse Manager, Support Lead, or Finance Controller.</p>
                <?php if (!empty($roleSuccess)): ?><div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3"><?php foreach ($roleSuccess as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!empty($roleErrors)): ?><div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3"><?php foreach ($roleErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!$canManageTeam): ?>
                    <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3">Only Super Admin or users with the <strong>team.manage</strong> permission can create/edit roles.</div>
                <?php else: ?>
                    <form method="post" class="mt-6 space-y-4">
                        <input type="hidden" name="action" value="create_role">
                        <label class="block text-sm font-medium text-slate-700">Role Name
                            <input type="text" name="role_name" class="mt-1 block w-full rounded-lg border-gray-300" required placeholder="e.g. Warehouse Manager">
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Identifier (Slug)
                            <input type="text" name="role_slug" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="Auto-generated if blank">
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Description
                            <textarea name="role_description" rows="2" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="Short description of responsibilities."></textarea>
                        </label>
                        <div class="space-y-2">
                            <p class="text-sm font-medium text-slate-700">Default Permissions</p>
                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <?php foreach ($permissionCatalog as $key => $meta): ?>
                                    <label class="inline-flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 border border-slate-100">
                                        <input type="checkbox" name="permissions[]" value="<?php echo $key; ?>" class="rounded text-indigo-600 border-gray-300 mt-1">
                                        <span>
                                            <span class="font-medium text-slate-900"><?php echo htmlspecialchars($meta['label']); ?></span><br>
                                            <span class="text-xs text-slate-500"><?php echo htmlspecialchars($meta['description']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="submit" class="w-full inline-flex justify-center items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Create Role</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="xl:col-span-2 bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Permission Matrix</h2>
                        <p class="text-sm text-slate-500">Toggle granular permissions per role.</p>
                    </div>
                    <div class="w-full md:w-60">
                        <label class="text-sm font-semibold text-slate-700">Role</label>
                        <select id="permission-role-select" class="mt-1 block w-full rounded-lg border-gray-300">
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role['slug']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php if (!empty($permSuccess)): ?><div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3"><?php foreach ($permSuccess as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!empty($permErrors)): ?><div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3"><?php foreach ($permErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <form method="post" class="mt-6 space-y-6">
                    <input type="hidden" name="action" value="update_role_permissions">
                    <input type="hidden" name="target_role" id="target-role-input">
                    <?php foreach (PERMISSION_CATEGORIES as $categoryKey => $categoryLabel): ?>
                        <div class="border border-slate-100 rounded-xl p-4">
                            <p class="text-sm font-semibold text-slate-900 mb-3"><?php echo htmlspecialchars($categoryLabel); ?></p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                                <?php foreach ($permissionCatalog as $key => $meta): if ($meta['category'] !== $categoryKey) continue; ?>
                                    <label class="inline-flex items-start gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2">
                                        <input type="checkbox" class="permission-checkbox mt-1 rounded text-indigo-600 border-gray-300" name="role_permissions[]" value="<?php echo htmlspecialchars($key); ?>">
                                        <span>
                                            <span class="font-medium text-slate-900"><?php echo htmlspecialchars($meta['label']); ?></span><br>
                                            <span class="text-xs text-slate-500"><?php echo htmlspecialchars($meta['description']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save Permissions</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="panel-team" class="panel hidden space-y-8">
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Team Directory</h2>
                        <p class="text-sm text-slate-500">Assign roles, deactivate sessions, and keep an eye on access levels.</p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"><?php echo count($adminUsers); ?> active</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($adminUsers as $admin): ?>
                        <form method="post" class="flex items-center justify-between px-6 py-4 gap-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($admin['name']); ?></p>
                                <p class="text-xs text-slate-500"><?php echo htmlspecialchars($admin['email']); ?></p>
                                <?php if ($hasLastLoginColumn && !empty($admin['last_login_at'])): ?>
                                    <p class="text-xs text-slate-400">Last login: <?php echo date('M d, g:i A', strtotime($admin['last_login_at'])); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if ($hasRoleColumn && $canManageTeam && $admin['id'] !== $currentAdminId): ?>
                                <div class="flex items-center gap-2">
                                    <input type="hidden" name="action" value="assign_user_role">
                                    <input type="hidden" name="user_id" value="<?php echo $admin['id']; ?>">
                                    <select name="role_slug" class="rounded-lg border-gray-300 text-sm">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo htmlspecialchars($role['slug']); ?>" <?php echo (($admin['role'] ?? '') === $role['slug']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-gray-50">Update</button>
                                </div>
                            <?php else: ?>
                                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-slate-100 text-slate-600"><?php echo htmlspecialchars(baby_katha_admin_role_display_name($admin['role'] ?? '', $roles)); ?></span>
                            <?php endif; ?>
                        </form>
                    <?php endforeach; ?>
                    <?php if (empty($adminUsers)): ?><p class="px-6 py-4 text-sm text-slate-500">No administrators found.</p><?php endif; ?>
                </div>
                <?php if (!empty($teamAssignSuccess)): ?><div class="px-6 py-3 bg-green-50 border-t border-green-200 text-sm text-green-800"><?php echo htmlspecialchars(implode(' ', $teamAssignSuccess)); ?></div><?php endif; ?>
                <?php if (!empty($teamAssignErrors)): ?><div class="px-6 py-3 bg-red-50 border-t border-red-200 text-sm text-red-700"><?php echo htmlspecialchars(implode(' ', $teamAssignErrors)); ?></div><?php endif; ?>
            </div>

            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-slate-900">Create Admin / Moderator</h2>
                    <p class="text-sm text-slate-500">Provision accounts instantly with predefined roles.</p>
                </div>
                <?php if (!empty($teamCreateSuccess)): ?><div class="px-6 pt-4 text-sm text-green-700 bg-green-50 border-b border-green-200 space-y-1"><?php foreach ($teamCreateSuccess as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!empty($teamCreateErrors)): ?><div class="px-6 pt-4 text-sm text-red-700 bg-red-50 border-b border-red-200 space-y-1"><?php foreach ($teamCreateErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!$canManageTeam): ?>
                    <p class="px-6 py-6 text-sm text-slate-500">You do not have permission to create administrator accounts.</p>
                <?php else: ?>
                    <form method="post" class="px-6 py-6 space-y-4">
                        <input type="hidden" name="action" value="create_admin_user">
                        <label class="block text-sm font-medium text-slate-700">Full Name
                            <input type="text" name="new_admin_name" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="Jane Manager" required>
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Email Address
                            <input type="email" name="new_admin_email" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="manager@example.com" required>
                        </label>
                        <?php if ($hasRoleColumn): ?>
                            <label class="block text-sm font-medium text-slate-700">Role
                                <select name="new_admin_role" class="mt-1 block w-full rounded-lg border-gray-300">
                                    <?php foreach ($roles as $role): ?><option value="<?php echo htmlspecialchars($role['slug']); ?>"><?php echo htmlspecialchars($role['name']); ?></option><?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                        <label class="block text-sm font-medium text-slate-700">Temporary Password
                            <input type="password" name="new_admin_password" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="Minimum 6 characters" required>
                        </label>
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Create Account</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Invite Moderators & Managers</h2>
                        <p class="text-sm text-slate-500">Generate invite links that expire automatically.</p>
                    </div>
                </div>
                <?php if (!empty($inviteSuccess)): ?><div class="px-6 pt-4 text-sm text-green-700 bg-green-50 border-b border-green-200 space-y-1"><?php foreach ($inviteSuccess as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!empty($inviteErrors)): ?><div class="px-6 pt-4 text-sm text-red-700 bg-red-50 border-b border-red-200 space-y-1"><?php foreach ($inviteErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php if (!$canInvite): ?>
                    <p class="px-6 py-6 text-sm text-slate-500">You do not have permission to send invitations.</p>
                <?php else: ?>
                    <form method="post" class="px-6 py-6 space-y-4">
                        <input type="hidden" name="action" value="create_invite">
                        <label class="block text-sm font-medium text-slate-700">Email Address
                            <input type="email" name="invite_email" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="manager@example.com" required>
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Role
                            <select name="invite_role" class="mt-1 block w-full rounded-lg border-gray-300" required>
                                <?php foreach ($roles as $role): ?><option value="<?php echo htmlspecialchars($role['slug']); ?>"><?php echo htmlspecialchars($role['name']); ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label class="block text-sm font-medium text-slate-700">Expires In
                            <select name="invite_expiry" class="mt-1 block w-full rounded-lg border-gray-300">
                                <option value="3">3 days</option>
                                <option value="7" selected>7 days</option>
                                <option value="14">14 days</option>
                            </select>
                        </label>
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Generate Invite Link</button>
                    </form>
                    <div class="px-6 py-4 border-t border-gray-100">
                        <h3 class="text-sm font-semibold text-slate-900">Recent Invitations</h3>
                        <?php if (!empty($invitations)): ?>
                            <ul class="mt-3 space-y-3 text-sm text-slate-600 max-h-60 overflow-y-auto">
                                <?php foreach ($invitations as $invite): ?>
                                    <li class="rounded-lg border border-slate-100 px-3 py-2 bg-slate-50">
                                        <div class="flex justify-between">
                                            <span class="font-medium text-slate-900"><?php echo htmlspecialchars($invite['email']); ?></span>
                                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?php echo $invite['status'] === 'pending' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>"><?php echo ucfirst($invite['status']); ?></span>
                                        </div>
                                        <p class="text-xs text-slate-500"><?php echo htmlspecialchars(baby_katha_admin_role_display_name($invite['role_slug'], $roles)); ?> • Expires <?php echo date('M d, Y', strtotime($invite['expires_at'])); ?></p>
                                        <?php if ($invite['status'] === 'pending'): ?><p class="text-xs text-indigo-600 mt-1 break-all"><?php echo rtrim(BASE_URL, '/') . '/admin/accept-invite.php?token=' . $invite['token']; ?></p><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?><p class="text-xs text-slate-500 mt-2">No invitations have been issued.</p><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="panel-activity" class="panel hidden space-y-8">
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Security & Activity Timeline</h2>
                    <p class="text-sm text-slate-500">Recent admin events, permission changes, and login highlights.</p>
                </div>
                <button class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-gray-50" type="button">Download CSV</button>
            </div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($activityLogs as $log): ?>
                    <?php $meta = json_decode($log['meta'] ?? '[]', true) ?: []; ?>
                    <div class="px-6 py-4 flex items-center justify-between text-sm">
                        <div>
                            <p class="font-medium text-slate-900"><?php echo htmlspecialchars($log['action']); ?></p>
                            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($log['admin_name'] ?? 'System'); ?> • <?php echo date('M d, Y g:i A', strtotime($log['created_at'])); ?></p>
                            <?php if (!empty($meta)): ?><p class="text-xs text-slate-400"><?php echo htmlspecialchars(json_encode($meta)); ?></p><?php endif; ?>
                        </div>
                        <span class="text-xs text-slate-500">#<?php echo (int)$log['id']; ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($activityLogs)): ?><p class="px-6 py-4 text-sm text-slate-500">No activity logged yet.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.panel');
    const rolePermissions = <?php echo json_encode($rolePermissionsMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const roleSelect = document.getElementById('permission-role-select');
    const targetRoleInput = document.getElementById('target-role-input');
    const permissionCheckboxes = document.querySelectorAll('.permission-checkbox');
    const avatarInput = document.getElementById('avatar-input');
    const avatarPreview = document.getElementById('avatar-preview');

    const showPanel = (panel) => {
        panels.forEach(p => p.classList.add('hidden'));
        document.getElementById(`panel-${panel}`).classList.remove('hidden');
        tabs.forEach(t => {
            const isActive = t.dataset.panel === panel;
            t.classList.toggle('border-indigo-500', isActive);
            t.classList.toggle('text-indigo-600', isActive);
            t.classList.toggle('border-transparent', !isActive);
            t.classList.toggle('text-gray-500', !isActive);
        });
    };

    tabs.forEach(tab => {
        tab.addEventListener('click', (event) => {
            event.preventDefault();
            showPanel(tab.dataset.panel);
        });
    });

    const initialPanel = <?php echo json_encode(in_array($action, ['create_role','update_role_permissions','create_invite','assign_user_role']) ? 'roles' : 'profile'); ?>;
    showPanel(initialPanel);

    const hydratePermissions = (roleSlug) => {
        permissionCheckboxes.forEach(cb => {
            cb.checked = (rolePermissions[roleSlug] || []).includes(cb.value);
        });
        targetRoleInput.value = roleSlug;
    };

    if (roleSelect) {
        hydratePermissions(roleSelect.value);
        roleSelect.addEventListener('change', () => hydratePermissions(roleSelect.value));
    }

    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => { avatarPreview.src = e.target.result; };
            reader.readAsDataURL(file);
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

