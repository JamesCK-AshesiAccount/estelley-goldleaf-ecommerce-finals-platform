<?php
// I used AI explanations and suggestions to help with this part: homepage edit: fewer sections, service-specific routes and clear next steps.
use App\Core\{Security,Money};
$homepage=true; require __DIR__.'/catalogue/header.php';
$cards=[
 ['elderly-care','Elderly care','Everyday support and companionship at home.','366 710 270 175'],
 ['home-nursing','Home nursing','Request a nursing visit at home.','653 710 269 175'],
 ['medical-coordination','Medical coordination','Help organising consultations and care arrangements.','939 710 266 175'],
 ['appointment-accompaniment','Medical accompaniment','Support getting to and attending appointments.','1219 710 270 175'],
];
?>
<section class="home-hero home-hero-edited" aria-labelledby="hero-title">
    <div class="hero-art" aria-hidden="true"><svg viewBox="730 103 806 539" preserveAspectRatio="xMidYMid slice"><image href="/assets/images/approved-care-reference.png" width="1536" height="1024"/></svg></div>
    <div class="hero-copy"><p class="home-hero-slogan">The art of care</p><h1 id="hero-title">A little more care.<br><em>A lot more life.</em></h1><p class="hero-description">Home nursing, elderly care and support with medical appointments in Greater Accra. For you, or someone you love.</p><div class="hero-actions"><a class="brand-button" href="/find-care">Find your care</a><a class="text-link" href="#our-care">Explore our services</a></div></div>
</section>
<section id="our-care" class="home-edited-section home-care-reference" aria-labelledby="care-title">
    <div class="home-section-intro"><h2 id="care-title">Find the care<br> that fits.</h2><p>A nursing visit, everyday help at home or support at an appointment. Start with what you need.</p></div>
    <div class="home-service-grid"><?php foreach ($cards as [$slug,$name,$description,$crop]) require __DIR__.'/shared/home-service-card.php'; ?></div>
    
    <div class="home-inline-help"><h2><em>Not sure which service fits?</em></h2><a class="brand-button" href="/find-care">Help me choose <span aria-hidden="true">→</span></a></div>
</section>
<section id="care-plans" class="home-edited-section home-request-section" aria-labelledby="process-title">
    <div class="home-process-heading"><p class="home-process-label">How requests work</p><h2 id="process-title">Care in three <em>easy steps.</em></h2></div>
    <ol class="home-process-cards">
    <?php $requestSteps=[
        ['Tell us what you need','Choose the care, location and preferred time. Request one visit or ongoing support.'],
        ['Review the details','We review your request and availability. See the proposed care, schedule and final price in My Care before deciding.'],
        ['Accept, pay and track','Happy with the proposal? Accept and pay, then follow your booking status in My Care. Test payments only.'],
    ]; foreach ($requestSteps as $index=>[$stepTitle,$stepDescription]) require __DIR__.'/shared/home-request-step.php'; ?>
    </ol>
    <div class="home-process-actions"><a class="brand-button" href="/find-care">Find your care</a><a class="text-link" href="/care-plans">Explore care plans</a><p>No payment is due when you send your request.</p></div>
</section>
<section id="care-from-abroad" class="home-edited-section home-arranging-section" aria-labelledby="abroad-title">
    <div><h2 id="abroad-title">Abroad, but still there for them.</h2><p>Arrange care for a loved one in Greater Accra, wherever you are. Review the proposal and pay from your own account.</p><p class="home-abroad-privacy">Manage bookings in My Care. Clinical updates and medical records are not available here.</p><a class="brand-button" href="/find-care?for=parent">Arrange care for a loved one</a></div>
</section>
<section class="home-edited-section home-organisations-section" aria-label="Organisation enquiries">
    <aside class="home-organisation-note"><h3>For hospitals and organisations</h3><p>Equipment supplies, bulk orders, care referrals or partnerships—tell us what your organisation needs.</p><a class="text-link" href="/organisations">Discuss your requirements</a></aside>
</section>
<section class="home-edited-section home-equipment-section" aria-labelledby="equipment-title">
    <div class="home-equipment-heading"><div><h2 id="equipment-title">Home Healthcare Essentials</h2><p>Medical equipment and everyday care supplies for home. Explore the range and check availability before you order.</p></div><a class="text-link" href="/shop">Browse the shop</a></div>
    <?php if ($featuredProducts): ?><div class="home-equipment-grid"><?php foreach ($featuredProducts as $product):
        // This known demo listing used a watermarked source. Await a reviewed replacement.
        $photoApproved=($product['image_filename']??null)&&$product['slug']!=='demo-blood-pressure-monitor';
        require __DIR__.'/shared/home-equipment-card.php';
    endforeach; ?></div><?php endif; ?>
    
</section>
<?php require __DIR__.'/shared/footer.php'; ?>
