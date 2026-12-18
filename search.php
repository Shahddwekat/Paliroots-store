<?php
require_once __DIR__ . '/includes/catalog.php';

$q = trim((string)($_GET['q'] ?? ''));
$cards = [];

if ($q !== '') {
    $needle = mb_strtolower($q);
    $collections = catalog_collections();
    $all = product_cards(array_merge(db_products(), array_values(catalog_products())));
    $products = catalog_products();

    foreach ($all as $c) {
        $p = $products[$c['id']] ?? null;
        $haystack = mb_strtolower(implode(' ', [
            $c['name'], $c['variant'],
            $p['tagline'] ?? '',
            $p ? ($collections[$p['collection']]['title'] ?? '') : '',
        ]));
        $words = preg_split('/\s+/', $needle);
        $match = true;
        foreach ($words as $w) {
            if ($w !== '' && mb_strpos($haystack, $w) === false) { $match = false; break; }
        }
        if ($match) $cards[] = $c;
    }
}

$pageTitle = $q !== '' ? "Search: $q" : 'Search';
include __DIR__ . '/includes/header.php';
?>
<main id="main">
    <header class="pr-page-head">
        <h1 class="pr-page-title">Search</h1>
        <form action="search.php" method="get" role="search" style="display:flex;gap:8px;max-width:520px;margin:18px auto 0">
            <label class="pr-visually-hidden" for="q">Search products</label>
            <input class="pr-input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Try “kufiya”, “hoodie” or “necklace”" autofocus>
            <button class="pr-btn" type="submit">Search</button>
        </form>
        <?php if ($q !== ''): ?>
            <p class="pr-page-sub" style="margin-top:16px"><?= count($cards) ?> result<?= count($cards) === 1 ? '' : 's' ?> for “<?= e($q) ?>”</p>
        <?php endif; ?>
    </header>

    <?php if ($q !== ''):
        $emptyMessage = 'Nothing matched. Check the spelling or browse all products instead.';
        include __DIR__ . '/includes/product_grid.php'; ?>
        <?php if (!$cards): ?><p style="text-align:center"><a class="pr-btn pr-btn--ghost" href="products.php">Browse all products</a></p><?php endif; ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
