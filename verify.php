<?php
/** Enter the 6-digit email code. */
require_once __DIR__ . '/includes/auth_helpers.php';

$error = '';
$info  = '';

// The email being verified comes from the session (set at sign-up / login).
// A logged-in, unverified user can also arrive via the link on their account page.
$email = $_SESSION['pending_email'] ?? '';
if (!$email && is_logged_in()) {
    $email = current_user()['email'];
}
if (isset($_POST['email']) && !$email) {
    // "Have a code?" flow: user types the email they signed up with
    $candidate = trim((string)$_POST['email']);
    if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
        $email = $_SESSION['pending_email'] = $candidate;
    }
}

$user = null;
if ($email) {
    $st = db()->prepare('SELECT id, email, role, is_verified, verify_code, verify_expires_at, verify_attempts FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch() ?: null;
}

if (isset($_POST['email']) && !$user) {
    $info = "If that email has an account waiting for verification, we've sent it a code.";
}

if ($user && (int)$user['is_verified'] === 1 && !isset($_POST['verify'])) {
    unset($_SESSION['pending_email']);
    flash('success', 'Your email is already verified. Please log in.');
    redirect('auth.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && (isset($_POST['verify']) || isset($_POST['resend']))) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (isset($_POST['resend'])) {
        $wait = RESEND_COOLDOWN - (time() - ($_SESSION['last_code_sent'] ?? 0));
        if ($wait > 0) {
            $error = "Please wait $wait seconds before asking for another code.";
        } elseif (issue_verification_code((int)$user['id'], $user['email'])) {
            $info = 'A new code is on its way. Check your inbox (and spam folder).';
        } else {
            $error = "We couldn't send the email right now. Please try again shortly.";
        }
    } else {
        $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        $expired = !$user['verify_expires_at'] || strtotime($user['verify_expires_at']) < time();

        if (strlen($code) !== 6) {
            $error = 'Please enter the 6-digit code from the email.';
        } elseif (!$user['verify_code'] || $expired) {
            $error = 'This code has expired. Tap "Send a new code" below.';
        } elseif ((int)$user['verify_attempts'] >= VERIFY_MAX_ATTEMPTS) {
            $error = 'Too many wrong codes. Tap "Send a new code" to get a fresh one.';
        } elseif (!password_verify($code, $user['verify_code'])) {
            db()->prepare('UPDATE users SET verify_attempts = verify_attempts + 1 WHERE id = ?')->execute([$user['id']]);
            $left = VERIFY_MAX_ATTEMPTS - (int)$user['verify_attempts'] - 1;
            $error = $left > 0 ? "That code isn't right. You have $left more " . ($left === 1 ? 'try' : 'tries') . '.'
                               : 'Too many wrong codes. Tap "Send a new code" to get a fresh one.';
        } else {
            db()->prepare('UPDATE users SET is_verified = 1, verify_code = NULL, verify_expires_at = NULL, verify_attempts = 0 WHERE id = ?')
                ->execute([$user['id']]);
            send_welcome_email($user['email']);
            $next = $_SESSION['verify_next'] ?? '';
            unset($_SESSION['pending_email'], $_SESSION['verify_next']);

            // log them straight in – no need to type the password again
            login_user((int)$user['id'], $user['email'], $user['role']);
            flash('success', 'Your email is verified. Welcome to PaliRoots!');
            redirect($next ?: 'main.php');
        }
    }
}

auth_page_start('Verify email');
?>
<h1>Verify email</h1>

<?php foreach (take_flashes() as $f): ?>
    <div class="pr-alert pr-alert--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
<?php if ($error): ?><div class="pr-alert pr-alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($info): ?><div class="pr-alert pr-alert--success" role="status"><?= e($info) ?></div><?php endif; ?>

<?php if (!$user): ?>
    <p class="auth-sub">Enter the email you signed up with and we'll send you a verification code.</p>
    <form method="post">
        <?= csrf_field() ?>
        <div class="pr-field">
            <label class="pr-label" for="email">Email</label>
            <input class="pr-input" id="email" type="email" name="email" autocomplete="email" required autofocus>
        </div>
        <button class="pr-btn pr-btn--block" type="submit" name="resend" value="1">Send me a code</button>
    </form>
    <div class="auth-foot">Don't have an account? <a href="auth.php?register=1">Sign up</a></div>
<?php else: ?>
    <p class="auth-sub">We sent a 6-digit code to<br><strong><?= e($user['email']) ?></strong>. It expires in 10 minutes.</p>
    <?php if (mail_log_only() && APP_ENV === 'local'): ?>
        <div class="pr-alert pr-alert--info">Local mode: emails aren't really sent. Your code is in <code>logs/mail.log</code>.</div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="pr-field">
            <label class="pr-label" for="code">Verification code</label>
            <input class="pr-input code-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]{6}" maxlength="6" placeholder="••••••" required autofocus>
        </div>
        <input type="hidden" name="verify" value="1">
        <button class="pr-btn pr-btn--block" type="submit">Verify</button>
    </form>
    <form method="post" style="margin-top:10px">
        <?= csrf_field() ?>
        <button class="pr-btn pr-btn--ghost pr-btn--block" type="submit" name="resend" value="1" formnovalidate>Send a new code</button>
    </form>
    <div class="auth-foot">Wrong email? <a href="auth.php?register=1">Sign up again</a> · <a href="auth.php">Log in</a></div>
<?php endif; ?>
<script>
    // auto-submit when 6 digits are typed or pasted
    const c = document.getElementById('code');
    c && c.addEventListener('input', () => {
        c.value = c.value.replace(/\D/g, '').slice(0, 6);
        if (c.value.length === 6) c.form.requestSubmit();
    });
</script>
<?php auth_page_end(); ?>
