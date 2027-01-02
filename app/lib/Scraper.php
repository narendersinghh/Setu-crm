<?php
final class Scraper{
  static function norm($u){
    $u=trim((string)$u);
    if($u==='')return '';
    if(!preg_match('~^https?://~i',$u))$u='http://'.$u;
    return $u;}
  static function fetch($u){return http(self::norm($u),['timeout'=>25,'max'=>3000000,'public'=>true]);}
  // Open a business website. Google often lists an address that is dead only with (or without) "www.": then the other one is tried.
  // 'dead' = the listed address that does not open although the website itself works
  static function open($u){
    $r=self::fetch($u);if($r['code']!==0)return $r;
    if(preg_match('/^Operation timed out/i',(string)$r['error']))return self::fetch($u); // slow: one more try, another spelling of the address does not help
    $v=preg_replace_callback('~^(https?://)(www\.)?~i',fn($m)=>$m[1].(empty($m[2])?'www.':''),self::norm($u),1);
    $x=self::fetch($v);if($x['code']<200||$x['code']>=400||$x['body']==='')return $r;
    // Only a short problem? Then the listed address is fine
    $r=self::fetch($u);if($r['code']!==0)return $r;
    return $x+['dead'=>(string)parse_url(self::norm($u),PHP_URL_HOST)];}
  // The page a hosting company shows before a website is built, or an empty folder
  static function placeholder($html){
    if(strlen($html)>40000)return false;
    $t=preg_match('~<title[^>]*>(.*?)</title>~is',$html,$m)?trim(html_entity_decode(strip_tags($m[1]))):'';$x=trim(preg_replace('/\s+/',' ',strip_tags(preg_replace('~<(script|style)[^>]*>.*?</\1>~is',' ',$html))));
    return (bool)preg_match('~^(Index of /|Welcome to nginx|Apache2? .*Default Page|Test Page for |Site is created successfully|IIS Windows Server|Default Web Site Page|Domain Default page|Plesk .*default)~i',$t)
      ||(strlen($x)<3000&&preg_match('~the site is created successfully|This is the default index\.html|You Are All Set to Go! All you have to do now is upload|^It works!$|there is no website configured at this address~i',$x));}
  // Find phones, emails and social links on a website (home + contact page)
  static function contacts($site){
    $res=['phones'=>[],'emails'=>[],'socials'=>[],'whatsapp'=>''];
    // A Facebook, YouTube, map or directory page belongs to somebody else: its email and phone are not those of the business
    $own='~^(?:https?:)?(?://)?(?:[\w-]+\.)*(?:youtube|youtu|google|facebook|fb|instagram|linkedin|twitter|x|wa|whatsapp|justdial|practo|indiamart|sulekha|linktr)\.(?:com|be|me|in|ee)(?:[/?:]|$)~i';
    if(preg_match($own,trim((string)$site)))return ($p=Social::page($site))?['socials'=>[$p[0]=>$p[1]]]+$res:$res;
    $r=self::open($site);if(preg_match($own,(string)$r['url']))return $res;
    if($r['code']<200||$r['code']>=400||$r['body']==='')return $res;
    $pages=[$r['body']];
    if(preg_match_all('~<a\b[^>]*href=["\']([^"\']*(?:contact|reach|about)[^"\']*)["\']~i',$r['body'],$m)){
      $links=[];
      foreach($m[1] as $x){$link=self::abs(html_entity_decode($x),$r['url']);if($link&&!preg_match('~\.(css|js|png|jpe?g|svg|webp|pdf)(\?|$)~i',$link)&&parse_url($link,PHP_URL_HOST)===parse_url($r['url'],PHP_URL_HOST))$links[]=$link;}
      $best=array_values(array_filter($links,fn($x)=>stripos($x,'contact')!==false))[0]??$links[0]??'';
      if($best){$c=self::fetch($best);if($c['code']===200)$pages[]=$c['body'];}}
    foreach($pages as $h)self::extract($h,$res);
    $res['phones']=array_values(array_unique($res['phones']));
    $res['emails']=array_values(array_unique($res['emails']));
    $res['socials']=array_unique($res['socials']);
    return $res;}
  static function extract($h,&$res){
    if(preg_match_all('~href=["\']tel:([^"\']+)["\']~i',$h,$m))foreach($m[1] as $p){$p=urldecode($p);if(strlen(preg_replace('/\D/','',$p))>=8)$res['phones'][]=trim($p);}
    if(preg_match('~(?:wa\.me/|api\.whatsapp\.com/send\?phone=|whatsapp://send\?phone=)\+?(\d{8,15})~i',$h,$m)){$res['whatsapp']=$m[1];$res['phones'][]='+'.$m[1];}
    $text=html_entity_decode(strip_tags(preg_replace('~<(script|style)[^>]*>.*?</\1>~is',' ',$h)));
    if(!$res['phones']&&preg_match_all('~(?<![\d/])(\+?\d{1,3}[\s.-]?)?(\(?\d{2,5}\)?[\s.-]?)\d{3,5}[\s.-]?\d{3,5}(?![\d/])~',$text,$m)){
      foreach($m[0] as $p){$d=preg_replace('/\D/','',$p);if(strlen($d)>=10&&strlen($d)<=13&&!preg_match('/^(19|20)\d{6}$/',$d))$res['phones'][]=trim($p);}}
    $res['phones']=array_slice($res['phones'],0,5);
    if(preg_match_all('~mailto:([^"\'?\s>]+)~i',$h,$m))foreach($m[1] as $x)$res['emails'][]=strtolower(urldecode($x));
    if(preg_match_all('~[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,10}~i',$text.' '.$h,$m))foreach($m[0] as $x)$res['emails'][]=strtolower($x);
    $res['emails']=array_values(array_filter(array_unique($res['emails']),fn($x)=>filter_var($x,FILTER_VALIDATE_EMAIL)&&!preg_match('~\.(png|jpe?g|gif|webp|svg|css|js)$|example\.|sentry|wixpress|domain\.com|yourdomain|email\.com|@2x|godaddy|mysite\.com|@google\.com|hugedomains~i',$x)));
    foreach(['facebook'=>'facebook\.com','instagram'=>'instagram\.com','linkedin'=>'linkedin\.com','youtube'=>'youtube\.com','twitter'=>'(?:twitter|x)\.com'] as $k=>$p)if(empty($res['socials'][$k])&&preg_match('~https?://(?:www\.)?'.$p.'/[^"\'\s<>]+~i',$h,$m)&&!preg_match('~sharer|share\?|intent/~i',$m[0]))$res['socials'][$k]=$m[0];}
  static function abs($href,$base){
    $href=trim((string)$href);
    // Empty, #anchor and every non-web link (mailto:, tel:, whatsapp:, sms:, javascript: …)
    if($href===''||$href[0]==='#'||preg_match('~^(?!https?:)[a-z][a-z0-9+.-]*:~i',$href))return '';
    if(preg_match('~^https?://~i',$href))return $href;
    $b=parse_url($base);if(empty($b['host']))return '';
    $root=$b['scheme'].'://'.$b['host'].(isset($b['port'])?':'.$b['port']:'');$path=$b['path']??'/';
    if(strpos($href,'//')===0)return $b['scheme'].':'.$href;
    if($href[0]==='/')return $root.$href;
    if($href[0]==='?')return $root.$path.$href;
    return $root.preg_replace('~[^/]*$~','',$path).$href;}}
