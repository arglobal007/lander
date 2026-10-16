<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$sessionKey = 'employee_data';
if (!empty($_SESSION[$sessionKey]['id'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
