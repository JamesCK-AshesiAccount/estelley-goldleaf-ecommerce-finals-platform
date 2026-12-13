<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database,Security};
use App\Models\CareRepository;
use App\Services\CareGuide;

// I used AI explanations and suggestions to help with this part: read-only discovery/content pages. No health assessment or clinical recommendations.
final class ExperienceController
{
    public function __construct(private ?\PDO $db=null) {}
    private function render(string $view,array $data): void { extract($data,EXTR_SKIP); require dirname(__DIR__).'/Views/experience/'.$view.'.php'; }
    public function service(): void
    {
        $slug=$_GET['slug']??null;
        if (!is_string($slug)||!isset(CareGuide::SERVICES[$slug])) { http_response_code(404); $this->render('unavailable',['title'=>'Service not found','heading'=>'We could not find that care option.']); return; }
        $guide=CareGuide::SERVICES[$slug]; $this->db??=Database::connect(); $model=new CareRepository($this->db); $service=null;
        foreach ($model->services() as $candidate) if ($candidate['slug']===$slug) $service=$candidate;
        if (!$service) { http_response_code(404); $this->render('unavailable',['title'=>'Service being prepared','heading'=>'This care option is not currently listed.']); return; }
        $prices=[]; if ($service) foreach ($model->prices() as $price) if ((int)$price['service_id']===(int)$service['id']) $prices[]=$price;
        $this->render('service',['title'=>$guide['name'].' — Estelley Goldleaf','guide'=>$guide,'slug'=>$slug,'service'=>$service,'prices'=>$prices]);
    }
    public function findCare(): void
    {
        $need=is_string($_GET['need']??null)?$_GET['need']:'';
        $for=is_string($_GET['for']??null)&&in_array($_GET['for'],['self','parent','spouse','relative','client'],true)?$_GET['for']:'';
        $slug=CareGuide::recommendation($need);
        $this->render('discovery',['title'=>'Find your care — Estelley Goldleaf','need'=>$need,'for'=>$for,'slug'=>$slug]);
    }
    public function plans(): void { $this->page('plans','Care arrangements'); }
    public function organisations(): void { $this->page('organisations','For organisations'); }
    public function about(): void { $this->page('about','About Estelley Goldleaf'); }
    public function support(): void { $this->page('support','How can we help?'); }
    public function policies(): void { $this->page('policies','Before you proceed'); }
    private function page(string $page,string $heading): void { $this->render('page',['page'=>$page,'heading'=>$heading,'title'=>$heading.' — Estelley Goldleaf']); }
}
