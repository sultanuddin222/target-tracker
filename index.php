<?php
require __DIR__.'/lib.php';
if(isset($_GET['logout'])){remember_clear();session_destroy();header('Location: index.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['password'])){
  usleep(600000);
  if(empty($_SESSION['fails']))$_SESSION['fails']=0;
  if($_SESSION['fails']>=8){$err='Too many attempts. Try again later.';}
  elseif(password_verify($_POST['password'],current_hash())){session_regenerate_id(true);if(!empty($_POST['remember']))remember_issue();$_SESSION['ok']=1;$_SESSION['csrf']=bin2hex(random_bytes(16));$_SESSION['fails']=0;header('Location: index.php');exit;}
  else{$_SESSION['fails']++;$err='Wrong password.';}
}
$authed=is_authed();
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Target Tracker</title>
<link rel="icon" type="image/svg+xml" href="assets/target-tracker-icon.svg">
<link rel="icon" type="image/png" sizes="32x32" href="assets/icon-32.png">
<link rel="icon" type="image/png" sizes="192x192" href="assets/icon-192.png">
<link rel="apple-touch-icon" href="assets/icon-180.png">
<meta name="theme-color" content="#2f5d50">
<?php if(!$authed): ?>
<style>body{display:grid;place-items:center;min-height:100vh;margin:0;background:#f6f5f2;font:15px system-ui}form{background:#fff;padding:28px;border-radius:12px;border:1px solid #e5e2db;width:300px}input,button{width:100%;padding:9px;margin-top:10px;border-radius:8px;border:1px solid #ccc;font:inherit}button{background:#2f5d50;color:#fff;border:0;cursor:pointer}.e{color:#c00;margin-top:8px}</style></head>
<body><form method="post"><div style="text-align:center;margin-bottom:6px"><img src="assets/target-tracker-icon.svg" alt="" width="64" height="64" style="border-radius:16px;display:block;margin:0 auto 8px"><b>Target Tracker</b></div><input type="password" name="password" placeholder="Password" autofocus required><label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-size:14px"><input type="checkbox" name="remember" value="1" checked style="width:auto;margin:0"> Keep me logged in on this device</label><button>Log in</button><?php if($err):?><div class="e"><?=htmlspecialchars($err)?></div><?php endif;?></form></body></html>
<?php exit; endif; ?>
<style>
:root{--bg:#f6f5f2;--card:#fff;--ink:#1f2328;--mute:#6b7280;--line:#e5e2db;--accent:#2f5d50;
--todo:#9ca3af;--doing:#2563eb;--blocked:#dc2626;--done:#16a34a;--hold:#d97706}
@media(prefers-color-scheme:dark){:root{--bg:#161715;--card:#202220;--ink:#ecebe6;--mute:#9a9a94;--line:#33352f;--accent:#6fb59f}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.45 system-ui,-apple-system,Segoe UI,sans-serif}
header{position:sticky;top:0;z-index:5;background:var(--bg);border-bottom:1px solid var(--line);padding:12px 16px}
.bar{max-width:1280px;margin:auto;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
h1{font-size:18px;margin:0 8px 0 0}
input,select,textarea,button{font:inherit;color:inherit;background:var(--card);border:1px solid var(--line);border-radius:8px;padding:6px 10px}
button{cursor:pointer}button:hover{border-color:var(--accent)}
button.primary{background:var(--accent);color:#fff;border-color:var(--accent)}
#q{flex:1;min-width:140px}
main{max-width:1280px;margin:16px auto;padding:0 16px 80px}
.layout{display:grid;grid-template-columns:minmax(0,1fr) 400px;gap:20px;align-items:start}
#panel{position:sticky;top:76px;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px;max-height:calc(100vh - 92px);overflow:auto}
#panel .crumb{font-size:12px;color:var(--mute);margin-bottom:6px}
#panel input,#panel select,#panel textarea{width:100%}
#panel #pT{font-size:18px;font-weight:600;border-color:transparent;padding:4px 6px;margin:0 -6px;width:calc(100% + 12px)}
#panel #pT:hover,#panel #pT:focus{border-color:var(--line)}
#panel label{display:block;margin:14px 0 4px;font-size:12px;color:var(--mute);text-transform:uppercase;letter-spacing:.04em}
#panel textarea{min-height:240px;font-family:inherit;line-height:1.5;resize:vertical}
#panel .two{display:grid;grid-template-columns:1fr 1fr;gap:10px}
#panel .kidli{display:flex;gap:8px;align-items:center;padding:4px 0;cursor:pointer;font-size:14px}
#panel .kidli:hover{color:var(--accent)}
#panel .closeP{display:none;float:right}
.ph{color:var(--mute);text-align:center;padding:40px 10px;font-size:14px}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.tab{border-radius:999px;padding:4px 12px;font-size:13px;display:inline-flex;gap:6px;align-items:center}
.tab b{font-weight:600;font-size:12px;opacity:.7}
.tab.on{background:var(--accent);color:#fff;border-color:var(--accent)}
.chk{width:20px;height:20px;border-radius:50%;border:2px solid var(--todo);padding:0;flex:none;display:grid;place-items:center;font-size:12px;line-height:1;background:none;color:#fff}
.row.done .chk{background:var(--done);border-color:var(--done)}
.row{cursor:pointer}.row.sel{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent)}
.bell{position:relative}.bell i{position:absolute;top:-6px;right:-6px;background:var(--blocked);color:#fff;border-radius:999px;font-size:11px;font-style:normal;padding:0 5px;min-width:18px;text-align:center}
#banner{display:none;max-width:1280px;margin:10px auto 0;padding:0 16px}#banner div{background:#fef3c7;color:#78350f;border:1px solid #fcd34d;border-radius:10px;padding:8px 12px;display:flex;gap:10px;align-items:center}
#banner span{flex:1}
.ng h4{margin:14px 0 4px;font-size:13px}.ng .ni{padding:6px 8px;border:1px solid var(--line);border-radius:8px;margin:4px 0;cursor:pointer;font-size:14px}.ng .ni:hover{border-color:var(--accent)}.ng small{color:var(--mute)}
.sv{max-width:640px;margin:0 auto}.sv section{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px;margin:14px 0}.sv h2{margin:14px 0 0}.sv h3{margin:0 0 4px}
.sv label{display:block;margin:12px 0 4px;font-size:12px;color:var(--mute);text-transform:uppercase;letter-spacing:.04em}.sv label.chkl{display:flex;gap:8px;align-items:center;text-transform:none;font-size:14px;color:var(--ink)}
.sv input:not([type=checkbox]),.sv select{width:100%}.g2{display:grid;grid-template-columns:1fr 1fr;gap:10px}.btnrow{display:flex;gap:8px;margin-top:14px;flex-wrap:wrap}
#prayer{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px}#prayer div{border:1px solid var(--line);border-radius:10px;padding:8px;text-align:center}#prayer div.key{border-color:var(--accent);background:color-mix(in srgb,var(--accent) 10%,transparent)}#prayer b{display:block;font-size:18px}#prayer small{color:var(--mute)}
.hint{font-size:12px;color:var(--mute);margin-top:3px}.hint button{border:0;background:none;padding:0;color:var(--accent);cursor:pointer;text-decoration:underline;font-size:12px}
.cron{font-family:ui-monospace,monospace;font-size:12px;word-break:break-all;background:var(--bg);padding:8px;border-radius:8px;user-select:all}
.hasnote{font-size:12px;color:var(--mute)}
@media(max-width:860px){.layout{grid-template-columns:minmax(0,1fr)}#panel{display:none}#panel.open{display:block;position:fixed;inset:60px 8px 8px;z-index:20;max-height:none;box-shadow:0 10px 40px #0007}#panel .closeP{display:inline-block}}
.summary{color:var(--mute);font-size:13px;margin-bottom:10px}
ul{list-style:none;margin:0;padding:0}
ul ul{margin-left:22px;border-left:2px solid var(--line);padding-left:10px}
.row{display:flex;flex-wrap:wrap;align-items:center;gap:6px;background:var(--card);border:1px solid var(--line);border-radius:10px;padding:6px 8px;margin:5px 0}
.row:hover .acts{opacity:1}
.tw{width:22px;height:22px;padding:0;border:0;background:none;color:var(--mute)}
.dot{width:10px;height:10px;border-radius:50%;flex:none}
.title{flex:1 1 200px;min-width:0;cursor:text;word-break:break-word;overflow-wrap:anywhere}
.done .title{text-decoration:line-through;color:var(--mute)}
.title[contenteditable=true]{outline:2px solid var(--accent);border-radius:4px;padding:0 4px}
.st{font-size:12px;padding:2px 4px;border-radius:6px}
.prog{font-size:12px;color:var(--mute);white-space:nowrap}
.bar2{width:50px;height:5px;background:var(--line);border-radius:3px;overflow:hidden}
.bar2 i{display:block;height:100%;background:var(--done)}
.due{font-size:12px;color:var(--mute);white-space:nowrap}.due.late{color:var(--blocked);font-weight:600}.due.soon{color:var(--hold);font-weight:600}
.acts{display:flex;gap:2px;opacity:.35;transition:.15s}
.acts button{border:0;background:none;padding:2px 6px;color:var(--mute)}
.acts button:hover{color:var(--accent)}
.note{margin:0 0 6px 30px;font-size:13px;color:var(--mute);white-space:pre-wrap}
.chips{display:flex;flex-wrap:wrap;gap:4px}
.chip{font-size:11px;padding:1px 8px;border-radius:999px;background:color-mix(in srgb,var(--accent) 14%,transparent);color:var(--accent);border:1px solid color-mix(in srgb,var(--accent) 30%,transparent);cursor:pointer;white-space:nowrap}
#eSk{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0}
#eSk label{display:inline-flex;align-items:center;gap:5px;margin:0;padding:3px 10px;border:1px solid var(--line);border-radius:999px;font-size:13px;color:var(--ink);cursor:pointer}
#eSk label.on{background:var(--accent);color:#fff;border-color:var(--accent)}
#eSk input{display:none}
.skrow{display:flex;gap:8px;align-items:center;margin:6px 0}.skrow input{flex:1}.skrow span{font-size:12px;color:var(--mute);white-space:nowrap}
.empty{text-align:center;color:var(--mute);padding:60px 0}
dialog{border:1px solid var(--line);border-radius:12px;background:var(--card);color:var(--ink);width:min(560px,92vw)}
dialog::backdrop{background:#0006}
dialog textarea{width:100%;height:220px;font-family:ui-monospace,monospace;font-size:13px}
dialog label{display:block;margin:8px 0 3px;font-size:13px;color:var(--mute)}
dialog input,dialog select{width:100%}
.dlgbtn{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}
#toast{display:none;position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:50;width:max-content;max-width:min(520px,calc(100vw - 20px));align-items:center;gap:12px;background:var(--card);border:1px solid var(--accent);border-radius:10px;padding:8px 12px;box-shadow:0 6px 24px #0004;font-size:14px}
#toastT{min-width:0;overflow-wrap:anywhere}#toastU{flex:none;color:var(--accent);font-weight:600}
.arch{display:block;margin:14px auto 0;border:0;background:none;color:var(--accent);font-size:13px}
/* mobile / touch */
@media(hover:none){.acts{opacity:1}}
@media(max-width:640px){
body{font-size:15px;-webkit-text-size-adjust:100%}
input,select,textarea{font-size:16px}
button{min-height:36px}
header{position:static;padding:10px 10px}
.bar{gap:6px}
h1{font-size:17px;margin:0 6px 0 0}
#q{flex:1 1 140px;min-width:0}
header .bar>#ft,header .bar>a{flex:none}
header .bar>#ft{max-width:46%}
header .bar>button{padding:6px 10px}
#saveState{font-size:12px!important}
main{margin:10px auto;padding:0 10px 80px}
#banner,#saveBanner>div,#restoreBanner>div{padding-left:0;padding-right:0}
#saveBanner,#restoreBanner{padding:10px}
.layout{gap:12px}
.tabs{flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none;margin:0 -10px 10px;padding:0 10px 2px}
.tabs::-webkit-scrollbar{display:none}
.tab{flex:none;padding:6px 12px;white-space:nowrap}
ul ul{margin-left:8px;padding-left:6px}
.row{flex-wrap:wrap;gap:6px 8px;padding:8px 8px;align-items:center}
.tw{width:30px;height:30px;min-height:0;font-size:16px}
.chk{width:26px;height:26px;min-height:0}
.title{flex:1 1 calc(100% - 90px);min-width:0;font-size:15px}
.row .chips{order:5;max-width:100%}
.row{min-width:0}
.chip{max-width:100%;overflow:hidden;text-overflow:ellipsis}
.row .due,.row .prog,.row .hasnote{order:6}
.row .bar2{order:6;width:44px}
.row .st{order:7;font-size:14px;padding:4px 6px;min-height:32px;max-width:130px}
.row .acts{order:8;margin-left:auto;width:100%;flex:0 0 100%;justify-content:flex-end;gap:4px;border-top:1px solid var(--line);padding-top:4px}
.acts button{min-width:40px;min-height:36px;font-size:16px;padding:4px 8px}
.note{margin-left:8px}
#panel.open{position:fixed;inset:0;border-radius:0;border:0;padding:14px;z-index:40;overflow:auto;-webkit-overflow-scrolling:touch}
#panel .closeP{position:sticky;top:0;float:none;display:block;margin:-4px 0 10px auto;z-index:2}
#panel textarea{min-height:200px}
#panel .two{grid-template-columns:1fr}
#panel input,#panel select,#panel textarea{font-size:16px}
.sv .g2{grid-template-columns:1fr}
.sv section{padding:12px}
#prayer{grid-template-columns:repeat(2,1fr)}
dialog{width:94vw;max-height:90vh;overflow:auto;padding:14px}
.dlgbtn{flex-wrap:wrap}
.dlgbtn button{flex:1 1 auto}
.skrow{flex-wrap:wrap}
}
</style>
</head>
<body>
<header><div class="bar">
<h1 style="display:flex;align-items:center;gap:8px"><img src="assets/target-tracker-icon.svg" alt="" width="28" height="28" style="border-radius:7px">Targets</h1>
<input id="q" placeholder="Search…">
<select id="ft"><option value="">All skills</option></select>
<button id="sk">Skills</button>
<button id="bell" class="bell" title="Deadlines">🔔<i id="bellN" style="display:none">0</i></button>
<button class="primary" id="add">+ Target</button>
<button id="set">⚙ Settings</button>
<button id="saveBtn" type="button" title="Save now (Ctrl+S)">Save</button>
<span id="saveState" style="font-size:13px;color:var(--done)">● Saved</span>
<a href="index.php?logout=1" style="color:var(--mute);font-size:13px">Log out</a>
</div></header>
<div id="saveBanner" style="display:none;position:sticky;top:0;z-index:30;background:#fee2e2;color:#7f1d1d;border-bottom:2px solid #dc2626;padding:10px 16px"><div style="max-width:1280px;margin:auto;display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b id="sbText" style="flex:1;min-width:240px"></b><a id="sbLogin" href="index.php" target="_blank" rel="noopener" style="display:none">Open login</a><button id="sbRetry" type="button">Retry</button><button id="sbReload" type="button" style="display:none">Reload latest</button></div></div>
<div id="restoreBanner" style="display:none;background:#fef3c7;color:#78350f;border-bottom:1px solid #fcd34d;padding:10px 16px"><div style="max-width:1280px;margin:auto;display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b id="rbText" style="flex:1;min-width:240px"></b><button id="rbYes" type="button">Restore them</button><button id="rbNo" type="button">Discard</button></div></div>
<div id="banner"><div><span id="bannerT"></span><button id="bannerV">View</button><button id="bannerX">Dismiss</button></div></div>
<main id="settingsView" style="display:none"><div class="sv">
<button id="setBack" type="button">← Back to targets</button>
<h2>Settings</h2>
<section><h3>Location &amp; prayer times</h3>
<div class="hint">Fajr and Isha times decide when your morning and evening emails are sent.</div>
<div class="g2"><div><label>City</label><input id="emC" placeholder="Karachi"></div><div><label>Country</label><input id="emK" placeholder="Pakistan"></div></div>
<label>Calculation method</label><select id="emM"><option value="1">University of Islamic Sciences, Karachi</option><option value="2">ISNA (North America)</option><option value="3">Muslim World League</option><option value="4">Umm al-Qura, Makkah</option><option value="5">Egyptian General Authority</option><option value="15">Moonsighting Committee</option></select>
<label>Time zone</label><input id="emT" placeholder="Asia/Karachi"><div class="hint">Filled in automatically when you change the city. Only edit if it is wrong.</div>
<div class="btnrow"><button class="primary" id="locSave" type="button">Save &amp; show prayer times</button></div>
<div id="locMsg" class="hint"></div>
<div id="prayer"></div></section>
<section><h3>Email</h3>
<label>Send digests to</label><input type="email" id="emA" placeholder="you@example.com">
<label class="chkl"><input type="checkbox" id="emF"> Morning email at Fajr (start of day)</label>
<label class="chkl"><input type="checkbox" id="emI"> Evening email at Isha (end of day)</label>
<div class="btnrow"><button class="primary" id="emOk" type="button">Save email settings</button><button id="emTest" type="button">Send test email</button></div>
<div id="emMsg" class="hint"></div>
<label>Cron job: add this once in your hosting panel and run it every 10 minutes</label>
<div class="cron" id="emCron"></div></section>
<section><h3>Email server (SMTP)</h3>
<div class="hint">Used to send the digest and test emails. Your password is stored only on your server, in a private file that is not part of the code on GitHub, and is never shown again.</div>
<div class="g2"><div><label>SMTP host</label><input id="smH" placeholder="mail.example.com"></div><div><label>Port</label><input id="smP" type="number" placeholder="465"></div></div>
<label>Security</label><select id="smS"><option value="ssl">SSL (port 465)</option><option value="tls">TLS / STARTTLS (port 587)</option><option value="none">None (not recommended)</option></select>
<label>Username (full email address)</label><input id="smU" autocomplete="off" placeholder="you@example.com">
<label>Password</label><input id="smW" type="password" autocomplete="new-password" placeholder="">
<label>From address (leave empty to use the username)</label><input id="smF" type="email">
<div class="btnrow"><button class="primary" id="smOk" type="button">Save SMTP settings</button><button id="smTest" type="button">Save &amp; send test email</button><button id="smClr" type="button">Remove saved password</button></div>
<div id="smMsg" class="hint"></div></section>
<section><h3>Backups</h3><div class="hint">Your targets are backed up automatically (at most every 30 minutes while you edit, last 200 kept). Restoring keeps a backup of what you have now.</div><div id="bkList"></div></section>
<section><h3>Account</h3>
<label>Current password</label><input type="password" id="pwC" autocomplete="current-password">
<label>New password (min 8 characters)</label><input type="password" id="pwN" autocomplete="new-password">
<label>Repeat new password</label><input type="password" id="pwR" autocomplete="new-password">
<div class="btnrow"><button class="primary" id="pwOk" type="button">Change password</button></div>
<div id="pwE" class="hint"></div></section>
</div></main>
<main id="mainView"><div class="layout"><div><div class="summary" id="sum"></div><div class="tabs" id="tabs"></div><div id="tree"></div></div><aside id="panel"></aside></div></main>

<div id="toast" role="status"><span id="toastT"></span><button id="toastU" type="button">Undo</button></div>
<dialog id="dNo"><b>Deadlines</b><div id="noList" class="ng"></div>
<div class="dlgbtn"><button type="button" id="noPerm">Enable browser alerts</button><button type="button" data-cancel>Close</button></div></dialog>
<dialog id="dSk"><b>Skills / tools</b>
<div style="color:var(--mute);font-size:13px;margin-top:4px">Rename, add or delete. Deleting removes the skill from every target.</div>
<div id="skList"></div>
<div class="skrow"><input id="skNew" placeholder="New skill name, press Enter"><button class="primary" id="skAdd" type="button">Add</button></div>
<div class="dlgbtn"><button type="button" data-cancel>Close</button></div></dialog>
<dialog id="dAsk"><form method="dialog"><div id="aM"></div><input id="aI" style="width:100%;margin-top:8px"><div class="dlgbtn"><button type="button" data-cancel>Cancel</button><button class="primary" value="yes">OK</button></div></form></dialog>

<script>window.__BOOT=<?=json_encode(['data'=>load_data($rev),'rev'=>$rev,'csrf'=>$_SESSION['csrf']],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE)?>;</script>
<script>
const ST={todo:['Not started','var(--todo)'],doing:['In progress','var(--doing)'],blocked:['Blocked','var(--blocked)'],hold:['On hold','var(--hold)'],done:['Done','var(--done)']};
const BOOT=window.__BOOT;
let data=BOOT.data;if(!data||!Array.isArray(data.items))data={items:[]};
if(!Array.isArray(data.skills))data.skills=[];
let rev=BOOT.rev,storageOK=true,saveMsg='',timer=null,saving=false,dirty=false,failTimer=null;
let firstDirty=0,lastSaved=null;
// Save about 1.5s after the last edit, but never wait more than 5s while someone keeps typing.
function save(){const now=Date.now();if(!dirty||!firstDirty)firstDirty=now;dirty=true;clearTimeout(timer);saveMsg='saving…';setState('saving');
  timer=setTimeout(flush,Math.max(0,Math.min(1500,firstDirty+5000-now)))}
function setState(st,msg){
  const el=$('saveState');if(!el)return;
  el.textContent=st==='saved'?'● Saved'+(lastSaved?' '+lastSaved:''):st==='saving'?'● Saving…':'⚠ NOT saved';
  el.style.color=st==='saved'?'var(--done)':st==='saving'?'var(--mute)':'var(--blocked)';
  const bn=$('saveBanner');
  if(st==='fail'){bn.style.display='block';$('sbText').textContent=msg}else bn.style.display='none';
}
function keepLocal(){try{localStorage.setItem('tt-unsaved',JSON.stringify({t:Date.now(),rev,data}))}catch(e){}}
function dropLocal(){try{localStorage.removeItem('tt-unsaved')}catch(e){}}
function post(body){return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify(body)})}
async function flush(){
  if(saving){timer=setTimeout(flush,300);return}
  saving=true;dirty=false;firstDirty=0;clearTimeout(failTimer);
  let fail=null;
  try{
    let r=await post({rev,data});
    if(r.status===403){ // security token went stale (for example the login session was renewed): get a fresh one and retry once
      const t=await fetch('api.php?csrf=1').then(x=>x.ok?x.json():null).catch(()=>null);
      if(t&&t.csrf){BOOT.csrf=t.csrf;r=await post({rev,data})}
    }
    if(r.status===401)fail=['auth','You were logged out, so your latest changes are NOT saved yet. Log in again in a new tab, then press Retry.'];
    else if(r.status===409)fail=['conflict','This list was changed on another device or tab, so your latest changes are NOT saved. Reload to see the latest version.'];
    else if(!r.ok)fail=['net','Your latest changes are NOT saved (server error '+r.status+'). Retrying automatically.'];
    else{const j=await r.json();rev=j.rev;storageOK=true;saveMsg='saved';lastSaved=new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});dropLocal()}
  }catch(e){fail=['net','Your latest changes are NOT saved (no connection to the server). Retrying automatically.']}
  saving=false;
  if(fail){storageOK=false;dirty=true;firstDirty=firstDirty||Date.now();saveMsg='NOT saved';keepLocal();$('sbRetry').style.display='';$('sbLogin').style.display=fail[0]==='auth'?'':'none';$('sbReload').style.display=fail[0]==='conflict'?'':'none';setState('fail',fail[1]);
    if(fail[0]==='net')failTimer=setTimeout(flush,8000);renderSummary();return}
  if(dirty)flush();else{setState('saved');renderSummary()}
}
addEventListener('beforeunload',e=>{if(dirty||saving){e.preventDefault();e.returnValue=''}});
const uid=()=>Math.random().toString(36).slice(2,10);
const mk=(t,p)=>({id:uid(),title:t,status:'todo',due:'',note:'',open:true,kids:[],...p});
const $=id=>document.getElementById(id);
function find(list,id,parent){for(const n of list){if(n.id===id)return{n,list,parent};const r=find(n.kids,id,n);if(r)return r}}
function stats(n){if(!n.kids.length)return{d:n.status==='done'?1:0,t:1};let d=0,t=0;n.kids.forEach(k=>{const s=stats(k);d+=s.d;t+=s.t});return{d,t}}
const skName=id=>(data.skills.find(x=>x.id===id)||{}).name||'';
let tab='',selId=null;
const pad=x=>String(x).padStart(2,'0');
const ymd=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
const todayStr=()=>ymd(new Date());
const addDays=(s,k)=>{const d=new Date(s+'T00:00:00');d.setDate(d.getDate()+k);return ymd(d)};
const dayDiff=(a,b)=>Math.round((new Date(b+'T00:00:00')-new Date(a+'T00:00:00'))/864e5);
function recalc(n){if(n.start&&+n.days>0&&!n.dueManual)n.due=addDays(n.start,+n.days)}
function dueInfo(n){if(!n.due)return null;if(n.status==='done')return{t:n.due,c:''};const d=dayDiff(todayStr(),n.due);
  if(d<0)return{t:n.due+' · overdue '+(-d)+'d',c:' late'};if(d===0)return{t:n.due+' · due today',c:' late'};if(d<=2)return{t:n.due+' · in '+d+'d',c:' soon'};return{t:n.due,c:''}}
// f is the open tab: '' = Active (everything not done), 'done' = Archive. A parent stays visible while anything under it matches.
function matches(n,q,f){const ft=$('ft').value;const tg=(n.tags||[]).map(skName).join(' ').toLowerCase();const self=(!q||n.title.toLowerCase().includes(q)||n.note.toLowerCase().includes(q)||tg.includes(q))&&(f?n.status===f:n.status!=='done')&&(!ft||(n.tags||[]).includes(ft));return self||n.kids.some(k=>matches(k,q,f))}
function renderSummary(){
  let all=0,done=0,doing=0,blocked=0;(function w(a){a.forEach(n=>{all++;if(n.status==='done')done++;if(n.status==='doing')doing++;if(n.status==='blocked')blocked++;w(n.kids)})})(data.items);
  updateBell();$('sum').textContent=`${all-done} open · ${doing} in progress · ${blocked} blocked · ${done} in archive`+(saveMsg?' · '+saveMsg:'');
}
function renderTabs(){
  const cnt={};let all=0;(function w(a){a.forEach(n=>{all++;cnt[n.status]=(cnt[n.status]||0)+1;w(n.kids)})})(data.items);
  const box=$('tabs');box.textContent='';
  [['','Active',all-(cnt.done||0)],...Object.entries(ST).map(([k,v])=>[k,k==='done'?'Archive':v[0],cnt[k]||0])].forEach(([k,l,c])=>{
    const b=document.createElement('button');b.className='tab'+(tab===k?' on':'');b.append(l+' ');const x=document.createElement('b');x.textContent=c;b.append(x);
    b.onclick=()=>{tab=k;render()};box.append(b)})}
function render(keepPanel){
  refreshFt();const q=$('q').value.trim().toLowerCase(),f=tab,filt=q||f||$('ft').value;
  renderTabs();
  const root=$('tree');root.textContent='';
  if(!data.items.length){root.innerHTML='<div class="empty">No targets yet. Click “+ Target” to add your first one.</div>'}
  else{
    const any=f=>data.items.some(n=>matches(n,q,f));
    if(any(f))root.appendChild(list(data.items,q,f,filt));
    else{const e=document.createElement('div');e.className='empty';e.textContent=q||$('ft').value?'Nothing matches here.':f==='done'?'No completed targets yet.':f?'Nothing here.':'All done. Nothing is open right now.';root.append(e)}
    if(!f&&any('done')){const b=document.createElement('button');b.className='arch';b.type='button';b.textContent=q||$('ft').value?'Completed targets also match. View in Archive →':'View completed targets in Archive →';b.onclick=()=>{tab='done';render()};root.append(b)}
  }
  renderSummary();
  if(!keepPanel)renderPanel();
}
function list(items,q,f,filt){
  const ul=document.createElement('ul');
  items.filter(n=>matches(n,q,f)).forEach(n=>{
    const li=document.createElement('li'),s=stats(n),shown=n.kids.some(k=>matches(k,q,f));
    const row=document.createElement('div');row.className='row'+(n.status==='done'?' done':'')+(n.id===selId?' sel':'');
    row.onclick=e=>{if(e.target.closest('button,select,.chip,[contenteditable=true]'))return;selId=n.id;render()};
    const tw=document.createElement('button');tw.className='tw';tw.textContent=shown?(n.open||filt?'▾':'▸'):'·';
    tw.onclick=e=>{e.stopPropagation();n.open=!n.open;save();render(true)};
    const dot=document.createElement('button');dot.className='chk';dot.title=n.status==='done'?'Mark as not done':'Mark as done';dot.textContent=n.status==='done'?'✓':'';if(n.status!=='done')dot.style.borderColor=ST[n.status][1];
    dot.onclick=e=>{e.stopPropagation();setStatus(n,n.status==='done'?'todo':'done');render()};
    const t=document.createElement('span');t.className='title';t.textContent=n.title;
    t.ondblclick=()=>{t.contentEditable=true;t.focus();const r=document.createRange();r.selectNodeContents(t);getSelection().removeAllRanges();getSelection().addRange(r)};
    t.onblur=()=>{if(t.isContentEditable){t.contentEditable=false;n.title=t.textContent.trim()||n.title;save();render()}};
    t.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();t.blur()}};
    const sel=document.createElement('select');sel.className='st';
    for(const k in ST){const o=new Option(ST[k][0],k);o.selected=k===n.status;sel.add(o)}
    sel.onchange=()=>{setStatus(n,sel.value);render()};
    row.append(tw,dot,t);
    if((n.tags||[]).length){const c=document.createElement('span');c.className='chips';n.tags.forEach(id=>{const nm=skName(id);if(!nm)return;const b=document.createElement('span');b.className='chip';b.textContent=nm;b.title='Filter by '+nm;b.onclick=()=>{$('ft').value=id;render()};c.append(b)});row.append(c)}
    const di=dueInfo(n);if(di){const d=document.createElement('span');d.className='due'+di.c;d.textContent=di.t;row.append(d)}
    if(n.kids.length){const p=document.createElement('span');p.className='prog';p.textContent=s.d+'/'+s.t;const b=document.createElement('span');b.className='bar2';b.innerHTML='<i style="width:'+Math.round(s.d/s.t*100)+'%"></i>';row.append(p,b)}
    row.append(sel);
    const acts=document.createElement('div');acts.className='acts';
    [['＋','Add sub-target',()=>addKid(n)],['✎','Open details',()=>{selId=n.id;render()}],['↑','Move up',()=>move(n,-1)],['↓','Move down',()=>move(n,1)],['✕','Delete',()=>del(n)]].forEach(([c,ti,fn])=>{const b=document.createElement('button');b.textContent=c;b.title=ti;b.onclick=fn;acts.append(b)});
    if(n.note){const h=document.createElement('span');h.className='hasnote';h.textContent='📝';h.title='Has details';row.insertBefore(h,row.querySelector('.st'))}
    row.append(acts);li.append(row);
        if(shown&&(n.open||filt))li.append(list(n.kids,q,f,filt));
    ul.append(li)});
  return ul}

function setStatus(n,v){
  const was=[];(function w(x){was.push([x.id,x.status]);x.kids.forEach(w)})(n);const old=n.status;
  n.status=v;if(v==='done')(function a(x){x.kids.forEach(k=>{k.status='done';a(k)})})(n);save();
  if(v==='done'&&old!=='done')toast(n.title,was);else $('toast').style.display='none'}
// Completed targets leave the Active list at once, so offer a quick way back (also restores each sub-target's own status).
let toastTimer=null;
function toast(title,was){$('toastT').textContent='“'+title+'” moved to Archive';$('toast').style.display='flex';clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('toast').style.display='none',8000);
  $('toastU').onclick=()=>{was.forEach(([id,st])=>{const r=find(data.items,id);if(r)r.n.status=st});$('toast').style.display='none';save();render()}}
function pathOf(id){const out=[];(function w(a,p){for(const n of a){if(n.id===id){out.push(...p,n);return true}if(w(n.kids,[...p,n]))return true}return false})(data.items,[]);return out}
function renderPanel(){
  const P=$('panel');P.textContent='';P.classList.toggle('open',!!selId);
  const path=selId?pathOf(selId):[];const n=path[path.length-1];
  if(!n){selId=null;P.classList.remove('open');const d=document.createElement('div');d.className='ph';d.textContent='Select a target to see and edit its details here.';P.append(d);return}
  const el=(t,p={},...c)=>{const e=Object.assign(document.createElement(t),p);e.append(...c);return e};
  const close=el('button',{className:'closeP',type:'button',textContent:'✕ Close'});close.onclick=()=>{selId=null;render()};
  const crumb=el('div',{className:'crumb',textContent:path.slice(0,-1).map(x=>x.title).join(' › ')||'Top level'});
  const title=el('input',{id:'pT',value:n.title,placeholder:'Title'});
  title.oninput=()=>{if(title.value.trim()){n.title=title.value;save();render(true)}};
  const stSel=el('select',{id:'pS'});for(const k in ST)stSel.add(new Option(ST[k][0],k));stSel.value=n.status;
  stSel.onchange=()=>{setStatus(n,stSel.value);render()};
  const due=el('input',{id:'pD',type:'date',value:n.due||''});
  const start=el('input',{id:'pSt',type:'date',value:n.start||''});
  const days=el('input',{id:'pDays',type:'number',min:'1',step:'1',placeholder:'e.g. 2',value:n.days||''});
  const hint=el('div',{className:'hint'});
  const upd=()=>{hint.textContent='';if(n.dueManual){hint.append('Deadline set manually. ');if(n.start&&+n.days>0){const r=el('button',{type:'button',textContent:'Reset to start + days'});r.onclick=()=>{n.dueManual=false;recalc(n);due.value=n.due||'';save();upd();render(true)};hint.append(r)}}else if(n.start&&+n.days>0)hint.textContent='Deadline = start date + days'};
  const reflect=()=>{recalc(n);due.value=n.due||'';save();upd();render(true)};
  start.oninput=()=>{n.start=start.value;reflect()};
  days.oninput=()=>{n.days=days.value?Math.max(1,Math.floor(+days.value)):'';reflect()};
  due.oninput=()=>{n.due=due.value;n.dueManual=!!due.value&&true;if(!due.value)n.dueManual=false;save();upd();render(true)};
  upd();
  P.append(close,crumb,title,
    el('div',{className:'two'},el('div',{},el('label',{textContent:'Status'}),stSel),el('div',{},el('label',{textContent:'Start date'}),start)),
    el('div',{className:'two'},el('div',{},el('label',{textContent:'Work length (days)'}),days),el('div',{},el('label',{textContent:'Deadline'}),due)),hint);
  // progress
  if(n.kids.length){const s=stats(n);P.append(el('label',{textContent:'Progress'}),el('div',{className:'prog',textContent:s.d+' of '+s.t+' sub-targets done ('+Math.round(s.d/s.t*100)+'%)'}))}
  // skills
  const box=el('div',{id:'pSk',className:'chips'});const tags=new Set((n.tags||[]).filter(skName));
  const drawSk=()=>{box.textContent='';if(!data.skills.length){box.style.color='var(--mute)';box.textContent='No skills yet. Add one below.';return}box.style.color='';
    data.skills.forEach(k=>{const b=el('button',{type:'button',className:'chip',textContent:k.name});const on=tags.has(k.id);
      b.style.cssText=on?'background:var(--accent);color:#fff;font-size:13px;padding:3px 10px':'font-size:13px;padding:3px 10px';
      b.onclick=()=>{tags.has(k.id)?tags.delete(k.id):tags.add(k.id);n.tags=[...tags];save();drawSk();render(true)};box.append(b)})};
  drawSk();
  const nw=el('input',{id:'pNew',placeholder:'Add a new skill, press Enter',style:'margin-top:8px'});
  nw.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();const id=addSkill(nw.value);if(id){tags.add(id);n.tags=[...tags];nw.value='';save();drawSk();render(true)}}};
  P.append(el('label',{textContent:'Skills / tools needed'}),box,nw);
  // notes
  const ta=el('textarea',{id:'pN',value:n.note||'',placeholder:'Summary, details, links, anything about this target…'});
  ta.oninput=()=>{n.note=ta.value;save()};ta.onblur=()=>render(true);
  P.append(el('label',{textContent:'Details'}),ta);
  // sub-targets
  P.append(el('label',{textContent:'Sub-targets ('+n.kids.length+')'}));
  n.kids.forEach(k=>{const r=el('div',{className:'kidli'},el('span',{textContent:k.status==='done'?'✅':'○'}),el('span',{textContent:k.title,style:k.status==='done'?'text-decoration:line-through;color:var(--mute)':''}));r.onclick=()=>{selId=k.id;n.open=true;render()};P.append(r)});
  const add=el('button',{type:'button',textContent:'+ Add sub-target',style:'margin-top:6px'});add.onclick=()=>addKid(n);
  const del2=el('button',{type:'button',textContent:'Delete this target',style:'margin-top:6px;color:var(--blocked)'});del2.onclick=()=>del(n);
  P.append(add,el('div',{style:'margin-top:18px;border-top:1px solid var(--line);padding-top:12px'},del2));
}
async function addKid(n){const t=await ask('New sub-target under “'+n.title+'”',1);if(t){const k=mk(t);n.kids.push(k);n.open=true;selId=k.id;save();render()}}
function ask(m,input,def){return new Promise(res=>{const d=$('dAsk');$('aM').textContent=m;const i=$('aI');i.style.display=input?'':'none';i.value=def||'';d.onclose=()=>res(d.returnValue==='yes'?(input?i.value.trim():true):null);d.showModal();(input?i:d.querySelector('button.primary')).focus()})}
const alert2=m=>ask(m).then(()=>0);
async function del(n){const c=(function k(x){return x.kids.reduce((a,y)=>a+1+k(y),0)})(n);if(!await ask('Delete “'+n.title+'”'+(c?' and its '+c+' sub-target'+(c>1?'s':'')+'?':'?')))return;const r=find(data.items,n.id);if(selId===n.id||find([n],selId))selId=null;r.list.splice(r.list.indexOf(n),1);save();render()}
function move(n,d){const r=find(data.items,n.id),i=r.list.indexOf(n),q=$('q').value.trim().toLowerCase();let j=i+d;while(r.list[j]&&!matches(r.list[j],q,tab))j+=d; // step over rows hidden in this tab
  if(j<0||j>=r.list.length)return;r.list.splice(i,1);r.list.splice(j,0,n);save();render()}
function addSkill(name){name=name.trim();if(!name)return null;const ex=data.skills.find(k=>k.name.toLowerCase()===name.toLowerCase());if(ex)return ex.id;const k={id:uid(),name};data.skills.push(k);save();refreshFt();return k.id}
function refreshFt(){const el=$('ft'),v=el.value;el.textContent='';el.add(new Option('All skills',''));data.skills.slice().sort((a,b)=>a.name.localeCompare(b.name)).forEach(k=>el.add(new Option(k.name,k.id)));el.value=data.skills.some(k=>k.id===v)?v:''}
$('ft').onchange=()=>render();
// skills manager
function useCount(id){let c=0;(function w(a){a.forEach(n=>{if((n.tags||[]).includes(id))c++;w(n.kids)})})(data.items);return c}
function drawSk(){const box=$('skList');box.textContent='';
  if(!data.skills.length){const p=document.createElement('div');p.className='empty';p.style.padding='20px 0';p.textContent='No skills yet.';box.append(p)}
  data.skills.forEach(k=>{const r=document.createElement('div');r.className='skrow';const i=document.createElement('input');i.value=k.name;
    i.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();i.blur()}};
    i.onchange=()=>{const v=i.value.trim();if(!v||data.skills.some(o=>o!==k&&o.name.toLowerCase()===v.toLowerCase())){i.value=k.name;return}k.name=v;save();render()};
    const c=document.createElement('span');c.textContent=useCount(k.id)+' targets';
    const d=document.createElement('button');d.type='button';d.textContent='✕';d.title='Delete';
    d.onclick=async()=>{const u=useCount(k.id);if(!await ask('Delete skill “'+k.name+'”'+(u?' and remove it from '+u+' target'+(u>1?'s':'')+'?':'?')))return;
      data.skills=data.skills.filter(o=>o!==k);(function w(a){a.forEach(n=>{if(n.tags)n.tags=n.tags.filter(t=>t!==k.id);w(n.kids)})})(data.items);save();drawSk();render()};
    r.append(i,c,d);box.append(r)})}
