<?php
// I used AI to help me understand and draft this file, then copied, edited or reworked its suggestions as needed. My contribution notes are in docs/CONTRIBUTIONS.md.
 use App\Core\Security; require dirname(__DIR__).'/catalogue/header.php'; ?>
<h1><?= Security::escape($heading) ?></h1><p>The link may be out of date. Explore the available services or use the care guide.</p><a class="brand-button" href="/care">Explore our care</a> <a href="/find-care">Help me choose</a>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
