/* =========================================================
   PaliRoots site script
   - Bag (cart) stored in localStorage, one line per product+colour+size
   - Wishlist
   - Header badges, mobile menu, toast
   - Product page controls (gallery, options, add to bag)
   ========================================================= */
(function () {
    "use strict";

    const CFG = window.PR_CONFIG || { freeShipping: 788, currency: "NIS" };
    const CART_KEY = "pr_cart_v2";
    const WISH_KEY = "pr_wishlist_v2";
    const MAX_QTY = 10;

    /* ---------- helpers ---------- */
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    function esc(v) {
        return String(v ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
    }
    function money(n) {
        n = Number(n) || 0;
        const s = Number.isInteger(n) ? n.toLocaleString("en-US") : n.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return `${s} ${CFG.currency}`;   // e.g. 128 NIS
    }
    function read(key) {
        try { const v = JSON.parse(localStorage.getItem(key) || "[]"); return Array.isArray(v) ? v : []; }
        catch { return []; }
    }
    function write(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* storage full / private mode */ }
    }
    /*
     * Saved items keep a copy of the name, price, photo and link. When the site
     * changes (new links, renamed photos, new prices) those copies go stale, so
     * every saved item is refreshed from the current catalog when it is read.
     * Items whose product no longer exists are dropped.
     */
    function refresh(item) {
        const p = (CFG.catalog || {})[item.id];
        if (!p) return String(item.id).startsWith("db-") ? item : null;   // admin products: keep as-is
        let variant = item.variant || "";
        const labels = Object.keys(p.variants);
        if (labels.length && !p.variants[variant]) variant = labels[0];
        if (!labels.length) variant = "";
        const v = variant ? p.variants[variant] : null;
        return {
            ...item,
            variant,
            // bag lines show the colour separately; wishlist items put it in the name
            name: ("qty" in item || !variant) ? p.name : `${p.name} – ${variant}`,
            price: v ? v.price : p.price,
            image: v ? v.image : p.image,
            url: p.url + (variant ? "&variant=" + encodeURIComponent(variant) : ""),
        };
    }
    function readFresh(key) {
        const raw = read(key);
        const fresh = raw.map(refresh).filter(Boolean);
        if (JSON.stringify(raw) !== JSON.stringify(fresh)) write(key, fresh);
        return fresh;
    }

    function lineKey(item) {
        return [item.id, item.variant || "", item.size || ""].join("|");
    }

    // Old versions stored "favorites"/"cart" in an incompatible format – clean them up once.
    try { localStorage.removeItem("cart"); localStorage.removeItem("favorites"); } catch { }

    /* ---------- cart ---------- */
    const Cart = {
        items() {
            return readFresh(CART_KEY).filter(i => i && i.id && i.name).map(i => ({
                ...i,
                price: Number(i.price) || 0,
                qty: Math.min(MAX_QTY, Math.max(1, parseInt(i.qty, 10) || 1)),
            }));
        },
        save(items) { write(CART_KEY, items); renderAll(); },
        add(item, qty = 1) {
            const items = this.items();
            const key = lineKey(item);
            const found = items.find(i => lineKey(i) === key);
            if (found) found.qty = Math.min(MAX_QTY, found.qty + qty);
            else items.push({ ...item, key, qty: Math.min(MAX_QTY, qty) });
            this.save(items);
        },
        setQty(key, qty) {
            let items = this.items();
            if (qty <= 0) items = items.filter(i => lineKey(i) !== key);
            else items.forEach(i => { if (lineKey(i) === key) i.qty = Math.min(MAX_QTY, qty); });
            this.save(items);
        },
        remove(key) { this.save(this.items().filter(i => lineKey(i) !== key)); },
        clear() { this.save([]); },
        count() { return this.items().reduce((s, i) => s + i.qty, 0); },
        subtotal() { return this.items().reduce((s, i) => s + i.price * i.qty, 0); },
    };

    /* ---------- wishlist ---------- */
    const Wishlist = {
        items() {
            return readFresh(WISH_KEY).filter(i => i && i.id).map(i => ({ ...i, key: i.id + "|" + (i.variant || "") }));
        },
        has(key) { return this.items().some(i => i.key === key); },
        toggle(item) {
            let items = this.items();
            const exists = items.some(i => i.key === item.key);
            items = exists ? items.filter(i => i.key !== item.key) : [...items, item];
            write(WISH_KEY, items);
            renderAll();
            return !exists;
        },
        remove(key) { write(WISH_KEY, this.items().filter(i => i.key !== key)); renderAll(); },
    };

    window.PR = { Cart, Wishlist, money, esc, openCart, closeCart, toast };

    /* ---------- toast ---------- */
    let toastTimer;
    function toast(message, action) {
        const el = $("#prToast");
        if (!el) return;
        el.innerHTML = `<span>${esc(message)}</span>` + (action ? `<button type="button">${esc(action.label)}</button>` : "");
        if (action) $("button", el).addEventListener("click", () => { el.hidden = true; action.onClick(); });
        el.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { el.hidden = true; }, 3500);
    }

    /* ---------- cart drawer ---------- */
    let lastFocus = null;
    function openCart() {
        const drawer = $("#prCart"), overlay = $(".pr-cart-overlay");
        if (!drawer) return;
        lastFocus = document.activeElement;
        overlay.hidden = false;
        requestAnimationFrame(() => { overlay.classList.add("is-open"); drawer.classList.add("is-open"); });
        drawer.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";
        setTimeout(() => drawer.focus(), 50);
    }
    function closeCart() {
        const drawer = $("#prCart"), overlay = $(".pr-cart-overlay");
        if (!drawer || !drawer.classList.contains("is-open")) return;
        overlay.classList.remove("is-open");
        drawer.classList.remove("is-open");
        drawer.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
        setTimeout(() => { overlay.hidden = true; }, 250);
        if (lastFocus) lastFocus.focus();
    }

    function lineMeta(i) {
        return [i.variant, i.size ? `Size ${i.size}` : ""].filter(Boolean).join(" · ");
    }

    function renderCart() {
        const items = Cart.items();
        const count = Cart.count();
        const subtotal = Cart.subtotal();

        $$("[data-cart-count]").forEach(b => {
            const changed = b.textContent !== String(count);
            b.textContent = count;
            b.hidden = count === 0;
            if (changed && count > 0) { b.classList.remove("bump"); void b.offsetWidth; b.classList.add("bump"); }
        });
        $$("[data-cart-count-text]").forEach(b => b.textContent = count);
        $$("[data-cart-subtotal]").forEach(b => b.textContent = money(subtotal));
        $$("[data-cart-meals]").forEach(b => b.textContent = count * 2);

        const left = Math.max(0, CFG.freeShipping - subtotal);
        $$("[data-shipping-text]").forEach(t => {
            t.innerHTML = count === 0
                ? `Free shipping on orders over <strong>${money(CFG.freeShipping)}</strong>`
                : left === 0 ? "🎉 You've unlocked <strong>free shipping</strong>"
                : `Spend <strong>${money(left)}</strong> more for free shipping`;
        });
        $$("[data-shipping-bar]").forEach(b => {
            b.style.width = Math.min(100, (subtotal / CFG.freeShipping) * 100) + "%";
            b.classList.toggle("is-done", left === 0 && count > 0);
        });
        $$("[data-checkout-link]").forEach(a => {
            a.setAttribute("aria-disabled", count === 0 ? "true" : "false");
            if (count === 0) a.setAttribute("tabindex", "-1"); else a.removeAttribute("tabindex");
        });

        const box = $("[data-cart-items]");
        if (!box) return;
        if (!items.length) {
            box.innerHTML = `<div class="pr-empty"><p>Your bag is empty.</p><a class="pr-btn pr-btn--ghost pr-btn--sm" href="products.php">Start shopping</a></div>`;
            return;
        }
        box.innerHTML = items.map(i => {
            const key = esc(lineKey(i));
            return `
            <div class="pr-line">
                <a href="${esc(i.url || "#")}"><img src="${esc(i.image)}" alt="" loading="lazy" onerror="this.style.visibility='hidden'"></a>
                <div>
                    <a class="pr-line__name" href="${esc(i.url || "#")}">${esc(i.name)}</a>
                    ${lineMeta(i) ? `<div class="pr-line__meta">${esc(lineMeta(i))}</div>` : ""}
                    <div class="pr-line__price">${money(i.price)}</div>
                    <div class="pr-qty" role="group" aria-label="Quantity for ${esc(i.name)}">
                        <button type="button" data-qty="-1" data-key="${key}" aria-label="Decrease quantity">−</button>
                        <span aria-live="polite">${i.qty}</span>
                        <button type="button" data-qty="1" data-key="${key}" aria-label="Increase quantity" ${i.qty >= MAX_QTY ? "disabled" : ""}>+</button>
                    </div>
                </div>
                <button type="button" class="pr-line__remove" data-remove="${key}">Remove</button>
            </div>`;
        }).join("");
    }

    /* ---------- wishlist UI ---------- */
    const heart = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>`;

    function renderWishlist() {
        const n = Wishlist.items().length;
        $$("[data-wishlist-count]").forEach(b => { b.textContent = n; b.hidden = n === 0; });
        $$("[data-wish]").forEach(btn => {
            let item; try { item = JSON.parse(btn.dataset.wish); } catch { return; }
            const on = Wishlist.has(item.key);
            btn.classList.toggle("is-active", on);
            btn.setAttribute("aria-pressed", on ? "true" : "false");
            btn.setAttribute("aria-label", (on ? "Remove from wishlist: " : "Save to wishlist: ") + item.name);
            const label = btn.querySelector("[data-wish-label]");
            if (label) label.textContent = on ? "Saved to wishlist" : "Save to wishlist";
        });
    }

    function renderAll() { renderCart(); renderWishlist(); }

    /* ---------- global clicks ---------- */
    document.addEventListener("click", e => {
        const t = e.target;
        if (t.closest("[data-open-cart]")) { e.preventDefault(); openCart(); return; }
        if (t.closest("[data-close-cart]")) { e.preventDefault(); closeCart(); return; }

        const q = t.closest("[data-qty]");
        if (q) {
            const item = Cart.items().find(i => lineKey(i) === q.dataset.key);
            if (item) Cart.setQty(lineKey(item), item.qty + parseInt(q.dataset.qty, 10));
            return;
        }
        const r = t.closest("[data-remove]");
        if (r) {
            const removed = Cart.items().find(i => lineKey(i) === r.dataset.remove);
            Cart.remove(r.dataset.remove);
            if (removed) toast(`Removed ${removed.name}`, { label: "Undo", onClick: () => Cart.add(removed, removed.qty) });
            return;
        }

        const w = t.closest("[data-wish]");
        if (w) {
            e.preventDefault(); e.stopPropagation();
            let item; try { item = JSON.parse(w.dataset.wish); } catch { return; }
            const added = Wishlist.toggle(item);
            toast(added ? "Saved to your wishlist" : "Removed from your wishlist", added ? { label: "View", onClick: () => location.href = "wishlist.php" } : null);
            return;
        }

        const qa = t.closest("[data-quick-add]");
        if (qa) {
            e.preventDefault(); e.stopPropagation();
            let item; try { item = JSON.parse(qa.dataset.quickAdd); } catch { return; }
            Cart.add(item, 1);
            toast(`Added ${item.name} to your bag`, { label: "View bag", onClick: openCart });
            return;
        }

        if (t.closest("[data-checkout-link]") && Cart.count() === 0) { e.preventDefault(); }
    });

    document.addEventListener("keydown", e => {
        if (e.key === "Escape") { closeCart(); closeMenu(); }
    });

    // keep several open tabs in sync
    window.addEventListener("storage", e => { if (e.key === CART_KEY || e.key === WISH_KEY) renderAll(); });

    /* ---------- mobile menu ---------- */
    const burger = $("#prBurger"), menu = $("#prMenu");
    function closeMenu() {
        if (!menu || !menu.classList.contains("is-open")) return;
        menu.classList.remove("is-open");
        burger.setAttribute("aria-expanded", "false");
        document.body.style.overflow = "";
    }
    burger && burger.addEventListener("click", () => {
        const open = !menu.classList.contains("is-open");
        menu.classList.toggle("is-open", open);
        burger.setAttribute("aria-expanded", String(open));
        document.body.style.overflow = open ? "hidden" : "";
    });

    /* ---------- transparent header over hero ---------- */
    const header = $(".pr-header--overlay");
    if (header) {
        const onScroll = () => header.classList.toggle("is-solid", window.scrollY > 60 || (menu && menu.classList.contains("is-open")));
        window.addEventListener("scroll", onScroll, { passive: true });
        burger && burger.addEventListener("click", onScroll);
        onScroll();
    }

    /* ---------- product page ---------- */
    function initProductPage(root) {
        let data; try { data = JSON.parse(root.dataset.product); } catch { return; }

        const mainImg = $("[data-gallery-main]", root);
        const thumbsBox = $("[data-thumbs]", root);
        const counter = $("[data-gallery-count]", root);
        const priceEl = $("[data-price]", root);
        const addBtn = $("[data-add]", root);
        const sizeSet = $("[data-size-set]", root);
        const sizeErr = $("[data-size-error]", root);
        const qtyInput = $("[data-qty-input]", root);
        const wishBtn = $("[data-wish]", root);
        const variantLabel = $("[data-variant-label]", root);
        const sizeLabel = $("[data-size-label]", root);

        let variant = data.variants.length ? (data.variants.find(v => v.label === data.selected) || data.variants[0]) : null;
        let images = variant ? variant.images : data.images;
        let index = 0;

        function showImage(i) {
            if (!images.length) return;
            index = (i + images.length) % images.length;
            mainImg.src = images[index];
            mainImg.alt = `${data.name}${variant ? " – " + variant.label : ""}, photo ${index + 1} of ${images.length}`;
            if (counter) counter.textContent = `${index + 1} / ${images.length}`;
            $$(".pr-thumb", thumbsBox).forEach((t, n) => t.classList.toggle("is-active", n === index));
        }
        function renderThumbs() {
            if (!thumbsBox) return;
            thumbsBox.innerHTML = images.length > 1 ? images.map((src, n) =>
                `<button type="button" class="pr-thumb" data-index="${n}" aria-label="Show photo ${n + 1}"><img src="${esc(src)}" alt="" loading="lazy"></button>`).join("") : "";
            $$("[data-gallery-nav]", root).forEach(b => b.hidden = images.length < 2);
            if (counter) counter.hidden = images.length < 2;
        }
        function currentPrice() { return variant ? variant.price : data.price; }
        function selectedSize() { const c = sizeSet && $("input:checked", sizeSet); return c ? c.value : ""; }

        function itemPayload() {
            const label = variant ? variant.label : "";
            return {
                id: data.id,
                variant: label,
                size: selectedSize(),
                name: data.name,
                price: currentPrice(),
                image: images[0] || "",
                url: data.url + (label ? (data.url.includes("?") ? "&" : "?") + "variant=" + encodeURIComponent(label) : ""),
            };
        }
        function updateWish() {
            if (!wishBtn) return;
            const p = itemPayload();
            wishBtn.dataset.wish = JSON.stringify({ key: data.id + "|" + p.variant, id: p.id, variant: p.variant, name: p.name + (p.variant ? " – " + p.variant : ""), price: p.price, image: p.image, url: p.url });
            renderWishlist();
        }
        function updateAddLabel() {
            if (data.soldOut) { addBtn.disabled = true; addBtn.textContent = "Sold out"; return; }
            addBtn.textContent = (sizeSet && !selectedSize()) ? "Select a size" : `Add to bag – ${money(currentPrice())}`;
        }

        $$("[data-variant]", root).forEach(input => input.addEventListener("change", () => {
            variant = data.variants.find(v => v.label === input.value) || variant;
            images = variant.images;
            if (variantLabel) variantLabel.textContent = variant.label;
            if (priceEl) priceEl.textContent = money(variant.price);
            renderThumbs(); showImage(0); updateWish(); updateAddLabel();
            const u = new URL(location.href); u.searchParams.set("variant", variant.label); u.searchParams.delete("id");
            history.replaceState(null, "", u);
        }));

        sizeSet && sizeSet.addEventListener("change", () => {
            sizeSet.classList.remove("has-error");
            if (sizeErr) sizeErr.hidden = true;
            if (sizeLabel) sizeLabel.textContent = selectedSize();
            updateAddLabel();
        });

        thumbsBox && thumbsBox.addEventListener("click", e => {
            const b = e.target.closest("[data-index]"); if (b) showImage(+b.dataset.index);
        });
        $$("[data-gallery-nav]", root).forEach(b => b.addEventListener("click", () => showImage(index + parseInt(b.dataset.galleryNav, 10))));

        // swipe on phones
        const stage = $(".pr-gallery__main", root);
        let startX = null;
        stage && stage.addEventListener("touchstart", e => { startX = e.touches[0].clientX; }, { passive: true });
        stage && stage.addEventListener("touchend", e => {
            if (startX === null) return;
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) showImage(index + (dx < 0 ? 1 : -1));
            startX = null;
        });
        stage && stage.addEventListener("keydown", e => {
            if (e.key === "ArrowRight") showImage(index + 1);
            if (e.key === "ArrowLeft") showImage(index - 1);
        });

        // quantity stepper
        $$("[data-step]", root).forEach(b => b.addEventListener("click", () => {
            const v = Math.min(MAX_QTY, Math.max(1, (parseInt(qtyInput.value, 10) || 1) + parseInt(b.dataset.step, 10)));
            qtyInput.value = v;
        }));
        qtyInput && qtyInput.addEventListener("change", () => {
            qtyInput.value = Math.min(MAX_QTY, Math.max(1, parseInt(qtyInput.value, 10) || 1));
        });

        addBtn.addEventListener("click", () => {
            if (sizeSet && !selectedSize()) {
                sizeSet.classList.add("has-error");
                if (sizeErr) sizeErr.hidden = false;
                const first = $("input", sizeSet); first && first.focus();
                return;
            }
            const qty = parseInt(qtyInput ? qtyInput.value : 1, 10) || 1;
            const p = itemPayload();
            Cart.add(p, qty);
            const original = addBtn.textContent;
            addBtn.textContent = "Added ✓";
            setTimeout(() => { addBtn.textContent = original; updateAddLabel(); }, 1200);
            openCart();
        });

        renderThumbs(); showImage(0); updateWish(); updateAddLabel();
    }

    /* ---------- grid cards: swap to 2nd photo is pure CSS; nothing to do ---------- */

    function start() {
        renderAll();
        $$("[data-product]").forEach(initProductPage);
    }
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
    else start();
})();
