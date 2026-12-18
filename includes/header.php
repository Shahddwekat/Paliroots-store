<?php
/**
 * Shared page header. Set these before including (all optional):
 *   $pageTitle      text for <title>
 *   $headerOverlay  true = transparent header over a hero image (home page)
 *   $activeNav      'shop' | 'collections' | 'story' | 'philanthropy' | 'updates'
 *   $extraHead      extra HTML for <head> (page styles)
 *   $bodyClass      class for <body>
 *   $standalone     true = page prints its own <html>/<head> and only wants the nav bar
 */
require_once __DIR__ . '/bootstrap.php';

$pageTitle     = $pageTitle ?? 'PaliRoots';
$headerOverlay = $headerOverlay ?? false;
$activeNav     = $activeNav ?? '';
$user          = current_user();

$navItems = [
    'shop'         => ['Shop All', 'products.php'],
    'collections'  => ['Collections', 'collections.php'],
    'story'        => ['Our Story', 'ourstory.php'],
    'philanthropy' => ['Philanthropy', 'philanthropy.php'],
    'updates'      => ['Updates', 'updates.php'],
];

if (empty($standalone)): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> – PALIROOTS</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="assets/site.css">
    <?= $extraHead ?? '' ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<?php endif; ?>
<a class="pr-skip" href="#main">Skip to content</a>

<header class="pr-header<?= $headerOverlay ? ' pr-header--overlay' : '' ?>" id="prHeader">
    <div class="pr-header__inner">
        <button class="pr-icon-btn pr-burger" type="button" id="prBurger" aria-label="Open menu" aria-expanded="false" aria-controls="prMenu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>

        <nav class="pr-nav" id="prMenu" aria-label="Main">
            <?php foreach ($navItems as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="pr-nav__link<?= $activeNav === $key ? ' is-active' : '' ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <div class="pr-nav__mobile-only">
                <?php if ($user): ?>
                    <a href="account.php" class="pr-nav__link">My account</a>
                    <?php if ($user['role'] === 'admin'): ?><a href="admin_dashboard.php" class="pr-nav__link">Admin dashboard</a><?php endif; ?>
                    <a href="logout.php" class="pr-nav__link">Log out</a>
                <?php else: ?>
                    <a href="auth.php" class="pr-nav__link">Log in</a>
                    <a href="auth.php?register=1" class="pr-nav__link">Create account</a>
                <?php endif; ?>
            </div>
        </nav>

        <a class="pr-logo" href="main.php" aria-label="PaliRoots home">PALIROOTS</a>

        <div class="pr-actions">
            <form class="pr-search" action="search.php" method="get" role="search">
                <label class="pr-visually-hidden" for="prSearchInput">Search products</label>
                <input id="prSearchInput" type="search" name="q" placeholder="Search" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
                <button type="submit" class="pr-icon-btn" aria-label="Search">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
            </form>

            <div class="pr-account">
                <?php if ($user): ?>
                    <a href="account.php" class="pr-icon-btn" aria-label="My account" title="<?= e($user['email']) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    </a>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="admin_dashboard.php" class="pr-text-link pr-hide-sm">Admin</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="auth.php" class="pr-text-link pr-hide-sm">Log in</a>
                <?php endif; ?>
            </div>

            <a href="wishlist.php" class="pr-icon-btn" aria-label="Wishlist">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                <span class="pr-badge" data-wishlist-count hidden>0</span>
            </a>

            <button type="button" class="pr-icon-btn" data-open-cart aria-label="Open bag" aria-controls="prCart">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12l1 14H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <span class="pr-badge" data-cart-count hidden>0</span>
            </button>
        </div>
    </div>
</header>

<?php $flashes = take_flashes(); if ($flashes): ?>
    <div class="pr-flashes">
        <?php foreach ($flashes as $f): ?>
            <div class="pr-alert pr-alert--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
