<?php
// CRM actions, included by api.php. Staff data is always limited to the staff member's own agency_id. Only admin sees every agency.
function rows($sql,$p=[]){global $db;$s=$db->prepare($sql);$s->execute($p);return $s->fetchAll();}
function one($sql,$p=[]){$r=rows($sql,$p);return $r?$r[0]:null;}
function run($sql,$p=[]){global $db;$s=$db->prepare($sql);$s->execute($p);return $s->rowCount();}
function ok(){out(['ok'=>1]);}
function iv($k){global $in;return (int)($in[$k]??0);}
function sv($k,$n=120){global $in;return mb_substr(trim((string)($in[$k]??'')),0,$n);}
function owned($id,$u){return one('SELECT * FROM bookings WHERE id=? AND agency_id=?',[$id,$u['agency_id']]);}
function route_dist($la,$ln,$pts){if(!is_array($pts)||count($pts)<2)return null;$k=111.32;$c=cos(deg2rad($la));$best=INF;$n=count($pts);
 for($i=0;$i<$n-1;$i++){$ax=($pts[$i][1]-$ln)*$k*$c;$ay=($pts[$i][0]-$la)*$k;$bx=($pts[$i+1][1]-$ln)*$k*$c;$by=($pts[$i+1][0]-$la)*$k;$dx=$bx-$ax;$dy=$by-$ay;$l=$dx*$dx+$dy*$dy;$t=$l>0?max(0,min(1,-($ax*$dx+$ay*$dy)/$l)):0;$px=$ax+$t*$dx;$py=$ay+$t*$dy;$d=sqrt($px*$px+$py*$py);if($d<$best)$best=$d;}
 return $best;}
function mybook($id,$u){return one('SELECT * FROM bookings WHERE id=? AND customer_id=?',[$id,$u['id']]);}
function crm_seat_tier($seats){
 $n=(int)$seats;
 if($n<=4)return 'car';
 if($n<=7)return 'toofan_7s';
 return 'traveller_group';
}

function endx(){return "COALESCE(b.end_date,IF(v.mode='rent',DATE_ADD(b.trip_date,INTERVAL GREATEST(b.qty,1)-1 DAY),b.trip_date))";}
function bk_range($b){$v=one('SELECT mode FROM vehicles WHERE id=?',[$b['vehicle_id']]);$s=$b['trip_date'];$e=$b['end_date']?:(($v&&$v['mode']==='rent')?date('Y-m-d',strtotime($s.' +'.(max((int)$b['qty'],1)-1).' day')):$s);return [$s,$e];}
function clash($ag,$vid,$did,$s,$e,$ex=0){$x=endx();
 if($vid){$r=one("SELECT b.id FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.agency_id=? AND b.vehicle_id=? AND b.id<>? AND b.status IN('confirmed','ongoing') AND b.trip_date<=? AND $x>=? LIMIT 1",[$ag,$vid,$ex,$e,$s]);if($r)return 'This vehicle is already booked on those dates (trip #'.$r['id'].').';
  $r=one('SELECT id FROM vblocks WHERE agency_id=? AND vehicle_id=? AND from_date<=? AND to_date>=? LIMIT 1',[$ag,$vid,$e,$s]);if($r)return 'This vehicle is blocked for maintenance or stop-sale on those dates.';}
 if($did){$r=one("SELECT b.id FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.agency_id=? AND b.driver_id=? AND b.id<>? AND b.status IN('confirmed','ongoing') AND b.trip_date<=? AND $x>=? LIMIT 1",[$ag,$did,$ex,$e,$s]);if($r)return 'This driver already has trip #'.$r['id'].' on those dates.';}
 return '';}
