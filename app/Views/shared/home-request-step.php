<?php
// AI-assisted source; student edits and contribution evidence are recorded in docs/CONTRIBUTIONS.md.
 // Shared presentation for the three request steps. ?>
<li class="home-process-card <?= $index===2?'home-process-card--final':'' ?>"><span class="home-process-number" aria-hidden="true"><?= $index+1 ?></span><div><h3><?= \App\Core\Security::escape($stepTitle) ?></h3><p><?= \App\Core\Security::escape($stepDescription) ?></p></div></li>
