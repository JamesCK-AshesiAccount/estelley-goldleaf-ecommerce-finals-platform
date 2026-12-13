<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: route map. All writes keep the normal CSRF guard.
return static function(App\Core\Router $router,App\Controllers\CareController $care): void {
    foreach (['/care'=>'services','/care/request'=>'form','/care/bookings'=>'bookings','/care/booking'=>'show','/admin/care'=>'adminBookings','/admin/care/request'=>'adminShow'] as $path=>$method) $router->add('GET',$path,[$care,$method]);
    foreach (['/care/request'=>'create','/care/accept'=>'accept','/care/cancel'=>'cancel','/admin/care/respond'=>'respond'] as $path=>$method) $router->add('POST',$path,[$care,$method]);
};
