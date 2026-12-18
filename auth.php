<?php
/** Log in / create account. auth.php = log in, auth.php?register=1 = sign up. */
require_once __DIR__ . '/includes/auth_helpers.php';

$isRegister = isset($_GET['register']);
$next  = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
$email = trim((string)($_POST['email'] ?? ''));
$error = '';

if (is_logged_in() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($next ?: 'account.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (isset($_POST['register'])) {
        /* ---------------- SIGN UP ---------------- */
        $isRegister = true;
        $confirm = (string)($_POST['password_confirm'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Your password needs at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'The two passwords do not match.';
        } else {
            $pdo = db();
            $st = $pdo->prepare('SELECT id, is_verified FROM users WHERE email = ?');
            $st->execute([$email]);
            $existing = $st->fetch();

            if ($existing && (int)$existing['is_verified'] === 1) {
                $error = 'An account with this email already exists. Please log in instead.';
                $isRegister = false;
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                if ($existing) {
                    // signed up before but never verified: use the new password
                    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $existing['id']]);
                    $userId = (int)$existing['id'];
                } else {
                    $pdo->prepare("INSERT INTO users (email, password, role, is_verified) VALUES (?, ?, 'customer', 0)")
                        ->execute([$email, $hash]);
                    $userId = (int)$pdo->lastInsertId();
                }

                if (issue_verification_code($userId, $email)) {
                    $_SESSION['verify_next'] = $next;
                    flash('success', "We sent a 6-digit code to $email.");
                    redirect('verify.php');
                }
                $error = "We couldn't send the verification email right now. Please try again in a minute.";
            }
        }
    } else {
        /* ---------------- LOG IN ---------------- */
        if (login_throttled()) {
            $error = 'Too many attempts. Please wait a few minutes and try again.';
        } elseif ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } else {
            $st = db()->prepare('SELECT id, email, password, role, is_verified FROM users WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();

            if (!$u || !password_verify($password, $u['password'])) {
                login_failed();
                $error = 'That email and password don\'t match. Please try again.';
            } elseif ((int)$u['is_verified'] !== 1) {
                $sentRecently = time() - ($_SESSION['last_code_sent'] ?? 0) < RESEND_COOLDOWN;
                if ($sentRecently || issue_verification_code((int)$u['id'], $u['email'])) {
                    $_SESSION['pending_email'] = $u['email'];
                    $_SESSION['verify_next'] = $next;
                    flash('info', 'Please verify your email first – we sent you a new code.');
                    redirect('verify.php');
                }
                $error = "Your email isn't verified yet and we couldn't send a code. Please try again shortly.";
            } else {
                unset($_SESSION['login_attempts']);
                login_user((int)$u['id'], $u['email'], $u['role']);
                if ($next) redirect($next);
                redirect($u['role'] === 'admin' ? 'admin_dashboard.php' : 'main.php');
            }
        }
    }
}

auth_page_start($isRegister ? 'Create account' : 'Log in');
$q = $next ? '&next=' . urlencode($next) : '';
?>
<h1><?= $isRegister ? 'Create account' : 'Log in' ?></h1>
<p class="auth-sub"><?= $isRegister ? 'Join the PaliRoots family to track orders and check out faster.' : 'Welcome back! Enter your details to continue.' ?></p>

<?php foreach (take_flashes() as $f): ?>
    <div class="pr-alert pr-alert--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
<?php if ($error): ?>
    <div class="pr-alert pr-alert--error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="auth.php<?= $isRegister ? '?register=1' : '' ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <div class="pr-field">
        <label class="pr-label" for="email">Email</label>
        <input class="pr-input" id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    </div>

    <div class="pr-field">
        <label class="pr-label" for="password">Password</label>
        <div class="pw-wrap">
            <input class="pr-input" id="password" type="password" name="password" required
                   <?= $isRegister ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"' ?>>
            <button type="button" class="pw-toggle" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <?php if ($isRegister): ?><div class="pr-hint">At least 8 characters.</div><?php endif; ?>
    </div>

    <?php if ($isRegister): ?>
        <div class="pr-field">
            <label class="pr-label" for="password_confirm">Repeat password</label>
            <input class="pr-input" id="password_confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
        </div>
        <button class="pr-btn pr-btn--block" type="submit" name="register" value="1">Create account</button>
    <?php else: ?>
        <button class="pr-btn pr-btn--block" type="submit" name="login" value="1">Log in</button>
    <?php endif; ?>
</form>

<div class="auth-foot">
    <?php if ($isRegister): ?>
        Already have an account? <a href="auth.php?<?= e(ltrim($q, '&')) ?>">Log in</a>
    <?php else: ?>
        New here? <a href="auth.php?register=1<?= e($q) ?>">Create an account</a>
        <div style="margin-top:10px"><a href="verify.php" style="font-weight:400">Have a verification code?</a></div>
    <?php endif; ?>
</div>
<?php auth_page_end(); ?>
