<?php
// I used AI explanations and suggestions to help with this part: request form. Use fictional contact details; do not collect medical records.
use App\Core\{Security,Money}; use App\Services\CareService; require dirname(__DIR__).'/catalogue/header.php';
?>
<p><a href="/care">← Back to care services</a></p><h1><?= Security::escape($heading) ?></h1>
<?php if ($selectedService): ?><p><?= Security::escape($selectedService['description']) ?></p><?php endif; ?>
<p class="notice">Please describe arrangements, access requirements or bulk items. Do not include diagnoses or medical records.</p>
<?php if ($errors): ?><div class="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= Security::escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="/care/request" method="post" class="editor guided-care" data-care-form>
<div class="care-form-layout"><div class="care-fields">
<p class="care-step-status" hidden aria-live="polite" tabindex="-1"></p>
<fieldset data-care-step><legend>1. <?= ($input['kind']??'service')==='institution'?'Your organisation and enquiry':'Who are we caring for?' ?></legend>
<input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="request_key" value="<?= Security::escape($requestKey) ?>">
<?php if ($selectedService && ($input['kind']??'service')==='service'): ?>
<input type="hidden" name="kind" value="service"><input type="hidden" name="service_id" value="<?= (int)$selectedService['id'] ?>">
<p>Service: <strong><?= Security::escape($selectedService['name']) ?></strong> · <a href="/care">Choose another service</a></p>
<?php else: ?>
<input type="hidden" name="kind" value="<?= Security::escape($input['kind']??'personalised') ?>">
<?php if (($input['kind']??'')==='institution'): ?><label for="topic">What can we help your organisation with?</label><select id="topic" name="topic"><?php foreach (['supplies'=>'Equipment and supplies','bulk'=>'Bulk procurement','referral'=>'Patient care referral','partnership'=>'Care partnership'] as $value=>$label): ?><option value="<?= $value ?>" <?= ($input['topic']??'supplies')===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select><label for="organisation">Organisation</label><input id="organisation" name="organisation" maxlength="150" required value="<?= Security::escape($input['organisation']??'') ?>"><?php endif; ?>
<label for="service_id">Related service (optional)</label><select id="service_id" name="service_id"><option value="">Personalised / institutional scope</option><?php foreach ($services as $service): ?><option value="<?= (int)$service['id'] ?>" <?= ($input['service_id']??'')===(string)$service['id']?'selected':'' ?>><?= Security::escape($service['name']) ?></option><?php endforeach; ?></select>
<?php endif; ?>
<?php if ($profile): ?><fieldset><legend>Plan the right support</legend><p>These optional details help us review the arrangements. Preferred times are requests, subject to availability.</p>
<?php foreach ($profile as $field=>$label): $options=\App\Services\CareFormProfile::options($field); ?>
<label for="<?= $field ?>"><?= Security::escape($label) ?> (optional)</label>
<?php if ($options): ?><select id="<?= $field ?>" name="<?= $field ?>"><option value="">Please select</option><?php foreach ($options as $value=>$option): ?><option value="<?= Security::escape((string)$value) ?>" <?= ($input[$field]??'')===(string)$value?'selected':'' ?>><?= Security::escape($option) ?></option><?php endforeach; ?></select>
<?php elseif ($field==='patient_age'): ?><input id="<?= $field ?>" name="<?= $field ?>" type="number" min="0" max="120" step="1" value="<?= Security::escape($input[$field]??'') ?>">
<?php else: ?><input id="<?= $field ?>" name="<?= $field ?>" maxlength="200" value="<?= Security::escape($input[$field]??'') ?>"><?php endif; ?>
<?php endforeach; ?></fieldset><?php endif; ?>
</fieldset><fieldset data-care-step><legend>2. Arrangements and preferred date</legend>
<?php if (($input['kind']??'service')==='institution'): ?><input type="hidden" name="tier" value="essential"><input type="hidden" name="arrangement" value="bulk"><?php else: ?>
<label for="tier">Care tier (not applicable to bulk supply requests)</label><select id="tier" name="tier"><?php foreach (CareService::TIERS as $key=>$label): ?><option value="<?= $key ?>" <?= ($input['tier']??'essential')===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select>
<label for="arrangement">Arrangement</label><select id="arrangement" name="arrangement"><?php foreach (CareService::ARRANGEMENTS as $key=>$label): if ($key==='bulk' && ($input['kind']??'service')!=='institution') continue; ?><option value="<?= $key ?>" <?= ($input['arrangement']??'visit')===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select>
<?php endif; ?>
<?php if (($input['kind']??'service')!=='institution'): ?>
<label for="visit_count">Number of visits requested</label><input id="visit_count" name="visit_count" type="number" min="1" max="366" step="1" required value="<?= Security::escape($input['visit_count']??'1') ?>" aria-describedby="visit-count-help">
<p id="visit-count-help">Individual visit: 1. Weekly: visits per week. Monthly: visits per month. Long-term: total visits for the arrangement. Enter the visits you need; no package size is assumed.</p>
<?php $estimateRates=[]; foreach ($prices as $price) $estimateRates[(string)$price['service_id']][$price['tier']]=(int)$price['price_minor']; ?>
<?php endif; ?>
<label for="preferred_date">Preferred date (subject to confirmation)</label><input id="preferred_date" name="preferred_date" type="date" min="<?= date('Y-m-d',strtotime('tomorrow')) ?>" max="<?= date('Y-m-d',strtotime('+1 year')) ?>" required value="<?= Security::escape($input['preferred_date']??'') ?>">
</fieldset><fieldset data-care-step><legend>3. Contact and location</legend>
<label for="contact_name">Your name / authorised contact</label><input id="contact_name" name="contact_name" minlength="2" maxlength="100" required value="<?= Security::escape($input['contact_name']??'') ?>">
<label for="phone">Contact number</label><input id="phone" name="phone" type="tel" maxlength="25" required value="<?= Security::escape($input['phone']??'') ?>">
<label for="address">Visit location / organisation address</label><input id="address" name="address" minlength="8" maxlength="300" required value="<?= Security::escape($input['address']??'') ?>">
<label for="city">Town / city</label><input id="city" name="city" minlength="2" maxlength="100" required value="<?= Security::escape($input['city']??'') ?>"><label for="region">Region</label><select id="region" name="region"><option>Greater Accra</option></select>
<?php $institution=($input['kind']??'')==='institution'; ?>
<label for="details"><?= $institution?'Items and quantities required':'Anything else we should know about the arrangements?' ?></label>
<p id="details-help"><?= $institution?'For example: 20 boxes of examination gloves and 5 blood pressure monitors. Include preferred delivery arrangements.':'For example: please call my daughter before arriving, use the side entrance, or keep visits around the usual daily routine.' ?> Please leave out diagnoses, medication lists and medical records.</p>
<input id="details" name="details" maxlength="1500" aria-describedby="details-help" <?= ($input['kind']??'service')!=='service'?'required minlength="10"':'' ?> value="<?= Security::escape($input['details']??'') ?>"></fieldset><fieldset data-care-review hidden><legend>4. Review your request</legend><div data-review-content></div><p>No payment is taken when you send this request. Review the care team’s proposal in My Care before accepting and paying.</p></fieldset>
<div class="care-step-actions" hidden><button type="button" data-step-back>Back</button><button type="button" data-step-next>Review next step</button></div>
<button type="submit" data-care-submit>Send request — no payment now</button>
</div><aside class="care-summary">
<?php if (!$institution): ?><section class="notice" aria-label="Care cost estimate" data-care-estimate data-service="<?= (int)($selectedService['id']??0) ?>" data-rates="<?= Security::escape(json_encode($estimateRates,JSON_THROW_ON_ERROR)) ?>">
<h2>Your estimated cost</h2><p data-estimate-result aria-live="polite">Select a service, tier and number of visits to calculate your estimate. Without JavaScript, the calculated estimate is shown after submission.</p><p>Estimate based on visits and tier. Age, living arrangements and access details do not change the price. No payment is due until you review and accept the administrator’s proposal.</p></section><?php endif; ?>
<section class="notice" aria-labelledby="care-next-heading">
<h2 id="care-next-heading">Request first. Pay after review.</h2>
<p>Submitting this form is free and does not confirm a booking. We first check availability and the support requested.</p>
<?php if ($selectedService && ($input['kind']??'service')==='service'): ?>
<details><summary>Visit rates</summary><dl><?php foreach ($prices as $price): if ((int)$price['service_id']!==(int)$selectedService['id']) continue; ?><dt><?= Security::escape(CareService::TIERS[$price['tier']]) ?></dt><dd><?= Money::format((int)$price['price_minor']) ?> per individual visit</dd><?php endforeach; ?></dl></details>
<p>For recurring care, your estimate is the selected tier’s visit rate multiplied by your requested visit count. Weekly means visits per week; monthly means visits per month; long-term means the total visits requested. Final scope and availability require review.</p>
<?php else: ?><p>Your request requires a quotation. We will provide the proposed scope and total for you to review before any payment.</p><?php endif; ?>
<ol><li>Submit your preferred arrangements.</li><li>Check <a href="/care/bookings">Your care requests</a> for availability and the proposed price.</li><li>Accept the proposal, then complete test payment to confirm the booking.</li></ol>
<p>Updates appear in your account; automatic email and SMS updates are not enabled.</p>
</section>
<p><a href="/support">Need help with this request?</a></p></aside></div>
</form><script src="/assets/care-estimate.js" defer></script><script src="/assets/care-steps.js" defer></script><?php require dirname(__DIR__).'/shared/footer.php'; ?>