function on_complete($bid){$b=one('SELECT b.id,b.agency_id,b.amount,b.fee,v.supplier_id,v.margin_pct FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.id=?',[$bid]);
 if($b&&$b['supplier_id']&&!one("SELECT 1 FROM ledger WHERE booking_id=? AND kind='payable'",[$bid]))run("INSERT INTO ledger(agency_id,supplier_id,booking_id,kind,amount,note) VALUES(?,?,?,'payable',?,?)",[$b['agency_id'],$b['supplier_id'],$bid,(int)round(($b['amount']-$b['fee'])*(100-(int)$b['margin_pct'])/100),'Trip #'.$bid]);}
$CATS=['Fuel','Maintenance','Driver salary','Toll','Insurance','Parking','Other'];
$DC=['overcharge','driver_behaviour','vehicle_condition','late_or_no_show','payment_issue','safety','other'];
function dget($id,$u){$d=one('SELECT * FROM disputes WHERE id=?',[$id]);if(!$d)return null;if($u['role']==='customer'&&$d['customer_id']!=$u['id'])return null;if(in_array($u['role'],['owner','manager'])&&$d['agency_id']!=$u['agency_id'])return null;if($u['role']==='driver')return null;return $d;}
switch($a){
case 'crm_overview':
 $u=need(['admin','owner','manager','driver']);$k=[];$al=[];$g=$u['agency_id'];
 if($u['role']==='admin'){
  $k[]=['Agencies waiting for approval',one("SELECT COUNT(*) c FROM agencies WHERE status='pending'")['c']];
  $k[]=['Vehicles waiting for approval',one("SELECT COUNT(*) c FROM vehicles WHERE status='pending'")['c']];
  $k[]=['Active agencies',one("SELECT COUNT(*) c FROM agencies WHERE status='active'")['c']];
  $k[]=['Customers',one("SELECT COUNT(*) c FROM users WHERE role='customer'")['c']];
  $k[]=['Bookings',one("SELECT COUNT(*) c FROM bookings")['c']];
  $k[]=['Verified payments',one("SELECT COALESCE(SUM(amount),0) c FROM bookings WHERE pay_status='verified' AND status<>'cancelled'")['c'],1];
  $k[]=['Platform fees earned',one("SELECT COALESCE(SUM(fee),0) c FROM bookings WHERE pay_status='verified' AND status<>'cancelled'")['c'],1];
 }elseif($u['role']==='driver'){
  $k[]=['Trips assigned to you',one("SELECT COUNT(*) c FROM bookings WHERE driver_id=? AND status IN('confirmed','ongoing')",[$u['id']])['c']];
 }else{
  $k[]=['New requests',one("SELECT COUNT(*) c FROM bookings WHERE agency_id=? AND status='requested'",[$g])['c']];
  $k[]=['Trips on the road',one("SELECT COUNT(*) c FROM bookings WHERE agency_id=? AND status='ongoing'",[$g])['c']];
  $k[]=['Payments to verify',one("SELECT COUNT(*) c FROM bookings WHERE agency_id=? AND status IN('confirmed','ongoing') AND pay_status<>'verified'",[$g])['c']];
  $k[]=['Vehicles',one("SELECT COUNT(*) c FROM vehicles WHERE agency_id=?",[$g])['c']];
  if($u['role']==='owner'){
   $e=one("SELECT COALESCE(SUM(amount-fee),0) c FROM bookings WHERE agency_id=? AND pay_status='verified' AND status<>'cancelled'",[$g])['c'];
   $x=one("SELECT COALESCE(SUM(amount),0) c FROM expenses WHERE agency_id=?",[$g])['c'];
   $k[]=['Earnings',$e,1];$k[]=['Expenses',$x,1];$k[]=['Profit',$e-$x,1];
  }
  foreach(rows("SELECT name,ins_expiry FROM vehicles WHERE agency_id=? AND ins_expiry IS NOT NULL AND ins_expiry<=DATE_ADD(CURDATE(),INTERVAL 30 DAY)",[$g]) as $v)$al[]='Insurance for '.$v['name'].' ends on '.$v['ins_expiry'];
  $ag=one('SELECT status FROM agencies WHERE id=?',[$g]);
  if($ag&&$ag['status']==='pending')$al[]='Your agency is waiting for admin approval. Your vehicles stay hidden from customers until then.';
 }
 if($u['role']==='admin'){$k[]=['Escalated issues',one("SELECT COUNT(*) c FROM disputes WHERE status='escalated'")['c']];$k[]=['Community reports to review',one("SELECT COUNT(*) c FROM reports WHERE status='open'")['c']];$k[]=['Agency cancellations within 24 hours of pickup (30 days)',one("SELECT COUNT(*) c FROM bookings WHERE cancelled_by='agency' AND cancelled_at>DATE_SUB(NOW(),INTERVAL 30 DAY) AND TIMESTAMPDIFF(HOUR,cancelled_at,CONCAT(trip_date,' ',COALESCE(pickup_time,'09:00')))<24")['c']];$k[]=['Agencies with safety details switched off',one("SELECT COUNT(*) c FROM agencies WHERE status='active' AND (f_insurance=0 OR f_helpline=0 OR f_driver=0 OR f_alerts=0)")['c']];}
 elseif($u['role']!=='driver')$k[]=['Customer issues to answer',one("SELECT COUNT(*) c FROM disputes WHERE agency_id=? AND status IN('open','escalated')",[$g])['c']];
 out(['kpis'=>$k,'alerts'=>$al]);
case 'bookings':
 $u=need(['admin','owner','manager','driver']);
 $w=$u['role']==='admin'?'1=1':($u['role']==='driver'?'b.driver_id='.(int)$u['id']:'b.agency_id='.(int)$u['agency_id']);
 out(rows("SELECT b.id,v.name vehicle,c.name customer,c.phone cphone,d.name driver,b.driver_id,b.vehicle_id,b.from_city,b.to_city,b.trip_date,b.qty,b.amount,b.status,b.pay_status,b.pay_mode,b.utr,b.paid_amt,b.end_date,b.pickup_time,b.cancel_fee,b.cancelled_by,b.cancel_reason,d.phone dphone,v.plate,".(in_array($u['role'],['owner','manager'])?'b.pin':'NULL')." pin,a.name agency,".(in_array($u['role'],['owner','manager'])?'a.upi_id':'NULL')." upi FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users c ON c.id=b.customer_id LEFT JOIN users d ON d.id=b.driver_id JOIN agencies a ON a.id=b.agency_id WHERE $w ORDER BY b.id DESC LIMIT 150"));
case 'drivers':
 $u=need(['owner','manager']);out(rows("SELECT id,name FROM users WHERE agency_id=? AND role='driver' AND status='active' ORDER BY name",[$u['agency_id']]));
case 'b_status':
 $u=need(['owner','manager']);$b=owned(iv('id'),$u);if(!$b)fail('Booking not found.',404);$s=$in['status']??'';
 $allow=['requested'=>['confirmed','rejected'],'confirmed'=>['cancelled','completed'],'ongoing'=>['completed','cancelled']];
 if(!in_array($s,$allow[$b['status']]??[]))fail('That change is not allowed.');
 if($s==='completed'&&$b['pay_status']!=='verified')fail('Verify the payment first (UPI or cash).');
 if($s==='confirmed'){[$d1,$d2]=bk_range($b);$cm=clash($u['agency_id'],$b['vehicle_id'],$b['driver_id'],$d1,$d2,$b['id']);if($cm)fail($cm,409);}
 if($s==='cancelled'){$rs=sv('reason',100);if(mb_strlen($rs)<3)fail('Write the reason for cancelling.');run("UPDATE bookings SET status='cancelled',cancelled_by='agency',cancelled_at=NOW(),cancel_reason=? WHERE id=?",[$rs,$b['id']]);ok();}
 run('UPDATE bookings SET status=? WHERE id=?',[$s,$b['id']]);if($s==='completed')on_complete($b['id']);ok();
case 'b_assign':
 $u=need(['owner','manager']);$b=owned(iv('id'),$u);if(!$b)fail('Booking not found.',404);
 $d=one("SELECT id FROM users WHERE id=? AND role='driver' AND agency_id=? AND status='active'",[iv('driver_id'),$u['agency_id']]);
 if(!$d&&iv('driver_id'))fail('Choose a driver from your team.');
 if($d&&in_array($b['status'],['requested','confirmed','ongoing'])){[$d1,$d2]=bk_range($b);$cm=clash($u['agency_id'],0,$d['id'],$d1,$d2,$b['id']);if($cm)fail($cm,409);}
 run('UPDATE bookings SET driver_id=? WHERE id=?',[$d?$d['id']:null,$b['id']]);ok();
case 'b_verify':
 $u=need(['owner','manager']);$b=owned(iv('id'),$u);if(!$b)fail('Booking not found.',404);$m=$in['mode']??'';
 if(!in_array($m,['upi','cash']))fail('Choose UPI or cash.');
 if(!in_array($b['status'],['confirmed','ongoing']))fail('Accept the booking first.');
 run("UPDATE bookings SET pay_status='verified',pay_mode=?,paid_amt=amount WHERE id=?",[$m,$b['id']]);ok();
case 'd_start':
 $u=need(['driver']);run("UPDATE bookings SET status='ongoing' WHERE id=? AND driver_id=? AND status='confirmed' AND pin=?",[iv('id'),$u['id'],sv('pin',4)])?ok():fail('Wrong PIN, or this trip cannot be started. Ask the customer for the 4-digit trip PIN.');
case 'd_cash':
 $u=need(['driver']);$b=one("SELECT id,agency_id,amount,paid_amt FROM bookings WHERE id=? AND driver_id=? AND status='ongoing' AND pay_status<>'verified'",[iv('id'),$u['id']]);if(!$b)fail('Cash can be collected during a running trip.');
 $due=max(0,(int)$b['amount']-(int)$b['paid_amt']);run("UPDATE bookings SET pay_status='verified',pay_mode='cash',paid_amt=amount WHERE id=?",[$b['id']]);
 if($due>0)run("INSERT INTO cash_ledger(agency_id,driver_id,booking_id,kind,amount,note) VALUES(?,?,?,'collected',?,?)",[$b['agency_id'],$u['id'],$b['id'],$due,'Trip #'.$b['id']]);ok();
case 'd_end':
 $u=need(['driver']);if(run("UPDATE bookings SET status='completed' WHERE id=? AND driver_id=? AND status='ongoing' AND pay_status='verified'",[iv('id'),$u['id']])){on_complete(iv('id'));ok();}fail('Collect cash first, or ask the owner to verify the UPI payment.');
case 'loc':
 $u=need(['driver']);$la=(float)($in['lat']??0);$ln=(float)($in['lng']??0);if(abs($la)>90||abs($ln)>180)fail('Bad location.');
 run('UPDATE users SET lat=?,lng=?,loc_at=NOW() WHERE id=?',[$la,$ln,$u['id']]);
 $tb=one("SELECT b.id,b.route_pts,a.dev_km FROM bookings b JOIN agencies a ON a.id=b.agency_id WHERE b.driver_id=? AND b.status='ongoing' AND b.route_pts IS NOT NULL AND a.f_alerts=1 ORDER BY b.id DESC LIMIT 1",[$u['id']]);
 if($tb){$dk=route_dist($la,$ln,json_decode($tb['route_pts'],true));if($dk!==null){$off=$dk>(float)$tb['dev_km']?1:0;run('UPDATE bookings SET dev_flag=?,dev_km=?,dev_at=IF(?=1,NOW(),dev_at) WHERE id=?',[$off,round($dk,1),$off,$tb['id']]);}}
 ok();
case 'v_list':
 $u=need(['admin','owner','manager']);
 out($u['role']==='admin'?rows("SELECT v.*,a.name agency,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.vehicle_id=v.id) rating FROM vehicles v JOIN agencies a ON a.id=v.agency_id ORDER BY (v.status='pending') DESC,v.id DESC LIMIT 200"):rows("SELECT v.*,'' agency,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.vehicle_id=v.id) rating FROM vehicles v WHERE v.agency_id=? ORDER BY v.id DESC",[$u['agency_id']]));
case 'v_add':
 $u=need(['owner']);$t=$in['type']??'';$m=$in['mode']??'';
 if(!in_array($t,['car','bike','bus'])||!in_array($m,['taxi','rent']))fail('Choose the vehicle type and service.');
 $n=sv('name');$r=iv('rate');if(mb_strlen($n)<2||$r<1)fail('Enter the vehicle name and rate.');
 $ins=sv('ins_expiry',10);if($ins!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$ins))fail('Enter a valid insurance date.');
 $fu=$in['fuel']??'';if(!in_array($fu,['petrol','diesel','cng','electric']))fail('Choose the fuel type.');
 $ge=$in['gear']??'';if(!in_array($ge,['manual','automatic']))$ge='manual';
 $yr=iv('model_year');if($yr&&($yr<2000||$yr>(int)date('Y')+1))fail('Enter a valid model year.');
 $st_seats=($t==='bike'?2:max(1,min(60,iv('seats'))));$st_tier=crm_seat_tier($st_seats);run("INSERT INTO vehicles(agency_id,type,mode,name,plate,seats,seat_tier,rental_mode,rate,status,ins_expiry,model_year,ac,fuel,gear,bags,min_km,extra_km_rate,driver_allow,night_allow,toll_incl,deposit) VALUES(?,?,?,?,?,?,?,?,?, 'pending',?,?,?,?,?,?,?,?,?,?,?,?)",[$u['agency_id'],$t,$m,$n,sv('plate',20),$st_seats,$st_tier,'intercity_rental',$r,$ins?:null,$yr?:null,iv('ac')?1:0,$fu,$ge,max(0,min(30,iv('bags'))),iv('min_km')?:null,max(0,(float)($in['extra_km_rate']??0))?:null,max(0,iv('driver_allow')),max(0,iv('night_allow')),iv('toll_incl')?1:0,max(0,iv('deposit'))]);ok();
