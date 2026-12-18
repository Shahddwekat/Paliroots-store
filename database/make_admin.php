<?php
/**
 * Create an admin account (or promote an existing one) from the command line:
 *
 *   php database/make_admin.php admin@example.com "a-strong-password"
 *
 * Only runs from the terminal, never from the browser.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/bootstrap.php';

[$script, $email, $password] = array_pad($argv, 3, null);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string)$password) < 8) {
    fwrite(STDERR, "Usage: php database/make_admin.php email@example.com \"password (8+ chars)\"\n");
    exit(1);
}

$pdo = db();
$hash = password_hash($password, PASSWORD_DEFAULT);
$st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$st->execute([$email]);
if ($id = $st->fetchColumn()) {
    $pdo->prepare("UPDATE users SET role='admin', is_verified=1, password=? WHERE id=?")->execute([$hash, $id]);
    echo "Updated $email – it is now an admin.\n";
} else {
    $pdo->prepare("INSERT INTO users (email, password, role, is_verified) VALUES (?, ?, 'admin', 1)")->execute([$email, $hash]);
    echo "Created admin $email.\n";
}
