<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_once __DIR__ . '/includes/catalog.php';
$pageTitle = 'Clothing for the culture';
$activeNav = '';
$headerOverlay = true;
ob_start(); ?>
<style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: #f7f7f5;
            color: #111;
        }
        a { text-decoration: none; color: inherit; }

        /* NAVBAR WRAPPER */
        .nav-wrapper {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 999;
        }

        /* Base navbar (on hero) */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;

            height: 64px;
            padding: 0 60px;

            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.14em;

            color: #fff;

            /* Top of page */
            background: #000;
            border-bottom: 1px solid rgba(255,255,255,0.08);

            transition: background 0.35s ease, border-color 0.35s ease, color 0.35s ease;
        }

        /* While still in hero -> transparent */
        .navbar.scrolled{
            background: rgba(0,0,0,0);
            border-bottom-color: rgba(255,255,255,0.05);
        }

        /* ✅ After hero -> switch to light navbar + black text */
        .navbar.on-light{
            background: rgba(247,247,245,0.92);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            color: #111;
            backdrop-filter: blur(10px);
        }

        .nav-left, .nav-right {
            display: flex;
            gap: 28px;
            align-items: center;
        }

        .nav-center {
            font-weight: 700;
            letter-spacing: 0.28em;
        }

        .nav-link {
            position: relative;
            cursor: pointer;
        }

        .nav-link::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -4px;
            width: 0;
            height: 1px;
            background: #fff;
            transition: width 0.2s ease, background 0.35s ease;
        }

        .nav-link:hover::after { width: 100%; }

        /* underline becomes black in light mode */
        .navbar.on-light .nav-link::after{
            background:#111;
        }

        /* NAV ICONS (Wishlist + Cart) */
        .nav-icon-btn{
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 999px;

            border: 1px solid rgba(255,255,255,0.18);
            background: rgba(255,255,255,0.08);

            cursor: pointer;
            transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease;
        }
        .nav-icon-btn:hover{
            transform: translateY(-1px);
            background: rgba(255,255,255,0.12);
            border-color: rgba(255,255,255,0.28);
        }

        .nav-icon{
            width: 18px;
            height: 18px;
            display: inline-block;
            object-fit: contain;
            filter: invert(1); /* white icons on hero */
            transition: filter 0.35s ease;
        }

        /* ✅ light navbar icon styling */
        .navbar.on-light .nav-icon-btn{
            border: 1px solid rgba(0,0,0,0.12);
            background: rgba(0,0,0,0.04);
        }
        .navbar.on-light .nav-icon-btn:hover{
            background: rgba(0,0,0,0.07);
            border-color: rgba(0,0,0,0.18);
        }
        .navbar.on-light .nav-icon{
            filter: invert(0); /* black icons */
        }

        .nav-badge{
            position: absolute;
            top: -6px;
            right: -6px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #fff;
            color: #111;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(0,0,0,0.25);
            transition: background .35s ease, color .35s ease;
        }

        /* badge becomes dark on light navbar (looks cleaner) */
        .navbar.on-light .nav-badge{
            background:#111;
            color:#fff;
        }

        /* ========================= HERO ========================= */
        .hero {
            height: 100vh;
            min-height: 640px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: #fff;
            overflow: hidden;
        }

        .slideshow { position: absolute; inset: 0; z-index: 0; }

        .slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.5s ease-in-out;
        }
        .slide.active { opacity: 1; }
        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: contrast(1.05) brightness(0.92);
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                    radial-gradient(circle at 50% 30%, rgba(255,255,255,0.10), rgba(0,0,0,0.28) 55%),
                    linear-gradient(to bottom, rgba(0,0,0,0.22), rgba(0,0,0,0.62));
        }

        .hero-content.hero-bottom {
            position: absolute;
            left: 0; right: 0;
            bottom: 52px;
            z-index: 2;
            padding: 0 60px;
            max-width: 920px;
            text-align: left;
        }

        .hero-tag {
            font-size: 10px;
            letter-spacing: 0.26em;
            text-transform: uppercase;
            opacity: 0.80;
            margin-bottom: 10px;
        }

        .hero-subtitle {
            max-width: 720px;
            font-size: clamp(13px, 1.2vw, 16px);
            line-height: 1.6;
            color: rgba(255,255,255,0.85);
            margin-bottom: 18px;
        }

        .hero-actions {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        .hero-btn {
            border: none;
            background: #ffffff;
            color: #000;
            padding: 12px 32px;
            font-size: 12px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease, transform 0.15s ease, box-shadow 0.15s ease;
            border-radius: 999px;
        }

        .hero-btn:hover {
            background: #111;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.4);
        }

        .hero-btn-ghost{
            border: 1px solid rgba(255,255,255,0.28);
            background: rgba(0,0,0,0.30);
            color: #fff;
            padding: 12px 28px;
            font-size: 12px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            cursor: pointer;
            border-radius: 999px;
            transition: background 0.2s ease, transform 0.15s ease, border-color 0.2s ease;
        }
        .hero-btn-ghost:hover{
            transform: translateY(-1px);
            background: rgba(0,0,0,0.45);
            border-color: rgba(255,255,255,0.40);
        }

        /* MAIN CONTENT */
        .page-section {
            max-width: 1400px;
            margin: 0 auto;
            padding: 60px 60px 40px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.18em;
        }

        .section-subtitle {
            font-size: 13px;
            color: #666;
        }

        /* CATEGORY GRID */
        .category-wrapper {
            background: linear-gradient(180deg, #f7f7f5 0%, #f0f5f1 50%, #f7f7f5 100%);
            border-radius: 24px;
            padding: 26px 26px 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            grid-auto-rows: 280px;
            gap: 12px;
        }

        .category-tile {
            position: relative;
            overflow: hidden;
            cursor: pointer;
            border-radius: 18px;
            background: #000;
        }

        .category-tile img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }

        .category-tile::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.70), rgba(0,0,0,0.20));
            z-index: 1;
            transition: background 0.25s ease;
        }

        .category-tile:hover img { transform: scale(1.05); }

        .category-tile:hover::before {
            background: linear-gradient(to top, rgba(0,0,0,0.55), rgba(0,0,0,0.10));
        }

        .category-label {
            position: absolute;
            left: 18px;
            bottom: 18px;
            z-index: 2;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .category-label span {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            letter-spacing: 0.08em;
            font-weight: 400;
            opacity: 0.85;
        }

        /* BESTSELLERS SECTION */
        .bestsellers-section {
            max-width: 1400px;
            margin: 80px auto 0;
            padding: 0 60px;
        }

        .bestsellers-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .bestsellers-title {
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            font-weight: 700;
        }

        .view-all-link {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #111;
            border-bottom: 2px solid #111;
            padding-bottom: 2px;
            cursor: pointer;
            transition: opacity 0.2s ease;
        }

        .view-all-link:hover { opacity: 0.7; }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .product-card { cursor:pointer; }

        .product-image-wrapper {
            position: relative;
            overflow: hidden;
            background: #e8e8e8;
            border-radius: 12px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: 0.3s;
            aspect-ratio: auto;
        }

        .product-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            display: block;
            transition: 0.5s;
        }

        .product-card:hover .product-image-wrapper {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.16);
        }

        .product-card:hover .product-image { transform: scale(1.05); }

        .wishlist-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255,255,255,0.9);
            border: none;
            padding: 8px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            z-index: 10;
            transition: transform 0.2s ease;
        }

        .wishlist-btn:hover { transform: scale(1.1); }
        .wishlist-btn.active { color: red; }

        .product-info { padding: 0; }
        .product-name {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 4px;
            letter-spacing: 0.08em;
            margin-bottom: 6px;
            color: #111;
        }
        .product-price { font-size: 13px; color: #444; font-weight: 400; }

        /* FOOTER */
        .footer {
            border-top: 1px solid #e0e0e0;
            background: #f3f3f3;
            padding: 56px 60px 32px;
            margin-top: 40px;
        }

        .footer-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.1fr 1.1fr 1.1fr 1.1fr 1.6fr;
            gap: 36px;
            font-size: 13px;
        }

        .footer h4 {
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 11px;
            margin-bottom: 14px;
        }

        .footer ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .footer a {
            color: #111;
            font-size: 13px;
        }

        .footer a:hover { text-decoration: underline; }

        .newsletter-box {
            border: 1px solid #d0d0d0;
            padding: 10px 12px;
            margin-bottom: 10px;
            font-size: 12px;
            color: #666;
            background: #fff;
        }

        .signup-btn {
            border: none;
            background: #111;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 11px;
            padding: 10px 22px;
            cursor: pointer;
            margin-top: 6px;
        }

        .signup-note {
            margin-top: 8px;
            font-size: 11px;
            color: #777;
        }

        .footer-bottom {
            max-width: 1400px;
            margin: 24px auto 0;
            font-size: 11px;
            color: #777;
        }

        /* COUNTRY MODAL */
        .country-modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .country-modal.open { display: flex; }

        .country-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.55);
        }

        .country-dialog {
            position: relative;
            z-index: 1;
            width: 90%;
            max-width: 520px;
            background: #fff;
            padding: 32px 32px 28px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
        }

        .country-close {
            position: absolute;
            right: 18px;
            top: 14px;
            border: none;
            background: transparent;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
        }

        .country-title {
            font-size: 22px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .country-row {
            font-size: 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        .country-row span.icon { font-size: 16px; }

        .country-select {
            width: 100%;
            padding: 10px 12px;
            margin-top: 12px;
            border: 1px solid #ccc;
            font-size: 14px;
            background: #fff;
        }

        .country-confirm {
            margin-top: 22px;
            width: 100%;
            border: none;
            background: #000;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 13px;
            padding: 12px 0;
            cursor: pointer;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .navbar { padding: 0 26px; }
            .page-section { padding: 50px 26px 40px; }
            .category-grid { grid-auto-rows: 240px; }
            .bestsellers-section { padding: 0 26px; }
            .products-grid { grid-template-columns: repeat(2, 1fr); }
            .hero-content.hero-bottom{ padding: 0 26px; }
        }

        @media (max-width: 900px) {
            .navbar { padding: 0 18px; font-size: 11px; }
            .nav-left, .nav-right { gap: 16px; }
            .section-header { flex-direction: column; gap: 6px; }
            .category-wrapper { padding: 20px; border-radius: 20px; }
            .category-grid { grid-template-columns: 1fr; grid-auto-rows: 230px; }
            .footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
            .hero-content.hero-bottom{ bottom: 36px; padding: 0 18px; }
        }

        @media (max-width: 600px) {
            .navbar { justify-content: center; }
            .nav-left, .nav-right { display: none; }
            .page-section { padding: 40px 16px 30px; }
            .bestsellers-section { padding: 0 16px; margin-top: 60px; }
            .products-grid { grid-template-columns: 1fr; }
            .footer { padding: 40px 18px 26px; }
            .footer-inner { grid-template-columns: 1fr 1fr; }
            .hero-content.hero-bottom{ bottom: 28px; padding: 0 18px; }
        }
        a.category-tile{display:block;color:#fff;text-decoration:none}
        .bestsellers-section .pr-grid{padding:0;max-width:none}
    </style>
<?php $extraHead = ob_get_clean();
include __DIR__ . '/includes/header.php';
?>
<main id="main">
<!-- HERO SLIDESHOW -->
<section class="hero" id="hero">
    <div class="slideshow">
        <div class="slide active"><img src="webprojectphotos/hero-main.png" alt="PALIROOTS Collection"></div>
        <div class="slide"><img src="webprojectphotos/heros2.jpg" alt="PALIROOTS Style"></div>
        <div class="slide"><img src="webprojectphotos/kufieh.webp" alt="Kufiya Collection"></div>
    </div>

    <div class="hero-content hero-bottom">
        <div class="hero-tag">Clothing for the culture</div>
        <div class="hero-subtitle">
            Palestinian streetwear that carries stories. Each piece is made with intention,
            designed with pride, and rooted in resistance.
        </div>
        <div class="hero-actions">
            <button class="hero-btn" id="hero-shop-btn" type="button">Shop Now</button>
            <a class="hero-btn-ghost" href="collections.php">Explore</a>
        </div>
    </div>
</section>

<!-- MAIN CONTENT -->
<section class="page-section" id="shop-section">

    <header class="section-header">
        <h2 class="section-title">Shop by category</h2>
        <p class="section-subtitle">
            From new drops to classic kufiyas, build your fit around the pieces that speak to you.
        </p>
    </header>

    <section class="category-wrapper">
        <div class="category-grid">

            <a class="category-tile" href="products.php?collection=new">
                <img src="webprojectphotos/hero1.jpg" alt="New Arrivals">
                <div class="category-label">New Arrivals<span>Fresh drops, limited runs.</span></div>
            </a>

            <a class="category-tile" href="collections.php">
                <img src="webprojectphotos/backstory.webp" alt="Collections">
                <div class="category-label">Collections<span>Six collections, one story.</span></div>
            </a>

            <a class="category-tile" href="KufiyaCollection.php">
                <img src="webprojectphotos/kufieh.webp" alt="Kufiya">
                <div class="category-label">Kufiya<span>Wear your roots loud &amp; proud.</span></div>
            </a>

            <a class="category-tile" href="accessories.php">
                <img src="webprojectphotos/accessories.webp" alt="Accessories">
                <div class="category-label">Accessories<span>Small details, big stories.</span></div>
            </a>

        </div>
    </section>
</section>

<!-- BESTSELLERS SECTION -->
<section class="bestsellers-section">
    <div class="bestsellers-header">
        <h2 class="bestsellers-title">Bestsellers</h2>
        <a href="products.php" class="view-all-link">View All</a>
    </div>

    <?php
    $products = catalog_products();
    $cards = product_cards([$products['sea-tatreez-shirt'], $products['pali-flag-hoodie'], $products['nablus-kufiya'], $products['soccer-jersey']]);
    // one card per product here (the kufiya grid card is enough)
    $seen = []; $cards = array_values(array_filter($cards, function ($c) use (&$seen) { if (isset($seen[$c['id']])) return false; return $seen[$c['id']] = true; }));
    include __DIR__ . '/includes/product_grid.php';
    ?>
</section>
</main>

<?php ob_start(); ?>
<script>
    // Hero slideshow
    (function () {
        const slides = document.querySelectorAll('.slide');
        if (slides.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        let current = 0;
        setInterval(() => {
            slides[current].classList.remove('active');
            current = (current + 1) % slides.length;
            slides[current].classList.add('active');
        }, 5000);
    })();

    document.getElementById("hero-shop-btn").addEventListener("click", () => {
        document.getElementById('shop-section').scrollIntoView({ behavior: 'smooth' });
    });
</script>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php';
