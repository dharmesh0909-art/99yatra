<?php
@ini_set('display_errors','0');
function app_log($t){$f=__DIR__.'/private/error.log';if(is_dir(__DIR__.'/private')&&(!is_file($f)||filesize($f)<524288))@file_put_contents($f,date('c').' '.$t."\n",FILE_APPEND|LOCK_EX);}
function app_fatal($m,$code=500){if(!headers_sent()){http_response_code($code);header('Content-Type: application/json; charset=utf-8');}echo json_encode(['error'=>$m],JSON_UNESCAPED_UNICODE);exit;}
function app_hint($e){$m=$e->getMessage();if($e instanceof PDOException&&(strpos($m,'42S02')!==false||strpos($m,'42S22')!==false||strpos($m,'Unknown column')!==false||strpos($m,"doesn't exist")!==false))return 'The database needs updating. The site owner should open setup.php once (see the README), then try again.';return 'Something went wrong on the server. The details were saved in private/error.log.';}
if(!is_file(__DIR__.'/config.php'))app_fatal('config.php is missing on the server. Copy config.sample.php to config.php and fill in your database details.');
set_exception_handler(function($e){app_log(get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine());app_fatal(app_hint($e));});
register_shutdown_function(function(){$e=error_get_last();if($e&&in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true)){app_log('FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line']);if(!headers_sent()){http_response_code(500);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>'Something went wrong on the server. The details were saved in private/error.log.']);}}});
require __DIR__.'/config.php';
date_default_timezone_set('Asia/Kolkata');
if(!defined('FREE_UNTIL'))define('FREE_UNTIL','2027-01-21');
if(!defined('FEE_PCT'))define('FEE_PCT',5);
function fee(){return 0;}   // 99yatra is 100% free for all: no service fee, no commission (FEE_PCT is ignored)
if(!defined('CANCEL_PCT'))define('CANCEL_PCT',10);   // fee on the trip day, in percent of the fare
if(!defined('CANCEL_CAP'))define('CANCEL_CAP',100);   // fee never more than this many rupees
if(!defined('CANCEL_MAX_PCT'))define('CANCEL_MAX_PCT',CANCEL_PCT);
if(!defined('CANCEL_MAX_CAP'))define('CANCEL_MAX_CAP',CANCEL_CAP);
if(!defined('SURGE_MAX'))define('SURGE_MAX',2.0);
function inr_s($n){return 'Rs '.rtrim(rtrim(number_format($n,2,'.',''),'0'),'.');}
function surge_for($ag,$d,$t){global $db;$best=1.0;$dow=(string)date('N',strtotime($d));
 $s=$db->prepare('SELECT r.* FROM surge_rules r JOIN agencies a ON a.id=r.agency_id WHERE r.agency_id=? AND r.active=1 AND a.f_surge=1');$s->execute([$ag]);
 foreach($s->fetchAll() as $r){
  if($r['from_date']&&$r['from_date']>$d)continue;if($r['to_date']&&$r['to_date']<$d)continue;
  if($r['days']!==null&&$r['days']!==''&&strpos($r['days'],$dow)===false)continue;
  if($r['from_time']&&$r['to_time']){$a=$r['from_time'];$b=$r['to_time'];$ok=$a<=$b?($t>=$a&&$t<=$b):($t>=$a||$t<=$b);if(!$ok)continue;}
  $m=min((float)$r['mult'],SURGE_MAX);if($m>$best||($best===1.0&&$m<1.0))$best=$m;}
 return $best;}
function fare_input($v,$in,$d,$q){
 $trip=($v['mode']==='taxi'&&($in['trip']??'')==='round')?'round':'oneway';$ret=(string)($in['ret']??'');$days=1;
 $time=trim((string)($in['time']??''));if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))fail('Choose the pickup time.');
 if(strtotime($d.' '.$time.':00')<time()+3600)fail('For a trip today, choose a pickup time at least one hour from now.');
 if($trip==='round'){if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$ret)||$ret<$d)fail('Choose the return date.');$days=(int)((strtotime($ret)-strtotime($d))/86400)+1;if($days>30)fail('Round trips can be up to 30 days.');}
 $night=((int)($v['f_night']??1)===1)&&(!empty($in['night'])||$time>='22:00'||$time<'06:00');$mult=surge_for($v['agency_id'],$d,$time);
 $fc=fare_calc($v,$q,$trip,$days,$night,$mult);$fc['trip']=$trip;$fc['ret']=$ret;$fc['time']=$time;$fc['mult']=$mult;return $fc;}
