<?php
// v7b actions, included by api.php after v7_actions.php.
// Photo proof, bill history (audit log), shareable printable bill, trip profit, customer khata, coupons.
// Helpers from v7_actions.php: v7_pol(), v7_log(), v7_wa(), v7_coupon().

function v7b_can_see($u,$b){
 if($u['role']==='admin')return true;
 if($u['role']==='customer')return (int)$b['customer_id']===(int)$u['id'];
 if($u['role']==='driver')return (int)$b['driver_id']===(int)$u['id'];
 return (int)$b['agency_id']===(int)$u['agency_id'];
}

switch($a){

// ---------- PHOTO PROOF ----------
// Photos are shrunk on the phone first. Here they are checked, re-saved without hidden data, and stored outside the public folder.
case 'v7_photo_add':
 $u=need(['driver','owner','manager']);
 $b=one('SELECT id,agency_id,driver_id,status FROM bookings WHERE id=?',[iv('id')]);
 if(!$b)fail('Booking not found.',404);
 if($u['role']==='driver'){if((int)$b['driver_id']!==(int)$u['id'])fail('This is not your trip.',403);}
 elseif((int)$b['agency_id']!==(int)$u['agency_id'])fail('Booking not found.',404);
 if(!in_array($b['status'],['confirmed','ongoing','completed'],true))fail('Photos can be added once the trip is confirmed.');
 $kind=(string)($in['kind']??'');if(!in_array($kind,['odo_start','odo_end','toll','parking','other'],true))fail('Choose what the photo shows.');
 $raw=(string)($in['data']??'');$raw=preg_replace('/^data:image\/jpe?g;base64,/i','',$raw);
 if(strlen($raw)>1000000)fail('The photo is too big. Try again.');
 $bin=base64_decode($raw,true);if($bin===false||strlen($bin)<500)fail('The photo could not be read. Try again.');
 $info=@getimagesizefromstring($bin);if(!$info||$info[2]!==IMAGETYPE_JPEG||$info[0]>6000||$info[1]>6000)fail('Only JPEG photos are accepted.');
 if(function_exists('imagecreatefromstring')){$im=@imagecreatefromstring($bin);if($im){ob_start();imagejpeg($im,null,80);$b2=ob_get_clean();imagedestroy($im);if($b2)$bin=$b2;}}
 $n=one('SELECT COUNT(*) c,SUM(kind=?) k FROM trip_photos WHERE booking_id=?',[$kind,$b['id']]);
 if((int)$n['c']>=14||(int)$n['k']>=5)fail('You have added enough photos for this trip.');
 if(!is_dir(__DIR__.'/private'))@mkdir(__DIR__.'/private',0755);
 $name='tp'.bin2hex(random_bytes(8)).'.jpg';
 if(file_put_contents(__DIR__.'/private/'.$name,$bin)===false)fail('Could not save the photo.',500);
 run('INSERT INTO trip_photos(booking_id,agency_id,kind,file,user_id,role) VALUES(?,?,?,?,?,?)',[$b['id'],$b['agency_id'],$kind,$name,$u['id'],$u['role']]);
 $pid=$db->lastInsertId();v7_log($b['id'],$b['agency_id'],$u,'photo',null,null,['kind'=>$kind,'photo'=>$pid]);
 out(['ok'=>1,'id'=>$pid]);

case 'v7_photo_list':
 $u=need(['customer','driver','owner','manager','admin']);
 $b=one('SELECT id,agency_id,driver_id,customer_id FROM bookings WHERE id=?',[iv('id')]);
 if(!$b||!v7b_can_see($u,$b))fail('Booking not found.',404);
 out(rows('SELECT id,kind,role,created_at FROM trip_photos WHERE booking_id=? ORDER BY id',[$b['id']]));

case 'v7_photo_get':
 $u=need(['customer','driver','owner','manager','admin']);
 $p=one('SELECT tp.file,b.agency_id,b.driver_id,b.customer_id FROM trip_photos tp JOIN bookings b ON b.id=tp.booking_id WHERE tp.id=?',[(int)($_GET['id']??0)]);
 if(!$p||!v7b_can_see($u,$p)||!preg_match('/^tp[a-f0-9]{16}\.jpg$/',$p['file']))fail('Photo not found.',404);
 $f=__DIR__.'/private/'.$p['file'];if(!is_file($f))fail('Photo not found.',404);
 header('Content-Type: image/jpeg');header('Cache-Control: private, max-age=3600');header('X-Content-Type-Options: nosniff');header('Content-Length: '.filesize($f));readfile($f);exit;

// ---------- BILL HISTORY ----------
case 'v7_bill_log':
 $u=need(['owner','manager','admin']);
 $b=one('SELECT id,agency_id FROM bookings WHERE id=?',[iv('id')]);
 if(!$b||($u['role']!=='admin'&&(int)$b['agency_id']!==(int)$u['agency_id']))fail('Booking not found.',404);
 out(rows('SELECT l.action,l.role,l.old_total,l.new_total,l.detail,l.created_at,u.name FROM bill_log l LEFT JOIN users u ON u.id=l.user_id WHERE l.booking_id=? ORDER BY l.id DESC LIMIT 40',[$b['id']]));

// ---------- PRINTABLE BILL AND DUTY SLIP (opened by a private link) ----------
case 'v7_bill_link':
 $u=need(['customer','owner','manager','driver']);
 $b=one('SELECT id,agency_id,driver_id,customer_id,bill_token FROM bookings WHERE id=?',[iv('id')]);
 if(!$b||!v7b_can_see($u,$b))fail('Booking not found.',404);
 $t=$b['bill_token'];if(!$t){$t=bin2hex(random_bytes(8));run('UPDATE bookings SET bill_token=? WHERE id=?',[$t,$b['id']]);}
 out(['token'=>$t]);

case 'v7_bill_public':
 $k=(string)($_GET['k']??'');if(!preg_match('/^[a-f0-9]{16}$/',$k))fail('This bill link is not valid.',404);
 $b=one("SELECT b.id,b.service,b.from_city,b.to_city,b.pickup_addr,b.own_car,b.trip_date,b.end_date,b.pickup_time,b.status,b.pay_status,b.paid_amt,b.amount,b.fee,b.est_amount,b.est_km,b.act_km,b.odo_start,b.odo_end,b.days_n,b.nights_n,b.bill_status,b.bill_json,b.fare_json,b.final_at,b.coupon,b.agency_id,
  v.name vehicle,v.plate,SUBSTRING_INDEX(cu.name,' ',1) customer,dr.name driver FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users cu ON cu.id=b.customer_id LEFT JOIN users dr ON dr.id=b.driver_id WHERE b.bill_token=?",[$k]);
 if(!$b)fail('This bill link is not valid.',404);
 $ag=one("SELECT COALESCE(brand,name) brand,city,address,pub_phone,gstin,bill_gst FROM agencies WHERE id=?",[$b['agency_id']]);
 $b['agency']=['brand'=>$ag['brand'],'city'=>$ag['city'],'address'=>$ag['address'],'phone'=>$ag['pub_phone'],'gstin'=>((int)$ag['bill_gst']===1)?$ag['gstin']:null];
 $b['bill']=$b['bill_json']?json_decode($b['bill_json'],true):null;$b['lines']=$b['fare_json']?json_decode($b['fare_json'],true):[];
 unset($b['bill_json'],$b['fare_json'],$b['agency_id']);
 out($b);

// ---------- TRIP PROFIT ----------
case 'v7_pnl':
 $u=need(['owner','manager']);
 $r=rows("SELECT b.id,b.service,b.trip_date,b.amount,b.fee,b.driver_pay,b.bill_status,v.name vehicle,SUBSTRING_INDEX(cu.name,' ',1) customer,(SELECT COALESCE(SUM(e.amount),0) FROM expenses e WHERE e.booking_id=b.id) cost
  FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users cu ON cu.id=b.customer_id WHERE b.agency_id=? AND b.status='completed' AND b.trip_date>=DATE_SUB(CURDATE(),INTERVAL 60 DAY) ORDER BY b.trip_date DESC,b.id DESC LIMIT 150",[$u['agency_id']]);
 $tot=['revenue'=>0,'cost'=>0,'driver'=>0,'net'=>0];
 foreach($r as &$x){$x['revenue']=(int)$x['amount']-(int)$x['fee'];$x['net']=$x['revenue']-(int)$x['driver_pay']-(int)$x['cost'];$tot['revenue']+=$x['revenue'];$tot['cost']+=(int)$x['cost'];$tot['driver']+=(int)$x['driver_pay'];$tot['net']+=$x['net'];}
 unset($x);out(['trips'=>$r,'total'=>$tot]);

case 'v7_trip_cost':
 $u=need(['owner','manager']);
 $b=one('SELECT id,agency_id,vehicle_id FROM bookings WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$b)fail('Booking not found.',404);
 if(isset($in['driver_pay'])&&$in['driver_pay']!==''){$dp=iv('driver_pay');if($dp<0||$dp>500000)fail('Enter a valid driver payment.');run('UPDATE bookings SET driver_pay=? WHERE id=?',[$dp,$b['id']]);}
 $amt=iv('amount');
 if($amt>0){
  $cat=sv('category',30)?:'other';if($amt>500000)fail('Enter a valid amount.');
  run('INSERT INTO expenses(agency_id,vehicle_id,user_id,category,amount,note,spent_on,booking_id) VALUES(?,?,?,?,?,?,CURDATE(),?)',[$u['agency_id'],$b['vehicle_id'],$u['id'],$cat,$amt,sv('note',160)?:null,$b['id']]);
 }
 v7_log($b['id'],$b['agency_id'],$u,'cost',null,null,['driver_pay'=>$in['driver_pay']??null,'amount'=>$amt]);ok();

// ---------- CUSTOMER KHATA (credit given to regular customers, and what they paid back) ----------
case 'v7_khata_list':
 $u=need(['owner','manager']);
 out(rows("SELECT k.customer_id,u.name,u.phone,SUM(CASE WHEN k.kind='credit' THEN k.amount ELSE -k.amount END) bal FROM khata k JOIN users u ON u.id=k.customer_id WHERE k.agency_id=? GROUP BY k.customer_id,u.name,u.phone HAVING bal<>0 ORDER BY bal DESC LIMIT 200",[$u['agency_id']]));
case 'v7_khata_detail':
 $u=need(['owner','manager']);
 out(rows('SELECT id,kind,amount,note,booking_id,created_at FROM khata WHERE agency_id=? AND customer_id=? ORDER BY id DESC LIMIT 100',[$u['agency_id'],iv('customer_id')]));
case 'v7_khata_add':
 $u=need(['owner','manager']);
 $ph=preg_replace('/\D/','',sv('phone',15));if(!preg_match('/^[6-9]\d{9}$/',$ph))fail('Enter the customer\'s 10-digit mobile number.');
 $k=(string)($in['kind']??'');if(!in_array($k,['credit','payment'],true))fail('Choose credit given or payment received.');
 $amt=iv('amount');if($amt<1||$amt>1000000)fail('Enter the amount.');
 $nm=sv('name',100);$cid=cust_for($nm!==''?$nm:'Customer '.substr($ph,-4),$ph);
 run('INSERT INTO khata(agency_id,customer_id,kind,amount,note,booking_id,user_id) VALUES(?,?,?,?,?,?,?)',[$u['agency_id'],$cid,$k,$amt,sv('note',100)?:null,iv('booking_id')?:null,$u['id']]);
 $bal=one("SELECT SUM(CASE WHEN kind='credit' THEN amount ELSE -amount END) b FROM khata WHERE agency_id=? AND customer_id=?",[$u['agency_id'],$cid]);
 out(['ok'=>1,'balance'=>(int)$bal['b']]);
case 'v7_my_khata':
 $u=need(['customer']);
 out(rows("SELECT COALESCE(a.brand,a.name) agency,SUM(CASE WHEN k.kind='credit' THEN k.amount ELSE -k.amount END) bal FROM khata k JOIN agencies a ON a.id=k.agency_id WHERE k.customer_id=? GROUP BY k.agency_id,a.brand,a.name HAVING bal<>0",[$u['id']]));

// ---------- COUPONS ----------
case 'v7_coupons':
 $u=need(['owner','manager']);
 out(rows('SELECT id,code,kind,val,max_off,min_total,valid_to,uses_max,used,active FROM coupons WHERE agency_id=? ORDER BY id DESC LIMIT 100',[$u['agency_id']]));
case 'v7_coupon_save':
 $u=need(['owner']);
 $code=strtoupper(preg_replace('/[^A-Za-z0-9]/','',sv('code',20)));if(strlen($code)<3)fail('The code needs at least 3 letters or numbers.');
 $kind=(($in['kind']??'')==='flat')?'flat':'pct';$val=iv('val');
 if($kind==='pct'&&($val<1||$val>50))fail('A percentage coupon can be 1 to 50%.');
 if($kind==='flat'&&($val<1||$val>50000))fail('Enter the discount amount.');
 $vt=sv('valid_to',10);if($vt!==''&&!v7_date_ok($vt))fail('Enter a valid last date.');
 run('INSERT INTO coupons(agency_id,code,kind,val,max_off,min_total,valid_to,uses_max,active) VALUES(?,?,?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE kind=VALUES(kind),val=VALUES(val),max_off=VALUES(max_off),min_total=VALUES(min_total),valid_to=VALUES(valid_to),uses_max=VALUES(uses_max),active=1',
  [$u['agency_id'],$code,$kind,$val,max(0,iv('max_off')),max(0,iv('min_total')),$vt?:null,max(0,iv('uses_max'))]);ok();
case 'v7_coupon_off':
 $u=need(['owner']);run('UPDATE coupons SET active=0 WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);ok();

// ---------- SCHEDULED REMINDERS ----------
// Call every 15 minutes from a free web cron (for example cron-job.org): api.php?a=v7_cron&key=YOUR_CRON_KEY
// Sends pickup reminders to the customer and the driver (about 2 hours before) and a daily insurance-expiry reminder to the owner.
// Needs WA_TOKEN, WA_PHONE_ID and WA_TPL_UPDATE in config.php. Without them nothing is sent.
case 'v7_cron':
 $key=(string)($_GET['key']??'');
 if(!defined('CRON_KEY')||CRON_KEY===''||!hash_equals((string)CRON_KEY,$key))fail('Not allowed.',403);
 $sent=0;
 $r=rows("SELECT b.id,b.pickup_time,v.name vehicle,cu.phone cphone,dr.phone dphone FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users cu ON cu.id=b.customer_id LEFT JOIN users dr ON dr.id=b.driver_id
  WHERE b.status='confirmed' AND b.rem_sent=0 AND TIMESTAMP(b.trip_date,b.pickup_time) BETWEEN NOW() AND DATE_ADD(NOW(),INTERVAL 150 MINUTE) LIMIT 50");
 foreach($r as $x){
  $hm=substr((string)$x['pickup_time'],0,5);
  if(v7_wa($x['cphone'],'Reminder: your trip #'.$x['id'].' ('.$x['vehicle'].') starts today at '.$hm.'. Keep your 4-digit trip PIN ready and tell it to the driver only when you board.','reminder',$x['id']))$sent++;
  if($x['dphone'])v7_wa($x['dphone'],'Reminder: trip #'.$x['id'].' ('.$x['vehicle'].') pickup at '.$hm.'. Ask the customer for the PIN. Note the odometer before you start.','reminder',$x['id']);
  run('UPDATE bookings SET rem_sent=1 WHERE id=?',[$x['id']]);
 }
 $ins=0;
 if(setting_get('v7_ins_day','')!==date('Y-m-d')){
  setting_set('v7_ins_day',date('Y-m-d'));
  $vs=rows("SELECT v.agency_id,v.name,v.ins_expiry FROM vehicles v WHERE v.ins_expiry IS NOT NULL AND v.ins_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) AND v.status='approved' LIMIT 100");
  foreach($vs as $v){foreach(v7_owner_phones($v['agency_id']) as $ph){v7_wa($ph,'Insurance of '.$v['name'].' ends on '.$v['ins_expiry'].'. Renew it. Customers cannot book a vehicle with expired insurance.','insurance');$ins++;}}
 }
 out(['ok'=>1,'reminders'=>$sent,'insurance'=>$ins,'whatsapp'=>(defined('WA_TPL_UPDATE')&&WA_TPL_UPDATE!=='')]);

// ---------- ADMIN: is WhatsApp set up? Sends one test message and reports exactly what happened. ----------
case 'v7_wa_status':
 $u=need(['admin']);
 $on=function($c){return defined($c)&&constant($c)!==''&&constant($c)!==false;};
 out(['token'=>$on('WA_TOKEN'),'phone_id'=>$on('WA_PHONE_ID'),'otp_template'=>$on('WA_TEMPLATE'),'update_template'=>$on('WA_TPL_UPDATE'),'cron_key'=>$on('CRON_KEY'),'messages'=>(defined('MSG_ENABLED')&&MSG_ENABLED),'live_wait'=>defined('LIVE_WAIT')?(int)LIVE_WAIT:0,'video'=>(!defined('VIDEO_ENABLED')||VIDEO_ENABLED),'curl'=>function_exists('curl_init'),
  'recent'=>rows('SELECT phone,event,ok,info,created_at FROM notify_log ORDER BY id DESC LIMIT 8')]);
case 'v7_wa_test':
 $u=need(['admin']);
 $ph=preg_replace('/\D/','',sv('phone',15));if(!preg_match('/^[6-9]\d{9}$/',$ph))fail('Enter a 10-digit Indian mobile number.');
 $ok=v7_wa($ph,'This is a test message from 99yatra. If you can read it, WhatsApp updates are working.','test');
 $r=one("SELECT ok,info FROM notify_log WHERE phone=? AND event='test' ORDER BY id DESC LIMIT 1",[$ph]);
 out(['sent'=>$ok,'info'=>$r?$r['info']:'no result']);
}