$('sk').onclick=()=>{$('skNew').value='';drawSk();$('dSk').showModal()};
function addSk(){if(addSkill($('skNew').value)){$('skNew').value='';drawSk();render()}}
$('skAdd').onclick=addSk;$('skNew').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();addSk()}};
$('add').onclick=async()=>{const t=await ask('New target',1);if(t){data.items.push(mk(t));save();render()}};
$('q').oninput=()=>render();
document.querySelectorAll('dialog [data-cancel]').forEach(b=>b.onclick=()=>b.closest('dialog').close('cancel'));
$('pwOk').onclick=async()=>{
  if($('pwN').value.length<8)return $('pwE').textContent='New password must be at least 8 characters.';
  if($('pwN').value!==$('pwR').value)return $('pwE').textContent='The new passwords do not match.';
  const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({action:'password',current:$('pwC').value,new:$('pwN').value})});
  if(r.ok){$('pwC').value=$('pwN').value=$('pwR').value='';$('pwE').textContent='Password changed. Other devices will need to log in again.'}
  else{const j=await r.json().catch(()=>({}));$('pwE').textContent=j.error==='wrong'?'Current password is wrong.':'Could not change the password.'}};
// ---- deadline notifications
function dueLists(){const L={over:[],today:[],soon:[]};const t=todayStr();(function w(a,p){a.forEach(n=>{const path=[...p,n.title];if(n.status!=='done'&&n.due){const d=dayDiff(t,n.due);const it={n,path:path.join(' › '),d};if(d<0)L.over.push(it);else if(d===0)L.today.push(it);else if(d<=2)L.soon.push(it)}w(n.kids,path)})})(data.items,[]);return L}
function updateBell(){const L=dueLists(),c=L.over.length+L.today.length+L.soon.length;const b=$('bellN');b.textContent=c;b.style.display=c?'':'none';return{L,c}}
function drawNo(){const{L,c}=updateBell(),box=$('noList');box.textContent='';
  if(!c){box.innerHTML='<div class="ph">Nothing overdue or due in the next 2 days. 🎉</div>';return}
  [['Overdue',L.over,'var(--blocked)'],['Due today',L.today,'var(--hold)'],['Due in the next 2 days',L.soon,'var(--ink)']].forEach(([t,a,col])=>{if(!a.length)return;
    const h=document.createElement('h4');h.textContent=t+' ('+a.length+')';h.style.color=col;box.append(h);
    a.forEach(x=>{const d=document.createElement('div');d.className='ni';d.textContent=x.path;const sm=document.createElement('small');sm.textContent='  '+x.n.due+(x.d<0?' · '+(-x.d)+'d late':'');d.append(sm);
      d.onclick=()=>{selId=x.n.id;(function o(a){a.forEach(k=>{if(find(k.kids,x.n.id))k.open=true;o(k.kids)})})(data.items);$('dNo').close();render()};box.append(d)})})}
