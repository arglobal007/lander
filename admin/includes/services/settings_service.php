<?php
declare(strict_types=1);

/**
 * Settings Business Logic & File Operations Service
 * Handles settings loading, storage, logo uploading, roles querying, and audit logging.
 * Strictly Rule 3 Compliant (< 210 lines safe buffer)
 * @version 3.371.0
 */

function ensure_storage_directory(string $filePath): void
{
    $dir = dirname($filePath);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
}

function load_settings_file(string $path, array $defaults): array
{
    if (!file_exists($path)) return $defaults;
    $raw = @file_get_contents($path);
    if ($raw === false) return $defaults;
    $data = json_decode($raw, true);
    return is_array($data) ? array_merge($defaults, $data) : $defaults;
}

function persist_settings_file(string $path, array $data): void
{
    ensure_storage_directory($path);
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($encoded === false || file_put_contents($path, $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Unable to persist settings to disk.');
    }
}

function fetch_admin_roles(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slug, name, description FROM admin_roles ORDER BY name');
    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
}

function fetch_role_permissions(PDO $pdo): array
{
    $map = [];
    $stmt = $pdo->query('SELECT role_id, permission_key FROM admin_role_permissions');
    if ($stmt) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $roleId = (int)($row['role_id'] ?? 0);
            $key = (string)($row['permission_key'] ?? '');
            if ($roleId > 0 && $key !== '') $map[$roleId][$key] = true;
        }
    }
    return $map;
}

function sync_role_permissions(PDO $pdo, int $roleId, array $permissionKeys): void
{
    $pdo->prepare('DELETE FROM admin_role_permissions WHERE role_id = :role_id')->execute(['role_id' => $roleId]);
    if ($permissionKeys === []) return;

    $insert = $pdo->prepare('INSERT INTO admin_role_permissions (role_id, permission_key) VALUES (:role_id, :permission_key)');
    foreach (array_unique($permissionKeys) as $permissionKey) {
        $insert->execute(['role_id' => $roleId, 'permission_key' => $permissionKey]);
    }
}

function fetch_admin_activity_logs(PDO $pdo, int $limit = 100): array
{
    $hasActorColumn = baby_katha_table_has_column($pdo, 'admin_activity_logs', 'actor_name');
    $actorSelection = $hasActorColumn ? 'al.actor_name' : 'NULL AS actor_name';
    $sql = "SELECT al.admin_id, {$actorSelection}, al.action, al.ip_address, al.created_at, au.name AS admin_name
            FROM admin_activity_logs AS al
            LEFT JOIN admin_users AS au ON au.id = al.admin_id
            ORDER BY al.created_at DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return array_map(static function (array $row): array {
        $actor = trim((string)($row['admin_name'] ?? ''));
        if ($actor === '') $actor = trim((string)($row['actor_name'] ?? ''));
        if ($actor === '') {
            $id = (int)($row['admin_id'] ?? 0);
            $actor = $id > 0 ? sprintf('Admin #%d', $id) : 'System';
        }
        return [
            'admin_id' => (int)($row['admin_id'] ?? 0), 'actor_name' => $actor,
            'action' => (string)($row['action'] ?? ''), 'ip_address' => (string)($row['ip_address'] ?? ''),
            'created_at' => $row['created_at'] ?? null,
        ];
    }, $rows);
}

if (!function_exists('log_admin_activity')) {
    function log_admin_activity(PDO $pdo, int $adminId, string $adminName, string $action, array $meta = []): void
    {
        ensure_activity_logs_table($pdo);
        $stmt = $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, actor_name, action, ip_address, meta) VALUES (:admin_id, :actor_name, :action, :ip_address, :meta)');
        $stmt->execute([
            'admin_id' => $adminId > 0 ? $adminId : null,
            'actor_name' => $adminName !== '' ? $adminName : 'System',
            'action' => $action, 'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}

function baby_katha_handle_site_logo_upload(array $file): string
{
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) return '';

    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server limit.',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the allowed limit.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please retry.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write the file to disk.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
    ];
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException($uploadErrors[$error] ?? ('Upload failed with error code ' . $error . '.'));
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) throw new RuntimeException('Invalid upload payload received.');
    if ((int)($file['size'] ?? 0) > 4 * 1024 * 1024) throw new RuntimeException('Logo must be 4 MB or smaller.');

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? (string)finfo_file($finfo, $tmpName) : '';
    if ($finfo) finfo_close($finfo);

    $allowedMime = [
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/pjpeg' => 'jpg',
        'image/webp' => 'webp', 'image/svg+xml' => 'svg',
    ];
    if (!isset($allowedMime[$mimeType])) throw new RuntimeException('Logo must be a PNG, JPG, WEBP, or SVG file.');

    $filename = sprintf('site-logo-%s-%s.%s', date('YmdHis'), bin2hex(random_bytes(4)), $allowedMime[$mimeType]);
    $destination = LANDER_ROOT_PATH . '/storage/uploads/branding/' . $filename;
    ensure_storage_directory($destination);
    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Unable to store the uploaded logo. Please try again.');
    }

    return 'storage/uploads/branding/' . $filename;
}

function baby_katha_delete_site_logo(string $relativePath): void
{
    $relativePath = trim($relativePath);
    if ($relativePath === '') return;

    $relativePath = ltrim($relativePath, '/');
    $absolutePath = LANDER_ROOT_PATH . '/' . $relativePath;
    $brandingRoot = realpath(LANDER_ROOT_PATH . '/storage/uploads/branding');
    $assetRealPath = realpath($absolutePath);

    if ($brandingRoot !== false && $assetRealPath !== false && str_starts_with($assetRealPath, $brandingRoot)) {
        @unlink($assetRealPath);
    }
}

function render_feedback(array $bag): void
{
    if (!empty($bag['success'])) {
        echo '<div class="mb-4 rounded-2xl border border-green-100 bg-green-50 px-4 py-3 text-sm text-green-800">' . htmlspecialchars($bag['success']) . '</div>';
    }
    if (!empty($bag['errors'])) {
        echo '<div class="mb-4 rounded-2xl border border-red-100 bg-red-50 px-4 py-3"><ul class="list-disc list-inside text-sm text-red-700 space-y-1">';
        foreach ($bag['errors'] as $error) echo '<li>' . htmlspecialchars($error) . '</li>';
        echo '</ul></div>';
    }
}
