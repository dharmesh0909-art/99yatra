<?php
// v7 actions, included by api.php (after the older action files).
//
// The idea of v7:
//   1. The distance a customer types is ONLY an idea. It makes an estimate. The real bill is made
//      when the trip ends, from the real kilometres (odometer), the real nights and the real extras.
//   2. Each agency decides which extra charges it bills (toll, parking, waiting, night halt, other).
//      The server enforces this, so a switched-off charge can never reach a customer's bill.
//   3. Five services: cab (with driver), self_drive (car rental), bike_rent (two-wheeler rental),
//      bike_ride (a bike ride with a rider), driver_hire (a driver for the customer's own car).
//
// Helpers one(), rows(), run(), ok(), iv(), sv(), stf(), clash(), via_mark(), fee(), inr_s() come from the older files.

const V7_SERVICES = ['cab','self_drive','bike_rent','bike_ride','driver_hire','bus'];

function v7_map($svc){
 $m=['cab'=>['car','taxi'],'self_drive'=>['car','rent'],'bike_rent'=>['bike','rent'],'bike_ride'=>['bike','taxi'],'driver_hire'=>['car','taxi'],'bus'=>['bus','taxi']];
 return isset($m[$svc])?$m[$svc]:null;
}
function v7_days($d1,$d2){return max(1,(int)round((strtotime($d2)-strtotime($d1))/86400)+1);}
function v7_date_ok($d){return is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4));}

// What this agency bills on top of the base fare. Switched off = never billed.
function v7_pol($ag){
 $a=one('SELECT b_toll,b_parking,b_wait,b_halt,b_other,wait_per_hr,toll_note,f_night,req_photo,bill_gst,bill_gst_pct FROM agencies WHERE id=?',[(int)$ag]);
 if(!$a)$a=['b_toll'=>1,'b_parking'=>1,'b_wait'=>0,'b_halt'=>1,'b_other'=>1,'wait_per_hr'=>0,'toll_note'=>null,'f_night'=>1,'req_photo'=>0,'bill_gst'=>0,'bill_gst_pct'=>5];
 return $a;
}