function fare_calc($v,$q,$trip,$days,$night,$mult=1.0){
 $L=[];$r=(float)$v['rate'];$km=0;
 if($v['mode']==='rent'){$L[]=['label'=>$q.' day(s) x '.inr_s($r),'amt'=>$r*$q];}
 else{$km=$q;if($trip==='round'){$km=$q*2;$mk=(int)$v['min_km']*$days;if($mk>$km)$km=$mk;}
  $L[]=['label'=>$km.' km x '.inr_s($r),'amt'=>$r*$km];
  if($trip==='round'&&(int)$v['driver_allow']>0)$L[]=['label'=>'Driver allowance, '.$days.' day(s)','amt'=>(int)$v['driver_allow']*$days];
  if($night&&(int)$v['night_allow']>0)$L[]=['label'=>'Night driving allowance (10 PM to 6 AM)','amt'=>(int)$v['night_allow']];}
 if($mult!=1.0)array_splice($L,1,0,[['label'=>($mult>1?'Peak-time pricing':'Off-peak discount').' x'.rtrim(rtrim(number_format($mult,2),'0'),'.'),'amt'=>round($L[0]['amt']*($mult-1))]]);
 $t=0;foreach($L as $l)$t+=$l['amt'];return ['km'=>$km,'lines'=>$L,'total'=>(int)round($t)];}
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
function out($d,$c=200){http_response_code($c);echo json_encode($d,JSON_UNESCAPED_UNICODE);exit;}
function fail($m,$c=400){out(['error'=>$m],$c);}
try{$db=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
catch(Exception $e){fail('Database not connected. Check config.php.',500);}
try{$db->exec("SET time_zone='+05:30'");}catch(Exception $e){}
$in=json_decode(file_get_contents('php://input'),true)?:[];require_once __DIR__.'/y99_auth.php';
$a=$_GET['a']??'';
function me(){global $db;if(empty($_SESSION['uid']))return null;$s=$db->prepare("SELECT u.id,u.name,u.phone,u.role,u.agency_id,u.status,u.perms FROM users u LEFT JOIN agencies a ON a.id=u.agency_id WHERE u.id=? AND (a.status IS NULL OR a.status<>'suspended')");$s->execute([$_SESSION['uid']]);$u=$s->fetch();return($u&&$u['status']==='active')?$u:null;}
function need($roles=[]){$u=me();if(!$u)fail('Please log in.',401);if($roles&&!in_array($u['role'],$roles))fail('Not allowed.',403);return $u;}
function login_as($u){session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['fails']=0;}
function pub($u){return['id'=>$u['id'],'name'=>$u['name'],'phone'=>$u['phone'],'role'=>$u['role'],'perms'=>($u['role']==='admin'&&!empty($u['perms']??null))?explode(',',$u['perms']):null,'viewas'=>!empty($_SESSION['su_admin'])?1:0];}
require __DIR__.'/v5_lib.php';
require __DIR__.'/admin2_actions.php';
require_once __DIR__.'/tours_actions.php';
switch($a){
case 'register':
 $n=trim($in['name']??'');$p=trim($in['phone']??'');$pw=$in['password']??'';
 if(mb_strlen($n)<2)fail('Enter your name.');
 if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');
 if(strlen($pw)<6)fail('Password must be at least 6 characters.');
 $s=$db->prepare('SELECT id,password_hash,role FROM users WHERE phone=?');$s->execute([$p]);$ex=$s->fetch();
 if($ex&&!($ex['password_hash']==='!'&&$ex['role']==='customer'))fail('This number is already registered. Please log in.',409);
 if(otp_on())otp_consume($p,'register',(string)($in['otp']??''));
 if($ex){$db->prepare('UPDATE users SET name=?,password_hash=? WHERE id=?')->execute([$n,password_hash($pw,PASSWORD_DEFAULT),$ex['id']]);$uid=$ex['id'];}
 else{$db->prepare("INSERT INTO users(name,phone,password_hash,role) VALUES(?,?,?, 'customer')")->execute([$n,$p,password_hash($pw,PASSWORD_DEFAULT)]);$uid=$db->lastInsertId();}
 $u=['id'=>$uid,'name'=>$n,'phone'=>$p,'role'=>'customer'];login_as($u);out(pub($u));
case 'login':
 $lph=trim($in['phone']??'');if(rate_block('login:'.$lph,8,15)||rate_block('loginip:'.client_ip(),40,15))fail('Too many attempts. Try again in 15 minutes.',429);
 $s=$db->prepare('SELECT * FROM users WHERE phone=?');$s->execute([trim($in['phone']??'')]);$u=$s->fetch();
 if(!$u||!password_verify($in['password']??'','' .$u['password_hash'])){rate_hit('login:'.$lph);rate_hit('loginip:'.client_ip());$_SESSION['fails']=($_SESSION['fails']??0)+1;$_SESSION['ft']=time();fail('Wrong mobile number or password.',401);}
 if($u['status']!=='active')fail('Account suspended. Contact support.',403);
 if($u['agency_id']){$g=$db->prepare('SELECT status FROM agencies WHERE id=?');$g->execute([$u['agency_id']]);if($g->fetchColumn()==='suspended')fail('This agency is suspended. Contact support.',403);}
 $portal=$in['portal']??'customer';
 if($portal==='customer'&&$u['role']!=='customer')fail('This is a staff account. Use the staff login.',403);
 if($portal==='crm'&&$u['role']==='customer')fail('Customers cannot open the CRM.',403);
 login_as($u);out(pub($u));
case 'logout':$_SESSION=[];session_destroy();out(['ok'=>1]);
case 'me':$u=me();if($u&&($_GET['portal']??'')==='customer'&&$u['role']!=='customer')$u=null;out($u?pub($u):null);
case 'vehicles':
 $sl=preg_replace('/[^a-z0-9\-]/','',strtolower($_GET['agency']??''));$q=$db->prepare("SELECT v.id,v.type,v.mode,v.name,v.seats,v.rate,v.city,IF(a.f_specs=1,v.ac,NULL) ac,IF(a.f_specs=1,v.fuel,NULL) fuel,IF(a.f_specs=1,v.gear,NULL) gear,IF(a.f_specs=1,v.model_year,NULL) model_year,IF(a.f_specs=1,v.bags,NULL) bags,IF(a.f_terms=1,v.min_km,NULL) min_km,IF(a.f_terms=1,v.extra_km_rate,NULL) extra_km_rate,v.driver_allow,IF(a.f_night=1,v.night_allow,0) night_allow,IF(a.f_terms=1,v.toll_incl,NULL) toll_incl,IF(a.f_terms=1,v.deposit,NULL) deposit,COALESCE(a.verified,0) verified,a.f_insurance,a.f_helpline,a.f_driver,a.f_specs,a.f_terms,a.f_surge,a.f_night,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.vehicle_id=v.id) rating,(SELECT COUNT(*) FROM reviews r WHERE r.vehicle_id=v.id) reviews,a.cancel_hours,a.cancel_pct,a.cancel_cap,IF(a.f_helpline=1,a.control_phone,NULL) control_phone,IF(a.f_helpline=1,a.control_note,NULL) control_note,IF(a.f_insurance=1,v.ins_expiry,NULL) ins_expiry,a.name agency FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.status='approved' AND a.status='active' AND (a.f_insurance=0 OR v.ins_expiry IS NULL OR v.ins_expiry>=CURDATE()) AND (?='' OR a.slug=?) ORDER BY v.id DESC LIMIT 100");$q->execute([$sl,$sl]);out($q->fetchAll());
case 'fare_quote':
 $st=$db->prepare("SELECT v.*,a.f_night FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=? AND v.status='approved' AND a.status='active'");$st->execute([(int)($in['vehicle_id']??0)]);$v=$st->fetch();if(!$v)fail('This vehicle is not available.',404);
 $q=(int)($in['qty']??0);$d=(string)($in['date']??'');if($q<1||$q>($v['mode']==='taxi'?2000:60))fail('Enter a valid distance or number of days.');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)||$d<date('Y-m-d'))fail('Pick today or a future date.');
 $fc=fare_input($v,$in,$d,$q);out(['lines'=>$fc['lines'],'total'=>$fc['total'],'mult'=>$fc['mult'],'fee_pct'=>fee()]);
