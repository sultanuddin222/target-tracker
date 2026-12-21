<?php
require __DIR__.'/config.php';
session_name('tt_sess');
session_set_cookie_params(['lifetime'=>60*60*24*30,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax']);
session_start();
define('DATA_FILE', __DIR__.'/data/targets-'.DATA_TOKEN.'.json');
function load_data(&$rev){
  $rev=0;
  if(!is_file(DATA_FILE))return ['items'=>[]];
  $j=json_decode(file_get_contents(DATA_FILE),true);
  if(!is_array($j)||!isset($j['data']))return ['items'=>[]];
  $rev=(int)($j['rev']??0);
  return $j['data'];
}
