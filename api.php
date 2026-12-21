<?php
require __DIR__.'/lib.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if(!is_authed()){http_response_code(401);echo '{"error":"auth"}';exit;}
if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['prayer'])){
  $st=settings_load();$tzo=new DateTimeZone($st['tz']?:'Asia/Karachi');$today=(new DateTime('now',$tzo))->format('Y-m-d');
  $r=prayer_day($today,$st);
  if(!$r){http_response_code(502);echo json_encode(['error'=>'lookup']);exit;}
  echo json_encode(['date'=>$today,'timings'=>$r['all'],'tz'=>$r['tz']?:$st['tz'],'city'=>$st['city'],'country'=>$st['country']]);exit;
}
if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['settings'])){$st=settings_load();$st['smtp_pass_set']=$st['smtp_pass']!=='';unset($st['smtp_pass']);echo json_encode($st);exit;}
if($_SERVER['REQUEST_METHOD']==='GET'){$d=load_data($rev);echo json_encode(['rev'=>$rev,'data'=>$d]);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF']??'')){http_response_code(403);echo '{"error":"csrf"}';exit;}
$in=json_decode(file_get_contents('php://input'),true);
if(is_array($in)&&($in['action']??'')==='password'){
  usleep(600000);
  $cur=(string)($in['current']??'');$new=(string)($in['new']??'');
  if(!password_verify($cur,current_hash())){http_response_code(403);echo '{"error":"wrong"}';exit;}
  if(strlen($new)<8){http_response_code(400);echo '{"error":"short"}';exit;}
  $a=auth_load();$a['hash']=password_hash($new,PASSWORD_DEFAULT);$a['tokens']=[];auth_save($a);
  remember_issue(); // keep this device logged in
  echo '{"ok":true}';exit;
}
if(is_array($in)&&in_array($in['action']??'',['settings_save','test_mail'],true)){
  $st=settings_load();
  if($in['action']==='settings_save'){
    $em=trim((string)($in['email']??''));
    if($em!==''&&!filter_var($em,FILTER_VALIDATE_EMAIL)){http_response_code(400);echo '{"error":"email"}';exit;}
    $tzs=trim((string)($in['tz']??'Asia/Karachi'));
    if(!in_array($tzs,timezone_identifiers_list(),true)){http_response_code(400);echo '{"error":"tz"}';exit;}
    $st['email']=$em;$st['city']=substr(trim((string)($in['city']??'Karachi')),0,60);$st['country']=substr(trim((string)($in['country']??'Pakistan')),0,60);
    $st['tz']=$tzs;$st['fajr']=!empty($in['fajr']);$st['isha']=!empty($in['isha']);
    $mt=(int)($in['method']??1);$st['method']=in_array($mt,[0,1,2,3,4,5,15],true)?$mt:1;
    // if the place changed, take the time zone from the prayer-time service
    $placeChanged=!empty($in['placeChanged']);
    if($placeChanged){$tzo=new DateTimeZone($st['tz']?:'Asia/Karachi');$r=prayer_day((new DateTime('now',$tzo))->format('Y-m-d'),$st);
      if(!$r){http_response_code(422);echo '{"error":"place"}';exit;}
      if(!empty($r['tz'])&&in_array($r['tz'],timezone_identifiers_list(),true))$st['tz']=$r['tz'];}
    $h=preg_replace('/^www\./','',preg_replace('/:\d+$/','',$_SERVER['HTTP_HOST']??''));
    if($h&&preg_match('/^[a-z0-9.-]+$/i',$h)){$st['from']='noreply@'.$h;$st['url']=(cookie_secure()?'https':'http').'://'.($_SERVER['HTTP_HOST']??'').rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/';}
    // SMTP
    if(isset($in['smtp_host'])){
      $sh=trim((string)$in['smtp_host']);if($sh!==''&&!preg_match('/^[a-z0-9.-]+$/i',$sh)){http_response_code(400);echo '{"error":"smtphost"}';exit;}
      $sp=(int)($in['smtp_port']??465);if($sp<1||$sp>65535){http_response_code(400);echo '{"error":"smtpport"}';exit;}
      $ss=(string)($in['smtp_secure']??'ssl');if(!in_array($ss,['ssl','tls','none'],true))$ss='ssl';
      $su=trim((string)($in['smtp_user']??''));$sf=trim((string)($in['smtp_from']??''));
      if($sf!==''&&!filter_var($sf,FILTER_VALIDATE_EMAIL)){http_response_code(400);echo '{"error":"smtpfrom"}';exit;}
      $st['smtp_host']=$sh;$st['smtp_port']=$sp;$st['smtp_secure']=$ss;$st['smtp_user']=$su;$st['smtp_from']=$sf;
      if(isset($in['smtp_pass'])&&$in['smtp_pass']!=='')$st['smtp_pass']=(string)$in['smtp_pass'];
      if(!empty($in['smtp_clear']))$st['smtp_pass']='';
    }
    settings_save($st);
    echo json_encode(['ok'=>true]);exit;
  }
  if(!filter_var($st['email'],FILTER_VALIDATE_EMAIL)){http_response_code(400);echo '{"error":"noemail"}';exit;}
  load_data($rv);$d=load_data($rv);
  $tzo=new DateTimeZone($st['tz']?:'Asia/Karachi');$today=(new DateTime('now',$tzo))->format('Y-m-d');
  [$subj,$html,$text]=build_digest($d,$today,'fajr',$st['url']);
  [$ok,$err]=send_mail_html($st['email'],$st,'[Test] '.$subj,$html,$text);
  echo json_encode(['ok'=>$ok,'error_text'=>$err,'via'=>smtp_configured($st)?'smtp':'mail']);exit;
}
if(!is_array($in)||!isset($in['data']['items'])||!is_array($in['data']['items'])){http_response_code(400);echo '{"error":"bad"}';exit;}
$dir=dirname(DATA_FILE);if(!is_dir($dir))mkdir($dir,0750,true);
$fp=fopen(DATA_FILE.'.lock','c');flock($fp,LOCK_EX);
load_data($cur);
if((int)($in['rev']??-1)!==$cur){flock($fp,LOCK_UN);http_response_code(409);echo json_encode(['error'=>'conflict','rev'=>$cur]);exit;}
$new=$cur+1;
// keep a rolling backup of the previous version
if(is_file(DATA_FILE))@copy(DATA_FILE,DATA_FILE.'.bak');
$tmp=DATA_FILE.'.tmp';
file_put_contents($tmp,json_encode(['rev'=>$new,'data'=>['items'=>$in['data']['items'],'skills'=>is_array($in['data']['skills']??null)?$in['data']['skills']:[]]],JSON_UNESCAPED_UNICODE));
rename($tmp,DATA_FILE);
flock($fp,LOCK_UN);
echo json_encode(['rev'=>$new]);