case 'v_status':
 $u=need(['admin']);$s=$in['status']??'';if(!in_array($s,['approved','rejected','suspended','pending']))fail('Bad status.');
 run('UPDATE vehicles SET status=? WHERE id=?',[$s,iv('id')]);ok();
case 'a_list':
 need(['admin']);out(rows("SELECT a.id,a.name,a.city,a.types,a.status,(SELECT COUNT(*) FROM vehicles v WHERE v.agency_id=a.id) vehicles,(SELECT u.name FROM users u WHERE u.agency_id=a.id AND u.role='owner' LIMIT 1) owner,(SELECT u.phone FROM users u WHERE u.agency_id=a.id AND u.role='owner' LIMIT 1) phone FROM agencies a ORDER BY (a.status='pending') DESC,a.id DESC LIMIT 200"));
case 'a_status':
 need(['admin']);$s=$in['status']??'';if(!in_array($s,['pending','active','suspended']))fail('Bad status.');
 run('UPDATE agencies SET status=? WHERE id=?',[$s,iv('id')]);ok();
case 'u_list':
 need(['admin']);out(rows("SELECT u.id,u.name,u.phone,u.role,u.status,a.name agency FROM users u LEFT JOIN agencies a ON a.id=u.agency_id ORDER BY u.id DESC LIMIT 200"));
