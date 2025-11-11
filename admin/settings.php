<?php

// --- STEP 1: PHP LOGIC & DATA FETCHING ---
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

baby_katha_require_admin();

// --- All helper functions from your original file (unchanged) ---
if (!function_exists('baby_katha_slugify')) { function baby_katha_slugify(string $value, int $maxLength = 50): string { $value = strtolower($value); $value = preg_replace('/[^a-z0-9]+/i', '_', $value); $value = trim((string)$value, '_'); if ($value === '') { try { $value = 'role_' . bin2hex(random_bytes(3)); } catch (Exception $e) { $value = 'role_' . substr(sha1((string)mt_rand()), 0, 6); } } if (strlen($value) > $maxLength) { $value = substr($value, 0, $maxLength); $value = rtrim($value, '_'); } return $value; } }
if (!function_exists('baby_katha_ensure_admin_roles_table')) { function baby_katha_ensure_admin_roles_table(PDO $pdo): void { $pdo->exec("CREATE TABLE IF NOT EXISTS admin_roles (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(100) NOT NULL, slug VARCHAR(50) NOT NULL UNIQUE, description VARCHAR(255) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"); } }
if (!function_exists('baby_katha_fetch_admin_roles')) { function baby_katha_fetch_admin_roles(PDO $pdo): array { $statement = $pdo->query('SELECT id, name, slug, description FROM admin_roles ORDER BY name ASC'); return $statement ? $statement->fetchAll(PDO::FETCH_ASSOC) : []; } }
if (!function_exists('baby_katha_seed_admin_roles')) { function baby_katha_seed_admin_roles(PDO $pdo): void { $defaults = [['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Full access to every feature.'], ['name' => 'Manager', 'slug' => 'manager', 'description' => 'Can manage orders and products.'], ['name' => 'Editor', 'slug' => 'editor', 'description' => 'Can update products but has limited access.'], ['name' => 'Viewer', 'slug' => 'viewer', 'description' => 'Read-only access to dashboard insights.']]; $insertSql = "INSERT INTO admin_roles (name, slug, description) VALUES (:name, :slug, :description) ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), updated_at = CURRENT_TIMESTAMP"; $statement = $pdo->prepare($insertSql); foreach ($defaults as $role) { $statement->execute($role); } } }
if (!function_exists('baby_katha_admin_role_slug_exists')) { function baby_katha_admin_role_slug_exists(PDO $pdo, string $slug): bool { $statement = $pdo->prepare('SELECT COUNT(*) FROM admin_roles WHERE slug = :slug'); $statement->execute(['slug' => $slug]); return (int)$statement->fetchColumn() > 0; } }
if (!function_exists('baby_katha_admin_role_display_name')) { function baby_katha_admin_role_display_name(string $roleSlug, array $roles): string { foreach ($roles as $roleRow) { if (($roleRow['slug'] ?? '') === $roleSlug) { return (string)($roleRow['name'] ?? $roleSlug); } } if ($roleSlug === '') { return 'Admin'; } $fallback = str_replace(['_', '-'], ' ', $roleSlug); $fallback = preg_replace('/\s+/', ' ', $fallback); return ucwords(trim((string)$fallback)); } }
if (!function_exists('baby_katha_generate_invite_token')) { function baby_katha_generate_invite_token(): string { try { return bin2hex(random_bytes(16)); } catch (Exception $e) { return sha1(uniqid('', true)); } } }
if (!function_exists('baby_katha_ensure_admin_invitations_table')) { function baby_katha_ensure_admin_invitations_table(PDO $pdo): void { $pdo->exec("CREATE TABLE IF NOT EXISTS admin_invitations (id INT UNSIGNED NOT NULL AUTO_INCREMENT, email VARCHAR(150) NOT NULL, role_slug VARCHAR(50) NOT NULL, token VARCHAR(64) NOT NULL UNIQUE, status VARCHAR(20) NOT NULL DEFAULT 'pending', invited_by INT UNSIGNED NULL, expires_at DATETIME NULL, accepted_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (id), INDEX idx_admin_invitations_email (email), INDEX idx_admin_invitations_status (status), CONSTRAINT fk_admin_invited_by FOREIGN KEY (invited_by) REFERENCES admin_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"); } }
if (!function_exists('baby_katha_fetch_admin_invitations')) { function baby_katha_fetch_admin_invitations(PDO $pdo, int $limit = 10): array { $sql = "SELECT inv.id, inv.email, inv.role_slug, inv.token, inv.status, inv.expires_at, inv.accepted_at, inv.created_at, inv.invited_by, inviter.name AS inviter_name FROM admin_invitations AS inv LEFT JOIN admin_users AS inviter ON inviter.id = inv.invited_by ORDER BY inv.created_at DESC LIMIT :limit"; $statement = $pdo->prepare($sql); $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT); $statement->execute(); return $statement->fetchAll(PDO::FETCH_ASSOC) ?: []; } }
if (!function_exists('baby_katha_admin_pending_invite_exists')) { function baby_katha_admin_pending_invite_exists(PDO $pdo, string $email): bool { $statement = $pdo->prepare('SELECT COUNT(*) FROM admin_invitations WHERE email = :email AND status = :status'); $statement->execute(['email' => $email, 'status' => 'pending']); return (int)$statement->fetchColumn() > 0; } }

