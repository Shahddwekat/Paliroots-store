<?php
/**
 * Shared bootstrap: loaded by every page.
 *  - reads settings from .env (no secrets in code)
 *  - starts the session safely
 *  - gives one PDO connection (db())
 *  - CSRF, auth and output helpers
 */

if (defined('PALIROOTS_BOOTSTRAPPED')) {
    return;
}
define('PALIROOTS_BOOTSTRAPPED', true);
define('APP_ROOT', dirname(__DIR__));

/* ---------- .env loader (works with or without Composer) ---------- */
function load_env_file(string $path): void
{
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        if (!array_key_exists($k, $_ENV)) {
            $_ENV[$k] = $v;
        }
    }
}
load_env_file(APP_ROOT . '/.env');

function env(string $key, $default = null)
{
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : $v;
}

define('APP_ENV', env('APP_ENV', 'local'));
define('APP_URL', rtrim(env('APP_URL', 'http://localhost/Paliroots'), '/'));
define('FREE_SHIPPING_THRESHOLD', 788);   // NIS – one value for the whole site
define('SHIPPING_FEE', 50);               // NIS
define('CURRENCY', 'NIS');

if (APP_ENV !== 'local') {
    ini_set('display_errors', '0');
}

/* ---------- Session ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ---------- Database ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', 'localhost'),
            env('DB_PORT', '3306'),
            env('DB_NAME', 'paliroots')
        );
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Same as db() but returns null instead of crashing a public page. */
function db_or_null(): ?PDO
{
    try {
        return db();
    } catch (Throwable $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        return null;
    }
}

/* ---------- Output helpers ---------- */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    $amount = (float)$amount;
    $decimals = (floor($amount) == $amount) ? 0 : 2;
    return number_format($amount, $decimals) . ' ' . CURRENCY;   // e.g. 128 NIS
}

/** Turn a path like images/My Photo.webp into a safe URL, keeping the folder slashes. */
function asset_url(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    if ($path === '' || preg_match('#^(https?:|data:)#i', $path)) return $path;
    return implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

function page_url(string $file, array $query = []): string
{
    $url = asset_url($file);
    return $query ? $url . '?' . http_build_query($query) : $url;
}

function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** Only allow redirects back into this site (prevents open redirects). */
function safe_next(?string $next, string $fallback = 'main.php'): string
{
    $next = (string)$next;
    if ($next === '' || preg_match('#^(https?:)?//#i', $next) || strpos($next, "\n") !== false || strpos($next, '\\') !== false) {
        return $fallback;
    }
    return ltrim($next, '/');
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

/* ---------- Auth ---------- */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'    => (int)$_SESSION['user_id'],
        'email' => (string)($_SESSION['user'] ?? ''),
        'role'  => (string)($_SESSION['user_role'] ?? 'customer'),
    ];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function login_user(int $id, string $email, string $role): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = $id;
    $_SESSION['user']      = $email;
    $_SESSION['user_role'] = $role;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('auth.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'account.php'));
    }
}

/** For admin pages and admin JSON endpoints. */
function require_admin(bool $json = false): void
{
    if (is_admin()) return;
    if ($json) {
        json_out(['success' => false, 'message' => 'Admin login required'], 403);
    }
    if (!is_logged_in()) {
        redirect('auth.php?next=admin_dashboard.php');
    }
    http_response_code(403);
    exit('Access denied. This area is for admins only.');
}

/** Admin JSON endpoints that change data must also pass CSRF. */
function require_admin_write(): void
{
    require_admin(true);
    if (!csrf_valid()) {
        json_out(['success' => false, 'message' => 'Your session expired. Reload the page and try again.'], 419);
    }
}

/* ---------- Stock status ---------- */
function status_from_stock(int $stock): string
{
    if ($stock <= 0) return 'sold_out';
    if ($stock <= 5) return 'low_stock';
    return 'in_stock';
}
