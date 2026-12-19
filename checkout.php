<?php
require_once __DIR__ . '/includes/orders.php';

$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout – PALIROOTS</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="assets/site.css">
    <style>
        body{background:var(--pr-soft)}
        .co-top{background:#fff;border-bottom:1px solid var(--pr-line)}
        .co-top__inner{max-width:1160px;margin:0 auto;padding:18px 32px;display:flex;justify-content:space-between;align-items:center}
        .co-top a{text-decoration:none;font-size:13px}
        .co-top .pr-logo{font-size:16px}
        .co-wrap{max-width:1160px;margin:0 auto;padding:34px 32px 60px;display:grid;grid-template-columns:1.25fr 1fr;gap:40px;align-items:start}
        .co-card{background:#fff;border:1px solid var(--pr-line);border-radius:14px;padding:26px}
        .co-card + .co-card{margin-top:18px}
        .co-card h2{font-size:13px;letter-spacing:.14em;text-transform:uppercase;margin:0 0 18px;display:flex;justify-content:space-between;align-items:baseline;gap:10px}
        .co-card h2 small{font-size:12px;letter-spacing:0;text-transform:none;font-weight:400}
        .co-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .co-check{display:flex;gap:10px;align-items:center;font-size:14px;margin-top:4px}
        .co-check input{width:18px;height:18px;accent-color:#111}
        .co-pay{display:grid;gap:10px}
        .co-pay label{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1px solid var(--pr-line);border-radius:10px;cursor:pointer;font-size:14px}
        .co-pay label:has(input:checked){border-color:#111;box-shadow:0 0 0 1px #111}
        .co-pay input{accent-color:#111;width:18px;height:18px}
        .co-demo{font-size:12px;color:var(--pr-muted);background:var(--pr-soft);border-radius:8px;padding:10px 12px;margin-top:14px}
        .co-summary{position:sticky;top:20px}
        .co-line{display:grid;grid-template-columns:64px 1fr auto;gap:12px;padding:12px 0;border-bottom:1px solid var(--pr-line);align-items:center}
        .co-line img{width:64px;height:78px;object-fit:cover;border-radius:8px;background:var(--pr-soft)}
        .co-line__name{font-size:14px;font-weight:600;text-decoration:none}
        .co-line__meta{font-size:12px;color:var(--pr-muted);margin-top:3px}
        .co-line .pr-qty{margin-top:8px}
        .co-line .pr-qty button{width:28px;height:28px}
        .co-line__right{text-align:right;font-size:14px}
        .co-line__right button{display:block;margin:8px 0 0 auto;background:none;border:0;color:var(--pr-muted);font-size:12px;text-decoration:underline;cursor:pointer}
        .co-promo{display:flex;gap:8px;margin:18px 0 6px}
        .co-promo .pr-input{text-transform:uppercase}
        .co-promo-msg{font-size:13px;min-height:18px}
        .co-promo-msg.ok{color:var(--pr-green)}
        .co-promo-msg.err{color:var(--pr-red)}
        .co-totals{margin-top:14px;border-top:1px solid var(--pr-line);padding-top:14px}
        .co-totals .pr-row{font-size:14px}
        .co-totals .co-total{font-size:18px;font-weight:700;margin-top:6px}
        .co-free{color:var(--pr-green);font-weight:600}
        .co-place{margin-top:22px}
        .co-place .pr-btn{padding:18px;font-size:13px}
        .co-secure{text-align:center;font-size:12px;color:var(--pr-muted);margin-top:12px}
        .co-skeleton{height:80px;border-radius:8px;background:linear-gradient(90deg,#f1f1ee,#fafaf8,#f1f1ee);background-size:200% 100%;animation:sk 1.2s infinite}
        @keyframes sk{to{background-position:-200% 0}}
        .pr-field-error{margin-top:6px}
        @media (max-width:900px){
            .co-wrap{grid-template-columns:1fr;padding:18px 14px 40px;gap:18px}
            .co-summary{position:static;order:-1}
            .co-top__inner{padding:14px 16px}
            .co-row{grid-template-columns:1fr 1fr;gap:10px}
            .co-row--stack{grid-template-columns:1fr}
            .co-card{padding:20px 16px}
        }
    </style>
</head>
<body>
<header class="co-top">
    <div class="co-top__inner">
        <a class="pr-logo" href="main.php">PALIROOTS</a>
        <a href="products.php">← Continue shopping</a>
    </div>
</header>

<main id="main" class="co-wrap">
    <form id="checkoutForm" novalidate>
        <div class="pr-alert pr-alert--error" id="formError" role="alert" hidden></div>

        <section class="co-card">
            <h2>Contact
                <?php if (!$user): ?><small>Have an account? <a href="auth.php?next=checkout.php">Log in</a></small><?php endif; ?>
            </h2>
            <div class="pr-field">
                <label class="pr-label" for="email">Email</label>
                <input class="pr-input" type="email" id="email" name="email" autocomplete="email" required value="<?= e($user['email'] ?? '') ?>">
                <div class="pr-hint">We'll send your order confirmation here.</div>
            </div>
        </section>

        <section class="co-card">
            <h2>Shipping address</h2>
            <div class="co-row">
                <div class="pr-field"><label class="pr-label" for="firstName">First name</label><input class="pr-input" id="firstName" name="firstName" autocomplete="given-name" required></div>
                <div class="pr-field"><label class="pr-label" for="lastName">Last name</label><input class="pr-input" id="lastName" name="lastName" autocomplete="family-name" required></div>
            </div>
            <div class="pr-field"><label class="pr-label" for="address">Street address</label><input class="pr-input" id="address" name="address" autocomplete="address-line1" required></div>
            <div class="pr-field"><label class="pr-label" for="apartment">Apartment, suite, etc. <span class="pr-muted">(optional)</span></label><input class="pr-input" id="apartment" name="apartment" autocomplete="address-line2"></div>
            <div class="co-row">
                <div class="pr-field"><label class="pr-label" for="city">City</label><input class="pr-input" id="city" name="city" autocomplete="address-level2" required></div>
                <div class="pr-field"><label class="pr-label" for="postalCode">Postal code</label><input class="pr-input" id="postalCode" name="postalCode" autocomplete="postal-code" required></div>
            </div>
            <div class="co-row co-row--stack">
                <div class="pr-field">
                    <label class="pr-label" for="country">Country</label>
                    <select id="country" name="country" autocomplete="country" required>
                        <?php foreach (countries() as $code => $name): ?>
                            <option value="<?= e($code) ?>"<?= $code === 'PS' ? ' selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pr-field"><label class="pr-label" for="phone">Phone <span class="pr-muted">(optional)</span></label><input class="pr-input" type="tel" id="phone" name="phone" autocomplete="tel"><div class="pr-hint">Only used if the courier needs you.</div></div>
            </div>
            <label class="co-check"><input type="checkbox" id="saveInfo"> Remember my address on this device</label>
        </section>

        <section class="co-card">
            <h2>Payment</h2>
            <div class="co-pay" role="radiogroup" aria-label="Payment method">
                <label><input type="radio" name="paymentMethod" value="card" checked> 💳 Credit / debit card</label>
                <label><input type="radio" name="paymentMethod" value="paypal"> 🅿️ PayPal</label>
                <label><input type="radio" name="paymentMethod" value="cod"> 💵 Cash on delivery</label>
            </div>
            <div id="cardFields" style="margin-top:18px">
                <div class="pr-field"><label class="pr-label" for="cardNumber">Card number</label><input class="pr-input" id="cardNumber" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456" maxlength="23"></div>
                <div class="co-row">
                    <div class="pr-field"><label class="pr-label" for="expiry">Expiry (MM / YY)</label><input class="pr-input" id="expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="MM / YY" maxlength="7"></div>
                    <div class="pr-field"><label class="pr-label" for="cvv">Security code</label><input class="pr-input" id="cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4"></div>
                </div>
            </div>
            <p class="co-demo">🔒 This is a demo store: card details are checked in your browser only and are <strong>never sent or stored</strong>. No real payment is taken.</p>
        </section>

        <div class="co-place">
            <button class="pr-btn pr-btn--block" type="submit" id="placeOrderBtn" disabled>Place order</button>
            <p class="co-secure">By placing your order you agree to our <a href="help.php#terms">terms</a>. Free returns within 14 days.</p>
        </div>
    </form>

    <aside class="co-summary">
        <section class="co-card" aria-labelledby="summaryTitle">
            <h2 id="summaryTitle">Order summary <small><a href="#" data-open-cart>Edit bag</a></small></h2>
            <div id="problems"></div>
            <div id="lines"><div class="co-skeleton"></div></div>

            <div class="co-promo">
                <label class="pr-visually-hidden" for="promo">Promo code</label>
                <input class="pr-input" id="promo" placeholder="Promo code" autocomplete="off">
                <button class="pr-btn pr-btn--ghost pr-btn--sm" type="button" id="promoBtn">Apply</button>
            </div>
            <div class="co-promo-msg" id="promoMsg" aria-live="polite"></div>

            <div class="co-totals">
                <div class="pr-row"><span>Subtotal</span><span id="tSubtotal">–</span></div>
                <div class="pr-row" id="tDiscountRow" hidden><span id="tDiscountLabel">Discount</span><span id="tDiscount"></span></div>
                <div class="pr-row"><span>Shipping</span><span id="tShipping">–</span></div>
                <div class="pr-row pr-muted" id="tFreeHint" style="font-size:12px"></div>
                <div class="pr-row co-total"><span>Total</span><span id="tTotal">–</span></div>
            </div>
        </section>
    </aside>
</main>

<?php $hideFooter = true; $standalone = true; $standaloneCloses = true;
ob_start(); ?>
<script>
(function () {
    const { Cart, money, esc } = window.PR;
    const form = document.getElementById("checkoutForm");
    const btn = document.getElementById("placeOrderBtn");
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const INFO_KEY = "pr_checkout_info";
    let promo = "";
    let quote = null;

    /* ---------- remember address (optional) ---------- */
    const remembered = ["firstName", "lastName", "address", "apartment", "city", "postalCode", "country", "phone"];
    try {
        const saved = JSON.parse(localStorage.getItem(INFO_KEY) || "null");
        if (saved) {
            remembered.forEach(k => { if (saved[k] && form.elements[k]) form.elements[k].value = saved[k]; });
            if (!form.elements.email.value && saved.email) form.elements.email.value = saved.email;
            document.getElementById("saveInfo").checked = true;
        }
    } catch { }

    /* ---------- order summary from the server ---------- */
    function cartPayload() {
        return Cart.items().map(i => ({ id: i.id, variant: i.variant || "", size: i.size || "", qty: i.qty }));
    }

    async function refreshQuote() {
        const items = cartPayload();
        if (!items.length) { renderEmpty(); return; }
        try {
            const res = await fetch("process_checkout.php", {
                method: "POST", headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "quote", cart: items, promo })
            });
            quote = await res.json();
        } catch {
            document.getElementById("lines").innerHTML = `<p class="pr-alert pr-alert--error">Couldn't load your bag. Check your connection and refresh.</p>`;
            return;
        }
        // keep the bag in sync with what the server accepted (removes invalid items, fixes prices)
        const accepted = quote.lines.map(l => ({ id: l.id, variant: l.variant, size: l.size, qty: l.qty, name: l.name + "", price: l.price, image: l.image, url: l.url }));
        const before = JSON.stringify(Cart.items().map(i => [i.id, i.variant || "", i.size || "", i.qty, i.price]));
        const after = JSON.stringify(accepted.map(i => [i.id, i.variant, i.size, i.qty, i.price]));
        if (before !== after) Cart.save(accepted);
        render();
    }

    function renderEmpty() {
        document.querySelector(".co-wrap").innerHTML = `
            <section class="co-card" style="grid-column:1/-1;text-align:center;padding:60px 20px">
                <h1 style="font-size:20px;letter-spacing:.12em;text-transform:uppercase">Your bag is empty</h1>
                <p class="pr-muted">Add something you love and come back to check out.</p>
                <a class="pr-btn" href="products.php">Shop all products</a>
            </section>`;
    }

    function render() {
        if (!quote || !quote.lines.length) { renderEmpty(); return; }
        document.getElementById("problems").innerHTML = (quote.problems || []).map(p => `<div class="pr-alert pr-alert--info">${esc(p)}</div>`).join("");
        document.getElementById("lines").innerHTML = quote.lines.map(l => `
            <div class="co-line">
                <img src="${esc(l.image)}" alt="" onerror="this.style.visibility='hidden'">
                <div>
                    <a class="co-line__name" href="${esc(l.url)}">${esc(l.name)}</a>
                    <div class="co-line__meta">${esc([l.variant, l.size ? "Size " + l.size : ""].filter(Boolean).join(" · "))}</div>
                    <div class="pr-qty" role="group" aria-label="Quantity">
                        <button type="button" data-co-qty="-1" data-key="${esc(l.key)}" aria-label="Decrease">−</button>
                        <span>${l.qty}</span>
                        <button type="button" data-co-qty="1" data-key="${esc(l.key)}" aria-label="Increase" ${l.qty >= 10 ? "disabled" : ""}>+</button>
                    </div>
                </div>
                <div class="co-line__right">${money(l.lineTotal)}<button type="button" data-co-remove="${esc(l.key)}">Remove</button></div>
            </div>`).join("");

        document.getElementById("tSubtotal").textContent = money(quote.subtotal);
        document.getElementById("tDiscountRow").hidden = !(quote.discount > 0);
        document.getElementById("tDiscount").textContent = "−" + money(quote.discount);
        if (quote.promo) document.getElementById("tDiscountLabel").textContent = `Discount (${quote.promo.code})`;
        const ship = document.getElementById("tShipping");
        ship.textContent = quote.shipping > 0 ? money(quote.shipping) : "Free";
        ship.className = quote.shipping > 0 ? "" : "co-free";
        document.getElementById("tFreeHint").textContent = quote.shipping > 0 ? `Add ${money(quote.freeShippingLeft)} more for free shipping` : "";
        document.getElementById("tTotal").textContent = money(quote.total);

        const msg = document.getElementById("promoMsg");
        if (quote.promo) { msg.className = "co-promo-msg ok"; msg.innerHTML = `✓ ${esc(quote.promo.code)} applied – ${esc(quote.promo.label)} <button type="button" id="promoRemove" class="pr-link-btn" style="width:auto;margin:0;padding:0 4px">remove</button>`; }
        else if (quote.promoError) { msg.className = "co-promo-msg err"; msg.textContent = quote.promoError; }
        else { msg.textContent = ""; }

        btn.disabled = false;
        btn.textContent = `Place order · ${money(quote.total)}`;
    }

    document.addEventListener("click", e => {
        const q = e.target.closest("[data-co-qty]");
        if (q) {
            const item = Cart.items().find(i => [i.id, i.variant || "", i.size || ""].join("|") === q.dataset.key);
            if (item) { Cart.setQty([item.id, item.variant || "", item.size || ""].join("|"), item.qty + parseInt(q.dataset.coQty, 10)); refreshQuote(); }
        }
        const r = e.target.closest("[data-co-remove]");
        if (r) { Cart.remove(r.dataset.coRemove); refreshQuote(); }
        if (e.target.id === "promoRemove") { promo = ""; document.getElementById("promo").value = ""; refreshQuote(); }
    });

    // if the bag drawer is used to edit items, re-quote when it closes
    window.addEventListener("storage", refreshQuote);
    document.addEventListener("click", e => { if (e.target.closest("[data-close-cart]")) setTimeout(refreshQuote, 50); });

    /* ---------- promo ---------- */
    const promoInput = document.getElementById("promo");
    document.getElementById("promoBtn").addEventListener("click", () => {
        promo = promoInput.value.trim().toUpperCase();
        if (!promo) { const m = document.getElementById("promoMsg"); m.className = "co-promo-msg err"; m.textContent = "Type a code first."; return; }
        refreshQuote();
    });
    promoInput.addEventListener("keydown", e => { if (e.key === "Enter") { e.preventDefault(); document.getElementById("promoBtn").click(); } });

    /* ---------- payment ---------- */
    const cardFields = document.getElementById("cardFields");
    form.querySelectorAll('input[name="paymentMethod"]').forEach(r => r.addEventListener("change", () => {
        cardFields.hidden = form.elements.paymentMethod.value !== "card";
    }));
    const num = document.getElementById("cardNumber"), exp = document.getElementById("expiry"), cvv = document.getElementById("cvv");
    num.addEventListener("input", () => { num.value = num.value.replace(/\D/g, "").slice(0, 19).replace(/(.{4})/g, "$1 ").trim(); });
    exp.addEventListener("input", () => { const d = exp.value.replace(/\D/g, "").slice(0, 4); exp.value = d.length > 2 ? d.slice(0, 2) + " / " + d.slice(2) : d; });
    cvv.addEventListener("input", () => { cvv.value = cvv.value.replace(/\D/g, "").slice(0, 4); });

    function luhn(n) {
        let sum = 0, alt = false;
        for (let i = n.length - 1; i >= 0; i--) { let d = +n[i]; if (alt) { d *= 2; if (d > 9) d -= 9; } sum += d; alt = !alt; }
        return sum % 10 === 0;
    }

    /* ---------- validation ---------- */
    function setError(name, message) {
        const input = form.elements[name] || document.getElementById(name);
        if (!input) return;
        const field = input.closest(".pr-field");
        if (!field) return;
        field.classList.toggle("has-error", !!message);
        let el = field.querySelector(".pr-field-error");
        if (message) {
            if (!el) { el = document.createElement("div"); el.className = "pr-field-error"; el.id = name + "-error"; field.appendChild(el); }
            el.textContent = message;
            input.setAttribute("aria-invalid", "true");
            input.setAttribute("aria-describedby", el.id);
        } else {
            el && el.remove();
            input.removeAttribute("aria-invalid");
        }
    }

    function validate() {
        const errs = {};
        const v = k => (form.elements[k].value || "").trim();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v("email"))) errs.email = "Enter a valid email address.";
        for (const [k, label] of Object.entries({ firstName: "first name", lastName: "last name", address: "street address", city: "city", postalCode: "postal code" })) {
            if (!v(k)) errs[k] = `Enter your ${label}.`;
        }
        if (v("phone") && !/^[0-9+()\-\s]{6,40}$/.test(v("phone"))) errs.phone = "Enter a valid phone number.";
        if (form.elements.paymentMethod.value === "card") {
            const n = num.value.replace(/\s/g, "");
            if (n.length < 13 || !luhn(n)) errs.cardNumber = "Enter a valid card number.";
            const m = exp.value.match(/^(\d{2}) \/ (\d{2})$/);
            const valid = m && +m[1] >= 1 && +m[1] <= 12 && new Date(2000 + +m[2], +m[1]) > new Date();
            if (!valid) errs.expiry = "Enter a future date as MM / YY.";
            if (!/^\d{3,4}$/.test(cvv.value)) errs.cvv = "Enter the 3 or 4 digit code.";
        }
        return errs;
    }

    function showErrors(errs) {
        ["email", "firstName", "lastName", "address", "city", "postalCode", "country", "phone", "cardNumber", "expiry", "cvv"].forEach(k => setError(k, errs[k]));
        const first = Object.keys(errs)[0];
        if (first) { const el = form.elements[first] || document.getElementById(first); el && el.focus(); }
    }

    form.addEventListener("input", e => { if (e.target.closest(".has-error")) setError(e.target.name || e.target.id, ""); });

    /* ---------- place order ---------- */
    form.addEventListener("submit", async e => {
        e.preventDefault();
        const formError = document.getElementById("formError");
        formError.hidden = true;

        const errs = validate();
        showErrors(errs);
        if (Object.keys(errs).length) { formError.textContent = "Please fix the highlighted fields."; formError.hidden = false; return; }

        const fd = Object.fromEntries(["email", "firstName", "lastName", "address", "apartment", "city", "postalCode", "country", "phone"].map(k => [k, form.elements[k].value.trim()]));
        if (document.getElementById("saveInfo").checked) localStorage.setItem(INFO_KEY, JSON.stringify(fd));
        else localStorage.removeItem(INFO_KEY);

        btn.disabled = true;
        btn.textContent = "Placing your order…";
        try {
            const res = await fetch("process_checkout.php", {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
                body: JSON.stringify({ action: "place", ...fd, paymentMethod: form.elements.paymentMethod.value, promo, cart: cartPayload() })
            });
            const data = await res.json();
            if (data.success) {
                Cart.clear();
                location.href = data.redirect;
                return;
            }
            if (data.errors) showErrors(data.errors);
            if (data.lines) { quote = data; render(); }
            formError.textContent = data.message || "Something went wrong. Please try again.";
            formError.hidden = false;
            formError.scrollIntoView({ behavior: "smooth", block: "center" });
        } catch {
            formError.textContent = "We couldn't reach the server. Check your connection – your order was not placed.";
            formError.hidden = false;
        }
        btn.disabled = false;
        if (quote) btn.textContent = `Place order · ${money(quote.total)}`;
    });

    refreshQuote();
})();
</script>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php'; ?>
