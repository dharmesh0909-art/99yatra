<?php
// Agency booking pages, included by api.php.
//  agency_dir   : public list of agencies a customer can choose from
//  agency_info  : public card for one agency page (?a=link-name)
//  agency_link  : owner/manager tools: the agency's own booking link, links to single vehicles, and how many bookings came through them
// Nothing here returns a customer's data. The agency's business phone is returned only if the agency set one.
function agency_slug_clean($s){
 return preg_replace('/[^a-z0-9\-]/','',strtolower((string)$s));
}
// Every agency gets a booking link name automatically (for example malwa-travels-4f2a), so it never has to fill one in first.
function agency_ensure_slug($id){
 $r=one('SELECT slug,COALESCE(brand,name) n FROM agencies WHERE id=?',[(int)$id]);
 if(!$r)return '';
 if($r['slug']!==null&&$r['slug']!=='')return $r['slug'];
 $b=strtolower(preg_replace('/[^a-z0-9]+/i','-',(string)$r['n']));
 $b=trim(substr($b,0,22),'-');
 if($b==='')$b='agency';
 for($i=0;$i<6;$i++){
  $s=$b.'-'.substr(bin2hex(random_bytes(2)),0,4);
  if(!one('SELECT 1 FROM agencies WHERE slug=?',[$s])){
   run("UPDATE agencies SET slug=? WHERE id=? AND (slug IS NULL OR slug='')",[$s,(int)$id]);
   $c=one('SELECT slug FROM agencies WHERE id=?',[(int)$id]);
   return $c?(string)$c['slug']:'';
  }
 }
 return '';
}
function agency_pkgs($ag){
 try{return rows('SELECT id,title,kind,active FROM packages WHERE agency_id=? ORDER BY id DESC LIMIT 60',[(int)$ag]);}catch(Exception $e){return [];}
}
function agency_pkg_count($ag){
 try{$r=one('SELECT COUNT(*) c FROM packages WHERE agency_id=? AND active=1',[(int)$ag]);return $r?(int)$r['c']:0;}catch(Exception $e){return 0;}
}
function agency_via_stats($ag){
 try{
  $r=one('SELECT COUNT(*) total,COALESCE(SUM(created_at>DATE_SUB(NOW(),INTERVAL 30 DAY)),0) d30 FROM bookings WHERE agency_id=? AND ref_link=1',[(int)$ag]);
  return ['total'=>$r?(int)$r['total']:0,'d30'=>$r?(int)$r['d30']:0];
 }catch(Exception $e){return ['total'=>0,'d30'=>0];}
}
switch($a){
case 'agency_dir':
 $q=trim((string)(isset($_GET['q'])?$_GET['q']:''));
 $w=["a.status='active'"];$p=[];
 if($q!==''){
  $w[]='(a.name LIKE ? OR a.brand LIKE ? OR a.city LIKE ?)';
  $l='%'.str_replace(['%','_'],['\\%','\\_'],mb_substr($q,0,40)).'%';
  $p[]=$l;$p[]=$l;$p[]=$l;
 }
 $r=rows("SELECT a.id,a.slug,COALESCE(a.brand,a.name) brand,a.city,a.tagline,a.catalogue,a.logo,COUNT(v.id) vehicles,GROUP_CONCAT(DISTINCT CONCAT(v.type,'-',v.mode)) kinds,(SELECT ROUND(AVG(rv.rating),1) FROM reviews rv JOIN vehicles vv ON vv.id=rv.vehicle_id WHERE vv.agency_id=a.id) rating,(SELECT COUNT(*) FROM reviews rv2 JOIN vehicles vv2 ON vv2.id=rv2.vehicle_id WHERE vv2.agency_id=a.id) rev_count FROM agencies a JOIN vehicles v ON v.agency_id=a.id AND v.status='approved' WHERE ".implode(' AND ',$w)." GROUP BY a.id ORDER BY rev_count DESC,vehicles DESC LIMIT 60",$p);
 $o=[];
 foreach($r as $x){
  $s=($x['slug']===null||$x['slug']==='')?agency_ensure_slug($x['id']):$x['slug'];
  if($s==='')continue;
  $o[]=['slug'=>$s,'brand'=>$x['brand'],'city'=>$x['city'],'tagline'=>$x['tagline'],'vehicles'=>(int)$x['vehicles'],'kinds'=>$x['kinds'],'rating'=>$x['rating'],'reviews'=>(int)$x['rev_count'],'catalogue'=>$x['catalogue'],'logo'=>$x['logo']];
 }
 out($o);
case 'agency_info':
 $sl=agency_slug_clean(isset($_GET['slug'])?$_GET['slug']:'');
 $r=one("SELECT id,COALESCE(brand,name) brand,city,tagline,pub_phone FROM agencies WHERE slug=? AND status='active'",[$sl]);
 if(!$r)fail('This booking link is not valid.',404);
 $k=rows("SELECT type,mode,COUNT(*) n FROM vehicles WHERE agency_id=? AND status='approved' GROUP BY type,mode",[$r['id']]);
 $rt=one('SELECT ROUND(AVG(rv.rating),1) a,COUNT(*) c FROM reviews rv JOIN vehicles vv ON vv.id=rv.vehicle_id WHERE vv.agency_id=?',[$r['id']]);
 out(['brand'=>$r['brand'],'city'=>$r['city'],'tagline'=>$r['tagline'],'phone'=>$r['pub_phone'],'kinds'=>$k,'packages'=>agency_pkg_count($r['id']),'rating'=>$rt?$rt['a']:null,'reviews'=>$rt?(int)$rt['c']:0]);
case 'agency_link':
 $u=need(['owner','manager']);$ag=(int)$u['agency_id'];
 $sl=agency_ensure_slug($ag);
 $b=one('SELECT COALESCE(brand,name) brand FROM agencies WHERE id=?',[$ag]);
 $v=rows('SELECT id,name,type,mode,status FROM vehicles WHERE agency_id=? ORDER BY id DESC LIMIT 100',[$ag]);
 out(['slug'=>$sl,'brand'=>$b?$b['brand']:'','vehicles'=>$v,'packages'=>agency_pkgs($ag),'stats'=>agency_via_stats($ag)]);
}
