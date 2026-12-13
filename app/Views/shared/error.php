<?php
// I used AI to help me understand and draft this file, then copied, edited or reworked its suggestions as needed. My contribution notes are in docs/CONTRIBUTIONS.md.
 use App\Core\Security; $title='Please check this page — Estelley Goldleaf'; require dirname(__DIR__).'/catalogue/header.php'; ?>
<p class="eyebrow">Let’s get you back on track</p><h1><?= Security::escape($heading) ?></h1><p><?= Security::escape($message) ?></p><div class="closing-action"><a class="brand-button" href="/">Return home</a><a class="text-link" href="/account">My Care</a><a class="text-link" href="/support">Get help</a></div>
<?php require __DIR__.'/footer.php'; ?>
