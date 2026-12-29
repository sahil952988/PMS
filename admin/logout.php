<?php
require_once __DIR__ . '/auth_check.php';

$role = $_GET['role'] ?? 'all';
if ($role === 'super_admin') {
    clear_superadmin_session();
} elseif ($role === 'owner') {
    clear_owner_session();
} else {
    clear_admin_session();
}

redirect_admin('/parking/admin/login.php');
