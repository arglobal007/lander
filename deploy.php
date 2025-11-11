<?php
declare(strict_types=1);

const BASE_PATH = '/home/djjrdunu';
const REPO_DIR  = BASE_PATH . '/git/lander';
const DOC_ROOT  = BASE_PATH . '/public_html/offers';
const LOG_FILE  = DOC_ROOT . '/deploy.log';
const BRANCH    = 'main';

function log_line(string $message): void
{
    $logDir = dirname(LOG_FILE);
    if (!is_dir($logDir)) {
        return;
    }

    if (!file_exists(LOG_FILE)) {
        touch(LOG_FILE);
        chmod(LOG_FILE, 0664);
    }

    $entry = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
    file_put_contents(LOG_FILE, $entry, FILE_APPEND | LOCK_EX);
}

function respond(string $status, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => $status], JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    log_line('Rejected non-POST request');
    respond('error', 405);
}

$commands = [
    sprintf('cd %s && git fetch origin', escapeshellarg(REPO_DIR)),
    sprintf('cd %s && git reset --hard origin/%s', escapeshellarg(REPO_DIR), escapeshellarg(BRANCH)),
    sprintf(
        "rsync -av --delete --exclude='.git' %s/ %s/",
        escapeshellarg(REPO_DIR),
        escapeshellarg(DOC_ROOT)
    ),
];

foreach ($commands as $command) {
    $bashCommand = '/usr/bin/env bash -lc ' . escapeshellarg($command);
    log_line("Running: $command");
    exec($bashCommand, $output, $exitCode);
    if ($exitCode !== 0) {
        log_line("Failed: $command (exit $exitCode)");
        respond('error', 500);
    }
}

log_line('Deployment finished successfully');
respond('success');
