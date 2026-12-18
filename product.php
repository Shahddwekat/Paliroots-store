<?php
/**
 * THE product page for every product:
 *   product.php?p=nablus-kufiya&variant=Red   → product from includes/catalog.php
 *   product.php?id=12                         → product added in the admin dashboard
 */
require_once __DIR__ . '/includes/catalog.php';

if (isset($_GET['p'])) {
    $product = find_product((string)$_GET['p']);
} else {
    $id = (int)($_GET['id'] ?? 0);
    $product = $id > 0 ? find_db_product($id) : null;
}
// null => the template shows a friendly "product not found" page
require __DIR__ . '/includes/product_page.php';
