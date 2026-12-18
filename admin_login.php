<?php
// Admins use the normal login page; it sends them to the dashboard.
require_once __DIR__ . '/includes/bootstrap.php';
redirect(is_admin() ? 'admin_dashboard.php' : 'auth.php?next=admin_dashboard.php');
