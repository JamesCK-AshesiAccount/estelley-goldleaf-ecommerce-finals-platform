<?php
// I used AI explanations and suggestions to help with this part: presentation partial. The link retains the selected service.
?>
<a class="home-service-tile" href="/care/service?<?= \App\Core\Security::escape(http_build_query(['slug'=>$slug])) ?>">
    <svg class="home-service-photo" viewBox="<?= $crop ?>" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><image href="/assets/images/approved-care-reference.png" width="1536" height="1024"/></svg>
    <div class="home-service-description"><h3><?= \App\Core\Security::escape($name) ?></h3><p><?= \App\Core\Security::escape($description) ?></p><span>About <?= \App\Core\Security::escape(strtolower($name)) ?></span><span class="home-card-arrow" aria-hidden="true">→</span></div>
</a>
