<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

baby_katha_logout_admin();
baby_katha_set_flash('auth_success', 'You have been logged out.');
baby_katha_redirect('admin/login.php');
