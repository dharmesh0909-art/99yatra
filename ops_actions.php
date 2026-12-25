<?php
// Sales, operations, accounts, documents and bus departures. Included by api.php.
// Every staff action is limited to the signed-in person's own agency_id.
function okp($p){return ph_ok($p);}
function dt($d){return is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4));}
function g($r,$k,$d=''){return trim((string)($r[$k]??$d));}
function stf(){return need(['owner','manager']);}
function qcalc($items){$sub=0;$tax=0;$out=[];foreach(array_slice((array)$items,0,30) as $it){$it=(array)$it;$l=mb_substr(g($it,'label'),0,80);$q=max(0,(float)($it['qty']??0));$r=max(0,(float)($it['rate']??0));$m=max(0,min(200,(float)($it['markup']??0)));$t=max(0,min(40,(float)($it['tax']??0)));if($l===''||$q<=0)continue;$u=$r*(1+$m/100);$a=$u*$q;$sub+=$a;$tax+=$a*$t/100;$out[]=['label'=>$l,'qty'=>$q,'rate'=>$r,'markup'=>$m,'tax'=>$t,'unit'=>round($u,2),'amount'=>round($a,2)];}return ['items'=>$out,'sub'=>(int)round($sub),'tax'=>(int)round($tax),'total'=>(int)round($sub+$tax)];}
function cust_for($name,$phone){$x=one('SELECT id,role FROM users WHERE phone=?',[$phone]);if($x){if($x['role']!=='customer')fail('This number belongs to a partner account.');return (int)$x['id'];}global $db;run("INSERT INTO users(name,phone,password_hash,role) VALUES(?,?,'!','customer')",[mb_substr($name,0,100),$phone]);return (int)$db->lastInsertId();}
function auto_assign($ag){$r=one("SELECT u.id FROM users u WHERE u.agency_id=? AND u.role='manager' AND u.status='active' ORDER BY (SELECT COUNT(*) FROM leads l WHERE l.assigned_to=u.id AND l.status IN('new','contacted','quoted','negotiating')),u.id LIMIT 1",[$ag]);return $r?(int)$r['id']:null;}
function lead_check($ag,$d){$n=g($d,'name');$p=substr(preg_replace('/\D/','',g($d,'phone')),-10);
 if(mb_strlen($n)<2)return 'Enter the customer name.';if(!okp($p))return 'Enter a valid 10-digit mobile number.';
 if(g($d,'travel_date')!==''&&!dt(g($d,'travel_date')))return 'Travel date must look like 2026-12-31.';
 if(one("SELECT id FROM leads WHERE agency_id=? AND phone=? AND status IN('new','contacted','quoted','negotiating')",[$ag,$p]))return 'An open lead with this number already exists.';return '';}