case 'u_status':
 need(['admin']);$s=$in['status']??'';if(!in_array($s,['active','suspended']))fail('Bad status.');
 run("UPDATE users SET status=? WHERE id=? AND role<>'admin'",[$s,iv('id')]);ok();
case 't_list':
 $u=need(['owner']);out(rows("SELECT id,name,phone,role,status,loc_at FROM users WHERE agency_id=? AND role IN('manager','driver') ORDER BY id DESC",[$u['agency_id']]));
case 't_add':
 $u=need(['owner']);$r=$in['role']??'';$n=sv('name',100);$p=sv('phone',15);$pw=(string)($in['password']??'');
 if(!in_array($r,['manager','driver']))fail('Choose manager or driver.');
 if(mb_strlen($n)<2)fail('Enter a name.');
 if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');
 if(strlen($pw)<6)fail('Password must be at least 6 characters.');
 if(one('SELECT 1 FROM users WHERE phone=?',[$p]))fail('This number is already registered.',409);
 run('INSERT INTO users(name,phone,password_hash,role,agency_id) VALUES(?,?,?,?,?)',[$n,$p,password_hash($pw,PASSWORD_DEFAULT),$r,$u['agency_id']]);ok();
case 't_status':
 $u=need(['owner']);$s=$in['status']??'';if(!in_array($s,['active','suspended']))fail('Bad status.');
 run("UPDATE users SET status=? WHERE id=? AND agency_id=? AND role IN('manager','driver')",[$s,iv('id'),$u['agency_id']]);ok();
