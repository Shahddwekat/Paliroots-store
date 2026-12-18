<?php
/**
 * One product page template for every product.
 *
 * Usage in a product file:
 *     <?php $productId = 'core-windbreaker'; require __DIR__ . '/includes/product_page.php';
 * or set $product directly (admin products from the database do this).
 */
require_once __DIR__ . '/catalog.php';

if (!isset($product)) {
    $product = find_product($productId ?? '');
}
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/header.php';
    echo '<main id="main" class="pr-container pr-prose"><h1 class="pr-page-title">Product not found</h1>'
       . '<p>This product may have been removed. <a href="products.php">Browse all products</a>.</p></main>';
    include __DIR__ . '/footer.php';
    exit;
}

$collections = catalog_collections();
$collection  = $collections[$product['collection']] ?? null;

/* Which colour is selected? ?variant=Red, or old links like ?id=3 */
$selected = null;
if ($product['variants']) {
    $want = $_GET['variant'] ?? null;
    foreach ($product['variants'] as $v) {
        if ($want !== null && strcasecmp($v['label'], $want) === 0) { $selected = $v; break; }
        if ($want === null && isset($_GET['id'], $v['legacy_id']) && (string)$_GET['id'] === $v['legacy_id']) { $selected = $v; break; }
    }
    $selected = $selected ?? $product['variants'][0];
}

$images   = $selected ? $selected['images'] : $product['images'];
$price    = $selected ? $selected['price'] : $product['price'];
$url      = $product['url'] ?? page_url($product['page']);
$soldOut  = !empty($product['sold_out']);

$jsData = [
    'id'       => $product['id'],
    'name'     => $product['name'],
    'price'    => $product['price'],
    'url'      => $url,
    'images'   => array_map('asset_url', $product['images']),
    'selected' => $selected['label'] ?? null,
    'soldOut'  => $soldOut,
    'variants' => array_map(fn($v) => [
        'label'  => $v['label'],
        'price'  => $v['price'],
        'images' => array_map('asset_url', $v['images']),
    ], $product['variants']),
];

/* "You may also like": other items from the same collection */
$related = array_values(array_filter(
    $product['collection'] !== 'new' ? products_in_collection($product['collection']) : [],
    fn($p) => $p['id'] !== $product['id']
));
$related = array_slice($related, 0, 4);

$pageTitle = $product['name'] . ($selected ? ' – ' . $selected['label'] : '');
include __DIR__ . '/header.php';
?>
<nav class="pr-breadcrumb" aria-label="Breadcrumb">
    <a href="main.php">Home</a><span aria-hidden="true">/</span>
    <?php if ($collection): ?>
        <a href="collections.php">Collections</a><span aria-hidden="true">/</span>
        <a href="<?= e(page_url($collection['page'])) ?>"><?= e($collection['title']) ?></a><span aria-hidden="true">/</span>
    <?php else: ?>
        <a href="products.php">Shop All</a><span aria-hidden="true">/</span>
    <?php endif; ?>
    <span aria-current="page"><?= e($product['name']) ?></span>
</nav>

<main id="main" class="pr-product" data-product="<?= e(json_encode($jsData, JSON_UNESCAPED_UNICODE)) ?>">
    <section class="pr-gallery" aria-label="Product photos">
        <div class="pr-gallery__main" tabindex="0" aria-label="Photo viewer, use arrow keys to browse">
            <img data-gallery-main src="<?= e(asset_url($images[0] ?? '')) ?>" alt="<?= e($product['name']) ?>">
            <button type="button" class="pr-gallery__nav pr-gallery__nav--prev" data-gallery-nav="-1" aria-label="Previous photo">‹</button>
            <button type="button" class="pr-gallery__nav pr-gallery__nav--next" data-gallery-nav="1" aria-label="Next photo">›</button>
            <span class="pr-gallery__count" data-gallery-count>1 / <?= count($images) ?></span>
        </div>
        <div class="pr-thumbs" data-thumbs></div>
    </section>

    <section class="pr-info">
        <?php if ($soldOut): ?>
            <span class="pr-info__badge">Sold out</span>
        <?php elseif ($product['badge']): ?>
            <span class="pr-info__badge"><?= e($product['badge']) ?></span>
        <?php endif; ?>
        <h1><?= e($product['name']) ?></h1>
        <p class="pr-info__price" data-price><?= money($price) ?></p>
        <p class="pr-muted" style="font-size:13px;margin:0">Taxes included. <?= money(FREE_SHIPPING_THRESHOLD) ?>+ ships free.</p>

        <?php if ($product['tagline']): ?>
            <p class="pr-info__tagline"><?= nl2br(e($product['tagline'])) ?></p>
        <?php else: ?>
            <div style="height:24px"></div>
        <?php endif; ?>

        <?php if ($product['variants']): ?>
            <fieldset class="pr-option">
                <legend>Colour <span data-variant-label><?= e($selected['label']) ?></span></legend>
                <div class="pr-choices">
                    <?php foreach ($product['variants'] as $v): ?>
                        <label class="pr-choice">
                            <input type="radio" name="variant" value="<?= e($v['label']) ?>" data-variant <?= $v['label'] === $selected['label'] ? 'checked' : '' ?>>
                            <span><img src="<?= e(asset_url($v['images'][0])) ?>" alt="" loading="lazy"><?= e($v['label']) ?><?= $v['price'] != $product['price'] ? ' · ' . money($v['price']) : '' ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endif; ?>

        <?php if ($product['sizes']): ?>
            <fieldset class="pr-option" data-size-set>
                <legend>Size <span data-size-label></span></legend>
                <div class="pr-choices">
                    <?php foreach ($product['sizes'] as $s): ?>
                        <label class="pr-choice">
                            <input type="radio" name="size" value="<?= e($s) ?>">
                            <span><?= e($s) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="pr-field-error" data-size-error hidden role="alert">Please choose a size first.</p>
            </fieldset>
        <?php endif; ?>

        <div class="pr-buy">
            <div class="pr-qty" role="group" aria-label="Quantity">
                <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
                <input type="number" min="1" max="10" value="1" data-qty-input aria-label="Quantity" inputmode="numeric">
                <button type="button" data-step="1" aria-label="Increase quantity">+</button>
            </div>
            <button type="button" class="pr-btn" data-add <?= $soldOut ? 'disabled' : '' ?>>Add to bag</button>
        </div>

        <button type="button" class="pr-wish-line" data-wish='{}' aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>
            <span data-wish-label>Save to wishlist</span>
        </button>

        <ul class="pr-perks">
            <li><span aria-hidden="true">🚚</span><span>Free shipping on orders over <strong><?= money(FREE_SHIPPING_THRESHOLD) ?></strong>, otherwise <?= money(SHIPPING_FEE) ?>.</span></li>
            <li><span aria-hidden="true">↩️</span><span>Easy <strong>14-day returns</strong> (return shipping not included). <a href="help.php#returns">Details</a></span></li>
            <li><span aria-hidden="true">🍲</span><span>Every item you buy donates <strong>2 meals</strong> through our <a href="philanthropy.php">philanthropy</a> partners.</span></li>
        </ul>
    </section>
</main>

<?php if ($related): ?>
    <section class="pr-related" aria-label="You may also like">
        <h2>You may also like</h2>
        <?php $cards = array_slice(product_cards($related), 0, 4); include __DIR__ . '/product_grid.php'; ?>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