$('bell').onclick=()=>{drawNo();$('noPerm').style.display=('Notification' in window&&Notification.permission==='default')?'':'none';$('dNo').showModal()};
$('noPerm').onclick=async()=>{try{await Notification.requestPermission()}catch(e){}$('noPerm').style.display='none'};
function checkAlerts(){const{L,c}=updateBell();if(!c)return;const key='tt-alert-'+todayStr();let seen=false;try{seen=localStorage.getItem(key)}catch(e){}
  const txt=L.over.length+' overdue, '+L.today.length+' due today, '+L.soon.length+' due soon';
  if(!seen){$('bannerT').textContent='⏰ '+txt;$('banner').style.display='block';
    try{if('Notification' in window&&Notification.permission==='granted')new Notification('Target Tracker',{body:txt})}catch(e){}}}
$('bannerV').onclick=()=>{$('banner').style.display='none';drawNo();$('dNo').showModal()};
$('bannerX').onclick=()=>{$('banner').style.display='none';try{localStorage.setItem('tt-alert-'+todayStr(),'1')}catch(e){}};
// ---- email digest settings
let setLoaded=null;
async function showSettings(){
  $('mainView').style.display='none';$('settingsView').style.display='';location.hash='settings';
  const s=await fetch('api.php?settings=1').then(r=>r.json()).catch(()=>null);if(!s){$('locMsg').textContent='Could not load settings.';return}
  setLoaded=s;$('emA').value=s.email||'';$('emC').value=s.city;$('emK').value=s.country;$('emT').value=s.tz;$('emM').value=String(s.method);$('emF').checked=!!s.fajr;$('emI').checked=!!s.isha;$('smH').value=s.smtp_host||'';$('smP').value=s.smtp_port||465;$('smS').value=s.smtp_secure||'ssl';$('smU').value=s.smtp_user||'';$('smF').value=s.smtp_from||'';$('smW').value='';$('smW').placeholder=s.smtp_pass_set?'Saved. Type to replace.':'Enter your mailbox password';$('smMsg').textContent='';
  const u=new URL('digest.php',location.href);u.searchParams.set('key',s.key);$('emCron').textContent='curl -s "'+u.href+'" >/dev/null';
  $('locMsg').textContent='';$('emMsg').textContent='';$('pwE').textContent='';loadPrayer();loadBackups()}
