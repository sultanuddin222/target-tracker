<?php
require __DIR__.'/lib.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if(!is_authed()){http_response_code(401);echo '{"error":"auth"}';exit;}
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
