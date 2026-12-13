<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: public experience routes, shared with navigation checks.
return static function (App\Core\Router $router,App\Controllers\ExperienceController $experience): void {
    foreach (['/find-care'=>'findCare','/care/service'=>'service','/care-plans'=>'plans','/organisations'=>'organisations','/about'=>'about','/support'=>'support','/contact'=>'support','/policies'=>'policies'] as $path=>$method) $router->add('GET',$path,[$experience,$method]);
};
