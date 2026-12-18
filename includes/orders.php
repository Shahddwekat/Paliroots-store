<?php
/** Pricing, promo codes and order helpers shared by checkout and the admin. */
require_once __DIR__ . '/catalog.php';

const MAX_QTY_PER_LINE = 10;

function promo_codes(): array
{
    return [
        'WELCOME10' => ['type' => 'percent', 'value' => 10, 'label' => '10% off your order'],
        'SAVE15'    => ['type' => 'percent', 'value' => 15, 'label' => '15% off orders over ₪ 400', 'min' => 400],
        'FREESHIP'  => ['type' => 'shipping', 'value' => 0, 'label' => 'Free shipping'],
    ];
}

/**
 * Takes what the browser sent ({id, variant, size, qty}) and rebuilds every
 * line from the catalog / database. The browser's prices are ignored.
 *
 * @return array{lines: array, problems: string[]}
 */
function price_cart(array $rawLines): array
{
    $lines = [];
    $problems = [];

    foreach (array_slice($rawLines, 0, 50) as $raw) {
        if (!is_array($raw)) continue;
        $id      = (string)($raw['id'] ?? '');
        $variant = trim((string)($raw['variant'] ?? ''));
        $size    = trim((string)($raw['size'] ?? ''));
        $qty     = (int)($raw['qty'] ?? 1);
        $qty     = max(1, min(MAX_QTY_PER_LINE, $qty));

        $p = $id !== '' ? find_any_product($id) : null;
        if (!$p) {
            $problems[] = 'An item in your bag is no longer available and was removed.';
            continue;
        }

        $price = $p['price'];
        $image = $p['images'][0] ?? '';
        if ($p['variants']) {
            $v = find_variant($p, $variant);
            if (!$v) {
                $problems[] = "Please choose a colour for {$p['name']} again.";
                continue;
            }
            $price = $v['price'];
            $image = $v['images'][0] ?? $image;
        } else {
            $variant = '';
        }

        if ($p['sizes']) {
            if (!in_array($size, $p['sizes'], true)) {
                $problems[] = "Please choose a size for {$p['name']} again.";
                continue;
            }
        } else {
            $size = '';
        }

        if (!empty($p['sold_out'])) {
            $problems[] = "{$p['name']} just sold out and was removed from your bag.";
            continue;
        }
        if (isset($p['stock']) && $p['stock'] !== null && $qty > $p['stock']) {
            $problems[] = "Only {$p['stock']} of {$p['name']} left – we updated the quantity.";
            $qty = max(1, (int)$p['stock']);
        }

        $key = $p['id'] . '|' . $variant . '|' . $size;
        if (isset($lines[$key])) {           // same item twice: merge
            $lines[$key]['qty'] = min(MAX_QTY_PER_LINE, $lines[$key]['qty'] + $qty);
            $lines[$key]['lineTotal'] = $lines[$key]['qty'] * $lines[$key]['price'];
            continue;
        }

        $url = $p['url'] ?? page_url($p['page']);
        if ($variant !== '') $url .= (strpos($url, '?') === false ? '?' : '&') . 'variant=' . rawurlencode($variant);

        $lines[$key] = [
            'key'       => $key,
            'id'        => $p['id'],
            'db_id'     => $p['db_id'] ?? null,
            'variant'   => $variant,
            'size'      => $size,
            'name'      => $p['name'],
            'price'     => (float)$price,
            'qty'       => $qty,
            'lineTotal' => (float)$price * $qty,
            'image'     => asset_url($image),
            'imagePath' => $image,
            'url'       => $url,
        ];
    }

    return ['lines' => array_values($lines), 'problems' => array_values(array_unique($problems))];
}

/** Totals for priced lines + optional promo code. */
function cart_totals(array $lines, string $promo = ''): array
{
    $subtotal = 0.0;
    foreach ($lines as $l) $subtotal += $l['lineTotal'];

    $promo = strtoupper(trim($promo));
    $codes = promo_codes();
    $applied = null;
    $promoError = '';
    $discount = 0.0;
    $freeShip = $subtotal >= FREE_SHIPPING_THRESHOLD;

    if ($promo !== '') {
        $c = $codes[$promo] ?? null;
        if (!$c) {
            $promoError = "“{$promo}” isn't a valid code.";
        } elseif (isset($c['min']) && $subtotal < $c['min']) {
            $promoError = "{$promo} needs a subtotal of at least " . money($c['min']) . '.';
        } else {
            $applied = ['code' => $promo, 'label' => $c['label']];
            if ($c['type'] === 'percent') $discount = round($subtotal * $c['value'] / 100, 2);
            if ($c['type'] === 'shipping') $freeShip = true;
        }
    }

    $shipping = ($lines && !$freeShip) ? (float)SHIPPING_FEE : 0.0;
    return [
        'subtotal'   => round($subtotal, 2),
        'discount'   => $discount,
        'shipping'   => $shipping,
        'total'      => round(max(0, $subtotal - $discount) + $shipping, 2),
        'promo'      => $applied,
        'promoError' => $promoError,
        'freeShippingLeft' => max(0, FREE_SHIPPING_THRESHOLD - $subtotal),
    ];
}

function new_order_number(): string
{
    return 'PR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function countries(): array
{
    return [
        'PS' => 'Palestine', 'JO' => 'Jordan', 'LB' => 'Lebanon', 'EG' => 'Egypt',
        'US' => 'United States', 'GB' => 'United Kingdom', 'CA' => 'Canada', 'AU' => 'Australia',
        'DE' => 'Germany', 'AT' => 'Austria', 'CH' => 'Switzerland',
    ];
}

/** Can the current visitor see this order? */
function can_view_order(array $order): bool
{
    if (is_admin()) return true;
    if (in_array($order['order_number'], $_SESSION['my_orders'] ?? [], true)) return true;
    $u = current_user();
    return $u && ((int)($order['user_id'] ?? 0) === $u['id'] || strcasecmp($order['email'], $u['email']) === 0);
}
