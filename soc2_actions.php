<?php
// 99yatra Social v2. Included by api.php after soc_actions.php. Every action here starts with s2_.
// Helpers from the older files: me(), need(), one(), rows(), run(), iv(), sv(), out(), ok(), fail(), banned(), clean_text(),
// soc_name(), soc_conn(), soc_can_see(), s2_notify() (in soc_actions.php).
// Safety rules kept from v1: no phone numbers, emails or links in any text; names show as first name and last initial.
// Photos are stored outside the public folder and shown only through s2_img, which checks who may see the post.

// Lets the page show correct "5 min ago" times even if the server clock zone differs from the phone's.
if(strpos((string)$a,'s2_')===0)header('X-Server-Time: '.date('Y-m-d H:i:s'));

const S2_TYPES=['story','tip','question','poll','review','alert'];
const S2_ALERTS=['jam','accident','blocked','badroad','police','toll','weather','fuel','other'];
const S2_REACT=['like','love','helpful','wow'];

function s2_ids($a){return implode(',',array_map('intval',$a))?:'0';}

// Posts the person may see: public ones, their own, and connections-only posts of accepted connections. Blocked people never appear.
function s2_vis($uid){
 $uid=(int)$uid;
 if(!$uid)return "p.vis='public'";
 $cn="EXISTS(SELECT 1 FROM connections cx WHERE cx.status='accepted' AND ((cx.a_id=p.user_id AND cx.b_id=$uid) OR (cx.b_id=p.user_id AND cx.a_id=$uid)))";
 $bl="NOT EXISTS(SELECT 1 FROM soc_block bk WHERE (bk.user_id=$uid AND bk.blocked_id=p.user_id) OR (bk.user_id=p.user_id AND bk.blocked_id=$uid))";
 return "(p.vis='public' OR p.user_id=$uid OR $cn) AND $bl";
}
function s2_role_label($role){return ['owner'=>'Agency','manager'=>'Agency','driver'=>'Driver','admin'=>'99yatra team'][$role]??'';}

// Reads a data-URL JPEG sent by the browser, checks it, saves it again without hidden data, and returns the file name.
function s2_store_jpeg($raw,$maxPx=1600){
 $raw=preg_replace('/^data:image\/jpe?g;base64,/i','',(string)$raw);
 if(strlen($raw)>1100000)fail('A photo is too big. Try again with a smaller one.');
 $bin=base64_decode($raw,true);if($bin===false||strlen($bin)<500)fail('A photo could not be read.');
 $i=@getimagesizefromstring($bin);if(!$i||$i[2]!==IMAGETYPE_JPEG||$i[0]>6000||$i[1]>6000)fail('Only JPEG photos are accepted.');
 if(function_exists('imagecreatefromstring')){
  $im=@imagecreatefromstring($bin);
  if($im){
   $w=imagesx($im);$h=imagesy($im);
   if(max($w,$h)>$maxPx){$s=$maxPx/max($w,$h);$n=imagescale($im,(int)round($w*$s),(int)round($h*$s));if($n){imagedestroy($im);$im=$n;}}
   ob_start();imagejpeg($im,null,80);$b2=ob_get_clean();imagedestroy($im);if($b2)$bin=$b2;
  }
 }
 if(!is_dir(__DIR__.'/private'))@mkdir(__DIR__.'/private',0755);
 $name='sp'.bin2hex(random_bytes(8)).'.jpg';
 if(file_put_contents(__DIR__.'/private/'.$name,$bin)===false)fail('Could not save the photo.',500);
 return $name;
}
function s2_clean($t,$min,$max,$what){
 $t=mb_substr(trim((string)$t),0,$max);
 if(mb_strlen($t)<$min)fail($what);
 $e=clean_text($t);if($e)fail($e);
 return $t;
}
function s2_tags($body){
 preg_match_all('/#([\p{L}\p{N}_]{2,30})/u',$body,$m);
 return array_slice(array_values(array_unique(array_map('mb_strtolower',$m[1]))),0,6);
}

