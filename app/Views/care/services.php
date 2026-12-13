<?php
// I used AI explanations and suggestions to help with this part: service discovery. All prices are clearly identified demonstration fees.
use App\Core\{Security,Money}; use App\Services\CareService; require dirname(__DIR__).'/catalogue/header.php';
?>
<p class="eyebrow">Our care · Greater Accra</p><h1>Care, wherever life finds you.</h1><p class="lead">Explore the support that fits your situation. Every arrangement is reviewed before you accept and pay.</p><p><a class="text-link" href="/find-care">Not sure what you need? Find your care →</a></p>
<div class="service-directory">
<?php foreach ($services as $service): $guide=\App\Services\CareGuide::SERVICES[$service['slug']]??null; ?><a class="directory-card" href="/care/service?<?= Security::escape(http_build_query(['slug'=>$service['slug']])) ?>"><?php if ($guide): ?><svg viewBox="<?= $guide['crop'] ?>" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><image href="/assets/images/approved-care-reference.png" width="1536" height="1024"/></svg><?php endif; ?><div><h2><?= Security::escape($service['name']) ?></h2><p><?= Security::escape($guide['summary']??$service['description']) ?></p><span>Explore this care →</span></div></a><?php endforeach; ?></div>
<?php if (!$services): ?><p>Service listings are being prepared. You can still <a href="/care/request?kind=personalised">request a personalised arrangement</a>.</p><?php endif; ?>
<section class="closing-action"><a class="brand-button" href="/care/request?kind=personalised">Request personalised care →</a><a class="text-link" href="/organisations">Hospital or organisational enquiry →</a></section><p class="field-help">Visit requests are reviewed for availability and suitability before confirmation.</p>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
