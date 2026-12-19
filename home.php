<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Home';
$activeNav = '';
$headerOverlay = true;
ob_start(); ?>
<style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background-color: #f7f7f5;
            color: #111;
        }

        a { text-decoration: none; color: inherit; }

        /* NAVBAR WRAPPER */
        .nav-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 999;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 60px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: #fff;
            background: transparent;
            transition: background 0.25s ease, color 0.25s ease, border-color 0.25s ease;
        }

        .navbar.nav-white{
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(10px);
            color: #111;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }

        .nav-left, .nav-right {
            display: flex;
            gap: 22px;
            align-items: center;
        }

        .nav-center {
            font-weight: 800;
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
            background: currentColor;
            transition: width 0.2s ease;
        }

        .nav-link:hover::after { width: 100%; }

        .nav-icon-btn{
            position:relative;
            display:flex;
            align-items:center;
            justify-content:center;
            width:36px;height:36px;
            cursor:pointer;
        }

        .nav-icon{
            width:18px;height:18px;
            object-fit:contain;
            display:block;
        }

        /* Cart icon (image) */
        .cart-icon img{
            width:18px;height:18px;
            object-fit:contain;
            transition: filter .25s ease;
            filter: invert(1); /* white in hero */
        }
        .navbar.nav-white .cart-icon img{
            filter: invert(0); /* black after scroll */
        }

        /* Wishlist badge */
        .nav-badge{
            position:absolute;
            top:-4px; right:-4px;
            background:#111;
            color:#fff;
            font-size:10px;
            padding:2px 6px;
            border-radius:999px;
            line-height:1;
            display:none;
        }
        .navbar.nav-white .nav-badge{
            background:#111;
            color:#fff;
        }

        /* Wishlist SVG should follow text color */
        .nav-heart path{ fill: currentColor; }

        /* HERO */
        .hero {
            height: 100vh;
            min-height: 580px;
            background-image: url("images/download.png");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: #fff;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 20%, rgba(255,255,255,0.06), transparent 50%),
            linear-gradient(to bottom, rgba(0,0,0,0.55), rgba(0,0,0,0.75));
        }

        .hero-content {
            position: relative;
            text-align: center;
            max-width: 640px;
            padding: 32px 32px 28px;
            border-radius: 18px;
            background: rgba(10, 10, 10, 0.45);
            backdrop-filter: blur(14px);
            box-shadow: 0 24px 60px rgba(0,0,0,0.45);
        }

        .hero-tag {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.4);
            font-size: 10px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            margin-bottom: 14px;
            opacity: 0.9;
        }

        .hero-title {
            font-size: 52px;
            letter-spacing: 0.18em;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .hero-subtitle {
            font-size: 14px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 26px;
            opacity: 0.9;
        }

        .hero-btn {
            border: none;
            background: #ffffff;
            color: #000;
            padding: 12px 42px;
            font-size: 12px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .hero-btn:hover {
            background: #111;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.4);
        }

        /* STORIES SECTION */
        .stories-section { padding: 60px 0 40px; }

        .section-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 0 60px;
        }

        .section-title {
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            margin-bottom: 8px;
        }

        .section-subtitle { font-size: 13px; color: #666; }

        /* SLIDER */
        .slider-wrapper {
            background: linear-gradient(180deg, #f7f7f5 0%, #f0f5f1 50%, #f7f7f5 100%);
            padding: 26px 0 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .slider-container { overflow: hidden; padding: 20px 0; }

        .slider {
            display: flex;
            gap: 20px;
            animation: scroll-left 40s linear infinite;
            width: fit-content;
        }

        .slider:hover { animation-play-state: paused; }

        @keyframes scroll-left {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .story-card { flex: 0 0 auto; }            /* don't squeeze the photos into thin strips */
        .story-card img {
            max-width: none;
            width: 280px;
            height: 500px;
            object-fit: cover;
            border-radius: 18px;
        }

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

        .footer a { color: #111; font-size: 13px; }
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

        .signup-note { margin-top: 8px; font-size: 11px; color: #777; }

        .footer-bottom {
            max-width: 1400px;
            margin: 24px auto 0;
            font-size: 11px;
            color: #777;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .navbar { padding: 12px 26px; }
            .section-header { padding: 0 26px; }
            .stories-section { padding: 50px 0 40px; }
        }

        @media (max-width: 900px) {
            .navbar { padding: 10px 18px; font-size: 11px; }
            .nav-left, .nav-right { gap: 16px; }
            .hero-title { font-size: 36px; letter-spacing: 0.14em; }
            .hero-content { margin: 0 16px; padding: 24px 20px 22px; }
            .slider-wrapper { padding: 20px 0; }
            .story-card img { width: 200px; height: 360px; }
            .footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
        }

        @media (max-width: 600px) {
            .navbar { justify-content: center; }
            .nav-left, .nav-right { display: none; }
            .hero-title { font-size: 30px; }
            .section-header { padding: 0 16px; }
            .stories-section { padding: 40px 0 30px; }
            .story-card img { width: 160px; height: 280px; }
            .footer { padding: 40px 18px 26px; }
            .footer-inner { grid-template-columns: 1fr 1fr; }
        }
    </style>
<?php $extraHead = ob_get_clean();
include __DIR__ . '/includes/header.php';
?>
<main id="main">
<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-tag">Welcome Home</div>
        <h1 class="hero-title">PALIROOTS</h1>
        <div class="hero-subtitle">
            Discover Palestinian inspired pieces rooted in culture and resistance.
        </div>
        <a class="hero-btn" href="main.php" style="text-decoration:none;display:inline-block">Shop Now</a>
    </div>
</section>

<!-- STORIES SECTION -->
<section class="stories-section">
    <header class="section-header">
        <h2 class="section-title">As seen on #paliroots</h2>
        <p class="section-subtitle">
            Every stitch has a story. Every piece has roots.
        </p>
    </header>

    <div class="slider-wrapper">
        <div class="slider-container">
            <div class="slider">
                <!-- First set -->
                <div class="story-card"><img src="images/home1.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home2.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home3.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home4.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home5.webp" alt="Paliroots Style"></div>

                <!-- duplicates for smooth loop -->
                <div class="story-card"><img src="images/home1.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home2.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home3.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home4.webp" alt="Paliroots Style"></div>
                <div class="story-card"><img src="images/home5.webp" alt="Paliroots Style"></div>
            </div>
        </div>
    </div>
</section>
</main>

<?php ob_start(); ?>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php';
