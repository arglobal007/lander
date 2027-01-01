<?php
declare(strict_types=1);
/**
 * AI Comment Agent ONLY (inbox stays with human employees — never replies there):
 * unique Bengali AI public reply per comment (not canned), profanity/spam hide,
 * phone+order-intent lead capture. Per-Page on/off toggle, default ON for every
 * Page including newly added (no settings row = ON). OFF = no reply/hide/lead.
 * Tenant-scoped via fb_pages registry; new Pages work by adding a registry row.
 * Safe no-send fallback: without page token / AI key, actions are logged only.
 */
class CommentAgentService
{
    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS fb_comment_leads (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, page_id INT NOT NULL,
            comment_id VARCHAR(64) NULL, from_id VARCHAR(64) NULL, from_name VARCHAR(255) NULL,
            phone VARCHAR(20) NULL, intent VARCHAR(32) NOT NULL DEFAULT 'interest',
            product VARCHAR(128) NULL, message TEXT NULL, status VARCHAR(32) NOT NULL DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lead_comment (comment_id), INDEX idx_lead_tenant (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS fb_comment_agent_settings (
            tenant_id INT NOT NULL, page_id INT NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (tenant_id, page_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS fb_comment_poll_processed (
            comment_id VARCHAR(64) PRIMARY KEY, tenant_id INT NOT NULL, page_id INT NOT NULL,
            status VARCHAR(48) NOT NULL DEFAULT 'processing', attempts INT NOT NULL DEFAULT 0,
            processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_poll_tenant (tenant_id, processed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS fb_comment_poll_state (
            tenant_id INT NOT NULL, page_id INT NOT NULL, last_polled_at DATETIME NULL,
            last_error VARCHAR(255) NULL, PRIMARY KEY (tenant_id, page_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS fb_agent_log (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, page_id INT NOT NULL,
            comment_id VARCHAR(64) NULL, action VARCHAR(48) NOT NULL, detail TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_agent_tenant (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /** Product knowledge; tenant 2 (Misty Rani) seeded, others use fb_ai_settings KB. */
    public static function knowledge(PDO $db, int $tenantId, int $pageId): string
    {
        $kb = '';
        try {
            $s = $db->prepare("SELECT knowledge_base FROM fb_ai_settings WHERE page_id=? LIMIT 1");
            $s->execute([$pageId]); $kb = trim((string)$s->fetchColumn());
        } catch (Throwable $e) {}
        if ($kb !== '') return $kb;
        if ($tenantId === 2) {
            return "Misty Rani Shop পণ্য ও দাম:\n"
                . "- Washable cloth diaper (0-3 বছর, free size, ধুয়ে বারবার ব্যবহার): button diaper 3/4/5/6 পিস ৳650/800/950/1100; pant diaper 3/4/5/6 পিস ৳499/650/799/899। Pant diaper-এ pad থাকে না, pad শুধু button diaper-এ।\n"
                . "- Premium baby নকশী কাঁথা: 10 পিস package ৳1500, 32/22 inch, cap towel free।\n"
                . "- সরিষা বালিশ: ৳690।\n- ইকরা ইন্টেলিজেন্স বুক combo: ৳999।\n"
                . "সারাদেশে ক্যাশ অন ডেলিভারি, অগ্রিম টাকা লাগে না। Delivery charge ঢাকায় ৳60, ঢাকার বাইরে ৳110 (free delivery offer থাকলে প্রযোজ্য)। "
                . "Hotline: 01836291136। Website: mistyrani.store";
        }
        return 'সারাদেশে ক্যাশ অন ডেলিভারি। দাম জানতে comment করুন।';
    }

    public static function classify(string $msg): array
    {
        $low = mb_strtolower($msg);
        $profanity = ['শালা','হারামি','বাটপার','প্রতারক','চিটার','fraud','scam','fuck','bitch','মাদার','খানকি','বেশ্যা','লুচ্চা'];
        $spam = ['earn money','bitcoin','crypto','http://','https://','www.','t.me/','whatsapp group','job offer','আয় করুন ঘরে বসে'];
        foreach ($profanity as $w) if (mb_strpos($low, $w) !== false) return ['type' => 'profanity'];
        foreach ($spam as $w) if (mb_strpos($low, $w) !== false) return ['type' => 'spam'];
        preg_match('/01[3-9]\d{8}/', preg_replace('/[\s\-]/', '', $msg), $m);
        $phone = $m[0] ?? null;
        $intentWords = ['নিতে চাই','নিব','নেব','order','অর্ডার','কিনব','কিনতে','পাঠান','পাঠিয়ে','দিন','লাগবে','want','buy'];
        $intent = $phone ? 'order' : 'interest';
        foreach ($intentWords as $w) if (mb_strpos($low, $w) !== false) { $intent = 'order'; break; }
        if (preg_match('/দাম|price|কত|টাকা|charge|ডেলিভারি/u', $msg) && $intent !== 'order') $intent = 'price_query';
        $product = null;
        foreach (['diaper'=>'Washable Diaper','ডায়াপার'=>'Washable Diaper','কাঁথা'=>'নকশী কাঁথা','katha'=>'নকশী কাঁথা','বালিশ'=>'সরিষা বালিশ','balis'=>'সরিষা বালিশ','বুক'=>'ইন্টেলিজেন্স বুক','book'=>'ইন্টেলিজেন্স বুক'] as $k=>$v)
            if (mb_strpos($low, $k) !== false) { $product = $v; break; }
        return ['type' => 'normal', 'phone' => $phone, 'intent' => $intent, 'product' => $product];
    }

    /** AI unique reply; varied fallback (rotated by comment hash) if AI unconfigured. */
    public static function generateReply(PDO $db, array $page, string $fromName, string $msg, array $cls): array
    {
        $tenantId = (int)$page['tenant_id']; $pageId = (int)$page['id'];
        $system = "তুমি '{$page['name']}' Facebook Page-এর AI sales agent। প্রতিটি comment পড়ে নিজের ভাষায় আলাদা, সুন্দর, সংক্ষিপ্ত (2-3 লাইন) Bengali reply দাও — একই canned লেখা নয়। "
            . "Customer-এর নাম ধরে সম্বোধন করো। নিচের knowledge-এর বাইরে দাম বানাবে না। নিতে চাইলে মোবাইল নম্বরটা comment-এ দিতে বলো (আমরা note করে নেব); inbox-এ যেতে বলবে না, inbox মানুষ employee-রা দেখেন। শুধু reply text দাও।\n\n"
            . self::knowledge($db, $tenantId, $pageId);
        try {
            require_once __DIR__ . '/central_ai_gateway_service.php';
            $res = CentralAiGatewayService::generateText("Customer ({$fromName}) comment: {$msg}", $system, ['temperature' => 0.8]);
            if (!empty($res['ok']) && trim((string)$res['text']) !== '')
                return ['text' => trim((string)$res['text']), 'engine' => $res['provider'] ?? 'ai'];
        } catch (Throwable $e) {}
        $first = explode(' ', trim($fromName))[0] ?? '';
        $variants = [
            "ধন্যবাদ {$first}! বিস্তারিত এখানেই জানিয়ে দিচ্ছি। ক্যাশ অন ডেলিভারিতে সারাদেশে পাঠাই — নিতে চাইলে মোবাইল নম্বরটা comment-এ দিন।",
            "{$first}, আপনার আগ্রহের জন্য ধন্যবাদ। অর্ডার করতে মোবাইল নম্বরটা comment-এ দিন, আমরা note করে কল করব — অগ্রিম টাকা লাগবে না।",
            "আসসালামু আলাইকুম {$first}! পণ্য সম্পর্কে যেকোনো প্রশ্ন এখানে comment করুন, দ্রুত উত্তর পাবেন ইনশাআল্লাহ।",
        ];
        return ['text' => $variants[crc32($msg . $fromName) % count($variants)], 'engine' => 'fallback'];
    }

    /** Per-Page toggle. Default ON: no settings row (existing/new Page) = enabled. */
    public static function isEnabled(PDO $db, int $tenantId, int $pageId): bool
    {
        try {
            self::ensureSchema($db);
            $s = $db->prepare("SELECT enabled FROM fb_comment_agent_settings WHERE tenant_id=? AND page_id=? LIMIT 1");
            $s->execute([$tenantId, $pageId]);
            $v = $s->fetchColumn();
            return $v === false ? true : (bool)(int)$v;
        } catch (Throwable $e) { return true; }
    }

    /** Set toggle for a Page of this tenant only. Returns false if Page not in tenant. */
    public static function setEnabled(PDO $db, int $tenantId, int $pageId, bool $enabled): bool
    {
        self::ensureSchema($db);
        $s = $db->prepare("SELECT id FROM fb_pages WHERE id=? AND tenant_id=? LIMIT 1");
        $s->execute([$pageId, $tenantId]);
        if (!$s->fetchColumn()) return false;
        $db->prepare("INSERT INTO fb_comment_agent_settings (tenant_id,page_id,enabled) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)")
            ->execute([$tenantId, $pageId, $enabled ? 1 : 0]);
        return true;
    }

    private static function log(PDO $db, int $t, int $p, ?string $cid, string $action, string $detail = ''): void
    {
        try { $db->prepare("INSERT INTO fb_agent_log (tenant_id,page_id,comment_id,action,detail) VALUES (?,?,?,?,?)")
            ->execute([$t, $p, $cid, $action, mb_substr($detail, 0, 500)]); } catch (Throwable $e) {}
    }

    /** Process one comment. Returns status string. Never throws. */
    public static function processComment(PDO $db, array $page, array $val): string
    {
        try {
            self::ensureSchema($db);
            $tenantId = (int)$page['tenant_id']; $pageId = (int)$page['id'];
            $commentId = (string)($val['comment_id'] ?? ''); $msg = trim((string)($val['message'] ?? ''));
            $fromName = (string)($val['from']['name'] ?? 'Visitor'); $fromId = (string)($val['from']['id'] ?? '');
            if ($commentId === '' || $msg === '') return 'skipped';
            // Per-Page OFF: no AI reply, no hide, no lead capture (employee handles it).
            require_once __DIR__ . '/ai_schedule_service.php';
            if (!self::isEnabled($db, $tenantId, $pageId) || !AiScheduleService::isActive($db, $tenantId, $pageId)) {
                self::log($db, $tenantId, $pageId, $commentId, 'agent_off_skipped');
                return 'agent_off';
            }
            $token = trim((string)($page['access_token'] ?? ''));
            $cls = self::classify($msg);

            if ($cls['type'] !== 'normal') {
                if ($token !== '') FacebookGraphService::hideComment($token, $commentId, true);
                self::log($db, $tenantId, $pageId, $commentId, 'hide_' . $cls['type'], $token === '' ? 'no_token' : 'hidden');
                return 'hidden_' . $cls['type'];
            }

            if (!empty($cls['phone']) || $cls['intent'] === 'order') {
                $db->prepare("INSERT IGNORE INTO fb_comment_leads (tenant_id,page_id,comment_id,from_id,from_name,phone,intent,product,message) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$tenantId, $pageId, $commentId, $fromId, $fromName, $cls['phone'], $cls['intent'], $cls['product'], $msg]);
                self::log($db, $tenantId, $pageId, $commentId, 'lead_captured', ($cls['phone'] ?? 'no_phone') . ' ' . $cls['intent']);
            }

            $reply = self::generateReply($db, $page, $fromName, $msg, $cls);
            if ($token === '') { self::log($db, $tenantId, $pageId, $commentId, 'reply_not_sent_no_token', $reply['text']); return 'logged_no_token'; }

            $sent = FacebookGraphService::replyComment($token, $commentId, $reply['text']);
            if (empty($sent['ok'])) {
                self::log($db, $tenantId, $pageId, $commentId, 'reply_failed', (string)($sent['error'] ?? 'unknown'));
                return 'reply_failed';
            }
            self::log($db, $tenantId, $pageId, $commentId, 'reply_sent_' . $reply['engine'], $reply['text']);

            // Hide phone-containing comment for customer privacy (lead already captured)
            if (!empty($cls['phone'])) {
                FacebookGraphService::hideComment($token, $commentId, true);
                self::log($db, $tenantId, $pageId, $commentId, 'hide_phone_privacy');
            }
            return 'replied';
        } catch (Throwable $e) {
            error_log('[CommentAgent] ' . $e->getMessage());
            return 'error';
        }
    }

    public static function getLeads(PDO $db, int $tenantId, int $limit = 100): array
    {
        self::ensureSchema($db);
        $s = $db->prepare("SELECT l.*, p.name page_name FROM fb_comment_leads l LEFT JOIN fb_pages p ON p.id=l.page_id WHERE l.tenant_id=? ORDER BY l.id DESC LIMIT ?");
        $s->bindValue(1, $tenantId, PDO::PARAM_INT); $s->bindValue(2, $limit, PDO::PARAM_INT); $s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getPages(PDO $db, int $tenantId): array
    {
        self::ensureSchema($db);
        $s = $db->prepare("SELECT p.id, p.fb_page_id, p.name, p.is_active, p.webhook_subscribed,
            (p.access_token IS NOT NULL AND p.access_token<>'') has_token,
            COALESCE(st.enabled, 1) comment_agent_enabled
            FROM fb_pages p
            LEFT JOIN fb_comment_agent_settings st ON st.page_id=p.id AND st.tenant_id=p.tenant_id
            WHERE p.tenant_id=? ORDER BY p.name");
        $s->execute([$tenantId]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Page registry: add/refresh a Page; agent defaults ON immediately. */
    public static function registerPage(PDO $db, int $tenantId, string $fbPageId, string $name, string $token): int
    {
        $db->prepare("INSERT INTO fb_pages (tenant_id,fb_page_id,name,access_token,is_active) VALUES (?,?,?,?,1)
            ON DUPLICATE KEY UPDATE name=VALUES(name), access_token=VALUES(access_token), is_active=1")
            ->execute([$tenantId, $fbPageId, $name, $token]);
        $s = $db->prepare("SELECT id FROM fb_pages WHERE tenant_id=? AND fb_page_id=?");
        $s->execute([$tenantId, $fbPageId]); $id = (int)$s->fetchColumn();
        // New Page defaults ON; INSERT IGNORE keeps an existing OFF untouched on re-register.
        self::ensureSchema($db);
        $db->prepare("INSERT IGNORE INTO fb_comment_agent_settings (tenant_id,page_id,enabled) VALUES (?,?,1)")
            ->execute([$tenantId, $id]);
        return $id;
    }

    /**
     * Polling fallback (no webhook / App Review needed): cron pulls recent
     * comments via Graph API with stored Page tokens and processes new ones.
     * Boost Pages every run; other enabled Pages rotate (all covered over
     * successive runs). Dedupe by comment_id; skip own/hidden/reply-thread/
     * already-Page-replied comments. Inbox untouched. Tenant-scoped.
     */
    public static function runPolling(PDO $db, int $tenantId = 2, int $maxPages = 20, int $maxReplies = 25, int $windowDays = 7): array
    {
        $out = ['status' => 'success', 'pages_polled' => 0, 'comments_seen' => 0, 'processed' => 0,
                'replied' => 0, 'hidden' => 0, 'leads' => 0, 'skipped' => 0, 'errors' => 0];
        try {
            self::ensureSchema($db);
            $lock = $db->query("SELECT GET_LOCK('comment_poll_tenant_" . $tenantId . "', 0)")->fetchColumn();
            if ((int)$lock !== 1) { $out['status'] = 'skipped_locked'; return $out; }
            try {
                require_once __DIR__ . '/facebook_graph_service.php';
                $priority = ['472587585939401','754764477714553','630434980153905','702221846314229',
                             '1404566346075147','104273919281358','587110947814273'];
                $base = "SELECT p.*, ps.last_polled_at FROM fb_pages p
                    LEFT JOIN fb_comment_agent_settings st ON st.page_id=p.id AND st.tenant_id=p.tenant_id
                    LEFT JOIN fb_comment_poll_state ps ON ps.page_id=p.id AND ps.tenant_id=p.tenant_id
                    WHERE p.tenant_id=? AND p.is_active=1 AND p.access_token IS NOT NULL AND p.access_token<>''
                      AND COALESCE(st.enabled,1)=1";
                $in = implode(',', array_fill(0, count($priority), '?'));
                $q = $db->prepare($base . " AND p.fb_page_id IN ($in)");
                $q->execute(array_merge([$tenantId], $priority));
                $pages = $q->fetchAll(PDO::FETCH_ASSOC);
                $rest = max(0, $maxPages - count($pages));
                if ($rest > 0) {
                    $q = $db->prepare($base . " AND p.fb_page_id NOT IN ($in)
                        ORDER BY ps.last_polled_at IS NOT NULL, ps.last_polled_at ASC LIMIT " . $rest);
                    $q->execute(array_merge([$tenantId], $priority));
                    $pages = array_merge($pages, $q->fetchAll(PDO::FETCH_ASSOC));
                }
                $since = time() - $windowDays * 86400;
                $deadline = time() + 110;
                foreach ($pages as $page) {
                    if (time() > $deadline || $out['processed'] >= $maxReplies) break;
                    $pageId = (int)$page['id']; $fbId = (string)$page['fb_page_id'];
                    $res = FacebookGraphService::fetchRecentPostComments((string)$page['access_token'], $fbId);
                    $err = empty($res['ok']) ? mb_substr((string)($res['error'] ?? 'graph_error'), 0, 255) : null;
                    $db->prepare("INSERT INTO fb_comment_poll_state (tenant_id,page_id,last_polled_at,last_error)
                        VALUES (?,?,NOW(),?) ON DUPLICATE KEY UPDATE last_polled_at=NOW(), last_error=VALUES(last_error)")
                        ->execute([$tenantId, $pageId, $err]);
                    $out['pages_polled']++;
                    if ($err !== null) { $out['errors']++; self::log($db, $tenantId, $pageId, null, 'poll_graph_error', $err); continue; }
                    $comments = [];
                    foreach ($res['data']['data'] ?? [] as $post)
                        foreach ($post['comments']['data'] ?? [] as $c) $comments[] = $c;
                    usort($comments, fn($a, $b) => strcmp((string)($b['created_time'] ?? ''), (string)($a['created_time'] ?? '')));
                    foreach ($comments as $c) {
                        if (time() > $deadline || $out['processed'] >= $maxReplies) break;
                        $out['comments_seen']++;
                        $cid = (string)($c['id'] ?? ''); $msg = trim((string)($c['message'] ?? ''));
                        $fromId = (string)($c['from']['id'] ?? '');
                        $created = strtotime((string)($c['created_time'] ?? '')) ?: 0;
                        $alreadyReplied = false;
                        foreach ($c['comments']['data'] ?? [] as $child)
                            if ((string)($child['from']['id'] ?? '') === $fbId) { $alreadyReplied = true; break; }
                        if ($cid === '' || $msg === '' || $fromId === $fbId || !empty($c['parent'])
                            || !empty($c['is_hidden']) || $created < $since || $alreadyReplied) { $out['skipped']++; continue; }
                        $q = $db->prepare("SELECT status, attempts, processed_at FROM fb_comment_poll_processed WHERE comment_id=?");
                        $q->execute([$cid]); $prev = $q->fetch(PDO::FETCH_ASSOC);
                        if ($prev) {
                            $retryable = $prev['status'] === 'reply_failed' && (int)$prev['attempts'] < 3
                                && strtotime((string)$prev['processed_at']) < time() - 1800;
                            if (!$retryable) { $out['skipped']++; continue; }
                            $db->prepare("UPDATE fb_comment_poll_processed SET status='processing', attempts=attempts+1 WHERE comment_id=?")
                                ->execute([$cid]);
                        } else {
                            $db->prepare("INSERT IGNORE INTO fb_comment_poll_processed (comment_id,tenant_id,page_id,status,attempts) VALUES (?,?,?,'processing',1)")
                                ->execute([$cid, $tenantId, $pageId]);
                            if ($db->lastInsertId() === '0' && $q->rowCount() === 0) { /* claimed concurrently */ }
                        }
                        $status = self::processComment($db, $page, ['comment_id' => $cid, 'message' => $msg,
                            'from' => ['id' => $fromId, 'name' => (string)($c['from']['name'] ?? 'Visitor')]]);
                        $db->prepare("UPDATE fb_comment_poll_processed SET status=? WHERE comment_id=?")->execute([$status, $cid]);
                        $out['processed']++;
                        if ($status === 'replied') $out['replied']++;
                        elseif (str_starts_with($status, 'hidden_')) $out['hidden']++;
                        elseif ($status === 'reply_failed' || $status === 'error') $out['errors']++;
                    }
                }
                $q = $db->prepare("SELECT COUNT(*) FROM fb_comment_leads WHERE tenant_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
                $q->execute([$tenantId]); $out['leads'] = (int)$q->fetchColumn();
            } finally {
                $db->query("SELECT RELEASE_LOCK('comment_poll_tenant_" . $tenantId . "')");
            }
        } catch (Throwable $e) {
            $out['status'] = 'error'; $out['message'] = $e->getMessage();
            error_log('[CommentAgentPoll] ' . $e->getMessage());
        }
        return $out;
    }
}
