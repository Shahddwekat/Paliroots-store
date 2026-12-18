<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Help & Policies';
include __DIR__ . '/includes/header.php';
?>
<main id="main" class="pr-container pr-prose">
    <h1 class="pr-page-title">Help &amp; Policies</h1>
    <p class="pr-muted">Quick answers to the questions we get the most.</p>

    <section id="shipping">
        <h2>Shipping</h2>
        <p>Orders over <strong><?= money(FREE_SHIPPING_THRESHOLD) ?></strong> ship free. Below that, shipping is a flat <strong><?= money(SHIPPING_FEE) ?></strong>.</p>
        <p>Orders usually arrive in 5–7 business days. You'll get an email with your order number as soon as you check out, and you can follow its status from <a href="account.php">your account</a>.</p>
    </section>

    <section id="returns">
        <h2>Returns</h2>
        <p>You can return unworn items within <strong>14 days</strong> of delivery. Return shipping is not included. Contact us with your order number to start a return.</p>
    </section>

    <section id="contact">
        <h2>Contact us</h2>
        <p>Email <a href="mailto:<?= e(env('MAIL_FROM', 'support@paliroots.com')) ?>"><?= e(env('MAIL_FROM', 'support@paliroots.com')) ?></a> and include your order number if you have one. We reply within two business days.</p>
    </section>

    <section id="terms">
        <h2>Terms &amp; Conditions</h2>
        <p>This site is a student project that recreates the PaliRoots store for learning purposes. No real payments are taken and no real orders are shipped.</p>
    </section>

    <section id="privacy">
        <h2>Privacy Policy</h2>
        <p>We only store what is needed to run your account and orders: your email, a securely hashed password, and the shipping details you enter at checkout. Card numbers typed into the checkout demo are never sent to or stored on the server.</p>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
