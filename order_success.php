<?php
/** Order confirmation / order details for the customer. */
require_once __DIR__ . '/includes/orders.php';

$number = (string)($_GET['order'] ?? '');
$order = null;
if ($number !== '') {
    $st = db()->prepare('SELECT * FROM orders WHERE order_number = ?');
    $st->execute([$number]);
    $order = $st->fetch() ?: null;
}
if ($order && !can_view_order($order)) {
    $order = null;     // don't reveal other people's orders
}

$items = [];
if ($order) {
    $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$order['id']]);
    $items = $st->fetchAll();
}

$isNew = $order && in_array($order['order_number'], $_SESSION['my_orders'] ?? [], true) && strtotime($order['created_at']) > time() - 3600;
$steps = ['pending' => 'Order received', 'processing' => 'Being prepared', 'shipped' => 'On its way', 'completed' => 'Delivered'];
$payment = ['card' => 'Card', 'paypal' => 'PayPal', 'cod' => 'Cash on delivery'];

$pageTitle = $order ? 'Order ' . $order['order_number'] : 'Order not found';
$extraHead = '<style>
.os{max-width:860px;margin:0 auto;padding:46px 24px 0}
.os-hero{text-align:center;margin-bottom:30px}
.os-hero .tick{width:64px;height:64px;border-radius:50%;background:#e7f5eb;color:#1f7a3f;font-size:30px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.os-hero h1{font-size:24px;letter-spacing:.1em;text-transform:uppercase;margin:0 0 10px}
.os-card{background:#fff;border:1px solid var(--pr-line);border-radius:14px;padding:24px;margin-bottom:18px}
.os-card h2{font-size:13px;letter-spacing:.14em;text-transform:uppercase;margin:0 0 14px}
.os-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;list-style:none;padding:0;margin:0}
.os-steps li{font-size:12px;text-align:center;color:var(--pr-muted)}
.os-steps li::before{content:"";display:block;height:5px;border-radius:5px;background:#e3e3df;margin-bottom:8px}
.os-steps li.done{color:var(--pr-black);font-weight:600}
.os-steps li.done::before{background:var(--pr-black)}
.os-item{display:grid;grid-template-columns:60px 1fr auto;gap:14px;align-items:center;padding:10px 0;border-bottom:1px solid var(--pr-line);font-size:14px}
.os-item img{width:60px;height:72px;object-fit:cover;border-radius:8px;background:var(--pr-soft)}
.os-two{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media (max-width:700px){.os-two{grid-template-columns:1fr}}
</style>';
include __DIR__ . '/includes/header.php';
?>
<main id="main" class="os">
<?php if (!$order): ?>
    <div class="os-hero">
        <h1>Order not found</h1>
        <p class="pr-muted">We couldn't find that order. If you have an account, <a href="account.php">log in to see your orders</a>.</p>
    </div>
<?php else: $status = strtolower($order['status']); $stepKeys = array_keys($steps); $reached = array_search($status, $stepKeys, true); ?>
    <div class="os-hero">
        <?php if ($isNew): ?>
            <div class="tick" aria-hidden="true">✓</div>
            <h1>Thank you, <?= e($order['first_name']) ?>!</h1>
            <p class="pr-muted">Your order <strong><?= e($order['order_number']) ?></strong> is confirmed. A confirmation email is on its way to <?= e($order['email']) ?>.</p>
        <?php else: ?>
            <h1>Order <?= e($order['order_number']) ?></h1>
            <p class="pr-muted">Placed on <?= e(date('F j, Y', strtotime($order['created_at']))) ?></p>
        <?php endif; ?>
    </div>

    <section class="os-card" aria-label="Order status">
        <?php if ($status === 'cancelled'): ?>
            <div class="pr-alert pr-alert--error" style="margin:0">This order was cancelled. Contact us if you have questions.</div>
        <?php else: ?>
            <ol class="os-steps">
                <?php foreach ($steps as $key => $label): $i = array_search($key, $stepKeys, true); ?>
                    <li class="<?= $reached !== false && $i <= $reached ? 'done' : '' ?>"><?= e($label) ?></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="os-card">
        <h2>Items</h2>
        <?php foreach ($items as $it): ?>
            <div class="os-item">
                <img src="<?= e(asset_url((string)$it['image'])) ?>" alt="" onerror="this.style.visibility='hidden'">
                <div>
                    <strong><?= e($it['product_name']) ?></strong>
                    <div class="pr-muted" style="font-size:12px;margin-top:3px"><?= e(implode(' · ', array_filter([$it['color'], $it['size'] ? 'Size ' . $it['size'] : '', 'Qty ' . $it['quantity']]))) ?></div>
                </div>
                <div><?= money($it['subtotal']) ?></div>
            </div>
        <?php endforeach; ?>
        <div style="margin-top:14px">
            <div class="pr-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
            <?php if ((float)$order['discount'] > 0): ?>
                <div class="pr-row"><span>Discount (<?= e($order['promo_code']) ?>)</span><span>−<?= money($order['discount']) ?></span></div>
            <?php endif; ?>
            <div class="pr-row"><span>Shipping</span><span><?= (float)$order['shipping'] > 0 ? money($order['shipping']) : 'Free' ?></span></div>
            <div class="pr-row" style="font-weight:700;font-size:17px"><span>Total</span><span><?= money($order['total']) ?></span></div>
        </div>
    </section>

    <div class="os-two">
        <section class="os-card">
            <h2>Shipping to</h2>
            <p style="margin:0;line-height:1.7;font-size:14px">
                <?= e($order['first_name'] . ' ' . $order['last_name']) ?><br>
                <?= e($order['address']) ?><?= $order['apartment'] ? ', ' . e($order['apartment']) : '' ?><br>
                <?= e($order['postal_code'] . ' ' . $order['city']) ?><br>
                <?= e(countries()[$order['country']] ?? $order['country']) ?>
            </p>
        </section>
        <section class="os-card">
            <h2>Payment</h2>
            <p style="margin:0;font-size:14px"><?= e($payment[$order['payment_method']] ?? $order['payment_method']) ?></p>
            <p class="pr-muted" style="font-size:13px;margin:10px 0 0">Every item donates 2 meals – this order donated <?= 2 * array_sum(array_column($items, 'quantity')) ?> meals. 🍲</p>
        </section>
    </div>

    <p style="text-align:center;margin-top:24px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="pr-btn" href="products.php">Continue shopping</a>
        <?php if (!is_logged_in()): ?>
            <a class="pr-btn pr-btn--ghost" href="auth.php?register=1">Create an account to track orders</a>
        <?php else: ?>
            <a class="pr-btn pr-btn--ghost" href="account.php">My orders</a>
        <?php endif; ?>
    </p>
<?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
