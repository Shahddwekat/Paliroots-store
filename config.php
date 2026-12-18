<?php
/**
 * Kept for backwards compatibility. New code should use includes/bootstrap.php
 * (db(), current_user(), require_admin(), ...). Settings live in .env.
 */
require_once __DIR__ . '/includes/bootstrap.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = mysqli_connect(env('DB_HOST', 'localhost'), env('DB_USER', 'root'), env('DB_PASS', ''), env('DB_NAME', 'paliroots'), (int)env('DB_PORT', 3306));
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The shop is temporarily unavailable. Please try again in a moment.');
}

function isLoggedIn() { return is_logged_in(); }
function isAdmin()    { return is_admin(); }
function requireAdmin() { require_admin(); }
function requireLogin() { require_login(); }
function jsonResponse($success, $message, $data = null)
{
    json_out(['success' => (bool)$success, 'message' => $message, 'data' => $data]);
}
