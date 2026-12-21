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
<?php if(!$authed): ?>
<style>body{display:grid;place-items:center;min-height:100vh;margin:0;background:#f6f5f2;font:15px system-ui}form{background:#fff;padding:28px;border-radius:12px;border:1px solid #e5e2db;width:300px}input,button{width:100%;padding:9px;margin-top:10px;border-radius:8px;border:1px solid #ccc;font:inherit}button{background:#2f5d50;color:#fff;border:0;cursor:pointer}.e{color:#c00;margin-top:8px}</style></head>
<body><form method="post"><b>🎯 Target Tracker</b><input type="password" name="password" placeholder="Password" autofocus required><label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-size:14px"><input type="checkbox" name="remember" value="1" checked style="width:auto;margin:0"> Keep me logged in on this device</label><button>Log in</button><?php if($err):?><div class="e"><?=htmlspecialchars($err)?></div><?php endif;?></form></body></html>
<?php exit; endif; ?>
<style>
:root{--bg:#f6f5f2;--card:#fff;--ink:#1f2328;--mute:#6b7280;--line:#e5e2db;--accent:#2f5d50;
--todo:#9ca3af;--doing:#2563eb;--blocked:#dc2626;--done:#16a34a;--hold:#d97706}
@media(prefers-color-scheme:dark){:root{--bg:#161715;--card:#202220;--ink:#ecebe6;--mute:#9a9a94;--line:#33352f;--accent:#6fb59f}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.45 system-ui,-apple-system,Segoe UI,sans-serif}
header{position:sticky;top:0;z-index:5;background:var(--bg);border-bottom:1px solid var(--line);padding:12px 16px}
.bar{max-width:900px;margin:auto;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
h1{font-size:18px;margin:0 8px 0 0}
input,select,textarea,button{font:inherit;color:inherit;background:var(--card);border:1px solid var(--line);border-radius:8px;padding:6px 10px}
button{cursor:pointer}button:hover{border-color:var(--accent)}
button.primary{background:var(--accent);color:#fff;border-color:var(--accent)}
#q{flex:1;min-width:140px}
main{max-width:900px;margin:16px auto;padding:0 16px 80px}
.summary{color:var(--mute);font-size:13px;margin-bottom:10px}
ul{list-style:none;margin:0;padding:0}
ul ul{margin-left:22px;border-left:2px solid var(--line);padding-left:10px}
.row{display:flex;align-items:center;gap:6px;background:var(--card);border:1px solid var(--line);border-radius:10px;padding:6px 8px;margin:5px 0}
.row:hover .acts{opacity:1}
.tw{width:22px;height:22px;padding:0;border:0;background:none;color:var(--mute)}
.dot{width:10px;height:10px;border-radius:50%;flex:none}
.title{flex:1;min-width:0;cursor:text;word-break:break-word}
.done .title{text-decoration:line-through;color:var(--mute)}
.title[contenteditable=true]{outline:2px solid var(--accent);border-radius:4px;padding:0 4px}
.st{font-size:12px;padding:2px 4px;border-radius:6px}
.prog{font-size:12px;color:var(--mute);white-space:nowrap}
.bar2{width:50px;height:5px;background:var(--line);border-radius:3px;overflow:hidden}
.bar2 i{display:block;height:100%;background:var(--done)}
.due{font-size:12px;color:var(--mute)}.due.late{color:var(--blocked);font-weight:600}
.acts{display:flex;gap:2px;opacity:.35;transition:.15s}
.acts button{border:0;background:none;padding:2px 6px;color:var(--mute)}
.acts button:hover{color:var(--accent)}
.note{margin:0 0 6px 30px;font-size:13px;color:var(--mute);white-space:pre-wrap}
.empty{text-align:center;color:var(--mute);padding:60px 0}
dialog{border:1px solid var(--line);border-radius:12px;background:var(--card);color:var(--ink);width:min(560px,92vw)}
dialog::backdrop{background:#0006}
dialog textarea{width:100%;height:220px;font-family:ui-monospace,monospace;font-size:13px}
dialog label{display:block;margin:8px 0 3px;font-size:13px;color:var(--mute)}
dialog input,dialog select{width:100%}
.dlgbtn{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}
</style>
</head>
<body>
<header><div class="bar">
<h1>🎯 Targets</h1>
<input id="q" placeholder="Search…">
<select id="f"><option value="">All statuses</option><option value="todo">Not started</option><option value="doing">In progress</option><option value="blocked">Blocked</option><option value="hold">On hold</option><option value="done">Done</option></select>
<button class="primary" id="add">+ Target</button>
<button id="imp">Import / Export</button>
<button id="pw">Password</button>
<a href="index.php?logout=1" style="color:var(--mute);font-size:13px">Log out</a>
</div></header>
<main><div class="summary" id="sum"></div><div id="tree"></div></main>

<dialog id="dEdit"><form method="dialog" id="fEdit">
<b>Details</b>
<label>Title</label><input id="eT">
<label>Status</label><select id="eS"></select>
<label>Due date</label><input type="date" id="eD">
<label>Notes</label><textarea id="eN" style="height:110px;font-family:inherit"></textarea>
<div class="dlgbtn"><button type="button" data-cancel>Cancel</button><button class="primary" id="eOk" value="ok">Save</button></div>
</form></dialog>

<dialog id="dPw"><form method="dialog" id="fPw"><b>Change password</b>
<label>Current password</label><input type="password" id="pwC" autocomplete="current-password">
<label>New password (min 8 characters)</label><input type="password" id="pwN" autocomplete="new-password">
<label>Repeat new password</label><input type="password" id="pwR" autocomplete="new-password">
<div id="pwE" style="color:var(--blocked);font-size:13px;margin-top:6px"></div>
<div class="dlgbtn"><button type="button" data-cancel>Cancel</button><button class="primary" id="pwOk" value="ok">Change</button></div></form></dialog>
<dialog id="dAsk"><form method="dialog"><div id="aM"></div><input id="aI" style="width:100%;margin-top:8px"><div class="dlgbtn"><button type="button" data-cancel>Cancel</button><button class="primary" value="yes">OK</button></div></form></dialog>
<dialog id="dIO"><b>Import / Export</b>
<label>Paste notepad text. Indent (tabs, spaces) or start lines with "-" to make sub-targets. Lines starting with a date or a heading with no dash become top-level.</label>
<textarea id="ioT" placeholder="Medsync365&#10;  - Revamp website&#10;     - Posts content sheet&#10;  - SEO report"></textarea>
<div class="dlgbtn"><button id="ioExp">Show JSON backup</button><button id="ioLoad">Load JSON backup</button><button class="primary" id="ioImp">Import text</button><button id="ioX">Close</button></div>
</dialog>

<script>window.__BOOT=<?=json_encode(['data'=>load_data($rev),'rev'=>$rev,'csrf'=>$_SESSION['csrf']],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE)?>;</script>
<script>
const ST={todo:['Not started','var(--todo)'],doing:['In progress','var(--doing)'],blocked:['Blocked','var(--blocked)'],hold:['On hold','var(--hold)'],done:['Done','var(--done)']};
const BOOT=window.__BOOT;
let data=BOOT.data;if(!data||!Array.isArray(data.items))data={items:[]};
let rev=BOOT.rev,storageOK=true,saveMsg='',timer=null,saving=false,dirty=false;
function save(){dirty=true;clearTimeout(timer);saveMsg='saving…';timer=setTimeout(flush,400)}
async function flush(){
  if(saving){timer=setTimeout(flush,300);return}
  saving=true;dirty=false;
  try{
    const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({rev,data})});
    if(r.status===401){location.reload();return}
    const j=await r.json();
    if(r.status===409){storageOK=false;saveMsg='conflict: changed on another device. Reload the page.';await alert2('This list was changed on another device or tab. The page will reload with the latest version.');location.reload();return}
    if(!r.ok)throw 0;
    rev=j.rev;storageOK=true;saveMsg='saved'
  }catch(e){storageOK=false;saveMsg='NOT saved, check connection'}
  saving=false;if(dirty)flush();else{const s=$('sum');if(s)render()}
}
addEventListener('beforeunload',e=>{if(dirty||saving){e.preventDefault();e.returnValue=''}});
const uid=()=>Math.random().toString(36).slice(2,10);
const mk=(t,p)=>({id:uid(),title:t,status:'todo',due:'',note:'',open:true,kids:[],...p});
const $=id=>document.getElementById(id);
function find(list,id,parent){for(const n of list){if(n.id===id)return{n,list,parent};const r=find(n.kids,id,n);if(r)return r}}
function stats(n){if(!n.kids.length)return{d:n.status==='done'?1:0,t:1};let d=0,t=0;n.kids.forEach(k=>{const s=stats(k);d+=s.d;t+=s.t});return{d,t}}
function matches(n,q,f){const self=(!q||n.title.toLowerCase().includes(q)||n.note.toLowerCase().includes(q))&&(!f||n.status===f);return self||n.kids.some(k=>matches(k,q,f))}
function render(){
  const q=$('q').value.trim().toLowerCase(),f=$('f').value,filt=q||f;
  const root=$('tree');root.textContent='';
  if(!data.items.length){root.innerHTML='<div class="empty">No targets yet. Click “+ Target” or import your notepad.</div>'}
  else root.appendChild(list(data.items,q,f,filt));
  let all=0,done=0,doing=0,blocked=0;(function w(a){a.forEach(n=>{all++;if(n.status==='done')done++;if(n.status==='doing')doing++;if(n.status==='blocked')blocked++;w(n.kids)})})(data.items);
  $('sum').textContent=`${all} items · ${done} done · ${doing} in progress · ${blocked} blocked`+(saveMsg?' · '+saveMsg:'');
}
function list(items,q,f,filt){
  const ul=document.createElement('ul');
  items.filter(n=>matches(n,q,f)).forEach(n=>{
    const li=document.createElement('li'),s=stats(n);
    const row=document.createElement('div');row.className='row'+(n.status==='done'?' done':'');
    const tw=document.createElement('button');tw.className='tw';tw.textContent=n.kids.length?(n.open||filt?'▾':'▸'):'·';
    tw.onclick=()=>{n.open=!n.open;save();render()};
    const dot=document.createElement('span');dot.className='dot';dot.style.background=ST[n.status][1];
    const t=document.createElement('span');t.className='title';t.textContent=n.title;
    t.ondblclick=()=>{t.contentEditable=true;t.focus();const r=document.createRange();r.selectNodeContents(t);getSelection().removeAllRanges();getSelection().addRange(r)};
    t.onblur=()=>{if(t.isContentEditable){t.contentEditable=false;n.title=t.textContent.trim()||n.title;save();render()}};
    t.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();t.blur()}};
    const sel=document.createElement('select');sel.className='st';
    for(const k in ST){const o=new Option(ST[k][0],k);o.selected=k===n.status;sel.add(o)}
    sel.onchange=()=>{n.status=sel.value;if(n.status==='done')(function a(x){x.kids.forEach(k=>{k.status='done';a(k)})})(n);save();render()};
    row.append(tw,dot,t);
    if(n.due){const d=document.createElement('span');d.className='due'+(n.due<new Date().toISOString().slice(0,10)&&n.status!=='done'?' late':'');d.textContent=n.due;row.append(d)}
    if(n.kids.length){const p=document.createElement('span');p.className='prog';p.textContent=s.d+'/'+s.t;const b=document.createElement('span');b.className='bar2';b.innerHTML='<i style="width:'+Math.round(s.d/s.t*100)+'%"></i>';row.append(p,b)}
    row.append(sel);
    const acts=document.createElement('div');acts.className='acts';
    [['＋','Add sub-target',()=>addKid(n)],['✎','Details',()=>edit(n)],['↑','Move up',()=>move(n,-1)],['↓','Move down',()=>move(n,1)],['✕','Delete',()=>del(n)]].forEach(([c,ti,fn])=>{const b=document.createElement('button');b.textContent=c;b.title=ti;b.onclick=fn;acts.append(b)});
    row.append(acts);li.append(row);
    if(n.note){const p=document.createElement('div');p.className='note';p.textContent=n.note;li.append(p)}
    if(n.kids.length&&(n.open||filt))li.append(list(n.kids,q,f,filt));
    ul.append(li)});
  return ul}
async function addKid(n){const t=await ask('New sub-target under “'+n.title+'”',1);if(t){n.kids.push(mk(t));n.open=true;save();render()}}
function ask(m,input,def){return new Promise(res=>{const d=$('dAsk');$('aM').textContent=m;const i=$('aI');i.style.display=input?'':'none';i.value=def||'';d.onclose=()=>res(d.returnValue==='yes'?(input?i.value.trim():true):null);d.showModal();if(input)i.focus()})}
const alert2=m=>ask(m).then(()=>0);
async function del(n){const c=(function k(x){return x.kids.reduce((a,y)=>a+1+k(y),0)})(n);if(!await ask('Delete “'+n.title+'”'+(c?' and its '+c+' sub-target'+(c>1?'s':'')+'?':'?')))return;const r=find(data.items,n.id);r.list.splice(r.list.indexOf(n),1);save();render()}
function move(n,d){const r=find(data.items,n.id),i=r.list.indexOf(n),j=i+d;if(j<0||j>=r.list.length)return;r.list.splice(i,1);r.list.splice(j,0,n);save();render()}
let cur;
function edit(n){cur=n;$('eT').value=n.title;$('eS').value=n.status;$('eD').value=n.due;$('eN').value=n.note;$('dEdit').showModal()}
$('eS').innerHTML=Object.entries(ST).map(([k,v])=>`<option value="${k}">${v[0]}</option>`).join('');
$('fEdit').onsubmit=e=>{if(e.submitter&&e.submitter.value==='ok'){cur.title=$('eT').value.trim()||cur.title;cur.status=$('eS').value;cur.due=$('eD').value;cur.note=$('eN').value;save();render()}};
$('add').onclick=async()=>{const t=await ask('New target',1);if(t){data.items.push(mk(t));save();render()}};
$('q').oninput=render;$('f').onchange=render;
$('imp').onclick=()=>{$('ioT').value='';$('dIO').showModal()};
$('ioX').onclick=()=>$('dIO').close();
$('ioExp').onclick=()=>{$('ioT').value=JSON.stringify(data,null,1)};
$('ioLoad').onclick=async()=>{let d;try{d=JSON.parse($('ioT').value);if(!Array.isArray(d.items))throw 0}catch(e){return alert2('That is not a valid backup. Paste the JSON backup first.')}if(await ask('Replace everything with this backup?')){data=d;save();render();$('dIO').close()}};
$('ioImp').onclick=()=>{
  const lines=$('ioT').value.split('\n').filter(l=>l.trim());const stack=[];let n=0;
  lines.forEach(l=>{const ind=l.match(/^[\t ]*/)[0].replace(/\t/g,'    ').length;const dash=/^\s*[-*•\/]+\s*/.test(l);
    let title=l.replace(/^[\s\-*•\/]+/,'').replace(/^\*+/,'').replace(/\*+$/,'').trim();if(!title)return;
    const lvl=ind+(dash?1:0);
    while(stack.length&&stack[stack.length-1].lvl>=lvl)stack.pop();
    const node=mk(title);(stack.length?stack[stack.length-1].node.kids:data.items).push(node);stack.push({lvl,node});n++});
  save();render();$('dIO').close();if(n)alert2(n+' items imported')};
document.querySelectorAll('dialog [data-cancel]').forEach(b=>b.onclick=()=>b.closest('dialog').close('cancel'));
$('pw').onclick=()=>{$('pwC').value=$('pwN').value=$('pwR').value='';$('pwE').textContent='';$('dPw').showModal()};
$('pwOk').onclick=async e=>{e.preventDefault();
  if($('pwN').value.length<8)return $('pwE').textContent='New password must be at least 8 characters.';
  if($('pwN').value!==$('pwR').value)return $('pwE').textContent='The new passwords do not match.';
  const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':BOOT.csrf},body:JSON.stringify({action:'password',current:$('pwC').value,new:$('pwN').value})});
  if(r.ok){$('dPw').close();alert2('Password changed. Other devices will need to log in again.')}
  else{const j=await r.json().catch(()=>({}));$('pwE').textContent=j.error==='wrong'?'Current password is wrong.':'Could not change the password.'}};
render();
</script>
</body>
</html>
