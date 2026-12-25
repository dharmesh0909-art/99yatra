<?php
// Public social space, included by api.php.
// Public posts are visible to everyone. "Connections only" posts are visible to the author and accepted connections.
// No endpoint here returns a phone number. Names are shown as first name + last initial.
function soc_name($n){
 $p=preg_split('/\s+/',trim((string)$n));
 $f=isset($p[0])?$p[0]:'';
 if(count($p)>1&&$p[count($p)-1]!=='')$f.=' '.mb_strtoupper(mb_substr($p[count($p)-1],0,1)).'.';
 return $f!==''?$f:'Traveller';
}
// How person $a stands towards person $b: self, accepted, pending_out (a asked b), pending_in (b asked a), none.
function soc_conn($a,$b){
 $a=(int)$a;$b=(int)$b;
 if($a===$b)return 'self';
 $r=one('SELECT a_id,status FROM connections WHERE (a_id=? AND b_id=?) OR (a_id=? AND b_id=?)',[$a,$b,$b,$a]);
 if(!$r)return 'none';
 if($r['status']==='accepted')return 'accepted';
 return ((int)$r['a_id']===$a)?'pending_out':'pending_in';
}
function soc_post_row($id){
 return one("SELECT p.id,p.user_id,p.vis,p.status FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND u.status='active'",[(int)$id]);
}
function soc_can_see($p,$uid){
 if(!$p||$p['status']!=='live')return false;
 if($p['vis']==='public')return true;
 if(!$uid)return false;
 $s=soc_conn($uid,$p['user_id']);
 return $s==='self'||$s==='accepted';
}
function soc_not_banned($u){
 if(banned($u['id']))fail('Posting is paused on your account. Please contact support.',403);
}
require_once __DIR__.'/wa_lib.php';
// ---- shared with soc2_actions.php (this file runs first, so the helpers live here) ----
// Tells a person that something happened. Never to oneself. Same action by the same person on the same post is told once a day.
function s2_notify($to,$actor,$kind,$post=null){
 $to=(int)$to;$actor=(int)$actor;if($to<1||$to===$actor)return;
 try{
  if(one('SELECT 1 FROM soc_notif WHERE user_id=? AND actor_id=? AND kind=? AND post_id<=>? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)',[$to,$actor,$kind,$post]))return;
  run('INSERT INTO soc_notif(user_id,actor_id,kind,post_id) VALUES(?,?,?,?)',[$to,$actor,$kind,$post]);
 }catch(Exception $e){return;}
 s2_wa_push($to,$actor,$kind,$post);
}

