<?php

require_once __DIR__ . '/config.php';

/**
 * Returns shared PDO instance.
 *
 * @return PDO
 */
if (!function_exists('baby_katha_db')) {
    function baby_katha_db(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $maxRetries = 2;
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                ]);
                return $pdo;
            } catch (PDOException $e) {
                if ($attempt < $maxRetries) {
                    usleep(100000); // 100ms auto-retry buffer on transient socket spikes
                    continue;
                }
                if (DB_HOST === 'localhost' || DB_HOST === '127.0.0.1') {
                    try {
                        $localDsn = sprintf('mysql:host=%s;port=%d;dbname=lander;charset=utf8mb4', DB_HOST, DB_PORT);
                        $pdo = new PDO($localDsn, 'root', '', [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES => false,
                            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                        ]);
                        return $pdo;
                    } catch (PDOException $eLocal) {}
                }
                die('Database connection failed: ' . $e->getMessage());
            }
        }

        return $pdo;
    }
}
