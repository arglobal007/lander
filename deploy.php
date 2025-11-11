<?php
declare(strict_types=1);

const REPO_DIR = '/home/djirdunu/git/lander';
const DOC_ROOT = '/home/djirdunu/public_html/offers';
const LOG_FILE = DOC_ROOT . '/deploy.log';
const BRANCH = 'main';

function write_log(string $message): void
{
    $line = sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $message, PHP_EOL);
    file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

function respond(string $status, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => $status], JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    write_log('Rejected non-POST request');
    respond('error', 405);
}

$commands = [
    sprintf('cd %s', escapeshellarg(REPO_DIR)),
    sprintf('git pull origin %s', escapeshellarg(BRANCH)),
    sprintf("rsync -av --delete --exclude='.git' %s/ %s/", escapeshellarg(REPO_DIR), escapeshellarg(DOC_ROOT)),
];

foreach ($commands as $command) {
    $fullCommand = '/bin/bash -lc ' . escapeshellarg($command);
    write_log("Running: $command");
    exec($fullCommand, $output, $exitCode);
    if ($exitCode !== 0) {
        write_log("Failed: $command (exit $exitCode)");
        respond('error', 500);
    }
}

write_log('Deployment finished successfully');
respond('success');
