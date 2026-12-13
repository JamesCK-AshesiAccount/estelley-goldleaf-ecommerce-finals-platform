<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: public journey checks: no database network, payments or real customer data.
ob_start(); require dirname(__DIR__).'/bootstrap.php'; require __DIR__.'/support/CareTestDatabase.php';
use App\Core\Router; use App\Controllers\ExperienceController; use App\Services\CareGuide;
$checks=0;
function experienceCheck(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; echo 'PASS: '.$label.PHP_EOL; }
function captureExperience(callable $run): string { ob_start(); $run(); return ob_get_clean(); }
$_SESSION=[]; $_GET=[]; $db=careTestDatabase(); $controller=new ExperienceController($db); $router=new Router(); $register=require dirname(__DIR__).'/routes/experience.php'; $register($router,$controller);
foreach (CareGuide::SERVICES as $slug=>$guide) {
    $q=$db->prepare('INSERT INTO estelley.care_services(slug,name,description) VALUES(?,?,?)'); $q->execute([$slug,$guide['name'],$guide['summary']]); $id=(int)$db->lastInsertId();
    $q=$db->prepare('INSERT INTO estelley.care_prices VALUES(?,?,?)'); $q->execute([$id,'essential',20000]);
    $_GET=['slug'=>$slug,'for'=>'parent']; http_response_code(200); $html=captureExperience(fn()=>$router->dispatch('GET','/care/service'));
    experienceCheck(http_response_code()===200&&str_contains($html,$guide['name'])&&str_contains($html,'GHS 200.00'),'Public service page shows the selected care and server rate: '.$slug);
    experienceCheck(str_contains($html,'service_slug='.$slug)&&str_contains($html,'booking_for=parent'),'Service booking retains selection and loved-one context: '.$slug);
}
foreach (['../.env',['invalid'],'unknown'] as $slug) { $_GET=['slug'=>$slug]; http_response_code(200); captureExperience(fn()=>$controller->service()); experienceCheck(http_response_code()===404,'Invalid service input gets a helpful 404'); }
$db->exec('UPDATE estelley.care_services SET active=false'); $_GET=['slug'=>'elderly-care']; http_response_code(200); $html=captureExperience(fn()=>$controller->service()); experienceCheck(http_response_code()===404&&!str_contains($html,'Arrange elderly'),'Hidden service is not advertised as bookable');
foreach (['/find-care','/care-plans','/organisations','/about','/support','/contact','/policies'] as $path) {
    $_GET=[]; http_response_code(200); $html=captureExperience(fn()=>$router->dispatch('GET',$path));
    experienceCheck(http_response_code()===200&&str_contains($html,'<h1>')&&str_contains($html,'Contact &amp; support'),'Navigation destination renders with shared support footer: '.$path);
}
foreach (['nursing'=>'home-nursing','daily'=>'elderly-care','organising'=>'medical-coordination','appointment'=>'appointment-accompaniment'] as $need=>$slug) {
    $_GET=['need'=>$need,'for'=>'parent']; $html=captureExperience(fn()=>$controller->findCare());
    experienceCheck(str_contains($html,'slug='.$slug)&&str_contains($html,'for=parent'),'Non-clinical discovery preserves the next service and recipient context: '.$need);
}
$_GET=['need'=>'unsure','for'=>'parent']; $html=captureExperience(fn()=>$controller->findCare()); experienceCheck(str_contains($html,'kind=personalised')&&str_contains($html,'booking_for=parent'),'Unsure customer gets a personalised request route');
$_GET=['need'=>['bad'],'for'=>['bad']]; $html=captureExperience(fn()=>$controller->findCare()); experienceCheck(!str_contains($html,'Array'),'Malformed discovery input does not leak or break rendering');
$title='Home test'; $featuredProducts=[]; $html=captureExperience(function() use ($title,$featuredProducts) { require dirname(__DIR__).'/app/Views/foundation.php'; });
experienceCheck(substr_count($html,'class="home-service-tile"')===4&&str_contains($html,'href="/find-care">Find your care'),'Homepage separates service exploration from guided discovery');
experienceCheck(str_contains($html,'The art of care')&&!str_contains($html,'Healthcare, made personal.')&&!str_contains($html,'gold-eyebrow')&&!str_contains($html,'A considered beginning')&&!str_contains($html,'A clear next step.'),'Homepage removes repeated marketing section formula');
experienceCheck(substr_count($html,'viewBox="730 103 806 539"')===1,'Hero photograph is not repeated in a second section');
experienceCheck(substr_count($html,'aria-label="AI contribution declaration"')===1 && str_contains($html,'AI-assisted 55%') && str_contains($html,'Student contribution 45%'),'Homepage includes one top-level declaration with student-reported design estimates');
experienceCheck(str_contains($html,'home-project-note')&&!str_contains($html,'Development demonstration · Greater Accra'),'Homepage has one project notice rather than footer repeats');
experienceCheck(str_contains($html,'class="mobile-navigation"')&&str_contains($html,'class="care-menu"'),'Shared navigation provides accessible native menus');
$featuredProducts=[
 ['id'=>1,'slug'=>'demo-blood-pressure-monitor','name'=>'Fictional monitor','price_minor'=>10000,'is_demo'=>true,'image_filename'=>'fixture.jpg'],
 ['id'=>2,'slug'=>'fictional-thermometer','name'=>'Fictional thermometer','price_minor'=>10000,'is_demo'=>true,'image_filename'=>'fixture.jpg'],
 ['id'=>3,'slug'=>'fictional-no-photo','name'=>'Fictional item','price_minor'=>10000,'is_demo'=>true,'image_filename'=>null],
];
$html=captureExperience(function() use ($title,$featuredProducts) { require dirname(__DIR__).'/app/Views/foundation.php'; });
experienceCheck(!str_contains($html,'src="/product-image?id=1"')&&str_contains($html,'src="/product-image?id=2"'),'Known watermarked demo image excluded without hiding other product photos');
experienceCheck(substr_count($html,'Image coming soon')===2,'Missing or unreviewed homepage product photos have consistent placeholders');
echo "Completed $checks experience checks. No external service called.".PHP_EOL; ob_end_flush();
