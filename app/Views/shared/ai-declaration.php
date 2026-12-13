<?php
// I used AI explanations and suggestions to help with this part: disclosure based on my self-reported estimates, not measured authorship.
$declarationHomepage = $homepage ?? false;
$declarationAi = $declarationHomepage ? 55 : 50;
$declarationStudent = 100 - $declarationAi;
$declarationTitle = $title ?? 'Estelley Goldleaf';
?>
<aside class="notice" aria-label="AI contribution declaration">
    <details>
        <summary>AI declaration · AI-assisted <?= $declarationAi ?>% · Student contribution <?= $declarationStudent ?>%</summary>
        <p><strong>Page:</strong> <?= \App\Core\Security::escape($declarationTitle) ?>.</p>
        <?php if ($declarationHomepage): ?>
        <p>AI assisted the layout, responsive styling, imagery presentation, copy and implementation. I supplied the business requirements, selected the visual direction and directed revisions. The 55/45 split my estimate for design-led work.</p>
        <?php else: ?>
        <p>AI assisted the final page implementation, layout, backend integration, validation, security controls and testing. I programmed and wrote through AI instructions most functional pages, alongside setting requirements and running local checks. The 50/50 split acknowlegdes AI was referenced trhough implementation though in different ways.</p>
        <?php endif; ?>
        <p><strong>Why AI was used:</strong> To refine and support implementation, design exploration, debugging and technical learning.</p>
        <p><strong>Student's role:</strong> Business decisions and design choices were my own. I implemented functional work to develop understanding and control of the application.</p>
    </details>
</aside>