case 'x_list':
 $u=need(['owner']);out(rows("SELECT x.id,x.spent_on,v.name vehicle,x.category,x.amount,x.note,u.name who FROM expenses x JOIN vehicles v ON v.id=x.vehicle_id JOIN users u ON u.id=x.user_id WHERE x.agency_id=? ORDER BY x.id DESC LIMIT 100",[$u['agency_id']]));
case 'x_add':
 $u=need(['owner','driver']);$vid=iv('vehicle_id');$c=$in['category']??'';$am=iv('amount');
 if(!in_array($c,$CATS))fail('Choose a category.');if($am<1)fail('Enter the amount.');
 $v=one('SELECT id,agency_id FROM vehicles WHERE id=?',[$vid]);if(!$v||$v['agency_id']!=$u['agency_id'])fail('Vehicle not found.',404);
 if($u['role']==='driver'&&!one('SELECT 1 FROM bookings WHERE driver_id=? AND vehicle_id=?',[$u['id'],$vid]))fail('You can add expenses only for your own trips.',403);
 run('INSERT INTO expenses(agency_id,vehicle_id,user_id,category,amount,note,spent_on) VALUES(?,?,?,?,?,?,CURDATE())',[$u['agency_id'],$vid,$u['id'],$c,$am,sv('note',160)]);ok();
