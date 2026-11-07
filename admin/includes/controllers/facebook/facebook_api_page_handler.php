<?php
declare(strict_types=1);

/**
 * Facebook API Page Management Operations Handler
 * Handles Meta page discovery, connection, assignments, and batch imports.
 * Modular controller extracted from api_facebook.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

final class FacebookApiPageHandler
{
    public static function handle(string $action, int $tenantId): bool
    {
        $ownerActions = ['fetch_meta_pages', 'connect_page', 'toggle_page', 'assign_page', 'remove_assignment', 'batch_import_pages'];
        if (in_array($action, $ownerActions, true)) {
            require_once dirname(__DIR__, 2) . '/services/admin_role_guard_service.php';
            if (!baby_katha_is_owner()) {
                throw new Exception('অননুমোদিত অ্যাক্সেস! শুধুমাত্র স্টোর ওনার ফেসবুক পেজ যুক্ত বা পরিচালনা করতে পারেন।');
            }
        }

        switch ($action) {
            case 'fetch_meta_pages':
                $token = trim($_POST['user_token'] ?? '');
                if (strlen($token) < 15) throw new Exception('সঠিক User Access Token দিন।');
                echo json_encode(FacebookGraphService::fetchPages($token));
                return true;

            case 'connect_page':
                $pageData = [
                    'fb_page_id' => trim($_POST['fb_page_id'] ?? ''),
                    'name' => trim($_POST['name'] ?? 'Untitled Page'),
                    'category' => trim($_POST['category'] ?? 'Business'),
                    'picture_url' => trim($_POST['picture_url'] ?? ''),
                    'access_token' => trim($_POST['access_token'] ?? ''),
                    'is_active' => 1,
                    'webhook_subscribed' => 1
                ];
                if (empty($pageData['fb_page_id']) || empty($pageData['access_token'])) {
                    throw new Exception('Page ID এবং Page Access Token আবশ্যক।');
                }
                $pageId = FacebookService::savePage($pageData, $tenantId);
                echo json_encode(['ok' => true, 'page_id' => $pageId, 'message' => 'পেজ সফলভাবে কানেক্ট হয়েছে!']);
                return true;

            case 'toggle_page':
                $pageId = (int)($_POST['page_id'] ?? 0);
                $isActive = (int)($_POST['is_active'] ?? 1);
                baby_katha_db()->prepare("UPDATE fb_pages SET is_active = ? WHERE id = ? AND tenant_id = ?")->execute([$isActive, $pageId, $tenantId]);
                echo json_encode(['ok' => true]);
                return true;

            case 'test_token':
                echo json_encode(FacebookGraphService::testTokenHealth(trim($_POST['token'] ?? '')));
                return true;

            case 'assign_page':
                $pageId = (int)($_POST['page_id'] ?? 0);
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                if (!$pageId || !$employeeId) throw new Exception('পেজ ও কর্মী নির্বাচন আবশ্যক।');

                // Multi-Tenant Isolation Guards: Verify page belongs to this tenant
                $chkPage = baby_katha_db()->prepare("SELECT id FROM fb_pages WHERE id = ? AND tenant_id = ? LIMIT 1");
                $chkPage->execute([$pageId, $tenantId]);
                if (!$chkPage->fetchColumn()) throw new Exception('অবৈধ পেজ অথবা এই পেজে আপনার অ্যাক্সেস নেই।');

                // Verify employee belongs strictly to this tenant
                $chkEmp = baby_katha_db()->prepare("SELECT id FROM employees WHERE id = ? AND tenant_id = ? AND is_active = 1 LIMIT 1");
                $chkEmp->execute([$employeeId, $tenantId]);
                if (!$chkEmp->fetchColumn()) throw new Exception('অবৈধ কর্মী বা এই দোকানের কোনো কর্মী নয়।');

                $ins = baby_katha_db()->prepare("INSERT INTO fb_page_assignments (tenant_id, page_id, employee_id, role) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE role = VALUES(role)");
                $ins->execute([$tenantId, $pageId, $employeeId, trim($_POST['role'] ?? 'operator')]);
                echo json_encode(['ok' => true, 'message' => 'কর্মী পেজে সফলভাবে যুক্ত হয়েছেন!']);
                return true;

            case 'remove_assignment':
                $assignmentId = (int)($_POST['assignment_id'] ?? 0);
                if (!$assignmentId) throw new Exception('আইডি পাওয়া যায়নি।');
                baby_katha_db()->prepare("DELETE FROM fb_page_assignments WHERE id = ? AND tenant_id = ?")->execute([$assignmentId, $tenantId]);
                echo json_encode(['ok' => true, 'message' => 'অ্যাসাইনমেন্ট বাতিল করা হয়েছে!']);
                return true;

            case 'batch_import_pages':
                $pagesList = json_decode($_POST['pages'] ?? '', true);
                if (!is_array($pagesList) || empty($pagesList)) throw new Exception('অবৈধ পেজ ডেটা।');
                $imported = 0;
                foreach ($pagesList as $p) {
                    $fbid = trim($p['facebook_page_id'] ?? '');
                    $token = trim($p['page_access_token'] ?? '');
                    if (empty($fbid) || empty($token)) continue;
                    $pageId = FacebookService::savePage([
                        'fb_page_id' => $fbid, 'name' => trim($p['page_name'] ?? 'Untitled Page'), 'category' => 'E-commerce / Retail',
                        'picture_url' => 'https://graph.facebook.com/v21.0/' . $fbid . '/picture?type=large',
                        'access_token' => $token, 'is_active' => !empty($p['is_token_valid']) ? 1 : 0, 'webhook_subscribed' => 1
                    ], $tenantId);
                    if (!FacebookService::getAiSettings($tenantId, $pageId)) {
                        FacebookService::saveAiSettings([
                            'page_id' => $pageId, 'mode' => !empty($p['ai_agent_enabled']) ? 'on' : 'off',
                            'persona' => 'বিনয়ী, সৎ, দ্রুত সেলস কনভার্সনে সহায়ক বাংলাদেশি ই-কমার্স এক্সপার্ট',
                            'greeting' => 'ধন্যবাদ মেসেজ দেওয়ার জন্য! আপনার নাম, ফোন নম্বর ও ডেলিভারি ঠিকানা লিখে রাখুন।'
                        ], $tenantId);
                    }
                    $imported++;
                }
                echo json_encode(['ok' => true, 'count' => $imported, 'message' => "মোট {$imported}টি পেজ সফলভাবে ইমপোর্ট হয়েছে!"]);
                return true;

            default:
                return false;
        }
    }
}
