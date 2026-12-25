<?php
// Local packages and transfers, extra charges, service reminders, fleet report and data backup. Included by api.php.
// Staff actions are limited to the signed-in person's own agency_id.
function csv_safe($v){$s=(string)$v;return ($s!==''&&strpos("=+-@\t\r",$s[0])!==false)?"'".$s:$s;}
function backup_sets(){return [
 'bookings'=>"SELECT b.id,b.trip_date,b.pickup_time,b.end_date,v.name vehicle,c.name customer,c.phone customer_phone,d.name driver,b.from_city,b.to_city,b.qty,b.amount,b.fee,b.paid_amt,b.status,b.pay_status,b.pay_mode,b.cancel_fee,b.cancelled_by,b.cancel_reason,b.created_at FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users c ON c.id=b.customer_id LEFT JOIN users d ON d.id=b.driver_id WHERE b.agency_id=? ORDER BY b.id LIMIT 50000",
 'leads'=>"SELECT l.id,l.created_at,l.name,l.phone,l.source,l.service,l.from_city,l.to_city,l.travel_date,l.pax,l.status,u.name assigned_to,l.lost_reason,l.notes FROM leads l LEFT JOIN users u ON u.id=l.assigned_to WHERE l.agency_id=? ORDER BY l.id LIMIT 50000",
 'quotes'=>"SELECT id,created_at,code,customer_name,customer_phone,title,subtotal,tax_total,total,valid_until,status,items FROM quotes WHERE agency_id=? ORDER BY id LIMIT 50000",
 'invoices'=>"SELECT id,created_at,inv_no,booking_id,customer_name,customer_gstin,taxable,cgst,sgst,igst,total FROM invoices WHERE agency_id=? ORDER BY id LIMIT 50000",
 'customers'=>"SELECT c.name,c.phone,COUNT(*) trips,COALESCE(SUM(CASE WHEN b.status<>'cancelled' THEN b.amount-b.fee END),0) spent,MAX(b.trip_date) last_trip,COALESCE(n.note,'') note FROM bookings b JOIN users c ON c.id=b.customer_id LEFT JOIN customer_notes n ON n.agency_id=b.agency_id AND n.customer_id=c.id WHERE b.agency_id=? GROUP BY c.id,c.name,c.phone,n.note ORDER BY trips DESC LIMIT 50000",
 'expenses'=>"SELECT x.id,x.spent_on,v.name vehicle,x.category,x.amount,x.note FROM expenses x JOIN vehicles v ON v.id=x.vehicle_id WHERE x.agency_id=? ORDER BY x.id LIMIT 50000",
 'vehicles'=>"SELECT id,name,plate,type,mode,seats,rate,status,model_year,ac,fuel,gear,ins_expiry,odo_km,last_service_date,next_service_km,next_service_date FROM vehicles WHERE agency_id=? ORDER BY id LIMIT 50000",
 'service_log'=>"SELECT s.id,s.done_on,v.name vehicle,s.kind,s.odo_km,s.cost,s.note FROM service_log s JOIN vehicles v ON v.id=s.vehicle_id WHERE s.agency_id=? ORDER BY s.id LIMIT 50000",
 'ledger'=>"SELECT l.id,l.created_at,s.name supplier,l.kind,l.amount,l.booking_id,l.note FROM ledger l JOIN suppliers s ON s.id=l.supplier_id WHERE l.agency_id=? ORDER BY l.id LIMIT 50000",
 'tasks'=>"SELECT t.id,t.title,t.due_at,t.done,u.name assigned_to FROM tasks t JOIN users u ON u.id=t.assigned_to WHERE t.agency_id=? ORDER BY t.id LIMIT 50000",
 'packages'=>"SELECT p.id,v.name vehicle,p.kind,p.title,p.hours,p.km_incl,p.price,p.extra_km_rate,p.extra_hour_rate,p.from_place,p.to_place,p.active FROM packages p JOIN vehicles v ON v.id=p.vehicle_id WHERE p.agency_id=? ORDER BY p.id LIMIT 50000"];}
function pkg_get($id){return one("SELECT p.*,v.mode,v.status vstatus,a.status astatus FROM packages p JOIN vehicles v ON v.id=p.vehicle_id JOIN agencies a ON a.id=p.agency_id WHERE p.id=? AND p.active=1",[$id]);}
function pkg_check($p,$d,$t){
 if(!$p||$p['vstatus']!=='approved'||$p['astatus']!=='active'||$p['mode']!=='taxi')fail('This package is not available.',404);
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)||$d<date('Y-m-d'))fail('Pick today or a future date.');
 if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$t))fail('Choose the pickup time.');
 if(strtotime($d.' '.$t.':00')<time()+3600)fail('Choose a pickup time at least one hour from now.');}