case 'x_del':
 $u=need(['owner']);run('DELETE FROM expenses WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);ok();
case 'c_list':
 $u=need(['owner','manager']);
 out(rows("SELECT c.id,c.name,c.phone,COUNT(*) trips,COALESCE(SUM(CASE WHEN b.pay_status='verified' AND b.status<>'cancelled' THEN b.amount-b.fee END),0) spent,COALESCE(n.note,'') note FROM bookings b JOIN users c ON c.id=b.customer_id LEFT JOIN customer_notes n ON n.agency_id=b.agency_id AND n.customer_id=c.id WHERE b.agency_id=? GROUP BY c.id,c.name,c.phone,n.note ORDER BY trips DESC",[$u['agency_id']]));
case 'c_note':
 $u=need(['owner','manager']);if(!one('SELECT 1 FROM bookings WHERE agency_id=? AND customer_id=?',[$u['agency_id'],iv('customer_id')]))fail('Customer not found.',404);
 run('INSERT INTO customer_notes(agency_id,customer_id,note) VALUES(?,?,?) ON DUPLICATE KEY UPDATE note=VALUES(note)',[$u['agency_id'],iv('customer_id'),sv('note',500)]);ok();
case 'fin_report':
 $u=need(['owner']);$g=$u['agency_id'];
 out(['vehicles'=>rows("SELECT v.id,v.name,COALESCE((SELECT SUM(b.amount-b.fee) FROM bookings b WHERE b.vehicle_id=v.id AND b.pay_status='verified' AND b.status<>'cancelled'),0) income,COALESCE((SELECT SUM(x.amount) FROM expenses x WHERE x.vehicle_id=v.id),0) expense FROM vehicles v WHERE v.agency_id=?",[$g]),
 'cats'=>rows('SELECT category l,SUM(amount) a FROM expenses WHERE agency_id=? GROUP BY category',[$g]),
 'modes'=>rows("SELECT pay_mode m,SUM(amount-fee) a FROM bookings WHERE agency_id=? AND pay_status='verified' AND status<>'cancelled' GROUP BY pay_mode",[$g])]);
case 's_get':
 $u=need(['owner']);out(one('SELECT name,upi_id FROM agencies WHERE id=?',[$u['agency_id']]));
case 's_set':
 $u=need(['owner']);$up=sv('upi_id',80);if($up!==''&&!preg_match('/^[\w.\-]{2,}@[\w]{2,}$/',$up))fail('Enter a valid UPI ID like name@bank.');
 run('UPDATE agencies SET upi_id=? WHERE id=?',[$up?:null,$u['agency_id']]);ok();
case 'payinfo':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b)fail('Trip not found.',404);$r=one('SELECT name,upi_id FROM agencies WHERE id=?',[$b['agency_id']]);
 out(['amount'=>(int)$b['amount'],'agency'=>$r['name'],'upi'=>$r['upi_id']]);
