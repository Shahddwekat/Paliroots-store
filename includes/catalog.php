<?php
/**
 * THE product catalog. Every static product page, collection grid, search,
 * wishlist and the checkout price check read from here – so a price or photo
 * is changed in ONE place only.
 *
 * Product fields:
 *   id          unique id used in the cart (never reuse one)
 *   name, price (number, NIS), collection, page (the .php file of the product)
 *   images      gallery photos (first = main photo)
 *   sizes       optional list; if present, a size must be chosen
 *   variants    optional colour/option list: label, images, optional price,
 *               legacy_id (old ?id= links), card_name/card_image/card_hover
 *   list_variants  show each variant as its own card in the collection grid
 *   card_image / card_hover  optional photos for the grid card
 *   tagline, badge
 */

require_once __DIR__ . '/bootstrap.php';

function catalog_collections(): array
{
    return [
        'kufiya' => [
            'title'       => 'Kufiya Collection',
            'page'        => 'KufiyaCollection.php',
            'description' => 'Wear your roots loud & proud. Each kufiya tells a story of resilience and heritage.',
            'cover'       => 'webprojectphotos/kufieh.webp',
        ],
        'sea' => [
            'title'       => 'The Sea Knows Our Names',
            'page'        => 'TheSeaKnowsOurName.php',
            'description' => 'Inspired by the fishermen of Gaza – nets, hooks and salt-washed knits that carry the coast with them.',
            'cover'       => 'pic/theseaknowsourname.jpg',
        ],
        'home-team' => [
            'title'       => 'Home Team Collection',
            'page'        => 'HomeTeam.php',
            'description' => 'Represent your roots with pride. Classic varsity-inspired pieces that celebrate home, heritage, and belonging.',
            'cover'       => 'pic/hometeam.jpg',
        ],
        'core' => [
            'title'       => 'Core Collection',
            'page'        => 'CoreCollection.php',
            'description' => 'Built around everyday staples – jackets, crewnecks, beanies and bottles that carry the culture quietly.',
            'cover'       => 'pic/corecollection.jpg',
        ],
        'pali-flag' => [
            'title'       => 'Pali Flag Collection',
            'page'        => 'paliflag.php',
            'description' => 'Wear your heritage with pride. Timeless pieces that celebrate Palestinian identity and resilience.',
            'cover'       => 'pic/paliflagcollection.jpg',
        ],
        'accessories' => [
            'title'       => 'Accessories',
            'page'        => 'accessories.php',
            'description' => 'Small details, big stories. Complete your look with pieces that carry meaning.',
            'cover'       => 'webprojectphotos/accessories.webp',
        ],
    ];
}