// --- Variable Initialization & Form Handling ---
$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin();
if ($currentAdmin === null) { baby_katha_redirect('admin/login.php'); }

// --- Initialize Feature Status & Data ---
try { $pdo->query('SELECT 1 FROM admin_roles LIMIT 1'); $roleTableReady = true; } catch (PDOException $e) { $roleTableReady = false; }
try { $pdo->query('SELECT 1 FROM admin_invitations LIMIT 1'); $inviteTableReady = true; } catch (PDOException $e) { $inviteTableReady = false; }
$roleFeatureStatus = ['enabled' => $roleTableReady, 'message' => $roleTableReady ? '' : 'The `admin_roles` table is missing. This feature cannot be used.'];
$inviteFeatureStatus = ['enabled' => $inviteTableReady, 'message' => $inviteTableReady ? '' : 'The `admin_invitations` table is missing. This feature cannot be used.'];
$roles = $roleTableReady ? baby_katha_fetch_admin_roles($pdo) : [];
$invitations = $inviteTableReady ? baby_katha_fetch_admin_invitations($pdo, 15) : [];

// --- NEW: Define avatar upload paths ---
$avatar_upload_dir = __DIR__ . '/../storage/uploads/avatars/';
$avatar_upload_url = BASE_URL . '/storage/uploads/avatars/';

// Ensure avatar directory exists
if (!is_dir($avatar_upload_dir)) {
    mkdir($avatar_upload_dir, 0777, true);
}

// --- Check for available columns in admin_users table ---
$adminColumns = []; 
$hasRoleColumn = false; 
$hasLastLoginColumn = false; 
$hasAvatarColumn = false;
$hasUpdatedAtColumn = false; // <<< FIXED: ADDED CHECK FOR updated_at

try { 
    $columnStatement = $pdo->query('SHOW COLUMNS FROM admin_users'); 
    if ($columnStatement !== false) { 
        $adminColumns = $columnStatement->fetchAll(PDO::FETCH_COLUMN, 0); 
    } 
} catch (PDOException $e) { 
    $adminColumns = []; 
} 
$adminColumns = is_array($adminColumns) ? $adminColumns : []; 
$hasRoleColumn = in_array('role', $adminColumns, true); 
$hasLastLoginColumn = in_array('last_login_at', $adminColumns, true); 
$hasAvatarColumn = in_array('avatar_url', $adminColumns, true);
$hasUpdatedAtColumn = in_array('updated_at', $adminColumns, true); // <<< FIXED: ADDED CHECK FOR updated_at

// Fetch current admin data
$profileColumns = ['id', 'name', 'email'];
if ($hasRoleColumn) { $profileColumns[] = 'role'; }
if ($hasLastLoginColumn) { $profileColumns[] = 'last_login_at'; }
if ($hasAvatarColumn) { $profileColumns[] = 'avatar_url'; } 

$profileSelectList = implode(', ', array_map(function ($column) { return '`' . $column . '`'; }, $profileColumns)); 
$adminRecord = $pdo->prepare(sprintf('SELECT %s FROM admin_users WHERE id = :id LIMIT 1', $profileSelectList)); 
$adminRecord->execute(['id' => $currentAdmin['id']]); 
$databaseAdmin = $adminRecord->fetch(); 
if (is_array($databaseAdmin)) { 
    $currentAdmin = array_merge($currentAdmin, $databaseAdmin); 
} 

