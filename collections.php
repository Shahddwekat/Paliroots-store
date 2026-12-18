<?php
require_once __DIR__ . '/includes/catalog.php';

$pageTitle = 'Collections';
$activeNav = 'collections';
include __DIR__ . '/includes/header.php';
?>
<main id="main">
    <header class="pr-page-head">
        <h1 class="pr-page-title">Collections</h1>
        <p class="pr-page-sub">Explore our curated collections rooted in Palestinian heritage.</p>
    </header>

    <div class="pr-tiles">
        <?php foreach (catalog_collections() as $id => $c):
            $count = count(product_cards(products_in_collection($id))); ?>
            <a class="pr-tile" href="<?= e(page_url($c['page'])) ?>">
                <img src="<?= e(asset_url($c['cover'])) ?>" alt="" loading="lazy">
                <span class="pr-tile__label">
                    <strong><?= e($c['title']) ?></strong>
                    <span><?= $count ?> product<?= $count === 1 ? '' : 's' ?> · <?= e($c['description']) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <p style="text-align:center;margin-top:40px"><a class="pr-btn pr-btn--ghost" href="products.php">Shop all products</a></p>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
