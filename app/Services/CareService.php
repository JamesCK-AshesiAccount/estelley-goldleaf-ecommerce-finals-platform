<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Money,ValidationException};
use PDO;

// I used AI explanations and suggestions to help with this part: service requests and quotation acceptance. Prices always come from the server.
final class CareService
{
    public const TIERS=['essential'=>'Essential Care','signature'=>'Signature Care','goldleaf_private'=>'Goldleaf Private'];
    public const ARRANGEMENTS=['visit'=>'Individual visit','weekly'=>'Weekly arrangement','monthly'=>'Monthly arrangement','long_term'=>'Personalised long-term care','bulk'=>'Institutional bulk request'];
    public function __construct(private readonly PDO $db) {}
    private function lock(): string { return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql'?' FOR UPDATE':''; }
    private function user(int $id,bool $admin=false): void
    {
        $query=$this->db->prepare("SELECT role FROM estelley.users WHERE id=:id AND status='active'"); $query->execute(['id'=>$id]); $role=$query->fetchColumn();
        if (!$role || ($admin&&$role!=='admin')) throw new ValidationException(['form'=>'Your account is not authorised for this action.']);
    }
    private static function text(array $input,string $key): string { return is_string($input[$key]??null)?trim($input[$key]):''; }
    public function request(int $userId,array $input): string
    {
        $this->user($userId); $errors=[]; $data=[];
        foreach (['kind'=>20,'organisation'=>150,'tier'=>30,'arrangement'=>20,'preferred_date'=>10,'contact_name'=>100,'phone'=>25,'address'=>300,'city'=>100,'details'=>1500] as $key=>$max) {
            $data[$key]=self::text($input,$key);
            $raw=is_string($input[$key]??null)?$input[$key]:'';
            if ((isset($input[$key])&&!is_string($input[$key]))||mb_strlen($data[$key])>$max||preg_match('/[\x00-\x1f\x7f]/',$raw)) $errors[$key]='Please check '.str_replace('_',' ',$key).'.';
        }
        if (!in_array($data['kind'],['service','personalised','institution'],true)) $errors['kind']='Choose a valid request type.';
        if (!isset(self::TIERS[$data['tier']])||!isset(self::ARRANGEMENTS[$data['arrangement']])) $errors['tier']='Choose a care tier and arrangement.';
        if ($data['arrangement']==='bulk'&&$data['kind']!=='institution') $errors['arrangement']='Bulk requests are for organisations.';
        if ($data['kind']==='institution'&&mb_strlen($data['organisation'])<2) $errors['organisation']='Enter the organisation name.';
        foreach (['contact_name'=>2,'address'=>8,'city'=>2] as $key=>$min) if (mb_strlen($data[$key])<$min) $errors[$key]='Please complete '.str_replace('_',' ',$key).'.';
        if (!preg_match('/^\+?[0-9][0-9 ()-]{7,23}$/D',$data['phone'])||strlen(preg_replace('/[^0-9]/','',$data['phone']))<9) $errors['phone']='Enter a valid contact number.';
        $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$data['preferred_date']) ? \DateTimeImmutable::createFromFormat('!Y-m-d',$data['preferred_date']) : false;
        if (!$date||$date->format('Y-m-d')!==$data['preferred_date']||$date<new \DateTimeImmutable('tomorrow')||$date>new \DateTimeImmutable('+1 year')) $errors['date']='Choose a preferred date from tomorrow up to one year ahead.';
        if (($input['region']??null)!=='Greater Accra') $errors['region']='Initial coverage is Greater Accra.';
        $serviceId=null;
        if (self::text($input,'service_id')!=='') {
            try { $serviceId=CartService::productId($input['service_id']); } catch (ValidationException $error) { $errors['service']='Choose a valid service.'; }
        }
        if ($data['kind']==='service'&&$serviceId===null) $errors['service']='Choose a service.';
        if ($data['kind']!=='service'&&mb_strlen($data['details'])<10) $errors['details']='Describe the requested non-medical scope or bulk items in at least 10 characters.';
        if ($errors) throw new ValidationException($errors);
        $price=null; $visits=null; $rate=null; $estimate=null;
        if ($serviceId!==null) {
            $query=$this->db->prepare('SELECT s.id,s.slug,p.price_minor FROM estelley.care_services s LEFT JOIN estelley.care_prices p ON p.service_id=s.id AND p.tier=:tier WHERE s.id=:id AND s.active=true');
            $query->execute(['tier'=>$data['tier'],'id'=>$serviceId]); $service=$query->fetch();
            if (!$service) throw new ValidationException(['service'=>'This service is not currently listed.']);
            if ($data['kind']==='service'&&$data['arrangement']==='visit') $price=$service['price_minor'];
            if ($data['kind']!=='institution' && $data['arrangement']!=='bulk' && $service['price_minor']!==null) {
                $rawVisits=$input['visit_count']??'1';
                if (!is_string($rawVisits)||!preg_match('/^[1-9][0-9]{0,2}$/D',$rawVisits)||(int)$rawVisits>366) throw new ValidationException(['visit_count'=>'Enter between 1 and 366 visits.']);
                $visits=$data['arrangement']==='visit'?1:(int)$rawVisits;
                $rate=(int)$service['price_minor']; $estimate=$rate*$visits;
            }

        }
        if ($data['kind']!=='institution') {
            // Save service-specific logistics in the existing escaped request scope.
            foreach (CareFormProfile::forSlug($service['slug']??'') as $field=>$label) {
                $raw=$input[$field]??'';
                if (!is_string($raw)||mb_strlen($raw)>200||preg_match('/[\x00-\x1f\x7f]/',$raw)) throw new ValidationException([$field=>'Please check '.$label.'.']);
                $value=trim($raw);
                if (!CareFormProfile::valid($field,$value)) throw new ValidationException([$field=>'Choose a valid value for '.$label.'.']);
                $display=CareFormProfile::options($field)[$value]??$value;
                if ($value!=='') $data['details'].=($data['details']!==''?' | ':'').$label.': '.$display;
            }
            if (mb_strlen($data['details'])>1500) throw new ValidationException(['details'=>'Keep the combined scope and logistics within 1500 characters.']);
        } else {
            $topic=$input['topic']??'supplies';
            $topics=['supplies'=>'Equipment and supplies','bulk'=>'Bulk procurement','referral'=>'Patient care referral','partnership'=>'Care partnership'];
            if (!is_string($topic)||!isset($topics[$topic])) throw new ValidationException(['topic'=>'Choose an enquiry type.']);
            $data['details']='Enquiry: '.$topics[$topic].' | '.$data['details'];
            if (mb_strlen($data['details'])>1500) throw new ValidationException(['details'=>'Keep enquiry details within 1450 characters.']);
        }
        $reference='care-'.bin2hex(random_bytes(16));
        $query=$this->db->prepare('INSERT INTO estelley.care_requests (reference,user_id,service_id,kind,organisation,tier,arrangement,preferred_date,contact_name,phone,address,city,details,standard_price_minor,requested_visits,estimate_rate_minor,estimated_total_minor)
            VALUES (:reference,:user,:service,:kind,:organisation,:tier,:arrangement,:preferred_date,:contact_name,:phone,:address,:city,:details,:price,:visits,:rate,:estimate)');
        $query->execute(array_merge($data,['reference'=>$reference,'user'=>$userId,'service'=>$serviceId,'price'=>$price,'visits'=>$visits,'rate'=>$rate,'estimate'=>$estimate]));
        return $reference;
    }
    public function respond(int $admin,string $reference,int $version,array $input): void
    {
        $this->user($admin,true); $action=self::text($input,'action'); $proposal=self::text($input,'proposal');
        if (!in_array($action,['available','quote','decline'],true)||mb_strlen($proposal)<10||mb_strlen($proposal)>2000) throw new ValidationException(['proposal'=>'Choose an action and enter a non-medical proposal or explanation of 10–2000 characters.']);
        $start=null; $amount=null;
        if ($action!=='decline') {
            $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D',self::text($input,'confirmed_start')) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',self::text($input,'confirmed_start')) : false;
            if (!$date||$date->format('Y-m-d\TH:i')!==self::text($input,'confirmed_start')||$date<=new \DateTimeImmutable()||$date>new \DateTimeImmutable('+1 year')) throw new ValidationException(['date'=>'Confirm a future date and time, within one year.']);
            $start=$date->getTimestamp();
            if ($action==='quote') { $amount=Money::parse(self::text($input,'quoted_price')); if ($amount===null||$amount<1) throw new ValidationException(['price'=>'Enter a positive quotation total.']); }
        }
        $this->db->beginTransaction();
        try {
            $query=$this->db->prepare('SELECT * FROM estelley.care_requests WHERE reference=:reference'.$this->lock()); $query->execute(['reference'=>$reference]); $request=$query->fetch();
            if (!$request||!in_array($request['status'],['requested','available','quoted'],true)||(int)$request['version']!==$version) throw new ValidationException(['form'=>'This request changed or is no longer open. Refresh it.']);
            if ($action==='available'&&($request['kind']!=='service'||$request['arrangement']!=='visit'||$request['standard_price_minor']===null)) throw new ValidationException(['form'=>'This arrangement requires a quotation.']);
            $query=$this->db->prepare('UPDATE estelley.care_requests SET status=:status,proposal=:proposal,confirmed_start=:start,valid_until=:valid,quoted_price_minor=:price,reviewed_by=:reviewer,reviewed_at=:time,version=version+1 WHERE id=:id');
            $query->execute(['status'=>['available'=>'available','quote'=>'quoted','decline'=>'declined'][$action],'proposal'=>$proposal,'start'=>$start,
                'valid'=>$action==='decline'?null:min(time()+604800,$start),'price'=>$amount,'reviewer'=>$admin,'time'=>time(),'id'=>$request['id']]);
            $this->db->commit();
        } catch (\Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
    }
    public function accept(int $userId,string $reference,int $version): string
    {
        $this->user($userId); $this->db->beginTransaction();
        try {
            $query=$this->db->prepare('SELECT * FROM estelley.care_requests WHERE reference=:reference AND user_id=:user'.$this->lock()); $query->execute(['reference'=>$reference,'user'=>$userId]); $r=$query->fetch();
            if (!$r) throw new ValidationException(['form'=>'Care request not found.']);
            if ($r['status']==='accepted'&&$r['order_id']!==null) {
                $query=$this->db->prepare('SELECT reference FROM estelley.orders WHERE id=?'); $query->execute([$r['order_id']]); $existing=$query->fetchColumn(); $this->db->commit(); return $existing;
            }
            if (!in_array($r['status'],['available','quoted'],true)||(int)$r['version']!==$version||(int)$r['valid_until']<=time()||(int)$r['confirmed_start']<=time()) throw new ValidationException(['form'=>'Availability or quotation changed/expired. Review the latest request.']);
            $amount=(int)($r['status']==='quoted'?$r['quoted_price_minor']:$r['standard_price_minor']);
            if ($amount<1) throw new ValidationException(['price'=>'A valid price is required before acceptance.']);
            $orderRef='eg-'.bin2hex(random_bytes(16));
            $query=$this->db->prepare("INSERT INTO estelley.orders (user_id,reference,checkout_key,recipient_name,phone,address,city,region,delivery_notes,subtotal_minor,delivery_fee_minor,total_minor,expires_at,kind,order_summary)
                VALUES (:user,:reference,:key,:name,:phone,:address,:city,'Greater Accra','',:subtotal,0,:total,:expires,:kind,:summary) RETURNING id");
            $query->execute(['user'=>$userId,'reference'=>$orderRef,'key'=>hash('sha256','care:'.$reference),'name'=>$r['contact_name'],'phone'=>$r['phone'],'address'=>$r['address'],'city'=>$r['city'],
                'subtotal'=>$amount,'total'=>$amount,'expires'=>min(time()+1200,(int)$r['confirmed_start']), 'kind'=>$r['status']==='quoted'?'quotation':'service',
                'summary'=>$r['arrangement']==='bulk'?'Institutional bulk quotation':'Care arrangement: '.self::TIERS[$r['tier']].' — '.self::ARRANGEMENTS[$r['arrangement']]]);
            $orderId=$query->fetchColumn(); $query->closeCursor();
            $query=$this->db->prepare("UPDATE estelley.care_requests SET status='accepted',order_id=:order,version=version+1 WHERE id=:id"); $query->execute(['order'=>$orderId,'id'=>$r['id']]);
            $this->db->commit(); return $orderRef;
        } catch (\Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
    }
    public function cancel(int $userId,string $reference): void
    {
        $this->user($userId); $query=$this->db->prepare("UPDATE estelley.care_requests SET status='cancelled',version=version+1 WHERE reference=:reference AND user_id=:user AND status IN ('requested','available','quoted')");
        $query->execute(['reference'=>$reference,'user'=>$userId]);
        if ($query->rowCount()!==1) throw new ValidationException(['form'=>'This request cannot be withdrawn here. An unpaid accepted order can be cancelled on its order page.']);
    }
}