case 'book':
 $u=need(['customer']);$q=(int)($in['qty']??0);$d=$in['date']??'';
 $s=$db->prepare("SELECT v.*,a.f_night FROM vehicles v JOIN agencies a ON a.id=v.agency_id WHERE v.id=? AND v.status='approved' AND a.status='active'");$s->execute([(int)($in['vehicle_id']??0)]);$v=$s->fetch();
 if(!$v)fail('This vehicle is not available.',404);
 if($q<1||$q>($v['mode']==='taxi'?2000:60))fail('Enter a valid distance or number of days.');
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)||$d<date('Y-m-d'))fail('Pick today or a future date.');
 $to=trim($in['to']??'');if($v['mode']==='taxi'&&$to==='')fail('Enter the drop city.');
 $fc=fare_input($v,$in,$d,$q);
 include_once __DIR__.'/crm_actions.php';
 $en=$fc['trip']==='round'?$fc['ret']:(($v['mode']==='rent')?date('Y-m-d',strtotime($d.' +'.($q-1).' day')):$d);
 if(clash($v['agency_id'],$v['id'],0,$d,$en,0))fail('This vehicle is not available on those dates. Please choose another date or vehicle.',409);
 $base=$fc['total'];$fa=(int)round($base*fee()/100);$amt=$base+$fa;$qty=$v['mode']==='taxi'?(int)$fc['km']:$q;
 $rp=null;if(is_array($in['route']??null)){$pts=[];foreach(array_slice($in['route'],0,80) as $p){if(is_array($p)&&count($p)===2&&is_numeric($p[0])&&is_numeric($p[1])&&abs($p[0])<=90&&abs($p[1])<=180)$pts[]=[round((float)$p[0],5),round((float)$p[1],5)];}if(count($pts)>=2)$rp=json_encode($pts);}
 $db->prepare('INSERT INTO bookings(vehicle_id,agency_id,customer_id,from_city,to_city,trip_date,end_date,pickup_time,surge_mult,qty,amount,fee,pin,fare_json,route_pts) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$v['id'],$v['agency_id'],$u['id'],mb_substr(trim($in['from']??'Bhopal'),0,80),mb_substr($to,0,80),$d,$fc['trip']==='round'?$fc['ret']:null,$fc['time'],$fc['mult'],$qty,$amt,$fa,(string)random_int(1000,9999),json_encode($fc['lines']),$rp]);
 $bid=$db->lastInsertId();via_mark($bid,$v['agency_id'],$in);out(['id'=>$bid,'amount'=>$amt]);
case 'mytrips':
 $u=need(['customer']);$s=$db->prepare('SELECT b.id,v.name vehicle,b.from_city,b.to_city,b.trip_date,b.amount,b.status,b.pay_status,b.pay_mode,b.driver_id,b.pin,b.cancel_fee,b.fare_json,b.end_date,IF(b.status IN(\'confirmed\',\'ongoing\') AND (SELECT f_driver FROM agencies WHERE id=b.agency_id)=1,dr.name,NULL) driver_name,IF(b.status IN(\'confirmed\',\'ongoing\') AND (SELECT f_driver FROM agencies WHERE id=b.agency_id)=1,dr.phone,NULL) driver_phone,v.plate,(SELECT cancel_hours FROM agencies WHERE id=b.agency_id) cancel_hours,(SELECT cancel_pct FROM agencies WHERE id=b.agency_id) cancel_pct,(SELECT cancel_cap FROM agencies WHERE id=b.agency_id) cancel_cap,(SELECT IF(f_helpline=1,control_phone,NULL) FROM agencies WHERE id=b.agency_id) control_phone,(SELECT IF(f_helpline=1,control_note,NULL) FROM agencies WHERE id=b.agency_id) control_note,IF((SELECT f_insurance FROM agencies WHERE id=b.agency_id)=1,v.ins_expiry,NULL) ins_expiry,b.pickup_time,b.surge_mult,((SELECT f_insurance FROM agencies WHERE id=b.agency_id)=1 AND b.driver_id IS NOT NULL AND EXISTS(SELECT 1 FROM docs x WHERE x.owner_type=\'driver\' AND x.owner_id=b.driver_id AND x.kind=\'Driver insurance\' AND (x.expires_on IS NULL OR x.expires_on>=CURDATE()))) drv_ins,((SELECT f_insurance FROM agencies WHERE id=b.agency_id)=1 AND EXISTS(SELECT 1 FROM docs x WHERE x.owner_type=\'vehicle\' AND x.owner_id=b.vehicle_id AND x.kind=\'Passenger insurance\' AND (x.expires_on IS NULL OR x.expires_on>=CURDATE()))) pax_ins,((SELECT f_driver FROM agencies WHERE id=b.agency_id)=1 AND b.driver_id IS NOT NULL AND EXISTS(SELECT 1 FROM docs x WHERE x.owner_type=\'driver\' AND x.owner_id=b.driver_id AND x.kind=\'Police verification\' AND (x.expires_on IS NULL OR x.expires_on>=CURDATE())) AND EXISTS(SELECT 1 FROM docs x WHERE x.owner_type=\'driver\' AND x.owner_id=b.driver_id AND x.kind=\'Driving licence\' AND (x.expires_on IS NULL OR x.expires_on>=CURDATE())) AND EXISTS(SELECT 1 FROM driver_checks k WHERE k.driver_id=b.driver_id AND k.status=\'approved\')) drv_verified,(SELECT COUNT(*) FROM reviews r WHERE r.booking_id=b.id) reviewed,(SELECT COUNT(*) FROM disputes d WHERE d.booking_id=b.id) disputes FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN users dr ON dr.id=b.driver_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 50');$s->execute([$u['id']]);out($s->fetchAll());
case 'cancel':
 $u=need(['customer']);$s=$db->prepare("SELECT b.id,b.status,b.trip_date,b.pickup_time,b.amount,a.cancel_hours,a.cancel_pct,a.cancel_cap FROM bookings b JOIN agencies a ON a.id=b.agency_id WHERE b.id=? AND b.customer_id=? AND b.status IN('requested','confirmed')");$s->execute([(int)($in['id']??0),$u['id']]);$b=$s->fetch();if(!$b)fail('This trip cannot be cancelled.');
 $hrs=(strtotime($b['trip_date'].' '.($b['pickup_time']?:'09:00').':00')-time())/3600;$pc=min((int)$b['cancel_pct'],CANCEL_MAX_PCT);$cp=min((int)$b['cancel_cap'],CANCEL_MAX_CAP);
 $cf=($b['status']==='confirmed'&&$hrs<(int)$b['cancel_hours'])?min((int)round($b['amount']*$pc/100),$cp):0;
 $db->prepare("UPDATE bookings SET status='cancelled',cancel_fee=?,cancelled_by='customer',cancelled_at=NOW() WHERE id=?")->execute([$cf,$b['id']]);out(['ok'=>1,'fee'=>$cf]);
case 'info':out(['fee_pct'=>fee(),'free_until'=>FREE_UNTIL,'msg'=>(defined('MSG_ENABLED')&&MSG_ENABLED),'cancel_pct'=>CANCEL_PCT,'cancel_cap'=>CANCEL_CAP,'otp'=>otp_on()]);
case 'partner_register':
 $n=trim($in['name']??'');$p=trim($in['phone']??'');$pw=$in['password']??'';$ag=trim($in['agency']??'');$ci=trim($in['city']??'');
 $ty=implode(',',array_intersect((array)($in['types']??[]),['taxi','bike','rent','bus','stay','tour','hotel','hostel','homestay','restaurant','agent','visa']));
 if(mb_strlen($ag)<2||mb_strlen($n)<2)fail('Enter your agency name and your name.');
 if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');
 if(strlen($pw)<6)fail('Password must be at least 6 characters.');
 if($ty==='')fail('Choose at least one service you offer.');
 $s=$db->prepare('SELECT 1 FROM users WHERE phone=?');$s->execute([$p]);if($s->fetch())fail('This number is already registered.',409);
 if(otp_on())otp_consume($p,'partner',(string)($in['otp']??''));
 $db->beginTransaction();
 $db->prepare("INSERT INTO agencies(name,city,types,status) VALUES(?,?,?, 'pending')")->execute([mb_substr($ag,0,120),mb_substr($ci,0,60),$ty]);$aid=$db->lastInsertId();
 $db->prepare("INSERT INTO users(name,phone,password_hash,role,agency_id) VALUES(?,?,?, 'owner',?)")->execute([$n,$p,password_hash($pw,PASSWORD_DEFAULT),$aid]);
 $db->commit();if(function_exists('inv_attach'))inv_attach($aid,$in['inv']??'');out(['ok'=>1]);
default:include __DIR__.'/crm_actions.php';include __DIR__.'/social_actions.php';include __DIR__.'/ops_actions.php';include __DIR__.'/v4_actions.php';include __DIR__.'/v5_actions.php';include __DIR__.'/soc_actions.php';include __DIR__.'/agency_actions.php';include __DIR__.'/extra_actions.php';include __DIR__.'/v7_actions.php';include __DIR__.'/v7b_actions.php';include __DIR__.'/soc2_actions.php';fail('Unknown action.',404);}