// Adds everything a post card needs, with a few batched queries instead of one set per post.
function s2_enrich($posts,$uid){
 if(!$posts)return [];
 $uid=(int)$uid;$ids=s2_ids(array_column($posts,'id'));$aus=s2_ids(array_unique(array_column($posts,'user_id')));
 $media=[];foreach(rows("SELECT id,post_id FROM soc_media WHERE post_id IN($ids) ORDER BY ord,id") as $r)$media[$r['post_id']][]=(int)$r['id'];
 $react=[];foreach(rows("SELECT post_id,kind,COUNT(*) c FROM soc_react WHERE post_id IN($ids) GROUP BY post_id,kind") as $r)$react[$r['post_id']][$r['kind']]=(int)$r['c'];
 $mine=[];if($uid)foreach(rows("SELECT post_id,kind FROM soc_react WHERE user_id=$uid AND post_id IN($ids)") as $r)$mine[$r['post_id']]=$r['kind'];
 $cmt=[];foreach(rows("SELECT post_id,COUNT(*) c FROM soc_comments WHERE status='live' AND post_id IN($ids) GROUP BY post_id") as $r)$cmt[$r['post_id']]=(int)$r['c'];
 $sv=[];if($uid)foreach(rows("SELECT post_id FROM soc_saves WHERE user_id=$uid AND post_id IN($ids)") as $r)$sv[$r['post_id']]=1;
 $po=[];foreach(rows("SELECT o.id,o.post_id,o.label,(SELECT COUNT(*) FROM soc_poll_votes v WHERE v.opt_id=o.id) votes FROM soc_poll_opts o WHERE o.post_id IN($ids) ORDER BY o.ord,o.id") as $r)$po[$r['post_id']][]=['id'=>(int)$r['id'],'label'=>$r['label'],'votes'=>(int)$r['votes']];
 $pv=[];if($uid)foreach(rows("SELECT post_id,opt_id FROM soc_poll_votes WHERE user_id=$uid AND post_id IN($ids)") as $r)$pv[$r['post_id']]=(int)$r['opt_id'];
 $cf=[];foreach(rows("SELECT post_id,SUM(still=1) y,SUM(still=0) n FROM soc_confirm WHERE post_id IN($ids) GROUP BY post_id") as $r)$cf[$r['post_id']]=['yes'=>(int)$r['y'],'no'=>(int)$r['n']];
 $cm=[];if($uid)foreach(rows("SELECT post_id,still FROM soc_confirm WHERE user_id=$uid AND post_id IN($ids)") as $r)$cm[$r['post_id']]=(int)$r['still'];
 $rv=[];foreach(rows("SELECT p.id pid,b.from_city,b.to_city,b.trip_date,COALESCE(a.brand,a.name) brand,a.slug FROM soc_posts p JOIN bookings b ON b.id=p.booking_id JOIN agencies a ON a.id=b.agency_id WHERE p.id IN($ids) AND p.booking_id IS NOT NULL") as $r)$rv[$r['pid']]=['route'=>trim($r['from_city'].($r['to_city']?' → '.$r['to_city']:'')),'month'=>substr((string)$r['trip_date'],0,7),'agency'=>$r['brand'],'slug'=>$r['slug']];
 $av=[];foreach(rows("SELECT user_id FROM soc_profile WHERE avatar IS NOT NULL AND user_id IN($aus)") as $r)$av[$r['user_id']]=1;
 $vt=[];foreach(rows("SELECT DISTINCT customer_id c FROM bookings WHERE status='completed' AND customer_id IN($aus)") as $r)$vt[$r['c']]=1;
 $fo=[];if($uid)foreach(rows("SELECT followee_id f FROM soc_follow WHERE follower_id=$uid AND followee_id IN($aus)") as $r)$fo[$r['f']]=1;
 $vd=[];foreach(rows("SELECT post_id,id,(poster IS NOT NULL) hp FROM soc_video WHERE post_id IN($ids)") as $r)$vd[$r['post_id']]=['id'=>(int)$r['id'],'poster'=>(int)$r['hp']];
 $o=[];
 foreach($posts as $p){
  $id=(int)$p['id'];$au=(int)$p['user_id'];$badges=[];
  $rl=s2_role_label($p['role']);if($rl)$badges[]=$rl;elseif(isset($vt[$au]))$badges[]='Verified traveller';
  $rc=$react[$id]??[];$tot=array_sum($rc);
  $q=['id'=>$id,'type'=>$p['ptype'],'body'=>$p['body'],'place'=>$p['place'],'vis'=>$p['vis'],'at'=>$p['created_at'],'edited'=>$p['edited_at']?1:0,
   'user'=>['id'=>$au,'name'=>soc_name($p['name']),'avatar'=>isset($av[$au])?1:0,'badges'=>$badges,'follow'=>isset($fo[$au])?1:0,'me'=>($uid&&$au===$uid)?1:0,'partner'=>($p['role']!=='customer')?1:0],
   'media'=>$media[$id]??[],'video'=>$vd[$id]??null,'react'=>$rc,'reactions'=>$tot,'mine'=>$mine[$id]??null,'comments'=>$cmt[$id]??0,'saved'=>isset($sv[$id])?1:0];
  if($p['ptype']==='poll'){$opts=$po[$id]??[];$q['poll']=['options'=>$opts,'total'=>array_sum(array_column($opts,'votes')),'mine'=>$pv[$id]??null,'ended'=>($p['expires_at']&&strtotime($p['expires_at'])<time())?1:0,'ends'=>$p['expires_at']];}
  if($p['ptype']==='alert'){$q['alert']=['kind'=>$p['akind'],'expires'=>$p['expires_at'],'expired'=>($p['expires_at']&&strtotime($p['expires_at'])<time())?1:0,'yes'=>$cf[$id]['yes']??0,'no'=>$cf[$id]['no']??0,'mine'=>isset($cm[$id])?$cm[$id]:null];}
  if($p['ptype']==='review'){$q['review']=['rating'=>(int)$p['rating']]+($rv[$id]??[]);}
  if($p['ptype']==='question')$q['best']=$p['best_comment']?(int)$p['best_comment']:null;
  $o[]=$q;
 }
 return $o;
}

