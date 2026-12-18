<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$me  = current_user();
$pdo = db();

/* ---- change password ---- */
$pwError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $hash = (string)$st->fetchColumn();

    if (!csrf_valid()) {
        $pwError = 'Your session expired. Please try again.';
    } elseif (!password_verify($current, $hash)) {
        $pwError = 'Your current password is not correct.';
    } elseif (strlen($new) < 8) {
        $pwError = 'Your new password needs at least 8 characters.';
    } elseif ($new !== $confirm) {
        $pwError = 'The two new passwords do not match.';
    } else {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        flash('success', 'Your password has been changed.');
        redirect('account.php');
    }
}

$st = $pdo->prepare('SELECT id, email, role, is_verified, created_at FROM users WHERE id = ?');
$st->execute([$me['id']]);
$user = $st->fetch();
if (!$user) {               // account was deleted while logged in
    logout_user();
    redirect('auth.php');
}

$st = $pdo->prepare('SELECT o.id, o.order_number, o.created_at, o.total, o.status,
                            (SELECT COALESCE(SUM(quantity),0) FROM order_items oi WHERE oi.order_id = o.id) AS items
                     FROM orders o WHERE o.user_id = ? OR o.email = ? ORDER BY o.created_at DESC');
$st->execute([$me['id'], $user['email']]);
$orders = $st->fetchAll();

$statusLabels = [
    'pending' => 'Order received', 'processing' => 'Being prepared', 'shipped' => 'On its way',
    'completed' => 'Delivered', 'cancelled' => 'Cancelled',
];

$pageTitle = 'My account';
$extraHead = '<style>
.acc{max-width:1100px;margin:0 auto;padding:44px 32px 0}
.acc-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:28px}
.acc-head h1{margin:0 0 6px;font-size:26px;letter-spacing:.12em;text-transform:uppercase}
.acc-grid{display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start}
.acc-card{background:#fff;border:1px solid var(--pr-line);border-radius:14px;padding:24px}
.acc-card h2{font-size:13px;letter-spacing:.14em;text-transform:uppercase;margin:0 0 16px}
.acc-table{width:100%;border-collapse:collapse;font-size:14px}
.acc-table th{text-align:left;font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:var(--pr-muted);padding:0 8px 10px;border-bottom:1px solid var(--pr-line)}
.acc-table td{padding:14px 8px;border-bottom:1px solid var(--pr-line)}
.acc-status{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;background:#f0f0ed}
.acc-status--shipped,.acc-status--completed{background:#e7f5eb;color:#17552d}
.acc-status--cancelled{background:#fdeeed;color:#8c1d18}
.acc-dl{display:grid;grid-template-columns:auto 1fr;gap:10px 16px;font-size:14px;margin:0 0 18px}
.acc-dl dt{color:var(--pr-muted)}
.acc-dl dd{margin:0;word-break:break-all}
.acc-stack{display:flex;flex-direction:column;gap:10px}
details summary{cursor:pointer;font-size:14px;font-weight:600;padding:6px 0}
@media (max-width:860px){.acc-grid{grid-template-columns:1fr}.acc{padding:28px 16px 0}.acc-table .hide-sm{display:none}}
</style>';
include __DIR__ . '/includes/header.php';
?>
<main id="main" class="acc">
    <div class="acc-head">
        <div>
            <h1>My account</h1>
            <div class="pr-muted"><?= e($user['email']) ?></div>
        </div>
        <a class="pr-btn pr-btn--ghost pr-btn--sm" href="logout.php">Log out</a>
    </div>

    <?php if ((int)$user['is_verified'] !== 1): ?>
        <div class="pr-alert pr-alert--info">Your email isn't verified yet. <a href="verify.php?email=<?= e(urlencode($user['email'])) ?>">Verify it now</a>.</div>
    <?php endif; ?>

    <div class="acc-grid">
        <section class="acc-card" aria-labelledby="orders-title">
            <h2 id="orders-title">My orders</h2>
            <?php if (!$orders): ?>
                <div class="pr-empty" style="padding:30px 0">
                    <p>You haven't placed any orders yet.</p>
                    <a class="pr-btn pr-btn--sm" href="products.php">Start shopping</a>
                </div>
            <?php else: ?>
                <table class="acc-table">
                    <thead><tr><th>Order</th><th class="hide-sm">Date</th><th class="hide-sm">Items</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): $s = strtolower((string)$o['status']); ?>
                        <tr>
                            <td><a href="order_success.php?order=<?= e(urlencode($o['order_number'])) ?>"><?= e($o['order_number']) ?></a></td>
                            <td class="hide-sm"><?= e(date('M j, Y', strtotime($o['created_at']))) ?></td>
                            <td class="hide-sm"><?= (int)$o['items'] ?></td>
                            <td><?= money($o['total']) ?></td>
                            <td><span class="acc-status acc-status--<?= e($s) ?>"><?= e($statusLabels[$s] ?? ucfirst($s)) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <aside class="acc-stack">
            <section class="acc-card" aria-labelledby="details-title">
                <h2 id="details-title">Account details</h2>
                <dl class="acc-dl">
                    <dt>Email</dt><dd><?= e($user['email']) ?></dd>
                    <dt>Status</dt><dd><?= (int)$user['is_verified'] === 1 ? 'Verified ✓' : 'Not verified' ?></dd>
                    <?php if (!empty($user['created_at'])): ?>
                        <dt>Member since</dt><dd><?= e(date('F Y', strtotime($user['created_at']))) ?></dd>
                    <?php endif; ?>
                </dl>
                <details<?= $pwError ? ' open' : '' ?>>
                    <summary>Change password</summary>
                    <?php if ($pwError): ?><div class="pr-alert pr-alert--error" role="alert"><?= e($pwError) ?></div><?php endif; ?>
                    <form method="post" style="margin-top:12px">
                        <?= csrf_field() ?>
                        <div class="pr-field"><label class="pr-label" for="cp">Current password</label><input class="pr-input" id="cp" type="password" name="current_password" autocomplete="current-password" required></div>
                        <div class="pr-field"><label class="pr-label" for="np">New password</label><input class="pr-input" id="np" type="password" name="new_password" minlength="8" autocomplete="new-password" required><div class="pr-hint">At least 8 characters.</div></div>
                        <div class="pr-field"><label class="pr-label" for="np2">Repeat new password</label><input class="pr-input" id="np2" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></div>
                        <button class="pr-btn pr-btn--block" type="submit" name="change_password">Update password</button>
                    </form>
                </details>
            </section>

            <section class="acc-card">
                <h2>Shortcuts</h2>
                <div class="acc-stack">
                    <a class="pr-btn pr-btn--ghost pr-btn--sm" href="wishlist.php">My wishlist</a>
                    <a class="pr-btn pr-btn--ghost pr-btn--sm" href="products.php">Continue shopping</a>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a class="pr-btn pr-btn--sm" href="admin_dashboard.php">Admin dashboard</a>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
