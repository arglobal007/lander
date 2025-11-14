<?php
// File Location: /ajax/index.php
// This is our new API Gateway.

declare(strict_types=1);

require_once __DIR__ . '/ajax_auth.php'; // Security is handled here.

// The '$payload' variable is available from ajax_auth.php
$action = $payload['action'] ?? null;

if (!$action) {
    baby_katha_json_response(['status' => 'error', 'message' => 'No action specified.'], 400);
}

// Define which actions are allowed and which file handles them.
$allowed_actions = [
    'save_config'   => 'save_config.php',
    'load_context'  => 'load_context.php',
    'verify_install'=> 'verify_install.php',
    'load_landing_page' => 'load_landing_page.php',
];

if (!isset($allowed_actions[$action])) {
    baby_katha_json_response(['status' => 'error', 'message' => 'Invalid action specified.'], 400);
}

// Load and execute the correct file for the requested action.
$action_file = __DIR__ . '/' . $allowed_actions[$action];

if (file_exists($action_file)) {
    // The security check in ajax_auth.php has already run.
    // The action file can now safely perform its task.
    require_once $action_file;
} else {
    baby_katha_json_response(['status' => 'error', 'message' => 'Action handler not found.'], 500);
}