function pkg_calc($p,$d,$t){$m=surge_for($p['agency_id'],$d,$t);$L=[['label'=>$p['title'],'amt'=>(int)$p['price']]];
 if($m!=1.0)$L[]=['label'=>($m>1?'Peak-time pricing':'Off-peak discount').' x'.rtrim(rtrim(number_format($m,2),'0'),'.'),'amt'=>(int)round($p['price']*($m-1))];
 $tot=0;foreach($L as $l)$tot+=$l['amt'];return ['lines'=>$L,'total'=>$tot,'mult'=>$m];}
switch($a){
/* ---- packages and transfers ---- */
case 'pkg_list':$u=stf();out(rows('SELECT p.*,v.name vehicle FROM packages p JOIN vehicles v ON v.id=p.vehicle_id WHERE p.agency_id=? ORDER BY p.id DESC',[$u['agency_id']]));
case 'pkg_add':
 $u=stf();$v=one("SELECT id FROM vehicles WHERE id=? AND agency_id=? AND mode='taxi'",[iv('vehicle_id'),$u['agency_id']]);if(!$v)fail('Choose one of your taxi vehicles (with driver).');
 $k=$in['kind']??'';if(!in_array($k,['local','transfer']))fail('Choose Local package or Transfer.');
 $t=sv('title',80);if(mb_strlen($t)<3)fail('Give it a title, for example 8 hours / 80 km.');if(iv('price')<1)fail('Enter the price.');
 $hr=iv('hours');$km=iv('km_incl');if($k==='local'&&($hr<1||$km<1))fail('A local package needs the hours and km included.');
 if($k==='transfer'&&(sv('from_place',80)===''||sv('to_place',80)===''))fail('Enter where the transfer starts and ends.');
 run('INSERT INTO packages(agency_id,vehicle_id,kind,title,hours,km_incl,price,extra_km_rate,extra_hour_rate,from_place,to_place) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$u['agency_id'],$v['id'],$k,$t,$hr?:null,$km?:null,iv('price'),max(0,(float)($in['extra_km_rate']??0))?:null,iv('extra_hour_rate')?:null,sv('from_place',80)?:null,sv('to_place',80)?:null]);ok();
case 'pkg_toggle':$u=stf();run('UPDATE packages SET active=? WHERE id=? AND agency_id=?',[iv('active')?1:0,iv('id'),$u['agency_id']]);ok();
case 'pkg_del':$u=stf();run('DELETE FROM packages WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);ok();
case 'pkg_public':
 $sl=preg_replace('/[^a-z0-9\-]/','',strtolower((string)($_GET['agency']??'')));
 out(rows("SELECT p.id,p.kind,p.title,p.hours,p.km_incl,p.price,p.extra_km_rate,p.extra_hour_rate,p.from_place,p.to_place,v.name vehicle,v.seats,IF(a.f_specs=1,v.ac,NULL) ac,COALESCE(a.brand,a.name) agency,a.cancel_hours,a.cancel_pct,a.cancel_cap,IF(a.f_helpline=1,a.control_phone,NULL) control_phone FROM packages p JOIN vehicles v ON v.id=p.vehicle_id AND v.status='approved' AND v.mode='taxi' JOIN agencies a ON a.id=p.agency_id AND a.status='active' WHERE p.active=1 AND (a.f_insurance=0 OR v.ins_expiry IS NULL OR v.ins_expiry>=CURDATE()) AND (?='' OR a.slug=?) ORDER BY p.kind,p.price LIMIT 60",[$sl,$sl]));
case 'pkg_quote':
 $p=pkg_get(iv('id'));$d=sv('date',10);$t=sv('time',5);pkg_check($p,$d,$t);$c=pkg_calc($p,$d,$t);out(['lines'=>$c['lines'],'total'=>$c['total'],'fee_pct'=>fee()]);
case 'pkg_book':
 $u=need(['customer']);$p=pkg_get(iv('id'));$d=sv('date',10);$t=sv('time',5);pkg_check($p,$d,$t);
 $pk=sv('pickup',80);if(mb_strlen($pk)<3)fail('Enter the pickup address or area.');
 $dr=sv('drop',80);if($p['kind']==='transfer'&&mb_strlen($dr)<2)$dr=(string)$p['to_place'];
 if(clash($p['agency_id'],$p['vehicle_id'],0,$d,$d,0))fail('This vehicle is not available on that date. Please choose another date or package.',409);
 $c=pkg_calc($p,$d,$t);$fa=(int)round($c['total']*fee()/100);$amt=$c['total']+$fa;
 run('INSERT INTO bookings(vehicle_id,agency_id,customer_id,from_city,to_city,trip_date,pickup_time,surge_mult,qty,amount,fee,pin,fare_json,package_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$p['vehicle_id'],$p['agency_id'],$u['id'],$pk,$dr,$d,$t,$c['mult'],$p['km_incl']?:1,$amt,$fa,(string)random_int(1000,9999),json_encode($c['lines']),$p['id']]);
 $bid=$db->lastInsertId();via_mark($bid,$p['agency_id'],$in);out(['id'=>$bid,'amount'=>$amt]);
/* ---- extra charge on a trip (extra km, waiting, toll paid by the agency) ---- */
case 'b_extra':
 $u=stf();$b=owned(iv('id'),$u);if(!$b)fail('Booking not found.',404);$am=iv('amount');$why=sv('reason',80);
 if(in_array($b['status'],['cancelled','rejected']))fail('This booking is closed.');
 if($am<1||$am>200000)fail('Enter the extra amount in rupees.');if(mb_strlen($why)<3)fail('Write what the extra charge is for, for example extra 12 km.');
 $L=json_decode((string)$b['fare_json'],true);if(!is_array($L))$L=[];$L[]=['label'=>'Extra: '.$why,'amt'=>$am];
 run('UPDATE bookings SET amount=amount+?,fare_json=? WHERE id=?',[$am,json_encode($L),$b['id']]);
 run("UPDATE bookings SET pay_status='claimed' WHERE id=? AND pay_status='verified' AND paid_amt<amount",[$b['id']]);ok();
/* ---- service reminders ---- */
case 'svc_list':
 $u=stf();$ag=$u['agency_id'];
 out(['vehicles'=>rows("SELECT id,name,plate,odo_km,last_service_date,next_service_km,next_service_date,CASE WHEN (next_service_date IS NOT NULL AND next_service_date<CURDATE()) OR (next_service_km IS NOT NULL AND odo_km IS NOT NULL AND odo_km>=next_service_km) THEN 'due' WHEN (next_service_date IS NOT NULL AND next_service_date<=DATE_ADD(CURDATE(),INTERVAL 15 DAY)) OR (next_service_km IS NOT NULL AND odo_km IS NOT NULL AND odo_km>=next_service_km-500) THEN 'soon' ELSE 'ok' END state FROM vehicles WHERE agency_id=? ORDER BY name",[$ag]),
 'log'=>rows('SELECT s.id,s.done_on,v.name vehicle,s.kind,s.odo_km,s.cost,s.note FROM service_log s JOIN vehicles v ON v.id=s.vehicle_id WHERE s.agency_id=? ORDER BY s.id DESC LIMIT 50',[$ag])]);
case 'svc_log':
 $u=stf();$ag=$u['agency_id'];$v=one('SELECT id FROM vehicles WHERE id=? AND agency_id=?',[iv('vehicle_id'),$ag]);if(!$v)fail('Choose one of your vehicles.');
 $dn=sv('done_on',10);if(!dt($dn)||$dn>date('Y-m-d'))fail('Enter the date the work was done. It cannot be in the future.');
 $kd=sv('kind',40);if($kd==='')fail('Choose the kind of work.');$odo=iv('odo_km');if($odo<0||$odo>2000000)fail('Enter a valid odometer reading.');
 $cost=max(0,iv('cost'));$nk=iv('next_km');$nd=sv('next_date',10);if($nd!==''&&!dt($nd))fail('Enter a valid next service date.');
 run('INSERT INTO service_log(agency_id,vehicle_id,done_on,odo_km,kind,cost,note) VALUES(?,?,?,?,?,?,?)',[$ag,$v['id'],$dn,$odo?:null,$kd,$cost,sv('note',160)?:null]);
 run('UPDATE vehicles SET last_service_date=?,next_service_km=?,next_service_date=?,odo_km=COALESCE(?,odo_km) WHERE id=?',[$dn,$nk?:null,$nd?:null,$odo?:null,$v['id']]);
 if($cost>0)run("INSERT INTO expenses(agency_id,vehicle_id,user_id,category,amount,note,spent_on) VALUES(?,?,?,'Maintenance',?,?,?)",[$ag,$v['id'],$u['id'],$cost,'Service: '.$kd,$dn]);ok();
case 'odo_set':
 $u=stf();$o=iv('odo_km');if($o<0||$o>2000000)fail('Enter a valid odometer reading.');run('UPDATE vehicles SET odo_km=? WHERE id=? AND agency_id=?',[$o,iv('vehicle_id'),$u['agency_id']]);ok();
/* ---- fleet report ---- */
case 'fleet_report':
 $u=need(['owner']);$ag=$u['agency_id'];$dy=max(7,min(365,(int)($_GET['days']??30)));$x=endx();$from=date('Y-m-d',strtotime('-'.($dy-1).' day'));$to=date('Y-m-d');
 $by=[];foreach(rows('SELECT id,name,plate FROM vehicles WHERE agency_id=? ORDER BY name',[$ag]) as $v)$by[$v['id']]=['id'=>$v['id'],'name'=>$v['name'],'plate'=>$v['plate'],'days'=>0,'trips'=>0,'km'=>0,'rev'=>0,'exp'=>0];
 foreach(rows("SELECT b.vehicle_id,b.trip_date s,$x e,b.amount-b.fee rev,CASE WHEN v.mode='taxi' THEN b.qty ELSE 0 END km FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.agency_id=? AND b.status IN('confirmed','ongoing','completed') AND b.trip_date<=? AND $x>=?",[$ag,$to,$from]) as $b){
  if(!isset($by[$b['vehicle_id']]))continue;$s0=max($b['s'],$from);$e0=min($b['e'],$to);
  if($e0>=$s0)$by[$b['vehicle_id']]['days']+=(int)((strtotime($e0)-strtotime($s0))/86400)+1;
  if($b['s']>=$from&&$b['s']<=$to){$by[$b['vehicle_id']]['trips']++;$by[$b['vehicle_id']]['km']+=(int)$b['km'];$by[$b['vehicle_id']]['rev']+=(int)$b['rev'];}}
 foreach(rows('SELECT vehicle_id,SUM(amount) a FROM expenses WHERE agency_id=? AND spent_on BETWEEN ? AND ? GROUP BY vehicle_id',[$ag,$from,$to]) as $e)if(isset($by[$e['vehicle_id']]))$by[$e['vehicle_id']]['exp']=(int)$e['a'];
 $out=[];foreach($by as $r){$r['days']=min($r['days'],$dy);$r['util']=(int)round($r['days']*100/$dy);$r['rpk']=$r['km']>0?round($r['rev']/$r['km'],1):null;$r['profit']=$r['rev']-$r['exp'];$out[]=$r;}
 usort($out,function($p,$q){return $q['profit']<=>$p['profit'];});out(['days'=>$dy,'rows'=>$out]);
/* ---- backup ---- */
case 'backup_csv':
 $u=need(['owner']);$set=(string)($_GET['set']??'');$sets=backup_sets();if(!isset($sets[$set]))fail('Unknown data set.',404);
 $st=$db->prepare($sets[$set]);$st->execute([$u['agency_id']]);run('UPDATE agencies SET last_backup=NOW() WHERE id=?',[$u['agency_id']]);
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$set.'-'.date('Y-m-d').'.csv"');
 $o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");$first=true;
 while($r=$st->fetch()){if($first){fputcsv($o,array_keys($r));$first=false;}fputcsv($o,array_map('csv_safe',array_values($r)));}
 if($first)fputcsv($o,['No rows']);fclose($o);exit;
case 'backup_json':
 $u=need(['owner']);$ag=one('SELECT name FROM agencies WHERE id=?',[$u['agency_id']]);$res=['exported_at'=>date('c'),'agency'=>$ag['name']];
 foreach(backup_sets() as $k=>$sql){$st=$db->prepare($sql);$st->execute([$u['agency_id']]);$res[$k]=$st->fetchAll();}
 run('UPDATE agencies SET last_backup=NOW() WHERE id=?',[$u['agency_id']]);
 header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="mangalyatra-backup-'.date('Y-m-d').'.json"');
 echo json_encode($res,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR);exit;
}