// One calculation for the estimate AND the final bill. $p holds the numbers: km, days, nights, hours,
// unit (day|hour), trip (oneway|round), night (bool), mult, and for the final bill only: toll, parking, wait_min, other, other_why.
function v7_bill($v,$pol,$p){
 $svc=isset($v['service'])?$v['service']:'cab';
 $rate=(float)$v['rate'];$rh=(int)($v['rate_hour']?:0);
 $km=max(0,(int)($p['km']??0));$days=max(1,(int)($p['days']??1));$nights=max(0,(int)($p['nights']??0));$hours=max(0,(int)($p['hours']??0));
 $unit=(($p['unit']??'day')==='hour')?'hour':'day';$trip=(($p['trip']??'oneway')==='round')?'round':'oneway';
 $mult=(float)($p['mult']??1.0);if($mult<=0)$mult=1.0;
 $L=[];$ign=[];$base=0;
 $add=function($label,$amt,$kind='x') use(&$L){$amt=(int)round($amt);if($amt>0)$L[]=['label'=>$label,'amt'=>$amt,'kind'=>$kind];};

 if($svc==='cab'||$svc==='bus'){
  $bk=$km;$note='';
  if($trip==='round'){$min=(int)$v['min_km']*$days;if($min>$bk){$bk=$min;$note=' (minimum '.(int)$v['min_km'].' km per day)';}}
  $base=$rate*$bk;$add($bk.' km x '.inr_s($rate).$note,$base,'base');
  if($trip==='round'&&(int)$v['driver_allow']>0)$add('Driver allowance, '.$days.' day(s) x '.inr_s((int)$v['driver_allow']),(int)$v['driver_allow']*$days);
 }elseif($svc==='bike_ride'){
  $bk=$km;$min=(int)($v['min_km']?:0);$note='';if($min>$bk){$bk=$min;$note=' (minimum fare for '.$min.' km)';}
  $base=$rate*$bk;$add($bk.' km x '.inr_s($rate).$note,$base,'base');
 }elseif($svc==='self_drive'||$svc==='bike_rent'){
  $free=(int)($v['free_km_day']?:0);
  if($unit==='hour'&&$rh>0){$h=max(1,$hours);$base=$rh*$h;$add($h.' hour(s) x '.inr_s($rh),$base,'base');$allow=(int)floor($free*min($h,24)/24);}
  else{$base=$rate*$days;$add($days.' day(s) x '.inr_s($rate),$base,'base');$allow=$free*$days;}
  if($free>0&&$km>$allow&&(float)$v['extra_km_rate']>0)$add(($km-$allow).' extra km x '.inr_s((float)$v['extra_km_rate']).' ('.$allow.' km included)',($km-$allow)*(float)$v['extra_km_rate']);
 }elseif($svc==='driver_hire'){
  $base=$rate*$days;$add($days.' day(s) x '.inr_s($rate).' (driver for your car)',$base,'base');
  if($hours>0&&$rh>0)$add($hours.' extra hour(s) x '.inr_s($rh),$hours*$rh);
  if((int)$v['driver_allow']>0&&$days>1)$add('Driver food allowance, '.$days.' day(s) x '.inr_s((int)$v['driver_allow']),(int)$v['driver_allow']*$days);
 }

 if($mult!=1.0&&$base>0)array_splice($L,1,0,[['label'=>($mult>1?'Peak-time pricing':'Off-peak discount').' x'.rtrim(rtrim(number_format($mult,2),'0'),'.'),'amt'=>(int)round($base*($mult-1)),'kind'=>'x']]);

 // Night halt: the driver sleeps away from home. Only when the agency bills it.
 $halt=(int)($v['halt_charge']?:0);
 if($nights>0&&$halt>0&&(int)$pol['b_halt']===1&&($svc==='cab'||$svc==='driver_hire'||$svc==='bus'))$add('Night halt, '.$nights.' night(s) x '.inr_s($halt),$nights*$halt);
 // Night driving allowance (10 PM to 6 AM).
 if(!empty($p['night'])&&(int)$v['night_allow']>0&&(int)$pol['f_night']===1&&$svc!=='self_drive'&&$svc!=='bike_rent')$add('Night driving allowance (10 PM to 6 AM)',(int)$v['night_allow']);

 // Tolls and other pass-through items: final bill only. Estimates never guess them.
 $tollMode='na';
 if($svc==='cab'||$svc==='bus'||$svc==='bike_ride'){
  $tollMode=((int)$pol['b_toll']===1&&(int)$v['toll_incl']===0)?'extra':'included';
 }elseif($svc==='driver_hire'){$tollMode='yours';}
 if(!empty($p['final'])){
  $toll=max(0,(int)($p['toll']??0));$park=max(0,(int)($p['parking']??0));$wm=max(0,(int)($p['wait_min']??0));$oth=max(0,(int)($p['other']??0));$why=trim((string)($p['other_why']??''));
  if($toll>0){if($tollMode==='extra')$add('Toll, as per receipts',$toll,'pass');else $ign[]='Toll was not added: this agency includes toll in the fare.';}
  if($park>0){if((int)$pol['b_parking']===1)$add('Parking, as per receipts',$park,'pass');else $ign[]='Parking was not added: this agency does not bill parking.';}
  if($wm>0){if((int)$pol['b_wait']===1&&(int)$pol['wait_per_hr']>0)$add('Waiting '.$wm.' min x '.inr_s((int)$pol['wait_per_hr']).' per hour',$wm/60*(int)$pol['wait_per_hr']);else $ign[]='Waiting time was not added: this agency does not bill waiting.';}
  if($oth>0){if((int)$pol['b_other']===1&&mb_strlen($why)>=3)$add('Other: '.mb_substr($why,0,60),$oth);else $ign[]=((int)$pol['b_other']===1)?'Other charge needs a reason.':'Other charges are switched off for this agency.';}
 }
 // Coupon: taken off the fare (not off toll or parking receipts). Agency pays for its own coupons.
 $cp=$p['cp']??null;$disc=0;
 if($cp){
  $elig=0;foreach($L as $l)if($l['kind']!=='pass')$elig+=$l['amt'];
  if($elig>0&&$elig>=(int)$cp['min_total']){
   $d=($cp['kind']==='pct')?(int)round($elig*(int)$cp['val']/100):(int)$cp['val'];
   if($cp['kind']==='pct'&&(int)$cp['max_off']>0)$d=min($d,(int)$cp['max_off']);
   $d=min($d,$elig);
   if($d>0){$L[]=['label'=>'Coupon '.$cp['code'],'amt'=>-$d,'kind'=>'disc'];$disc=$d;}
  }elseif($elig>0)$ign[]='Coupon '.$cp['code'].' needs a trip of at least '.inr_s((int)$cp['min_total']).'.';
 }
 // GST is optional. Small agencies below the limit do not charge it. Only when the agency switches it on.
 if((int)($pol['bill_gst']??0)===1&&(int)($pol['bill_gst_pct']??0)>0){
  $tx=0;foreach($L as $l)if($l['kind']!=='pass')$tx+=$l['amt'];
  $g=(int)round($tx*(int)$pol['bill_gst_pct']/100);if($tx>0&&$g>0)$L[]=['label'=>'GST '.(int)$pol['bill_gst_pct'].'%','amt'=>$g,'kind'=>'tax'];
 }
 $t=0;foreach($L as $l)$t+=$l['amt'];
 return ['lines'=>$L,'total'=>(int)$t,'toll'=>$tollMode,'ignored'=>$ign,'deposit'=>(int)($v['deposit']?:0),'disc'=>$disc];
}

// What customers are told about extras, in plain words, for an agency page and the estimate.
function v7_policy_text($pol,$v=null){
 $o=[];
 if((int)($pol['bill_gst']??0)===1&&(int)($pol['bill_gst_pct']??0)>0)$o[]='GST '.(int)$pol['bill_gst_pct'].'% is added to the fare';
 if($v&&in_array($v['service'],['cab','bus','bike_ride'],true)){
  $o[]=((int)$pol['b_toll']===1&&(int)$v['toll_incl']===0)?'Toll: extra, as per receipts':'Toll: included in the fare';
 }elseif(!$v){$o[]=((int)$pol['b_toll']===1)?'Toll: extra, as per receipts':'Toll: included in the fare';}
 $o[]=((int)$pol['b_parking']===1)?'Parking: extra, as per receipts':'Parking: not charged';
 if((int)$pol['b_wait']===1&&(int)$pol['wait_per_hr']>0)$o[]='Waiting: '.inr_s((int)$pol['wait_per_hr']).' per hour';
 return $o;
}


