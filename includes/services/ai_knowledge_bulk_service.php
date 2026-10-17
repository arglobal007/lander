<?php
declare(strict_types=1);

/**
 * AiKnowledgeBulkService - Bulk Import & Export Engine for AI Knowledge Rules (Sector 2)
 * Strict Line Limit: < 170 lines (Global Rule 3).
 * Multi-Tenant, CSV & JSON Parser, Sanitization, Duplicate Suppression.
 */

class AiKnowledgeBulkService {
    public static function exportRulesJson(PDO $pdo, int $tenantId): string {
        require_once __DIR__ . '/ai_knowledge_service.php';
        $rules = AiKnowledgeService::getRules($pdo, $tenantId, 'all');
        $clean = array_map(function ($r) {
            return [
                'category'    => $r['category'] ?? 'rules',
                'topic'       => $r['topic'] ?? '',
                'keywords'    => $r['keywords'] ?? '',
                'content'     => $r['content'] ?? '',
                'source'      => $r['source'] ?? 'manual',
                'usage_count' => (int)($r['usage_count'] ?? 0),
            ];
        }, $rules);

        return (string)json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public static function exportRulesCsv(PDO $pdo, int $tenantId): string {
        require_once __DIR__ . '/ai_knowledge_service.php';
        $rules = AiKnowledgeService::getRules($pdo, $tenantId, 'all');
        $f = fopen('php://memory', 'r+');
        fputcsv($f, ['Category', 'Topic', 'Keywords', 'Content', 'Source']);

        foreach ($rules as $r) {
            fputcsv($f, [
                $r['category'] ?? 'rules',
                $r['topic'] ?? '',
                $r['keywords'] ?? '',
                $r['content'] ?? '',
                $r['source'] ?? 'manual'
            ]);
        }

        rewind($f);
        $csv = stream_get_contents($f);
        fclose($f);
        return (string)$csv;
    }

    public static function importRulesJson(PDO $pdo, int $tenantId, string $jsonString): array {
        require_once __DIR__ . '/ai_knowledge_service.php';
        AiKnowledgeService::ensureSchema($pdo);

        $data = json_decode($jsonString, true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'অবৈধ JSON ফরম্যাট।'];
        }

        $imported = 0;
        $skipped = 0;

        foreach ($data as $item) {
            if (!is_array($item)) continue;
            $topic = trim((string)($item['topic'] ?? ''));
            $content = trim((string)($item['content'] ?? ''));
            if ($topic === '' || $content === '') {
                $skipped++;
                continue;
            }

            // Check duplicate by topic within tenant
            $stmt = $pdo->prepare("SELECT id FROM `ai_knowledge_rules` WHERE `tenant_id` = ? AND `topic` = ? LIMIT 1");
            $stmt->execute([$tenantId, $topic]);
            if ($stmt->fetchColumn()) {
                $skipped++;
                continue;
            }

            AiKnowledgeService::saveRule($pdo, $tenantId, [
                'category' => $item['category'] ?? 'rules',
                'topic'    => $topic,
                'keywords' => $item['keywords'] ?? '',
                'content'  => $content,
                'source'   => 'imported'
            ]);
            $imported++;
        }

        return ['ok' => true, 'imported' => $imported, 'skipped' => $skipped];
    }

    public static function importRulesCsv(PDO $pdo, int $tenantId, string $csvString): array {
        require_once __DIR__ . '/ai_knowledge_service.php';
        AiKnowledgeService::ensureSchema($pdo);

        $f = fopen('php://memory', 'r+');
        fwrite($f, $csvString);
        rewind($f);

        $header = fgetcsv($f);
        if (!$header) {
            fclose($f);
            return ['ok' => false, 'error' => 'খালি CSV ফাইল।'];
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($f)) !== false) {
            if (count($row) < 4) {
                $skipped++;
                continue;
            }

            $cat = trim((string)$row[0]) ?: 'rules';
            $topic = trim((string)$row[1]);
            $keywords = trim((string)$row[2]);
            $content = trim((string)$row[3]);

            if ($topic === '' || $content === '') {
                $skipped++;
                continue;
            }

            $stmt = $pdo->prepare("SELECT id FROM `ai_knowledge_rules` WHERE `tenant_id` = ? AND `topic` = ? LIMIT 1");
            $stmt->execute([$tenantId, $topic]);
            if ($stmt->fetchColumn()) {
                $skipped++;
                continue;
            }

            AiKnowledgeService::saveRule($pdo, $tenantId, [
                'category' => $cat,
                'topic'    => $topic,
                'keywords' => $keywords,
                'content'  => $content,
                'source'   => 'imported_csv'
            ]);
            $imported++;
        }

        fclose($f);
        return ['ok' => true, 'imported' => $imported, 'skipped' => $skipped];
    }
}
