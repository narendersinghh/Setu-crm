<?php
// Connect an AI tool with its address and one click on "Allow" (OAuth 2.1 as the MCP standard asks: PKCE, registration by the tool, rotating refresh tokens).
// One file answers everything, oauth.php: GET = Allow screen, POST = the click, a registration (JSON) or a token request (grant_type)
final class McpLogin{
  const CODE=300;const ACCESS=28800;const REFRESH=7776000;const GRACE=60;
  // Websites of well-known AI tools; every other website gets a warning on the Allow screen
  const KNOWN=['claude.ai','claude.com','chatgpt.com','chat.openai.com','cursor.com','www.cursor.com','vscode.dev','insiders.vscode.dev'];

  // ---------- Addresses ----------
  // The address the tool really used, so that all answers fit together
  static function base(){
    $h=(string)($_SERVER['HTTP_HOST']??'');if(!preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::\d+)?$/i',$h))return base_url();
    $s=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https'?'https':'http';
    return $s.'://'.$h.preg_replace('~/\.well-known$~','',rtrim(str_replace('\\','/',dirname((string)$_SERVER['SCRIPT_NAME'])),'/'));}
  static function challenge($bad=false){return 'WWW-Authenticate: Bearer resource_metadata="'.self::base().'/oauth.php?meta=oauth-protected-resource"'.($bad?', error="invalid_token"':'');}
  private static function meta($m){
    $b=self::base();
    if($m==='oauth-protected-resource')return ['resource'=>$b.'/mcp.php','authorization_servers'=>[$b],'scopes_supported'=>['read','create'],'bearer_methods_supported'=>['header'],'resource_name'=>'Setu'];
    if($m==='oauth-authorization-server'||$m==='openid-configuration')return ['issuer'=>$b,'authorization_endpoint'=>$b.'/oauth.php','token_endpoint'=>$b.'/oauth.php','registration_endpoint'=>$b.'/oauth.php','response_types_supported'=>['code'],'response_modes_supported'=>['query'],'grant_types_supported'=>['authorization_code','refresh_token'],'token_endpoint_auth_methods_supported'=>['none'],'code_challenge_methods_supported'=>['S256'],'scopes_supported'=>['read','create'],'authorization_response_iss_parameter_supported'=>true];
    return null;}

  // ---------- Transport ----------
  static function serve(){
    $post=is_post();$m=$_GET['meta']??null;
    if($m!==null){$d=is_string($m)?self::meta($m):null;self::json($d?:['error'=>'not_found'],$d?200:404);}
    if(($_SERVER['REQUEST_METHOD']??'')==='OPTIONS')self::json(null,204);
    if($post&&stripos((string)($_SERVER['CONTENT_TYPE']??''),'application/json')===0)self::register();
    if($post&&isset($_POST['grant_type']))self::token();
    self::screen($post);}
  // Answers for tools, not for people: no session, no cookie, readable from any website because nothing in them depends on a sign-in
  private static function json($d,$code=200){
    if(session_status()===PHP_SESSION_ACTIVE){if(($_COOKIE[session_name()]??'')!==session_id())session_destroy();else session_write_close();}
    header_remove('Set-Cookie');http_response_code($code);
    header('Access-Control-Allow-Origin: *');header('Access-Control-Allow-Methods: GET, POST, OPTIONS');header('Access-Control-Allow-Headers: Content-Type, Authorization, MCP-Protocol-Version');
    header('Cache-Control: no-store');header('Pragma: no-cache');header('X-Robots-Tag: noindex');
    if($d!==null){header('Content-Type: application/json');echo json_encode($d,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);}
    exit;}
  private static function fail($e,$text,$code=400){self::json(['error'=>$e,'error_description'=>$text],$code);}

