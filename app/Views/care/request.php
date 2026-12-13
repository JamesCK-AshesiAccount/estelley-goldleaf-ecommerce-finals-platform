<?php
// I used AI explanations and suggestions to help with this part: request detail. Only the owner or an administrator reaches this view.
use App\Core\{Security,Money}; use App\Services\CareService;
require dirname(__DIR__).($admin?'/admin/header.php':'/catalogue/header.php');
[$progressHeading,$progressBody]=\App\Services\CareProgress::message($request);
$amount=$request['quoted_price_minor']??$request['standard_price_minor'];
$proposalOpen=in_array($request['status'],['available','quoted'],true)&&(int)$request['valid_until']>time()&&(int)$request['confirmed_start']>time();
?>
<p><a href="<?= $admin?'/admin/care':'/care/bookings' ?>">← Back to requests</a></p><h1><?= Security::escape($admin?'Care request':$progressHeading) ?></h1>
<p>Reference: <?= Security::escape($request['reference']) ?></p><p class="notice">Status: <?= Security::escape($request['display_status']) ?>. Availability and arrangements require confirmation.</p>
<?php if (!$admin): ?><section class="notice" aria-label="What happens next"><p><?= Security::escape($progressBody) ?></p>
<?php if (($request['estimated_total_minor']??null)!==null): ?><h2>Estimated cost: <?= Money::format((int)$request['estimated_total_minor']) ?></h2><p><?= (int)$request['requested_visits'] ?> visit(s) × <?= Money::format((int)$request['estimate_rate_minor']) ?> per visit<?= $request['arrangement']==='weekly'?' / week':($request['arrangement']==='monthly'?' / month':' for this arrangement') ?>. Estimate; the administrator’s approved proposal below is the amount offered for acceptance.</p><?php endif; ?>
<?php if ($request['status']==='requested'): ?><p>The care team will review the request and post a proposal here. No response-time guarantee is published.</p><p><strong>Payment due today: GHS 0.00</strong> while your request awaits review.</p><p><?= $amount!==null?'Estimated visit fee: '.Money::format((int)$amount).'. Pay only after reviewing and accepting the proposal.':(($request['estimated_total_minor']??null)!==null?'Your calculated estimate is shown above. We will confirm the scope and total for your acceptance before payment.':'A custom quotation is needed because no priced service is selected. You will see the total before deciding whether to accept.') ?></p><?php endif; ?>
<p><a href="/care/bookings">Check all your care requests →</a></p></section><?php endif; ?>
<?php if ($notice): ?><p class="notice" role="status"><?= Security::escape($notice) ?></p><?php endif; ?>
<h2><?= Security::escape($request['service_name']??'Personalised / institutional scope') ?></h2><p><?php if ($request['arrangement']!=='bulk'): ?><?= Security::escape(CareService::TIERS[$request['tier']]) ?> · <?php endif; ?><?= Security::escape(CareService::ARRANGEMENTS[$request['arrangement']]) ?></p>
<?php if ($request['organisation']): ?><p>Organisation: <?= Security::escape($request['organisation']) ?></p><?php endif; ?>
<p>Preferred date: <?= Security::escape($request['preferred_date']) ?></p><p><?= Security::escape($request['contact_name']) ?> · <?= Security::escape($request['phone']) ?></p><p><?= Security::escape($request['address']) ?>, <?= Security::escape($request['city']) ?>, Greater Accra</p>
<p><?= Security::escape($request['details']) ?></p>
<?php if ($request['proposal']): ?><h2>Availability / quotation proposal</h2><p class="product-description"><?= Security::escape($request['proposal']) ?></p><?php endif; ?>
<?php if ($request['confirmed_start']): ?><p>Proposed visit date and time: <?= date('d M Y, g:i a',(int)$request['confirmed_start']) ?> (Accra time).</p><?php endif; ?>
<?php if ($amount!==null): ?><p><?=  $request['quoted_price_minor']!==null?'quotation total':'individual-visit fee' ?>: <?= Money::format((int)$amount) ?></p><?php endif; ?>
<?php if ($request['valid_until']): ?><p>Proposal valid until: <?= date('d M Y, g:i a',(int)$request['valid_until']) ?>.</p><?php endif; ?>
<?php if ($request['order_reference']): ?><p><a href="<?= $admin?'/admin/order':'/order' ?>?<?= Security::escape(http_build_query(['reference'=>$request['order_reference']])) ?>">View linked order / test payment →</a></p><?php endif; ?>
<?php if (!$proposalOpen&&in_array($request['status'],['available','quoted'],true)): ?><p class="form-errors">This proposal has expired. A revised administrator proposal is needed before acceptance.</p><?php endif; ?>
<?php if (!$admin&&$proposalOpen): ?><form action="/care/accept" method="post"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="reference" value="<?= Security::escape($request['reference']) ?>"><input type="hidden" name="version" value="<?= (int)$request['version'] ?>"><button type="submit">Accept proposal and continue to test payment</button></form><?php endif; ?>
<?php if (!$admin&&in_array($request['status'],['requested','available','quoted'],true)): ?><form action="/care/cancel" method="post"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="reference" value="<?= Security::escape($request['reference']) ?>"><button type="submit">Withdraw request</button></form><?php endif; ?>
<?php if ($admin&&in_array($request['status'],['requested','available','quoted'],true)): ?>
<h2>Review availability or issue a quotation</h2><form action="/admin/care/respond" method="post" class="editor"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="reference" value="<?= Security::escape($request['reference']) ?>"><input type="hidden" name="version" value="<?= (int)$request['version'] ?>">
<label for="action">Action</label><select id="action" name="action"><?php if ($request['standard_price_minor']!==null): ?><option value="available">Confirm availability at the displayed visit fee</option><?php endif; ?><option value="quote">Issue a personalised quotation</option><option value="decline">Decline request</option></select>
<label for="confirmed_start">Proposed date and time (for availability / quotations)</label><input id="confirmed_start" name="confirmed_start" type="datetime-local">
<label for="quoted_price">Quotation total (GHS, only for quotation)</label><input id="quoted_price" name="quoted_price" type="number" min="0.01" step="0.01">
<label for="proposal">Non-medical scope, arrangements and explanation</label><textarea id="proposal" name="proposal" minlength="10" maxlength="2000" rows="5" required></textarea><button type="submit">Send proposal for customer review</button></form>
<?php endif; ?><?php if ($admin): ?></main></body></html><?php else: require dirname(__DIR__).'/shared/footer.php'; endif; ?>