function hideSettings(){$('settingsView').style.display='none';$('mainView').style.display='';history.replaceState(null,'',location.pathname+location.search)}
$('set').onclick=showSettings;$('setBack').onclick=hideSettings;
async function loadPrayer(){const box=$('prayer');box.textContent='';
  const r=await fetch('api.php?prayer=1');if(!r.ok){box.innerHTML='<div class="hint" style="grid-column:1/-1">Could not look up prayer times for this place. Check the city and country spelling.</div>';return false}
  const j=await r.json();const names={Fajr:'Fajr',Sunrise:'Sunrise',Dhuhr:'Dhuhr',Asr:'Asr',Maghrib:'Maghrib',Isha:'Isha'};
  Object.keys(names).forEach(k=>{const d=document.createElement('div');if(k==='Fajr'||k==='Isha')d.className='key';const sm=document.createElement('small');sm.textContent=names[k]+(k==='Fajr'?' · morning email':k==='Isha'?' · evening email':'');const b=document.createElement('b');b.textContent=j.timings[k];d.append(sm,b);box.append(d)});
  const f=document.createElement('div');f.className='hint';f.style.cssText='grid-column:1/-1;border:0;text-align:left';f.textContent='Today in '+j.city+', '+j.country+' ('+j.tz+'), '+j.date;box.append(f);return true}