function catalog_products(): array
{
    static $products = null;
    if ($products !== null) return $products;

    $W = 'webprojectphotos/';
    $P = 'pic/';
    $adult = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

    $products = [
        /* ================= KUFIYA ================= */
        'nablus-kufiya' => [
            'name' => 'Nablus Classic Kufiya', 'price' => 128, 'collection' => 'kufiya', 'page' => 'KufiyaProduct.php',
            'tagline' => "Same kufiya your jiddo wore back in the day. Still made by the world's oldest kufiya factory in Palestine.",
            'list_variants' => true,
            'variants' => [
                ['label' => 'Black',   'legacy_id' => '1',  'images' => [$W . 'nabluskufiya.webp', $W . 'kufieh.webp'],
                 'card_name' => 'Nablus Classic Kufiya', 'card_image' => $W . 'كوفيه.webp', 'card_hover' => $W . 'kufieh.webp'],
                ['label' => 'Red',     'legacy_id' => '3',  'images' => [$W . 'Nabluskufieh.webp', $W . 'Nabluskufieh2.webp'],
                 'card_name' => 'Nablus Passion Red Kufiya'],
                ['label' => 'Alam',    'legacy_id' => '8',  'images' => [$W . 'Alam.webp', $W . 'Alam2.webp'],
                 'card_name' => 'Nablus Alam Kufiya', 'card_image' => $W . 'كوفيةاخضر.webp', 'card_hover' => $W . 'كوفيةاخضر2.webp'],
                ['label' => 'Emerald', 'legacy_id' => '11', 'images' => [$W . 'emerald.webp', $W . 'emerald2.jpg'],
                 'card_name' => 'Nablus Kufiya Emerald'],
                ['label' => 'Navy',    'legacy_id' => '13', 'images' => [$W . 'navy3.webp', $W . 'navy2.jpg'],
                 'card_name' => 'Nablus Kufiya Navy'],
            ],
        ],
        'kufiya-bandana' => [
            'name' => 'Kufiya Bandana', 'price' => 82, 'collection' => 'kufiya', 'page' => 'KufiyaBandanaProduct.php',
            'tagline' => 'Small scarf. Big statement.',
            'list_variants' => true,
            'variants' => [
                ['label' => 'Midnight', 'legacy_id' => '2',  'images' => [$W . 'bandanaBlack.webp', $W . 'bandanaBlack2.webp'], 'card_name' => 'Midnight Kufiya Bandana'],
                ['label' => 'White',    'legacy_id' => '6',  'images' => [$W . 'kufiya-bandana.webp', $W . 'kufiya-bandana2.webp'], 'card_name' => 'Kufiya Bandana'],
                ['label' => 'Olive',    'legacy_id' => '9',  'images' => [$W . 'olive-kufiya-bandana-kufiya-paliroots-8708563.webp', $W . 'olive-kufiya-bandana-kufiya-paliroots-1431542.webp'], 'card_name' => 'Olive Kufiya Bandana'],
                ['label' => 'Pink',     'legacy_id' => '10', 'images' => [$W . 'kufiyabandanaRed.webp', $W . 'kufiyabandanaRed2.webp'], 'card_name' => 'Kufiya Bandana Pink'],
                // the 3-pack used to be sold for the single-bandana price (82) on this page – fixed
                ['label' => '3-Pack',   'legacy_id' => '7',  'price' => 259, 'images' => [$W . 'kufiya-bandana-3-pack-kufiya.webp', $W . 'kufiya-bandana-3-pack-kufiya2.webp'], 'card_name' => 'Kufiya Bandana (3-Pack)'],
            ],
        ],
        'kufiya-tie' => [
            'name' => 'Original Kufiya Tie', 'price' => 115, 'collection' => 'kufiya', 'page' => 'KufiyaTieProduct.php',
            'tagline' => 'Dress code said cultured corporate.',
            'images' => [$W . 'kufiyatie.webp', $W . 'kufiyatie2.webp'],
        ],
        'kufiya-lanyard' => [
            'name' => 'Kufiya Lanyard', 'price' => 128, 'collection' => 'kufiya', 'page' => 'KufiyaLanyardProduct.php',
            'tagline' => 'You lose your keys less when they carry meaning.',
            'images' => [$W . 'kufiya-lanyard.webp', $W . 'kufiya-lanyard2.webp'],
        ],
        'kufiya-wrist-lanyard' => [
            'name' => 'Kufiya Wrist Lanyard', 'price' => 128, 'collection' => 'kufiya', 'page' => 'KufiyaWristLanyardProduct.php',
            'tagline' => 'A wrist lanyard that carries heritage wherever you go.',
            'images' => [$W . 'lanyard.webp', $W . 'lanyard2.webp'],
        ],

        /* ================= THE SEA KNOWS OUR NAMES ================= */
        'soccer-jersey' => [
            'name' => 'Filistin Vintage Soccer Jersey', 'price' => 395, 'collection' => 'sea', 'page' => 'SoccerJersey.php',
            'tagline' => 'Wore this and somehow got picked first.',
            'sizes' => ['S', 'M', 'L', 'XL'],
            'card_image' => $P . 'fishermen-vintage-soccer-jersey-navy-.webp',
            'card_hover' => $P . 'fishermen-vintage-soccer-2.webp',
            'variants' => [
                ['label' => 'Navy',  'images' => [$W . 'SoccerNevy.webp', $W . 'SoccerNevy2.webp']],
                ['label' => 'Black', 'images' => [$W . 'bestsell3.webp', $W . 'bestsell4.webp']],
                ['label' => 'Bone',  'images' => [$W . 'SoccerBone.webp', $W . 'SoccerBone2.webp']],
            ],
        ],
        'lost-fisherman-tee' => [
            'name' => 'Lost Fisherman Tee Bone', 'price' => 229, 'collection' => 'sea', 'page' => 'Sea-LostFisherMan.php',
            'tagline' => 'Classic comfort for the modern fisherman.',
            'sizes' => ['XS', 'S', 'M', 'L'],
            'images' => [$P . 'lost-fisherman-tee-bone-t.webp', $P . 'lost-fisherman-tee-2.webp'],
        ],
        'fishnet-rugby-navy' => [
            'name' => 'Fishnet Rugby Sweatshirt Navy', 'price' => 395, 'collection' => 'sea', 'page' => 'Sea-FishnetRugbyNavy.php',
            'tagline' => 'Rugged style for the bold and brave.',
            'sizes' => ['S', 'M', 'L', 'XL'],
            'images' => [$P . 'fishnet-rugby-sweatshirt-navy-shirts.webp', $P . 'fishnet-rugby-2.webp'],
        ],
        'fishnet-silk-bandana' => [
            'name' => 'Fishnet Silk Bandana Navy', 'price' => 129, 'collection' => 'sea', 'page' => 'Sea-FishNetBandana.php',
            'tagline' => 'Stylish silk bandana for any occasion.',
            'images' => [$P . 'fishnet-silk-bandana-.webp', $P . 'fishnet-silk-bandana-2.webp'],
        ],
        'sea-tatreez-shirt' => [
            'name' => 'Sea Tatreez Shirt Bone', 'price' => 395, 'collection' => 'sea', 'page' => 'Sea-TatreezShirtBone.php',
            'tagline' => 'A sea-breeze classic with tatreez soul. Built for everyday wear.',
            'sizes' => ['S', 'M', 'L', 'XL'],
            'images' => [$W . 'SeaTatrez.webp', $W . 'Seatatrez2.webp'],
        ],
        'fishhook-cap' => [
            'name' => 'Fishhook Cap Bone', 'price' => 161, 'collection' => 'sea', 'page' => 'Sea-FishhookCapBone.php',
            'tagline' => 'A laid-back cap inspired by the sea. Everyday essential with coastal soul.',
            'images' => [$W . 'Seacap.webp', $W . 'Seacap2.webp'],
        ],
        'salt-washed-zip-knit' => [
            'name' => 'Salt Washed Zip Knit Navy', 'price' => 488, 'collection' => 'sea', 'page' => 'Sea-SaltWashedZipKnitNavy.php',
            'tagline' => 'Salt-washed finish with a structured zip knit feel – made for layering.',
            'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
            'images' => [$W . 'Seanavy.webp', $W . 'Seanavy2.jpg'],
        ],
        'fishermen-vest' => [
            'name' => 'Fishermen Vest Dark Blue', 'price' => 488, 'collection' => 'sea', 'page' => 'Sea-FishermenVestDarkBlue.php',
            'tagline' => 'A limited drop vest – built for coastal days and cold nights.',
            'badge' => 'Limited Drop',
            'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
            'images' => [$W . 'Fishmanvest.jpg', $W . 'Fishmanvest2.jpg'],
        ],

        /* ================= HOME TEAM ================= */
        'land-of-olives-hoodie' => [
            'name' => 'Land of Olives Hoodie Charcoal', 'price' => 395, 'collection' => 'home-team', 'page' => 'Home-LandOfOlive.php',
            'tagline' => 'Olive oil stronger than your bloodline.',
            'sizes' => $adult,
            'images' => [$P . 'land-of-olives-hoodie-charcoal-hoodies-.jpg', $P . 'land-of-olives-hoodie-charcoal-2.jpg'],
        ],
        'palestine-varsity-knit' => [
            'name' => 'Palestine Varsity Knit Navy', 'price' => 461, 'collection' => 'home-team', 'page' => 'Home-PalestineVaristyNitNevy.php',
            'tagline' => 'Keep the spirit alive, stitch by stitch.', 'badge' => 'New',
            'sizes' => $adult,
            'images' => [$P . 'palestine-varsity-knit-navy-knitwear.jpg', $P . 'palestine-varsity-knit-navy-2.jpg'],
        ],
        'land-of-olives-tee' => [
            'name' => 'Land of Olives Tee Black', 'price' => 229, 'collection' => 'home-team', 'page' => 'Home-LandofOlives.php',
            'tagline' => 'Olive oil stronger than your bloodline.', 'badge' => 'New',
            'sizes' => $adult,
            'images' => [$P . 'land-of-olives-tee-black-t-shirts.jpg', $P . 'land-of-olives-tee-black-t-shirts-2.jpg'],
        ],
        'palestine-varsity-hoodie' => [
            'name' => 'Palestine Varsity Hoodie Black', 'price' => 395, 'collection' => 'home-team', 'page' => 'Home-PalestineVarsity.php',
            'tagline' => 'Keep the spirit alive, stitch by stitch.', 'badge' => 'New',
            'sizes' => $adult,
            'images' => [$P . 'palestine-varsity-hoodie-black-hoodies-.jpg', $P . 'palestine-varsity-hoodie-black-2.jpg'],
        ],

        /* ================= CORE ================= */
        'core-windbreaker' => [
            'name' => 'Core Windbreaker Jacket', 'price' => 499, 'collection' => 'core', 'page' => 'Core-WindBreaker.php',
            'tagline' => 'Stay warm and stylish with this versatile windbreaker.',
            'sizes' => $adult,
            'images' => [$P . 'core-windbreaker-jacket.webp', $P . 'core-windbreaker-jacket-2.webp'],
        ],
        'core-crewneck-stone' => [
            'name' => 'Core Crewneck Stone', 'price' => 395, 'collection' => 'core', 'page' => 'Core-Crewneck Stone.php',
            'tagline' => 'Classic crewneck for everyday comfort.',
            'sizes' => ['XS', 'S', 'M', 'L'],
            'images' => [$P . 'core-crewneck-stone-.webp', $P . 'core-crewneck-stone-2.webp'],
        ],
        'core-knit-beanie' => [
            'name' => 'Core Knit Beanie Stone', 'price' => 129, 'collection' => 'core', 'page' => 'Core-Knit Beanie Stone.php',
            'tagline' => 'Keep warm and stylish with this knitted beanie.',
            'images' => [$P . 'core-knit-beanie-stone-1.webp', $P . 'core-knit-beanie-2.webp'],
        ],
        'water-bottle-ruby' => [
            'name' => 'Stainless Steel Water Bottle Ruby', 'price' => 99, 'collection' => 'core', 'page' => 'Core-Stainless Steel Water Bottle Ruby.php',
            'tagline' => 'Stay hydrated in style with our ruby steel bottle.',
            'images' => [$P . 'stainless-steel-water-bottle.webp', $P . 'stainless-steel-water-bottle-2.webp'],
        ],

        /* ================= PALI FLAG ================= */
        'kids-pali-flag-hoodie' => [
            'name' => 'Kids Pali Flag Hoodie', 'price' => 199, 'collection' => 'pali-flag', 'page' => 'Kids Pali Flag Hoodie.php',
            'tagline' => 'The iconic Pali flag hoodie, sized for the next generation.',
            'sizes' => ['2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y'],
            'images' => [$P . 'kids-pali-flag-hoodie-kids-.webp', $P . 'kids-pali-flag-hoodie-kids-2.webp'],
        ],
        'pali-flag-signet-ring' => [
            'name' => 'Pali Flag Signet Ring Silver', 'price' => 129, 'collection' => 'pali-flag', 'page' => 'Pali Flag Signet Ring Silver.php',
            'tagline' => 'Stylish silver ring with the Palestinian flag motif.',
            'sizes' => ['6', '7', '8'],
            'images' => [$P . 'pali-flag-signet-ring-.webp', $P . 'pali-flag-signet-ring-2.webp'],
        ],
        'pali-flag-hoodie' => [
            'name' => 'Pali Flag Hoodie', 'price' => 249, 'collection' => 'pali-flag', 'page' => 'Pali Flag Hoodie.php',
            'tagline' => 'Cozy hoodie with the iconic Pali flag design.',
            'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
            'images' => [$P . 'pali-flag-hoodie-hoodies-.webp', $P . 'pali-flag-hoodie-hoodies-2.webp'],
        ],
        'pali-flag-stone-bracelet' => [
            'name' => 'Pali Flag Stone Bracelet', 'price' => 89, 'collection' => 'pali-flag', 'page' => 'Pali Flag Stone Bracelet.php',
            'tagline' => 'Elegant stone bracelet featuring the Palestinian flag motif.',
            'images' => [$P . 'pali-flag-stone-bracelet-.webp', $P . 'pali-flag-stone-bracelet-2.webp'],
        ],

        /* ================= ACCESSORIES ================= */
        'fishnet-bag' => [
            'name' => 'Fishnet Bag Black', 'price' => 226, 'collection' => 'accessories', 'page' => 'accessories- Fishnet Bag Black.php',
            'tagline' => 'Carry your essentials with style. Made with durable fishnet material perfect for everyday use.',
            'images' => [$W . 'accorie1.webp', $W . 'accorie2.webp'],
        ],
        'fishermen-necklace' => [
            'name' => 'Fishermen Necklace Antique Silver', 'price' => 422, 'collection' => 'accessories', 'page' => 'accessories-fishermen Necklace Antique Silver.php',
            'tagline' => 'Handcrafted antique silver necklace inspired by Gaza fishermen. A timeless piece celebrating resilience.',
            'images' => [$W . 'Breclete1.webp', $W . 'Breclete2.webp'],
        ],
        'daily-decks-socks' => [
            'name' => 'Daily Decks Socks 2x Pack', 'price' => 115, 'collection' => 'accessories', 'page' => 'accessories-Daily Decks Socks.php',
            'tagline' => 'Comfortable daily essentials. Two pairs of premium socks with Palestinian-inspired patterns.',
            'images' => [$W . 'Sokes1.webp', $W . 'Sokes2.webp'],
        ],
        'obsidian-map-necklace' => [
            'name' => 'Obsidian Stone Map of Palestine Necklace Gold', 'price' => 226, 'collection' => 'accessories', 'page' => 'accessories-Obsidian Stone Map.php',
            'tagline' => 'Elegant obsidian stone pendant featuring the Map of Palestine in gold. A statement piece that embodies strength and heritage.',
            'images' => [$W . 'nickless.webp', $W . 'nickless2.webp'],
        ],
        'map-white-pin' => [
            'name' => 'Map of Palestine White Pin', 'price' => 40, 'collection' => 'accessories', 'page' => 'accessorier-Map of Palestine White Pin.php',
            'tagline' => 'Wear your roots with pride. A subtle yet powerful statement piece featuring the map of Palestine.',
            'images' => [$W . 'whitepin1.webp', $W . 'whitepin2.webp'],
        ],
        'palestine-coin-necklace' => [
            'name' => 'Palestine Coin Antique Silver Necklace', 'price' => 161, 'collection' => 'accessories', 'page' => 'accessories-Palestine Coin.php',
            'tagline' => 'A timeless piece honoring Palestinian heritage. Handcrafted antique silver coin necklace that tells our story.',
            'images' => [$W . 'Necklace.webp', $W . 'Necklace2.webp'],
        ],
        'ray-of-palestine-necklace' => [
            'name' => 'Ray of Palestine Necklace Silver', 'price' => 161, 'collection' => 'accessories', 'page' => 'accessories-Ray of Palestine.php',
            'tagline' => 'Light shines from Palestine. A radiant silver necklace celebrating the eternal spirit of our homeland.',
            'images' => [$W . 'Mapnick1.webp', $W . 'Mapnick2.webp'],
        ],
        'hudu-bracelet' => [
            'name' => "Hudu' Bracelet", 'price' => 82, 'collection' => 'accessories', 'page' => 'accessories-Hudu Bracelet.php',
            'tagline' => 'Tranquility and peace on your wrist. A simple yet meaningful bracelet celebrating Palestinian serenity.',
            'images' => [$W . 'ourstory3.webp', $W . 'ourstory5.webp'],
        ],
        'asba-silk-bandana' => [
            'name' => 'Asba Silk Bandana Classic', 'price' => 193, 'collection' => 'accessories', 'page' => 'accessories-AsbaSilk.php',
            'tagline' => 'Passed down, worn forward.',
            'images' => [$W . 'Asba.webp', $W . 'ourstory4.webp'],
        ],
    ];

    // Fill in defaults so templates never have to guess.
    foreach ($products as $id => &$p) {
        $p['id']       = $id;
        $p['sizes']    = $p['sizes'] ?? [];
        $p['variants'] = $p['variants'] ?? [];
        $p['tagline']  = $p['tagline'] ?? '';
        $p['badge']    = $p['badge'] ?? '';
        if (empty($p['images'])) {
            $p['images'] = $p['variants'][0]['images'] ?? [];
        }
        foreach ($p['variants'] as &$v) {
            $v['price'] = $v['price'] ?? $p['price'];
        }
        unset($v);
    }
    unset($p);

    return $products;
}

