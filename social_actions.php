<?php
// Community actions, included by api.php. No community endpoint ever returns a phone number.
function clean_text($t){
 if(preg_match('/(?:\+?91[\s-]?)?[6-9](?:[\s.\-]?\d){9}/',$t))return 'Please do not share phone numbers. This keeps everyone safe from spam and scams.';
 if(preg_match('/[\w.+\-]+@[\w\-]+(\.[\w.\-]+)?/',$t))return 'Please do not share email addresses or UPI IDs.';
 if(preg_match('~(https?://|www\.|\b[a-z0-9\-]+\.(com|in|net|org|co|me|ly|xyz|app|link)\b)~i',$t))return 'Links are not allowed in posts.';
 return '';
}
function prof($uid){return one('SELECT * FROM profiles WHERE user_id=?',[$uid]);}
function banned($uid){$r=one('SELECT post_ban FROM users WHERE id=?',[$uid]);return $r&&(int)$r['post_ban']===1;}
function need_prof($u){$p=prof($u['id']);if(!$p)fail('Create your profile first.',403);if(banned($u['id']))fail('Posting is paused on your account. Please contact support.',403);return $p;}
function myfile($f){return is_string($f)&&preg_match('/^[a-f0-9]{16}\.jpg$/',$f)&&in_array($f,$_SESSION['files']??[],true);}
function rm_img($f){if($f&&preg_match('/^[a-f0-9]{16}\.jpg$/',$f))@unlink(__DIR__.'/uploads/'.$f);}
function drop_post($id){$p=one('SELECT image FROM posts WHERE id=?',[$id]);if(!$p)return;rm_img($p['image']);run('DELETE FROM post_likes WHERE post_id=?',[$id]);run('DELETE FROM comments WHERE post_id=?',[$id]);run('DELETE FROM posts WHERE id=?',[$id]);}
$SOC=['upload','profile_me','profile_get','profile_save','profile_delete','feed','post_create','post_del','post_pin','like','comment_list','comment_add','comment_del','follow','report','msg_list','msg_get','msg_send','msg_unread','msg_block'];
if(in_array($a,$SOC)){$g=me();if(!$g||$g['role']==='customer')fail('The community is only for travel partners: agencies, managers and drivers.',403);}
if(strpos($a,'msg_')===0&&(!defined('MSG_ENABLED')||!MSG_ENABLED))fail('Messaging is switched off on this hosting plan. Use the WhatsApp button on a partner profile instead.',403);
switch($a){
case 'upload':
 $u=need();if(!function_exists('imagecreatetruecolor'))fail('Photo upload is not available on this server yet.',501);
 $f=$_FILES['file']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)fail('Choose a photo.');if($f['size']>4*1024*1024)fail('The photo is too large. Maximum 4 MB.');
 $i=@getimagesize($f['tmp_name']);if(!$i||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]))fail('Only JPG, PNG or WebP photos are allowed.');
 $_SESSION['up']=($_SESSION['up']??0)+1;if($_SESSION['up']>12)fail('Too many uploads. Try again later.',429);
 $src=$i[2]===IMAGETYPE_JPEG?@imagecreatefromjpeg($f['tmp_name']):($i[2]===IMAGETYPE_PNG?@imagecreatefrompng($f['tmp_name']):@imagecreatefromwebp($f['tmp_name']));
 if(!$src)fail('This photo could not be read.');
 if($i[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){$ex=@exif_read_data($f['tmp_name']);$ang=[3=>180,6=>-90,8=>90][$ex['Orientation']??1]??0;if($ang)$src=imagerotate($src,$ang,0);}
 $max=(($_POST['kind']??'')==='avatar')?256:1000;$w=imagesx($src);$h=imagesy($src);$s=min(1,$max/max($w,$h));$nw=max(1,(int)($w*$s));$nh=max(1,(int)($h*$s));
 $d=imagecreatetruecolor($nw,$nh);imagefill($d,0,0,imagecolorallocate($d,255,255,255));imagecopyresampled($d,$src,0,0,0,0,$nw,$nh,$w,$h);
 if(!is_dir(__DIR__.'/uploads'))mkdir(__DIR__.'/uploads',0755);
 $name=bin2hex(random_bytes(8)).'.jpg';imagejpeg($d,__DIR__.'/uploads/'.$name,78);   // re-encoding removes EXIF data such as GPS
 $_SESSION['files'][]=$name;out(['file'=>$name]);
case 'profile_me':
 $u=need();$t=$u['role']==='customer'?rows("SELECT b.id,v.name,b.trip_date FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id WHERE b.customer_id=? AND b.status='completed' AND NOT EXISTS(SELECT 1 FROM posts p WHERE p.booking_id=b.id) ORDER BY b.id DESC LIMIT 20",[$u['id']]):[];
 out(['user'=>pub($u),'profile'=>prof($u['id']),'trips'=>$t,'banned'=>banned($u['id'])?1:0]);
case 'profile_get':
 $me=me();$id=(int)($_GET['id']??0);
 $p=one("SELECT pr.display_name,pr.city,pr.bio,pr.avatar,pr.whatsapp,pr.created_at,u.id,u.role,a.name agency,a.status agency_status FROM profiles pr JOIN users u ON u.id=pr.user_id LEFT JOIN agencies a ON a.id=u.agency_id WHERE pr.user_id=? AND u.status='active' AND u.role<>'customer'",[$id]);
 if(!$p)fail('Profile not found.',404);
 $p['posts']=one("SELECT COUNT(*) c FROM posts WHERE user_id=? AND status='live'",[$id])['c'];
 $p['followers']=one('SELECT COUNT(*) c FROM follows WHERE followee_id=?',[$id])['c'];$p['following']=one('SELECT COUNT(*) c FROM follows WHERE follower_id=?',[$id])['c'];
 $p['is_following']=$me?(one('SELECT 1 FROM follows WHERE follower_id=? AND followee_id=?',[$me['id'],$id])?1:0):0;$p['is_me']=($me&&$me['id']==$id)?1:0;out($p);
case 'profile_save':
 $u=need();$old=prof($u['id']);$dn=sv('display_name',40);$ci=sv('city',40);$bio=sv('bio',200);$wa=preg_replace('/\D/','',sv('whatsapp',20));
 if($wa!==''&&!ph_ok($wa=ph_norm($wa)))fail('Enter a valid 10-digit WhatsApp number, or leave it empty.');
 if($wa!==''&&empty($in['wa_ok']))fail('Tick the box to let other partners see your WhatsApp number, or clear the number.');
 if(mb_strlen($dn)<2)fail('Choose a display name of 2 to 40 characters. A nickname is fine.');
 foreach([$dn,$ci,$bio] as $t){$e=clean_text($t);if($e)fail($e);}
 if(!$old&&(empty($in['consent'])||empty($in['over18'])))fail('Please confirm that you are 18 or older and accept the community guidelines.');
 $av=myfile($in['avatar']??'')?$in['avatar']:($old['avatar']??null);
 if($old){if($av!==$old['avatar'])rm_img($old['avatar']);run('UPDATE profiles SET display_name=?,city=?,bio=?,avatar=?,whatsapp=? WHERE user_id=?',[$dn,$ci?:null,$bio?:null,$av,$wa?:null,$u['id']]);}
 else run('INSERT INTO profiles(user_id,display_name,city,bio,avatar,whatsapp,consent_at) VALUES(?,?,?,?,?,?,NOW())',[$u['id'],$dn,$ci?:null,$bio?:null,$av,$wa?:null]);
 ok();
case 'profile_delete':
 $u=need();$p=prof($u['id']);if($p)rm_img($p['avatar']);
 foreach(rows('SELECT id FROM posts WHERE user_id=?',[$u['id']]) as $r)drop_post($r['id']);
 run('DELETE FROM comments WHERE user_id=?',[$u['id']]);run('DELETE FROM post_likes WHERE user_id=?',[$u['id']]);run('DELETE FROM follows WHERE follower_id=? OR followee_id=?',[$u['id'],$u['id']]);run('DELETE FROM profiles WHERE user_id=?',[$u['id']]);ok();
case 'feed':
 $me=me();$uid=$me?(int)$me['id']:0;$w=["p.status='live'","u.status='active'","u.role<>'customer'"];$p=[];
 $k=$_GET['kind']??'';if(in_array($k,['story','tip','question','update','announcement','exchange'])){$w[]='p.kind=?';$p[]=$k;}
 $bf=(int)($_GET['before']??0);if($bf){$w[]='p.id<?';$p[]=$bf;$w[]='p.pinned=0';}
 $us=(int)($_GET['user']??0);if($us){$w[]='p.user_id=?';$p[]=$us;}
 if(!empty($_GET['following'])&&$uid){$w[]='p.user_id IN(SELECT followee_id FROM follows WHERE follower_id=?)';$p[]=$uid;}
 out(rows("SELECT p.id,p.user_id,p.kind,p.body,p.image,p.pinned,p.booking_id,p.created_at,pr.display_name name,pr.avatar,u.role,a.name agency,a.status agency_status,(SELECT COUNT(*) FROM post_likes l WHERE l.post_id=p.id) likes,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id AND c.status='live') comments,".($uid?"EXISTS(SELECT 1 FROM post_likes l WHERE l.post_id=p.id AND l.user_id=$uid)":"0")." liked FROM posts p JOIN users u ON u.id=p.user_id JOIN profiles pr ON pr.user_id=p.user_id LEFT JOIN agencies a ON a.id=u.agency_id WHERE ".implode(' AND ',$w)." ORDER BY p.pinned DESC,p.id DESC LIMIT 15",$p));
case 'post_create':
 $u=need();need_prof($u);$k=$in['kind']??'';
 $allow=['driver'=>['tip','question','update'],'owner'=>['update','tip','question','exchange'],'manager'=>['update','tip','question','exchange'],'admin'=>['announcement','update','tip']];
 if(!in_array($k,$allow[$u['role']]??[]))fail('You cannot post this type.',403);
 $t=sv('body',600);if(mb_strlen($t)<3)fail('Write at least 3 characters.');$e=clean_text($t);if($e)fail($e);
 if(one("SELECT COUNT(*) c FROM posts WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=10)fail('Daily posting limit reached (10). Try again tomorrow.',429);
 $img=$in['image']??'';
 if($img!==''){if(!myfile($img))fail('Please attach the photo again.');if(one("SELECT COUNT(*) c FROM posts WHERE user_id=? AND image IS NOT NULL AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=5)fail('Photo limit reached for today (5).',429);}
 $bk=null;
 if($k==='story'){$b=mybook(iv('booking_id'),$u);if(!$b||$b['status']!=='completed')fail('A trip story needs a completed trip. Choose one from the list.');if(one('SELECT 1 FROM posts WHERE booking_id=?',[$b['id']]))fail('You already shared a story for this trip.');$bk=$b['id'];}
 run('INSERT INTO posts(user_id,kind,body,image,booking_id,pinned) VALUES(?,?,?,?,?,?)',[$u['id'],$k,$t,$img?:null,$bk,$k==='announcement'?1:0]);out(['id'=>$db->lastInsertId()]);
case 'post_del':
 $u=need();$p=one('SELECT user_id FROM posts WHERE id=?',[iv('id')]);if(!$p)fail('Post not found.',404);if($p['user_id']!=$u['id']&&$u['role']!=='admin')fail('Not allowed.',403);drop_post(iv('id'));ok();
case 'post_pin':
 need(['admin']);run('UPDATE posts SET pinned=? WHERE id=?',[iv('pinned')?1:0,iv('id')]);ok();
case 'like':
 $u=need();need_prof($u);$id=iv('id');if(!one("SELECT 1 FROM posts WHERE id=? AND status='live'",[$id]))fail('Post not found.',404);
 if(one('SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?',[$id,$u['id']])){run('DELETE FROM post_likes WHERE post_id=? AND user_id=?',[$id,$u['id']]);$l=0;}else{run('INSERT INTO post_likes(post_id,user_id) VALUES(?,?)',[$id,$u['id']]);$l=1;}
 out(['liked'=>$l,'likes'=>(int)one('SELECT COUNT(*) c FROM post_likes WHERE post_id=?',[$id])['c']]);
case 'comment_list':
 out(rows("SELECT c.id,c.user_id,c.body,c.created_at,pr.display_name name,u.role FROM comments c JOIN profiles pr ON pr.user_id=c.user_id JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND c.status='live' AND u.status='active' AND u.role<>'customer' ORDER BY c.id LIMIT 50",[(int)($_GET['post']??0)]));
case 'comment_add':
 $u=need();need_prof($u);$id=iv('id');if(!one("SELECT 1 FROM posts WHERE id=? AND status='live'",[$id]))fail('Post not found.',404);
 $t=sv('body',300);if(mb_strlen($t)<2)fail('Write a comment.');$e=clean_text($t);if($e)fail($e);
 if(one("SELECT COUNT(*) c FROM comments WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=60)fail('Daily comment limit reached.',429);
 run('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)',[$id,$u['id'],$t]);ok();
case 'comment_del':
 $u=need();$c=one('SELECT c.user_id,p.user_id owner FROM comments c JOIN posts p ON p.id=c.post_id WHERE c.id=?',[iv('id')]);if(!$c)fail('Comment not found.',404);
 if($c['user_id']!=$u['id']&&$c['owner']!=$u['id']&&$u['role']!=='admin')fail('Not allowed.',403);run('DELETE FROM comments WHERE id=?',[iv('id')]);ok();
case 'follow':
 $u=need();need_prof($u);$id=iv('id');if($id===(int)$u['id']||!prof($id))fail('You cannot follow this profile.');
 if(one('SELECT 1 FROM follows WHERE follower_id=? AND followee_id=?',[$u['id'],$id])){run('DELETE FROM follows WHERE follower_id=? AND followee_id=?',[$u['id'],$id]);$f=0;}else{run('INSERT INTO follows(follower_id,followee_id) VALUES(?,?)',[$u['id'],$id]);$f=1;}
 out(['following'=>$f]);
case 'report':
 $u=need();$tt=$in['type']??'';$id=iv('id');$re=$in['reason']??'';
 if(!in_array($tt,['post','comment','profile','message'])||!in_array($re,['spam','abuse','misinformation','privacy','safety','intimate','impersonation','other']))fail('Choose a reason.');
 $f=$tt==='post'?one('SELECT 1 FROM posts WHERE id=?',[$id]):($tt==='comment'?one('SELECT 1 FROM comments WHERE id=?',[$id]):($tt==='message'?one('SELECT 1 FROM messages WHERE id=? AND to_id=?',[$id,$u['id']]):one('SELECT 1 FROM profiles WHERE user_id=?',[$id])));if(!$f)fail('Not found.',404);
 if(one('SELECT 1 FROM reports WHERE reporter_id=? AND target_type=? AND target_id=?',[$u['id'],$tt,$id]))fail('You have already reported this. Our team will review it.');
 $urg=in_array($re,['intimate','impersonation'])?1:0;
 run('INSERT INTO reports(reporter_id,target_type,target_id,reason,note,urgent) VALUES(?,?,?,?,?,?)',[$u['id'],$tt,$id,$re,sv('note',200),$urg]);$rid=$db->lastInsertId();
 if($urg){if($tt==='post')run("UPDATE posts SET status='hidden' WHERE id=?",[$id]);if($tt==='comment')run("UPDATE comments SET status='hidden' WHERE id=?",[$id]);if($tt==='message')run("UPDATE messages SET status='hidden' WHERE id=?",[$id]);}
 out(['ref'=>$rid,'urgent'=>$urg]);
case 'mod_list':
 need(['admin']);$r=rows("SELECT r.id,r.target_type,r.target_id,r.reason,r.note,r.urgent,r.created_at,TIMESTAMPDIFF(HOUR,r.created_at,NOW()) hrs FROM reports r WHERE r.status='open' ORDER BY r.urgent DESC,r.id LIMIT 100");
 foreach($r as &$x){$q=$x['target_type']==='post'?one('SELECT body t FROM posts WHERE id=?',[$x['target_id']]):($x['target_type']==='comment'?one('SELECT body t FROM comments WHERE id=?',[$x['target_id']]):($x['target_type']==='message'?one('SELECT body t FROM messages WHERE id=?',[$x['target_id']]):one('SELECT CONCAT(display_name," - ",COALESCE(bio,"")) t FROM profiles WHERE user_id=?',[$x['target_id']])));$x['preview']=$q?$q['t']:'(already removed)';if($x['target_type']==='spost'){$q=one('SELECT body t FROM soc_posts WHERE id=?',[$x['target_id']]);$x['preview']=$q?$q['t']:'(already removed)';}if($x['target_type']==='scomment'){$q=one('SELECT body t FROM soc_comments WHERE id=?',[$x['target_id']]);$x['preview']=$q?$q['t']:'(already removed)';}}
 unset($x);out($r);
case 'mod_act':
 need(['admin']);$r=one('SELECT * FROM reports WHERE id=?',[iv('id')]);if(!$r||$r['status']!=='open')fail('Report not found.',404);$ac=$in['action']??'';$tt=$r['target_type'];$tid=(int)$r['target_id'];$au=null;
 if($tt==='post'){$q=one('SELECT user_id FROM posts WHERE id=?',[$tid]);$au=$q?$q['user_id']:null;}elseif($tt==='comment'){$q=one('SELECT user_id FROM comments WHERE id=?',[$tid]);$au=$q?$q['user_id']:null;}elseif($tt==='message'){$q=one('SELECT from_id user_id FROM messages WHERE id=?',[$tid]);$au=$q?$q['user_id']:null;}elseif($tt==='spost'){$q=one('SELECT user_id FROM soc_posts WHERE id=?',[$tid]);$au=$q?$q['user_id']:null;}elseif($tt==='scomment'){$q=one('SELECT user_id FROM soc_comments WHERE id=?',[$tid]);$au=$q?$q['user_id']:null;}else $au=$tid;
 if($ac==='hide'||$ac==='ban'){
  if($tt==='post')run("UPDATE posts SET status='hidden' WHERE id=?",[$tid]);if($tt==='comment')run("UPDATE comments SET status='hidden' WHERE id=?",[$tid]);if($tt==='message')run("UPDATE messages SET status='hidden' WHERE id=?",[$tid]);if($tt==='spost')run("UPDATE soc_posts SET status='hidden' WHERE id=?",[$tid]);if($tt==='scomment')run("UPDATE soc_comments SET status='hidden' WHERE id=?",[$tid]);
  if($ac==='ban'&&$au)run("UPDATE users SET post_ban=1 WHERE id=? AND role<>'admin'",[$au]);$st='actioned';
 }elseif($ac==='dismiss'){
  if($tt==='post')run("UPDATE posts SET status='live' WHERE id=?",[$tid]);if($tt==='comment')run("UPDATE comments SET status='live' WHERE id=?",[$tid]);if($tt==='message')run("UPDATE messages SET status='live' WHERE id=?",[$tid]);if($tt==='spost')run("UPDATE soc_posts SET status='live' WHERE id=?",[$tid]);if($tt==='scomment')run("UPDATE soc_comments SET status='live' WHERE id=?",[$tid]);$st='dismissed';
 }else fail('Bad action.');
 run("UPDATE reports SET status=?,resolved_at=NOW() WHERE target_type=? AND target_id=? AND status='open'",[$st,$tt,$tid]);ok();
case 'mod_banned':
 need(['admin']);out(rows('SELECT id,name,role FROM users WHERE post_ban=1 ORDER BY id DESC LIMIT 100'));
case 'mod_unban':
 need(['admin']);run('UPDATE users SET post_ban=0 WHERE id=?',[iv('user_id')]);ok();
case 'msg_unread':
 $u=need();out(['n'=>(int)one("SELECT COUNT(*) c FROM messages WHERE to_id=? AND read_at IS NULL AND status='live'",[$u['id']])['c']]);
case 'msg_list':
 $u=need();$i=(int)$u['id'];
 out(rows("SELECT x.other id,pr.display_name name,pr.avatar,uu.role,IF(m.status='live',m.body,'[message removed]') last,m.created_at last_at,(SELECT COUNT(*) FROM messages q WHERE q.from_id=x.other AND q.to_id=$i AND q.read_at IS NULL AND q.status='live') unread FROM (SELECT IF(from_id=$i,to_id,from_id) other,MAX(id) mid FROM messages WHERE from_id=$i OR to_id=$i GROUP BY other) x JOIN messages m ON m.id=x.mid JOIN profiles pr ON pr.user_id=x.other JOIN users uu ON uu.id=x.other WHERE uu.role<>'customer' ORDER BY x.mid DESC LIMIT 50"));
case 'msg_get':
 $u=need();$o=(int)($_GET['with']??0);$af=(int)($_GET['after']??0);$i=(int)$u['id'];
 if(!one("SELECT 1 FROM profiles pr JOIN users x ON x.id=pr.user_id WHERE pr.user_id=? AND x.role<>'customer'",[$o]))fail('Not found.',404);
 $m=rows("SELECT id,from_id,IF(status='live',body,'[message removed]') body,created_at FROM messages WHERE ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?)) AND id>? ORDER BY id LIMIT 100",[$i,$o,$o,$i,$af]);
 run('UPDATE messages SET read_at=NOW() WHERE from_id=? AND to_id=? AND read_at IS NULL',[$o,$i]);
 out(['msgs'=>$m,'blocked'=>one('SELECT 1 FROM blocks WHERE user_id=? AND blocked_id=?',[$i,$o])?1:0]);
case 'msg_send':
 $u=need();need_prof($u);$o=iv('to');$t=sv('body',500);if(mb_strlen($t)<1)fail('Write a message.');
 if($o===(int)$u['id']||!one("SELECT 1 FROM profiles pr JOIN users x ON x.id=pr.user_id WHERE pr.user_id=? AND x.status='active' AND x.role<>'customer'",[$o]))fail('You cannot message this person.');
 if(one('SELECT 1 FROM blocks WHERE (user_id=? AND blocked_id=?) OR (user_id=? AND blocked_id=?)',[$o,$u['id'],$u['id'],$o]))fail('You cannot message this person.');
 if(one("SELECT COUNT(*) c FROM messages WHERE from_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)",[$u['id']])['c']>=300)fail('Daily message limit reached.',429);
 if(!one('SELECT 1 FROM messages WHERE from_id=? AND to_id=?',[$o,$u['id']])&&one('SELECT COUNT(*) c FROM messages WHERE from_id=? AND to_id=?',[$u['id'],$o])['c']>=3)fail('Please wait for a reply before sending more messages.',429);
 run('INSERT INTO messages(from_id,to_id,body) VALUES(?,?,?)',[$u['id'],$o,$t]);out(['id'=>$db->lastInsertId()]);
case 'msg_block':
 $u=need();$id=iv('id');if(iv('block')){if($id!==(int)$u['id'])run('INSERT IGNORE INTO blocks(user_id,blocked_id) VALUES(?,?)',[$u['id'],$id]);}else run('DELETE FROM blocks WHERE user_id=? AND blocked_id=?',[$u['id'],$id]);ok();
}