case 'pay':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b)fail('Trip not found.',404);
 if(!in_array($b['status'],['confirmed','ongoing'])||$b['pay_status']!=='unpaid')fail('Payment is not needed for this trip right now.');
 $m=$in['mode']??'';$utr=sv('utr',20);
 if(!in_array($m,['upi','cash']))fail('Choose UPI or cash.');
 if($m==='upi'&&!preg_match('/^\d{12}$/',$utr))fail('Enter the 12-digit UPI reference number.');
 run("UPDATE bookings SET pay_status='claimed',pay_mode=?,utr=? WHERE id=?",[$m,$m==='upi'?$utr:null,$b['id']]);ok();
case 'track':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b||!$b['driver_id'])fail('No driver assigned yet.',404);
 if(!in_array($b['status'],['confirmed','ongoing']))fail('Tracking works during the trip.');
 $d=one('SELECT name,lat,lng,loc_at FROM users WHERE id=?',[$b['driver_id']]);
 out(['driver'=>$d['name'],'lat'=>$d['lat'],'lng'=>$d['lng'],'at'=>$d['loc_at'],'status'=>$b['status']]);
case 'dsp_create':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b)fail('Trip not found.',404);
 if(in_array($b['status'],['requested','rejected']))fail('You can report a problem once the booking is confirmed.');
 $c=$in['category']??'';if(!in_array($c,$DC))fail('Choose what went wrong.');$t=sv('text',1000);if(mb_strlen($t)<10)fail('Please describe the problem in at least 10 characters.');
 if($c!=='safety'&&one("SELECT 1 FROM disputes WHERE booking_id=? AND status<>'closed'",[$b['id']]))fail('You already have an open issue for this trip. Add your message there.');
 run('INSERT INTO disputes(booking_id,agency_id,customer_id,category,status) VALUES(?,?,?,?,?)',[$b['id'],$b['agency_id'],$u['id'],$c,$c==='safety'?'escalated':'open']);
 $id=$db->lastInsertId();run("INSERT INTO dispute_messages(dispute_id,user_id,role,message) VALUES(?,?,'customer',?)",[$id,$u['id'],$t]);out(['id'=>$id]);
case 'dsp_my':
 $u=need(['customer']);out(rows('SELECT d.id,d.booking_id,d.category,d.status,d.created_at,v.name vehicle FROM disputes d JOIN bookings b ON b.id=d.booking_id JOIN vehicles v ON v.id=b.vehicle_id WHERE d.customer_id=? ORDER BY d.id DESC LIMIT 50',[$u['id']]));
