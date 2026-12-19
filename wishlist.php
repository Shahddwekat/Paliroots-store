<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Wishlist';
$extraHead = '<style>
.wl-actions{display:flex;gap:8px;margin-top:auto;padding-top:10px;position:relative;z-index:2}  /* buttons line up even when a name wraps */
.wl-actions .pr-btn{flex:1;padding:11px 10px}
</style>';
include __DIR__ . '/includes/header.php';
?>
<main id="main">
    <header class="pr-page-head">
        <h1 class="pr-page-title">Wishlist</h1>
        <p class="pr-page-sub">Your saved pieces. Saved items stay on this device.</p>
    </header>
    <div id="wishlist"></div>
</main>

<?php ob_start(); ?>
<script>
(function () {
    const { Wishlist, Cart, money, esc, toast, openCart } = window.PR;
    const box = document.getElementById("wishlist");
    const heart = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>';

    function render() {
        const items = Wishlist.items();
        if (!items.length) {
            box.innerHTML = `<div class="pr-empty"><p>No saved items yet. Tap the ♡ on any product to save it here.</p>
                <a class="pr-btn" href="products.php">Browse products</a></div>`;
            return;
        }
        box.innerHTML = `<div class="pr-grid">${items.map(i => `
            <article class="pr-card">
                <div class="pr-card__media">
                    <img src="${esc(i.image)}" alt="${esc(i.name)}" loading="lazy">
                    <button type="button" class="pr-wish is-active" data-remove-wish="${esc(i.key)}" aria-label="Remove ${esc(i.name)} from wishlist">${heart}</button>
                </div>
                <div class="pr-card__body">
                    <a class="pr-card__link" href="${esc(i.url)}"><h3 class="pr-card__name">${esc(i.name)}</h3></a>
                    <p class="pr-card__price">${money(i.price)}</p>
                    <div class="wl-actions">
                        <a class="pr-btn pr-btn--sm" href="${esc(i.url)}">Choose options</a>
                    </div>
                </div>
            </article>`).join("")}</div>`;
    }

    box.addEventListener("click", e => {
        const b = e.target.closest("[data-remove-wish]");
        if (!b) return;
        const item = Wishlist.items().find(i => i.key === b.dataset.removeWish);
        Wishlist.remove(b.dataset.removeWish);
        render();
        if (item) toast(`Removed ${item.name}`, { label: "Undo", onClick: () => { Wishlist.toggle(item); render(); } });
    });
    window.addEventListener("storage", render);
    render();
})();
</script>
<?php $afterScripts = ob_get_clean(); include __DIR__ . '/includes/footer.php'; ?>
