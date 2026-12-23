<?php
require_once __DIR__ . '/auth-admin.php';

header('Cache-Control: no-store');
header('Location: ' . (admin_logged_in() ? 'admin-dashboard' : 'admin-login'), true, 302);
exit;
