<?php
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function setting($k,$d=''){return Settings::get($k,$d);}
function cfg($k,$d=null){return $GLOBALS['CFG'][$k]??$d;}
// Public address of the app: Settings → Company → App address, else config.php "url", else the current host
function app_url(){static $u=null;if($u===null){try{$u=(string)setting('app_url');}catch(Throwable $e){$u='';}$u=rtrim($u?:(string)cfg('url',''),'/');}return $u;}
function base_url($p=''){
  $u=app_url();
  // No address saved: for visitors use the one an admin last opened, not the Host header they send
  if($u===''&&empty($_SESSION['uid']))$u=rtrim((string)setting('cron_url'),'/');
  if($u===''&&isset($_SERVER['HTTP_HOST'])){$u=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'?'https':'http').'://'.$_SERVER['HTTP_HOST'].rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/');}
  return $u.'/'.ltrim($p,'/');}
function url($r,$q=[]){return 'index.php?'.http_build_query(['r'=>$r]+$q);}
function redirect($u){header('Location: '.$u);exit;}
function back($fallback='index.php'){$r=(string)($_SERVER['HTTP_REFERER']??'');$p=parse_url($r);redirect(!empty($p['host'])&&strcasecmp($p['host'].(isset($p['port'])?':'.$p['port']:''),(string)($_SERVER['HTTP_HOST']??''))===0?$r:$fallback);}
function flash($msg=null,$type='ok'){
  if($msg===null){$f=$_SESSION['flash']??[];unset($_SESSION['flash']);return $f;}
  if(session_status()===PHP_SESSION_NONE&&PHP_SAPI!=='cli'&&!headers_sent())session_start();
  $_SESSION['flash'][]=[$type,$msg];}
// Slow work that the visitor does not have to wait for (e.g. asking GitHub for updates): runs after the page was sent
function after_response($f){register_shutdown_function(function()use($f){
  ignore_user_abort(true);if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
  if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();else{while(ob_get_level())ob_end_flush();flush();}
  try{$f();}catch(Throwable $e){logmsg('After page: '.$e->getMessage());}});}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(16));return $_SESSION['csrf'];}
function csrf_field(){return '<input type="hidden" name="_csrf" value="'.csrf().'">';}
function csrf_check(){
  $t=$_POST['_csrf']??$_SERVER['HTTP_X_CSRF']??'';
  if(!hash_equals(csrf(),(string)$t)){if(strpos($_SERVER['HTTP_ACCEPT']??'','text/html')===false||isset($_SERVER['HTTP_X_CSRF'])){http_response_code(419);exit('Session expired. Go back and refresh the page.');}PublicPage::gone('You were signed out for safety','This page was open for a long time. Your last change was not saved. Go back with your browser, reload the page and try again.',419,'index.php');}}
