<?php
require __DIR__.'/config.php';
$__secure = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if(!defined('NO_SESSION') && PHP_SAPI!=='cli'){
  session_name('tt_sess');
  ini_set('session.gc_maxlifetime', 60*60*24*30);
  session_set_cookie_params(['lifetime'=>60*60*24*30,'path'=>'/','secure'=>$__secure,'httponly'=>true,'samesite'=>'Lax']);
  session_start();
}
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

// ---------- settings (email digests) ----------
define('SETTINGS_FILE', __DIR__.'/data/settings-'.DATA_TOKEN.'.json');
define('SENT_FILE', __DIR__.'/data/sent-'.DATA_TOKEN.'.json');
function settings_load(){
  $j=is_file(SETTINGS_FILE)?json_decode(file_get_contents(SETTINGS_FILE),true):null;
  if(!is_array($j))$j=[];
  $j+=['email'=>'','city'=>'Karachi','country'=>'Pakistan','tz'=>'Asia/Karachi','method'=>1,'fajr'=>true,'isha'=>true,'key'=>'','from'=>'','url'=>''];
  if($j['key']===''){$j['key']=bin2hex(random_bytes(12));settings_save($j);}
  return $j;
}
function settings_save($j){
  $dir=dirname(SETTINGS_FILE);if(!is_dir($dir))mkdir($dir,0750,true);
  file_put_contents(SETTINGS_FILE.'.tmp',json_encode($j));rename(SETTINGS_FILE.'.tmp',SETTINGS_FILE);
}
function http_get($url){
  if(function_exists('curl_init')){$c=curl_init($url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>1]);$r=curl_exec($c);curl_close($c);if($r!==false)return $r;}
  $ctx=stream_context_create(['http'=>['timeout'=>12]]);return @file_get_contents($url,false,$ctx);
}
// Fetches timings for a date (Y-m-d). Returns ['fajr','isha','all'=>[Fajr,Sunrise,Dhuhr,Asr,Maghrib,Isha],'tz'] or null. Cached per day and place.
function prayer_day($date,$s){
  $cf=__DIR__.'/data/prayer-'.DATA_TOKEN.'-'.$date.'-'.md5($s['city'].$s['country'].$s['method']).'.json';
  if(is_file($cf)){$c=json_decode(file_get_contents($cf),true);if(isset($c['fajr'],$c['isha'],$c['all']))return $c;}
  $d=DateTime::createFromFormat('Y-m-d',$date)->format('d-m-Y');
  $url='https://api.aladhan.com/v1/timingsByCity/'.$d.'?city='.urlencode($s['city']).'&country='.urlencode($s['country']).'&method='.(int)$s['method'];
  $raw=http_get($url);$j=$raw?json_decode($raw,true):null;
  $t=$j['data']['timings']??null;if(!is_array($t))return null;
  $all=[];foreach(['Fajr','Sunrise','Dhuhr','Asr','Maghrib','Isha'] as $k){if(!preg_match('/\d{1,2}:\d{2}/',$t[$k]??'',$m))return null;$all[$k]=$m[0];}
  $r=['fajr'=>$all['Fajr'],'isha'=>$all['Isha'],'all'=>$all,'tz'=>$j['data']['meta']['timezone']??''];
  @file_put_contents($cf,json_encode($r));
  return $r;
}
function prayer_times($date,$s){$r=prayer_day($date,$s);return $r?['fajr'=>$r['fajr'],'isha'=>$r['isha']]:null;}
function flatten_items($items,$path=[]){
  $out=[];foreach($items as $n){$p=array_merge($path,[$n['title']??'']);$out[]=['n'=>$n,'path'=>implode(' › ',$p)];
    if(!empty($n['kids']))$out=array_merge($out,flatten_items($n['kids'],$p));}
  return $out;
}
function skill_names($n,$skills){$m=[];foreach($skills as $k)$m[$k['id']]=$k['name'];$o=[];foreach($n['tags']??[] as $t)if(isset($m[$t]))$o[]=$m[$t];return $o;}
// Returns [subject, html, text]
function build_digest($data,$today,$kind,$siteUrl=''){
  $skills=$data['skills']??[];$buckets=['overdue'=>[],'today'=>[],'soon'=>[],'doing'=>[]];
  $t0=strtotime($today.' 00:00:00 UTC');
  foreach(flatten_items($data['items']??[]) as $x){
    $n=$x['n'];if(($n['status']??'')==='done')continue;
    $due=$n['due']??'';$diff=null;
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$due)){$diff=(int)round((strtotime($due.' 00:00:00 UTC')-$t0)/86400);}
    $row=['path'=>$x['path'],'due'=>$due,'diff'=>$diff,'tags'=>skill_names($n,$skills)];
    if($diff!==null&&$diff<0)$buckets['overdue'][]=$row;
    elseif($diff===0)$buckets['today'][]=$row;
    elseif($diff!==null&&$diff<=3)$buckets['soon'][]=$row;
    if(($n['status']??'')==='doing'&&!($diff!==null&&$diff<=3))$buckets['doing'][]=$row;
  }
  $titles=['overdue'=>'Overdue','today'=>'Due today','soon'=>'Due in the next 3 days','doing'=>'In progress'];
  $label=$kind==='isha'?'Evening (Isha) summary':'Morning (Fajr) plan';
  $subject=($kind==='isha'?'🌙 ':'🌅 ').$label.': '.count($buckets['overdue']).' overdue, '.count($buckets['today']).' due today';
  $h='<div style="font-family:system-ui,Arial,sans-serif;max-width:560px"><h2 style="margin:0 0 4px">'.htmlspecialchars($label).'</h2><div style="color:#777;margin-bottom:14px">'.htmlspecialchars($today).'</div>';
  $t=$label."\n".$today."\n\n";$any=false;
  foreach($titles as $k=>$ttl){ if(!$buckets[$k])continue;$any=true;
    $h.='<h3 style="margin:16px 0 6px;color:'.($k==='overdue'?'#dc2626':'#222').'">'.$ttl.' ('.count($buckets[$k]).')</h3><ul style="padding-left:18px;margin:0">';$t.=$ttl.' ('.count($buckets[$k]).")\n";
    foreach($buckets[$k] as $r){
      $when=$r['diff']===null?'':($r['diff']<0?' · overdue '.(-$r['diff']).'d':($r['diff']===0?' · due today':' · due '.$r['due']));
      $tg=$r['tags']?' ['.implode(', ',$r['tags']).']':'';
      $h.='<li style="margin:3px 0">'.htmlspecialchars($r['path']).'<span style="color:#777">'.htmlspecialchars($when.$tg).'</span></li>';
      $t.='  - '.$r['path'].$when.$tg."\n";}
    $h.='</ul>';$t.="\n";}
  if(!$any){$h.='<p>Nothing is overdue, due soon or in progress. 🎉</p>';$t.="Nothing is overdue, due soon or in progress.\n";}
  if($siteUrl){$h.='<p style="margin-top:18px"><a href="'.htmlspecialchars($siteUrl).'">Open your tracker</a></p>';$t.="\n".$siteUrl."\n";}
  $h.='</div>';
  return [$subject,$h,$t];
}
function send_mail_html($to,$from,$subject,$html,$text){
  $b='tt'.bin2hex(random_bytes(8));
  $headers="From: Target Tracker <$from>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"";
  $body="--$b\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$text\r\n--$b\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n--$b--";
  return @mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,$headers);
}