  // ---------- The tool introduces itself ----------
  private static function loopback($u){return ($u['scheme']??'')==='http'&&in_array(strtolower($u['host']??''),['localhost','127.0.0.1','[::1]'],true);}
  // https websites, programs on the same computer, and app links such as cursor://
  private static function uriOk($v){
    if(!is_string($v)||strlen($v)>500||preg_match('/[\x00-\x20\x7f-\xff"\'<>\\\\]/',$v)||strpos($v,'#')!==false)return false;
    $u=parse_url($v);if(!$u||empty($u['scheme'])||isset($u['user'])||isset($u['pass']))return false;
    $s=strtolower($u['scheme']);if($s==='https')return !empty($u['host']);if($s==='http')return self::loopback($u);
    return (bool)preg_match('/^[a-z][a-z0-9.+-]{2,40}$/',$s)&&!in_array($s,['javascript','data','vbscript','file','blob','about','view-source','ftp','ws','wss','mailto','tel','sms','intent','filesystem'],true);}
  private static function register(){
    if(!throttle('mcpr:'.ip_key(),30,15))self::fail('temporarily_unavailable','Too many registrations. Try again in 15 minutes.',429);
    $q=json_decode(raw_body(20000),true);$r=is_array($q)?($q['redirect_uris']??null):null;
    if(!is_array($r)||!$r||count($r)>10||count(array_filter($r,[self::class,'uriOk']))!==count($r))self::fail('invalid_redirect_uri','redirect_uris must be https addresses, addresses on this computer or app links.');
    $n=is_string($q['client_name']??null)?$q['client_name']:'';$n=trim(mb_substr(preg_replace('/[\p{C}\s]+/u',' ',mb_scrub($n)),0,60));
    $id='setu-'.bin2hex(random_bytes(12));$r=array_values($r);
    DB::q('DELETE FROM mcp_clients WHERE seen_at<NOW()-INTERVAL 100 DAY AND id NOT IN (SELECT client_id FROM api_keys WHERE client_id IS NOT NULL)');
    DB::q('INSERT INTO mcp_clients (id,name,redirects,seen_at) VALUES (?,?,?,NOW())',[$id,$n,je($r)]);
    self::json(['client_id'=>$id,'client_id_issued_at'=>time(),'client_name'=>$n,'redirect_uris'=>$r,'grant_types'=>['authorization_code','refresh_token'],'response_types'=>['code'],'token_endpoint_auth_method'=>'none'],201);}
  // The address to go back to must be one the tool registered. A program on this computer may use another port each time
  private static function match($v,$list){
    if(!self::uriOk($v))return false;if(in_array($v,$list,true))return true;
    $u=parse_url($v);if(!self::loopback($u))return false;
    $k=fn($x)=>[strtolower($x['host']),$x['path']??'/',$x['query']??''];
    foreach($list as $x){$x=parse_url($x);if($x&&self::loopback($x)&&$k($x)===$k($u))return true;}
    return false;}