// Uploaded picture of a type Setu can show? (looks at the content, not the name)
function is_picture($f){$i=@getimagesize($f);return $i&&in_array($i[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true)&&$i[0]>0&&$i[0]<=8000&&$i[1]<=8000&&$i[0]*$i[1]<=40000000;}
// SVG with drawing elements only: no scripts, no event handlers, no links to other files
function is_safe_svg($f){
  $s=(string)@file_get_contents($f,false,null,0,2000001);if($s===''||strlen($s)>2000000||preg_match('~<!(?:ENTITY|DOCTYPE[^>]*\[)~i',$s))return false;
  $d=new DOMDocument();$o=libxml_use_internal_errors(true);$ok=$d->loadXML($s,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($o);
  if(!$ok||!$d->documentElement||strtolower($d->documentElement->localName)!=='svg')return false;
  foreach((new DOMXPath($d))->query('//*|//processing-instruction()') as $n){
    if(!$n instanceof DOMElement){if(strtolower($n->nodeName)!=='xml')return false;continue;}
    if(!in_array(strtolower($n->localName),['svg','g','path','rect','circle','ellipse','line','polyline','polygon','text','tspan','textpath','defs','title','desc','metadata','lineargradient','radialgradient','stop','clippath','mask','pattern','symbol','use','style','image','marker','switch','filter','feblend','fecolormatrix','fecomponenttransfer','fecomposite','feflood','fefunca','fefuncb','fefuncg','fefuncr','fegaussianblur','femerge','femergenode','femorphology','feoffset','feturbulence','fedropshadow','namedview','page','grid','rdf','work','format','type','license','permits','requires','creator','agent','date','perspective','path-effect'],true))return false;
    if(strtolower($n->localName)==='style'&&preg_match('~@import|expression\(|javascript:|url\(["\']?(?!["\']?#|data:image/)~i',preg_replace('/\s+/','',$n->textContent)))return false;
    foreach($n->attributes as $a){$k=strtolower($a->localName);$v=preg_replace('/[\s\x00-\x1f]+/','',$a->value);
      if(strncmp($k,'on',2)===0||preg_match('~javascript:|vbscript:|data:(?!image/(png|jpe?g|webp|gif);)~i',$v)||preg_match('~url\(["\']?(?!["\']?#|data:image/)~i',$v))return false;
      if(($k==='href'||$k==='src')&&$v!==''&&$v[0]!=='#'&&!preg_match('~^data:image/(png|jpe?g|webp|gif);base64,~i',$v))return false;}}
  return true;}
// Body of a webhook call; more than 2 MB is never a real one
function raw_body($max=2097152){if(stripos((string)($_SERVER['CONTENT_TYPE']??''),'multipart/form-data')===0)return '';if((int)($_SERVER['CONTENT_LENGTH']??0)>$max){http_response_code(413);exit('Too large');}$b=(string)file_get_contents('php://input',false,null,0,$max+1);if(strlen($b)>$max){http_response_code(413);exit('Too large');}return $b;}
// Query value as text; a list (?x[]=1) counts as empty
function qs_hex($k){$v=$_GET[$k]??'';return is_string($v)?preg_replace('/[^a-f0-9]/','',$v):'';}
// Posted value as one text; a list counts as empty
function post_str($k,$max=5000){$v=$_POST[$k]??'';return is_string($v)?mb_substr(trim($v),0,$max):'';}
function is_post(){return ($_SERVER['REQUEST_METHOD']??'')==='POST';}
function json_out($d,$code=200){http_response_code($code);header('Content-Type: application/json');echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function user(){static $u=false;if($u===false||($u&&($u['id']??0)!=($_SESSION['uid']??0)))$u=($_SESSION['uid']??null)?session_user():null;return $u;}
// The signed-in user, or null when the session is over: password changed since, 12 hours without use, or 7 days old
function session_user(){
  $u=DB::row('SELECT id,name,email,role,phone,password FROM users WHERE id=? AND active=1',[$_SESSION['uid']]);if(!$u)return null;
  $pf=pw_mark($u['password']);unset($u['password']);$t=time();
  if(!hash_equals($pf,(string)($_SESSION['pf']??$pf))||$t-(int)($_SESSION['at']??$t)>43200||$t-(int)($_SESSION['st']??$t)>604800){unset($_SESSION['uid'],$_SESSION['pf'],$_SESSION['at'],$_SESSION['st']);return null;}
  $_SESSION['pf']=$pf;$_SESSION['st']??=$t;if($t-(int)($_SESSION['at']??0)>60)$_SESSION['at']=$t;
  return $u;}
function pw_mark($hash){return substr(hash_hmac('sha256',(string)$hash,(string)cfg('app_key','')),0,20);}
// Why a new password is not good enough, '' when it is fine
function pw_weak($pw,$email='',$name=''){
  $l=mb_strtolower((string)$pw);if(strlen($l)<8)return 'The password must have at least 8 characters.';if(strlen($l)>200)return 'The password is too long.';
  $core=preg_replace('/[^a-z]+/','',strtr($l,['@'=>'a','0'=>'o','1'=>'i','3'=>'e','$'=>'s','5'=>'s']));$own=array_filter([mb_strtolower((string)$email),strtok(mb_strtolower((string)$email),'@'),str_replace(' ','',mb_strtolower((string)$name))],fn($x)=>strlen((string)$x)>3);
  $common=in_array($core,['password','passwordi','passwort','qwerty','qwertyuiop','admin','administrator','welcome','letmein','iloveyou','india','setu','setucrm','changeme','abc','abcd','abcdefgh','asdfghjkl','test','testtest','login','secret','hello','krishna','ganesh','user'],true)||preg_match('/^(.)\1+$/',$l)||(ctype_digit($l)&&strlen($l)<12)||preg_match('/^(passw[o0]rd|qwerty|admin|welcome|abcd?)[\d@!#.]*$/',$l);
  foreach($own as $x)if($l===$x||preg_match('/^'.preg_quote($x,'/').'[\d@!#._-]{0,4}$/',$l))$common=true;
  return $common?'This password is easy to guess. Use a longer one that does not contain your name, for example three unrelated words.':'';}
// Visitor address for rate limits (IPv6: the whole /64 network belongs to one visitor)
function ip_key(){$ip=(string)($_SERVER['REMOTE_ADDR']??'');$b=strpos($ip,':')!==false?@inet_pton($ip):false;if($b!==false&&strlen($b)===16&&strncmp($b,str_repeat("\0",10)."\xff\xff",12))$ip=inet_ntop(substr($b,0,8).str_repeat("\0",8)).'/64';return substr($ip,0,45);}
// Roles: super (everything incl. modules), admin (manager – everything except modules & super users), sales (own + unassigned leads, appointments)
function roles(){return ['super'=>['Super admin','purple','Full control: modules, all settings, every user and every lead.'],'admin'=>['Admin / Manager','blue','Runs the team: all leads, map searches, automations, messages and settings. Cannot switch modules or manage super admins.'],'sales'=>['Sales person','green','Works their own leads and unassigned leads, books appointments, logs calls and notes.']];}
function role(){return user()['role']??'sales';}
function is_super(){return role()==='super';}
function can($p){$r=role();if($r==='super')return true;if($r==='admin')return !in_array($p,['modules','super_users'],true);return in_array($p,['dashboard','leads','appointments','account'],true);}
// Modules: CRM is always on; Prospecting can be switched off by a super admin
function modules(){return ['crm'=>['Leads & customers','Leads with a board, enquiries from forms and ads, your own fields, appointments with Google Calendar, automations, WhatsApp, email and AI calls.','users','green',true],'prospecting'=>['Find customers','Search Google Maps, check websites and Google profiles, write audit reports and proposals, and send them by email and WhatsApp.','map','orange',false]];}
function mod($m){return $m==='crm'||setting('mod_'.$m,'1')==='1';}
// Columns of the business and lead lists: everything a row shows, without the big texts (Maps data, audit) that make a list slow
function lead_cols($a='l'){return $a.'.'.implode(','.$a.'.',['id','campaign_id','position','name','contact_name','category','city','phone','phone_source','email','website','rating','reviews','web_score','map_score','stage','progress','progress_msg','last_error','email_status','wa_status','replied_at','replied_via','last_activity','created_at','is_lead','source','source_detail','service','deal_value','status','tags','follow_up_at','assigned_to','lead_at','industry_id','price','price_yearly','proposal_id','report_design']);}
// One page of ids in list order, and the number of all matches: [ids, total, page count]. A text search has to read every row, so it is done once and not twice
function lead_page($where,$a,$order,$per,$pg,$search=false){
  $n=$search?null:(int)DB::val("SELECT COUNT(*) FROM leads l WHERE $where",$a);$of=($pg-1)*$per;
  $ids=array_column(DB::all("SELECT l.id FROM leads l WHERE $where ORDER BY $order".($search?'':" LIMIT $per OFFSET $of"),$a),'id');
  if($search){$n=count($ids);$ids=array_slice($ids,$of,$per);}
  return [$ids?implode(',',array_map('intval',$ids)):'0',$n,max(1,(int)ceil($n/$per))];}
// SQL filter so sales people only see their own + unassigned leads
function scope($a='l'){return role()==='sales'?' AND ('.$a.'.assigned_to='.(int)user()['id'].' OR '.$a.'.assigned_to IS NULL)':'';}
function lead_ok($l){return $l&&(role()!=='sales'||($l['is_lead']&&(!$l['assigned_to']||(int)$l['assigned_to']===(int)user()['id'])));}
function rbadge($r){$a=roles()[$r]??[ucfirst((string)$r),'gray'];return '<span class="bdg bdg-'.$a[1].'">'.e($a[0]).'</span>';}
// Google Fonts that never hold up the page. In the app the list of font files is kept in the browser for a week, so only the first page asks for it
function fonts_kept($u='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Inter+Tight:wght@600;700;800&display=swap'){
  return "<script data-f>(function(u){var d=document,h=d.head,k='setu-fonts',c;function el(t,o){var x=d.createElement(t);for(var i in o)x[i]=o[i];h.appendChild(x);return x}try{c=JSON.parse(localStorage.getItem(k))}catch(e){}if(c&&c.u===u&&Date.now()-c.t<6048e5){el('style',{textContent:c.c});return}el('link',{rel:'preconnect',href:'https://fonts.gstatic.com',crossOrigin:'anonymous'});el('link',{rel:'stylesheet',crossOrigin:'anonymous',href:u,onload:function(){try{var s=[].map.call(this.sheet.cssRules,function(r){return r.cssText}).join('');if(s)localStorage.setItem(k,JSON.stringify({u:u,t:Date.now(),c:s}))}catch(e){}}})})(".json_encode($u,JSON_UNESCAPED_SLASHES).")</script>";}
// The same for pages that are opened once (report, proposal, booking): the text shows at once, the fonts follow
function fonts_async($html){return preg_replace_callback('~<link\b[^>]*href="(https://fonts\.googleapis\.com/css2[^"]*)"[^>]*>~',fn($m)=>'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="'.$m[1].'" media="print" onload="this.media=\'all\'"><noscript><link rel="stylesheet" href="'.$m[1].'"></noscript>',$html)??$html;}
// Stat card used across pages
function kpi($label,$value,$ic,$c,$foot='',$href=''){return '<'.($href?'a href="'.e($href).'"':'div').' class="stat st-'.$c.'"><span class="st-i">'.icon($ic).'</span><span class="st-l">'.e($label).'</span><b class="st-v">'.$value.'</b>'.($foot!==''?'<small class="st-f">'.$foot.'</small>':'').'</'.($href?'a':'div').'>';}
// How audit reports reach the business: link (web page), pdf (attachment) or both
function report_mode(){$m=setting('report_delivery','both');return in_array($m,['link','pdf','both'],true)?$m:'both';}
function denied($msg='You do not have access to that page.'){flash($msg,'err');redirect(url('dashboard'));}
// Number with separators: 17,28,000 for Indian rupees, 1,728,000 otherwise
function nf($n,$dec=0){$s=number_format((float)$n,$dec,'.',',');if(setting('currency','INR')!=='INR'||abs((float)$n)<99999.5)return $s;
  [$i,$d]=array_pad(explode('.',str_replace(',','',$s)),2,'');$g=$i[0]==='-'?'-':'';$i=ltrim($i,'-');return $g.preg_replace('/\B(?=(\d{2})+$)/',',',substr($i,0,-3)).','.substr($i,-3).($d!==''?'.'.$d:'');}
// Your LinkedIn page from the company profile: full address, or '' when it is empty or not a LinkedIn address
function linkedin_url($u=null){$u=trim((string)($u??setting('company_linkedin')));if($u==='')return '';if(!preg_match('~^https?://~i',$u))$u='https://'.ltrim($u,'/');
  return preg_match('~^https?://(?:[a-z0-9-]+\.)?linkedin\.com/((?:in|company|school|showcase)/[^/?#\s"<>]+)~i',$u,$m)?'https://www.linkedin.com/'.$m[1].'/':'';}
// The same without https://www. for print
function linkedin_short(){return preg_replace('~^https://www\.|/$~','',linkedin_url());}
// Ready link for a contact line, '' when there is none. $print = show the address (PDF)
function linkedin_link($print=false,$style='color:inherit'){$u=linkedin_url();return $u===''?'':'<a href="'.e($u).'" style="'.$style.'"'.($print?'':' target="_blank" rel="noopener"').'>'.e($print?linkedin_short():'LinkedIn').'</a>';}
// A yearly price as you want it shown (page Prices): "₹72,000 a year" or "₹6,000 a month"
function price_monthly(){return setting('price_period','year')==='month';}
function price_yearly($v){return price_monthly()?money(round($v/12)).' a month':money($v).' a year';}
function money($n,$dec=0){return setting('currency_symbol','₹').nf($n,$dec);}
function ago($ts){
  if(!$ts)return '—';
  $d=time()-strtotime($ts);
  if($d<60)return 'just now';
  if($d<3600)return floor($d/60).'m ago';
  if($d<86400)return floor($d/3600).'h ago';
  if($d<604800)return floor($d/86400).'d ago';
  return date('d M Y',strtotime($ts));}
function jd($s){$d=json_decode((string)$s,true);return is_array($d)?$d:[];}
function je($d){return json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
function tpl($s,$vars){$s=preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i',fn($m)=>array_key_exists($m[1],$vars)?(string)$vars[$m[1]]:$m[0],(string)$s);$c=(string)setting('company_name');return $c!==''?str_replace([$c.' from '.$c,$c."\n".$c],$c,$s):$s;} // no sender name set: the company is not named twice
function token($n=20){return bin2hex(random_bytes($n));}
function logmsg($msg){@file_put_contents(STORAGE.'/logs/app-'.date('Y-m').'-'.substr(hash('sha256','log'.cfg('app_key','')),0,10).'.log','['.date('Y-m-d H:i:s').'] '.$msg."\n",FILE_APPEND);}
function event($lead,$type,$msg,$channel=null,$meta=null){
  DB::insert('events',['lead_id'=>(int)$lead,'type'=>$type,'channel'=>$channel,'message'=>mb_substr($msg,0,1000),'meta'=>$meta?je($meta):null]);
  DB::q('UPDATE leads SET last_activity=NOW() WHERE id=?',[(int)$lead]);}
function stage($lead,$s,$msg=null){DB::update('leads',['stage'=>$s],'id=?',[(int)$lead]);if($msg)event($lead,'stage',$msg,null,['stage'=>$s]);}
function stages(){return ['new'=>['New','gray'],'queued'=>['Queued','blue'],'auditing'=>['Auditing','blue'],'reporting'=>['Writing report','purple'],'report_ready'=>['Report ready','gold'],'contacting'=>['Sending','blue'],'contacted'=>['Contacted','teal'],'opened'=>['Opened','teal'],'replied'=>['Replied','green'],'won'=>['Won','green'],'lost'=>['Not interested','red'],'failed'=>['Failed','red'],'skipped'=>['Skipped','gray']];}
function badge($s){$a=stages()[$s]??[ucfirst((string)$s),'gray'];return '<span class="bdg bdg-'.$a[1].'">'.e($a[0]).'</span>';}
function cbadge($s){$m=['searching'=>['Searching','blue'],'ready'=>['Ready','green'],'error'=>['Error','red'],'stopped'=>['Stopped','gray']];$a=$m[$s]??[ucfirst($s),'gray'];return '<span class="bdg bdg-'.$a[1].'">'.e($a[0]).'</span>';}
function chbadge($s){$m=['sent'=>'teal','delivered'=>'teal','read'=>'green','opened'=>'green','failed'=>'red','manual'=>'gold','queued'=>'blue'];return $s?'<span class="bdg bdg-'.($m[$s]??'gray').'">'.e(stname($s)).'</span>':'<span class="muted">—</span>';}
// Readable names of channels and of states that come from the database or a phone provider
function chname($c){return ['whatsapp'=>'WhatsApp','email'=>'Email','auto'=>'Automation','call'=>'Phone call','other'=>'Other'][$c]??ucfirst((string)$c);}
function pl($n,$one,$many=null){return nf($n).' '.((int)$n===1?$one:($many??$one.'s'));}
function stname($s){return ['done'=>'Finished','completed'=>'Finished','ended'=>'Finished','in-progress'=>'In progress','no_show'=>'No-show','manual'=>'Sent by hand','queued'=>'Ready to send'][$s]??ucfirst(str_replace(['_','-'],' ',(string)$s));}
function phone_norm($p){
  $p=trim((string)$p);
  if($p==='')return '';
  $plus=$p[0]==='+';
  $d=preg_replace('/\D+/','',$p);
  if($d==='')return '';
  $cc=preg_replace('/\D+/','',setting('default_country_code','91'));
  if($plus)return $d;
  if(strncmp($d,'00',2)===0)return substr($d,2);
  $d=ltrim($d,'0');
  if(strlen($d)<=10)return $cc.$d;
  return $d;}
// A normal internet address? false for private, loopback, link-local, metadata, shared, test and multicast ranges, also when wrapped in IPv6
function ip_public($ip){
  $b=@inet_pton((string)$ip);if($b===false||!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return false;
  if(strlen($b)===16)return (ord($b[0])&0xE0)===0x20&&!in_array(substr($b,0,2),["\x20\x02","\x3f\xff"],true)&&!in_array(substr($b,0,4),["\x20\x01\x00\x00","\x20\x01\x0d\xb8"],true); // 2000::/3 without 6to4, Teredo and documentation
  $n=ip2long($ip);foreach([['100.64.0.0',10],['192.0.0.0',24],['192.0.2.0',24],['192.88.99.0',24],['198.18.0.0',15],['198.51.100.0',24],['203.0.113.0',24],['224.0.0.0',3]] as [$r,$m])if($n>>(32-$m)===ip2long($r)>>(32-$m))return false;
  return true;}
// Public IP for a URL's host, or null when it must not be opened (SSRF guard). Websites use the normal web ports; $anyPort for addresses an admin typed in
function public_ip($url,$anyPort=false){
  $url=(string)$url;if(!preg_match('~^https?://(\[[0-9a-f:.]+\]|[a-z0-9._-]+)(?::(\d{1,5}))?(?=[/?#]|$)~i',$url,$m)||preg_match('~[\s\\\\\x00-\x1f]~',$url))return null;
  if(!$anyPort&&($m[2]??'')!==''&&!in_array((int)$m[2],[80,443,8080,8443],true))return null;
  $h=trim($m[1],'[]');$ips=filter_var($h,FILTER_VALIDATE_IP)?[$h]:(@gethostbynamel($h)?:[]);
  foreach($ips as $ip)if(ip_public($ip))return $ip;
  return null;}
// CURLOPT_RESOLVE list that ties a request to the checked IP (no second DNS answer); null = not allowed.
// An own server in the local network (e.g. a self-hosted AI) can be allowed in config.php: 'allow_private_hosts'=>['10.0.0.5','ai.local']
function net_pin($url,$anyPort=false){
  $p=parse_url((string)$url);$h=strtolower($p['host']??'');if($anyPort&&$h!==''&&in_array(trim($h,'[]'),(array)cfg('allow_private_hosts',[]),true)&&preg_match('~^https?://[^/?#@\\\\]+([/?#]|$)~i',(string)$url))return [];
  $ip=public_ip($url,$anyPort);if(!$ip)return null;
  return [$p['host'].':'.($p['port']??(strtolower($p['scheme'])==='https'?443:80)).':'.(strpos($ip,':')!==false?'['.$ip.']':$ip)];}
// Only http(s) links are ever printed into href attributes
// Simple per-key rate limit (public forms, booking, login): false when more than $max hits within $min minutes
// (counted first, then compared: many requests at the same moment cannot slip through)
function throttle($key,$max,$min=15){$k=substr($key,0,45);DB::q('INSERT INTO login_fails (ip,n,last) VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE n=IF(last<NOW()-INTERVAL '.(int)$min.' MINUTE,1,n+1),last=IF(last<NOW()-INTERVAL '.(int)$min.' MINUTE,NOW(),last)',[$k]);return (int)DB::val('SELECT n FROM login_fails WHERE ip=?',[$k])<=$max;}
// Check many links at once (parallel). Returns url => true when the page opens. Missing pages (404/410),
// dead domains, server errors and "page not found" pages count as broken; 401/403/429 (bot blocking) count as working.
function links_ok($urls){
  $urls=array_values(array_unique(array_filter(array_map('trim',(array)$urls))));$out=[];$todo=$urls;
  // Redirects are followed here, one round each, so that every address is checked before it is opened
  for($round=0;$todo&&$round<7;$round++){$mh=curl_multi_init();$hs=[];$buf=[];$next=[];
  foreach($todo as $i=>$u){
    if(($pin=net_pin($u))===null){$out[$urls[$i]]=false;continue;}
    $buf[$i]='';$ch=curl_init($u);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_RESOLVE=>$pin,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_ENCODING=>'',CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',CURLOPT_HTTPHEADER=>['Accept: text/html,application/xhtml+xml,application/pdf;q=0.9,*/*;q=0.8','Accept-Language: en'],
      CURLOPT_WRITEFUNCTION=>function($c,$d)use(&$buf,$i){$buf[$i].=$d;return strlen($buf[$i])>60000?0:strlen($d);}]);
    curl_multi_add_handle($mh,$ch);$hs[$i]=$ch;}
  do{$st=curl_multi_exec($mh,$run);if($run)curl_multi_select($mh,1);}while($run&&$st===CURLM_OK);
  foreach($hs as $i=>$ch){
    $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$b=$buf[$i];$to=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL);
    if($to!==''&&$code>=300&&$code<400&&$round<6){$next[$i]=$to;curl_multi_remove_handle($mh,$ch);curl_close($ch);continue;}
    $soft=preg_match('~<title[^>]*>[^<]{0,120}(404|not found|page (?:does not|doesn.t) exist|page unavailable|no longer available)~i',$b);
    $out[$urls[$i]]=(($code>=200&&$code<400)&&!$soft)||in_array($code,[401,403,429],true);
    curl_multi_remove_handle($mh,$ch);curl_close($ch);}
  curl_multi_close($mh);$todo=$next;}
  return $out;}
function safe_url($u){$u=trim((string)$u);return preg_match('~^https?://~i',$u)?$u:'#';}
function http($url,$o=[]){
  // Fetching a third-party website (audits, contact scan) or an address typed in by an admin ('any' = any port): every hop must resolve to a public IP; DNS is pinned per hop
  if(!empty($o['public'])){
    $any=$o['public']==='any';unset($o['public']);$t=0;$o+=['max'=>20000000];
    for($i=0;$i<6;$i++){
      $pin=net_pin($url,$any);if($pin===null)return ['code'=>0,'body'=>'','error'=>'Blocked: not a public web address','url'=>$url,'location'=>'','length'=>0,'aborted'=>false,'time'=>$t,'ttfb'=>0,'size'=>0,'type'=>''];
      $r=http($url,$o+['follow'=>false,'resolve'=>$pin]);$t+=$r['time'];
      if($r['code']<300||$r['code']>=400||!$r['location'])break;
      $to=Scraper::abs($r['location'],$url)?:$r['location'];
      // Like a browser: after 301–303 the data is not sent again; keys are never passed on to another host
      $same=strcasecmp((string)parse_url($to,PHP_URL_HOST),(string)parse_url($url,PHP_URL_HOST))===0&&(stripos($to,'https:')===0||stripos($url,'https:')!==0);
      if(isset($o['json'])||isset($o['body'])){if($r['code']<307)unset($o['json'],$o['body'],$o['method']);elseif(!$same)break;}
      if(!$same)unset($o['headers']);
      $url=$to;}
    $r['time']=$t;return $r;}
  $ch=curl_init($url);
  $h=$o['headers']??[];
  $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>$o['follow']??true,CURLOPT_MAXREDIRS=>5,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_TIMEOUT=>$o['timeout']??30,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_ENCODING=>'',CURLOPT_USERAGENT=>$o['ua']??'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',CURLOPT_SSL_VERIFYPEER=>$o['verify']??true];
  if(isset($o['json'])){$o['body']=je($o['json']);$h[]='Content-Type: application/json';}
  if(isset($o['body'])){$opt[CURLOPT_POSTFIELDS]=$o['body'];$opt[CURLOPT_CUSTOMREQUEST]=$o['method']??'POST';}
  elseif(isset($o['method']))$opt[CURLOPT_CUSTOMREQUEST]=$o['method'];
  if(!empty($o['nobody']))$opt[CURLOPT_NOBODY]=true;
  if(!empty($o['resolve']))$opt[CURLOPT_RESOLVE]=$o['resolve'];
  // Heartbeat while waiting (e.g. slow AI): the callable returns true to cancel the request (the XFERINFO constant needs PHP 8.2+)
  if(!empty($o['tick'])){$tk=$o['tick'];$opt[CURLOPT_NOPROGRESS]=false;$opt[defined('CURLOPT_XFERINFOFUNCTION')?CURLOPT_XFERINFOFUNCTION:CURLOPT_PROGRESSFUNCTION]=fn($c,$a,$b,$x,$y)=>$tk()?1:0;}
  if(isset($o['max'])){$max=$o['max'];$buf='';$opt[CURLOPT_WRITEFUNCTION]=function($c,$d)use(&$buf,$max){$buf.=$d;return strlen($buf)>$max?0:strlen($d);};}
  $opt[CURLOPT_HTTPHEADER]=$h;
  curl_setopt_array($ch,$opt);
  $body=curl_exec($ch);
  if(isset($o['max']))$body=$buf;
  $i=curl_getinfo($ch);
  $en=curl_errno($ch);$err=$en&&!(isset($o['max'])&&$en===CURLE_WRITE_ERROR)?curl_error($ch):'';
  curl_close($ch);
  return ['code'=>(int)$i['http_code'],'body'=>(string)$body,'error'=>$err,'url'=>$i['url'],'location'=>(string)($i['redirect_url']??''),'length'=>(int)($i['download_content_length']??0),'aborted'=>$en===CURLE_ABORTED_BY_CALLBACK,'time'=>$i['total_time'],'ttfb'=>$i['starttransfer_time'],'size'=>strlen((string)$body),'type'=>(string)$i['content_type']];}
function http_json($url,$o=[]){$r=http($url,$o);$r['data']=json_decode($r['body'],true);return $r;}
function icon($n,$c=''){
  static $I=['dots'=>'<circle cx="5" cy="12" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="19" cy="12" r="1.3"/>','sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>','moon'=>'<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>','grid'=>'<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>','search'=>'<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>','users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>','file'=>'<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M16 13H8M16 17H8M10 9H8"/>','msg'=>'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>','sliders'=>'<path d="M20 7h-9M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/>','spark'=>'<path d="M9.94 15.5A2 2 0 0 0 8.5 14.06l-6.14-1.58a.5.5 0 0 1 0-.96L8.5 9.94A2 2 0 0 0 9.94 8.5l1.58-6.14a.5.5 0 0 1 .96 0L14.06 8.5a2 2 0 0 0 1.44 1.44l6.14 1.58a.5.5 0 0 1 0 .96L15.5 14.06a2 2 0 0 0-1.44 1.44l-1.58 6.14a.5.5 0 0 1-.96 0z"/>','refresh'=>'<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8M21 3v5h-5M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16M8 16H3v5"/>','logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>','play'=>'<path d="M6 3l14 9-14 9z"/>','mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>','phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>','globe'=>'<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/>','pin'=>'<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>','star'=>'<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>','plus'=>'<path d="M5 12h14M12 5v14"/>','trash'=>'<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>','edit'=>'<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>','download'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>','eye'=>'<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>','check'=>'<path d="M20 6 9 17l-5-5"/>','x'=>'<path d="M18 6 6 18M6 6l12 12"/>','menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>','wa'=>'<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>','clock'=>'<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>','list'=>'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>','book'=>'<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>','copy'=>'<rect x="8" y="8" width="14" height="14" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>','zap'=>'<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>','send'=>'<path d="m22 2-7 20-4-9-9-4ZM22 2 11 13"/>','upload'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>','activity'=>'<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>','link'=>'<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>','alert'=>'<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3ZM12 9v4M12 17h.01"/>','user'=>'<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>','cal'=>'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>','bot'=>'<rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4M8 16h.01M16 16h.01"/>','plug'=>'<path d="M12 22v-5M9 8V2M15 8V2M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>','db'=>'<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5M3 12a9 3 0 0 0 18 0"/>','map'=>'<path d="M14.1 6 9 3 3 6v15l6-3 5.1 3 5.9-3V3z"/><path d="M9 3v15M15 6v15"/>','target'=>'<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>','kanban'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 7v7M12 7v4M16 7v9"/>','stop'=>'<rect x="5" y="5" width="14" height="14" rx="2"/>','mic'=>'<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M19 10v1a7 7 0 0 1-14 0v-1M12 18v4"/>','image'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>','filter'=>'<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>','tag'=>'<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r="1.5"/>','shield'=>'<path d="M20 13c0 5-3.5 7.5-7.7 9a1 1 0 0 1-.7 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/>','share'=>'<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>','layers'=>'<path d="m12 2 10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5"/>'];
  return '<svg class="ic '.$c.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.($I[$n]??'').'</svg>';}
function require_login(){if(!user()){redirect('index.php?r=login');}}
function lead_vars($lead,$extra=[]){
  $r=DB::row('SELECT token FROM reports WHERE lead_id=? ORDER BY id DESC LIMIT 1',[$lead['id']]);
  $cn=($lead['contact_name']??'')?:'Sir/Madam';
  return $extra+(isset($extra['package_price'])?[]:Price::vars($lead))+['contact_name'=>$cn,'first_name'=>explode(' ',$cn)[0],'booking_link'=>Booking::link($lead),'service'=>$lead['service']??'','status'=>crm_statuses()[$lead['status']??'new'][0]??'','business_name'=>$lead['name'],'category'=>$lead['category'],'address'=>$lead['address'],'city'=>$lead['city']?:'','phone'=>$lead['phone'],'email'=>$lead['email'],'website'=>$lead['website'],'rating'=>$lead['rating'],'reviews'=>$lead['reviews'],'keyword'=>$lead['keyword']??'','agency_name'=>setting('company_name'),'agency_phone'=>setting('company_phone'),'agency_email'=>setting('company_email'),'agency_website'=>setting('company_website'),'agency_linkedin'=>linkedin_url(),'agency_address'=>setting('company_address'),'sender_name'=>setting('sender_name',setting('company_name')),'report_link'=>$r?base_url('report.php?t='.$r['token']):'','currency'=>setting('currency','INR'),'currency_symbol'=>setting('currency_symbol','₹')];}
function crm_statuses(){return ['new'=>['New','blue'],'contacted'=>['Contacted','teal'],'qualified'=>['Qualified','purple'],'meeting'=>['Meeting booked','orange'],'proposal'=>['Proposal sent','gold'],'won'=>['Won','green'],'lost'=>['Lost','red']];}
function sbadge($s){$a=crm_statuses()[$s]??[ucfirst((string)$s),'gray'];return '<span class="bdg bdg-'.$a[1].'">'.e($a[0]).'</span>';}
function lead_sources(){return ['maps'=>['Google Maps','orange','map'],'manual'=>['Manual','gray','edit'],'website'=>['Website form','blue','globe'],'facebook'=>['Meta / Facebook ads','purple','target'],'google'=>['Google Ads','green','zap'],'webhook'=>['Webhook / API','teal','plug'],'import'=>['CSV import','gray','upload'],'booking'=>['Booking page','orange','cal']];}
function srcbadge($s){$a=lead_sources()[$s]??[ucfirst((string)$s),'gray','link'];return '<span class="src-b src-'.$a[1].'">'.icon($a[2]).e($a[0]).'</span>';}
function pbar($pct,$msg=''){$pct=(int)$pct;return '<div class="pb" title="'.e($msg).'"><i style="width:'.$pct.'%"></i></div><small class="pbm">'.$pct.'% · '.e(mb_strimwidth($msg,0,46,'…')).'</small>';}
// "Send pitch" window (own function, so its variables stay separate from the page)
function pitch_window($pitchLead=null,$campaignId=0){ob_start();require APP.'/views/pitch.php';return ob_get_clean();}
// Report design chooser with small pictures. $keep adds "keep as it is"
function design_picker($form,$sel='',$keep=false,$name='design'){
  [$P,$A]=ReportTheme::pair();$w='#fff';$g='#CBD5E1';
  $art=['bold'=>"<rect width='96' height='60' fill='$P'/><path d='M76 -4V34a17 17 0 1 1-17-17' fill='none' stroke='$A' stroke-width='6'/><rect x='9' y='12' width='24' height='6' rx='2' fill='$w'/><rect x='9' y='22' width='16' height='6' rx='2' fill='$w'/><circle cx='59' cy='34' r='5' fill='$w'/>",
   'classic'=>"<rect width='40' height='60' fill='$P'/><rect x='6' y='22' width='24' height='5' fill='$w'/><rect x='6' y='31' width='16' height='3' fill='$A'/><rect x='48' y='12' width='40' height='8' rx='2' fill='#FCA5A5'/><rect x='48' y='25' width='40' height='8' rx='2' fill='#FCD34D'/><rect x='48' y='38' width='40' height='8' rx='2' fill='#86EFAC'/>",
   'magazine'=>"<rect x='26' width='44' height='60' fill='$w' stroke='$g'/><rect x='31' y='8' width='32' height='5' fill='$P'/><rect x='31' y='16' width='24' height='5' fill='$P'/><rect x='31' y='25' width='10' height='1.5' fill='$A'/><rect x='31' y='31' width='15' height='2' fill='$g'/><rect x='31' y='36' width='15' height='2' fill='$g'/><rect x='31' y='41' width='15' height='2' fill='$g'/><rect x='50' y='31' width='14' height='21' fill='$A'/>",
   'dashboard'=>"<rect width='96' height='60' fill='#F1F5F9'/><circle cx='20' cy='22' r='11' fill='none' stroke='#10B981' stroke-width='5'/><rect x='40' y='10' width='22' height='24' rx='3' fill='#EF4444'/><rect x='67' y='10' width='22' height='24' rx='3' fill='#F59E0B'/><rect x='9' y='48' width='8' height='6' fill='#3B82F6'/><rect x='21' y='42' width='8' height='12' fill='#3B82F6'/><rect x='33' y='40' width='56' height='14' rx='3' fill='#3B82F6'/>",
   'simple'=>"<rect x='32' y='2' width='32' height='56' rx='5' fill='$w' stroke='$P' stroke-width='2'/><circle cx='48' cy='17' r='7' fill='$A'/><rect x='38' y='29' width='20' height='4' rx='2' fill='$P'/><rect x='38' y='37' width='20' height='3' rx='1.5' fill='$g'/><rect x='38' y='46' width='20' height='6' rx='3' fill='#10B981'/>"];
  $o='<div class="dsp">'.($keep?'<label><input type="radio" name="'.$name.'" value="" form="'.$form.'" checked><span><i class="dsp-k">'.icon('check').'</i><b>Keep as it is</b><small>Your default or the design already chosen</small></span></label>':'');
  foreach(ReportData::designs() as $k=>[$lb,$ds])$o.='<label><input type="radio" name="'.$name.'" value="'.$k.'" form="'.$form.'" '.(!$keep&&$sel===$k?'checked':'').'><span><svg viewBox="0 0 96 60" aria-hidden="true">'.($art[$k]??(PrivateDesign::all()[$k]['icon']??'')).'</svg><b>'.e($lb).'</b><small>'.e($ds).'</small></span></label>';
  return $o.'</div>';}
// Settings hub: top module tabs → left menu items [key,label,icon,url]. Pages like AI, Templates, Team, Usage, Updates live here too.
function settings_map(){
  $s=fn($t)=>url('settings',['tab'=>$t]);$pro=mod('prospecting');$set=can('settings');
  $m=['company'=>['Company','Logo, contact, colours','grid','indigo',[['company','Company details','grid',$s('company')],['branding','Colours & fonts','image',$s('branding')]]],
  'connect'=>['Connections','Maps, AI, email, chat','plug','green',[['data','Google Maps','map',$s('data')],['ai','AI','spark',url('ai')],['email','Email','mail',$s('email')],['whatsapp','WhatsApp','wa',$s('whatsapp')],['voice','AI phone calls','mic',$s('voice')],['mcp','MCP for AI tools','link',url('mcp')]]],
  'sending'=>['Reports & sending','Audits and rules','send','orange',[['pdf','Audit reports','file',$s('pdf')],['outreach','Sending rules','send',$s('outreach')]]],
  'crm'=>['Leads & calendar','Forms, fields, meetings','users','teal',[['capture','Forms & ads','plug',$s('capture')],['fields','Extra lead fields','list',$s('fields')],['appointments','Meetings & calendar','cal',$s('appointments')]]],
  'system'=>['Team & system','Users, updates, costs','shield','violet',[['team','Team','shield',url('team')],['modules','Modules','layers',url('modules')],['updates','Updates','refresh',url('updates')],['usage','API costs','activity',url('usage')],['scheduler','Background work','zap',$s('scheduler')]]]];
  $ok=fn($i)=>$i[0]==='team'?can('team'):($i[0]==='modules'?is_super():$set&&($pro||!in_array($i[0],['mcp','pdf','outreach'],true)));
  foreach($m as $g=>$x){$m[$g][4]=array_values(array_filter($x[4],$ok));if(!$m[$g][4])unset($m[$g]);}
  return $m;}
// Opens the settings shell (top tabs + left menu). Close with settings_end().
function settings_start($key){
  $M=settings_map();$grp=array_key_first($M);foreach($M as $g=>$x)foreach($x[4] as $i)if($i[0]===$key)$grp=$g;$nu=!empty(jd(setting('update_cache'))['available']);
  $o='<div class="mtabs">';foreach($M as $g=>[$lb,$ds,$ic,$c,$items])$o.='<a href="'.e($items[0][3]).'" class="c-'.$c.($grp===$g?' on':'').'"><span class="hi">'.icon($ic).'</span><span>'.e($lb).($g==='system'&&$nu?' <i class="ndot" title="Update available"></i>':'').'<small>'.e($ds).'</small></span></a>';
  $o.='</div>';if(count($M[$grp][4])===1)return $o.'<div><div class="col">';
  $o.='<div class="sl"><nav class="snav"><div class="ng2">'.e($M[$grp][0]).'</div>';foreach($M[$grp][4] as [$k,$lb,$ic,$u])$o.='<a href="'.e($u).'" class="'.($k===$key?'on':'').'">'.icon($ic).'<span>'.e($lb).'</span>'.($k==='updates'&&$nu?'<i class="ndot"></i>':'').'</a>';
  return $o.'</nav><div class="col">';}
function settings_end(){return '</div></div>';}
// Pages that belong together and share one menu entry: tabs at the top of each of them
function page_group($r){
  $G=['prospects'=>[['prospects','All businesses','db'],['reports','Audit reports','file'],['outbox','WhatsApp to send','wa']],'prices'=>[['prices','Prices','tag'],['proposals','Proposals','layers'],['industries','Industries','grid'],['templates','Messages','msg']]];
  foreach($G as $g=>$it)if(in_array($r,array_column($it,0),true))return [$g,array_values(array_filter($it,fn($x)=>$x[0]!=='templates'||can('templates')))];
  return null;}
function page_tabs($r){$g=page_group($r);if(!$g)return '';$o='<nav class="gt">';
  foreach($g[1] as [$k,$lb,$ic]){$n=$k==='outbox'?(int)DB::val("SELECT COUNT(*) FROM messages WHERE channel='whatsapp' AND direction='out' AND status='queued'"):0;$o.='<a href="'.e(url($k)).'" class="'.($k===$r?'on':'').'">'.icon($ic).e($lb).($n?'<em>'.$n.'</em>':'').'</a>';}
  return $o.'</nav>';}
