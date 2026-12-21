<?php
require __DIR__.'/config.php';
$__secure = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if(!defined('NO_SESSION') && PHP_SAPI!=='cli'){
  session_name('tt_sess');
  ini_set('session.gc_maxlifetime', 60*60*24*30);
  ini_set('session.gc_probability', 1);ini_set('session.gc_divisor', 100);
  // Keep sessions in our own folder so the host's short default session clean-up cannot log you out mid-work.
  $__sd=__DIR__.'/data/sessions';if(!is_dir($__sd))@mkdir($__sd,0700,true);
  if(is_dir($__sd)&&is_writable($__sd))session_save_path($__sd);
  session_set_cookie_params(['lifetime'=>60*60*24*30,'path'=>'/','secure'=>$__secure,'httponly'=>true,'samesite'=>'Lax']);
  session_start();
}
define('DATA_FILE', __DIR__.'/data/targets-'.DATA_TOKEN.'.json');
define('AUTH_FILE', __DIR__.'/data/auth-'.DATA_TOKEN.'.json');
define('REMEMBER_DAYS', 180);

define('BACKUP_DIR', __DIR__.'/data/backups');
// Timestamped copy of the current data file. Skips if the newest backup is younger than $minAge seconds.
function make_backup($minAge=1800){
  if(!is_file(DATA_FILE))return;
  if(!is_dir(BACKUP_DIR))@mkdir(BACKUP_DIR,0750,true);
  $files=glob(BACKUP_DIR.'/targets-*.json')?:[];sort($files);
  if($files&&$minAge>0&&filemtime(end($files))>time()-$minAge)return;
  @copy(DATA_FILE,BACKUP_DIR.'/targets-'.date('Ymd-His').'.json');
  $files=glob(BACKUP_DIR.'/targets-*.json')?:[];sort($files);
  while(count($files)>200){@unlink(array_shift($files));}
}
function count_items($a){$c=0;foreach($a as $n){$c++;if(!empty($n['kids']))$c+=count_items($n['kids']);}return $c;}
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
  $j+=['email'=>'','city'=>'Karachi','country'=>'Pakistan','tz'=>'Asia/Karachi','method'=>1,'fajr'=>true,'isha'=>true,'key'=>'','from'=>'','url'=>'','smtp_host'=>'','smtp_port'=>465,'smtp_secure'=>'ssl','smtp_user'=>'','smtp_pass'=>'','smtp_from'=>''];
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
  $label=$kind==='isha'?'Good evening':'Good morning';
  $nOver=count($buckets['overdue']);$nToday=count($buckets['today']);
  $parts=[];if($nOver)$parts[]=$nOver.' overdue';if($nToday)$parts[]=$nToday.' due today';
  $subject=($kind==='isha'?'Your tasks for tomorrow':'Your tasks for today').($parts?': '.implode(', ',$parts):'');
  $h='<div style="font-family:system-ui,Arial,sans-serif;max-width:560px"><p style="margin:0 0 12px">'.htmlspecialchars($label).', here is where things stand on '.htmlspecialchars($today).'.</p>';
  $t=$label.", here is where things stand on ".$today.".\n\n";$any=false;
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
// ---------- sending: SMTP if configured, otherwise PHP mail() ----------
function smtp_read($fp){
  $resp='';
  while(($line=fgets($fp,1024))!==false){$resp.=$line;if(strlen($line)<4||$line[3]!=='-')break;}
  return $resp;
}
function smtp_cmd($fp,$cmd,$expect){
  if($cmd!==null)fwrite($fp,$cmd."\r\n");
  $r=smtp_read($fp);
  if($r===''||!in_array((int)substr($r,0,3),(array)$expect,true))throw new Exception(trim($r)?:'No reply from the mail server');
  return $r;
}
// Plain-PHP SMTP client. Returns [true,''] or [false,'readable error'].
function smtp_send($c,$to,$subject,$html,$text){
  $host=$c['smtp_host'];$port=(int)$c['smtp_port'];$sec=$c['smtp_secure'];
  $from=$c['smtp_from']?:$c['smtp_user'];
  $fp=null;
  try{
    $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'SNI_enabled'=>true,'peer_name'=>$host]]);
    $addr=($sec==='ssl'?'ssl://':'tcp://').$host.':'.$port;
    $fp=@stream_socket_client($addr,$en,$es,15,STREAM_CLIENT_CONNECT,$ctx);
    if(!$fp)throw new Exception("Could not connect to $host on port $port ($es). Check the host, port and security setting.");
    stream_set_timeout($fp,20);
    smtp_cmd($fp,null,220);
    $me=preg_replace('/[^a-z0-9.-]/i','',explode('@',$from)[1]??'localhost')?:'localhost';
    smtp_cmd($fp,'EHLO '.$me,250);
    if($sec==='tls'){
      smtp_cmd($fp,'STARTTLS',220);
      if(!@stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new Exception('Could not start a secure (TLS) connection. Try port 465 with SSL.');
      smtp_cmd($fp,'EHLO '.$me,250);
    }
    if($c['smtp_user']!==''){
      try{
        smtp_cmd($fp,'AUTH LOGIN',334);smtp_cmd($fp,base64_encode($c['smtp_user']),334);smtp_cmd($fp,base64_encode($c['smtp_pass']),235);
      }catch(Exception $e){
        $m=$e->getMessage();
        if(preg_match('/^(535|534|530)/',$m))throw new Exception('The mail server refused the login ('.$m.'). Check the username and password.');
        throw $e;
      }
    }
    smtp_cmd($fp,'MAIL FROM:<'.$from.'>',250);
    smtp_cmd($fp,'RCPT TO:<'.$to.'>',[250,251]);
    smtp_cmd($fp,'DATA',354);
    $b='tt'.bin2hex(random_bytes(8));
    $dom=explode('@',$from)[1]??'localhost';
    $msg="Date: ".date('r')."\r\nFrom: Target Tracker <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\nMessage-ID: <".bin2hex(random_bytes(8))."@$dom>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"\r\n\r\n";
    $msg.="--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($text))."\r\n--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html))."\r\n--$b--\r\n";
    fwrite($fp,$msg."\r\n.\r\n");
    $r=smtp_read($fp);
    if((int)substr($r,0,3)!==250)throw new Exception(trim($r)?:'The server did not accept the message');
    @fwrite($fp,"QUIT\r\n");@fclose($fp);
    return [true,''];
  }catch(Exception $e){
    if(is_resource($fp))@fclose($fp);
    return [false,$e->getMessage()];
  }
}
function smtp_configured($s){return $s['smtp_host']!==''&&$s['smtp_user']!==''&&$s['smtp_pass']!=='';}
// Returns [bool ok, string error]
function send_mail_html($to,$s,$subject,$html,$text){
  if(smtp_configured($s))return smtp_send($s,$to,$subject,$html,$text);
  $from=$s['from']?:'noreply@localhost';
  $b='tt'.bin2hex(random_bytes(8));
  $headers="From: Target Tracker <$from>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"";
  $body="--$b\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$text\r\n--$b\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n--$b--";
  $ok=@mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,$headers);
  return [$ok,$ok?'':'The server mail() function could not send it. Set up SMTP in Settings.'];
}
