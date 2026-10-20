<?php
declare(strict_types=1);

/**
 * Employee Profile Management & Security Service
 * Handles avatar upload, profile detail updates, and secure password changes.
 * Strictly adheres to FAANG modularity (< 240 lines).
 * @version 3.349.0
 */

class EmployeeProfileService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        self::ensureSchema($this->pdo);
    }

    public static function ensureSchema(PDO $pdo): void
    {
        try {
            $existing = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM employees");
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) $existing[strtolower((string)$col['Field'])] = true;
            }
            if (empty($existing['avatar'])) $pdo->exec("ALTER TABLE employees ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
            if (empty($existing['phone'])) $pdo->exec("ALTER TABLE employees ADD COLUMN phone VARCHAR(32) DEFAULT NULL");
            if (empty($existing['updated_at'])) $pdo->exec("ALTER TABLE employees ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        } catch (Throwable $e) {
            error_log('[EmployeeProfileService::ensureSchema] ' . $e->getMessage());
        }
    }

    public function getProfile(int $employeeId): ?array
    {
        if ($employeeId <= 0) return null;
        try {
            $stmt = $this->pdo->prepare("SELECT e.id, e.tenant_id, e.name, e.email, e.phone, e.avatar, e.role_id, e.is_active, e.created_at, COALESCE(er.role_name, er.role_key, 'Order Manager') AS role_title FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = :id LIMIT 1");
            $stmt->execute(['id' => $employeeId]);
            $emp = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$emp) return null;

            $pageStmt = $this->pdo->prepare("SELECT COUNT(*) FROM landing_page_assignments WHERE employee_id = :id");
            $pageStmt->execute(['id' => $employeeId]);
            $emp['assigned_pages_count'] = (int)$pageStmt->fetchColumn();

            $ordersStmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders o WHERE (o.assigned_employee_id = :id1 OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.order_id = o.id AND oa.employee_id = :id2) OR o.source_landing_page_id IN (SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = :id3))");
            $ordersStmt->execute(['id1' => $employeeId, 'id2' => $employeeId, 'id3' => $employeeId]);
            $emp['total_orders_count'] = (int)$ordersStmt->fetchColumn();

            $rawAvatar = trim((string)($emp['avatar'] ?? ''));
            $emp['avatar_url'] = ($rawAvatar !== '') ? (preg_match('#^(https?:)?//#i', $rawAvatar) ? $rawAvatar : rtrim(BASE_URL, '/') . '/' . ltrim($rawAvatar, '/')) : '';
            return $emp;
        } catch (Throwable $e) {
            error_log('[EmployeeProfileService::getProfile] ' . $e->getMessage());
            return null;
        }
    }

    public function updateProfile(int $employeeId, array $data, ?array $file = null): array
    {
        if ($employeeId <= 0) return ['success' => false, 'message' => 'অননুমোদিত এমপ্লয়ি সেশন।'];
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $phone = trim((string)($data['phone'] ?? ''));

        if ($name === '') return ['success' => false, 'message' => 'অনুগ্রহ করে আপনার নাম প্রদান করুন।'];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['success' => false, 'message' => 'একটি সঠিক ও বৈধ জিমেইল/ইমেইল এড্রেস লিখুন।'];

        try {
            $chk = $this->pdo->prepare("SELECT COUNT(*) FROM employees WHERE email = :email AND id <> :id");
            $chk->execute(['email' => $email, 'id' => $employeeId]);
            if ((int)$chk->fetchColumn() > 0) return ['success' => false, 'message' => 'এই জিমেইলটি ইতোমধ্যে অন্য একজন ব্যবহার করছেন।'];

            $avatarPath = null;
            if ($file && !empty($file['tmp_name']) && is_uploaded_file($file['tmp_name'])) {
                $uploadRes = $this->handleAvatarUpload($employeeId, $file);
                if (!$uploadRes['success']) return $uploadRes;
                $avatarPath = $uploadRes['path'];
            }

            if ($avatarPath !== null) {
                $upd = $this->pdo->prepare("UPDATE employees SET name = :name, email = :email, phone = :phone, avatar = :avatar WHERE id = :id");
                $upd->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'avatar' => $avatarPath, 'id' => $employeeId]);
            } else {
                $upd = $this->pdo->prepare("UPDATE employees SET name = :name, email = :email, phone = :phone WHERE id = :id");
                $upd->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'id' => $employeeId]);
            }

            if (isset($_SESSION['employee_data'])) {
                $_SESSION['employee_data']['name'] = $name;
                $_SESSION['employee_data']['email'] = $email;
                $_SESSION['employee_data']['phone'] = $phone;
                if ($avatarPath !== null) $_SESSION['employee_data']['avatar'] = $avatarPath;
            }

            return ['success' => true, 'message' => 'প্রোফাইল তথ্য সফলভাবে আপডেট করা হয়েছে।'];
        } catch (Throwable $e) {
            error_log('[EmployeeProfileService::updateProfile] ' . $e->getMessage());
            return ['success' => false, 'message' => 'প্রোফাইল আপডেটে ত্রুটি: ' . $e->getMessage()];
        }
    }

    private function handleAvatarUpload(int $employeeId, array $file): array
    {
        if (($file['size'] ?? 0) > (2 * 1024 * 1024)) return ['success' => false, 'message' => 'ছবির সাইজ সর্বোচ্চ ২ মেগাবাইট (2MB) হতে পারবে।'];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']) ?: '';
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowedMimes[$mime])) return ['success' => false, 'message' => 'শুধুমাত্র JPG, PNG, WEBP বা GIF ছবি আপলোড করা যাবে।'];

        $ext = $allowedMimes[$mime];
        $targetDir = LANDER_ROOT_PATH . '/storage/uploads/avatars';
        if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);

        $filename = 'emp_' . $employeeId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) return ['success' => false, 'message' => 'ছবি সার্ভারে সংরক্ষণ করতে ব্যর্থ হয়েছে।'];

        try {
            $prev = $this->pdo->prepare("SELECT avatar FROM employees WHERE id = :id");
            $prev->execute(['id' => $employeeId]);
            $oldAvatar = (string)$prev->fetchColumn();
            if ($oldAvatar !== '' && !preg_match('#^(https?:)?//#i', $oldAvatar)) {
                $oldFile = LANDER_ROOT_PATH . '/' . ltrim($oldAvatar, '/');
                if (is_file($oldFile) && realpath($oldFile) !== realpath($destPath)) @unlink($oldFile);
            }
        } catch (Throwable $e) {}

        return ['success' => true, 'path' => 'storage/uploads/avatars/' . $filename];
    }

    public function changePassword(int $employeeId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        if ($employeeId <= 0) return ['success' => false, 'message' => 'অননুমোদিত এমপ্লয়ি সেশন।'];
        $cur = trim($currentPassword); $new = trim($newPassword); $conf = trim($confirmPassword);

        if ($cur === '' || $new === '') return ['success' => false, 'message' => 'বর্তমান ও নতুন পাসওয়ার্ড প্রদান করুন।'];
        if (strlen($new) < 6) return ['success' => false, 'message' => 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'];
        if ($new !== $conf) return ['success' => false, 'message' => 'নতুন পাসওয়ার্ড ও কনফার্ম পাসওয়ার্ড মিলছে না।'];

        try {
            $stmt = $this->pdo->prepare("SELECT password_hash FROM employees WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $employeeId]);
            $existingHash = (string)$stmt->fetchColumn();

            if ($existingHash === '' || !password_verify($cur, $existingHash)) {
                return ['success' => false, 'message' => 'আপনার বর্তমান পাসওয়ার্ডটি সঠিক নয়।'];
            }

            $upd = $this->pdo->prepare("UPDATE employees SET password_hash = :hash WHERE id = :id");
            $upd->execute(['hash' => password_hash($new, PASSWORD_DEFAULT), 'id' => $employeeId]);
            return ['success' => true, 'message' => 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে!'];
        } catch (Throwable $e) {
            error_log('[EmployeeProfileService::changePassword] ' . $e->getMessage());
            return ['success' => false, 'message' => 'পাসওয়ার্ড পরিবর্তনে সমস্যা: ' . $e->getMessage()];
        }
    }
}