// Also tells the person on WhatsApp, but ONLY if they switched that on in their profile, and at most 6 a day (each message costs money).
// Never includes the text of a post or message, only who did what.
function s2_wa_push($to,$actor,$kind,$post=null){
 try{
  $words=['reply'=>'replied to your comment','comment'=>'commented on your post','conn_req'=>'wants to connect with you','conn_ok'=>'accepted your connection','best'=>'chose your answer as the best','dm'=>'sent you a message'];
  if(!isset($words[$kind])||!function_exists('v7_wa')||!defined('WA_TPL_UPDATE')||WA_TPL_UPDATE==='')return;
  $r=one('SELECT u.phone,pr.wa_notify FROM users u LEFT JOIN soc_profile pr ON pr.user_id=u.id WHERE u.id=? AND u.status=\'active\'',[(int)$to]);
  if(!$r||!(int)$r['wa_notify']||!$r['phone'])return;
  if((int)one("SELECT COUNT(*) c FROM notify_log WHERE phone=? AND event LIKE 'social%' AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$r['phone']])['c']>=6)return;
  $a=one('SELECT name FROM users WHERE id=?',[(int)$actor]);if(!$a)return;
  v7_wa($r['phone'],soc_name($a['name']).' '.$words[$kind].' on 99yatra Social. Open the app to see it.','social_'.$kind,$post);
 }catch(Exception $e){}
}

switch($a){
case 'soc_feed':
 $me=me();$uid=$me?(int)$me['id']:0;
 $scope=(isset($_GET['scope'])&&$_GET['scope']==='conn')?'conn':'all';
 if($scope==='conn'&&!$uid)fail('Please log in to see your connections.',401);
 $cn="EXISTS(SELECT 1 FROM connections cx WHERE cx.status='accepted' AND ((cx.a_id=p.user_id AND cx.b_id=$uid) OR (cx.b_id=p.user_id AND cx.a_id=$uid)))";
 if($scope==='conn')$vis="(p.user_id=$uid OR $cn)";
 elseif($uid)$vis="(p.vis='public' OR p.user_id=$uid OR $cn)";
 else $vis="p.vis='public'";
 $w=["p.status='live'","u.status='active'",$vis];$pr=[];
 $bf=(int)(isset($_GET['before'])?$_GET['before']:0);
 if($bf>0){$w[]='p.id<?';$pr[]=$bf;}
 $liked=$uid?"EXISTS(SELECT 1 FROM soc_likes l2 WHERE l2.post_id=p.id AND l2.user_id=$uid)":"0";
 $r=rows("SELECT p.id,p.user_id,p.body,p.vis,p.created_at,u.name,u.role,(SELECT COUNT(*) FROM soc_likes l WHERE l.post_id=p.id) likes,(SELECT COUNT(*) FROM soc_comments c WHERE c.post_id=p.id AND c.status='live') comments,$liked liked FROM soc_posts p JOIN users u ON u.id=p.user_id WHERE ".implode(' AND ',$w)." ORDER BY p.id DESC LIMIT 15",$pr);
 foreach($r as &$x){
  $x['name']=soc_name($x['name']);
  $x['partner']=($x['role']!=='customer')?1:0;
  $x['conn']=$uid?soc_conn($uid,$x['user_id']):'none';
  unset($x['role']);
 }
 unset($x);
 out($r);
case 'soc_post':
 $u=need();soc_not_banned($u);
 $t=sv('body',600);
 if(mb_strlen($t)<3)fail('Write at least 3 characters.');
 $e=clean_text($t);if($e)fail($e);
 $v=((isset($in['vis'])?$in['vis']:'public')==='connections')?'connections':'public';
 if(one("SELECT COUNT(*) c FROM soc_posts WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=10)fail('Daily posting limit reached (10). Try again tomorrow.',429);
 run('INSERT INTO soc_posts(user_id,body,vis) VALUES(?,?,?)',[$u['id'],$t,$v]);
 out(['id'=>$db->lastInsertId()]);
case 'soc_del':
 $u=need();$id=iv('id');
 $p=one('SELECT user_id FROM soc_posts WHERE id=?',[$id]);
 if(!$p)fail('Post not found.',404);
 if((int)$p['user_id']!==(int)$u['id']&&$u['role']!=='admin')fail('Not allowed.',403);
 run('DELETE FROM soc_likes WHERE post_id=?',[$id]);
 run('DELETE FROM soc_comments WHERE post_id=?',[$id]);
 run('DELETE FROM soc_posts WHERE id=?',[$id]);
 ok();
case 'soc_like':
 $u=need();$id=iv('id');
 $p=soc_post_row($id);
 if(!$p||!soc_can_see($p,$u['id']))fail('Post not found.',404);
 if(one('SELECT 1 FROM soc_likes WHERE post_id=? AND user_id=?',[$id,$u['id']])){
  run('DELETE FROM soc_likes WHERE post_id=? AND user_id=?',[$id,$u['id']]);$l=0;
 }else{
  run('INSERT INTO soc_likes(post_id,user_id) VALUES(?,?)',[$id,$u['id']]);$l=1;
 }
 out(['liked'=>$l,'likes'=>(int)one('SELECT COUNT(*) c FROM soc_likes WHERE post_id=?',[$id])['c']]);
case 'soc_comments':
 $me=me();$uid=$me?(int)$me['id']:0;
 $id=(int)(isset($_GET['id'])?$_GET['id']:0);
 $p=soc_post_row($id);
 if(!$p||!soc_can_see($p,$uid))fail('Post not found.',404);
 $r=rows("SELECT c.id,c.user_id,c.body,c.created_at,u.name FROM soc_comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND c.status='live' AND u.status='active' ORDER BY c.id LIMIT 100",[$id]);
 foreach($r as &$x){
  $x['name']=soc_name($x['name']);
  $x['mine']=($uid&&(int)$x['user_id']===$uid)?1:0;
 }
 unset($x);
 out($r);
case 'soc_comment':
 $u=need();soc_not_banned($u);$id=iv('id');
 $p=soc_post_row($id);
 if(!$p||!soc_can_see($p,$u['id']))fail('Post not found.',404);
 $t=sv('body',300);
 if(mb_strlen($t)<2)fail('Write a comment.');
 $e=clean_text($t);if($e)fail($e);
 if(one("SELECT COUNT(*) c FROM soc_comments WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=60)fail('Daily comment limit reached.',429);
 run('INSERT INTO soc_comments(post_id,user_id,body) VALUES(?,?,?)',[$id,$u['id'],$t]);
 ok();
case 'soc_comment_del':
 $u=need();$id=iv('id');
 $c=one('SELECT c.user_id,p.user_id owner FROM soc_comments c JOIN soc_posts p ON p.id=c.post_id WHERE c.id=?',[$id]);
 if(!$c)fail('Comment not found.',404);
 if((int)$c['user_id']!==(int)$u['id']&&(int)$c['owner']!==(int)$u['id']&&$u['role']!=='admin')fail('Not allowed.',403);
 run('DELETE FROM soc_comments WHERE id=?',[$id]);
 ok();
case 'soc_report':
 $u=need();$tt=isset($in['type'])?$in['type']:'';$id=iv('id');$re=isset($in['reason'])?$in['reason']:'';
 if(!in_array($tt,['spost','scomment'],true)||!in_array($re,['spam','abuse','misinformation','privacy','safety','intimate','impersonation','other'],true))fail('Choose a reason.');
 if($tt==='spost'){
  $p=soc_post_row($id);
 }else{
  $c=one('SELECT post_id FROM soc_comments WHERE id=?',[$id]);
  $p=$c?soc_post_row($c['post_id']):null;
 }
 if(!$p||!soc_can_see($p,$u['id']))fail('Not found.',404);
 if(one('SELECT 1 FROM reports WHERE reporter_id=? AND target_type=? AND target_id=?',[$u['id'],$tt,$id]))fail('You have already reported this. Our team will review it.');
 $urg=in_array($re,['intimate','impersonation'],true)?1:0;
 run('INSERT INTO reports(reporter_id,target_type,target_id,reason,note,urgent) VALUES(?,?,?,?,?,?)',[$u['id'],$tt,$id,$re,sv('note',200),$urg]);
 $rid=$db->lastInsertId();
 if($urg){
  if($tt==='spost')run("UPDATE soc_posts SET status='hidden' WHERE id=?",[$id]);
  else run("UPDATE soc_comments SET status='hidden' WHERE id=?",[$id]);
 }
 out(['ref'=>$rid,'urgent'=>$urg]);
case 'soc_conn_list':
 $u=need();$id=(int)$u['id'];
 $r=rows("SELECT c.a_id,c.status,u.id uid,u.name FROM connections c JOIN users u ON u.id=IF(c.a_id=?,c.b_id,c.a_id) WHERE (c.a_id=? OR c.b_id=?) AND u.status='active' ORDER BY c.created_at DESC LIMIT 200",[$id,$id,$id]);
 $o=['connected'=>[],'incoming'=>[],'outgoing'=>[]];
 foreach($r as $x){
  $e=['id'=>(int)$x['uid'],'name'=>soc_name($x['name'])];
  if($x['status']==='accepted')$o['connected'][]=$e;
  elseif((int)$x['a_id']===$id)$o['outgoing'][]=$e;
  else $o['incoming'][]=$e;
 }
 out($o);
case 'soc_conn_request':
 $u=need();soc_not_banned($u);$mid=(int)$u['id'];$to=iv('user_id');
 if($to<1||$to===$mid)fail('Choose someone else.');
 if(!one("SELECT id FROM users WHERE id=? AND status='active'",[$to]))fail('This person is not available.',404);
 $st=soc_conn($mid,$to);
 if($st==='accepted'||$st==='pending_out')out(['state'=>$st]);
 if($st==='pending_in'){
  run("UPDATE connections SET status='accepted' WHERE a_id=? AND b_id=?",[$to,$mid]);
  out(['state'=>'accepted']);
 }
 if(one("SELECT COUNT(*) c FROM connections WHERE a_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$mid])['c']>=20)fail('Too many requests today. Try again tomorrow.',429);
 run("INSERT INTO connections(a_id,b_id,status) VALUES(?,?,'pending')",[$mid,$to]);
 s2_notify($to,$mid,'conn_req');
 out(['state'=>'pending_out']);
case 'soc_conn_respond':
 $u=need();$from=iv('user_id');$acc=!empty($in['accept']);
 if(!one("SELECT 1 FROM connections WHERE a_id=? AND b_id=? AND status='pending'",[$from,$u['id']]))fail('Request not found.',404);
 if($acc){run("UPDATE connections SET status='accepted' WHERE a_id=? AND b_id=?",[$from,$u['id']]);s2_notify($from,$u['id'],'conn_ok');}
 else run('DELETE FROM connections WHERE a_id=? AND b_id=?',[$from,$u['id']]);
 ok();
case 'soc_conn_remove':
 $u=need();$o=iv('user_id');
 run('DELETE FROM connections WHERE (a_id=? AND b_id=?) OR (a_id=? AND b_id=?)',[$u['id'],$o,$o,$u['id']]);
 ok();
}
