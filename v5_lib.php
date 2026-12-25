<?php
// v5 helpers, loaded by api.php before routing: settings, database rate limits, WhatsApp OTP.
function setting_get($k,$d=''){global $db;try{$s=$db->prepare('SELECT v FROM settings WHERE k=?');$s->execute([$k]);$r=$s->fetchColumn();return $r===false?$d:$r;}catch(Exception $e){return $d;}}
function setting_set($k,$v){global $db;$db->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([$k,(string)$v]);}
function client_ip(){return substr((string)($_SERVER['REMOTE_ADDR']??'0'),0,45);}
function rate_block($k,$max,$mins){global $db;try{$s=$db->prepare('SELECT COUNT(*) FROM rate_hits WHERE k=? AND hit_at>DATE_SUB(NOW(),INTERVAL '.(int)$mins.' MINUTE)');$s->execute([substr($k,0,80)]);return (int)$s->fetchColumn()>=$max;}catch(Exception $e){return false;}}
function rate_hit($k){global $db;try{$db->prepare('INSERT INTO rate_hits(k) VALUES(?)')->execute([substr($k,0,80)]);if(random_int(1,50)===1)$db->exec('DELETE FROM rate_hits WHERE hit_at<DATE_SUB(NOW(),INTERVAL 2 DAY)');}catch(Exception $e){}}
function otp_on(){return setting_get('otp_enabled','0')==='1';}
function otp_test(){return setting_get('otp_test','0')==='1';}
function wa_configured(){foreach(['WA_TOKEN','WA_PHONE_ID','WA_TEMPLATE'] as $c)if(!defined($c)||constant($c)==='')return false;return true;}
// Sends the approved authentication template through the WhatsApp Cloud API. Returns [true,''] or [false,'reason for the admin log'].
function wa_send_otp($phone,$code){
 if(!wa_configured())return [false,'WA_TOKEN, WA_PHONE_ID or WA_TEMPLATE is missing in config.php'];
 $base=defined('WA_API_BASE')?WA_API_BASE:'https://graph.facebook.com/v20.0';
 $comp=[['type'=>'body','parameters'=>[['type'=>'text','text'=>$code]]]];
 if(!defined('WA_OTP_BUTTON')||WA_OTP_BUTTON)$comp[]=['type'=>'button','sub_type'=>'url','index'=>'0','parameters'=>[['type'=>'text','text'=>$code]]];
 $body=json_encode(['messaging_product'=>'whatsapp','to'=>'91'.$phone,'type'=>'template','template'=>['name'=>WA_TEMPLATE,'language'=>['code'=>defined('WA_LANG')?WA_LANG:'en'],'components'=>$comp]]);
 $url=$base.'/'.WA_PHONE_ID.'/messages';$hdr=['Content-Type: application/json','Authorization: Bearer '.WA_TOKEN];$code_=0;$err='';
 if(function_exists('curl_init')){
  $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_HTTPHEADER=>$hdr]);
  $r=curl_exec($ch);$code_=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
 }elseif(ini_get('allow_url_fopen')){
  $r=@file_get_contents($url,false,stream_context_create(['http'=>['method'=>'POST','header'=>implode("\r\n",$hdr),'content'=>$body,'timeout'=>12,'ignore_errors'=>true]]));
  if(isset($http_response_header[0])&&preg_match('/\s(\d{3})\s/',$http_response_header[0],$mm))$code_=(int)$mm[1];$err='request failed';
 }else return [false,'This host allows neither PHP curl nor allow_url_fopen, so it cannot call WhatsApp. Ask the host to enable one.'];
 if($r===false||$r==='')return [false,'Network error: '.mb_substr($err,0,120).'. Many free hosts block outgoing connections.'];
 $j=json_decode($r,true);
 if($code_>=200&&$code_<300&&!empty($j['messages']))return [true,''];
 return [false,'Meta said ('.$code_.'): '.mb_substr((string)($j['error']['message']??$r),0,150)];}