// ---- coupons ----
function v7_coupon($ag,$code,$strict=true){
 $code=strtoupper(preg_replace('/[^A-Za-z0-9]/','',(string)$code));if($code==='')return null;
 $c=one('SELECT * FROM coupons WHERE agency_id=? AND code=?'.($strict?' AND active=1':''),[(int)$ag,$code]);
 if(!$c){if($strict)fail('This coupon code is not valid for this agency.');return null;}
 if($strict){
  if($c['valid_to']&&$c['valid_to']<date('Y-m-d'))fail('This coupon has expired.');
  if((int)$c['uses_max']>0&&(int)$c['used']>=(int)$c['uses_max'])fail('This coupon has been fully used.');
 }
 return $c;
}
// ---- audit log: who changed a bill, when, from what to what ----
function v7_log($bid,$ag,$u,$action,$old,$new,$detail){
 try{run('INSERT INTO bill_log(booking_id,agency_id,user_id,role,action,old_total,new_total,detail) VALUES(?,?,?,?,?,?,?,?)',[(int)$bid,(int)$ag,(int)$u['id'],(string)$u['role'],$action,$old,$new,mb_substr(json_encode($detail,JSON_UNESCAPED_UNICODE),0,400)]);}catch(Exception $e){}
}
require_once __DIR__.'/wa_lib.php';

function v7_seat_tier($seats){
 $n=(int)$seats;
 if($n<=4)return 'car';
 if($n<=7)return 'toofan_7s';
 return 'traveller_group';
}

function v7_vehicle_cols(){
 return "v.id,v.service,v.type,v.mode,v.name,v.photo,v.seats,v.seat_tier,v.rental_mode,v.rate,v.rate_hour,v.city,v.ac,v.fuel,v.gear,v.model_year,v.bags,v.min_km,v.free_km_day,v.extra_km_rate,v.driver_allow,v.night_allow,v.halt_charge,v.toll_incl,v.deposit,
 (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.vehicle_id=v.id) rating,(SELECT COUNT(*) FROM reviews r WHERE r.vehicle_id=v.id) reviews,
 a.slug,COALESCE(a.brand,a.name) agency,a.pub_phone,a.b_toll,a.b_parking,a.b_wait,a.b_halt,a.b_other,a.wait_per_hr,a.toll_note,a.f_night,a.bill_gst,a.bill_gst_pct";
}
function v7_vehicle_where(){
 return "v.status='approved' AND a.status='active' AND (a.f_insurance=0 OR (v.ins_expiry IS NULL OR v.ins_expiry = '' OR v.ins_expiry>=CURDATE()))";
}
function v7_vehicle_public($r){
 $r['seat_tier']=!empty($r['seat_tier'])?$r['seat_tier']:v7_seat_tier($r['seats']??0);
 $r['rental_mode']='intercity_rental';

 $pol=['b_toll'=>$r['b_toll'],'b_parking'=>$r['b_parking'],'b_wait'=>$r['b_wait'],'b_halt'=>$r['b_halt'],'b_other'=>$r['b_other'],'wait_per_hr'=>$r['wait_per_hr'],'f_night'=>$r['f_night'],'bill_gst'=>$r['bill_gst'],'bill_gst_pct'=>$r['bill_gst_pct']];
 $r['terms']=v7_policy_text($pol,$r);
 foreach(['b_toll','b_parking','b_wait','b_halt','b_other','wait_per_hr','toll_note','f_night','bill_gst','bill_gst_pct'] as $k)unset($r[$k]);
 return $r;
}

// Vehicles added through the older "Add a vehicle" form or the CSV import do not know about services.
// This quietly gives them the right one (a bike is never a "cab"). It changes nothing that is already correct.
if(strpos((string)$a,'v7_')===0){
 try{run("UPDATE vehicles SET service=CASE WHEN type='bike' AND mode='rent' THEN 'bike_rent' WHEN type='bike' THEN 'bike_ride' WHEN type='bus' THEN 'bus' WHEN mode='rent' THEN 'self_drive' ELSE 'cab' END WHERE service='cab' AND NOT (type='car' AND mode='taxi')");}catch(Exception $e){}
}