case 'dsp_list':
 $u=need(['admin','owner','manager']);$w=$u['role']==='admin'?'1=1':'d.agency_id='.(int)$u['agency_id'];
 out(rows("SELECT d.id,d.booking_id,d.category,d.status,d.created_at,c.name customer,c.phone cphone,v.name vehicle,a.name agency FROM disputes d JOIN users c ON c.id=d.customer_id JOIN bookings b ON b.id=d.booking_id JOIN vehicles v ON v.id=b.vehicle_id JOIN agencies a ON a.id=d.agency_id WHERE $w ORDER BY (d.status IN('escalated','open')) DESC,d.id DESC LIMIT 100"));
case 'dsp_get':
 $u=need(['customer','admin','owner','manager']);$d=dget(iv('id'),$u);if(!$d)fail('Issue not found.',404);
 out(['d'=>$d,'msgs'=>rows('SELECT m.role,m.message,m.created_at,u.name FROM dispute_messages m JOIN users u ON u.id=m.user_id WHERE m.dispute_id=? ORDER BY m.id',[$d['id']])]);
case 'dsp_msg':
 $u=need(['customer','admin','owner','manager']);$d=dget(iv('id'),$u);if(!$d)fail('Issue not found.',404);
 if($d['status']==='closed')fail('This issue is closed.');$t=sv('text',1000);if(mb_strlen($t)<2)fail('Write a message.');
 run('INSERT INTO dispute_messages(dispute_id,user_id,role,message) VALUES(?,?,?,?)',[$d['id'],$u['id'],$u['role'],$t]);
 if(in_array($u['role'],['owner','manager'])&&$d['status']==='open')run("UPDATE disputes SET status='agency_replied' WHERE id=?",[$d['id']]);ok();
case 'dsp_escalate':
 $u=need(['customer']);$d=dget(iv('id'),$u);if(!$d||!in_array($d['status'],['open','agency_replied','resolved']))fail('This issue cannot be escalated.');
 run("UPDATE disputes SET status='escalated' WHERE id=?",[$d['id']]);
 run("INSERT INTO dispute_messages(dispute_id,user_id,role,message) VALUES(?,?,'customer','I am not satisfied. Please look into this.')",[$d['id'],$u['id']]);ok();
case 'dsp_close':
 $u=need(['customer']);$d=dget(iv('id'),$u);if(!$d)fail('Issue not found.',404);run("UPDATE disputes SET status='closed' WHERE id=?",[$d['id']]);ok();
case 'dsp_resolve':
 $u=need(['admin','owner','manager']);$d=dget(iv('id'),$u);if(!$d)fail('Issue not found.',404);$t=sv('text',1000);if(mb_strlen($t)<5)fail('Write the outcome in a few words.');
 if($u['role']==='admin'){if($d['status']==='closed')fail('Already closed.');$ns='closed';$pre='Final decision from 99yatra: ';}
 else{if(!in_array($d['status'],['open','agency_replied']))fail('This issue is with 99yatra support now.');$ns='resolved';$pre='Agency resolution: ';}
 run('UPDATE disputes SET status=?,resolution=? WHERE id=?',[$ns,$t,$d['id']]);
 run('INSERT INTO dispute_messages(dispute_id,user_id,role,message) VALUES(?,?,?,?)',[$d['id'],$u['id'],$u['role'],$pre.$t]);ok();
case 'review':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b||$b['status']!=='completed')fail('You can rate a trip after it is completed.');
 $r=iv('rating');if($r<1||$r>5)fail('Choose 1 to 5 stars.');if(one('SELECT 1 FROM reviews WHERE booking_id=?',[$b['id']]))fail('You already rated this trip.');
 run('INSERT INTO reviews(booking_id,vehicle_id,agency_id,customer_id,rating,comment) VALUES(?,?,?,?,?,?)',[$b['id'],$b['vehicle_id'],$b['agency_id'],$u['id'],$r,sv('comment',300)]);ok();
}
