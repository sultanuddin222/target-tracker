<?php
require __DIR__.'/config.php';
session_name('tt_sess');
ini_set('session.gc_maxlifetime', 60*60*24*30);
$__secure = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['lifetime'=>60*60*24*30,'path'=>'/','secure'=>$__secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
define('DATA_FILE', __DIR__.'/data/targets-'.DATA_TOKEN.'.json');
define('AUTH_FILE', __DIR__.'/data/auth-'.DATA_TOKEN.'.json');
define('REMEMBER_DAYS', 180);

function load_data(&$rev){
  $rev=0;
  if(!is_file(DATA_FILE))return ['items'=>[]];
  $j=json_decode(file_get_contents(DATA_FILE),true);
  if(!is_array($j)||!isset($j['data']))return ['items'=>[]];
  $rev=(int)($j['rev']??0);
  return $j['data'];
}
// Auth state (password changed in the app, remember-me tokens). Lives in data/, never overwritten by deploys.
function auth_load(){
  $j=is_file(AUTH_FILE)?json_decode(file_get_contents(AUTH_FILE),true):null;
  if(!is_array($j))$j=[];
  $j['tokens']=array_values(array_filter($j['tokens']??[],fn($t)=>($t['exp']??0)>time()));
  return $j;
}
function auth_save($a){
  $dir=dirname(AUTH_FILE);if(!is_dir($dir))mkdir($dir,0750,true);
  file_put_contents(AUTH_FILE.'.tmp',json_encode($a));rename(AUTH_FILE.'.tmp',AUTH_FILE);
}
function current_hash(){$a=auth_load();return $a['hash']??PASSWORD_HASH;}
function cookie_secure(){global $__secure;return $__secure;}
function remember_issue(){
  $tok=bin2hex(random_bytes(32));$a=auth_load();
  $a['tokens'][]=['h'=>hash('sha256',$tok),'exp'=>time()+REMEMBER_DAYS*86400];
  $a['tokens']=array_slice($a['tokens'],-20);
  auth_save($a);
  setcookie('tt_rem',$tok,['expires'=>time()+REMEMBER_DAYS*86400,'path'=>'/','secure'=>cookie_secure(),'httponly'=>true,'samesite'=>'Lax']);
}
function remember_clear($all=false){
  $a=auth_load();
  if($all)$a['tokens']=[];
  elseif(!empty($_COOKIE['tt_rem'])){$h=hash('sha256',$_COOKIE['tt_rem']);$a['tokens']=array_values(array_filter($a['tokens'],fn($t)=>!hash_equals($t['h'],$h)));}
  auth_save($a);
  setcookie('tt_rem','',['expires'=>time()-3600,'path'=>'/']);
}
function is_authed(){
  if(!empty($_SESSION['ok']))return true;
  if(!empty($_COOKIE['tt_rem'])){
    $h=hash('sha256',$_COOKIE['tt_rem']);
    foreach(auth_load()['tokens'] as $t)if(hash_equals($t['h'],$h)){
      session_regenerate_id(true);$_SESSION['ok']=1;$_SESSION['csrf']=bin2hex(random_bytes(16));return true;
    }
  }
  return false;
}