const setBody=()=>({email:$('emA').value.trim(),city:$('emC').value.trim(),country:$('emK').value.trim(),tz:$('emT').value.trim(),method:+$('emM').value,fajr:$('emF').checked,isha:$('emI').checked,smtp_host:$('smH').value.trim(),smtp_port:+$('smP').value||465,smtp_secure:$('smS').value,smtp_user:$('smU').value.trim(),smtp_from:$('smF').value.trim(),smtp_pass:$('smW').value,
  placeChanged:!!setLoaded&&($('emC').value.trim()!==setLoaded.city||$('emK').value.trim()!==setLoaded.country||+$('emM').value!==+setLoaded.method)});
async function setSave(msgEl){const body=setBody();const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({action:'settings_save',...body})});
  if(r.ok){const s=await fetch('api.php?settings=1').then(x=>x.json());setLoaded=s;$('emT').value=s.tz;$('smW').value='';$('smW').placeholder=s.smtp_pass_set?'Saved. Type to replace.':'Enter your mailbox password';return true}
  const j=await r.json().catch(()=>({}));msgEl.textContent=j.error==='email'?'That email address looks wrong.':j.error==='tz'?'Unknown time zone. Use a name like Asia/Karachi.':j.error==='smtphost'?'The SMTP host looks wrong.':j.error==='smtpport'?'The SMTP port looks wrong.':j.error==='smtpfrom'?'The From address looks wrong.':j.error==='place'?'Could not find prayer times for that city and country. Check the spelling.':'Could not save.';return false}
