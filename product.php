<?php
/** Product added by the admin (stored in the database): product.php?id=12 */
require_once __DIR__ . '/includes/catalog.php';

$id = (int)($_GET['id'] ?? 0);
$product = $id > 0 ? find_db_product($id) : null;   // null => template shows "not found"
require __DIR__ . '/includes/product_page.php';
