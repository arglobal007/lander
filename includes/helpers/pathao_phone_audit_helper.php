<?php
declare(strict_types=1);

/**
 * Read-only Pathao OMS Phone-Number & Reverse-Ticket (RM -> DM) Audit Helper
 * Strictly Rule 3 Compliant (< 180 lines).
 */
final class PathaoPhoneAuditHelper
{
    private static function normPhone(string $raw): string
    {
        $d = preg_replace('/\D+/', '', $raw);
        if (strlen($d) === 13 && str_starts_with($d, '880')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 10 && str_starts_with($d, '1')) {
            $d = '0' . $d;
        }
        return $d;
    }

    public static function run(PDO $pdo, int $tenantId, string $fromDate, string $toDate): array
    {
        require_once __DIR__ . '/../../admin/includes/courier/PathaoOmsService.php';
        require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
        $token = PathaoOmsService::get_web_token($tenantId);
        if (!$token) {
            return ['success' => false, 'message' => 'No Pathao token'];
        }
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];

        $pathaoRows = [];
        $seenCids = [];
        foreach ([0, 1] as $arch) {
            for ($page = 1; $page <= 15; $page++) {
                $url = "https://merchant.pathao.com/api/v1/orders/all?archive={$arch}&page={$page}&limit=100&from_date={$fromDate}&to_date={$toDate}";
                $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 15]);
                $body = json_decode((string)($res['body'] ?? ''), true);
                $rows = $body['data']['data'] ?? ($body['data'] ?? []);
                if (empty($rows) || !is_array($rows)) {
                    break;
                }
                foreach ($rows as $r) {
                    $cid = trim((string)($r['order_consignment_id'] ?? ''));
                    if ($cid === '' || isset($seenCids[$cid])) {
                        continue;
                    }
                    $seenCids[$cid] = true;
                    $pathaoRows[] = $r;
                }
                if (count($rows) < 100) {
                    break;
                }
            }
        }

        $tSql = ($tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = ' . (int)$tenantId;
        $stmt = $pdo->prepare(
            "SELECT id, order_number, customer_name, customer_phone, status, courier_status, consignment_id, total_amount, deleted_at
             FROM orders
             WHERE {$tSql} AND order_date >= DATE_SUB(?, INTERVAL 5 DAY) AND order_date <= DATE_ADD(?, INTERVAL 2 DAY)"
        );
        $stmt->execute([$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
        $byPhone = [];
        $byCid = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $o) {
            $p = self::normPhone((string)($o['customer_phone'] ?? ''));
            if ($p !== '') {
                $byPhone[$p][] = $o;
            }
            $c = trim((string)($o['consignment_id'] ?? ''));
            if ($c !== '') {
                $byCid[$c] = $o;
            }
        }

        $rmTickets = [];
        $dmLookupList = [];
        $missing = [];
        $deleted = [];
        $unlinked = [];
        $returns = [];

        foreach ($pathaoRows as $r) {
            $cid = (string)($r['order_consignment_id'] ?? '');
            $st = (string)($r['order_status'] ?? '');
            if (str_starts_with($cid, 'RM')) {
                $dmCid = 'DM' . substr($cid, 2);
                $rmTickets[] = [
                    'rm_cid' => $cid,
                    'dm_cid' => $dmCid,
                    'rm_status' => $st,
                    'rm_created_at' => (string)($r['order_created_at'] ?? ''),
                ];
                $dmLookupList[$dmCid] = true;
                continue;
            }

            $phone = self::normPhone((string)($r['recipient_phone'] ?? ''));
            $item = [
                'cid' => $cid,
                'name' => (string)($r['recipient_name'] ?? ''),
                'phone' => $phone ?: (string)($r['recipient_phone'] ?? ''),
                'store' => (string)($r['store_name'] ?? ''),
                'status' => $st,
                'cod' => $r['amount_to_collect'] ?? $r['recipient_collect'] ?? 0,
                'created_at' => (string)($r['order_created_at'] ?? ''),
            ];
            $matches = $phone !== '' ? ($byPhone[$phone] ?? []) : [];
            $activeMatches = array_values(array_filter($matches, static fn($m) => empty($m['deleted_at'])));
            $deletedMatches = array_values(array_filter($matches, static fn($m) => !empty($m['deleted_at'])));
            $cidLinked = isset($byCid[$cid]) && empty($byCid[$cid]['deleted_at']);

            if (!$cidLinked) {
                if (empty($matches)) {
                    $missing[] = $item;
                } elseif (empty($activeMatches) && !empty($deletedMatches)) {
                    $item['deleted_orders'] = array_map(static fn($d) => $d['order_number'] . ' (' . $d['status'] . ')', $deletedMatches);
                    $deleted[] = $item;
                } else {
                    $unlinkedOps = array_values(array_filter($activeMatches, static fn($m) => empty($m['consignment_id'])));
                    if (!empty($unlinkedOps)) {
                        $item['db_orders'] = array_map(static fn($d) => $d['order_number'] . ' (' . $d['status'] . ')', $unlinkedOps);
                        $unlinked[] = $item;
                    }
                }
            }
            if (preg_match('/return|partial/i', $st)) {
                $item['in_db'] = $cidLinked ? $byCid[$cid]['order_number'] : (!empty($deletedMatches) ? 'DELETED:' . $deletedMatches[0]['order_number'] : 'NOT_IN_DB');
                $returns[] = $item;
            }
        }

        // Cross-match all RM -> DM consignment IDs against the entire orders table (active + deleted, any date)
        $dmDbMap = [];
        $dmKeys = array_keys($dmLookupList);
        if (!empty($dmKeys)) {
            foreach (array_chunk($dmKeys, 100) as $chunk) {
                $ph = implode(',', array_fill(0, count($chunk), '?'));
                $q = $pdo->prepare("SELECT id, order_number, customer_name, customer_phone, status, courier_status, consignment_id, total_amount, deleted_at FROM orders WHERE {$tSql} AND consignment_id IN ({$ph})");
                $q->execute($chunk);
                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $dmDbMap[(string)$row['consignment_id']] = $row;
                }
            }
        }

        $rmUnmatchedInDb = [];
        $rmDeletedInDb = [];
        foreach ($rmTickets as $rt) {
            $dm = $dmDbMap[$rt['dm_cid']] ?? null;
            if (!$dm) {
                $detail = CourierHelper::remote_get("https://merchant.pathao.com/api/v1/orders/{$rt['dm_cid']}", ['headers' => $headers, 'timeout' => 8]);
                $dd = json_decode((string)($detail['body'] ?? ''), true)['data'] ?? [];
                $rmUnmatchedInDb[] = $rt + [
                    'name' => (string)($dd['recipient_name'] ?? ''),
                    'phone' => self::normPhone((string)($dd['recipient_phone'] ?? '')),
                    'store' => (string)($dd['store_name'] ?? ''),
                    'dm_status' => (string)($dd['order_status'] ?? ''),
                    'cod' => $dd['amount_to_collect'] ?? $dd['recipient_collect'] ?? 0,
                ];
            } elseif (!empty($dm['deleted_at'])) {
                $rmDeletedInDb[] = $rt + [
                    'order_number' => $dm['order_number'],
                    'name' => $dm['customer_name'],
                    'phone' => $dm['customer_phone'],
                    'cod' => $dm['total_amount'],
                    'deleted_at' => $dm['deleted_at'],
                ];
            }
        }

        return [
            'success' => true,
            'from' => $fromDate,
            'to' => $toDate,
            'pathao_total' => count($pathaoRows),
            'rm_reverse_total' => count($rmTickets),
            'rm_unmatched_in_db_count' => count($rmUnmatchedInDb),
            'rm_deleted_in_db_count' => count($rmDeletedInDb),
            'missing_in_db_count' => count($missing),
            'deleted_in_db_count' => count($deleted),
            'unlinked_active_count' => count($unlinked),
            'returns_count' => count($returns),
            'rm_unmatched_in_db' => $rmUnmatchedInDb,
            'rm_deleted_in_db' => $rmDeletedInDb,
            'missing_in_db' => array_slice($missing, 0, 50),
            'deleted_in_db' => array_slice($deleted, 0, 50),
            'unlinked_active' => array_slice($unlinked, 0, 50),
            'returns' => array_slice($returns, 0, 60),
        ];
    }
}