$('locSave').onclick=async()=>{$('locMsg').textContent='Saving…';if(await setSave($('locMsg'))){$('locMsg').textContent='Saved.';loadPrayer()}};
$('emOk').onclick=async()=>{$('emMsg').textContent='Saving…';if(await setSave($('emMsg')))$('emMsg').textContent='Saved.'};
async function sendTest(){
  const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({action:'test_mail'})});const j=await r.json().catch(()=>({}));
  return r.ok&&j.ok?'Test email sent'+(j.via==='smtp'?' through your SMTP server':'')+'. Check your inbox (and spam).':j.error==='noemail'?'Enter your "Send digests to" email address first.':'Not sent: '+(j.error_text||'the server could not send the email.')};
$('emTest').onclick=async()=>{$('emMsg').textContent='Saving and sending…';if(!await setSave($('emMsg')))return;$('emMsg').textContent=await sendTest()};
$('smOk').onclick=async()=>{$('smMsg').textContent='Saving…';if(await setSave($('smMsg')))$('smMsg').textContent='Saved.'};
$('smTest').onclick=async()=>{$('smMsg').textContent='Saving and sending…';if(!await setSave($('smMsg')))return;$('smMsg').textContent=await sendTest()};
$('smClr').onclick=async()=>{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({action:'settings_save',...setBody(),smtp_pass:'',smtp_clear:true})});if(r.ok){const s=await fetch('api.php?settings=1').then(x=>x.json());setLoaded=s;$('smW').placeholder='Enter your mailbox password';$('smMsg').textContent='Saved password removed.'}};

