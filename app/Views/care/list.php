<?php
// I used AI explanations and suggestions to help with this part: customer-owned/admin care lists.
use App\Core\Security; use App\Services\CareService;
require dirname(__DIR__).($admin?'/admin/header.php':'/catalogue/header.php');
?>
<h1><?= $admin?'Care & quotations.':'Your care requests.' ?></h1><p><a href="/care">Explore care services →</a></p>
<?php if ($notice): ?><p class="notice" role="status"><?= Security::escape($notice) ?></p><?php endif; ?>
<?php if (!$requests): ?><p>No care requests yet.</p><?php endif; ?>
<?php foreach ($requests as $request): ?><article class="cart-line"><div><h2><a href="<?= $admin?'/admin/care/request':'/care/booking' ?>?<?= Security::escape(http_build_query(['reference'=>$request['reference']])) ?>"><?= Security::escape($request['service_name']??($request['kind']==='institution'?'Institutional quotation':'Personalised care')) ?></a></h2><p><?php if ($request['arrangement']!=='bulk'): ?><?= Security::escape(CareService::TIERS[$request['tier']]) ?> · <?php endif; ?><?= Security::escape(CareService::ARRANGEMENTS[$request['arrangement']]) ?> · <?= Security::escape(\App\Services\CareProgress::message($request)[0]) ?></p><p>Preferred date: <?= Security::escape($request['preferred_date']) ?></p></div></article><?php endforeach; ?>
<?php if ($admin): ?></main></body></html><?php else: require dirname(__DIR__).'/shared/footer.php'; endif; ?>
