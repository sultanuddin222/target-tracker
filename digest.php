<?php
// Run every ~10 minutes from cron. It sends the Fajr and Isha digest emails once a day each.
define('NO_SESSION',1);
require __DIR__.'/lib.php';
$cli=PHP_SAPI==='cli';
$s=settings_load();
if(!$cli){
  header('Content-Type: text/plain; charset=utf-8');
  if($s['key']===''||!hash_equals($s['key'],(string)($_GET['key']??''))){http_response_code(403);exit("forbidden\n");}
}
if(!filter_var($s['email'],FILTER_VALIDATE_EMAIL)){exit("no email set in the app's Email settings\n");}
$tz=new DateTimeZone($s['tz']?:'Asia/Karachi');
$now=new DateTime('now',$tz);$today=$now->format('Y-m-d');
$times=prayer_times($today,$s);
if(!$times){exit("could not get prayer times, will retry next run\n");}
$sent=is_file(SENT_FILE)?json_decode(file_get_contents(SENT_FILE),true):[];
$sent=is_array($sent)&&isset($sent[$today])?[$today=>$sent[$today]]:[$today=>[]];
load_data($rev);$data=load_data($rev);
foreach(['fajr','isha'] as $slot){
  if(empty($s[$slot]))continue;
  if(!empty($sent[$today][$slot])){echo "$slot: already sent\n";continue;}
  [$h,$m]=array_map('intval',explode(':',$times[$slot]));
  $at=(clone $now)->setTime($h,$m,0);$end=(clone $at)->modify('+6 hours');
  if($now<$at){echo "$slot: not yet ({$times[$slot]})\n";continue;}
  if($now>$end){echo "$slot: window passed\n";continue;}
  [$subj,$html,$text]=build_digest($data,$today,$slot==='isha'?'isha':'fajr',$s['url']);
  $ok=send_mail_html($s['email'],$s['from']?:('noreply@'.($_SERVER['HTTP_HOST']??'localhost')),$subj,$html,$text);
  echo "$slot: ".($ok?'sent':'mail() failed')."\n";
  if($ok)$sent[$today][$slot]=time();
}
file_put_contents(SENT_FILE,json_encode($sent));