// Save button, Ctrl/Cmd+S, 10-second safety sync, and a last save when the tab is hidden or closed
function saveNow(){clearTimeout(timer);clearTimeout(failTimer);if(dirty||!storageOK)flush();else setState('saved')}
$('saveBtn').onclick=saveNow;
addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();saveNow()}});
setInterval(()=>{if(dirty&&!saving)flush()},10000);
async function lastChance(){if(!dirty||saving)return;saving=true;dirty=false;firstDirty=0;const body=JSON.stringify({rev,data});keepLocal();
  try{const r=await fetch('api.php',{method:'POST',keepalive:body.length<60000,headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body});
    if(r.ok){const j=await r.json();rev=j.rev;lastSaved=new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});dropLocal();saving=false;setState('saved')}else{dirty=true;saving=false}}
  catch(e){dirty=true;saving=false}}
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')lastChance()});
addEventListener('pagehide',lastChance);
$('sbRetry').onclick=()=>{clearTimeout(failTimer);flush()};
$('sbReload').onclick=()=>location.reload();
// Unsaved work from an earlier failed save: offer to restore it
(function(){let u=null;try{u=JSON.parse(localStorage.getItem('tt-unsaved')||'null')}catch(e){}
  if(!u||!u.data||!Array.isArray(u.data.items))return;
  if(JSON.stringify(u.data)===JSON.stringify(data))return dropLocal();
  const when=new Date(u.t).toLocaleString();
  $('rbText').textContent='Found changes from '+when+' that were never saved to the server. Restore them?';$('restoreBanner').style.display='block';
  $('rbYes').onclick=()=>{data=u.data;if(!Array.isArray(data.skills))data.skills=[];$('restoreBanner').style.display='none';save();render()};
  $('rbNo').onclick=()=>{dropLocal();$('restoreBanner').style.display='none'}})();