function find_product(string $id): ?array
{
    return catalog_products()[$id] ?? null;
}

function find_variant(array $product, ?string $label): ?array
{
    foreach ($product['variants'] as $v) {
        if ($v['label'] === $label) return $v;
    }
    return null;
}

function products_in_collection(string $collection): array
{
    return array_values(array_filter(catalog_products(), fn($p) => $p['collection'] === $collection));
}

/**
 * Cards for a grid. Products with list_variants become one card per variant
 * (e.g. each kufiya colour), everything else is one card.
 */
function product_cards(array $products): array
{
    $cards = [];
    foreach ($products as $p) {
        if (!empty($p['list_variants'])) {
            foreach ($p['variants'] as $v) {
                $img = $v['card_image'] ?? $v['images'][0];
                $cards[] = [
                    'key'      => $p['id'] . '|' . $v['label'],
                    'id'       => $p['id'],
                    'variant'  => $v['label'],
                    'name'     => $v['card_name'] ?? ($p['name'] . ' – ' . $v['label']),
                    'price'    => $v['price'],
                    'image'    => $img,
                    'hover'    => $v['card_hover'] ?? ($v['images'][1] ?? $img),
                    'url'      => page_url($p['page'], ['variant' => $v['label']]),
                    'badge'    => $p['badge'],
                    'options'  => '',
                    'quickAdd' => empty($p['sizes']),
                ];
            }
            continue;
        }
        $img = $p['card_image'] ?? $p['images'][0] ?? '';
        $options = [];
        if ($p['variants']) $options[] = count($p['variants']) . ' colours';
        if ($p['sizes'])    $options[] = count($p['sizes']) . ' sizes';
        $cards[] = [
            'key'      => $p['id'],
            'id'       => $p['id'],
            'variant'  => $p['variants'][0]['label'] ?? '',
            'name'     => $p['name'],
            'price'    => $p['price'],
            'image'    => $img,
            'hover'    => $p['card_hover'] ?? ($p['images'][1] ?? $img),
            'url'      => $p['url'] ?? page_url($p['page']),
            'badge'    => $p['badge'],
            'options'  => implode(' · ', $options),
            'quickAdd' => empty($p['sizes']) && empty($p['variants']) && empty($p['sold_out']),
            'soldOut'  => !empty($p['sold_out']),
        ];
    }
    return $cards;
}

