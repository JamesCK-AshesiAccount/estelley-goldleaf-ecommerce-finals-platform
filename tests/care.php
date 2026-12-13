<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: service and quote tests. The gateway is fake; all fixtures are fictional.
ob_start(); require dirname(__DIR__).'/bootstrap.php'; require __DIR__.'/support/CareTestDatabase.php';
use App\Core\{Config,Database,Security,Router,ValidationException};
use App\Models\{UserRepository,CareRepository,OrderRepository,PaymentRepository,AdminRepository};
use App\Services\{CareService,ReservationService,PaymentGateway,PaymentService,AdminService};
use App\Controllers\CareController;
final class CareFakeGateway implements PaymentGateway
{
    public array $data=[];
    public function initialize(array $payload): array { return ['reference'=>$payload['reference'],'authorization_url'=>'https://checkout.paystack.com/fictional-care-test']; }
    public function verify(string $reference): array { return $this->data; }
}
$checks=0; $users=[]; $serviceIds=[]; $failed=false;
function check(bool $condition,string $label): void { global $checks; if (!$condition) throw new RuntimeException('FAIL: '.$label); ++$checks; echo 'PASS: '.$label.PHP_EOL; }
function rejected(callable $action): bool { try { $action(); } catch (ValidationException $error) { return true; } return false; }
function rendered(callable $action): string { ob_start(); $action(); return ob_get_clean(); }
session_save_path(sys_get_temp_dir()); Security::startSession(); $postgres=in_array('--postgres',$argv,true);
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'),['local','testing'],true)) throw new RuntimeException('Use a development database.');
        $db=Database::connect(); $q=$db->prepare('SELECT to_regclass(:name)'); $q->execute(['name'=>'estelley.care_requests']);
        if (!$q->fetchColumn()) throw new RuntimeException('Apply migrations through 007 first. No fixtures created.');
        $db->query('SELECT requested_visits,estimate_rate_minor,estimated_total_minor FROM estelley.care_requests LIMIT 0');
    } else $db=careTestDatabase();
    $tag='care-test-'.bin2hex(random_bytes(6)); $userRepo=new UserRepository($db);
    for($i=0;$i<3;++$i) $users[]=(int)$userRepo->createCustomer('Fictional care tester',$tag.'-'.$i.'@example.test',password_hash('Fictional password!',PASSWORD_BCRYPT,['cost'=>4]))['id'];
    $q=$db->prepare("UPDATE estelley.users SET role='admin' WHERE id=?"); $q->execute([$users[2]]);
    $q=$db->prepare('INSERT INTO estelley.care_services (slug,name,description,active) VALUES (:slug,:name,:description,:active) RETURNING id');
    foreach([true,false] as $active) {
        $q->bindValue(':slug',$tag.($active?'-active':'-hidden')); $q->bindValue(':name','Fictional care visit'); $q->bindValue(':description','Demonstration service only.'); $q->bindValue(':active',$active,PDO::PARAM_BOOL);
        $q->execute(); $serviceIds[]=(int)$q->fetchColumn(); $q->closeCursor();
    }
    $q=$db->prepare('INSERT INTO estelley.care_prices (service_id,tier,price_minor) VALUES (:service,:tier,:price)');
    foreach(['essential'=>10000,'signature'=>20000,'goldleaf_private'=>30000] as $tier=>$price) $q->execute(['service'=>$serviceIds[0],'tier'=>$tier,'price'=>$price]);
    $service=new CareService($db); $repository=new CareRepository($db); $orders=new OrderRepository($db); $reservations=new ReservationService($db);
    $baseline=(new AdminRepository($db))->dashboard();
    $input=['kind'=>'service','organisation'=>'','service_id'=>(string)$serviceIds[0],'tier'=>'essential','arrangement'=>'visit','preferred_date'=>date('Y-m-d',strtotime('+2 days')),
        'contact_name'=>'Fictional contact','phone'=>'0200000000','address'=>'Fictional demonstration address','city'=>'Accra','region'=>'Greater Accra','details'=>'Non-medical logistics only.','price_minor'=>'1'];
    foreach (['visit'=>1,'weekly'=>4,'monthly'=>12,'long_term'=>60] as $arrangement=>$visits) {
        $estimateRef=$service->request($users[0],array_replace($input,['arrangement'=>$arrangement,'visit_count'=>(string)$visits,'estimated_total_minor'=>'1','estimate_rate_minor'=>'1']));
        $snapshot=$repository->one($estimateRef,$users[0]);
        check((int)$snapshot['estimated_total_minor']===$visits*10000 && (int)$snapshot['requested_visits']===$visits,'Estimate uses server tier rate and requested visits, ignoring submitted money: '.$arrangement);
    }
    foreach (['0','367','1.5','-1',['invalid']] as $visits) check(rejected(fn()=>$service->request($users[0],array_replace($input,['arrangement'=>'weekly','visit_count'=>$visits]))),'Invalid estimate visit count rejected');
    $lovedRef=$service->request($users[0],array_replace($input,['kind'=>'personalised','service_id'=>'','booking_for'=>'parent','recipient_name'=>'Fictional Parent']));
    check(str_contains($repository->one($lovedRef,$users[0])['details'],'Fictional Parent'),'Personalised request preserves recipient without pretending payer has clinical access');
    check(rejected(fn()=>$service->request($users[0],array_replace($input,['kind'=>'institution','organisation'=>'Fictional Clinic','topic'=>['bad']]))),'Institution enquiry topic rejects arrays');
    $businessRef=$service->request($users[0],array_replace($input,['kind'=>'institution','organisation'=>'Fictional Clinic','topic'=>'partnership']));
    check(str_contains($repository->one($businessRef,$users[0])['details'],'Care partnership'),'Organisational enquiry preserves its specific purpose');
    $reference=$service->request($users[0],$input); $r=$repository->one($reference,$users[0]);
    foreach (['requested'=>'nothing to pay yet','available'=>'not confirmed until payment is verified','quoted'=>'No payment is taken by accepting alone','accepted'=>'payment deadline','confirmed'=>'test payment has been verified'] as $state=>$expected) {
        $progress=\App\Services\CareProgress::message(array_replace($r,['display_status'=>$state,'valid_until'=>time()+3600,'confirmed_start'=>time()+3600]));
        check(str_contains($progress[1],$expected),'Customer next-step explanation matches state: '.$state);
    }
    $progress=\App\Services\CareProgress::message(array_replace($r,['display_status'=>'accepted','payment_state'=>'review']));
    check(str_contains($progress[1],'Do not pay again'),'Payment review tells customer not to pay twice');
    $progress=\App\Services\CareProgress::message(array_replace($r,['display_status'=>'quoted','valid_until'=>time()-1,'confirmed_start'=>time()+3600]));
    check($progress[0]==='Proposal expired','Expired proposal does not invite payment');
    check($r['status']==='requested' && (int)$r['standard_price_minor']===10000,'Individual visit records the server price and starts unconfirmed');
    foreach(['signature'=>20000,'goldleaf_private'=>30000] as $tier=>$price) {
        $tierRef=$service->request($users[0],array_replace($input,['tier'=>$tier]));
        check((int)$repository->one($tierRef,$users[0])['standard_price_minor']===$price,'Tier visit uses its own server-held demonstration price');
    }
    check($repository->one($reference,$users[1])===null,'Another customer cannot read a care request');
    check(rejected(fn()=>$service->accept($users[0],$reference,1)),'Customer cannot pay before administrator availability review');
    $response=['action'=>'available','proposal'=>'Demonstration availability, subject to the stated scope.','confirmed_start'=>date('Y-m-d',strtotime('+3 days')).'T14:00'];
    check(rejected(fn()=>$service->respond($users[1],$reference,1,$response)),'Customer cannot confirm availability or issue a quote');
    $service->respond($users[2],$reference,1,$response);
    check($repository->one($reference,$users[0])['display_status']==='available','Administrator confirms availability for customer review');
    check((int)$repository->one($reference,$users[0])['reviewed_by']===$users[2],'Availability and quotation decisions record the reviewing administrator');
    check(rejected(fn()=>$service->respond($users[2],$reference,1,$response)),'Stale administrator response cannot overwrite a newer proposal');
    check(rejected(fn()=>$service->accept($users[1],$reference,2)),'Another customer cannot accept the proposal');
    check(rejected(fn()=>$service->accept($users[0],$reference,1)),'Customer must accept the displayed current proposal version');
    $orderRef=$service->accept($users[0],$reference,2); $order=$orders->forCustomer($orderRef,$users[0]);
    check($order['kind']==='service'&&(int)$order['total_minor']===10000&&(int)$order['delivery_fee_minor']===0,'Accepted visit creates a priced service order without a product delivery fee');
    check(!$orders->items((int)$order['id']),'Service order does not fabricate physical stock items');
    check($service->accept($users[0],$reference,1)===$orderRef,'Repeated acceptance returns one existing order');
    check($repository->one($reference,$users[0])['display_status']==='accepted','Acceptance alone does not confirm a booking');
    $fake=new CareFakeGateway(); $paymentService=new PaymentService($db,$fake); $paymentRepo=new PaymentRepository($db);
    $paymentService->start($orderRef,$users[0]); $payment=$paymentRepo->forOrder((int)$order['id']);
    $fake->data=['reference'=>$payment['reference'],'domain'=>'test','currency'=>'GHS','amount'=>10000,'customer'=>['email'=>$payment['email']],'status'=>'pending','id'=>random_int(1000000,2000000000)];
    $paymentService->verify($payment['reference']);
    check($repository->one($reference,$users[0])['display_status']==='accepted','Pending payment does not confirm a booking');
    $fake->data['status']='success'; $paymentService->verify($payment['reference']);
    check($repository->one($reference,$users[0])['display_status']==='confirmed','Verified test payment confirms the linked care booking');
    $sales=(new AdminRepository($db))->dashboard();
    check((int)$sales['care_revenue']-(int)$baseline['care_revenue']===10000&&(int)$sales['product_revenue']===(int)$baseline['product_revenue'],'Care revenue is separate from product sales');
    check(rejected(fn()=>(new AdminService($db))->fulfill($users[2],$orderRef,'unfulfilled','processing')),'Care orders cannot use product dispatch controls');
    $weekly=$service->request($users[0],array_replace($input,['arrangement'=>'weekly']));
    check($repository->one($weekly,$users[0])['standard_price_minor']===null,'Weekly arrangements do not invent visit counts or package prices');
    check(rejected(fn()=>$service->respond($users[2],$weekly,1,$response)),'Recurring arrangements require a quotation');
    $quote=array_replace($response,['action'=>'quote','quoted_price'=>'1250.00']); $service->respond($users[2],$weekly,1,$quote);
    $service->respond($users[2],$weekly,2,array_replace($quote,['quoted_price'=>'1400.00']));
    check(rejected(fn()=>$service->accept($users[0],$weekly,2)),'A revised quote requires fresh customer acceptance');
    $quoteOrder=$orders->forCustomer($service->accept($users[0],$weekly,3),$users[0]);
    check($quoteOrder['kind']==='quotation'&&(int)$quoteOrder['total_minor']===140000,'Accepted quotation uses the current server-issued total');
    $reservations->cancel($quoteOrder['reference'],$users[0]);
    check($repository->one($weekly,$users[0])['display_status']==='cancelled','Unpaid care order cancellation works without stock rows');
    $institution=$service->request($users[0],array_replace($input,['kind'=>'institution','service_id'=>'','organisation'=>'Fictional Hospital','arrangement'=>'bulk','details'=>'Request for 100 fictional supply packs.']));
    check($repository->one($institution,$users[0])['standard_price_minor']===null,'Institutional bulk enquiry enters quotation review');
    $service->respond($users[2],$institution,1,array_replace($quote,['quoted_price'=>'2500.00']));
    $institutionOrder=$orders->forCustomer($service->accept($users[0],$institution,2),$users[0]);
    check($institutionOrder['kind']==='quotation'&&(int)$institutionOrder['total_minor']===250000&&!$orders->items((int)$institutionOrder['id']),'Institution accepts a server-issued bulk quote without invented SKU inventory lines');
    check(rejected(fn()=>$service->request($users[0],array_replace($input,['kind'=>'institution','organisation'=>'']))),'Institutional enquiry requires an organisation name');
    $personal=$service->request($users[0],array_replace($input,['kind'=>'personalised','service_id'=>'','arrangement'=>'long_term','details'=>'<script>alert(1)</script> Fictional support logistics.']));
    $service->respond($users[2],$personal,1,$quote); $r=$repository->one($personal,$users[0]);
    $q=$db->prepare('UPDATE estelley.care_requests SET valid_until=:time WHERE id=:id'); $q->execute(['time'=>time()-1,'id'=>$r['id']]);
    check(rejected(fn()=>$service->accept($users[0],$personal,2)),'Expired quotation cannot be accepted');
    $withdraw=$service->request($users[0],$input);
    check(rejected(fn()=>$service->cancel($users[1],$withdraw)),'Another customer cannot withdraw the request');
    $service->cancel($users[0],$withdraw); check($repository->one($withdraw,$users[0])['status']==='cancelled','Owner may withdraw a request before acceptance');
    foreach([['preferred_date'=>'2026-02-30'],['preferred_date'=>"2026-12-20\0"],['tier'=>'admin'],['region'=>'Ashanti'],['phone'=>'bad'],['contact_name'=>['bad']],['service_id'=>(string)$serviceIds[1]]] as $bad) check(rejected(fn()=>$service->request($users[0],array_replace($input,$bad))),'Invalid request fields or inactive service are rejected');
    $controller=new CareController($db); $router=new Router(); $register=require dirname(__DIR__).'/routes/care.php'; $register($router,$controller);
    $_SESSION['user_id']=$users[0]; $_POST=[]; $_GET=[];
    rendered(fn()=>$router->dispatch('POST','/care/request')); check(http_response_code()===403,'Care request creation requires CSRF');
    $_POST=['_token'=>Security::csrfToken()];
    foreach(['GET'=>['/admin/care','/admin/care/request'],'POST'=>['/admin/care/respond']] as $method=>$paths) foreach($paths as $path) { rendered(fn()=>$router->dispatch($method,$path)); check(http_response_code()===403,'Customer denied '.$method.' '.$path); }
    $_SESSION['user_id']=$users[1]; $_GET=['reference'=>$personal]; rendered(fn()=>$controller->show()); check(http_response_code()===404,'Care detail handler hides another customer request');
    $_SESSION['user_id']=$users[0]; $_GET=['reference'=>$personal]; $page=rendered(fn()=>$controller->show());
    check(str_contains($page,'&lt;script&gt;')&&!str_contains($page,'<script>alert'),'Care request details are escaped in HTML');
    // Canonical slugs are reserved by real demo listings; exercise profiles only in isolation.
    if (!$postgres) {
    foreach (['elderly-care'=>'care_routine','home-nursing'=>'visit_window','medical-coordination'=>'coordination_goal','appointment-accompaniment'=>'appointment_facility'] as $slug=>$field) {
        $q=$db->prepare('UPDATE estelley.care_services SET slug=? WHERE id=?'); $q->execute([$slug,$serviceIds[0]]);
        $_GET=['service_slug'=>$slug]; $page=rendered(fn()=>$controller->form());
        check(str_contains($page,'name="'.$field.'"') && !str_contains($page,'<select id="service_id"') && str_contains($page,'Request fictional care visit'),'Selected service has its own heading, logistics and fixed service identity: '.$slug);
        $specific=$service->request($users[0],array_replace($input,[$field=>($field==='visit_window'?'06:00':'Fictional logistics')]));
        check(str_contains($repository->one($specific,$users[0])['details'],$field==='visit_window'?'6:00 am':'Fictional logistics'),'Service-specific logistics reach the saved request: '.$slug);
        check(rejected(fn()=>$service->request($users[0],array_replace($input,[$field=>['invalid']]))),'Service-specific array input rejected: '.$slug);
    }
    $q=$db->prepare('UPDATE estelley.care_services SET slug=? WHERE id=?'); $q->execute(['elderly-care',$serviceIds[0]]);
    foreach (['06:00','12:00','18:00'] as $time) {
        $ref=$service->request($users[0],array_replace($input,['visit_window'=>$time,'patient_age'=>'78','living_status'=>'couple','booking_for'=>'parent','support_focus'=>'family_respite']));
        $saved=$repository->one($ref,$users[0])['details'];
        check(str_contains($saved,'78')&&str_contains($saved,'spouse / partner')&&str_contains($saved,\App\Services\CareFormProfile::options('visit_window')[$time]),'Age, living arrangement and valid visit time saved: '.$time);
    }
    foreach ([['visit_window'=>'05:30'],['visit_window'=>'18:30'],['visit_window'=>'06:15'],['patient_age'=>'121'],['patient_age'=>'-1'],['patient_age'=>'7.5'],['living_status'=>'forged'],['booking_for'=>'forged'],['support_focus'=>'forged']] as $invalid) {
        check(rejected(fn()=>$service->request($users[0],array_replace($input,$invalid))),'Server rejects invalid time, age or care option: '.array_key_first($invalid));
    }
    $_GET=['service'=>(string)$serviceIds[0]]; $page=rendered(fn()=>$controller->form());
    check(str_contains($page,'value="06:00"')&&str_contains($page,'value="18:00"')&&!str_contains($page,'value="18:30"')&&str_contains($page,'name="living_status"'),'Care form renders bounded time choices and living arrangements');
    $q=$db->prepare('UPDATE estelley.care_services SET slug=? WHERE id=?'); $q->execute([$tag.'-active',$serviceIds[0]]);
    }
    $_GET=['service'=>(string)$serviceIds[0]]; rendered(fn()=>$controller->form());
    $key=$_SESSION['care_form_key']; $_POST=$input+['_token'=>Security::csrfToken(),'request_key'=>$key];
    $q=$db->prepare('SELECT COUNT(*) FROM estelley.care_requests WHERE user_id=?'); $q->execute([$users[0]]); $before=(int)$q->fetchColumn(); $q->closeCursor();
    rendered(fn()=>$router->dispatch('POST','/care/request')); rendered(fn()=>$router->dispatch('POST','/care/request'));
    $q->execute([$users[0]]); check((int)$q->fetchColumn()===$before+1,'Repeated browser submission creates one care request'); $q->closeCursor();
    $disabled=$db->prepare("UPDATE estelley.users SET status='disabled' WHERE id=?"); $disabled->execute([$users[2]]);
    check(rejected(fn()=>$service->respond($users[2],$institution,1,$quote)),'Disabled administrator cannot issue a quotation');
    unset($_SESSION['user_id']); rendered(fn()=>$controller->bookings()); check(http_response_code()===303,'Guest care management requires login');
    echo "Completed {$checks} care/quotation checks on ".($postgres?'PostgreSQL':'isolated SQLite').". Fake gateway; no Paystack API call made.\n";
} catch(Throwable $error) {
    $failed=true; if(isset($db)&&$db->inTransaction()) $db->rollBack();
    fwrite(STDERR,$error instanceof PDOException?"Care test failed (PDOException). Check migration 006 and private configuration.\n":$error->getMessage()."\n");
} finally {
    if(isset($db)&&$users) {
        try {
            $db->beginTransaction();
            foreach($users as $id) foreach(['DELETE FROM estelley.care_requests WHERE user_id=?','DELETE FROM estelley.payment_events WHERE payment_reference IN (SELECT p.reference FROM estelley.payments p JOIN estelley.orders o ON o.id=p.order_id WHERE o.user_id=?)',
                'DELETE FROM estelley.payments WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id=?)','DELETE FROM estelley.order_items WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id=?)','DELETE FROM estelley.orders WHERE user_id=?'] as $sql) { $q=$db->prepare($sql); $q->execute([$id]); }
            foreach($serviceIds as $id) { $q=$db->prepare('DELETE FROM estelley.care_prices WHERE service_id=?'); $q->execute([$id]); $q=$db->prepare('DELETE FROM estelley.care_services WHERE id=?'); $q->execute([$id]); }
            foreach($users as $id) { $q=$db->prepare('DELETE FROM estelley.users WHERE id=?'); $q->execute([$id]); }
            $db->commit(); echo "Fictional care/quotation fixtures removed.\n";
        } catch(Throwable $error) { if($db->inTransaction()) $db->rollBack(); $failed=true; fwrite(STDERR,"Care fixture cleanup failed. Inspect before retrying.\n"); }
    }
    $_SESSION=[]; session_destroy(); ob_end_flush();
}
exit($failed?1:0);
