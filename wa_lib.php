<?php
// WhatsApp helpers shared by every action file. Loaded with require_once so it works whichever file handles the request.
// Needs WA_TOKEN, WA_PHONE_ID and WA_TPL_UPDATE in config.php. If any is missing, nothing is sent and nothing breaks.
// Do not put the key anywhere except config.php.
// One approved template with a single variable {{1}} carries every message.
function v7_wa($phone,$text,$event,$bid=null){
 $phone=preg_replace('/\D/','',(string)$phone);if(!preg_match('/^[6-9]\d{9}$/',$phone))return false;
 $okc=defined('WA_TOKEN')&&WA_TOKEN!==''&&defined('WA_PHONE_ID')&&WA_PHONE_ID!==''&&defined('WA_TPL_UPDATE')&&WA_TPL_UPDATE!=='';
 $ok=0;$info='not configured';
 if($okc&&function_exists('curl_init')){
  $base=defined('WA_API_BASE')?WA_API_BASE:'https://graph.facebook.com/v20.0';
  $body=json_encode(['messaging_product'=>'whatsapp','to'=>'91'.$phone,'type'=>'template','template'=>['name'=>WA_TPL_UPDATE,'language'=>['code'=>defined('WA_LANG')?WA_LANG:'en'],'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>mb_substr(preg_replace('/\s+/',' ',$text),0,900)]]]]]]);
  $ch=curl_init($base.'/'.WA_PHONE_ID.'/messages');curl_setopt_array($ch,[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>6,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.WA_TOKEN]]);
  $r=curl_exec($ch);$c=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
  $ok=($c>=200&&$c<300)?1:0;$info='http '.$c.($ok?'':' '.mb_substr((string)$r,0,100));
 }
 try{run('INSERT INTO notify_log(phone,event,booking_id,ok,info) VALUES(?,?,?,?,?)',[$phone,$event,$bid,$ok,$info]);}catch(Exception $e){}
 return (bool)$ok;
}
function v7_owner_phones($ag){$r=rows("SELECT phone FROM users WHERE agency_id=? AND role IN('owner','manager') AND phone IS NOT NULL LIMIT 4",[(int)$ag]);return array_column($r,'phone');}

