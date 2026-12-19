<?php
/** Shared footer + the one-and-only cart drawer + site script. */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/catalog.php';
$closeDocument = empty($standalone) || !empty($standaloneCloses);
?>
<?php if (empty($hideFooter)): ?>
<footer class="pr-footer">
    <div class="pr-footer__inner">
        <div>
            <h4>About</h4>
            <ul>
                <li><a href="ourstory.php">Our Story</a></li>
                <li><a href="philanthropy.php">Philanthropy</a></li>
                <li><a href="updates.php">Updates</a></li>
            </ul>
        </div>
        <div>
            <h4>Help</h4>
            <ul>
                <li><a href="help.php#shipping">Shipping</a></li>
                <li><a href="help.php#returns">Returns</a></li>
                <li><a href="help.php#contact">Contact us</a></li>
            </ul>
        </div>
        <div>
            <h4>Policies</h4>
            <ul>
                <li><a href="help.php#terms">Terms &amp; Conditions</a></li>
                <li><a href="help.php#privacy">Privacy Policy</a></li>
            </ul>
        </div>
        <div>
            <h4>Follow us</h4>
            <ul>
                <li><a href="https://www.instagram.com/paliroots" target="_blank" rel="noopener">Instagram</a></li>
                <li><a href="https://www.facebook.com/PaliRoots" target="_blank" rel="noopener">Facebook</a></li>
                <li><a href="https://www.tiktok.com/@paliroots" target="_blank" rel="noopener">TikTok</a></li>
                <li><a href="https://www.youtube.com/@PaliRoots" target="_blank" rel="noopener">YouTube</a></li>
            </ul>
        </div>
        <div>
            <h4>Join our community</h4>
            <p class="pr-footer__note">Create an account to save your details and track your orders.</p>
            <?php if (is_logged_in()): ?>
                <a class="pr-btn pr-btn--light pr-btn--sm" href="account.php">My account</a>
            <?php else: ?>
                <a class="pr-btn pr-btn--light pr-btn--sm" href="auth.php?register=1">Sign up</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="pr-footer__bottom">© <?= date('Y') ?> PaliRoots · Free shipping on orders over <?= money(FREE_SHIPPING_THRESHOLD) ?></div>
</footer>
<?php endif; ?>

<!-- Cart drawer (rendered once per page) -->
<div class="pr-cart-overlay" data-close-cart hidden></div>
<aside class="pr-cart" id="prCart" aria-label="Shopping bag" aria-hidden="true" tabindex="-1">
    <div class="pr-cart__head">
        <h2>Your bag (<span data-cart-count-text>0</span>)</h2>
        <button type="button" class="pr-icon-btn" data-close-cart aria-label="Close bag">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="pr-cart__shipping">
        <div class="pr-cart__shipping-text" data-shipping-text></div>
        <div class="pr-progress"><div class="pr-progress__bar" data-shipping-bar></div></div>
    </div>
    <div class="pr-cart__items" data-cart-items></div>
    <div class="pr-cart__foot">
        <div class="pr-row"><span>Subtotal</span><strong data-cart-subtotal><?= money(0) ?></strong></div>
        <div class="pr-row pr-muted"><span>Meals donated with this order</span><span data-cart-meals>0</span></div>
        <a href="checkout.php" class="pr-btn pr-btn--block" data-checkout-link>Checkout</a>
        <button type="button" class="pr-link-btn" data-close-cart>Continue shopping</button>
    </div>
</aside>

<div class="pr-toast" id="prToast" role="status" aria-live="polite" hidden></div>

<script>
    window.PR_CONFIG = {
        freeShipping: <?= (int)FREE_SHIPPING_THRESHOLD ?>,
        currency: <?= json_encode(CURRENCY, JSON_UNESCAPED_UNICODE) ?>,
        catalog: <?= json_encode(catalog_for_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    };
</script>
<script src="cart.js"></script>
<?= $afterScripts ?? '' ?>
<?php if ($closeDocument): ?>
</body>
</html>
<?php endif; ?>