function otp_log($phone,$purpose,$code,$note){global $db;try{$db->prepare('INSERT INTO otp_log(phone,purpose,code,note) VALUES(?,?,?,?)')->execute([$phone,$purpose,$code,$note]);$db->exec('DELETE FROM otp_log WHERE created_at<DATE_SUB(NOW(),INTERVAL 1 DAY)');}catch(Exception $e){}}
function otp_issue($phone,$purpose){
 global $db;
 if(rate_block('otp:'.$phone,3,60)||rate_block('otpip:'.client_ip(),10,60))fail('Too many codes requested. Please try again in an hour.',429);
 $s=$db->prepare('SELECT 1 FROM otp_codes WHERE phone=? AND created_at>DATE_SUB(NOW(),INTERVAL 30 SECOND)');$s->execute([$phone]);if($s->fetch())fail('Please wait 30 seconds before asking for another code.',429);
 $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);$salt=bin2hex(random_bytes(8));
 if(!otp_test()&&!wa_configured())fail('WhatsApp codes are not set up yet. Please contact support.',503);
 if(otp_test()){otp_log($phone,$purpose,$code,'test mode, not sent');}
 else{[$ok,$why]=wa_send_otp($phone,$code);if(!$ok){otp_log($phone,$purpose,null,$why);rate_hit('otp:'.$phone);fail('We could not send the code on WhatsApp. Please try again in a minute.',502);}}
 $db->prepare('UPDATE otp_codes SET used=1 WHERE phone=? AND purpose=? AND used=0')->execute([$phone,$purpose]);
 $db->prepare('INSERT INTO otp_codes(phone,purpose,salt,code_hash,expires_at) VALUES(?,?,?,?,DATE_ADD(NOW(),INTERVAL 5 MINUTE))')->execute([$phone,$purpose,$salt,hash('sha256',$salt.$code)]);
 rate_hit('otp:'.$phone);rate_hit('otpip:'.client_ip());}
function otp_consume($phone,$purpose,$code){
 global $db;$code=trim($code);if(!preg_match('/^\d{6}$/',$code))fail('Enter the 6-digit code sent on WhatsApp.');
 $s=$db->prepare('SELECT id,salt,code_hash,attempts FROM otp_codes WHERE phone=? AND purpose=? AND used=0 AND expires_at>NOW() ORDER BY id DESC LIMIT 1');$s->execute([$phone,$purpose]);$r=$s->fetch();
 if(!$r)fail('This code has expired. Please ask for a new one.');
 if((int)$r['attempts']>=5)fail('Too many wrong codes. Please ask for a new one.',429);
 $db->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$r['id']]);
 if(!hash_equals($r['code_hash'],hash('sha256',$r['salt'].$code)))fail('Wrong code. Please check and try again.');
 $db->prepare('UPDATE otp_codes SET used=1 WHERE id=?')->execute([$r['id']]);}

// Reminders that need the newer database columns. If setup.php has not been run yet they return nothing instead of stopping the whole overview.
function svc_due($ag){try{return rows("SELECT id,name,odo_km,next_service_km,next_service_date FROM vehicles WHERE agency_id=? AND ((next_service_date IS NOT NULL AND next_service_date<=DATE_ADD(CURDATE(),INTERVAL 15 DAY)) OR (next_service_km IS NOT NULL AND odo_km IS NOT NULL AND odo_km>=next_service_km-500)) ORDER BY id LIMIT 10",[$ag]);}catch(Exception $e){return [];}}
function backup_age($u,$ag){if(($u['role']??'')!=='owner')return null;try{return one("SELECT IF(last_backup IS NULL,NULL,DATEDIFF(NOW(),last_backup)) d FROM agencies WHERE id=?",[$ag]);}catch(Exception $e){return null;}}

// A booking made from an agency's own link (?a=link-name) is marked, so the agency can see how many customers came through its link.
// The mark is set only if the link name really belongs to the vehicle's agency. It never stops a booking if the column is missing.
function via_mark($bid,$agId,$in){
 try{
  $s=strtolower(preg_replace('/[^a-z0-9\-]/','',(string)(isset($in['via'])?$in['via']:'')));
  if($s==='')return;
  if(one('SELECT 1 FROM agencies WHERE id=? AND slug=?',[(int)$agId,$s]))run('UPDATE bookings SET ref_link=1 WHERE id=?',[(int)$bid]);
 }catch(Exception $e){}
}
