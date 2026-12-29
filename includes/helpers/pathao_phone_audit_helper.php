<?php
declare(strict_types=1);

/**
 * Read-only Pathao OMS Phone-Number Cross-Match Audit Helper
 * Compares live Pathao parcels against local orders (active + soft-deleted) by phone.
 * Strictly Rule 3 Compliant (< 120 lines).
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
            "SELECT id, order_number, customer_name, customer_phone, status, courier_status, consignment_id, total_amount, deleted_at,
                    DATE_FORMAT(CONVERT_TZ(order_date, '+00:00', '+06:00'), '%Y-%m-%d %H:%i') AS dhaka_date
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

        $missing = [];
        $deleted = [];
        $unlinked = [];
        $returns = [];

        foreach ($pathaoRows as $r) {
            $cid = (string)($r['order_consignment_id'] ?? '');
            $phone = self::normPhone((string)($r['recipient_phone'] ?? ''));
            $st = (string)($r['order_status'] ?? '');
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

        return [
            'success' => true,
            'from' => $fromDate,
            'to' => $toDate,
            'pathao_total' => count($pathaoRows),
            'missing_in_db_count' => count($missing),
            'deleted_in_db_count' => count($deleted),
            'unlinked_active_count' => count($unlinked),
            'returns_count' => count($returns),
            'missing_in_db' => array_slice($missing, 0, 80),
            'deleted_in_db' => array_slice($deleted, 0, 80),
            'unlinked_active' => array_slice($unlinked, 0, 80),
            'returns' => array_slice($returns, 0, 100),
        ];
    }
}