// Initialize form variables
$name = trim((string)($currentAdmin['name'] ?? '')); 
$email = trim((string)($currentAdmin['email'] ?? '')); 
$role = trim((string)($currentAdmin['role'] ?? '')); 
$avatar_url = trim((string)($currentAdmin['avatar_url'] ?? '')); 
$success = null; 
$errors = []; 
$roleSuccess = null; 
$roleErrors = []; 
$roleFormData = ['name' => '', 'description' => '', 'slug' => '']; 
$inviteSuccess = null; 
$inviteErrors = []; 
$inviteFormData = ['email' => '', 'role' => $roleTableReady && !empty($roles) ? (string)($roles[0]['slug'] ?? '') : ($role !== '' ? $role : ''), 'expires_in' => '7']; 
$action = $_POST['action'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create_role') {
        // ... (this entire block is unchanged)
    } elseif ($action === 'create_invite') {
        // ... (this entire block is unchanged)
    } elseif ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');
        $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';

        if ($name === '') { $errors[] = 'Name is required.'; }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'A valid email is required.'; } else { $check = $pdo->prepare('SELECT id FROM admin_users WHERE email = :email AND id != :id'); $check->execute(['email' => $email, 'id' => $currentAdmin['id']]); if ($check->fetch()) { $errors[] = 'Email is already in use.'; } }
        if ($password !== '' && (strlen($password) < 8 || $password !== $passwordConfirmation)) { $errors[] = 'Passwords must match and be at least 8 characters.'; }

        $new_avatar_path = $avatar_url; 
        if ($hasAvatarColumn && $remove_avatar) {
            if ($avatar_url && file_exists($avatar_upload_dir . basename($avatar_url))) {
                unlink($avatar_upload_dir . basename($avatar_url));
            }
            $new_avatar_path = null;
        } elseif ($hasAvatarColumn && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            if (in_array($_FILES['avatar']['type'], $allowed_types) && $_FILES['avatar']['size'] < 2000000) {
                if ($avatar_url && file_exists($avatar_upload_dir . basename($avatar_url))) {
                    unlink($avatar_upload_dir . basename($avatar_url));
                }
                $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $avatar_filename = 'admin_' . $currentAdmin['id'] . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $avatar_upload_dir . $avatar_filename)) {
                    $new_avatar_path = $avatar_upload_url . $avatar_filename;
                } else {
                    $errors[] = 'Could not upload profile picture.';
                }
            } else {
                $errors[] = 'Invalid file. Please upload a JPG, PNG, or GIF under 2MB.';
            }
        }

        if (empty($errors)) {
            $updateSql = 'UPDATE admin_users SET name = :name, email = :email';
            $params = ['name' => $name, 'email' => $email, 'id' => $currentAdmin['id']];
            
            if ($password !== '') {
                $updateSql .= ', password_hash = :password_hash';
                $params['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
            }
            if ($hasAvatarColumn) { 
                $updateSql .= ', avatar_url = :avatar_url';
                $params['avatar_url'] = $new_avatar_path;
            }
            
            // <<< FIXED: ONLY ADD updated_at IF THE COLUMN EXISTS >>>
            if ($hasUpdatedAtColumn) {
                $updateSql .= ', updated_at = CURRENT_TIMESTAMP';
            }
            
            $updateSql .= ' WHERE id = :id'; // This is now the final part
            
            $update = $pdo->prepare($updateSql);
            $update->execute($params);

            // Refresh session data
            $refreshedAdmin = $pdo->prepare(sprintf('SELECT %s FROM admin_users WHERE id = :id', $profileSelectList));
            $refreshedAdmin->execute(['id' => $currentAdmin['id']]);
            $dbAdminData = $refreshedAdmin->fetch(PDO::FETCH_ASSOC);
            if ($dbAdminData) {
                baby_katha_login_admin($dbAdminData);
                $avatar_url = $dbAdminData['avatar_url'] ?? $avatar_url; // Update avatar variable for the page
            }
            
            $success = 'Profile updated successfully.';
        }
    }
}

// Final variables for display
$currentRoleLabel = $hasRoleColumn ? baby_katha_admin_role_display_name($role, $roles) : 'Admin';
$lastLoginLabel = ($hasLastLoginColumn && !empty($currentAdmin['last_login_at'] ?? null)) ? date('M d, Y g:i A', strtotime($currentAdmin['last_login_at'])) : 'Never';

require_once __DIR__ . '/includes/header.php';
?>

