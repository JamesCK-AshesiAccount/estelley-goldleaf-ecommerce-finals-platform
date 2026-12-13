<?php
// I used AI explanations and suggestions to help with this part: admin navigation, separate from customer browsing.
use App\Core\Security;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Security::escape($title) ?></title><link rel="stylesheet" href="/assets/foundation.css"><link rel="stylesheet" href="/assets/brand.css"><link rel="stylesheet" href="/assets/admin.css"><link rel="stylesheet" href="/assets/typography.css">
<?php require dirname(__DIR__).'/shared/favicon.php'; ?>
</head><body>
<?php require dirname(__DIR__).'/shared/ai-declaration.php'; ?>
<header class="admin-header"><a class="wordmark" href="/admin">ESTELLEY<br>GOLDLEAF</a><p>Administrator workspace</p>
<nav aria-label="Administrator navigation"><a href="/admin">Sales dashboard</a><a href="/admin/products">Products &amp; stock</a><a href="/admin/categories">Categories</a><a href="/admin/orders">Orders &amp; payments</a><a href="/admin/care">Care &amp; quotations</a><a href="/shop">Customer shop →</a><a href="/account">Your account</a></nav></header>
<main class="admin-main">
<?php if ($notice): ?><p class="notice" role="status"><?= Security::escape($notice) ?></p><?php endif; ?>
