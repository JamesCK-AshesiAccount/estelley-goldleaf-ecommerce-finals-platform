<?php
// I used AI explanations and suggestions to help with this part: shared customer navigation based on the approved reference.
use App\Core\Security;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::escape($title) ?></title>
    <link rel="stylesheet" href="/assets/foundation.css">
    <link rel="stylesheet" href="/assets/catalogue.css">
    <link rel="stylesheet" href="/assets/brand.css">
    <link rel="stylesheet" href="/assets/experience.css">
<link rel="stylesheet" href="/assets/typography.css">
<?php if ($homepage??false): ?><link rel="stylesheet" href="/assets/tokens.css"><link rel="stylesheet" href="/assets/homepage.css"><?php endif; ?>
<?php require dirname(__DIR__).'/shared/favicon.php'; ?>
</head>
<body class="<?= ($homepage??false)?'homepage':'customer-page' ?>">
<?php require dirname(__DIR__).'/shared/ai-declaration.php'; ?>
<?php require dirname(__DIR__).'/shared/home-project-note.php'; ?>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="shop-header brand-header">
    <?php require dirname(__DIR__).'/shared/brand.php'; ?>
    <nav class="desktop-navigation" aria-label="Main navigation"><details class="care-menu"><summary>Our care</summary><div><?php foreach (\App\Services\CareGuide::SERVICES as $navSlug=>$navGuide): ?><a href="/care/service?slug=<?= $navSlug ?>"><?= Security::escape($navGuide['name']) ?></a><?php endforeach; ?><a href="/care">Explore all care</a><a href="/find-care?for=parent">Care for a loved one</a></div></details><a href="/care-plans">Care plans</a><a href="/shop">Shop</a><a href="/organisations">For organisations</a><a href="/about">About</a></nav>
    <details class="mobile-navigation"><summary>Menu</summary><nav aria-label="Mobile navigation"><a href="/find-care">Find your care</a><a href="/care">Our care</a><?php foreach (\App\Services\CareGuide::SERVICES as $navSlug=>$navGuide): ?><a href="/care/service?slug=<?= $navSlug ?>"><?= Security::escape($navGuide['name']) ?></a><?php endforeach; ?><a href="/care-plans">Care plans</a><a href="/shop">Shop</a><a href="/organisations">For organisations</a><a href="/about">About</a><a href="/account">My Care</a><a href="/support">Support</a></nav></details>
    <div class="header-actions"><a href="/account" aria-label="My Care — your account"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M3 23v-3c0-7 18-7 18 0v3"/></svg></a><a class="bag-link" href="/cart" aria-label="Shopping bag, <?= \App\Core\SessionCart::count() ?> items"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M4 7h16l2 16H2L4 7Z M8 9V5a4 4 0 0 1 8 0v4"/></svg><span><?= \App\Core\SessionCart::count() ?></span></a><a class="brand-button header-cta" href="/find-care">Find your care <span aria-hidden="true">→</span></a></div>
</header>
<main id="main-content" class="<?= ($homepage??false)?'home-main':'shop-main' ?>">