function s2_login_user(){$u=need();return $u;}
// May this person send to that person right now? Returns [allowed, reason].
function s2_dm_can($uid,$to){
 $uid=(int)$uid;$to=(int)$to;
 if(one('SELECT 1 FROM soc_block WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$uid,$to,$to,$uid]))return [false,'This person is not available.'];
 if(soc_conn($uid,$to)==='accepted')return [true,''];
 if(one('SELECT 1 FROM messages WHERE from_id=? AND to_id=?',[$to,$uid]))return [true,''];
 if((int)one('SELECT COUNT(*) c FROM messages WHERE from_id=? AND to_id=?',[$uid,$to])['c']>=1)return [false,'Your message request is waiting. You can send more after they reply, or send a connection request.'];
 if((int)one('SELECT COUNT(DISTINCT to_id) c FROM messages WHERE from_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)',[$uid])['c']>=15)return [false,'You have started many conversations today. Try again tomorrow.'];
 return [true,''];
}
function s2_visible_post($id,$uid){
 $p=one("SELECT p.id,p.user_id,p.vis,p.status,p.ptype,p.best_comment FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND u.status='active'",[(int)$id]);
 if(!$p||!soc_can_see($p,$uid))return null;
 if($uid&&one('SELECT 1 FROM soc_block WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$uid,$p['user_id'],$p['user_id'],$uid]))return null;
 return $p;
}

switch($a){

// ---------- FEED ----------
// scope: all, following, trending, alerts, questions, saved, user, tag, post
case 's2_feed':
 $me=me();$uid=$me?(int)$me['id']:0;
 $scope=(string)($_GET['scope']??'all');
 if(!in_array($scope,['all','following','trending','alerts','questions','saved','user','tag','post'],true))$scope='all';
 if(in_array($scope,['following','saved'],true)&&!$uid)fail('Please log in.',401);
 $w=["p.status='live'","u.status='active'",s2_vis($uid)];$pr=[];$order='p.id DESC';
 if($scope!=='post'&&$scope!=='user')$w[]="(p.ptype<>'alert' OR p.expires_at>NOW())";
 if($scope==='following')$w[]="(p.user_id=$uid OR p.user_id IN(SELECT followee_id FROM soc_follow WHERE follower_id=$uid))";
 elseif($scope==='alerts')$w[]="p.ptype='alert'";
 elseif($scope==='questions')$w[]="p.ptype='question'";
 elseif($scope==='saved')$w[]="p.id IN(SELECT post_id FROM soc_saves WHERE user_id=$uid)";
 elseif($scope==='user'){$w[]='p.user_id=?';$pr[]=(int)($_GET['user_id']??0);}
 elseif($scope==='tag'){$w[]='p.id IN(SELECT post_id FROM soc_tags WHERE tag=?)';$pr[]=mb_strtolower(mb_substr(preg_replace('/[^\p{L}\p{N}_]/u','',(string)($_GET['tag']??'')),0,30));}
 elseif($scope==='post'){$w[]='p.id=?';$pr[]=(int)($_GET['id']??0);}
 elseif($scope==='trending'){
  $w[]='p.created_at>DATE_SUB(NOW(),INTERVAL 7 DAY)';
  $order='((SELECT COUNT(*) FROM soc_react r WHERE r.post_id=p.id)+2*(SELECT COUNT(*) FROM soc_comments c WHERE c.post_id=p.id AND c.status=\'live\')+1)/POW(TIMESTAMPDIFF(HOUR,p.created_at,NOW())+2,1.2) DESC,p.id DESC';
 }
 $bf=(int)($_GET['before']??0);
 if($bf>0&&!in_array($scope,['trending','post'],true)){$w[]='p.id<?';$pr[]=$bf;}
 $lim=($scope==='trending')?20:12;
 $r=rows("SELECT p.*,u.name,u.role FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE ".implode(' AND ',$w)." ORDER BY $order LIMIT ".($lim+1),$pr);
 $more=count($r)>$lim&&$scope!=='trending'&&$scope!=='post';if(count($r)>$lim)$r=array_slice($r,0,$lim);
 out(['posts'=>s2_enrich($r,$uid),'more'=>$more]);

// Latest live road alerts, for the ticker at the top of the page. Public.
case 's2_ticker':
 $r=rows("SELECT p.id,p.akind,p.place,p.body,p.created_at FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE p.status='live' AND u.status='active' AND p.vis='public' AND p.ptype='alert' AND p.expires_at>NOW() ORDER BY p.id DESC LIMIT 8");
 out($r);

// ---------- CREATE, EDIT, DELETE ----------
case 's2_post':
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];
 $t=(string)($in['ptype']??'story');if(!in_array($t,S2_TYPES,true))fail('Choose what you want to share.');
 $max=in_array($t,['story','tip','review'],true)?1000:600;
 $body=s2_clean($in['body']??'',$t==='question'?10:($t==='review'?10:3),$max,$t==='question'?'Write your question in at least 10 characters.':($t==='review'?'Tell others about the trip in at least 10 characters.':'Write at least 3 characters.'));
 $place=sv('place',60);if($place!==''){$e=clean_text($place);if($e)fail($e);}
 $vis=((string)($in['vis']??'public')==='connections')?'connections':'public';
 if(in_array($t,['alert','review','question','poll'],true))$vis='public';
 $lim=($t==='alert')?6:12;
 if((int)one("SELECT COUNT(*) c FROM soc_posts WHERE user_id=? AND ".($t==='alert'?"ptype='alert' AND ":"")."created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$uid])['c']>=$lim)fail('Daily posting limit reached. Try again tomorrow.',429);
 $akind=null;$exp=null;$bk=null;$rt=null;$opts=[];
 if($t==='alert'){
  $akind=(string)($in['akind']??'');if(!in_array($akind,S2_ALERTS,true))fail('Choose what kind of alert this is.');
  if($place==='')fail('Say where this is (road, town or toll plaza).');
  $hrs=(int)($in['hours']??6);if(!in_array($hrs,[3,6,12,24],true))$hrs=6;$exp=date('Y-m-d H:i:s',time()+$hrs*3600);
 }
 if($t==='poll'){
  foreach((array)($in['options']??[]) as $o){$o=trim((string)$o);if($o==='')continue;$e=clean_text($o);if($e)fail($e);$opts[]=mb_substr($o,0,40);}
  $opts=array_values(array_unique($opts));if(count($opts)<2||count($opts)>4)fail('A poll needs 2 to 4 different options.');
  $d=max(1,min(7,(int)($in['days']??3)));$exp=date('Y-m-d H:i:s',time()+$d*86400);
 }
 if($t==='review'){
  $bk=(int)($in['booking_id']??0);$rt=(int)($in['rating']??0);
  if($rt<1||$rt>5)fail('Give 1 to 5 stars.');
  $b=one("SELECT id FROM bookings WHERE id=? AND customer_id=? AND status='completed'",[$bk,$uid]);if(!$b)fail('You can review only a trip you have completed.');
  if(one("SELECT 1 FROM soc_posts WHERE booking_id=? AND ptype='review' AND status<>'hidden'",[$bk]))fail('You have already shared a review of this trip.');
 }
 $vid=(int)($in['video_id']??0);
 if($vid){
  if($t==='poll')fail('A poll cannot have a video.');
  if(!one('SELECT id FROM soc_video WHERE id=? AND user_id=? AND post_id IS NULL',[$vid,$uid]))fail('The video was not found. Please upload it again.');
 }
 $imgs=$vid?[]:array_slice((array)($in['images']??[]),0,4);$files=[];
 foreach($imgs as $im)$files[]=s2_store_jpeg($im);
 run('INSERT INTO soc_posts(user_id,body,vis,ptype,place,akind,expires_at,booking_id,rating) VALUES(?,?,?,?,?,?,?,?,?)',[$uid,$body,$vis,$t,$place?:null,$akind,$exp,$bk,$rt]);
 $pid=(int)$db->lastInsertId();
 foreach(s2_tags($body) as $tg)run('INSERT INTO soc_tags(post_id,tag) VALUES(?,?)',[$pid,$tg]);
 foreach($opts as $i=>$o)run('INSERT INTO soc_poll_opts(post_id,label,ord) VALUES(?,?,?)',[$pid,$o,$i]);
 foreach($files as $i=>$f)run('INSERT INTO soc_media(post_id,file,ord) VALUES(?,?,?)',[$pid,$f,$i]);
 if($vid)run('UPDATE soc_video SET post_id=? WHERE id=?',[$pid,$vid]);
 out(['id'=>$pid]);

case 's2_edit':
 $u=need();soc_not_banned($u);
 $p=one('SELECT id,user_id,ptype FROM soc_posts WHERE id=?',[iv('id')]);
 if(!$p||(int)$p['user_id']!==(int)$u['id'])fail('Not allowed.',403);
 $body=s2_clean($in['body']??'',3,1000,'Write at least 3 characters.');
 run('UPDATE soc_posts SET body=?,edited_at=NOW() WHERE id=?',[$body,$p['id']]);
 run('DELETE FROM soc_tags WHERE post_id=?',[$p['id']]);foreach(s2_tags($body) as $tg)run('INSERT INTO soc_tags(post_id,tag) VALUES(?,?)',[$p['id'],$tg]);
 ok();

case 's2_del':
 $u=need();$id=iv('id');
 $p=one('SELECT user_id FROM soc_posts WHERE id=?',[$id]);if(!$p)fail('Post not found.',404);
 if((int)$p['user_id']!==(int)$u['id']&&$u['role']!=='admin')fail('Not allowed.',403);
 foreach(rows('SELECT file FROM soc_media WHERE post_id=?',[$id]) as $m)@unlink(__DIR__.'/private/'.basename($m['file']));
 foreach(rows('SELECT file,poster FROM soc_video WHERE post_id=?',[$id]) as $m){@unlink(__DIR__.'/private/'.basename($m['file']));if($m['poster'])@unlink(__DIR__.'/private/'.basename($m['poster']));}
 run('DELETE FROM soc_video WHERE post_id=?',[$id]);
 foreach(['soc_media','soc_react','soc_tags','soc_saves','soc_poll_opts','soc_poll_votes','soc_confirm','soc_likes'] as $t2)run("DELETE FROM $t2 WHERE post_id=?",[$id]);
 run('DELETE FROM soc_comments WHERE post_id=?',[$id]);run('DELETE FROM soc_notif WHERE post_id=?',[$id]);run('DELETE FROM soc_posts WHERE id=?',[$id]);
 ok();

// ---------- REACTIONS, SAVES, POLLS, ALERT CONFIRMATIONS ----------
case 's2_react':
 $u=need();$uid=(int)$u['id'];$id=iv('id');$k=(string)($in['kind']??'like');if(!in_array($k,S2_REACT,true))$k='like';
 $p=s2_visible_post($id,$uid);if(!$p)fail('Post not found.',404);
 if((int)one('SELECT COUNT(*) c FROM soc_react WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)',[$uid])['c']>=120)fail('Slow down a little.',429);
 $old=one('SELECT kind FROM soc_react WHERE post_id=? AND user_id=?',[$id,$uid]);
 if($old&&$old['kind']===$k){run('DELETE FROM soc_react WHERE post_id=? AND user_id=?',[$id,$uid]);$mine=null;}
 else{run('INSERT INTO soc_react(post_id,user_id,kind) VALUES(?,?,?) ON DUPLICATE KEY UPDATE kind=VALUES(kind)',[$id,$uid,$k]);$mine=$k;s2_notify($p['user_id'],$uid,'react',$id);}
 $c=[];foreach(rows('SELECT kind,COUNT(*) c FROM soc_react WHERE post_id=? GROUP BY kind',[$id]) as $r)$c[$r['kind']]=(int)$r['c'];
 out(['mine'=>$mine,'react'=>$c,'reactions'=>array_sum($c)]);

case 's2_save':
 $u=need();$id=iv('id');if(!s2_visible_post($id,$u['id']))fail('Post not found.',404);
 if(one('SELECT 1 FROM soc_saves WHERE post_id=? AND user_id=?',[$id,$u['id']])){run('DELETE FROM soc_saves WHERE post_id=? AND user_id=?',[$id,$u['id']]);out(['saved'=>0]);}
 run('INSERT INTO soc_saves(post_id,user_id) VALUES(?,?)',[$id,$u['id']]);out(['saved'=>1]);

case 's2_vote':
 $u=need();$uid=(int)$u['id'];$id=iv('id');$opt=iv('opt');
 $p=s2_visible_post($id,$uid);if(!$p||$p['ptype']!=='poll')fail('Poll not found.',404);
 $pp=one('SELECT expires_at FROM soc_posts WHERE id=?',[$id]);if($pp['expires_at']&&strtotime($pp['expires_at'])<time())fail('This poll has ended.');
 if(!one('SELECT 1 FROM soc_poll_opts WHERE id=? AND post_id=?',[$opt,$id]))fail('Choose one of the options.');
 if(one('SELECT 1 FROM soc_poll_votes WHERE post_id=? AND user_id=?',[$id,$uid]))fail('You have already voted.');
 run('INSERT INTO soc_poll_votes(post_id,user_id,opt_id) VALUES(?,?,?)',[$id,$uid,$opt]);
 $o=rows('SELECT o.id,o.label,(SELECT COUNT(*) FROM soc_poll_votes v WHERE v.opt_id=o.id) votes FROM soc_poll_opts o WHERE o.post_id=? ORDER BY o.ord,o.id',[$id]);
 foreach($o as &$x){$x['id']=(int)$x['id'];$x['votes']=(int)$x['votes'];}unset($x);
 out(['options'=>$o,'total'=>array_sum(array_column($o,'votes')),'mine'=>$opt]);

// "Still there?" on a road alert. One answer per person, can be changed.
case 's2_confirm':
 $u=need();$uid=(int)$u['id'];$id=iv('id');$st=!empty($in['still'])?1:0;
 $p=s2_visible_post($id,$uid);if(!$p||$p['ptype']!=='alert')fail('Alert not found.',404);
 run('INSERT INTO soc_confirm(post_id,user_id,still) VALUES(?,?,?) ON DUPLICATE KEY UPDATE still=VALUES(still)',[$id,$uid,$st]);
 $r=one('SELECT SUM(still=1) y,SUM(still=0) n FROM soc_confirm WHERE post_id=?',[$id]);
 out(['yes'=>(int)$r['y'],'no'=>(int)$r['n'],'mine'=>$st]);

// ---------- COMMENTS (one level of replies, best answer on questions) ----------
case 's2_comments':
 $me=me();$uid=$me?(int)$me['id']:0;$id=(int)($_GET['id']??0);
 $p=s2_visible_post($id,$uid);if(!$p)fail('Post not found.',404);
 $r=rows("SELECT c.id,c.user_id,c.parent_id,c.body,c.created_at,c.edited_at,u.name,u.role FROM soc_comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND c.status='live' AND u.status='active' ORDER BY c.id LIMIT 200",[$id]);
 $out=[];$byId=[];
 foreach($r as $x){
  $row=['id'=>(int)$x['id'],'user_id'=>(int)$x['user_id'],'name'=>soc_name($x['name']),'badge'=>s2_role_label($x['role']),'body'=>$x['body'],'at'=>$x['created_at'],'edited'=>$x['edited_at']?1:0,'mine'=>($uid&&(int)$x['user_id']===$uid)?1:0,'best'=>((int)$p['best_comment']===(int)$x['id'])?1:0,'replies'=>[]];
  if($x['parent_id']&&isset($byId[(int)$x['parent_id']])){$byId[(int)$x['parent_id']]['replies'][]=$row;}
  else{$out[]=$row;$byId[$row['id']]=&$out[count($out)-1];}
 }
 out(['comments'=>$out,'best'=>$p['best_comment']?(int)$p['best_comment']:null,'owner'=>($uid&&(int)$p['user_id']===$uid)?1:0]);

case 's2_comment':
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];$id=iv('id');
 $p=s2_visible_post($id,$uid);if(!$p)fail('Post not found.',404);
 $t=s2_clean($in['body']??'',2,300,'Write a comment.');
 if((int)one("SELECT COUNT(*) c FROM soc_comments WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$uid])['c']>=80)fail('Daily comment limit reached.',429);
 $par=iv('parent_id');$pu=null;
 if($par){$pc=one("SELECT user_id,parent_id FROM soc_comments WHERE id=? AND post_id=? AND status='live'",[$par,$id]);if(!$pc)fail('The comment you are replying to is gone.');if($pc['parent_id'])$par=(int)$pc['parent_id'];$pu=(int)$pc['user_id'];}
 run('INSERT INTO soc_comments(post_id,user_id,body,parent_id) VALUES(?,?,?,?)',[$id,$uid,$t,$par?:null]);
 $cid=(int)$db->lastInsertId();
 s2_notify($p['user_id'],$uid,'comment',$id);if($pu)s2_notify($pu,$uid,'reply',$id);
 out(['id'=>$cid]);

case 's2_comment_edit':
 $u=need();$c=one('SELECT id,user_id FROM soc_comments WHERE id=?',[iv('id')]);
 if(!$c||(int)$c['user_id']!==(int)$u['id'])fail('Not allowed.',403);
 run('UPDATE soc_comments SET body=?,edited_at=NOW() WHERE id=?',[s2_clean($in['body']??'',2,300,'Write a comment.'),$c['id']]);ok();

case 's2_best':
 $u=need();$id=iv('id');$cid=iv('comment_id');
 $p=one("SELECT user_id,ptype FROM soc_posts WHERE id=? AND status='live'",[$id]);
 if(!$p||$p['ptype']!=='question'||(int)$p['user_id']!==(int)$u['id'])fail('Only the person who asked can choose the best answer.',403);
 $c=one("SELECT id,user_id FROM soc_comments WHERE id=? AND post_id=? AND status='live'",[$cid,$id]);if(!$c)fail('Answer not found.',404);
 run('UPDATE soc_posts SET best_comment=? WHERE id=?',[$c['id'],$id]);s2_notify($c['user_id'],$u['id'],'best',$id);ok();

// ---------- PEOPLE: follow, block, profile ----------
case 's2_follow':
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];$to=iv('user_id');
 if($to<1||$to===$uid)fail('Choose someone else.');
 if(!one("SELECT id FROM users WHERE id=? AND status='active'",[$to]))fail('This person is not available.',404);
 if(one('SELECT 1 FROM soc_block WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$uid,$to,$to,$uid]))fail('This person is not available.',404);
 if(one('SELECT 1 FROM soc_follow WHERE follower_id=? AND followee_id=?',[$uid,$to])){run('DELETE FROM soc_follow WHERE follower_id=? AND followee_id=?',[$uid,$to]);out(['follow'=>0]);}
 if((int)one('SELECT COUNT(*) c FROM soc_follow WHERE follower_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)',[$uid])['c']>=60)fail('Too many follows today.',429);
 run('INSERT INTO soc_follow(follower_id,followee_id) VALUES(?,?)',[$uid,$to]);s2_notify($to,$uid,'follow');out(['follow'=>1]);

case 's2_block':
 $u=need();$uid=(int)$u['id'];$to=iv('user_id');if($to<1||$to===$uid)fail('Choose someone else.');
 if(one('SELECT 1 FROM soc_block WHERE user_id=? AND blocked_id=?',[$uid,$to])){run('DELETE FROM soc_block WHERE user_id=? AND blocked_id=?',[$uid,$to]);out(['blocked'=>0]);}
 run('INSERT IGNORE INTO soc_block(user_id,blocked_id) VALUES(?,?)',[$uid,$to]);
 run('DELETE FROM soc_follow WHERE (follower_id=? AND followee_id=?) OR (follower_id=? AND followee_id=?)',[$uid,$to,$to,$uid]);
 run('DELETE FROM connections WHERE (a_id=? AND b_id=?) OR (a_id=? AND b_id=?)',[$uid,$to,$to,$uid]);
 out(['blocked'=>1]);

case 's2_profile':
 $me=me();$uid=$me?(int)$me['id']:0;$id=(int)($_GET['user_id']??0);
 $x=one("SELECT u.id,u.name,u.role,u.created_at,pr.bio,pr.city,pr.avatar,pr.wa_notify FROM users u LEFT JOIN soc_profile pr ON pr.user_id=u.id WHERE u.id=? AND u.status='active'",[$id]);
 if(!$x)fail('This profile is not available.',404);
 if($uid&&$uid!==$id&&one('SELECT 1 FROM soc_block WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$uid,$id,$id,$uid]))fail('This profile is not available.',404);
 $trips=(int)one("SELECT COUNT(*) c FROM bookings WHERE customer_id=? AND status='completed'",[$id])['c'];
 $badges=[];$rl=s2_role_label($x['role']);if($rl)$badges[]=$rl;elseif($trips>0)$badges[]='Verified traveller';
 $vis=($uid===$id)?'1':"p.vis='public'";
 $np=(int)one("SELECT COUNT(*) c FROM soc_posts p WHERE p.user_id=? AND p.status='live' AND $vis",[$id])['c'];
 $fr=(int)one('SELECT COUNT(*) c FROM soc_follow WHERE followee_id=?',[$id])['c'];
 $fg=(int)one('SELECT COUNT(*) c FROM soc_follow WHERE follower_id=?',[$id])['c'];
 out(['id'=>(int)$x['id'],'name'=>soc_name($x['name']),'badges'=>$badges,'bio'=>$x['bio'],'city'=>$x['city'],'avatar'=>$x['avatar']?1:0,'since'=>substr((string)$x['created_at'],0,7),
  'posts'=>$np,'followers'=>$fr,'following'=>$fg,'trips'=>$trips,'me'=>($uid===$id)?1:0,'wa'=>($uid===$id&&$x['wa_notify'])?1:0,
  'follow'=>($uid&&one('SELECT 1 FROM soc_follow WHERE follower_id=? AND followee_id=?',[$uid,$id]))?1:0,
  'conn'=>$uid?soc_conn($uid,$id):'none','blocked'=>($uid&&one('SELECT 1 FROM soc_block WHERE user_id=? AND blocked_id=?',[$uid,$id]))?1:0]);

case 's2_profile_set':
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];
 $bio=sv('bio',160);$city=sv('city',40);foreach([$bio,$city] as $t3){if($t3!==''){$e=clean_text($t3);if($e)fail($e);}}
 $old=one('SELECT avatar,wa_notify FROM soc_profile WHERE user_id=?',[$uid]);$av=$old?$old['avatar']:null;
 $wan=isset($in['wa_notify'])?(empty($in['wa_notify'])?0:1):($old?(int)$old['wa_notify']:0);
 if(!empty($in['avatar'])){$new=s2_store_jpeg($in['avatar'],480);if($av)@unlink(__DIR__.'/private/'.basename($av));$av=$new;}
 if(!empty($in['remove_avatar'])&&$av){@unlink(__DIR__.'/private/'.basename($av));$av=null;}
 run('INSERT INTO soc_profile(user_id,bio,city,avatar,wa_notify) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE bio=VALUES(bio),city=VALUES(city),avatar=VALUES(avatar),wa_notify=VALUES(wa_notify)',[$uid,$bio?:null,$city?:null,$av,$wan]);ok();

// ---------- NOTIFICATIONS ----------
case 's2_notif_count':
 $u=me();if(!$u)out(['n'=>0]);
 out(['n'=>(int)one('SELECT COUNT(*) c FROM soc_notif WHERE user_id=? AND seen=0',[$u['id']])['c']]);

case 's2_notifs':
 $u=need();$uid=(int)$u['id'];
 $r=rows("SELECT n.id,n.kind,n.post_id,n.seen,n.created_at,a.id actor_id,a.name actor,LEFT(p.body,70) snippet FROM soc_notif n JOIN users a ON a.id=n.actor_id LEFT JOIN soc_posts p ON p.id=n.post_id WHERE n.user_id=? ORDER BY n.id DESC LIMIT 40",[$uid]);
 foreach($r as &$x){$x['actor']=soc_name($x['actor']);}unset($x);
 out($r);

case 's2_notif_read':
 $u=need();run('UPDATE soc_notif SET seen=1 WHERE user_id=? AND seen=0',[$u['id']]);ok();

// ---------- SEARCH, TRENDING, MY TRIPS ----------
case 's2_search':
 $me=me();$uid=$me?(int)$me['id']:0;$q=trim(mb_substr((string)($_GET['q']??''),0,40));
 if(mb_strlen($q)<2)out(['people'=>[],'tags'=>[],'posts'=>[]]);
 $like='%'.str_replace(['%','_'],['\\%','\\_'],$q).'%';$tg=mb_strtolower(preg_replace('/[^\p{L}\p{N}_]/u','',$q));
 $pe=rows("SELECT u.id,u.name,u.role FROM users u WHERE u.status='active' AND u.name LIKE ? AND u.id<>? ORDER BY u.id DESC LIMIT 8",[$like,$uid]);
 foreach($pe as &$x){$x['name']=soc_name($x['name']);$x['badge']=s2_role_label($x['role']);unset($x['role']);}unset($x);
 $tags=$tg!==''?rows('SELECT tag,COUNT(*) n FROM soc_tags WHERE tag LIKE ? GROUP BY tag ORDER BY n DESC LIMIT 8',['%'.$tg.'%']):[];
 $ps=rows("SELECT p.*,u.name,u.role FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE p.status='live' AND u.status='active' AND p.vis='public' AND (p.ptype<>'alert' OR p.expires_at>NOW()) AND (p.body LIKE ? OR p.place LIKE ?) ORDER BY p.id DESC LIMIT 8",[$like,$like]);
 out(['people'=>$pe,'tags'=>$tags,'posts'=>s2_enrich($ps,$uid)]);

case 's2_trending':
 $me=me();$uid=$me?(int)$me['id']:0;
 $tags=rows('SELECT t.tag,COUNT(*) n FROM soc_tags t JOIN soc_posts p ON p.id=t.post_id WHERE p.status=\'live\' AND p.vis=\'public\' AND p.created_at>DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY t.tag ORDER BY n DESC,t.tag LIMIT 8');
 $places=rows("SELECT place,COUNT(*) n FROM soc_posts WHERE status='live' AND vis='public' AND place IS NOT NULL AND created_at>DATE_SUB(NOW(),INTERVAL 14 DAY) GROUP BY place ORDER BY n DESC LIMIT 8");
 $people=rows("SELECT u.id,u.name,u.role,(SELECT COUNT(*) FROM soc_follow f WHERE f.followee_id=u.id) fol FROM users u WHERE u.status='active' AND u.id<>? AND EXISTS(SELECT 1 FROM soc_posts p WHERE p.user_id=u.id AND p.status='live' AND p.vis='public') AND NOT EXISTS(SELECT 1 FROM soc_follow f2 WHERE f2.follower_id=? AND f2.followee_id=u.id) AND NOT EXISTS(SELECT 1 FROM soc_block b WHERE (b.user_id=? AND b.blocked_id=u.id) OR (b.user_id=u.id AND b.blocked_id=?)) ORDER BY fol DESC,u.id DESC LIMIT 5",[$uid,$uid,$uid,$uid]);
 foreach($people as &$x){$x['name']=soc_name($x['name']);$x['badge']=s2_role_label($x['role']);unset($x['role'],$x['fol']);}unset($x);
 out(['tags'=>$tags,'places'=>$places,'people'=>$people]);

// Trips the traveller has completed and not yet reviewed here, so a review can carry the "Verified trip" mark.
case 's2_my_trips':
 $u=need();
 out(rows("SELECT b.id,b.from_city,b.to_city,b.trip_date,COALESCE(a.brand,a.name) agency FROM bookings b JOIN agencies a ON a.id=b.agency_id WHERE b.customer_id=? AND b.status='completed' AND NOT EXISTS(SELECT 1 FROM soc_posts p WHERE p.booking_id=b.id AND p.ptype='review' AND p.status<>'hidden') ORDER BY b.id DESC LIMIT 10",[$u['id']]));

// ---------- VIDEO ----------
// The phone checks length (60 seconds) and sends the file here. The server checks the real file type and size.
// Needs upload_max_filesize and post_max_size on the server to be at least VIDEO_MAX_MB (default 40).
case 's2_video_up':
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];
 if(defined('VIDEO_ENABLED')&&!VIDEO_ENABLED)fail('Video posts are switched off on this site.',403);
 $mb=defined('VIDEO_MAX_MB')?(int)VIDEO_MAX_MB:40;
 if(empty($_FILES['video']))fail('No video was received. The file may be larger than this server allows.');
 $f=$_FILES['video'];
 if($f['error']!==UPLOAD_ERR_OK)fail(in_array($f['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'The video is too large for this server.':'The video could not be uploaded. Please try again.');
 if($f['size']>$mb*1048576||$f['size']<2000)fail('The video must be smaller than '.$mb.' MB.');
 if((int)one('SELECT COUNT(*) c FROM soc_video WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)',[$uid])['c']>=4)fail('Daily video limit reached. Try again tomorrow.',429);
 $fi=function_exists('finfo_open')?finfo_open(FILEINFO_MIME_TYPE):null;$mime=$fi?(string)finfo_file($fi,$f['tmp_name']):'';
 $ext=['video/mp4'=>'mp4','video/quicktime'=>'mov','video/webm'=>'webm'][$mime]??null;
 if(!$ext)fail('Please use an MP4, MOV or WebM video.');
 if(!is_dir(__DIR__.'/private'))@mkdir(__DIR__.'/private',0755);
 $name='sv'.bin2hex(random_bytes(8)).'.'.$ext;
 if(!move_uploaded_file($f['tmp_name'],__DIR__.'/private/'.$name))fail('Could not save the video.',500);
 $pf=!empty($_POST['poster'])?s2_store_jpeg($_POST['poster'],720):null;
 run('INSERT INTO soc_video(user_id,file,poster,mime,size) VALUES(?,?,?,?,?)',[$uid,$name,$pf,$mime,(int)$f['size']]);
 out(['id'=>(int)$db->lastInsertId()]);

// Plays a video (or its poster picture with p=1). Supports Range requests so phones can skip around.
case 's2_vid':
 $me=me();$uid=$me?(int)$me['id']:0;
 $v=one('SELECT v.file,v.poster,v.mime,v.user_id vu,v.post_id,p.user_id,p.vis,p.status FROM soc_video v LEFT JOIN soc_posts p ON p.id=v.post_id WHERE v.id=?',[(int)($_GET['id']??0)]);
 if(!$v)fail('Video not found.',404);
 if($v['post_id']){if(!soc_can_see($v,$uid))fail('Video not found.',404);}elseif((int)$v['vu']!==$uid)fail('Video not found.',404);
 $public=($v['post_id']&&$v['vis']==='public');
 if(!empty($_GET['p'])){
  $file=$v['poster'];if(!$file||!preg_match('/^sp[a-f0-9]{16}\.jpg$/',$file)||!is_file(__DIR__.'/private/'.$file))fail('Not found.',404);
  header('Content-Type: image/jpeg');header('Cache-Control: '.($public?'public, max-age=86400':'private, max-age=3600'));header('Content-Length: '.filesize(__DIR__.'/private/'.$file));readfile(__DIR__.'/private/'.$file);exit;
 }
 $file=$v['file'];if(!preg_match('/^sv[a-f0-9]{16}\.(mp4|mov|webm)$/',$file)||!is_file(__DIR__.'/private/'.$file))fail('Video not found.',404);
 $path=__DIR__.'/private/'.$file;$size=filesize($path);$start=0;$end=$size-1;$code=200;
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
 @set_time_limit(0);
 if(!empty($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)){
  if($m[1]!==''){$start=(int)$m[1];if($m[2]!=='')$end=min((int)$m[2],$size-1);}
  elseif($m[2]!==''){$start=max(0,$size-(int)$m[2]);}
  if($start>$end||$start>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
  $code=206;header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
 }
 http_response_code($code);
 header('Content-Type: '.$v['mime']);header('Accept-Ranges: bytes');header('Content-Length: '.($end-$start+1));
 header('Cache-Control: '.($public?'public, max-age=86400':'private, max-age=3600'));header('X-Content-Type-Options: nosniff');
 $h=fopen($path,'rb');fseek($h,$start);$left=$end-$start+1;
 while($left>0&&!feof($h)){$chunk=fread($h,min(65536,$left));if($chunk===false)break;echo $chunk;$left-=strlen($chunk);flush();if(connection_aborted())break;}
 fclose($h);exit;

// ---------- PHOTOS (posts and profile pictures) ----------
case 's2_img':
 $me=me();$uid=$me?(int)$me['id']:0;$file=null;$public=false;
 if(isset($_GET['u'])){
  $r=one('SELECT avatar FROM soc_profile WHERE user_id=?',[(int)$_GET['u']]);$file=$r?$r['avatar']:null;$public=true;
 }else{
  $m=one('SELECT m.file,p.user_id,p.vis,p.status FROM soc_media m JOIN soc_posts p ON p.id=m.post_id WHERE m.id=?',[(int)($_GET['m']??0)]);
  if($m&&soc_can_see($m,$uid)){$file=$m['file'];$public=($m['vis']==='public');}
 }
 if(!$file||!preg_match('/^sp[a-f0-9]{16}\.jpg$/',$file)||!is_file(__DIR__.'/private/'.$file))fail('Photo not found.',404);
 $f=__DIR__.'/private/'.$file;
 header('Content-Type: image/jpeg');header('X-Content-Type-Options: nosniff');
 header('Cache-Control: '.($public?'public, max-age=86400':'private, max-age=3600'));header('Content-Length: '.filesize($f));readfile($f);exit;

case 's2_dm_status':
 out(['on'=>(defined('MSG_ENABLED')&&MSG_ENABLED)?1:0,'live'=>(defined('LIVE_WAIT')&&(int)LIVE_WAIT>0)?(int)LIVE_WAIT:0,'video'=>(!defined('VIDEO_ENABLED')||VIDEO_ENABLED)?1:0,'video_mb'=>defined('VIDEO_MAX_MB')?(int)VIDEO_MAX_MB:40]);
}


// Uses the same switch as the older partner messaging: MSG_ENABLED in config.php. Off means every s2_dm_ action says so.
// Rules: people who are connected can message freely. Anyone else can send ONE message (a request) and must wait for a reply.
// Nobody can message someone who blocked them. No phone numbers, emails or links, like everywhere else.
// Messages share the older `messages` table, so history from the partner messaging is kept.
if(strpos((string)$a,'s2_dm_')===0){
 if(!defined('MSG_ENABLED')||!MSG_ENABLED)fail('Messages are switched off on this site right now.',403);
 $u=need();soc_not_banned($u);$uid=(int)$u['id'];
 switch($a){
 case 's2_dm_unread':
  out(['n'=>(int)one("SELECT COUNT(*) c FROM messages WHERE to_id=? AND read_at IS NULL AND status='live'",[$uid])['c']]);
 case 's2_dm_inbox':
  $r=rows("SELECT x.other id,u.name,u.role,l.body,l.status st,l.created_at at,l.from_id,
   (SELECT COUNT(*) FROM messages q WHERE q.from_id=x.other AND q.to_id=$uid AND q.read_at IS NULL AND q.status='live') unread,
   (SELECT COUNT(*) FROM messages s WHERE s.from_id=$uid AND s.to_id=x.other) sent_n
   FROM (SELECT IF(from_id=$uid,to_id,from_id) other,MAX(id) mid FROM messages WHERE from_id=$uid OR to_id=$uid GROUP BY other) x
   JOIN messages l ON l.id=x.mid JOIN users u ON u.id=x.other
   WHERE u.status='active' AND NOT EXISTS(SELECT 1 FROM soc_block b WHERE (b.user_id=$uid AND b.blocked_id=x.other) OR (b.user_id=x.other AND b.blocked_id=$uid)) ORDER BY x.mid DESC LIMIT 50");
  foreach($r as &$x){
   $x['name']=soc_name($x['name']);$x['badge']=s2_role_label($x['role']);$x['last']=($x['st']==='live')?mb_substr($x['body'],0,80):'[message removed]';
   $x['mine']=((int)$x['from_id']===$uid)?1:0;$x['unread']=(int)$x['unread'];
   $x['request']=((int)$x['sent_n']===0&&soc_conn($uid,(int)$x['id'])!=='accepted')?1:0;
   unset($x['role'],$x['body'],$x['st'],$x['from_id'],$x['sent_n']);
  }unset($x);
  out($r);
 case 's2_dm_thread':
  $o=(int)($_GET['user_id']??0);$after=(int)($_GET['after']??0);
  $ou=one("SELECT id,name,role FROM users WHERE id=? AND status='active'",[$o]);
  if(!$ou||$o===$uid||one('SELECT 1 FROM soc_block WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$uid,$o,$o,$uid]))fail('This person is not available.',404);
  $m=rows("SELECT id,from_id,IF(status='live',body,'[message removed]') body,created_at FROM messages WHERE ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?)) AND id>? ORDER BY id LIMIT 100",[$uid,$o,$o,$uid,$after]);
  run('UPDATE messages SET read_at=NOW() WHERE from_id=? AND to_id=? AND read_at IS NULL',[$o,$uid]);
  foreach($m as &$x){$x['mine']=((int)$x['from_id']===$uid)?1:0;$x['id']=(int)$x['id'];unset($x['from_id']);}unset($x);
  [$can,$why]=s2_dm_can($uid,$o);
  out(['other'=>['id'=>$o,'name'=>soc_name($ou['name']),'badge'=>s2_role_label($ou['role'])],'messages'=>$m,'can'=>$can?1:0,'why'=>$why,'connected'=>soc_conn($uid,$o)==='accepted'?1:0]);
 case 's2_dm_send':
  $o=iv('to');$t=s2_clean($in['body']??'',1,500,'Write a message.');
  if($o<1||$o===$uid||!one("SELECT 1 FROM users WHERE id=? AND status='active'",[$o]))fail('You cannot message this person.');
  [$can,$why]=s2_dm_can($uid,$o);if(!$can)fail($why,403);
  if((int)one('SELECT COUNT(*) c FROM messages WHERE from_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)',[$uid])['c']>=40)fail('Slow down a little. Try again in a while.',429);
  run('INSERT INTO messages(from_id,to_id,body) VALUES(?,?,?)',[$uid,$o,$t]);
  $mid=(int)$db->lastInsertId();
  if((int)one('SELECT COUNT(*) c FROM messages WHERE from_id=? AND to_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 10 MINUTE)',[$uid,$o])['c']===1)s2_wa_push($o,$uid,'dm',null);
  out(['id'=>$mid]);
 // Long wait: answers as soon as a new message arrives, or after LIVE_WAIT seconds (at most 25). The session is released first so other requests of the same person are not blocked.
 case 's2_dm_wait':
  $o=(int)($_GET['user_id']??0);$after=(int)($_GET['after']??0);
  if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
  $max=min(25,defined('LIVE_WAIT')?(int)LIVE_WAIT:0);if($max<1)out(['changed'=>0]);
  @set_time_limit($max+10);ignore_user_abort(false);$t0=time();
  while(true){
   $n=one('SELECT MAX(id) m FROM messages WHERE from_id=? AND to_id=? AND id>?',[$o,$uid,$after]);
   if($n&&$n['m'])out(['changed'=>1]);
   if(time()-$t0>=$max)out(['changed'=>0]);
   usleep(1000000);
  }
 case 's2_dm_del':
  $m=one('SELECT id,from_id FROM messages WHERE id=?',[iv('id')]);
  if(!$m||(int)$m['from_id']!==$uid)fail('Not allowed.',403);
  run("UPDATE messages SET status='hidden' WHERE id=?",[$m['id']]);ok();
 }
}
