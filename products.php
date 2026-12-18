<?php
/** Shop All: every catalog product + products the admin added, with filter & sort. */
require_once __DIR__ . '/includes/catalog.php';

$collections = catalog_collections();
$filter = $_GET['collection'] ?? 'all';
$sort   = $_GET['sort'] ?? 'featured';

$dbProducts = db_products();
$all = array_merge($dbProducts, array_values(catalog_products()));

if ($filter === 'new') {
    $all = $dbProducts ?: array_values(array_filter(catalog_products(), fn($p) => $p['badge'] !== ''));
} elseif ($filter !== 'all' && isset($collections[$filter])) {
    $all = products_in_collection($filter);
}

$cards = product_cards($all);
if ($sort === 'price-asc')  usort($cards, fn($a, $b) => $a['price'] <=> $b['price']);
if ($sort === 'price-desc') usort($cards, fn($a, $b) => $b['price'] <=> $a['price']);
if ($sort === 'name')       usort($cards, fn($a, $b) => strcasecmp($a['name'], $b['name']));

$chips = ['all' => 'All', 'new' => 'New arrivals'] + array_map(fn($c) => $c['title'], $collections);

$pageTitle = 'Shop All';
$activeNav = 'shop';
include __DIR__ . '/includes/header.php';
?>
<main id="main">
    <header class="pr-page-head">
        <h1 class="pr-page-title">Shop All</h1>
        <p class="pr-page-sub">Every piece, in one place. Filter by collection or sort by price.</p>
    </header>

    <div class="pr-toolbar">
        <div class="pr-chips" aria-label="Filter by collection">
            <?php foreach ($chips as $key => $label): ?>
                <a class="pr-chip<?= $filter === $key ? ' is-active' : '' ?>"
                   href="products.php?<?= e(http_build_query(['collection' => $key, 'sort' => $sort])) ?>"<?= $filter === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get">
            <input type="hidden" name="collection" value="<?= e($filter) ?>">
            <label class="pr-visually-hidden" for="sort">Sort by</label>
            <select class="pr-select" id="sort" name="sort" onchange="this.form.submit()">
                <option value="featured"<?= $sort === 'featured' ? ' selected' : '' ?>>Featured</option>
                <option value="price-asc"<?= $sort === 'price-asc' ? ' selected' : '' ?>>Price: low to high</option>
                <option value="price-desc"<?= $sort === 'price-desc' ? ' selected' : '' ?>>Price: high to low</option>
                <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Name A–Z</option>
            </select>
            <noscript><button class="pr-btn pr-btn--sm">Sort</button></noscript>
        </form>
    </div>

    <p class="pr-container pr-muted" style="font-size:13px;margin-bottom:18px"><?= count($cards) ?> item<?= count($cards) === 1 ? '' : 's' ?></p>
    <?php include __DIR__ . '/includes/product_grid.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
