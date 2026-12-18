<?php
require_once __DIR__ . '/includes/catalog.php';

$pageTitle = 'Our Story';
$activeNav = 'story';
ob_start(); ?>
<link href="https://fonts.googleapis.com/css2?family=Allura&display=swap" rel="stylesheet">
<style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }

        body{
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: #f7f7f5;
            color: #111;
        }

        a{ text-decoration: none; color: inherit; }

        /* ========================= NAVBAR (UNIFIED) ========================= */
        .nav-wrapper{
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 999;
        }

        .navbar{
            display: flex;
            justify-content: space-between;
            align-items: center;

            height: 64px;
            padding: 0 60px;

            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.14em;

            transition: background 0.35s ease, border-color 0.35s ease, color 0.35s ease;
        }

        /* This page has no hero -> keep it light */
        .navbar.on-light{
            background: rgba(247,247,245,0.92);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            color: #111;
            backdrop-filter: blur(10px);
        }

        .nav-left, .nav-right{
            display: flex;
            gap: 28px;
            align-items: center;
        }

        .nav-center{
            font-weight: 700;
            letter-spacing: 0.28em;
        }

        .nav-link{
            position: relative;
            cursor: pointer;
        }

        .nav-link::after{
            content: "";
            position: absolute;
            left: 0;
            bottom: -4px;
            width: 0;
            height: 1px;
            background: #111;
            transition: width 0.2s ease;
        }

        .nav-link:hover::after{ width: 100%; }

        /* NAV ICONS */
        .nav-icon-btn{
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 999px;

            border: 1px solid rgba(0,0,0,0.12);
            background: rgba(0,0,0,0.04);

            cursor: pointer;
            transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease;
        }
        .nav-icon-btn:hover{
            transform: translateY(-1px);
            background: rgba(0,0,0,0.07);
            border-color: rgba(0,0,0,0.18);
        }

        .nav-icon{
            width: 18px;
            height: 18px;
            display: inline-block;
            object-fit: contain;
            filter: invert(0);
        }

        .nav-badge{
            position: absolute;
            top: -6px;
            right: -6px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #111;
            color: #fff;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(0,0,0,0.18);
        }

        /* ========================= PAGE LAYOUT ========================= */
        .page{
            max-width: 1200px;
            margin: 0 auto;
            padding: 120px 60px 80px;
        }

        .new-here-section{
            margin-bottom: 80px;
            padding: 60px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .new-here-title{
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 16px;
            text-transform: uppercase;
        }

        .new-here-description{
            font-size: 16px;
            line-height: 1.8;
            color: #333;
            max-width: 800px;
            margin-bottom: 50px;
        }

        .products-grid{
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .product-card{ cursor: pointer; }

        .product-image-wrapper{
            position: relative;
            overflow: hidden;
            background: #e8e8e8;
            border-radius: 12px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: 0.3s;
        }

        .product-image{
            width: 100%;
            height: 400px;
            object-fit: cover;
            display: block;
            transition: 0.5s;
        }

        .product-card:hover .product-image-wrapper{
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.16);
        }

        .product-card:hover .product-image{ transform: scale(1.05); }

        .sale-badge{
            position: absolute;
            top: 15px;
            left: 15px;
            background: #111;
            color: #fff;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .product-name{
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 4px;
        }

        .product-price{ font-size: 13px; color: #444; }

        /* INTRO SECTION */
        .intro-label{
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.18em;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .intro-title{
            font-size: 42px;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin: 0 0 24px 0;
            line-height: 1.2;
        }

        .intro-section{
            display: flex;
            gap: 60px;
            align-items: flex-start;
            margin-bottom: 50px;
        }

        .intro-text{ flex: 1; }

        .intro-text p{
            font-size: 16px;
            line-height: 1.8;
            margin: 0 0 16px 0;
            color: #333;
        }

        .intro-photo{ flex: 1; }

        .intro-photo img{
            width: 100%;
            height: 600px;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            object-fit: cover;
        }

        /* SIGNATURE */
        .signature{
            font-family: 'Allura', cursive;
            font-size: 72px;
            text-align: left;
            margin: 30px 0 40px 0;
            color: #111;
        }

        /* QUOTE CARD */
        .quote-card{
            margin-top: 50px;
            background: linear-gradient(135deg, #f0f5f1 0%, #e8f3eb 100%);
            border-radius: 20px;
            padding: 32px 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            border-left: 5px solid #007a3d;
            max-width: 900px;
        }

        .quote-card-strong{
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 10px;
            letter-spacing: 0.02em;
        }

        .quote-card-text{
            font-size: 15px;
            color: #444;
            line-height: 1.7;
        }

        /* STORY CARDS */
        .story-card{
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 60px;
            background: linear-gradient(180deg, #f7f7f5 0%, #f0f5f1 50%, #f7f7f5 100%);
            border-radius: 24px;
            padding: 50px 50px;
            margin-top: 70px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
        }

        .story-text{ flex: 1; }

        .story-text h3{
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 16px 0;
            letter-spacing: 0.01em;
            line-height: 1.3;
        }

        .story-text p{
            font-size: 15px;
            line-height: 1.8;
            margin: 0;
            color: #444;
        }

        .story-photo{
            flex: 1;
            display: flex;
            justify-content: center;
        }

        .story-photo img{
            width: 100%;
            max-width: 420px;
            height: auto;
            border-radius: 18px;
            object-fit: cover;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        /* COUNTRY MODAL */
        .country-modal-backdrop{
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .country-modal{
            background: #fff;
            width: 480px;
            max-width: 90%;
            border-radius: 8px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.35);
            position: relative;
            padding: 28px 32px 26px;
        }

        .country-modal-close{
            position: absolute;
            top: 14px;
            right: 18px;
            font-size: 22px;
            cursor: pointer;
        }

        .country-modal-title{
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 18px;
            letter-spacing: 0.04em;
        }

        .country-modal-row{
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            margin-bottom: 8px;
            color: #333;
        }

        .country-modal-row-icon{
            width: 18px;
            text-align: center;
        }

        .country-modal-select{
            width: 100%;
            margin-top: 18px;
            margin-bottom: 12px;
        }

        .country-modal-select label{
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            margin-bottom: 4px;
            color: #444;
        }

        .country-modal-select select{
            width: 100%;
            padding: 9px 10px;
            border-radius: 4px;
            border: 1px solid #cfcfcf;
            font-size: 13px;
        }

        .country-modal-confirm{
            display: block;
            width: 100%;
            margin-top: 16px;
            padding: 11px 0;
            border: none;
            background: #000;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 12px;
            cursor: pointer;
        }

        /* FOOTER */
        .footer{
            border-top: 1px solid #e0e0e0;
            background: #f3f3f3;
            padding: 56px 60px 32px;
            margin-top: 80px;
        }

        .footer-inner{
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.1fr 1.1fr 1.1fr 1.1fr 1.6fr;
            gap: 36px;
            font-size: 13px;
        }

        .footer h4{
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 11px;
            margin-bottom: 14px;
        }

        .footer ul{
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .footer a{ color: #111; font-size: 13px; }
        .footer a:hover{ text-decoration: underline; }

        .newsletter-box{
            border: 1px solid #d0d0d0;
            padding: 10px 12px;
            margin-bottom: 10px;
            font-size: 12px;
            color: #666;
            background: #fff;
        }

        .signup-btn{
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

        .signup-note{
            margin-top: 8px;
            font-size: 11px;
            color: #777;
        }

        .footer-bottom{
            max-width: 1400px;
            margin: 24px auto 0;
            font-size: 11px;
            color: #777;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px){
            .navbar{ padding: 0 26px; }
            .page{ padding: 100px 26px 60px; }
            .products-grid{ grid-template-columns: repeat(2, 1fr); gap: 20px; }
            .story-card{ gap: 40px; padding: 40px; }
        }

        @media (max-width: 900px){
            .navbar{ padding: 0 18px; font-size: 11px; }
            .nav-left, .nav-right{ gap: 16px; }
            .new-here-title{ font-size: 26px; }
            .intro-title{ font-size: 32px; }
            .intro-section{ flex-direction: column; gap: 30px; }
            .story-card{ flex-direction: column; gap: 30px; padding: 35px 30px; }
            .story-photo img{ max-width: 100%; }
            .footer-inner{ grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
        }

        @media (max-width: 600px){
            .navbar{ justify-content: center; }
            .nav-left, .nav-right{ display: none; }
            .page{ padding: 80px 16px 40px; }
            .new-here-title{ font-size: 22px; }
            .products-grid{ grid-template-columns: 1fr; gap: 20px; }
            .intro-title{ font-size: 28px; }
            .intro-text p{ font-size: 15px; }
            .quote-card{ padding: 24px 26px; }
            .story-card{ padding: 28px 22px; }
            .story-text h3{ font-size: 20px; }
            .footer{ padding: 40px 18px 26px; }
            .footer-inner{ grid-template-columns: 1fr 1fr; }
        }
        .new-here-section .pr-grid{padding:0}
    </style>
<?php $extraHead = ob_get_clean();
include __DIR__ . '/includes/header.php';
?>
<main id="main">
<!-- PAGE CONTENT -->
<div class="page">

    <div class="intro-label">Our Story</div>
    <h1 class="intro-title">Built From Scratch. Rooted in Palestine.</h1>

    <div class="intro-section">
        <div class="intro-text">
            <p>We built this from scratch. No investors. No shortcuts. Just two siblings, a vision, and a warehouse floor. We packed the first orders by hand. Slept next to the inventory. Now it's global. But it wasn't always. This is for the ones who've been watching.</p>
            <p>We were born in Jerusalem and raised in the States. Always finding new ways to feel close to home. For us, that connection came through food, through dance, through family stories passed down in pieces.</p>
            <p>PaliRoots began as a way to bring that feeling home, a bridge between here and there. Design and storytelling as a form of resistance and celebration. Because being Palestinian means carrying stories that were buried.</p>
            <p>Ours is to bring them back to life. Every stitch has a story. Every piece has roots.</p>

            <div class="signature">Aminah & Hussein</div>
        </div>

        <div class="intro-photo">
            <img src="webprojectphotos/ourstory.jpg" alt="PaliRoots Story">
        </div>
    </div>

    <div class="new-here-section">
        <h2 class="new-here-title">If you're new here, start here.</h2>
        <p class="new-here-description">
            These are the essentials, the pieces that built PaliRoots. The ones Aminah and Hussein wear the most.
            Each one carries a story, a symbol, a reason to look twice.
        </p>

        <?php
        $products = catalog_products();
        $cards = product_cards([$products['nablus-kufiya'], $products['soccer-jersey'], $products['hudu-bracelet'], $products['asba-silk-bandana']]);
        $seen = []; $cards = array_values(array_filter($cards, function ($c) use (&$seen) { if (isset($seen[$c['id']])) return false; return $seen[$c['id']] = true; }));
        include __DIR__ . '/includes/product_grid.php';
        ?>
    </div>

    <div class="quote-card">
        <div class="quote-card-strong">Every stitch has a story. Every piece has roots.</div>
        <div class="quote-card-text">
            Our work is a love letter to the homeland, to the diaspora,
            and to anyone who still believes in building something beautiful from almost nothing.
        </div>
    </div>

    <div class="story-card">
        <div class="story-text">
            <h3>Late nights, laughter, and endless stories from back home.</h3>
            <p>What started as two siblings on the floor packing jerseys turned into a living,
                breathing community. This photo is one of those quiet moments tired, happy,
                surrounded by pieces that carry our home in every thread.</p>
        </div>
        <div class="story-photo">
            <img src="webprojectphotos/cotanct4.jpg" alt="Behind the scenes 4">
        </div>
    </div>

    <div class="story-card">
        <div class="story-text">
            <h3>Packing early orders on the floor, one by one.</h3>
            <p>We started with nothing but a living room floor and a dream. Every single parcel
                was packed by hand, triple-checked, and sent out with a little silent du'aa
                for wherever it was heading in the world.</p>
        </div>
        <div class="story-photo">
            <img src="webprojectphotos/contact (1).jpg" alt="Behind the scenes 1">
        </div>
    </div>

    <div class="story-card">
        <div class="story-text">
            <h3>From a small storage room to a growing community.</h3>
            <p>The shelves got fuller, the boxes stacked higher, and so did our gratitude.
                This phase was all about learning, failing forward, and seeing the first
                faces who believed in the brand.</p>
        </div>
        <div class="story-photo">
            <img src="webprojectphotos/contact (2).jpg" alt="Behind the scenes 2">
        </div>
    </div>

    <div class="story-card">
        <div class="story-text">
            <h3>Pop-ups, markets, and meeting the PaliRoots family face to face.</h3>
            <p>Nothing compares to seeing people wear the pieces in real life,
                hearing their stories, their family roots, and why the designs mean something
                personal to them.</p>
        </div>
        <div class="story-photo">
            <img src="webprojectphotos/contact (3).jpg" alt="Behind the scenes 3">
        </div>
    </div>

</div>
</main>

<?php ob_start(); ?>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php';