/* ---------- Products added by the admin (database) ---------- */

function db_product_to_catalog(array $row): array
{
    $images = [];
    if (!empty($row['images'])) {
        $arr = json_decode((string)$row['images'], true);
        if (is_array($arr)) $images = array_values(array_filter(array_map('trim', $arr)));
    }
    if (!$images && !empty($row['image'])) $images = [trim((string)$row['image'])];
    if (!$images) $images = ['webprojectphotos/placeholder.webp'];

    $sizes = [];
    if (!empty($row['sizes'])) {
        $arr = json_decode((string)$row['sizes'], true);
        if (is_array($arr)) $sizes = array_values(array_filter($arr, fn($s) => $s !== 'One Size' && trim((string)$s) !== ''));
    }

    $stock = isset($row['stock']) ? (int)$row['stock'] : null;
    return [
        'id'         => 'db-' . (int)$row['id'],
        'db_id'      => (int)$row['id'],
        'name'       => (string)$row['name'],
        'price'      => (float)$row['price'],
        'collection' => 'new',
        'page'       => 'product.php',
        'url'        => 'product.php?id=' . (int)$row['id'],
        'images'     => $images,
        'sizes'      => $sizes,
        'variants'   => [],
        'tagline'    => trim((string)($row['description'] ?? '')),
        'badge'      => ($row['status'] ?? '') === 'low_stock' ? 'Almost gone' : '',
        'stock'      => $stock,
        'sold_out'   => ($row['status'] ?? '') === 'sold_out' || ($stock !== null && $stock <= 0),
    ];
}

function db_products(): array
{
    $pdo = db_or_null();
    if (!$pdo) return [];
    try {
        $rows = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
    return array_map('db_product_to_catalog', $rows);
}

function find_db_product(int $id): ?array
{
    $pdo = db_or_null();
    if (!$pdo) return null;
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ? db_product_to_catalog($row) : null;
}

/** Look up any cart id: catalog id ("nablus-kufiya") or admin product ("db-12"). */
function find_any_product(string $id): ?array
{
    if (preg_match('/^db-(\d+)$/', $id, $m)) {
        return find_db_product((int)$m[1]);
    }
    return find_product($id);
}
