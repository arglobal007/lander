<?php

require_once __DIR__ . '/../system/bootstrap.php';

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        $needleLength = strlen($needle);
        return substr($haystack, -$needleLength) === $needle;
    }
}

$response = [
    'success' => false,
    'messages' => [],
];

if (!extension_loaded('pdo_mysql')) {
    $response['messages'][] = 'The pdo_mysql extension is not enabled. Enable it in php.ini before running migrations.';
    output($response);
    exit;
}

try {
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $response['messages'][] = 'Connected to MySQL server.';
} catch (PDOException $exception) {
    $response['messages'][] = 'Connection failed: ' . $exception->getMessage();
    output($response);
    exit;
}

$sqlFile = __DIR__ . '/migrations.sql';
if (!file_exists($sqlFile)) {
    $response['messages'][] = 'Migration file not found: ' . $sqlFile;
    output($response);
    exit;
}

$sqlContent = file_get_contents($sqlFile);
if ($sqlContent === false) {
    $response['messages'][] = 'Could not read migration file.';
    output($response);
    exit;
}

$sqlContent = str_replace('{{DB_NAME}}', DB_NAME, $sqlContent);

$statements = [];
$current = '';
$lines = preg_split('/\R/', $sqlContent) ?: [];

foreach ($lines as $line) {
    $trimmed = trim($line);

    if ($trimmed === '' || str_starts_with($trimmed, '--')) {
        continue;
    }

    $current .= $line . "\n";

    if (str_ends_with($trimmed, ';')) {
        $statements[] = trim($current);
        $current = '';
    }
}

if (trim($current) !== '') {
    $statements[] = trim($current);
}

if (empty($statements)) {
    $response['messages'][] = 'No SQL statements detected.';
    output($response);
    exit;
}

try {
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
    $response['messages'][] = 'Migrations executed successfully.';
    $response['success'] = true;
} catch (PDOException $exception) {
    $response['messages'][] = 'Migration error: ' . $exception->getMessage();
}

output($response);

function output(array $payload): void
{
    if (PHP_SAPI === 'cli') {
        foreach ($payload['messages'] as $message) {
            fwrite(STDOUT, $message . PHP_EOL);
        }
        exit($payload['success'] ? 0 : 1);
    }

    header('Content-Type: application/json');
    echo json_encode($payload, JSON_PRETTY_PRINT);
}
