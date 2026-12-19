<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Philanthropy';
$activeNav = 'philanthropy';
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

        /* =========================
           NAVBAR (DARK ON HERO)
        ========================= */
        .nav-wrapper {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 999;
        }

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
            background: rgba(0,0,0,0.35);
            border-bottom: 1px solid rgba(255,255,255,0.10);
            backdrop-filter: blur(10px);

            transition: background 0.25s ease, border-color 0.25s ease, color 0.25s ease;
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
            background: currentColor;
            transition: width 0.2s ease;
        }

        .nav-link:hover::after { width: 100%; }

        /* NAV ICONS */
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
            filter: invert(1);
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
        }

        /* =========================
           NAVBAR WHITE MODE (AFTER SCROLL)
        ========================= */
        .navbar.scrolled{
            background: rgba(255,255,255,0.95);
            color: #111;
            border-bottom: 1px solid rgba(0,0,0,0.06);
        }
        .navbar.scrolled .nav-icon-btn{
            border: 1px solid rgba(0,0,0,0.12);
            background: rgba(0,0,0,0.04);
        }
        .navbar.scrolled .nav-icon-btn:hover{
            background: rgba(0,0,0,0.07);
            border-color: rgba(0,0,0,0.18);
        }
        .navbar.scrolled .nav-icon{
            filter: invert(0);
        }
        .navbar.scrolled .nav-badge{
            background:#111;
            color:#fff;
        }

        /* =========================
           HERO SECTION (FIRST VIEW)
        ========================= */
        .hero-section {
            position: relative;
            height: 600px;
            overflow: hidden;

            display: flex;
            align-items: center;
            justify-content: center;

            /* ✅ makes hero visible fully under fixed navbar */
            padding-top: 64px;
        }

        .hero-video {
            position: absolute;
            top: 0; left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;

            opacity: 0;
            transition: opacity 0.45s ease;
            background: #000;
        }
        .hero-video.ready { opacity: 1; }

        .hero-overlay {
            position: absolute;
            top: 0; left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.30);
            z-index: 2;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            z-index: 3;
            position: relative;

            /* keeps buttons centered visually even with padding-top */
            transform: translateY(-16px);
        }

        .hero-btn {
            background: rgba(255, 255, 255, 0.95);
            color: #111;
            padding: 18px 48px;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .hero-btn:hover {
            background: #111;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        /* CONTENT SECTIONS */
        .content-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 40px;
        }

        .content-section { animation: fadeIn 0.5s ease; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .impact-stats { text-align: center; margin-bottom: 40px; }
        .impact-number { font-size: 32px; font-weight: 700; letter-spacing: 0.08em; margin-bottom: 20px; color: #111; }

        .live-tracker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            color: #00d084;
            font-weight: 600;
        }

        .tracker-icon { font-size: 20px; animation: pulse 2s ease-in-out infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.5} }

        .section-title { font-size: 28px; font-weight: 700; margin-bottom: 30px; color: #111; }
        .section-text { font-size: 16px; line-height: 1.8; color: #333; margin-bottom: 24px; max-width: 900px; }

        .section-image {
            margin: 40px 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }
        .section-image img { width: 100%; height: auto; display: block; }

        /* DONATE OPTIONS */
        .donate-options {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 40px 0;
        }

        .donate-card {
            background: #fff;
            padding: 30px 20px;
            text-align: center;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .donate-card:hover {
            border-color: #111;
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        .donate-card.selected { border-color: #111; background: #f9f9f9; }
        .donate-card h4 { font-size: 32px; font-weight: 700; margin-bottom: 10px; color: #111; }
        .donate-card p { font-size: 14px; color: #666; }

        #customAmountSection { margin: 30px 0; animation: slideDown 0.3s ease; }
        @keyframes slideDown { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }
        .custom-amount-input { max-width: 400px; margin: 0 auto; }
        .custom-amount-input label { display:block; font-size:14px; font-weight:600; margin-bottom:12px; color:#111; }
        .input-wrapper { position: relative; display:flex; align-items:center; }
        .dollar-sign { position:absolute; left:15px; font-size:18px; font-weight:600; color:#666; }

        #customAmount {
            width:100%;
            padding:14px 14px 14px 35px;
            font-size:18px;
            border:2px solid #e0e0e0;
            border-radius:6px;
            transition:border-color .2s ease;
        }
        #customAmount:focus { outline:none; border-color:#111; }

        .donate-btn-large {
            display:block;
            margin:40px auto;
            padding:18px 60px;
            background:#111;
            color:#fff;
            border:none;
            font-size:16px;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:0.14em;
            cursor:pointer;
            transition:all .3s ease;
            border-radius:4px;
        }
        .donate-btn-large:hover { background:#333; transform:scale(1.05); }

        /* PROJECT CARD */
        .project-card {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 40px;
            margin: 60px auto;
            max-width: 1400px;
            align-items: start;
        }
        .project-image { width: 100%; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .project-image img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .project-content { display:flex; flex-direction:column; gap:20px; }
        .project-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
        .project-tag { display:flex; align-items:center; gap:6px; font-size:14px; font-weight:500; color:#111; }
        .location-icon { font-size:16px; }
        .project-date { font-size:14px; color:#666; font-weight:500; }
        .project-title { font-size:28px; font-weight:700; line-height:1.3; color:#111; margin:10px 0; }
        .project-description { font-size:15px; line-height:1.8; color:#333; }
        .project-footer { margin-top:10px; }
        .project-number { font-size:14px; font-weight:600; color:#111; }

        /* FOOTER */
        .footer {
            border-top: 1px solid #e0e0e0;
            background: #f3f3f3;
            padding: 56px 60px 32px;
            margin-top: 80px;
        }
        .footer-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.1fr 1.1fr 1.1fr 1.1fr 1.6fr;
            gap: 36px;
            font-size: 13px;
        }
        .footer h4 { text-transform: uppercase; letter-spacing: 0.16em; font-size: 11px; margin-bottom: 14px; }
        .footer ul { list-style: none; display: flex; flex-direction: column; gap: 8px; }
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
            transition: background 0.2s ease;
        }
        .signup-btn:hover { background: #333; }
        .signup-note { margin-top: 8px; font-size: 11px; color: #777; }
        .footer-bottom { max-width: 1400px; margin: 24px auto 0; font-size: 11px; color: #777; }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .navbar { padding: 0 26px; }
            .content-container { padding: 40px 26px; }
            .donate-options { grid-template-columns: repeat(2, 1fr); }
            .project-card { grid-template-columns: 1fr; gap: 30px; }
        }
        @media (max-width: 900px) {
            .navbar { padding: 0 18px; font-size: 11px; }
            .nav-left, .nav-right { gap: 16px; }
            .footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
            .hero-buttons { flex-direction: column; }
            .impact-number { font-size: 24px; }
            .project-title { font-size: 24px; }
        }
        @media (max-width: 600px) {
            .navbar { justify-content: center; }
            .nav-left, .nav-right { display: none; }
            .footer { padding: 40px 18px 26px; }
            .footer-inner { grid-template-columns: 1fr 1fr; }
            .hero-section { height: 500px; }
            .donate-options { grid-template-columns: 1fr; }
            .section-title { font-size: 22px; }
            .impact-number { font-size: 20px; }
            .project-card { margin: 40px auto; }
            .project-title { font-size: 20px; }
            .project-header { flex-direction: column; align-items: flex-start; }
        }
    </style>
<?php $extraHead = ob_get_clean();
include __DIR__ . '/includes/header.php';
?>
<main id="main">
<!-- HERO -->
<div class="hero-section" id="hero">
    <video class="hero-video" id="heroVideo"
           autoplay muted loop playsinline
           preload="auto"
           poster="images/meal.webp">
        <source src="images/video.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>

    <div class="hero-buttons">
        <button class="hero-btn" onclick="showSection('programs')">Programs</button>
        <button class="hero-btn" onclick="showSection('projects')">Projects</button>
        <button class="hero-btn" onclick="showSection('donate')">Donate</button>
    </div>
</div>

<!-- CONTENT -->
<div class="content-container">
    <section id="programs" class="content-section">
        <div class="impact-stats">
            <h2 class="impact-number">3,683,658 MEALS DONATED</h2>
            <div class="live-tracker">
                <span class="tracker-icon">📡</span>
                <span>Live Tracker</span>
            </div>
        </div>

        <h3 class="section-title">PaliRoots Meal Program</h3>

        <p class="section-text">
            The meal program is our hallmark charity operation that has grown beyond our imagination. It started with
            the mere idea that the work we are doing to spread the Palestinian culture around the world, must be
            sustained within Palestine. What better way to ensure that then directly supporting the growth of
            Palestinian children who will carry that responsibility. In addition, the program supports their families by
            providing monthly food parcels, compensation for hospital visits, and provides working opportunities to
            marginalized women. We partnered with Middle East Children's Alliance (MECA) to carry out the ground
            operation and to ensure every meal is allocated to a child in Palestine.
        </p>

        <div class="section-image">
            <img src="images/meal.webp" alt="Children receiving meals">
        </div>
    </section>

    <section id="projects" class="content-section" style="display: none;">
        <div class="project-card">
            <div class="project-image">
                <img src="images/gaza.webp" alt="Feeding Gaza">
            </div>

            <div class="project-content">
                <div class="project-header">
                    <div class="project-tag">
                        <span>Feeding | Gaza</span>
                        <span class="location-icon">📍</span>
                    </div>
                    <div class="project-date">February 28th, 2025</div>
                </div>

                <h3 class="project-title">Stand With Gaza & Lebanon: Every Meal Counts</h3>

                <p class="project-description">
                    In response to the ongoing crisis in Gaza and Lebanon, PaliRoots and MECA launched a powerful emergency relief
                    effort focused on restoring dignity, nutrition, and care to those most affected. With $2,165,091.80 raised, this impact
                    report highlights how your support helped deliver over 1 million life-saving interventions, from hot meals, clean water,
                    and medical aid to psychosocial support and emergency shelter. With a reach spanning hundreds of thousands of
                    families and children, together we've transformed compassion into tangible action, proving once again that community-driven care can uplift even in the darkest of times.
                </p>

                <div class="project-footer">
                    <span class="project-number">Project #26</span>
                </div>
            </div>
        </div>
    </section>

    <section id="donate" class="content-section" style="display: none;">
        <div class="impact-stats">
            <h2 class="impact-number">MAKE A DIFFERENCE TODAY</h2>
        </div>

        <h3 class="section-title">Your Donation Changes Lives</h3>

        <p class="section-text">
            Every donation, no matter the size, directly impacts Palestinian families and children. Your support
            helps us continue our mission of providing essential resources, preserving culture, and building
            sustainable communities. 100% of meal program donations go directly to feeding children in Palestine.
        </p>

        <div class="donate-options">
            <div class="donate-card" onclick="selectDonation(25, event)">
                <h4>$25</h4>
                <p>Provides 10 meals</p>
            </div>
            <div class="donate-card" onclick="selectDonation(50, event)">
                <h4>$50</h4>
                <p>Feeds a child for a month</p>
            </div>
            <div class="donate-card" onclick="selectDonation(100, event)">
                <h4>$100</h4>
                <p>Supports a family food parcel</p>
            </div>
            <div class="donate-card custom-card" onclick="toggleCustomInput(event)">
                <h4>Custom</h4>
                <p>Choose your impact</p>
            </div>
        </div>

        <div id="customAmountSection" style="display: none;">
            <div class="custom-amount-input">
                <label for="customAmount">Enter custom amount:</label>
                <div class="input-wrapper">
                    <span class="dollar-sign">$</span>
                    <input type="number" id="customAmount" placeholder="0.00" min="1" step="0.01">
                </div>
            </div>
        </div>

        <button class="donate-btn-large" onclick="processDonation()">Donate Now</button>

        <p class="section-text">
            Tax-deductible receipts are provided for all donations. We partner with trusted organizations to ensure
            your contribution reaches those who need it most.
        </p>
    </section>
</div>
</main>

<?php ob_start(); ?>
<script>
    // ✅ Hero video first-load fix
    (function(){
        const v = document.getElementById("heroVideo");
        if(!v) return;

        const makeReady = () => v.classList.add("ready");

        if (v.readyState >= 2) makeReady();

        v.addEventListener("canplay", () => {
            const p = v.play();
            if (p && typeof p.catch === "function") p.catch(()=>{});
            makeReady();
        });

        setTimeout(makeReady, 900);
    })();



    // Sections logic
    let selectedAmount = null;

    function showSection(sectionId, scroll = true) {
        const sections = document.querySelectorAll('.content-section');
        sections.forEach(section => section.style.display = 'none');

        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.style.display = 'block';
            if (scroll) targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function selectDonation(amount, ev) {
        selectedAmount = amount;

        document.querySelectorAll('.donate-card').forEach(card => card.classList.remove('selected'));
        ev.currentTarget.classList.add('selected');

        document.getElementById('customAmountSection').style.display = 'none';
        document.getElementById('customAmount').value = '';
    }

    function toggleCustomInput(ev) {
        const customSection = document.getElementById('customAmountSection');
        const isVisible = customSection.style.display === 'block';

        if (!isVisible) {
            customSection.style.display = 'block';
            document.getElementById('customAmount').focus();

            document.querySelectorAll('.donate-card').forEach(card => card.classList.remove('selected'));
            ev.currentTarget.classList.add('selected');
            selectedAmount = 'custom';
        } else {
            customSection.style.display = 'none';
            ev.currentTarget.classList.remove('selected');
            selectedAmount = null;
        }
    }

    function processDonation() {
        let finalAmount = selectedAmount;

        if (selectedAmount === 'custom') {
            const customInput = document.getElementById('customAmount');
            finalAmount = parseFloat(customInput.value);

            if (!finalAmount || finalAmount <= 0) {
                PR.toast('Please enter a valid donation amount.');
                return;
            }
        }

        if (!finalAmount) {
            PR.toast('Please choose an amount first.');
            return;
        }

        PR.toast(`Thank you! This demo doesn't take real payments – your $${finalAmount} pledge was not charged.`);
    }

    window.addEventListener('DOMContentLoaded', function() {
        showSection('programs', false);   // don't jump past the hero on page load
    });
</script>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php';
