<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/mailer.php';

const VERIFY_CODE_TTL      = 600; // 10 minutes
const VERIFY_MAX_ATTEMPTS  = 5;
const RESEND_COOLDOWN      = 60;  // seconds between "send me a new code"

/** Create a new 6-digit code for a user, store it hashed, email it. */
function issue_verification_code(int $userId, string $email): bool
{
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db()->prepare('UPDATE users SET verify_code = ?, verify_expires_at = ?, verify_attempts = 0 WHERE id = ?')
        ->execute([password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + VERIFY_CODE_TTL), $userId]);
    $_SESSION['pending_email'] = $email;
    $_SESSION['last_code_sent'] = time();
    return send_verification_code($email, $code);
}

/** Very small login throttle (per browser session). */
function login_throttled(): bool
{
    $a = $_SESSION['login_attempts'] ?? ['n' => 0, 't' => time()];
    if (time() - $a['t'] > 600) $a = ['n' => 0, 't' => time()];
    $_SESSION['login_attempts'] = $a;
    return $a['n'] >= 8;
}

function login_failed(): void
{
    $a = $_SESSION['login_attempts'] ?? ['n' => 0, 't' => time()];
    $a['n']++;
    $_SESSION['login_attempts'] = $a;
}

/** Shared look for the login / sign-up / verify cards. */
function auth_page_start(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> – PALIROOTS</title>
    <link rel="stylesheet" href="assets/site.css">
    <style>
        body{min-height:100vh;color:#fff;background:#0b0b0b url('webprojectphotos/download.png') center/cover no-repeat fixed}
        .auth-overlay{position:fixed;inset:0;background:linear-gradient(rgba(0,0,0,.6),rgba(0,0,0,.85));pointer-events:none}
        .auth-wrap{position:relative;min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:0 16px 40px}
        .auth-top{width:100%;max-width:1100px;display:flex;justify-content:space-between;align-items:center;padding:20px 8px;
            font-size:12px;letter-spacing:.16em;text-transform:uppercase}
        .auth-top a{text-decoration:none}
        .auth-top a:hover{text-decoration:underline}
        .auth-logo{font-weight:700;letter-spacing:.3em}
        .auth-card{width:100%;max-width:420px;margin-top:6vh;background:rgba(12,12,12,.78);backdrop-filter:blur(18px);
            border:1px solid rgba(255,255,255,.08);border-radius:18px;padding:38px 36px;box-shadow:0 24px 60px rgba(0,0,0,.5)}
        .auth-card h1{font-size:22px;letter-spacing:.18em;text-align:center;margin:0 0 8px;text-transform:uppercase}
        .auth-sub{text-align:center;color:rgba(255,255,255,.75);font-size:14px;line-height:1.55;margin:0 0 26px}
        .auth-card .pr-label{color:rgba(255,255,255,.85);text-transform:uppercase;letter-spacing:.1em;font-size:11px}
        .auth-card .pr-input{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.18);color:#fff}
        .auth-card .pr-input::placeholder{color:rgba(255,255,255,.4)}
        .auth-card .pr-input:focus{border-color:rgba(255,255,255,.6);box-shadow:0 0 0 3px rgba(255,255,255,.1)}
        .auth-card .pr-hint{color:rgba(255,255,255,.55)}
        .auth-card .pr-btn{background:#fff;color:#111;border-color:#fff;margin-top:8px}
        .auth-card .pr-btn:hover{background:transparent;color:#fff}
        .auth-card .pr-btn--ghost{background:transparent;color:#fff;border-color:rgba(255,255,255,.35)}
        .auth-card .pr-btn--ghost:hover{background:#fff;color:#111}
        .auth-foot{text-align:center;margin-top:22px;font-size:13px;color:rgba(255,255,255,.75)}
        .auth-foot a{color:#fff;font-weight:600}
        .pw-wrap{position:relative}
        .pw-wrap .pr-input{padding-right:64px}
        .pw-toggle{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;color:rgba(255,255,255,.75);
            font:600 11px var(--pr-font);letter-spacing:.08em;text-transform:uppercase;cursor:pointer;padding:8px}
        .code-input{font-size:26px!important;letter-spacing:.5em;text-align:center;padding-left:.5em!important}
        .pr-alert a{color:inherit;font-weight:700}
    </style>
</head>
<body>
<div class="auth-overlay"></div>
<div class="auth-wrap">
    <div class="auth-top">
        <a class="auth-logo" href="main.php">PALIROOTS</a>
        <a href="main.php">← Back to shop</a>
    </div>
    <main class="auth-card" id="main">
    <?php
}

function auth_page_end(): void
{
    ?>
    </main>
</div>
<script>
document.querySelectorAll('.pw-toggle').forEach(b => b.addEventListener('click', () => {
    const input = b.previousElementSibling;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.textContent = show ? 'Hide' : 'Show';
    b.setAttribute('aria-pressed', show ? 'true' : 'false');
}));
// prevent double submits
document.querySelectorAll('form').forEach(f => f.addEventListener('submit', e => {
    const btn = e.submitter; if (btn) setTimeout(() => { btn.disabled = true; }, 0);
}));
</script>
</body>
</html>
    <?php
}
