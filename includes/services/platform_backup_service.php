<?php
declare(strict_types=1);

/**
 * Superadmin Platform Backup & Cloud Vault Service
 * Generates compressed SQL database snapshots, manages retention, and streams downloads.
 * 
 * @version 1.0.0
 * Line limit: < 190 lines (Strict FAANG Rule)
 */
class PlatformBackupService
{
    private static function getBackupDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
            @file_put_contents($dir . '/.htaccess', "Deny from all\n");
            @file_put_contents($dir . '/index.html', "403 Forbidden");
        }
        return $dir;
    }

    public static function getBackups(): array
    {
        $dir = self::getBackupDir();
        $files = @glob($dir . '/*.sql*') ?: [];
        $list = [];

        foreach ($files as $file) {
            $base = basename($file);
            $size = (int)@filesize($file);
            $mtime = (int)@filemtime($file);

            $formattedSize = $size > 1048576 
                ? round($size / 1048576, 2) . ' MB' 
                : round($size / 1024, 1) . ' KB';

            $type = str_contains($base, 'tenant_') ? 'Tenant Isolated' : 'Full Platform';

            $list[] = [
                'filename'       => $base,
                'path'           => $file,
                'size'           => $size,
                'size_formatted' => $formattedSize,
                'created_at'     => date('Y-m-d H:i:s', $mtime),
                'timestamp'      => $mtime,
                'type'           => $type,
            ];
        }

        usort($list, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);
        return $list;
    }

    public static function createBackup(PDO $pdo, string $prefix = 'full'): array
    {
        $dir = self::getBackupDir();
        $timestamp = date('Y-m-d_His');
        $useGzip = function_exists('gzopen');
        $ext = $useGzip ? '.sql.gz' : '.sql';
        $filename = "backup_{$prefix}_{$timestamp}{$ext}";
        $filepath = $dir . '/' . $filename;

        $handle = $useGzip ? @gzopen($filepath, 'w9') : @fopen($filepath, 'w');
        if (!$handle) {
            throw new RuntimeException("Cannot open backup destination: {$filepath}");
        }

        $write = function(string $data) use ($handle, $useGzip): void {
            if ($useGzip) {
                gzwrite($handle, $data);
            } else {
                fwrite($handle, $data);
            }
        };

        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_Type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        $version = defined('BABY_KATHA_APP_VER') ? 'v' . BABY_KATHA_APP_VER : 'v3.737.0';
        
        $sqlHeader = "-- KhajuraBazar SaaS Cloud Vault Snapshot\n"
                   . "-- Generated: " . date('Y-m-d H:i:s') . "\n"
                   . "-- Core Engine: {$version}\n"
                   . "SET FOREIGN_KEY_CHECKS=0;\n"
                   . "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

        $write($sqlHeader);

        foreach ($tables as $table) {
            // Table structure
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            if (!empty($createRow[1])) {
                $write("DROP TABLE IF EXISTS `{$table}`;\n" . $createRow[1] . ";\n\n");
            }

            // Stream rows cursor-by-cursor in batches of 100
            $stmt = $pdo->query("SELECT * FROM `{$table}`");
            if ($stmt) {
                $rowClauses = [];
                $isFirstBatch = true;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $vals = array_map(function ($val) use ($pdo) {
                        return $val === null ? 'NULL' : $pdo->quote((string)$val);
                    }, $row);
                    $rowClauses[] = "(" . implode(", ", $vals) . ")";
                    if (count($rowClauses) >= 100) {
                        $pfx = $isFirstBatch ? "INSERT INTO `{$table}` VALUES\n" : "";
                        $write($pfx . implode(",\n", $rowClauses) . ";\nINSERT INTO `{$table}` VALUES\n");
                        $rowClauses = [];
                        $isFirstBatch = false;
                    }
                }
                if (!empty($rowClauses)) {
                    $pfx = $isFirstBatch ? "INSERT INTO `{$table}` VALUES\n" : "";
                    $write($pfx . implode(",\n", $rowClauses) . ";\n\n");
                }
            }
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        if ($useGzip) {
            gzclose($handle);
        } else {
            fclose($handle);
        }

        $size = (int)@filesize($filepath);
        $formattedSize = $size > 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB';

        self::purgeOldBackups(7);

        return [
            'success'  => true,
            'filename' => $filename,
            'size'     => $formattedSize,
            'tables'   => count($tables),
        ];
    }

    public static function purgeOldBackups(int $days = 7): int
    {
        $dir = self::getBackupDir();
        $files = @glob($dir . '/*.sql*') ?: [];
        $cutoff = time() - ($days * 86400);
        $purged = 0;
        foreach ($files as $file) {
            if (@filemtime($file) < $cutoff) {
                if (@unlink($file)) $purged++;
            }
        }
        return $purged;
    }

    public static function streamDownload(string $filename): void
    {
        $dir = self::getBackupDir();
        $safeName = basename($filename);
        $filepath = $dir . '/' . $safeName;

        if (!file_exists($filepath)) {
            http_response_code(404);
            die("Backup file not found.");
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }

    public static function deleteBackup(string $filename): bool
    {
        $dir = self::getBackupDir();
        $safeName = basename($filename);
        $filepath = $dir . '/' . $safeName;

        if (file_exists($filepath) && is_file($filepath)) {
            return @unlink($filepath);
        }
        return false;
    }
}