switch($a){

// ---------- PUBLIC: agency page and catalogue ----------
case 'v7_agency':
 $sl=preg_replace('/[^a-z0-9\-]/','',strtolower((string)($_GET['slug']??'')));
 $ag=one("SELECT id,COALESCE(brand,name) brand,city,tagline,pub_phone,wa_phone,b_toll,b_parking,b_wait,b_halt,b_other,wait_per_hr,toll_note,f_night,bill_gst,bill_gst_pct,f_helpline,control_phone,cancel_hours,cancel_pct,cancel_cap FROM agencies WHERE slug=? AND status='active'",[$sl]);
 if(!$ag)fail('This booking link is not valid.',404);
 $vs=rows('SELECT '.v7_vehicle_cols().' FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.agency_id=? AND '.v7_vehicle_where().' ORDER BY v.service,v.rate LIMIT 120',[$ag['id']]);
 $rt=one('SELECT ROUND(AVG(rv.rating),1) a,COUNT(*) c FROM reviews rv WHERE rv.agency_id=?',[$ag['id']]);
 $pk=0;try{$x=one('SELECT COUNT(*) c FROM packages WHERE agency_id=? AND active=1',[$ag['id']]);$pk=$x?(int)$x['c']:0;}catch(Exception $e){}
 out(['slug'=>$sl,'brand'=>$ag['brand'],'city'=>$ag['city'],'tagline'=>$ag['tagline'],'phone'=>$ag['pub_phone'],'whatsapp'=>$ag['wa_phone']?:$ag['pub_phone'],
  'helpline'=>((int)$ag['f_helpline']===1)?$ag['control_phone']:null,'toll_note'=>$ag['toll_note'],'rating'=>$rt?$rt['a']:null,'reviews'=>$rt?(int)$rt['c']:0,'packages'=>$pk,
  'cancel'=>['hours'=>(int)$ag['cancel_hours'],'pct'=>min((int)$ag['cancel_pct'],CANCEL_MAX_PCT),'cap'=>min((int)$ag['cancel_cap'],CANCEL_MAX_CAP)],
  'policy'=>v7_policy_text($ag),'coupons'=>(int)(one('SELECT COUNT(*) c FROM coupons WHERE agency_id=? AND active=1 AND (valid_to IS NULL OR valid_to>=CURDATE())',[$ag['id']])['c']),'vehicles'=>array_map('v7_vehicle_public',$vs)]);

case 'v7_catalog':
 $svc=(string)($_GET['service']??'');$q=trim((string)($_GET['q']??''));
 $w=[v7_vehicle_where()];$p=[];
 if(in_array($svc,V7_SERVICES,true)){
  if($svc==='bus'){$w[]="(v.service='bus' OR v.type='bus' OR (v.service='cab' AND v.seats>=9))";}
  else{$w[]='v.service=?';$p[]=$svc;}
 }
 if($q!==''){
  $qLow=mb_strtolower(preg_replace('/\s+/u',' ',$q));
  $words=array_slice(array_filter(explode(' ',$qLow),fn($t)=>mb_strlen($t)>=1),0,6);
  foreach($words as $tok){
   $esc=str_replace(['%','_'],['\\%','\\_'],mb_substr($tok,0,40));
   $l='%'.$esc.'%';
   if(preg_match('/^(traveller|traveler|tempo|group)$/i',$tok)){$w[]="(v.seat_tier='traveller_group' OR v.seats>=8 OR v.name LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.city LIKE ? OR v.city LIKE ?)";array_push($p,$l,$l,$l,$l,$l);}elseif(preg_match('/^(bus|buses|volvo|coach)$/i',$tok)){
    $w[]="(v.service='bus' OR v.type='bus' OR v.seats>=9 OR v.name LIKE ? OR v.plate LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.city LIKE ? OR v.city LIKE ?)";
    array_push($p,$l,$l,$l,$l,$l,$l);
   }else{
    $w[]="(v.name LIKE ? OR v.plate LIKE ? OR v.type LIKE ? OR v.mode LIKE ? OR v.service LIKE ? OR CAST(v.seats AS CHAR) LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.city LIKE ? OR v.city LIKE ?)";
    array_push($p,$l,$l,$l,$l,$l,$l,$l,$l,$l,$l);
   }
  }
 }
 $vs=rows('SELECT '.v7_vehicle_cols().' FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE '.implode(' AND ',$w).' ORDER BY v.id DESC LIMIT 60',$p);
 foreach($vs as &$r){if($r['slug']===null||$r['slug']==='')$r['slug']=agency_ensure_slug((int)one('SELECT agency_id FROM vehicles WHERE id=?',[$r['id']])['agency_id']);}
 unset($r);
 out(array_map('v7_vehicle_public',$vs));

// ---------- PUBLIC: estimate. The distance is only an idea. ----------
case 'v7_estimate':
 $v=one("SELECT v.*,a.f_night FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=? AND v.status='approved' AND a.status='active'",[iv('vehicle_id')]);
 if(!$v)fail('This vehicle is not available.',404);
 $in2=v7_trip_input($v,$in);
 $in2['cp']=v7_coupon($v['agency_id'],$in['coupon']??'');
 $pol=v7_pol($v['agency_id']);
 $b=v7_bill($v,$pol,$in2);
 out(['lines'=>$b['lines'],'total'=>$b['total'],'toll'=>$b['toll'],'deposit'=>$b['deposit'],'fee_pct'=>fee(),'days'=>$in2['days'],'nights'=>$in2['nights'],
  'terms'=>v7_policy_text($pol,$v),'estimate'=>true,'disc'=>$b['disc'],'gst'=>((int)$pol['bill_gst']===1)]);

// ---------- CUSTOMER: book on an estimate ----------
case 'v7_book':
 $u=need(['customer']);
 $v=one("SELECT v.*,a.f_night FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=? AND v.status='approved' AND a.status='active'",[iv('vehicle_id')]);
 if(!$v)fail('This vehicle is not available.',404);
 $in2=v7_trip_input($v,$in);
 $from=sv('from',80);$to=sv('to',80);$pa=sv('pickup_addr',160);$oc=sv('own_car',60);
 if($v['service']==='driver_hire'){if(mb_strlen($oc)<3)fail('Tell us your car model or number, so the agency knows what the driver will drive.');if($from==='')$from=$pa;}
 elseif($v['service']==='self_drive'||$v['service']==='bike_rent'){if($from==='')$from=(string)$v['city'];}
 elseif($from===''||($to===''&&$v['service']!=='bike_ride'))fail('Enter the pickup and the drop place.');
 if($v['service']==='bike_ride'&&$to==='')fail('Enter where you want to go.');
 $d=$in2['date'];$en=$in2['end'];
 if(clash($v['agency_id'],$v['id'],0,$d,$en,0))fail('This vehicle is not available on those dates. Please choose another date or vehicle.',409);
 $in2['cp']=v7_coupon($v['agency_id'],$in['coupon']??'');
 $pol=v7_pol($v['agency_id']);$b=v7_bill($v,$pol,$in2);
 $base=$b['total'];$fa=(int)round($base*fee()/100);$amt=$base+$fa;
 $qty=in_array($v['service'],['self_drive','bike_rent'],true)?$in2['days']:max(1,$in2['km']);
 $db->prepare('INSERT INTO bookings(vehicle_id,agency_id,customer_id,from_city,to_city,trip_date,end_date,pickup_time,surge_mult,qty,amount,fee,pin,fare_json,service,unit,est_km,est_amount,days_n,nights_n,hours_n,pickup_addr,own_car,bill_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
  ->execute([$v['id'],$v['agency_id'],$u['id'],$from,$to,$d,$en,$in2['time'],$in2['mult'],$qty,$amt,$fa,(string)random_int(1000,9999),json_encode($b['lines']),$v['service'],$in2['unit'],$in2['km'],$amt,$in2['days'],$in2['nights'],$in2['hours'],$pa?:null,$oc?:null,'estimate']);
 $bid=$db->lastInsertId();via_mark($bid,$v['agency_id'],$in);
 if($in2['cp']){run('UPDATE bookings SET coupon=?,disc_amt=? WHERE id=?',[$in2['cp']['code'],$b['disc'],$bid]);run('UPDATE coupons SET used=used+1 WHERE id=?',[$in2['cp']['id']]);}
 foreach(v7_owner_phones($v['agency_id']) as $ph)v7_wa($ph,'New booking request #'.$bid.': '.$v['name'].', '.$d.' '.$in2['time'].($from?', from '.$from:'').'. Open your 99yatra CRM to confirm.','new_booking',$bid);
 out(['id'=>$bid,'estimate'=>$amt]);

// ---------- CUSTOMER: my trips, with the estimate and the final bill side by side ----------
case 'v7_mytrips':
 $u=need(['customer']);
 $r=rows("SELECT b.id,b.vehicle_id,b.coupon,b.disc_amt,(SELECT COUNT(*) FROM trip_photos tp WHERE tp.booking_id=b.id) photos,b.service,b.unit,v.name vehicle,v.plate,COALESCE(ag.brand,ag.name) agency,ag.slug,b.from_city,b.to_city,b.trip_date,b.end_date,b.pickup_time,b.pickup_addr,b.own_car,b.status,b.pay_status,b.pay_mode,b.paid_amt,
  b.amount,b.est_amount,b.fee,b.est_km,b.act_km,b.odo_start,b.odo_end,b.days_n,b.nights_n,b.hours_n,b.bill_status,b.bill_json,b.fare_json,b.final_at,b.cancel_fee,b.trip_note,
  IF(b.status IN('requested','confirmed','ongoing'),b.pin,NULL) pin,
  IF(b.status IN('confirmed','ongoing') AND ag.f_driver=1,dr.name,NULL) driver_name,IF(b.status IN('confirmed','ongoing') AND ag.f_driver=1,dr.phone,NULL) driver_phone,
  ag.pub_phone,IF(ag.f_helpline=1,ag.control_phone,NULL) control_phone,ag.cancel_hours,ag.cancel_pct,ag.cancel_cap,
  (SELECT COUNT(*) FROM reviews rv WHERE rv.booking_id=b.id) reviewed,(SELECT COUNT(*) FROM disputes d WHERE d.booking_id=b.id) disputes
  FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN agencies ag ON ag.id=b.agency_id LEFT JOIN users dr ON dr.id=b.driver_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 50",[$u['id']]);
 foreach($r as &$x){$x['bill']=$x['bill_json']?json_decode($x['bill_json'],true):null;unset($x['bill_json']);$x['lines']=$x['fare_json']?json_decode($x['fare_json'],true):[];unset($x['fare_json']);}
 unset($x);out($r);

// ---------- DRIVER: start with PIN and odometer ----------
case 'v7_d_start':
 $u=need(['driver']);$odo=iv('odo');
 if($odo<0||$odo>9999999)fail('Enter the odometer reading shown now.');
 $b=one("SELECT id,service FROM bookings WHERE id=? AND driver_id=? AND status='confirmed' AND pin=?",[iv('id'),$u['id'],sv('pin',4)]);
 if(!$b)fail('Wrong PIN, or this trip cannot be started. Ask the customer for the 4-digit trip PIN.');
 $bk=one('SELECT agency_id FROM bookings WHERE id=?',[$b['id']]);$pl=v7_pol($bk['agency_id']);
 if((int)$pl['req_photo']===1&&in_array($b['service'],['cab','bus','bike_ride','self_drive','bike_rent'],true)&&!one("SELECT id FROM trip_photos WHERE booking_id=? AND kind='odo_start'",[$b['id']]))fail('This agency needs a photo of the odometer before the trip starts. Take the photo first.');
 run("UPDATE bookings SET status='ongoing',odo_start=? WHERE id=?",[$odo>0?$odo:null,$b['id']]);ok();

// ---------- DRIVER OR STAFF: the trip sheet. This makes the FINAL bill. ----------
case 'v7_finish':
 $u=need(['driver','owner','manager']);
 $b=one('SELECT * FROM bookings WHERE id=?',[iv('id')]);
 if(!$b)fail('Booking not found.',404);
 if($u['role']==='driver'){if((int)$b['driver_id']!==(int)$u['id'])fail('This is not your trip.',403);}
 elseif((int)$b['agency_id']!==(int)$u['agency_id'])fail('Booking not found.',404);
 if(!in_array($b['status'],['ongoing','completed'],true))fail('The final bill is made when the trip is running or just finished.');
 if($b['status']==='completed'&&$b['pay_status']==='verified'&&(int)$b['paid_amt']>=(int)$b['amount']&&$u['role']==='driver')fail('This trip is already paid and closed. Ask the owner to change the bill.');
 $v=one('SELECT v.*,a.f_night FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=?',[$b['vehicle_id']]);
 $pol=v7_pol($b['agency_id']);
 $oe=iv('odo_end');$km=iv('km');
 if($oe>0&&$b['odo_start']){if($oe<(int)$b['odo_start'])fail('The ending odometer cannot be less than the starting reading ('.$b['odo_start'].').');$km=$oe-(int)$b['odo_start'];}
 if($km<0||$km>5000)fail('Enter the real distance travelled in km.');
 $svc=$b['service'];
 if(in_array($svc,['cab','bus','bike_ride'],true)&&$km<1)fail('Enter the ending odometer or the real distance travelled.');
 $days=max(1,min(60,iv('days')?:(int)$b['days_n']));$nights=max(0,min($days,isset($in['nights'])&&$in['nights']!==''?iv('nights'):(int)$b['nights_n']));
 $hours=max(0,min(500,isset($in['hours'])&&$in['hours']!==''?iv('hours'):(int)$b['hours_n']));
 $toll=max(0,min(100000,iv('toll')));$park=max(0,min(100000,iv('parking')));$wm=max(0,min(2000,iv('wait_min')));$oth=max(0,min(200000,iv('other')));
 $night=!empty($in['night']);
 $calc=['km'=>$km,'days'=>$days,'nights'=>$nights,'hours'=>$hours,'unit'=>$b['unit']?:'day','trip'=>($svc==='cab'&&$b['end_date']&&$b['end_date']>$b['trip_date'])?'round':'oneway','night'=>$night,'mult'=>(float)$b['surge_mult'],'final'=>true,'toll'=>$toll,'parking'=>$park,'wait_min'=>$wm,'other'=>$oth,'other_why'=>sv('other_why',60)];
 $calc['cp']=v7_coupon($b['agency_id'],$b['coupon']??'',false);
 $bill=v7_bill($v,$pol,$calc);
 $base=$bill['total'];$fa=(int)round($base*fee()/100);$amt=$base+$fa;
 $tollUsed=0;$parkUsed=0;foreach($bill['lines'] as $l){if(strpos($l['label'],'Toll')===0)$tollUsed=$l['amt'];if(strpos($l['label'],'Parking')===0)$parkUsed=$l['amt'];}
 $paid=(int)$b['paid_amt'];$refund=max(0,$paid-$amt);
 if(!empty($in['preview']))out(['preview'=>1,'total'=>$amt,'subtotal'=>$base,'fee'=>$fa,'estimate'=>(int)$b['est_amount'],'lines'=>$bill['lines'],'ignored'=>$bill['ignored'],'km'=>$km,'due'=>max(0,$amt-$paid),'refund_due'=>$refund]);
 $store=['lines'=>$bill['lines'],'subtotal'=>$base,'fee'=>$fa,'total'=>$amt,'km'=>$km,'est_total'=>(int)$b['est_amount'],'ignored'=>$bill['ignored'],'refund_due'=>$refund,'by'=>$u['role'],'deposit'=>$bill['deposit']];
 if(empty($in['preview'])&&$u['role']==='driver'&&(int)$pol['req_photo']===1&&in_array($svc,['cab','bus','bike_ride','self_drive','bike_rent'],true)&&!one("SELECT id FROM trip_photos WHERE booking_id=? AND kind='odo_end'",[$b['id']]))fail('This agency needs a photo of the ending odometer. Take the photo first.');
 $ps=$b['pay_status'];if($paid>=$amt&&$paid>0)$ps='verified';elseif($ps==='verified')$ps='unpaid';
 run("UPDATE bookings SET act_km=?,odo_end=?,days_n=?,nights_n=?,hours_n=?,toll_amt=?,parking_amt=?,wait_min=?,bill_json=?,bill_status='final',final_at=NOW(),amount=?,fee=?,pay_status=?,trip_note=? WHERE id=?",
  [$km,$oe>0?$oe:null,$days,$nights,$hours,$tollUsed,$parkUsed,$wm,json_encode($store),$amt,$fa,$ps,sv('note',160)?:null,$b['id']]);
 v7_log($b['id'],$b['agency_id'],$u,$b['bill_status']==='final'?'bill_changed':'final_bill',$b['bill_status']==='final'?(int)$b['amount']:(int)$b['est_amount'],$amt,['km'=>$km,'days'=>$days,'nights'=>$nights,'toll'=>$toll,'parking'=>$park,'wait_min'=>$wm,'other'=>$oth]);
 $cu=one('SELECT u.phone FROM users u WHERE u.id=?',[$b['customer_id']]);
 if($cu)v7_wa($cu['phone'],'Your trip #'.$b['id'].' final bill is ready: '.inr_s($amt).' (estimate was '.inr_s((int)$b['est_amount']).'). Open 99yatra > My trips to see every line.','final_bill',$b['id']);
 out(['ok'=>1,'total'=>$amt,'estimate'=>(int)$b['est_amount'],'lines'=>$bill['lines'],'ignored'=>$bill['ignored'],'due'=>max(0,$amt-$paid),'refund_due'=>$refund]);

// ---------- DRIVER: trips with the fields the new screens need ----------
case 'v7_driver_trips':
 $u=need(['driver']);
 $r=rows("SELECT b.id,b.service,v.name vehicle,v.plate,v.rate,b.from_city,b.to_city,b.pickup_addr,b.own_car,b.trip_date,b.end_date,b.pickup_time,b.status,b.pay_status,b.amount,b.paid_amt,b.est_km,b.est_amount,b.odo_start,b.odo_end,b.act_km,b.days_n,b.nights_n,b.hours_n,b.bill_status,b.bill_json,cu.name customer,cu.phone cphone,
  ag.b_toll,ag.b_parking,ag.b_wait,ag.b_other,ag.b_halt,v.toll_incl
  FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN agencies ag ON ag.id=b.agency_id JOIN users cu ON cu.id=b.customer_id WHERE b.driver_id=? AND b.status IN('confirmed','ongoing') ORDER BY b.trip_date,b.pickup_time LIMIT 40",[$u['id']]);
 foreach($r as &$x){$x['bill']=$x['bill_json']?json_decode($x['bill_json'],true):null;unset($x['bill_json']);}
 unset($x);out($r);

// ---------- STAFF: all trips that need a final bill ----------
case 'v7_billing_list':
 $u=stf();
 $r=rows("SELECT b.id,b.service,v.name vehicle,v.toll_incl,b.from_city,b.to_city,b.trip_date,b.end_date,b.status,b.pay_status,b.amount,b.paid_amt,b.est_km,b.est_amount,b.odo_start,b.odo_end,b.act_km,b.days_n,b.nights_n,b.hours_n,b.bill_status,b.bill_json,b.toll_amt,b.parking_amt,b.wait_min,cu.name customer,cu.phone cphone,dr.name driver
  FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users cu ON cu.id=b.customer_id LEFT JOIN users dr ON dr.id=b.driver_id
  WHERE b.agency_id=? AND (b.status='ongoing' OR (b.status='completed' AND b.final_at IS NULL) OR (b.status='completed' AND b.final_at>DATE_SUB(NOW(),INTERVAL 7 DAY)) OR (b.status='confirmed' AND b.trip_date<=CURDATE())) ORDER BY b.status='ongoing' DESC,b.trip_date DESC LIMIT 80",[$u['agency_id']]);
 foreach($r as &$x){$x['bill']=$x['bill_json']?json_decode($x['bill_json'],true):null;unset($x['bill_json']);}
 unset($x);out($r);

// ---------- OWNER: which extras this agency bills ----------
case 'v7_policy_get':
 $u=need(['owner','manager']);
 $r=one('SELECT b_toll,b_parking,b_wait,b_halt,b_other,wait_per_hr,toll_note,f_night,pub_phone,wa_phone,tagline,req_photo,bill_gst,bill_gst_pct,gstin FROM agencies WHERE id=?',[$u['agency_id']]);
 out($r?:[]);
case 'v7_policy_set':
 $u=need(['owner']);
 $wp=max(0,min(2000,iv('wait_per_hr')));$wa=preg_replace('/\D/','',sv('wa_phone',15));
 if($wa!==''&&!ph_ok($wa=ph_norm($wa)))fail('Enter the WhatsApp number as 10 digits.');
 $gp=max(0,min(28,iv('bill_gst_pct')));$gs=strtoupper(sv('gstin',15));
 if(iv('bill_gst')){if($gp<1)fail('Enter the GST percentage.');if(!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/',$gs))fail('GST is switched on. Enter your 15-character GSTIN.');}
 elseif($gs!==''&&!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/',$gs))fail('The GSTIN does not look right. It has 15 characters.');
 run('UPDATE agencies SET b_toll=?,b_parking=?,b_wait=?,b_halt=?,b_other=?,wait_per_hr=?,toll_note=?,f_night=?,wa_phone=?,req_photo=?,bill_gst=?,bill_gst_pct=?,gstin=? WHERE id=?',
  [iv('b_toll')?1:0,iv('b_parking')?1:0,iv('b_wait')?1:0,iv('b_halt')?1:0,iv('b_other')?1:0,$wp,sv('toll_note',100)?:null,iv('f_night')?1:0,$wa?:null,iv('req_photo')?1:0,iv('bill_gst')?1:0,$gp?:5,$gs?:null,$u['agency_id']]);ok();

// ---------- OWNER: vehicles and services ----------
case 'v7_vehicles_mine':
 $u=need(['owner','manager']);
 out(rows("SELECT v.id,v.service,v.type,v.mode,v.name,v.plate,v.seats,v.rate,v.rate_hour,v.city,v.status,v.ac,v.fuel,v.gear,v.model_year,v.bags,v.min_km,v.free_km_day,v.extra_km_rate,v.driver_allow,v.night_allow,v.halt_charge,v.toll_incl,v.deposit,v.ins_expiry FROM vehicles v WHERE v.agency_id=? ORDER BY v.id DESC LIMIT 200",[$u['agency_id']]));

case 'v7_vehicle_add':
case 'v7_vehicle_update':
 $u=need(['owner']);$edit=($a==='v7_vehicle_update');
 $svc=(string)($in['service']??'');$m=v7_map($svc);if(!$m)fail('Choose a service.');
 $n=sv('name');$r=iv('rate');if(mb_strlen($n)<2)fail('Enter the vehicle or driver name.');if($r<1||$r>500000)fail('Enter the rate.');
 $rh=iv('rate_hour');if($rh<0||$rh>50000)fail('Enter a valid hourly rate.');
 if(in_array($svc,['bike_rent'],true)&&!$rh)$rh=0;
 $fu=(string)($in['fuel']??'');
 if($svc==='driver_hire')$fu='';elseif(!in_array($fu,['petrol','diesel','cng','electric']))fail('Choose the fuel type.');
 $ge=(string)($in['gear']??'manual');if(!in_array($ge,['manual','automatic']))$ge='manual';
 $yr=iv('model_year');if($yr&&($yr<1995||$yr>(int)date('Y')+1))fail('Enter a valid model year.');
 $ins=sv('ins_expiry',10);if($ins!==''&&!v7_date_ok($ins))fail('Enter a valid insurance date.');
 $seats=($m[0]==='bike')?2:max(1,min(60,iv('seats')?:4));if($svc==='driver_hire')$seats=0;
 $vals=[$svc,$m[0],$m[1],$n,sv('plate',20),$seats,$r,$rh?:null,sv('city',60)?:'Bhopal',$fu?:null,$ge,$yr?:null,($m[0]==='bike'||$svc==='driver_hire')?0:(iv('ac')?1:0),max(0,min(30,iv('bags'))),iv('min_km')?:null,iv('free_km_day')?:null,max(0,(float)($in['extra_km_rate']??0))?:null,max(0,iv('driver_allow')),max(0,iv('night_allow')),max(0,iv('halt_charge')),iv('toll_incl')?1:0,max(0,iv('deposit')),$ins?:null];
 if($edit){
  $own=one('SELECT id FROM vehicles WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$own)fail('Vehicle not found.',404);
  run('UPDATE vehicles SET service=?,type=?,mode=?,name=?,plate=?,seats=?,rate=?,rate_hour=?,city=?,fuel=?,gear=?,model_year=?,ac=?,bags=?,min_km=?,free_km_day=?,extra_km_rate=?,driver_allow=?,night_allow=?,halt_charge=?,toll_incl=?,deposit=?,ins_expiry=? WHERE id=?',array_merge($vals,[$own['id']]));
 }else{
  run("INSERT INTO vehicles(agency_id,service,type,mode,name,plate,seats,rate,rate_hour,city,fuel,gear,model_year,ac,bags,min_km,free_km_day,extra_km_rate,driver_allow,night_allow,halt_charge,toll_incl,deposit,ins_expiry,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending')",array_merge([$u['agency_id']],$vals));
 }
 ok();

// ---------- OWNER: how estimates compare with final bills, for the last 30 days ----------
case 'v7_stats':
 $u=need(['owner','manager']);
 $r=rows("SELECT service,COUNT(*) n,COALESCE(SUM(amount),0) revenue,COALESCE(SUM(toll_amt),0) toll,COALESCE(SUM(parking_amt),0) parking,COALESCE(SUM(est_amount),0) est FROM bookings WHERE agency_id=? AND bill_status='final' AND final_at>DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY service",[$u['agency_id']]);
 $open=one("SELECT COUNT(*) c FROM bookings WHERE agency_id=? AND status='ongoing' AND bill_status<>'final'",[$u['agency_id']]);
 out(['by_service'=>$r,'waiting_for_bill'=>$open?(int)$open['c']:0]);
}

// Reads the customer's trip details and turns them into numbers. Dates and nights are checked here, not trusted from the browser.
function v7_trip_input($v,$in){
 $svc=$v['service'];
 $d=(string)($in['date']??'');if(!v7_date_ok($d)||$d<date('Y-m-d'))fail('Pick today or a future date.');
 $time=trim((string)($in['time']??''));if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))fail('Choose the pickup time.');
 if(strtotime($d.' '.$time.':00')<time()+3600)fail('For a trip today, choose a pickup time at least one hour from now.');
 $multi=in_array($svc,['cab','self_drive','bike_rent','driver_hire','bus'],true);
 $end=$d;$days=1;
 $unit=(($in['unit']??'day')==='hour'&&in_array($svc,['bike_rent','self_drive'],true)&&(int)($v['rate_hour']?:0)>0)?'hour':'day';
 if($multi&&$unit==='day'){
  $e=(string)($in['end']??'');
  if($e!==''){if(!v7_date_ok($e)||$e<$d)fail('The last day cannot be before the first day.');$end=$e;$days=v7_days($d,$e);if($days>30)fail('Bookings can be up to 30 days. For longer, call the agency.');}
  elseif($svc==='self_drive'||$svc==='bike_rent'||$svc==='driver_hire'){$days=max(1,min(30,(int)($in['days']??1)));$end=date('Y-m-d',strtotime($d.' +'.($days-1).' day'));}
 }
 $hours=0;if($unit==='hour'||$svc==='driver_hire'){$hours=max(0,min(24*30,(int)($in['hours']??0)));if($unit==='hour'&&$hours<1)fail('Enter how many hours you need.');}
 $km=max(0,min(3000,(int)($in['km']??0)));
 if(in_array($svc,['cab','bus','bike_ride'],true)&&$km<1)fail('Enter an approximate distance. It is only for the estimate. Your final bill is made from the real distance after the trip.');
 $nights=($days>1)?(isset($in['nights'])&&$in['nights']!==''?max(0,min($days,(int)$in['nights'])):$days-1):0;
 $night=((int)($v['f_night']??1)===1)&&(!empty($in['night'])||$time>='22:00'||$time<'06:00');
 $trip=($svc==='cab'&&$days>1&&(($in['trip']??'')!=='oneway'))?'round':'oneway';
 $mult=1.0;if(function_exists('surge_for'))$mult=surge_for($v['agency_id'],$d,$time);
 return ['date'=>$d,'end'=>$end,'time'=>$time,'days'=>$days,'nights'=>$nights,'hours'=>$hours,'unit'=>$unit,'km'=>$km,'night'=>$night,'trip'=>$trip,'mult'=>$mult];
}
