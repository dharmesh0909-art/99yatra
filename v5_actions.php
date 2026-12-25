<?php
// v5 actions, included by api.php: WhatsApp OTP (admin switch), password reset, driver review, bug reports.
switch($a){
case 'otp_send':
 $p=trim((string)($in['phone']??''));$pu=(string)($in['purpose']??'');
 if(!in_array($pu,['register','partner','reset']))fail('Bad request.');
 if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');
 if(!otp_on())out(['required'=>false]);
 $x=one('SELECT id,role,password_hash FROM users WHERE phone=?',[$p]);
 if($pu==='reset'){if(!$x||$x['role']==='admin'||$x['password_hash']==='!')out(['ok'=>1,'required'=>true]);}   // same answer whether or not the number exists
 elseif($x&&!($x['password_hash']==='!'&&$x['role']==='customer'&&$pu==='register'))fail('This number is already registered. Please log in.',409);
 otp_issue($p,$pu);out(['ok'=>1,'required'=>true]);
case 'password_reset':
 if(!otp_on())fail('Password reset by WhatsApp is switched off. Please contact support.',403);
 $p=trim((string)($in['phone']??''));$pw=(string)($in['password']??'');
 if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');if(strlen($pw)<6)fail('Password must be at least 6 characters.');
 $x=one('SELECT id,role FROM users WHERE phone=?',[$p]);if(!$x||$x['role']==='admin')fail('This code has expired. Please ask for a new one.');
 otp_consume($p,'reset',(string)($in['otp']??''));
 run('UPDATE users SET password_hash=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$x['id']]);ok();
case 'otp_status':
 need(['admin']);out(['enabled'=>otp_on(),'test'=>otp_test(),'configured'=>wa_configured(),'log'=>rows('SELECT phone,purpose,code,note,created_at FROM otp_log ORDER BY id DESC LIMIT 20')]);
case 'otp_set':
 need(['admin']);$en=!empty($in['enabled']);$te=!empty($in['test']);
 if($en&&!$te&&!wa_configured())fail('Add WA_TOKEN, WA_PHONE_ID and WA_TEMPLATE to config.php first, or switch on test mode.');
 setting_set('otp_enabled',$en?'1':'0');setting_set('otp_test',$te?'1':'0');ok();
case 'otp_test_send':
 need(['admin']);$p=trim((string)($in['phone']??''));if(!ph_ok($p))fail('Enter a valid mobile number (with country code if outside India).');
 [$okk,$why]=wa_send_otp($p,str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT));otp_log($p,'admintest',null,$okk?'test message sent':$why);out(['sent'=>$okk,'error'=>$why]);
case 'drv_review_list':
 need(['admin']);$l=rows("SELECT u.id,u.name,u.phone,u.status user_status,a.name agency,COALESCE(k.status,'pending') status,k.note,k.reviewed_at FROM users u JOIN agencies a ON a.id=u.agency_id LEFT JOIN driver_checks k ON k.driver_id=u.id WHERE u.role='driver' ORDER BY (COALESCE(k.status,'pending')='pending') DESC,u.id DESC LIMIT 200");
 foreach($l as &$d)$d['docs']=rows("SELECT id,kind,expires_on,DATEDIFF(expires_on,CURDATE()) days FROM docs WHERE owner_type='driver' AND owner_id=? ORDER BY kind,id DESC",[$d['id']]);unset($d);out($l);
case 'drv_review_set':
 $u=need(['admin']);$id=iv('driver_id');$s=(string)($in['status']??'');$nt=sv('note',200);
 if(!in_array($s,['approved','rejected','pending']))fail('Bad status.');if(!one("SELECT 1 FROM users WHERE id=? AND role='driver'",[$id]))fail('Driver not found.',404);
 if($s==='approved'){foreach(['Police verification','Driving licence'] as $k)if(!one("SELECT 1 FROM docs WHERE owner_type='driver' AND owner_id=? AND kind=? AND (expires_on IS NULL OR expires_on>=CURDATE())",[$id,$k]))fail('This driver needs a current "'.$k.'" document before approval.');}
 if($s==='rejected'&&mb_strlen($nt)<3)fail('Write the reason for rejecting.');
 run('INSERT INTO driver_checks(driver_id,status,note,reviewed_by,reviewed_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE status=VALUES(status),note=VALUES(note),reviewed_by=VALUES(reviewed_by),reviewed_at=NOW()',[$id,$s,$nt?:null,$u['id']]);ok();
case 'bug_report':
 if(rate_block('bug:'.client_ip(),5,60))fail('Too many reports. Please try again later.',429);
 $m=mb_substr(trim((string)($in['msg']??'')),0,500);if(mb_strlen($m)<5)fail('Please describe the problem.');$me=me();
 run('INSERT INTO bug_reports(user_id,page,msg) VALUES(?,?,?)',[$me?$me['id']:null,mb_substr((string)($in['page']??''),0,120),$m]);rate_hit('bug:'.client_ip());ok();
case 'bug_list':
 need(['admin']);out(rows("SELECT b.id,b.page,b.msg,b.status,b.created_at,u.name who,u.role FROM bug_reports b LEFT JOIN users u ON u.id=b.user_id ORDER BY (b.status='open') DESC,b.id DESC LIMIT 100"));
case 'bug_done':
 need(['admin']);run("UPDATE bug_reports SET status='done' WHERE id=?",[iv('id')]);ok();
}