function lead_make($ag,$d,$sub=null){global $db;$p=substr(preg_replace('/\D/','',g($d,'phone')),-10);$cu=one("SELECT id FROM users WHERE phone=? AND role='customer'",[$p]);
 run('INSERT INTO leads(agency_id,name,phone,source,service,from_city,to_city,travel_date,pax,notes,assigned_to,customer_id,sub_agent_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$ag,mb_substr(g($d,'name'),0,100),$p,in_array(g($d,'source'),['call','whatsapp','website','walkin','sub_agent','other'])?g($d,'source'):'other',in_array(g($d,'service'),['taxi','rent','bus','bike'])?g($d,'service'):'taxi',mb_substr(g($d,'from_city'),0,60),mb_substr(g($d,'to_city'),0,60),g($d,'travel_date')?:null,max(0,min(200,(int)g($d,'pax','0'))),mb_substr(g($d,'notes'),0,300),auto_assign($ag),$cu?$cu['id']:null,$sub]);$lid=(int)$db->lastInsertId();
 $as=one('SELECT assigned_to FROM leads WHERE id=?',[$lid]);$to=($as&&$as['assigned_to'])?(int)$as['assigned_to']:(int)(one("SELECT id FROM users WHERE agency_id=? AND role='owner' LIMIT 1",[$ag])['id']??0);
 if($to)run('INSERT INTO tasks(agency_id,lead_id,assigned_to,title,due_at,created_by) VALUES(?,?,?,?,DATE_ADD(NOW(),INTERVAL 2 HOUR),?)',[$ag,$lid,$to,'Call the new lead',$to]);
 return $lid;}
function make_booking($u,$d){global $db;$ag=(int)$u['agency_id'];
 $n=g($d,'name');$p=substr(preg_replace('/\D/','',g($d,'phone')),-10);if(mb_strlen($n)<2)fail('Enter the customer name.');if(!okp($p))fail('Enter a valid 10-digit customer mobile number.');
 $v=one('SELECT * FROM vehicles WHERE id=? AND agency_id=?',[(int)($d['vehicle_id']??0),$ag]);if(!$v)fail('Choose one of your vehicles.');
 $s=g($d,'date');if(!dt($s)||$s<date('Y-m-d'))fail('Choose today or a future date.');$e=g($d,'end');if($e!==''&&(!dt($e)||$e<$s))fail('The end date must be on or after the start date.');
 $q=(int)($d['qty']??0);$am=(int)($d['amount']??0);if($q<1)fail('Enter the distance (km) or the number of days.');if($am<1)fail('Enter the total amount.');
 $adv=max(0,(int)($d['advance']??0));if($adv>$am)fail('The advance cannot be more than the total.');$m=g($d,'mode','cash');if(!in_array($m,['upi','cash']))$m='cash';
 $did=(int)($d['driver_id']??0);if($did&&!one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role='driver' AND status='active'",[$did,$ag]))fail('Choose a driver from your team.');
 $en=$e?:(($v['mode']==='rent')?date('Y-m-d',strtotime($s.' +'.($q-1).' day')):$s);
 $cm=clash($ag,$v['id'],$did,$s,$en,0);if($cm)fail($cm,409);
 $cid=cust_for($n,$p);$ps=$adv>=$am?'verified':($adv>0?'claimed':'unpaid');
 run("INSERT INTO bookings(vehicle_id,agency_id,customer_id,driver_id,from_city,to_city,trip_date,end_date,qty,amount,fee,status,pay_status,pay_mode,paid_amt,pin,quote_id,lead_id,source) VALUES(?,?,?,?,?,?,?,?,?,?,0,'confirmed',?,?,?,?,?,?,'agency')",[$v['id'],$ag,$cid,$did?:null,mb_substr(g($d,'from_city','Bhopal'),0,80),mb_substr(g($d,'to_city'),0,80),$s,$e?:null,$q,$am,$ps,$adv?$m:null,$adv,(string)random_int(1000,9999),(int)($d['quote_id']??0)?:null,(int)($d['lead_id']??0)?:null]);
 $bid=(int)$db->lastInsertId();
 if(!empty($d['lead_id']))run("UPDATE leads SET status='won',booking_id=?,customer_id=? WHERE id=? AND agency_id=?",[$bid,$cid,(int)$d['lead_id'],$ag]);
 if(!empty($d['quote_id']))run("UPDATE quotes SET status='accepted' WHERE id=? AND agency_id=?",[(int)$d['quote_id'],$ag]);
 return $bid;}
function brand($agid){return one('SELECT COALESCE(brand,name) brand,tagline,gstin,address,pub_phone FROM agencies WHERE id=?',[$agid]);}
function inv_out($i){$i['items']=json_decode($i['items'],true);$i['agency']=brand($i['agency_id']);unset($i['agency_id']);return $i;}
switch($a){
case 'team_sales':$u=stf();out(rows("SELECT id,name,role FROM users WHERE agency_id=? AND role IN('owner','manager') AND status='active' ORDER BY role DESC,name",[$u['agency_id']]));
/* ---- leads ---- */
case 'lead_add':$u=stf();$e=lead_check($u['agency_id'],$in);if($e)fail($e,409);out(['id'=>lead_make($u['agency_id'],$in)]);
case 'lead_list':$u=stf();out(rows("SELECT l.*,u.name assignee,TIMESTAMPDIFF(HOUR,l.created_at,NOW()) age,(SELECT COUNT(*) FROM quotes q WHERE q.lead_id=l.id) quotes,(SELECT MIN(t.due_at) FROM tasks t WHERE t.lead_id=l.id AND t.done=0) next_task,sa.name sub_agent FROM leads l LEFT JOIN users u ON u.id=l.assigned_to LEFT JOIN subagents sa ON sa.id=l.sub_agent_id WHERE l.agency_id=? ORDER BY l.id DESC LIMIT 300",[$u['agency_id']]));
case 'lead_update':
 $u=stf();$l=one('SELECT * FROM leads WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$l)fail('Lead not found.',404);
 $st=$in['status']??$l['status'];if(!in_array($st,['new','contacted','quoted','negotiating','won','lost']))fail('Bad status.');
 $lr=sv('lost_reason',100);if($st==='lost'&&$lr==='')fail('Write why the lead was lost.');
 $as=array_key_exists('assigned_to',$in)?iv('assigned_to'):(int)$l['assigned_to'];
 if($as&&!one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role IN('owner','manager') AND status='active'",[$as,$u['agency_id']]))fail('Choose someone from your team.');
 run('UPDATE leads SET status=?,assigned_to=?,lost_reason=? WHERE id=?',[$st,$as?:null,$st==='lost'?$lr:null,$l['id']]);ok();
case 'lead_bulk':
 $u=stf();$as=iv('assigned_to');if(!one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role IN('owner','manager') AND status='active'",[$as,$u['agency_id']]))fail('Choose someone from your team.');
 $n=0;foreach(array_slice((array)($in['ids']??[]),0,200) as $i)$n+=run('UPDATE leads SET assigned_to=? WHERE id=? AND agency_id=?',[$as,(int)$i,$u['agency_id']]);out(['updated'=>$n]);
case 'lead_import':
 $u=stf();$okn=0;$er=[];foreach(array_slice((array)($in['rows']??[]),0,200) as $i=>$r){$r=(array)$r;$e=lead_check($u['agency_id'],$r);if($e){$er[]=['row'=>$i+2,'msg'=>$e];continue;}lead_make($u['agency_id'],$r);$okn++;}out(['added'=>$okn,'errors'=>$er]);
/* ---- tasks and follow-ups ---- */
case 'task_add':
 $u=stf();$t=sv('title',150);$d=sv('due_at',16);if(mb_strlen($t)<2)fail('Write the task.');if(!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}$/',$d))fail('Choose the date and time.');
 $as=iv('assigned_to')?:(int)$u['id'];if(!one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role IN('owner','manager')",[$as,$u['agency_id']]))fail('Choose someone from your team.');
 run('INSERT INTO tasks(agency_id,lead_id,booking_id,assigned_to,title,due_at,created_by) VALUES(?,?,?,?,?,?,?)',[$u['agency_id'],iv('lead_id')?:null,iv('booking_id')?:null,$as,$t,str_replace('T',' ',$d).':00',$u['id']]);ok();
case 'task_list':
 $u=stf();$w=($u['role']==='owner'&&!empty($_GET['all']))?'':' AND t.assigned_to='.(int)$u['id'];
 out(['now'=>one('SELECT NOW() n')['n'],'tasks'=>rows("SELECT t.id,t.title,t.due_at,t.done,t.lead_id,t.booking_id,u.name assignee,l.name lead FROM tasks t JOIN users u ON u.id=t.assigned_to LEFT JOIN leads l ON l.id=t.lead_id WHERE t.agency_id=? $w AND (t.done=0 OR t.due_at>DATE_SUB(NOW(),INTERVAL 7 DAY)) ORDER BY t.done,t.due_at LIMIT 200",[$u['agency_id']])]);
case 'task_done':
 $u=stf();run('UPDATE tasks SET done=? WHERE id=? AND agency_id=? AND (assigned_to=? OR ?)',[iv('done')?1:0,iv('id'),$u['agency_id'],$u['id'],$u['role']==='owner'?1:0]);ok();
/* ---- quotations ---- */
case 'quote_save':
 $u=stf();$id=iv('id');$c=qcalc($in['items']??[]);if(!$c['items'])fail('Add at least one cost line.');
 $nm=sv('customer_name',100);$ph=substr(preg_replace('/\D/','',sv('customer_phone',20)),-10);if(mb_strlen($nm)<2)fail('Enter the customer name.');if($ph!==''&&!okp($ph))fail('Enter a valid 10-digit mobile number.');
 $vu=sv('valid_until',10);if($vu!==''&&!dt($vu))fail('Enter a valid date.');
 $f=[iv('lead_id')?:null,$nm,$ph?:null,sv('title',120),json_encode($c['items']),$c['sub'],$c['tax'],$c['total'],$vu?:null,sv('terms',600)];
 if($id){if(!one('SELECT id FROM quotes WHERE id=? AND agency_id=?',[$id,$u['agency_id']]))fail('Quote not found.',404);run('UPDATE quotes SET lead_id=?,customer_name=?,customer_phone=?,title=?,items=?,subtotal=?,tax_total=?,total=?,valid_until=?,terms=? WHERE id=?',array_merge($f,[$id]));}
 else{run('INSERT INTO quotes(lead_id,customer_name,customer_phone,title,items,subtotal,tax_total,total,valid_until,terms,agency_id,code,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',array_merge($f,[$u['agency_id'],bin2hex(random_bytes(6)),$u['id']]));$id=(int)$db->lastInsertId();}
 if(iv('lead_id'))run("UPDATE leads SET status='quoted' WHERE id=? AND agency_id=? AND status IN('new','contacted')",[iv('lead_id'),$u['agency_id']]);
 $q=one('SELECT code FROM quotes WHERE id=?',[$id]);out(['id'=>$id,'code'=>$q['code'],'total'=>$c['total']]);
case 'quote_list':$u=stf();out(rows('SELECT id,code,customer_name,customer_phone,title,total,status,valid_until,created_at,lead_id FROM quotes WHERE agency_id=? ORDER BY id DESC LIMIT 200',[$u['agency_id']]));
case 'quote_get':$u=stf();$q=one('SELECT * FROM quotes WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$q)fail('Quote not found.',404);$q['items']=json_decode($q['items'],true);out($q);
case 'quote_dup':
 $u=stf();$q=one('SELECT * FROM quotes WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$q)fail('Quote not found.',404);
 run("INSERT INTO quotes(agency_id,lead_id,code,customer_name,customer_phone,title,items,subtotal,tax_total,total,valid_until,terms,created_by) VALUES(?,NULL,?,?,?,?,?,?,?,?,NULL,?,?)",[$u['agency_id'],bin2hex(random_bytes(6)),$q['customer_name'],$q['customer_phone'],$q['title'],$q['items'],$q['subtotal'],$q['tax_total'],$q['total'],$q['terms'],$u['id']]);out(['id'=>$db->lastInsertId()]);
case 'quote_status':
 $u=stf();$s=$in['status']??'';if(!in_array($s,['sent','accepted','rejected']))fail('Bad status.');run('UPDATE quotes SET status=? WHERE id=? AND agency_id=?',[$s,iv('id'),$u['agency_id']]);
 if($s==='sent'){$q=one('SELECT id,lead_id FROM quotes WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if($q&&!one('SELECT 1 FROM tasks WHERE agency_id=? AND title=? AND done=0',[$u['agency_id'],'Follow up quote #'.$q['id']]))run('INSERT INTO tasks(agency_id,lead_id,assigned_to,title,due_at,created_by) VALUES(?,?,?,?,DATE_ADD(NOW(),INTERVAL 3 DAY),?)',[$u['agency_id'],$q['lead_id']?:null,$u['id'],'Follow up quote #'.$q['id'],$u['id']]);}
 ok();
case 'quote_public':
 $q=one('SELECT id,agency_id,code,customer_name,title,items,subtotal,tax_total,total,valid_until,terms,status,created_at FROM quotes WHERE code=?',[preg_replace('/[^a-f0-9]/','',(string)($_GET['c']??''))]);if(!$q)fail('Quote not found.',404);
 $q['items']=json_decode($q['items'],true);$q['agency']=brand($q['agency_id']);unset($q['agency_id'],$q['id']);out($q);
case 'quote_accept':
 $n=run("UPDATE quotes SET status='accepted' WHERE code=? AND status IN('draft','sent') AND (valid_until IS NULL OR valid_until>=CURDATE())",[preg_replace('/[^a-f0-9]/','',(string)($in['code']??''))]);$n?ok():fail('This quote cannot be accepted. It may have expired. Please contact the agency.');
case 'quote_book':
 $u=stf();$q=one('SELECT * FROM quotes WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if(!$q)fail('Quote not found.',404);$ph=substr(preg_replace('/\D/','',(string)($q['customer_phone']?:g($in,'phone'))),-10);if(!okp($ph))fail('Enter the customer mobile number.');
  if(!$q['customer_phone'])run('UPDATE quotes SET customer_phone=? WHERE id=?',[$ph,$q['id']]);
  out(['id'=>make_booking($u,array_merge($in,['name'=>$q['customer_name'],'phone'=>$ph,'amount'=>$q['total'],'quote_id'=>$q['id'],'lead_id'=>$q['lead_id']]))]);
case 'book_new':$u=stf();out(['id'=>make_booking($u,$in)]);
/* ---- calendar ---- */
case 'cal':
 $u=stf();$ag=$u['agency_id'];$y=max(2020,min(2100,(int)($_GET['y']??date('Y'))));$m=max(1,min(12,(int)($_GET['m']??date('n'))));$s=sprintf('%04d-%02d-01',$y,$m);$e=date('Y-m-t',strtotime($s));$x=endx();
 out(['days'=>(int)date('t',strtotime($s)),'vehicles'=>rows('SELECT id,name FROM vehicles WHERE agency_id=? ORDER BY name',[$ag]),'drivers'=>rows("SELECT id,name FROM users WHERE agency_id=? AND role='driver' AND status='active' ORDER BY name",[$ag]),
 'bookings'=>rows("SELECT b.id,b.vehicle_id,b.driver_id,b.status,b.trip_date s,$x e,c.name customer FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users c ON c.id=b.customer_id WHERE b.agency_id=? AND b.status IN('requested','confirmed','ongoing','completed') AND b.trip_date<=? AND $x>=?",[$ag,$e,$s]),
 'blocks'=>rows('SELECT id,vehicle_id,from_date s,to_date e,reason FROM vblocks WHERE agency_id=? AND from_date<=? AND to_date>=?',[$ag,$e,$s])]);
case 'vblock_add':
 $u=stf();$f=sv('from_date',10);$t=sv('to_date',10);if(!dt($f)||!dt($t)||$t<$f)fail('Choose valid dates. The end date cannot be before the start.');
 if(!one('SELECT 1 FROM vehicles WHERE id=? AND agency_id=?',[iv('vehicle_id'),$u['agency_id']]))fail('Choose one of your vehicles.');
 $cm=clash($u['agency_id'],iv('vehicle_id'),0,$f,$t,0);if($cm&&strpos($cm,'booked')!==false)fail($cm,409);
 run('INSERT INTO vblocks(agency_id,vehicle_id,from_date,to_date,reason) VALUES(?,?,?,?,?)',[$u['agency_id'],iv('vehicle_id'),$f,$t,sv('reason',80)?:'Maintenance']);ok();
case 'vblock_del':$u=stf();run('DELETE FROM vblocks WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);ok();
/* ---- agency settings, branding, sub-agents ---- */
case 'agency_get':$u=stf();out(one('SELECT name,upi_id,gstin,address,pub_phone,brand,tagline,gst_pct,slug,cancel_hours,cancel_pct,cancel_cap,control_phone,control_note,dev_km,stale_min,f_insurance,f_helpline,f_surge,f_night,f_alerts,f_driver,f_specs,f_terms FROM agencies WHERE id=?',[$u['agency_id']]));
case 'agency_set':
 $u=need(['owner']);$up=sv('upi_id',80);$gs=strtoupper(sv('gstin',15));$sl=strtolower(sv('slug',30));$ph=substr(preg_replace('/\D/','',sv('pub_phone',20)),-10);
 if($up!==''&&!preg_match('/^[\w.\-]{2,}@[\w]{2,}$/',$up))fail('Enter a valid UPI ID like name@bank.');
 if($gs!==''&&!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/',$gs))fail('Enter a valid 15-character GSTIN, or leave it empty.');
 if($sl!==''&&!preg_match('/^[a-z0-9\-]{3,30}$/',$sl))fail('Booking link name: 3 to 30 letters, numbers or hyphens.');
 if($sl!==''&&one('SELECT 1 FROM agencies WHERE slug=? AND id<>?',[$sl,$u['agency_id']]))fail('This booking link name is taken. Try another.',409);
 if($ph!==''&&!okp($ph))fail('Enter a valid 10-digit business phone.');
 run('UPDATE agencies SET upi_id=?,gstin=?,address=?,pub_phone=?,brand=?,tagline=?,gst_pct=?,slug=? WHERE id=?',[$up?:null,$gs?:null,sv('address',200)?:null,$ph?:null,sv('brand',60)?:null,sv('tagline',100)?:null,max(0,min(28,iv('gst_pct'))),$sl?:null,$u['agency_id']]);ok();
case 'agency_public':
 $r=one("SELECT id,COALESCE(brand,name) brand,tagline,pub_phone FROM agencies WHERE slug=? AND status='active'",[preg_replace('/[^a-z0-9\-]/','',strtolower((string)($_GET['slug']??'')))]);if(!$r)fail('Agency not found.',404);out($r);
case 'suba_list':$u=need(['owner']);out(rows("SELECT s.id,s.name,s.phone,s.code,(SELECT COUNT(*) FROM leads l WHERE l.sub_agent_id=s.id) leads,(SELECT COUNT(*) FROM leads l WHERE l.sub_agent_id=s.id AND l.status='won') won,COALESCE((SELECT SUM(b.amount) FROM leads l JOIN bookings b ON b.id=l.booking_id WHERE l.sub_agent_id=s.id AND b.status IN('confirmed','ongoing','completed')),0) revenue FROM subagents s WHERE s.agency_id=? ORDER BY s.id DESC",[$u['agency_id']]));
case 'suba_add':
 $u=need(['owner']);$n=sv('name',80);if(mb_strlen($n)<2)fail('Enter the sub-agent name.');$ph=substr(preg_replace('/\D/','',sv('phone',20)),-10);if($ph!==''&&!okp($ph))fail('Enter a valid 10-digit mobile number.');
 run('INSERT INTO subagents(agency_id,name,phone,code) VALUES(?,?,?,?)',[$u['agency_id'],$n,$ph?:null,strtoupper(substr(bin2hex(random_bytes(4)),0,6))]);ok();
case 'enquiry':
 if(!empty($in['website']))out(['ok'=>1]);
 $_SESSION['enq']=($_SESSION['enq']??0)+1;if($_SESSION['enq']>5)fail('Too many enquiries from this phone. Please call the agency.',429);
 $ag=one("SELECT id FROM agencies WHERE slug=? AND status='active'",[preg_replace('/[^a-z0-9\-]/','',strtolower((string)($in['slug']??'')))]);if(!$ag)fail('Agency not found.',404);
 $sub=null;$rf=preg_replace('/[^A-Z0-9]/','',strtoupper((string)($in['ref']??'')));if($rf){$s=one('SELECT id FROM subagents WHERE code=? AND agency_id=?',[$rf,$ag['id']]);$sub=$s?(int)$s['id']:null;}
 $in['source']=$sub?'sub_agent':'website';$e=lead_check($ag['id'],$in);if($e&&strpos($e,'already exists')!==false)out(['ok'=>1]);if($e)fail($e);lead_make($ag['id'],$in,$sub);out(['ok'=>1]);
/* ---- invoices, receivables, GST ---- */
case 'inv_create':
 $u=stf();$b=owned(iv('booking_id'),$u);if(!$b)fail('Booking not found.',404);if(!in_array($b['status'],['confirmed','ongoing','completed']))fail('Create the invoice after the trip is confirmed.');
 $ex=one('SELECT id,token FROM invoices WHERE booking_id=?',[$b['id']]);if($ex)out(['id'=>$ex['id'],'token'=>$ex['token']]);
 $ag=one('SELECT gst_pct FROM agencies WHERE id=?',[$u['agency_id']]);$gp=isset($in['gst_pct'])?max(0,min(28,iv('gst_pct'))):(int)$ag['gst_pct'];
 $cu=one('SELECT name,phone FROM users WHERE id=?',[$b['customer_id']]);$v=one('SELECT name FROM vehicles WHERE id=?',[$b['vehicle_id']]);
 $q=$b['quote_id']?one('SELECT items FROM quotes WHERE id=?',[$b['quote_id']]):null;
  if($q){$c=qcalc(json_decode((string)$q['items'],true));$its=$c['items'];$sub=$c['sub'];$tax=$c['tax'];}
 else{$tot=(int)$b['amount']-(int)$b['fee'];$sub=(int)round($tot/(1+$gp/100));$tax=$tot-$sub;$its=[['label'=>'Transport service: '.$v['name'].', '.$b['from_city'].($b['to_city']?' to '.$b['to_city']:'').', '.$b['trip_date'],'qty'=>1,'rate'=>$sub,'markup'=>0,'tax'=>$gp,'unit'=>$sub,'amount'=>$sub]];}
 $inter=!empty($in['interstate']);$cg=$inter?0:(int)round($tax/2);$sg=$inter?0:$tax-$cg;$ig=$inter?$tax:0;
 $gst=strtoupper(sv('customer_gstin',15));if($gst!==''&&!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/',$gst))fail('Enter a valid customer GSTIN, or leave it empty.');
 $n=(int)one('SELECT COUNT(*) c FROM invoices WHERE agency_id=?',[$u['agency_id']])['c']+1;$no='INV-'.$u['agency_id'].'-'.date('ym').'-'.sprintf('%04d',$n);
 run('INSERT INTO invoices(agency_id,booking_id,inv_no,token,customer_name,customer_phone,customer_gstin,items,taxable,cgst,sgst,igst,total) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$u['agency_id'],$b['id'],$no,$tok=bin2hex(random_bytes(8)),$cu['name'],$cu['phone'],$gst?:null,json_encode($its),$sub,$cg,$sg,$ig,$sub+$tax]);out(['id'=>$db->lastInsertId(),'token'=>$tok]);
case 'inv_list':$u=stf();out(rows('SELECT id,booking_id,inv_no,customer_name,total,token,created_at FROM invoices WHERE agency_id=? ORDER BY id DESC LIMIT 200',[$u['agency_id']]));
case 'inv_get':
 $u=need();$i=one('SELECT * FROM invoices WHERE id=?',[(int)($_GET['id']??0)]);if(!$i)fail('Invoice not found.',404);
 $okk=$u['role']==='admin'||(in_array($u['role'],['owner','manager'])&&$i['agency_id']==$u['agency_id'])||($u['role']==='customer'&&one('SELECT 1 FROM bookings WHERE id=? AND customer_id=?',[$i['booking_id'],$u['id']]));if(!$okk)fail('Not allowed.',403);out(inv_out($i));
case 'inv_public':$i=one('SELECT * FROM invoices WHERE token=?',[preg_replace('/[^a-f0-9]/','',(string)($_GET['k']??''))]);if(!$i)fail('Invoice not found.',404);unset($i['id']);out(inv_out($i));
case 'recv_list':
 $u=stf();out(rows("SELECT b.id,c.name customer,c.phone cphone,v.name vehicle,b.trip_date,b.amount,b.paid_amt,b.amount-b.paid_amt balance,b.status,DATEDIFF(CURDATE(),b.trip_date) age,(SELECT id FROM invoices i WHERE i.booking_id=b.id) inv FROM bookings b JOIN users c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id WHERE b.agency_id=? AND b.status IN('confirmed','ongoing','completed') AND b.amount>b.paid_amt ORDER BY b.trip_date LIMIT 300",[$u['agency_id']]));
case 'rec_pay':
 $u=stf();$b=owned(iv('id'),$u);if(!$b)fail('Booking not found.',404);$am=iv('amount');$m=$in['mode']??'';if(!in_array($m,['upi','cash']))fail('Choose UPI or cash.');
 $bal=(int)$b['amount']-(int)$b['paid_amt'];if($am<1||$am>$bal)fail('Enter an amount between 1 and '.$bal.'.');$np=(int)$b['paid_amt']+$am;
 run('UPDATE bookings SET paid_amt=?,pay_mode=?,pay_status=? WHERE id=?',[$np,$m,$np>=(int)$b['amount']?'verified':'claimed',$b['id']]);ok();
case 'gst_report':
 $u=need(['owner']);$y=(int)($_GET['y']??date('Y'));$m=max(1,min(12,(int)($_GET['m']??date('n'))));$s=sprintf('%04d-%02d-01',$y,$m);$e=date('Y-m-t',strtotime($s)).' 23:59:59';
 out(['rows'=>rows('SELECT inv_no,customer_name,customer_gstin,taxable,cgst,sgst,igst,total,created_at FROM invoices WHERE agency_id=? AND created_at BETWEEN ? AND ? ORDER BY id',[$u['agency_id'],$s,$e]),'sum'=>one('SELECT COALESCE(SUM(taxable),0) taxable,COALESCE(SUM(cgst),0) cgst,COALESCE(SUM(sgst),0) sgst,COALESCE(SUM(igst),0) igst,COALESCE(SUM(total),0) total FROM invoices WHERE agency_id=? AND created_at BETWEEN ? AND ?',[$u['agency_id'],$s,$e])]);
case 'duty_get':
 $u=need(['owner','manager','driver']);$b=one("SELECT b.*,v.name vehicle,v.plate,d.name driver,c.name customer,c.phone cphone FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id JOIN users c ON c.id=b.customer_id LEFT JOIN users d ON d.id=b.driver_id WHERE b.id=?",[(int)($_GET['id']??0)]);
 if(!$b||$b['agency_id']!=$u['agency_id']||($u['role']==='driver'&&$b['driver_id']!=$u['id']))fail('Booking not found.',404);
 out(['id'=>$b['id'],'vehicle'=>$b['vehicle'],'plate'=>$b['plate'],'driver'=>$b['driver'],'customer'=>$b['customer'],'cphone'=>$b['cphone'],'from_city'=>$b['from_city'],'to_city'=>$b['to_city'],'trip_date'=>$b['trip_date'],'end_date'=>$b['end_date'],'qty'=>$b['qty'],'amount'=>$b['amount'],'paid'=>$b['paid_amt'],'agency'=>brand($b['agency_id'])]);
/* ---- attached vehicles: suppliers and ledger ---- */
case 'sup_list':$u=need(['owner']);out(rows("SELECT s.id,s.name,s.phone,COALESCE((SELECT SUM(amount) FROM ledger l WHERE l.supplier_id=s.id AND l.kind='payable'),0)-COALESCE((SELECT SUM(amount) FROM ledger l WHERE l.supplier_id=s.id AND l.kind='payment'),0) balance FROM suppliers s WHERE s.agency_id=? ORDER BY s.name",[$u['agency_id']]));
case 'sup_add':$u=need(['owner']);$n=sv('name',100);if(mb_strlen($n)<2)fail('Enter the owner or supplier name.');run('INSERT INTO suppliers(agency_id,name,phone) VALUES(?,?,?)',[$u['agency_id'],$n,sv('phone',15)?:null]);ok();
case 'veh_supplier':
 $u=need(['owner']);if(!one('SELECT 1 FROM vehicles WHERE id=? AND agency_id=?',[iv('vehicle_id'),$u['agency_id']]))fail('Choose one of your vehicles.');$sp=iv('supplier_id');
 if($sp&&!one('SELECT 1 FROM suppliers WHERE id=? AND agency_id=?',[$sp,$u['agency_id']]))fail('Choose a supplier from your list.');
 run('UPDATE vehicles SET supplier_id=?,margin_pct=? WHERE id=?',[$sp?:null,max(0,min(90,iv('margin_pct'))),iv('vehicle_id')]);ok();
case 'ledger_list':$u=need(['owner']);out(rows('SELECT id,kind,amount,note,booking_id,created_at FROM ledger WHERE agency_id=? AND supplier_id=? ORDER BY id DESC LIMIT 200',[$u['agency_id'],iv('supplier_id')?:(int)($_GET['supplier_id']??0)]));
case 'sup_pay':
 $u=need(['owner']);if(!one('SELECT 1 FROM suppliers WHERE id=? AND agency_id=?',[iv('supplier_id'),$u['agency_id']]))fail('Supplier not found.',404);if(iv('amount')<1)fail('Enter the amount paid.');
 run("INSERT INTO ledger(agency_id,supplier_id,kind,amount,note) VALUES(?,?,'payment',?,?)",[$u['agency_id'],iv('supplier_id'),iv('amount'),sv('note',100)?:'Payment']);ok();
/* ---- documents (private files) ---- */
case 'doc_upload':
 $u=stf();$ag=(int)$u['agency_id'];$ot=$_POST['owner_type']??'';$oi=(int)($_POST['owner_id']??0);$kd=mb_substr(trim($_POST['kind']??''),0,30);$ex=trim($_POST['expires_on']??'');
 if(!in_array($ot,['vehicle','driver','agency']))fail('Choose what this document is for.');if($kd==='')fail('Choose the document type.');if($ex!==''&&!dt($ex))fail('Enter a valid expiry date.');
 if($ot==='agency')$oi=$ag;
 $okk=$ot==='vehicle'?one('SELECT 1 FROM vehicles WHERE id=? AND agency_id=?',[$oi,$ag]):($ot==='driver'?one("SELECT 1 FROM users WHERE id=? AND agency_id=? AND role='driver'",[$oi,$ag]):($oi===$ag));if(!$okk)fail('Not found.',404);
 $f=$_FILES['file']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)fail('Choose a file.');if($f['size']>3*1024*1024)fail('The file is too large. Maximum 3 MB.');
 $h=file_get_contents($f['tmp_name'],false,null,0,5);$i=@getimagesize($f['tmp_name']);
 if($h==='%PDF-'){$ext='pdf';$mime='application/pdf';}elseif($i&&$i[2]===IMAGETYPE_JPEG){$ext='jpg';$mime='image/jpeg';}elseif($i&&$i[2]===IMAGETYPE_PNG){$ext='png';$mime='image/png';}else fail('Only PDF, JPG or PNG files are allowed.');
 if((int)one('SELECT COUNT(*) c FROM docs WHERE agency_id=?',[$ag])['c']>=300)fail('Document limit reached (300).');
 if(!is_dir(__DIR__.'/private'))mkdir(__DIR__.'/private',0755);$name=bin2hex(random_bytes(10)).'.'.$ext;
 if(!move_uploaded_file($f['tmp_name'],__DIR__.'/private/'.$name))fail('Could not save the file.',500);
 run('INSERT INTO docs(agency_id,owner_type,owner_id,kind,file,mime,expires_on) VALUES(?,?,?,?,?,?,?)',[$ag,$ot,$oi,$kd,$name,$mime,$ex?:null]);
 if($ot==='driver'&&in_array($kd,['Police verification','Driving licence']))run("UPDATE driver_checks SET status='pending' WHERE driver_id=? AND status='approved'",[$oi]);ok();
case 'doc_list':
 $u=stf();out(rows("SELECT d.id,d.owner_type,d.owner_id,d.kind,d.mime,d.expires_on,DATEDIFF(d.expires_on,CURDATE()) days,CASE d.owner_type WHEN 'vehicle' THEN v.name WHEN 'driver' THEN u.name ELSE 'Agency' END owner FROM docs d LEFT JOIN vehicles v ON d.owner_type='vehicle' AND v.id=d.owner_id LEFT JOIN users u ON d.owner_type='driver' AND u.id=d.owner_id WHERE d.agency_id=? ORDER BY (d.expires_on IS NULL),d.expires_on LIMIT 300",[$u['agency_id']]));
case 'doc_del':
 $u=stf();$d=one('SELECT file FROM docs WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);if($d){@unlink(__DIR__.'/private/'.$d['file']);run('DELETE FROM docs WHERE id=?',[iv('id')]);}ok();
case 'doc_file':
 $u=need(['owner','manager','admin']);$d=one('SELECT * FROM docs WHERE id=?',[(int)($_GET['id']??0)]);if(!$d||($u['role']!=='admin'&&$d['agency_id']!=$u['agency_id']))fail('Not found.',404);
 $p=__DIR__.'/private/'.$d['file'];if(!is_file($p))fail('File missing.',404);
 header('Content-Type: '.$d['mime']);header('Content-Disposition: inline; filename="'.preg_replace('/[^\w\- ]/','',$d['kind']).'.'.pathinfo($p,PATHINFO_EXTENSION).'"');header('X-Content-Type-Options: nosniff');readfile($p);exit;
/* ---- bulk import ---- */
case 'veh_import':
 $u=need(['owner']);$okn=0;$er=[];
 foreach(array_slice((array)($in['rows']??[]),0,100) as $i=>$r){$r=(array)$r;$t=strtolower(g($r,'type'));$m=strtolower(g($r,'service'));$fu=strtolower(g($r,'fuel','petrol'));$ge=strtolower(g($r,'gear','manual'));$n=mb_substr(g($r,'name'),0,120);$rate=(int)g($r,'rate','0');$ins=g($r,'insurance_expiry');
  $e='';if(!in_array($t,['car','bike','bus']))$e='type must be car, bike or bus';elseif(!in_array($m,['taxi','rent']))$e='service must be taxi or rent';elseif(mb_strlen($n)<2)$e='name is missing';elseif($rate<1)$e='rate is missing';elseif($ins!==''&&!dt($ins))$e='insurance_expiry must look like 2026-12-31';elseif(!in_array($fu,['petrol','diesel','cng','electric']))$e='fuel must be petrol, diesel, cng or electric';
  if($e){$er[]=['row'=>$i+2,'msg'=>$e];continue;}
  if(!in_array($ge,['manual','automatic']))$ge='manual';$ac=in_array(strtolower(g($r,'ac','1')),['0','no','non-ac','n'])?0:1;
  run("INSERT INTO vehicles(agency_id,type,mode,name,plate,seats,rate,status,ins_expiry,model_year,ac,fuel,gear,bags) VALUES(?,?,?,?,?,?,?, 'pending',?,?,?,?,?,?)",[$u['agency_id'],$t,$m,$n,mb_substr(g($r,'plate'),0,20),max(1,min(60,(int)g($r,'seats','4'))),$rate,$ins?:null,((int)g($r,'model_year','0'))?:null,$ac,$fu,$ge,max(0,min(30,(int)g($r,'bags','2')))]);$okn++;}
 out(['added'=>$okn,'errors'=>$er]);
/* ---- live map of the agency's drivers ---- */
case 'live':
 $u=stf();out(rows("SELECT u.id,u.name,u.lat,u.lng,u.loc_at,b.id booking,v.name vehicle,b.from_city,b.to_city,b.status,IF(a.f_alerts=1,b.dev_flag,0) dev_flag,b.dev_km,IF(a.f_alerts=1 AND b.status='ongoing' AND (u.loc_at IS NULL OR u.loc_at<DATE_SUB(NOW(),INTERVAL a.stale_min MINUTE)),1,0) stale FROM users u JOIN bookings b ON b.driver_id=u.id AND b.status IN('confirmed','ongoing') JOIN vehicles v ON v.id=b.vehicle_id JOIN agencies a ON a.id=u.agency_id WHERE u.agency_id=? AND u.role='driver' ORDER BY b.status DESC,u.name",[$u['agency_id']]));
/* ---- bus group departures ---- */
case 'dep_add':
 $u=stf();$v=one("SELECT id,seats FROM vehicles WHERE id=? AND agency_id=? AND type='bus'",[iv('vehicle_id'),$u['agency_id']]);if(!$v)fail('Choose one of your buses.');
 $d=sv('depart_date',10);if(!dt($d)||$d<date('Y-m-d'))fail('Choose today or a future date.');$tm=sv('depart_time',5);if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$tm))fail('Enter the departure time.');
 $st=iv('seats_total');if($st<1||$st>max(1,(int)$v['seats']))fail('Seats must be between 1 and '.max(1,(int)$v['seats']).'.');if(iv('price')<1)fail('Enter the price per seat.');if(mb_strlen(sv('title',100))<2||sv('from_city',60)===''||sv('to_city',60)==='')fail('Enter the title, from city and to city.');
 run('INSERT INTO departures(agency_id,vehicle_id,title,from_city,to_city,depart_date,depart_time,seats_total,price) VALUES(?,?,?,?,?,?,?,?,?)',[$u['agency_id'],$v['id'],sv('title',100),sv('from_city',60),sv('to_city',60),$d,$tm,$st,iv('price')]);ok();
case 'dep_list_crm':
 $u=stf();out(rows("SELECT d.id,d.title,d.from_city,d.to_city,d.depart_date,d.depart_time,d.seats_total,d.price,d.status,v.name vehicle,COALESCE((SELECT SUM(s.seats) FROM seat_bookings s WHERE s.departure_id=d.id AND s.status='confirmed'),0) sold FROM departures d JOIN vehicles v ON v.id=d.vehicle_id WHERE d.agency_id=? ORDER BY d.depart_date DESC,d.depart_time LIMIT 100",[$u['agency_id']]));
case 'dep_seats':
 $u=stf();out(rows("SELECT s.id,c.name customer,c.phone cphone,s.seats,s.amount,s.status,s.pay_status,s.pay_mode,s.utr FROM seat_bookings s JOIN users c ON c.id=s.customer_id WHERE s.departure_id=? AND s.agency_id=? ORDER BY s.id",[iv('id')?:(int)($_GET['id']??0),$u['agency_id']]));
case 'seat_paid':
 $u=stf();$m=$in['mode']??'';if(!in_array($m,['upi','cash']))fail('Choose UPI or cash.');run("UPDATE seat_bookings SET pay_status='verified',pay_mode=? WHERE id=? AND agency_id=? AND status='confirmed'",[$m,iv('id'),$u['agency_id']]);ok();
case 'dep_status':
 $u=stf();$s=$in['status']??'';if(!in_array($s,['open','closed','cancelled']))fail('Bad status.');run('UPDATE departures SET status=? WHERE id=? AND agency_id=?',[$s,iv('id'),$u['agency_id']]);ok();
case 'dep_public':
 $sl=preg_replace('/[^a-z0-9\-]/','',strtolower((string)($_GET['agency']??'')));
 out(rows("SELECT d.id,d.title,d.from_city,d.to_city,d.depart_date,d.depart_time,d.price,d.seats_total-COALESCE((SELECT SUM(s.seats) FROM seat_bookings s WHERE s.departure_id=d.id AND s.status='confirmed'),0) left_seats,COALESCE(a.brand,a.name) agency,v.name vehicle,v.ac FROM departures d JOIN agencies a ON a.id=d.agency_id AND a.status='active' JOIN vehicles v ON v.id=d.vehicle_id WHERE d.status='open' AND d.depart_date>=CURDATE() AND (?='' OR a.slug=?) ORDER BY d.depart_date,d.depart_time LIMIT 50",[$sl,$sl]));
case 'dep_book':
 $u=need(['customer']);$n=iv('seats');if($n<1||$n>6)fail('Choose 1 to 6 seats.');
 $db->beginTransaction();
 $st=$db->prepare("SELECT d.*,a.status ast FROM departures d JOIN agencies a ON a.id=d.agency_id WHERE d.id=? FOR UPDATE");$st->execute([iv('id')]);$d=$st->fetch();
 if(!$d||$d['status']!=='open'||$d['ast']!=='active'||$d['depart_date']<date('Y-m-d')){$db->rollBack();fail('This departure is not available.',404);}
 $sold=(int)one("SELECT COALESCE(SUM(seats),0) c FROM seat_bookings WHERE departure_id=? AND status='confirmed'",[$d['id']])['c'];$left=(int)$d['seats_total']-$sold;
 if($n>$left){$db->rollBack();fail($left>0?'Only '.$left.' seat(s) left.':'This departure is full.',409);}
 run('INSERT INTO seat_bookings(departure_id,agency_id,customer_id,seats,amount) VALUES(?,?,?,?,?)',[$d['id'],$d['agency_id'],$u['id'],$n,$n*(int)$d['price']]);$id=(int)$db->lastInsertId();$db->commit();out(['id'=>$id,'amount'=>$n*(int)$d['price']]);
case 'my_seats':
 $u=need(['customer']);out(rows("SELECT s.id,s.seats,s.amount,s.status,s.pay_status,s.pay_mode,d.title,d.from_city,d.to_city,d.depart_date,d.depart_time,COALESCE(a.brand,a.name) agency,a.upi_id FROM seat_bookings s JOIN departures d ON d.id=s.departure_id JOIN agencies a ON a.id=s.agency_id WHERE s.customer_id=? ORDER BY s.id DESC LIMIT 30",[$u['id']]));
case 'seat_claim':
 $u=need(['customer']);$utr=sv('utr',20);if(!preg_match('/^\d{12}$/',$utr))fail('Enter the 12-digit UPI reference number.');
 $n=run("UPDATE seat_bookings SET pay_status='claimed',pay_mode='upi',utr=? WHERE id=? AND customer_id=? AND status='confirmed' AND pay_status='unpaid'",[$utr,iv('id'),$u['id']]);$n?ok():fail('This booking cannot take a payment right now.');
case 'seat_cancel':
 $u=need(['customer']);$n=run("UPDATE seat_bookings s JOIN departures d ON d.id=s.departure_id SET s.status='cancelled' WHERE s.id=? AND s.customer_id=? AND s.status='confirmed' AND d.depart_date>CURDATE()",[iv('id'),$u['id']]);$n?ok():fail('This booking cannot be cancelled now. Please contact the agency.');
/* ---- trip sharing, attention list, sales report, pricing ---- */
case 'trip_share':
 $u=need(['customer']);$b=mybook(iv('id'),$u);if(!$b)fail('Trip not found.',404);
 $t=$b['share_token']?:bin2hex(random_bytes(8));if(!$b['share_token'])run('UPDATE bookings SET share_token=? WHERE id=?',[$t,$b['id']]);out(['token'=>$t]);
case 'trip_public':
 $b=one("SELECT b.status,b.from_city,b.to_city,b.trip_date,v.name vehicle,v.plate,SUBSTRING_INDEX(d.name,' ',1) driver,d.lat,d.lng,d.loc_at,(SELECT control_phone FROM agencies WHERE id=b.agency_id) control_phone FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN users d ON d.id=b.driver_id WHERE b.share_token=?",[preg_replace('/[^a-f0-9]/','',(string)($_GET['k']??''))]);
 if(!$b)fail('This link is not valid.',404);if(!in_array($b['status'],['confirmed','ongoing'])){$b['lat']=null;$b['lng']=null;$b['loc_at']=null;}out($b);
case 'attention':
 $u=stf();$ag=$u['agency_id'];
 out(['new_leads'=>rows("SELECT id,name,phone,TIMESTAMPDIFF(HOUR,created_at,NOW()) age FROM leads WHERE agency_id=? AND status='new' AND created_at<DATE_SUB(NOW(),INTERVAL 2 HOUR) ORDER BY id LIMIT 10",[$ag]),
 'stale_quotes'=>rows("SELECT id,customer_name,total,DATEDIFF(CURDATE(),DATE(created_at)) age FROM quotes WHERE agency_id=? AND status='sent' AND created_at<DATE_SUB(NOW(),INTERVAL 3 DAY) ORDER BY id LIMIT 10",[$ag]),
 'trip_alerts'=>rows("SELECT b.id,d.name driver,b.dev_flag,b.dev_km,IF(d.loc_at IS NULL OR d.loc_at<DATE_SUB(NOW(),INTERVAL a.stale_min MINUTE),1,0) stale FROM bookings b JOIN users d ON d.id=b.driver_id JOIN agencies a ON a.id=b.agency_id WHERE b.agency_id=? AND a.f_alerts=1 AND b.status='ongoing' AND (b.dev_flag=1 OR d.loc_at IS NULL OR d.loc_at<DATE_SUB(NOW(),INTERVAL a.stale_min MINUTE)) LIMIT 10",[$ag]),
 'service_due'=>svc_due($ag),
 'backup'=>backup_age($u,$ag),
 'dues'=>rows("SELECT b.id,c.name customer,b.amount-b.paid_amt due,DATEDIFF(CURDATE(),b.trip_date) age FROM bookings b JOIN users c ON c.id=b.customer_id WHERE b.agency_id=? AND b.status='completed' AND b.amount>b.paid_amt ORDER BY b.trip_date LIMIT 10",[$ag])]);
case 'sales_report':
 $u=need(['owner']);$ag=$u['agency_id'];$dy=max(7,min(365,(int)($_GET['days']??30)));
 out(['days'=>$dy,
 'tot'=>one("SELECT COUNT(*) leads,COALESCE(SUM(status='won'),0) won,COALESCE(SUM(status='lost'),0) lost FROM leads WHERE agency_id=? AND created_at>DATE_SUB(NOW(),INTERVAL $dy DAY)",[$ag]),
 'src'=>rows("SELECT source l,COUNT(*) n,COALESCE(SUM(status='won'),0) won FROM leads WHERE agency_id=? AND created_at>DATE_SUB(NOW(),INTERVAL $dy DAY) GROUP BY source",[$ag]),
 'team'=>rows("SELECT u.name l,COUNT(*) n,COALESCE(SUM(x.status='won'),0) won FROM leads x JOIN users u ON u.id=x.assigned_to WHERE x.agency_id=? AND x.created_at>DATE_SUB(NOW(),INTERVAL $dy DAY) GROUP BY u.id,u.name",[$ag]),
 'lost'=>rows("SELECT lost_reason l,COUNT(*) n FROM leads WHERE agency_id=? AND status='lost' AND created_at>DATE_SUB(NOW(),INTERVAL $dy DAY) GROUP BY lost_reason ORDER BY n DESC LIMIT 8",[$ag]),
 'quotes'=>one("SELECT COUNT(*) n,COALESCE(SUM(status='accepted'),0) acc,COALESCE(SUM(CASE WHEN status='accepted' THEN total END),0) value FROM quotes WHERE agency_id=? AND created_at>DATE_SUB(NOW(),INTERVAL $dy DAY)",[$ag]),
 'revenue'=>rows("SELECT v.mode l,v.type t,COUNT(*) n,COALESCE(SUM(b.amount-b.fee),0) a FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.agency_id=? AND b.status IN('confirmed','ongoing','completed') AND b.trip_date>DATE_SUB(CURDATE(),INTERVAL $dy DAY) GROUP BY v.mode,v.type",[$ag])]);
case 'v_pricing':
 $u=need(['owner']);if(!one('SELECT 1 FROM vehicles WHERE id=? AND agency_id=?',[iv('vehicle_id'),$u['agency_id']]))fail('Choose one of your vehicles.');if(iv('rate')<1)fail('Enter the rate as a whole number of rupees.');
 run('UPDATE vehicles SET rate=?,min_km=?,extra_km_rate=?,driver_allow=?,night_allow=?,toll_incl=?,deposit=? WHERE id=?',[iv('rate'),iv('min_km')?:null,max(0,(float)($in['extra_km_rate']??0))?:null,max(0,iv('driver_allow')),max(0,iv('night_allow')),iv('toll_incl')?1:0,max(0,iv('deposit')),iv('vehicle_id')]);ok();
/* ---- partner-set policies: cancellation, control room, route alerts, peak-time pricing ---- */
case 'policy_set':
 $u=need(['owner']);$h=iv('cancel_hours');$p=iv('cancel_pct');$c=iv('cancel_cap');$cp=preg_replace('/\D/','',sv('control_phone',20));
 if($h<0||$h>72)fail('The free cancellation window must be 0 to 72 hours.');
 if($p<0||$p>CANCEL_MAX_PCT)fail('The cancellation fee cannot be more than '.CANCEL_MAX_PCT.'% on this platform.');
 if($c<0||$c>CANCEL_MAX_CAP)fail('The fee cap cannot be more than Rs '.CANCEL_MAX_CAP.' on this platform.');
 if($cp!==''&&(strlen($cp)<8||strlen($cp)>12))fail('Enter a valid helpline number.');
 $dk=iv('dev_km');$sm=iv('stale_min');if($dk<1||$dk>20)fail('Off-route distance must be 1 to 20 km.');if($sm<5||$sm>120)fail('The location gap must be 5 to 120 minutes.');
 run('UPDATE agencies SET cancel_hours=?,cancel_pct=?,cancel_cap=?,control_phone=?,control_note=?,dev_km=?,stale_min=? WHERE id=?',[$h,$p,$c,$cp?:null,sv('control_note',80)?:null,$dk,$sm,$u['agency_id']]);ok();
case 'surge_list':$u=need(['owner']);out(rows('SELECT * FROM surge_rules WHERE agency_id=? ORDER BY id DESC',[$u['agency_id']]));
case 'surge_add':
 $u=need(['owner']);$m=(float)($in['mult']??0);if($m<0.5||$m>SURGE_MAX)fail('The multiplier must be between 0.5 and '.SURGE_MAX.'.');$l=sv('label',60);if(mb_strlen($l)<2)fail('Give the rule a name.');
 $fd=sv('from_date',10);$td=sv('to_date',10);if(($fd!==''&&!dt($fd))||($td!==''&&!dt($td))||($fd!==''&&$td!==''&&$td<$fd))fail('Check the dates.');
 $ft=sv('from_time',5);$tt=sv('to_time',5);$tm='/^([01]\d|2[0-3]):[0-5]\d$/';if(($ft!==''&&!preg_match($tm,$ft))||($tt!==''&&!preg_match($tm,$tt))||(($ft==='')!==($tt==='')))fail('Give both a from time and a to time, or neither.');
 $dy=preg_replace('/[^1-7]/','',sv('days',7));if($fd===''&&$td===''&&$ft===''&&$dy==='')fail('Choose when the rule applies: dates, a time window or days.');
 run('INSERT INTO surge_rules(agency_id,label,from_date,to_date,from_time,to_time,days,mult) VALUES(?,?,?,?,?,?,?,?)',[$u['agency_id'],$l,$fd?:null,$td?:null,$ft?:null,$tt?:null,$dy?:null,round($m,2)]);ok();
case 'surge_toggle':$u=need(['owner']);run('UPDATE surge_rules SET active=? WHERE id=? AND agency_id=?',[iv('active')?1:0,iv('id'),$u['agency_id']]);ok();
case 'surge_del':$u=need(['owner']);run('DELETE FROM surge_rules WHERE id=? AND agency_id=?',[iv('id'),$u['agency_id']]);ok();
case 'features_set':
 $u=need(['owner']);$sets=[];$vals=[];
 foreach(['insurance','helpline','surge','night','alerts','driver','specs','terms'] as $k)if(array_key_exists($k,$in)){$sets[]='f_'.$k.'=?';$vals[]=$in[$k]?1:0;}
 if(!$sets)fail('Nothing to change.');$vals[]=$u['agency_id'];run('UPDATE agencies SET '.implode(',',$sets).' WHERE id=?',$vals);ok();
}
