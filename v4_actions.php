<?php
// v4 additions, included by api.php: driver cash ledger, platform dues, batch GPS sync, digital yatra pass.
// Nothing here holds customer money. Customers pay the agency directly; this only records who holds what.
function cash_bal($ag,$d){$r=one("SELECT COALESCE(SUM(CASE WHEN kind='collected' THEN amount ELSE -amount END),0) bal FROM cash_ledger WHERE agency_id=? AND driver_id=?",[$ag,$d]);return (int)$r['bal'];}
function plat_due($ag){$f=(int)one("SELECT COALESCE(SUM(fee),0) c FROM bookings WHERE agency_id=? AND pay_status='verified' AND status<>'cancelled'",[$ag])['c'];$p=(int)one('SELECT COALESCE(SUM(amount),0) c FROM platform_payments WHERE agency_id=?',[$ag])['c'];return ['fees'=>$f,'paid'=>$p,'due'=>$f-$p];}
switch($a){
case 'cash_list':
 $u=stf();out(rows("SELECT u.id,u.name,COALESCE(SUM(CASE WHEN c.kind='collected' THEN c.amount END),0) collected,COALESCE(SUM(CASE WHEN c.kind='handover' THEN c.amount END),0) handed FROM users u LEFT JOIN cash_ledger c ON c.driver_id=u.id AND c.agency_id=u.agency_id WHERE u.agency_id=? AND u.role='driver' GROUP BY u.id,u.name ORDER BY u.name",[$u['agency_id']]));
case 'cash_log':
 $u=stf();out(rows('SELECT id,kind,amount,note,booking_id,created_at FROM cash_ledger WHERE agency_id=? AND driver_id=? ORDER BY id DESC LIMIT 100',[$u['agency_id'],iv('driver_id')?:(int)($_GET['driver_id']??0)]));
case 'cash_handover':
 $u=stf();$d=iv('driver_id');if(!one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role='driver'",[$d,$u['agency_id']]))fail('Choose a driver from your team.');
 $am=iv('amount');$bal=cash_bal($u['agency_id'],$d);if($am<1||$am>$bal)fail('Enter an amount between 1 and '.$bal.'.');
 run("INSERT INTO cash_ledger(agency_id,driver_id,kind,amount,note) VALUES(?,?,'handover',?,?)",[$u['agency_id'],$d,$am,sv('note',100)?:'Cash handed over']);ok();
case 'my_cash':
 $u=need(['driver']);out(['balance'=>cash_bal($u['agency_id'],$u['id'])]);
case 'plat_mine':
 $u=need(['owner']);out(plat_due($u['agency_id']));
case 'plat_list':
 need(['admin']);$l=rows("SELECT id,name FROM agencies WHERE status<>'pending' ORDER BY name");foreach($l as &$x)$x+=plat_due($x['id']);unset($x);out($l);
case 'plat_pay':
 need(['admin']);if(!one('SELECT 1 FROM agencies WHERE id=?',[iv('agency_id')]))fail('Agency not found.',404);if(iv('amount')<1)fail('Enter the amount received.');
 run('INSERT INTO platform_payments(agency_id,amount,note) VALUES(?,?,?)',[iv('agency_id'),iv('amount'),sv('note',100)?:'Payment received']);ok();
case 'loc_batch':
 $u=need(['driver']);$now=time();$cl=[];
 foreach(array_slice((array)($in['pts']??[]),0,100) as $p){if(!is_array($p))continue;$la=(float)($p['lat']??999);$ln=(float)($p['lng']??999);if(abs($la)>90||abs($ln)>180)continue;$t=(int)(((float)($p['t']??0))/1000);if($t<$now-172800||$t>$now+120)$t=$now;$cl[]=[$la,$ln,$t];}
 if(!$cl)fail('No valid points.');
 usort($cl,function($x,$y){return $x[2]<=>$y[2];});$lp=end($cl);
 run('UPDATE users SET lat=?,lng=?,loc_at=FROM_UNIXTIME(?) WHERE id=? AND (loc_at IS NULL OR loc_at<=FROM_UNIXTIME(?))',[$lp[0],$lp[1],$lp[2],$u['id'],$lp[2]]);
 $tb=one("SELECT b.id,b.route_pts,a.dev_km,a.f_alerts FROM bookings b JOIN agencies a ON a.id=b.agency_id WHERE b.driver_id=? AND b.status='ongoing' ORDER BY b.id DESC LIMIT 1",[$u['id']]);
 if($tb){
  if((int)one('SELECT COUNT(*) c FROM loc_trail WHERE booking_id=?',[$tb['id']])['c']<3000)foreach($cl as $p)run('INSERT INTO loc_trail(booking_id,driver_id,lat,lng,seen_at) VALUES(?,?,?,?,FROM_UNIXTIME(?))',[$tb['id'],$u['id'],$p[0],$p[1],$p[2]]);
  if((int)$tb['f_alerts']===1&&$tb['route_pts']){$dk=route_dist($lp[0],$lp[1],json_decode($tb['route_pts'],true));if($dk!==null){$off=$dk>(float)$tb['dev_km']?1:0;run('UPDATE bookings SET dev_flag=?,dev_km=?,dev_at=IF(?=1,NOW(),dev_at) WHERE id=?',[$off,round($dk,1),$off,$tb['id']]);}}
 }
 out(['ok'=>1,'saved'=>count($cl)]);
case 'pass_get':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b)fail('Trip not found.',404);
 if(!in_array($b['status'],['confirmed','ongoing','completed']))fail('The yatra pass is available once the agency confirms the trip.');
 $t=$b['pass_token']?:bin2hex(random_bytes(8));if(!$b['pass_token'])run('UPDATE bookings SET pass_token=? WHERE id=?',[$t,$b['id']]);out(['token'=>$t]);
case 'pass_public':
 $k=preg_replace('/[^a-f0-9]/','',(string)($_GET['k']??''));if(strlen($k)!==16)fail('This pass is not valid.',404);
 $b=one("SELECT b.id,b.status,b.from_city,b.to_city,b.trip_date,b.end_date,b.pickup_time,SUBSTRING_INDEX(c.name,' ',1) traveller,v.name vehicle,v.plate,SUBSTRING_INDEX(d.name,' ',1) driver,COALESCE(a.brand,a.name) agency FROM bookings b JOIN users c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id JOIN agencies a ON a.id=b.agency_id LEFT JOIN users d ON d.id=b.driver_id WHERE b.pass_token=?",[$k]);
 if(!$b)fail('This pass is not valid.',404);
 $b['valid']=in_array($b['status'],['confirmed','ongoing'])?1:0;$b['ref']='MY-'.$b['id'];out($b);
}