// backups
async function loadBackups(){const box=$('bkList');box.textContent='Loading…';
  const j=await fetch('api.php?backups=1').then(r=>r.json()).catch(()=>null);if(!j){box.textContent='Could not load backups.';return}
  box.textContent='';const cur=document.createElement('div');cur.className='hint';cur.textContent='Current data: '+j.current_items+' items.';box.append(cur);
  if(!j.backups.length){const d=document.createElement('div');d.className='hint';d.textContent='No automatic backups yet. One is made when you start editing after at least 30 minutes.';box.append(d)}
  j.backups.slice(0,40).forEach(b=>{const r=document.createElement('div');r.className='skrow';const sp=document.createElement('span');sp.style.flex='1';sp.style.color='var(--ink)';sp.textContent=new Date(b.time*1000).toLocaleString()+' · '+b.items+' items';
    const bt=document.createElement('button');bt.type='button';bt.textContent='Restore';
    bt.onclick=async()=>{if(!await ask('Restore the backup from '+new Date(b.time*1000).toLocaleString()+' ('+b.items+' items)? Your current data is backed up first.'))return;
      const x=await post({action:'restore_backup',name:b.name});if(x.ok)location.reload();else alert2('Restore failed.')};
    r.append(sp,bt);box.append(r)})}
if(location.hash==='#settings')showSettings();
render();checkAlerts();setInterval(updateBell,60000);
</script>
</body>
</html>
