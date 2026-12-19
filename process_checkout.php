<?php
/**
 * Checkout API (JSON).
 *   action "quote" → re-price the bag (+ promo code) and return totals
 *   action "place" → validate the form, save the order, send the email
 *
 * Prices ALWAYS come from includes/catalog.php or the products table,
 * never from the browser.
 */
require_once __DIR__ . '/includes/orders.php';
require_once __DIR__ . '/includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    json_out(['success' => false, 'message' => 'Invalid request'], 400);
}

$action = $data['action'] ?? 'place';
$priced = price_cart(is_array($data['cart'] ?? null) ? $data['cart'] : []);
$lines  = $priced['lines'];
$totals = cart_totals($lines, (string)($data['promo'] ?? ''));

if ($action === 'quote') {
    json_out(['success' => true, 'lines' => $lines, 'problems' => $priced['problems']] + $totals);
}

/* ------------------------- place order ------------------------- */
if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    json_out(['success' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
}
if (!$lines) {
    json_out(['success' => false, 'message' => 'Your bag is empty.', 'problems' => $priced['problems']]);
}
if ($priced['problems']) {
    // something changed since the page was loaded – show it before charging
    json_out(['success' => false, 'message' => 'Your bag changed. Please review it and place the order again.',
              'problems' => $priced['problems'], 'lines' => $lines] + $totals);
}
if (!empty($data['promo']) && !$totals['promo']) {
    json_out(['success' => false, 'message' => $totals['promoError'], 'errors' => ['promo' => $totals['promoError']]]);
}

$f = fn($k, $max = 190) => mb_substr(trim((string)($data[$k] ?? '')), 0, $max);
$form = [
    'email'      => $f('email'),
    'firstName'  => $f('firstName', 100),
    'lastName'   => $f('lastName', 100),
    'address'    => $f('address', 255),
    'apartment'  => $f('apartment', 255),
    'city'       => $f('city', 100),
    'postalCode' => $f('postalCode', 20),
    'country'    => strtoupper($f('country', 2)),
    'phone'      => $f('phone', 40),
    'payment'    => $f('paymentMethod', 10),
];

$errors = [];
if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
foreach (['firstName' => 'first name', 'lastName' => 'last name', 'address' => 'street address', 'city' => 'city', 'postalCode' => 'postal code'] as $k => $label) {
    if ($form[$k] === '') $errors[$k] = "Enter your $label.";
}
if (!isset(countries()[$form['country']])) $errors['country'] = 'Choose a country.';
if ($form['phone'] !== '' && !preg_match('/^[0-9+()\-\s]{6,40}$/', $form['phone'])) $errors['phone'] = 'Enter a valid phone number.';
if (!in_array($form['payment'], ['card', 'paypal', 'cod'], true)) $errors['paymentMethod'] = 'Choose a payment method.';

if ($errors) {
    json_out(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $errors]);
}

try {
    $pdo = db();
} catch (Throwable $e) {
    error_log('Checkout: database unavailable: ' . $e->getMessage());
    json_out(['success' => false, 'message' => "We can't save orders right now. Nothing was charged – please try again in a minute."], 503);
}
$orderNumber = new_order_number();
$user = current_user();

try {
    $pdo->beginTransaction();

    // reserve stock for admin (database) products – never let it go below zero
    $dec = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
    $upd = $pdo->prepare("UPDATE products SET status = CASE WHEN stock <= 0 THEN 'sold_out' WHEN stock <= 5 THEN 'low_stock' ELSE 'in_stock' END WHERE id = ?");
    foreach ($lines as $l) {
        if (!$l['db_id']) continue;
        $dec->execute([$l['qty'], $l['db_id'], $l['qty']]);
        if ($dec->rowCount() === 0) {
            $pdo->rollBack();
            json_out(['success' => false, 'message' => "Sorry, {$l['name']} doesn't have enough stock left. Please lower the quantity."]);
        }
        $upd->execute([$l['db_id']]);
    }

    $pdo->prepare('INSERT INTO orders (order_number, user_id, email, first_name, last_name, phone, address, apartment, city,
                       postal_code, country, payment_method, promo_code, subtotal, discount, shipping, total, status)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, \'pending\')')
        ->execute([$orderNumber, $user['id'] ?? null, $form['email'], $form['firstName'], $form['lastName'], $form['phone'],
                   $form['address'], $form['apartment'], $form['city'], $form['postalCode'], $form['country'], $form['payment'],
                   $totals['promo']['code'] ?? null, $totals['subtotal'], $totals['discount'], $totals['shipping'], $totals['total']]);
    $orderId = (int)$pdo->lastInsertId();

    $item = $pdo->prepare('INSERT INTO order_items (order_id, product_id, catalog_id, product_name, product_sku, image, size, color, quantity, price, subtotal)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($lines as $l) {
        $item->execute([$orderId, $l['db_id'], $l['db_id'] ? null : $l['id'], $l['name'], $l['db_id'] ? null : $l['id'],
                        $l['imagePath'], $l['size'] ?: null, $l['variant'] ?: null, $l['qty'], $l['price'], $l['lineTotal']]);
    }

    $pdo->prepare('INSERT INTO customers (email, first_name, last_name, phone, total_orders, total_spent)
                   VALUES (?, ?, ?, ?, 1, ?)
                   ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name),
                       phone = VALUES(phone), total_orders = total_orders + 1, total_spent = total_spent + VALUES(total_spent)')
        ->execute([$form['email'], $form['firstName'], $form['lastName'], $form['phone'], $totals['total']]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Checkout failed: ' . $e->getMessage());
    json_out(['success' => false, 'message' => 'We could not place your order. Nothing was charged – please try again.'], 500);
}

