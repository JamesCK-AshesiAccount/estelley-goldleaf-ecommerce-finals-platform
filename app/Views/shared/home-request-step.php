<?php
// I used AI to help me understand and draft this file, then copied, edited or reworked its suggestions as needed. My contribution notes are in docs/CONTRIBUTIONS.md.
 // Shared presentation for the three request steps. ?>
<li class="home-process-card <?= $index===2?'home-process-card--final':'' ?>"><span class="home-process-number" aria-hidden="true"><?= $index+1 ?></span><div><h3><?= \App\Core\Security::escape($stepTitle) ?></h3><p><?= \App\Core\Security::escape($stepDescription) ?></p></div></li>