  // ---------- The Allow screen ----------
  private static function screen($post){
    $q=$_GET;if($post){parse_str(substr(post_str('q',6000),0,6000),$q);}
    $q=array_map(fn($v)=>is_string($v)?$v:'',$q);$g=fn($k)=>$q[$k]??'';
    header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex');
    $c=$g('client_id')!==''&&strlen($g('client_id'))<=40?DB::row('SELECT * FROM mcp_clients WHERE id=?',[$g('client_id')]):null;
    if(!$c)self::page('This link does not work','Open your AI tool and connect Setu again from there. If that does not help, remove Setu in the tool and add it once more.');
    $to=$g('redirect_uri');if(!self::match($to,jd($c['redirects'])))self::page('This link does not work','The AI tool sent an address that it did not register. Nothing was connected.');
    $u=parse_url($to);$s=strtolower($u['scheme']);$lo=self::loopback($u);$host=strtolower($u['host']??'');$odd=$s==='https'&&!in_array($host,self::KNOWN,true);
    $back=function($p)use($to,$g,$odd,$post){
      // Without a click nobody is sent to a website Setu does not know
      if($odd&&!$post)self::page('This link does not work','The AI tool sent an incomplete request. Nothing was connected.');
      $p+=($g('state')!==''?['state'=>$g('state')]:[])+['iss'=>self::base()];
      header('Location: '.$to.(strpos($to,'?')===false?'?':'&').http_build_query($p),true,303);exit;};
    if($g('response_type')!=='code')$back(['error'=>'unsupported_response_type']);
    if($g('code_challenge_method')!=='S256'||!preg_match('/^[A-Za-z0-9_-]{43}$/',$g('code_challenge')))$back(['error'=>'invalid_request','error_description'=>'PKCE with S256 is required']);
    if($g('resource')!==''&&!self::ours($g('resource')))$back(['error'=>'invalid_target']);
    // Not signed in yet: sign in first, then come back here
    if(!user()){if($post)self::page('You were signed out','Open your AI tool and connect Setu again from there.');$_SESSION['go']=['oauth.php?'.http_build_query($q),time()];redirect('index.php?r=login');}
    if(!can('settings'))self::page('You cannot connect AI tools','Only an admin can do this. Ask the person who manages Setu for you.');
    if($post){
      csrf_check();
      if(post_str('ok')!=='1')$back(['error'=>'access_denied']);
      $code='setu_c_'.bin2hex(random_bytes(32));
      self::put($code,'code',null,self::CODE,['c'=>$c['id'],'u'=>(int)user()['id'],'r'=>$to,'h'=>$g('code_challenge'),'s'=>post_str('send')==='1'?'read,create,send':'read,create']);
      DB::q('UPDATE mcp_clients SET seen_at=NOW() WHERE id=?',[$c['id']]);
      $back(['code'=>$code]);}
    // The browser may follow the click only to this tool
    header(str_replace(["form-action 'self'","frame-ancestors 'self'"],["form-action 'self' ".($s==='https'?'https://'.$host.(isset($u['port'])?':'.$u['port']:''):$s.':'),"frame-ancestors 'none'"],self::csp()));
    header('X-Frame-Options: DENY');
    self::show(['name'=>$c['name']?:'An AI tool','where'=>$lo?'a program on this computer':($s==='https'?$host:'the app “'.$s.'” on this computer'),'odd'=>$odd,'q'=>http_build_query($q)]);}
  private static function csp(){foreach(headers_list() as $h)if(stripos($h,'Content-Security-Policy:')===0)return $h;return "Content-Security-Policy: form-action 'self'; frame-ancestors 'self'";}
  private static function ours($v){$n=fn($x)=>rtrim(preg_replace('~^(https?://[^/?#]+).*~i','$1',$x),'/');return strcasecmp($n($v),$n(self::base()))===0;}
  private static function page($t,$x){http_response_code(400);PublicPage::gone($t,$x,400,'index.php');exit;}
  private static function show($W){$bare=true;$title='Connect '.$W['name'];$subtitle='';$active='oauth';ob_start();require APP.'/views/allow.php';$content=ob_get_clean();require APP.'/views/layout.php';exit;}