// remember this order for the confirmation page (guests have no account)
$_SESSION['my_orders'] = array_slice(array_merge($_SESSION['my_orders'] ?? [], [$orderNumber]), -10);

/* ---------- confirmation email (failure must not break the order) ---------- */
$rows = '';
$embedded = [];
foreach ($lines as $i => $l) {
    $file = APP_ROOT . '/' . ltrim($l['imagePath'], '/');
    $img = '';
    if ($l['imagePath'] && is_file($file)) {
        $cid = 'item' . $i;
        $embedded[$cid] = $file;
        $img = "<img src='cid:$cid' alt='' width='64' height='64' style='object-fit:cover;border-radius:8px;border:1px solid #eee'>";
    }
    $meta = implode(' · ', array_filter([$l['variant'], $l['size'] ? 'Size ' . $l['size'] : '']));
    $rows .= "<tr>
        <td style='padding:10px 8px;border-bottom:1px solid #eee;width:72px'>$img</td>
        <td style='padding:10px 8px;border-bottom:1px solid #eee'><strong>" . e($l['name']) . "</strong><br><span style='color:#777;font-size:12px'>" . e($meta) . "</span></td>
        <td style='padding:10px 8px;border-bottom:1px solid #eee;text-align:center'>×{$l['qty']}</td>
        <td style='padding:10px 8px;border-bottom:1px solid #eee;text-align:right'>" . money($l['lineTotal']) . "</td></tr>";
}
$discountRow = $totals['discount'] > 0 ? "<div>Discount ({$totals['promo']['code']}): <b>−" . money($totals['discount']) . "</b></div>" : '';
$inner = "
  <p style='color:#444;line-height:1.7'>Hi <b>" . e($form['firstName']) . "</b>, thank you for your order! Your support means the world to us.</p>
  <p style='color:#444'><b>Order number:</b> " . e($orderNumber) . "</p>
  <table style='width:100%;border-collapse:collapse;font-size:14px'>$rows</table>
  <div style='text-align:right;margin-top:14px;color:#444;line-height:1.8'>
    <div>Subtotal: <b>" . money($totals['subtotal']) . "</b></div>$discountRow
    <div>Shipping: <b>" . ($totals['shipping'] > 0 ? money($totals['shipping']) : 'Free') . "</b></div>
    <div style='font-size:16px;color:#111'>Total: <b>" . money($totals['total']) . "</b></div>
  </div>
  <p style='color:#444;margin-top:20px'>Shipping to: " . e("{$form['firstName']} {$form['lastName']}, {$form['address']}, {$form['city']} {$form['postalCode']}, " . countries()[$form['country']]) . "</p>
  <p style='text-align:center;margin:26px 0'><a href='" . e(APP_URL . '/order_success.php?order=' . urlencode($orderNumber)) . "' style='background:#111;color:#fff;padding:12px 26px;border-radius:6px;text-decoration:none;font-weight:700'>View your order</a></p>";
$emailSent = send_mail($form['email'], "Your PaliRoots order $orderNumber 🌿", email_layout('Thank you for your order', $inner), $embedded);

json_out([
    'success'     => true,
    'orderNumber' => $orderNumber,
    'emailSent'   => $emailSent,
    'redirect'    => 'order_success.php?order=' . urlencode($orderNumber),
]);