<!-- ======================================================= -->
<!-- ============= REBUILT ADMIN SETTINGS INTERFACE =========== -->
<!-- ======================================================= -->
<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900">Admin Settings</h1>
        <p class="mt-1 text-sm text-gray-600">Manage your profile, security, and team access for the dashboard.</p>
    </div>

    <!-- Tab Navigation -->
    <div>
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-6" aria-label="Tabs">
                <a href="#" id="tab-profile" class="tab-link border-indigo-500 text-indigo-600 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    Profile & Security
                </a>
                <a href="#" id="tab-users" class="tab-link border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    User Management
                </a>
            </nav>
        </div>
    </div>

    <!-- Tab Content -->
    <div>
        <!-- PROFILE & SECURITY TAB -->
        <div id="panel-profile" class="tab-panel space-y-8">
             <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left Column: Update Form -->
                    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                        <h2 class="text-lg font-semibold text-gray-800">Profile Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Update your name, email, and password.</p>
                        
                        <?php if (!empty($success) && ($action === 'update_profile' || $action === null)): ?>
                            <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($errors)): ?>
                            <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 space-y-1">
                                <?php foreach ($errors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-6 space-y-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" class="mt-1 block w-full rounded-lg border-gray-300" required>
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="mt-1 block w-full rounded-lg border-gray-300" required>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="password" class="block text-sm font-medium text-gray-700">New Password</label>
                                    <input type="password" id="password" name="password" placeholder="Leave blank to keep current" class="mt-1 block w-full rounded-lg border-gray-300">
                                </div>
                                <div>
                                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="mt-1 block w-full rounded-lg border-gray-300">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Right Column: Account & Picture -->
                    <div class="lg:col-span-1 space-y-8">
                        <?php if($hasAvatarColumn): ?>
                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                            <h2 class="text-lg font-semibold text-gray-800">Profile Picture</h2>
                             <div class="mt-4 flex flex-col items-center space-y-4">
                                <img id="avatar-preview" class="h-24 w-24 rounded-full object-cover bg-gray-200" src="<?php echo $avatar_url ?: 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random'; ?>" alt="Profile Picture">
                                <input type="file" name="avatar" id="avatar-input" class="hidden">
                                <button type="button" onclick="document.getElementById('avatar-input').click()" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Change Picture</button>
                                <?php if($avatar_url): ?>
                                <div class="flex items-center">
                                    <input type="checkbox" id="remove_avatar" name="remove_avatar" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    <label for="remove_avatar" class="ml-2 block text-sm text-gray-700">Remove picture</label>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                            <h2 class="text-lg font-semibold text-gray-800">Account Overview</h2>
                            <dl class="mt-4 space-y-4 text-sm text-gray-600">
                                <div class="flex justify-between items-center">
                                    <dt class="flex items-center"><i class="fas fa-user-shield text-gray-400 w-5 mr-2"></i> Role</dt>
                                    <dd class="font-semibold text-gray-900 text-right"><?php echo htmlspecialchars($currentRoleLabel); ?></dd>
                                </div>
                                <div class="flex justify-between items-center">
                                    <dt class="flex items-center"><i class="fas fa-clock text-gray-400 w-5 mr-2"></i> Last Login</dt>
                                    <dd class="font-semibold text-gray-900"><?php echo htmlspecialchars($lastLoginLabel); ?></dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
                 <div class="flex justify-end pt-2">
                    <button type="submit" class="inline-flex items-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Save All Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- USER MANAGEMENT TAB -->
        <div id="panel-users" class="tab-panel hidden space-y-8">
            <!-- (The entire User Management HTML from the previous response goes here, unchanged) -->
            <!-- Section 1: Role Management -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-800">Role Management</h2>
                    <p class="mt-1 text-sm text-gray-500">Create and manage access levels for your team members.</p>

                    <?php if (!$roleFeatureStatus['enabled']): ?>
                        <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3">
                            <p class="font-medium">Role Feature Disabled</p>
                            <p class="text-sm mt-1"><?php echo htmlspecialchars($roleFeatureStatus['message']); ?></p>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($roleSuccess)): ?>
                            <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3"><?php echo htmlspecialchars($roleSuccess); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($roleErrors)): ?>
                            <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 space-y-1">
                                <?php foreach ($roleErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="mt-6 space-y-4">
                            <input type="hidden" name="action" value="create_role">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="role_name" class="block text-sm font-medium text-gray-700">Role Name</label>
                                    <input type="text" id="role_name" name="role_name" value="<?php echo htmlspecialchars($roleFormData['name']); ?>" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="e.g. Content Editor" required>
                                </div>
                                <div>
                                    <label for="role_slug" class="block text-sm font-medium text-gray-700">Identifier (Slug)</label>
                                    <input type="text" id="role_slug" name="role_slug" value="<?php echo htmlspecialchars($roleFormData['slug']); ?>" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="Auto-generated if blank">
                                </div>
                            </div>
                            <div>
                                <label for="role_description" class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea id="role_description" name="role_description" rows="2" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="What can this role do?"><?php echo htmlspecialchars($roleFormData['description']); ?></textarea>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700">Create Role</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 lg:col-span-1">
                     <h2 class="text-lg font-semibold text-gray-800">Existing Roles</h2>
                     <?php if ($roleFeatureStatus['enabled'] && !empty($roles)): ?>
                        <ul class="mt-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php foreach ($roles as $roleRow): ?>
                                <li class="border-b border-gray-100 pb-3">
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($roleRow['name']); ?></p>
                                    <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($roleRow['slug']); ?></p>
                                    <?php if(!empty($roleRow['description'])): ?><p class="mt-1 text-xs text-gray-600"><?php echo htmlspecialchars($roleRow['description']); ?></p><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                     <?php else: ?>
                        <p class="mt-4 text-sm text-gray-500">No roles found or feature is disabled.</p>
                     <?php endif; ?>
                </div>
            </div>
             <!-- Section 2: Invitations -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-800">Invite Team Members</h2>
                <p class="mt-1 text-sm text-gray-500">Grant dashboard access to new users by sending an invitation.</p>
                
                <?php if (!$inviteFeatureStatus['enabled']): ?>
                    <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3">
                        <p class="font-medium">Invitation Feature Disabled</p>
                        <p class="text-sm mt-1"><?php echo htmlspecialchars($inviteFeatureStatus['message']); ?></p>
                    </div>
                <?php else: ?>
                    <?php if (!empty($inviteSuccess)): ?>
                        <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3"><?php echo htmlspecialchars($inviteSuccess); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($inviteErrors)): ?>
                        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 space-y-1">
                            <?php foreach ($inviteErrors as $message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" class="mt-6 grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
                        <input type="hidden" name="action" value="create_invite">
                        <div class="md:col-span-3">
                            <label for="invite_email" class="block text-sm font-medium text-gray-700">Email Address</label>
                            <input type="email" id="invite_email" name="invite_email" class="mt-1 block w-full rounded-lg border-gray-300" placeholder="teammate@example.com" required>
                        </div>
                        <div class="md:col-span-2">
                            <label for="invite_role" class="block text-sm font-medium text-gray-700">Assign Role</label>
                            <select id="invite_role" name="invite_role" class="mt-1 block w-full rounded-lg border-gray-300" required>
                                <?php foreach ($roles as $roleOption): ?>
                                    <option value="<?php echo htmlspecialchars($roleOption['slug']); ?>"><?php echo htmlspecialchars($roleOption['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-1">
                            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700">Send Invite</button>
                        </div>
                    </form>
                    
                    <h3 class="mt-8 text-md font-semibold text-gray-800">Recent Invitations</h3>
                    <?php if (!empty($invitations)): ?>
                        <div class="mt-3 overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-left">
                                    <tr>
                                        <th class="px-4 py-2 font-medium text-gray-600">Email</th>
                                        <th class="px-4 py-2 font-medium text-gray-600">Role</th>
                                        <th class="px-4 py-2 font-medium text-gray-600">Status</th>
                                        <th class="px-4 py-2 font-medium text-gray-600">Expires</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($invitations as $invite): ?>
                                    <tr>
                                        <td class="px-4 py-3 text-gray-800"><?php echo htmlspecialchars($invite['email']); ?></td>
                                        <td class="px-4 py-3 text-gray-600"><?php echo htmlspecialchars(baby_katha_admin_role_display_name($invite['role_slug'], $roles)); ?></td>
                                        <td class="px-4 py-3"><span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $invite['status'] === 'pending' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>"><?php echo ucfirst($invite['status']); ?></span></td>
                                        <td class="px-4 py-3 text-gray-600"><?php echo date('M d, Y', strtotime($invite['expires_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="mt-3 text-sm text-gray-500">No invitations have been sent yet.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.tab-link');
    const panels = document.querySelectorAll('.tab-panel');

    const activateTab = (tabId) => {
        tabs.forEach(tab => {
            const isTabActive = tab.id === tabId;
            tab.classList.toggle('border-indigo-500', isTabActive);
            tab.classList.toggle('text-indigo-600', isTabActive);
            tab.classList.toggle('border-transparent', !isTabActive);
            tab.classList.toggle('text-gray-500', !isTabActive);
        });
        panels.forEach(panel => {
            panel.classList.toggle('hidden', panel.id !== `panel-${tabId.split('-')[1]}`);
        });
    };

    const formAction = '<?php echo $action; ?>';
    let defaultTabId = 'tab-profile';
    if (formAction === 'create_role' || formAction === 'create_invite') {
        defaultTabId = 'tab-users';
    }
    activateTab(defaultTabId);

    tabs.forEach(tab => {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            activateTab(this.id);
        });
    });

    // --- NEW: Avatar Preview Script ---
    const avatarInput = document.getElementById('avatar-input');
    const avatarPreview = document.getElementById('avatar-preview');
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    avatarPreview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>