  // ---------- Tokens ----------
  private static function put($t,$kind,$key,$sec,$data=null){DB::q('INSERT INTO mcp_tokens (hash,kind,key_id,data,expires_at) VALUES (?,?,?,?,NOW()+INTERVAL '.(int)$sec.' SECOND)',[hash('sha256',$t),$kind,$key,$data===null?null:je($data)]);}
  private static function drop($key){DB::q('DELETE FROM mcp_tokens WHERE key_id=?',[$key]);DB::q('DELETE FROM api_keys WHERE id=? AND client_id IS NOT NULL',[$key]);}
  private static function pair($key,$scopes){
    $a='setu_a_'.bin2hex(random_bytes(32));$r='setu_r_'.bin2hex(random_bytes(32));
    self::put($a,'access',$key,self::ACCESS);self::put($r,'refresh',$key,self::REFRESH);
    DB::q('DELETE FROM mcp_tokens WHERE expires_at<NOW()');
    self::json(['access_token'=>$a,'token_type'=>'Bearer','expires_in'=>self::ACCESS,'refresh_token'=>$r,'scope'=>str_replace(',',' ',$scopes)]);}
  private static function owner($uid){$u=DB::row('SELECT id,role,active FROM users WHERE id=?',[(int)$uid]);return $u&&$u['active']&&in_array($u['role'],['super','admin'],true);}
  private static function token(){
    if(!throttle('mcpo:'.ip_key(),200,15))self::fail('temporarily_unavailable','Too many requests. Try again in 15 minutes.',429);
    $cid=post_str('client_id',60)?:(string)($_SERVER['PHP_AUTH_USER']??'');$g=post_str('grant_type',40);$no='This sign-in is not valid any more. Connect again.';
    if(!DB::val('SELECT id FROM mcp_clients WHERE id=?',[$cid]))self::fail('invalid_client','Unknown client. Register again.',401);
    if(post_str('resource')!==''&&!self::ours(post_str('resource')))self::fail('invalid_target','This is not the address of this Setu.');
    if($g==='authorization_code'){
      $h=hash('sha256',post_str('code',200));$t=DB::row("SELECT * FROM mcp_tokens WHERE hash=? AND kind='code' AND expires_at>NOW()",[$h]);$d=$t?jd($t['data']):[];
      if(!$t||($d['c']??'')!==$cid)self::fail('invalid_grant',$no);
      // A code works once. Used a second time, somebody may have copied it: the connection is closed
      if(DB::q('UPDATE mcp_tokens SET used_at=NOW() WHERE hash=? AND used_at IS NULL',[$h])->rowCount()!==1){if($t['key_id'])self::drop($t['key_id']);self::fail('invalid_grant',$no);}
      $v=post_str('code_verifier',200);
      if($d['r']!==post_str('redirect_uri',500)||!preg_match('/^[A-Za-z0-9._~-]{43,128}$/',$v)||!hash_equals($d['h'],rtrim(strtr(base64_encode(hash('sha256',$v,true)),'+/','-_'),'='))||!self::owner($d['u']))self::fail('invalid_grant',$no);
      // The same tool connected again replaces its old connection
      foreach(DB::all('SELECT id FROM api_keys WHERE client_id=? AND user_id=?',[$cid,$d['u']]) as $o)self::drop($o['id']);
      $k=DB::insert('api_keys',['name'=>DB::val('SELECT name FROM mcp_clients WHERE id=?',[$cid])?:'AI tool','hash'=>hash('sha256',random_bytes(32)),'hint'=>'','scopes'=>$d['s'],'user_id'=>$d['u'],'client_id'=>$cid]);
      DB::q('UPDATE mcp_tokens SET key_id=? WHERE hash=?',[$k,$h]);
      self::pair($k,$d['s']);}
    if($g==='refresh_token'){
      $h=hash('sha256',post_str('refresh_token',200));
      $t=DB::row("SELECT t.key_id,t.used_at,t.used_at<NOW()-INTERVAL ".self::GRACE." SECOND late,k.scopes,k.user_id FROM mcp_tokens t JOIN api_keys k ON k.id=t.key_id WHERE t.hash=? AND t.kind='refresh' AND t.expires_at>NOW() AND k.client_id=?",[$h,$cid]);
      if(!$t||!self::owner($t['user_id']))self::fail('invalid_grant',$no);
      // Two windows of one tool may renew in the same minute; later use of an old token means it was copied
      if($t['late']){self::drop($t['key_id']);self::fail('invalid_grant',$no);}
      DB::q('UPDATE mcp_tokens SET used_at=NOW() WHERE hash=? AND used_at IS NULL',[$h]);
      DB::q('UPDATE mcp_clients SET seen_at=NOW() WHERE id=?',[$cid]);
      self::pair($t['key_id'],$t['scopes']);}
    self::fail('unsupported_grant_type','Use authorization_code or refresh_token.');}
  // The connection behind a token, for Mcp::auth()
  static function find($t){return DB::row("SELECT k.*,u.active,u.role FROM mcp_tokens t JOIN api_keys k ON k.id=t.key_id LEFT JOIN users u ON u.id=k.user_id WHERE t.hash=? AND t.kind='access' AND t.expires_at>NOW()",[hash('sha256',$t)]);}
  static function forget($key){DB::q('DELETE FROM mcp_tokens WHERE key_id=?',[(int)$key]);}
}
