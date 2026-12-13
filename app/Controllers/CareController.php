<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database,ValidationException};
use App\Models\CareRepository;
use App\Services\{AccountAccess,CareService,CartService};

// I used AI explanations and suggestions to help with this part: customer/admin care interfaces. Read ownership and write roles are enforced here.
final class CareController
{
    public function __construct(private ?\PDO $db=null) {}
    private function database(): \PDO { return $this->db??=Database::connect(); }
    private function model(): CareRepository { return new CareRepository($this->database()); }
    private function service(): CareService { return new CareService($this->database()); }
    private function account(bool $admin=false): ?array
    {
        header('Cache-Control: no-store'); $user=isset($_SESSION['user_id'])?AccountAccess::current($this->database()):null;
        if (!$user) { header('Location: /login',true,303); return null; }
        if ($admin&&$user['role']!=='admin') { http_response_code(403); echo 'Administrator access is required.'; return null; }
        return $user;
    }
    private function render(string $view,array $data): void
    {
        extract($data,EXTR_SKIP); $notice=$_SESSION['care_notice']??null; unset($_SESSION['care_notice']);
        require dirname(__DIR__).'/Views/care/'.$view.'.php';
    }
    public function services(): void
    {
        $this->render('services',['title'=>'Our care — Estelley Goldleaf','services'=>$this->model()->services(),'prices'=>$this->model()->prices()]);
    }
    public function form(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['after_login']='/care/request';
            // Keep only known form parameters, never an arbitrary return URL.
            $_SESSION['care_selection'] = array_intersect_key($_GET, array_flip(['service','service_slug','kind','booking_for','arrangement','topic']));
        }
        if (isset($_SESSION['user_id'], $_SESSION['care_selection'])) {
            $_GET = array_replace($_SESSION['care_selection'], $_GET);
            unset($_SESSION['care_selection']);
        }
        $user=$this->account(); if (!$user) return;
        if (isset($_GET['service_slug'])) {
            $match=null;
            if (is_string($_GET['service_slug'])) foreach ($this->model()->services() as $service) if ($service['slug']===$_GET['service_slug']) $match=$service;
            if (!$match) { http_response_code(404); echo 'This care service is not currently listed.'; return; }
            $_GET['service']=(string)$match['id'];
        }
        $_SESSION['care_form_key']=bin2hex(random_bytes(24));
        $input=['kind'=>is_string($_GET['kind']??null)&&in_array($_GET['kind'],['service','personalised','institution'],true)?$_GET['kind']:'service',
            'service_id'=>is_string($_GET['service']??null)?$_GET['service']:'','contact_name'=>$user['name']];
        foreach (['booking_for'=>array_keys(\App\Services\CareFormProfile::options('booking_for')),'arrangement'=>array_keys(CareService::ARRANGEMENTS),'topic'=>['supplies','bulk','referral','partnership']] as $field=>$allowed) {
            if (is_string($_GET[$field]??null)&&in_array($_GET[$field],$allowed,true)) $input[$field]=$_GET[$field];
        }
        $this->renderForm($user,[],$input);
    }
    private function renderForm(array $user,array $errors,array $input): void
    {
        foreach ($input as $key=>$value) if (!is_string($value)) $input[$key]='';
        $_SESSION['care_form_key']??=bin2hex(random_bytes(24));
        $services=$this->model()->services(); $selectedService=null;
        foreach ($services as $candidate) if ((string)$candidate['id']===($input['service_id']??'')) $selectedService=$candidate;
        if (($input['kind']??'service')==='service' && ($input['service_id']??'')!=='' && !$selectedService) {
            http_response_code(404); echo 'This care service is not currently listed.'; return;
        }
        $profile=($input['kind']??'service')==='institution'?[]:\App\Services\CareFormProfile::forSlug($selectedService['slug']??'');
        $heading=$selectedService ? 'Request '.lcfirst($selectedService['name']) : (($input['kind']??'')==='institution'?'Request a hospital or bulk quotation':'Request personalised care');
        $this->render('form',['title'=>$heading.' — Estelley Goldleaf','heading'=>$heading,'profile'=>$profile,'prices'=>$this->model()->prices(),'selectedService'=>$selectedService,'user'=>$user,'services'=>$services,'input'=>$input,'errors'=>$errors,'requestKey'=>$_SESSION['care_form_key']]);
    }
    public function create(): void
    {
        $user=$this->account(); if (!$user) return;
        $key=$_POST['request_key']??null;
        if (is_string($key)&&isset($_SESSION['care_created'][$key])) { $this->redirect($_SESSION['care_created'][$key]); return; }
        try {
            if (!is_string($key)||!preg_match('/^[a-f0-9]{48}$/D',$key)||!hash_equals($_SESSION['care_form_key']??'',$key)) throw new ValidationException(['form'=>'Reopen the request form before submitting.']);
            $reference=$this->service()->request((int)$user['id'],$_POST);
            $_SESSION['care_created'][$key]=$reference;
            while(count($_SESSION['care_created'])>5) array_shift($_SESSION['care_created']);
            unset($_SESSION['care_form_key']); $this->redirect($reference);
        } catch (ValidationException $error) { http_response_code(422); $this->renderForm($user,$error->errors,$_POST); }
    }
    public function bookings(): void
    {
        if (!isset($_SESSION['user_id'])) $_SESSION['after_login']='/care/bookings';
        $user=$this->account(); if (!$user) return;
        (new \App\Services\ReservationService($this->database()))->expire(null,(int)$user['id']);
        $this->render('list',['title'=>'Your care requests — Estelley Goldleaf','requests'=>$this->model()->forCustomer((int)$user['id']),'admin'=>false]);
    }
    public function adminBookings(): void
    {
        $user=$this->account(true); if (!$user) return;
        $this->render('list',['title'=>'Manage care & quotations — Estelley Goldleaf','requests'=>$this->model()->all(),'admin'=>true]);
    }
    public function show(): void { $this->detail(false); }
    public function adminShow(): void { $this->detail(true); }
    private function detail(bool $admin): void
    {
        $user=$this->account($admin); if (!$user) return;
        $reference=$_GET['reference']??null;
        if (!is_string($reference)||!preg_match('/^care-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); echo 'Care request not found.'; return; }
        $request=$this->model()->one($reference,$admin?null:(int)$user['id']);
        if (!$request) { http_response_code(404); echo 'Care request not found.'; return; }
        $this->render('request',['title'=>'Care request — Estelley Goldleaf','request'=>$request,'admin'=>$admin]);
    }
    public function respond(): void
    {
        $user=$this->account(true); if (!$user) return; $reference=$_POST['reference']??null;
        if (!is_string($reference)||!preg_match('/^care-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); return; }
        try { $version=CartService::productId($_POST['version']??null); $this->service()->respond((int)$user['id'],$reference,$version,$_POST); $_SESSION['care_notice']='Availability/quotation response saved for customer review.'; }
        catch (ValidationException $error) { $_SESSION['care_notice']=implode(' ',$error->errors); }
        $this->redirect($reference,true);
    }
    public function accept(): void
    {
        $user=$this->account(); if (!$user) return; $reference=$_POST['reference']??null;
        if (!is_string($reference)||!preg_match('/^care-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); return; }
        try { $order=$this->service()->accept((int)$user['id'],$reference,CartService::productId($_POST['version']??null)); header('Location: /order?'.http_build_query(['reference'=>$order]),true,303); }
        catch (ValidationException $error) { $_SESSION['care_notice']=implode(' ',$error->errors); $this->redirect($reference); }
    }
    public function cancel(): void
    {
        $user=$this->account(); if (!$user) return; $reference=$_POST['reference']??null;
        if (!is_string($reference)||!preg_match('/^care-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); return; }
        try { $this->service()->cancel((int)$user['id'],$reference); $_SESSION['care_notice']='Request withdrawn.'; }
        catch (ValidationException $error) { $_SESSION['care_notice']=implode(' ',$error->errors); }
        $this->redirect($reference);
    }
    private function redirect(string $reference,bool $admin=false): void { header('Location: '.($admin?'/admin/care/request':'/care/booking').'?'.http_build_query(['reference'=>$reference]),true,303); }
}
