<?php
/**
 * One template for every collection page.
 * Usage:  <?php $collectionId = 'kufiya'; require __DIR__ . '/includes/collection_page.php';
 */
require_once __DIR__ . '/catalog.php';

$collections = catalog_collections();
$collection  = $collections[$collectionId] ?? null;
if (!$collection) {
    redirect('collections.php');
}

$cards = product_cards(products_in_collection($collectionId));

$sort = $_GET['sort'] ?? 'featured';
if ($sort === 'price-asc')  usort($cards, fn($a, $b) => $a['price'] <=> $b['price']);
if ($sort === 'price-desc') usort($cards, fn($a, $b) => $b['price'] <=> $a['price']);

$pageTitle = $collection['title'];
$activeNav = 'collections';
include __DIR__ . '/header.php';
?>
<nav class="pr-breadcrumb" aria-label="Breadcrumb">
    <a href="main.php">Home</a><span aria-hidden="true">/</span>
    <a href="collections.php">Collections</a><span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($collection['title']) ?></span>
</nav>

<main id="main">
    <header class="pr-page-head">
        <h1 class="pr-page-title"><?= e($collection['title']) ?></h1>
        <p class="pr-page-sub"><?= e($collection['description']) ?></p>
    </header>

    <div class="pr-toolbar">
        <div class="pr-chips" aria-label="Other collections">
            <?php foreach ($collections as $id => $c): ?>
                <a class="pr-chip<?= $id === $collectionId ? ' is-active' : '' ?>" href="<?= e(page_url($c['page'])) ?>"<?= $id === $collectionId ? ' aria-current="page"' : '' ?>><?= e($c['title']) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get">
            <label class="pr-visually-hidden" for="sort">Sort by</label>
            <select class="pr-select" id="sort" name="sort" onchange="this.form.submit()">
                <option value="featured"<?= $sort === 'featured' ? ' selected' : '' ?>>Featured</option>
                <option value="price-asc"<?= $sort === 'price-asc' ? ' selected' : '' ?>>Price: low to high</option>
                <option value="price-desc"<?= $sort === 'price-desc' ? ' selected' : '' ?>>Price: high to low</option>
            </select>
            <noscript><button class="pr-btn pr-btn--sm">Sort</button></noscript>
        </form>
    </div>

    <p class="pr-container pr-muted" style="font-size:13px;margin-bottom:18px"><?= count($cards) ?> item<?= count($cards) === 1 ? '' : 's' ?></p>

    <?php include __DIR__ . '/product_grid.php'; ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
