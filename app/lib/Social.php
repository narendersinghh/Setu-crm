<?php
// Social media pages of a business and the link that opens a chat with each of them in your own browser
final class Social{
  const NAMES=['facebook'=>'Facebook','instagram'=>'Instagram','linkedin'=>'LinkedIn','twitter'=>'X (Twitter)','telegram'=>'Telegram','youtube'=>'YouTube'];
  const HOSTS=['facebook'=>'(?:facebook|fb)\.com','instagram'=>'instagram\.com','linkedin'=>'linkedin\.com','twitter'=>'(?:twitter|x)\.com','telegram'=>'(?:t|telegram)\.me','youtube'=>'youtube\.com'];
  // [network, clean address] of a page, null when it is not a page of a business (share buttons, home pages, single posts)
  static function page($u){
    $u=trim(html_entity_decode((string)$u));if(!preg_match('~^https?://~i',$u))$u='https://'.ltrim($u,'/');
    foreach(self::HOSTS as $k=>$h)if(preg_match('~^https?://(?:[\w-]+\.)?'.$h.'/([^#\s]+)$~i',$u,$m)){
      $p=rtrim($m[1],'/');if($p===''||preg_match('~^(?:sharer|share|intent|plugins|login|home|hashtag|watch|reel|reels|p|explore|tr|dialog|embed|policies|help|about|search|groups)(?:[/?.]|$)|share\?|/(?:posts|videos|photos|status|reel)/~i',$p)&&!preg_match('~^p/[^/]*\d{8,}$~',$p))return null;
      if($k==='facebook'&&preg_match('~^profile\.php\?(?:.*&)?id=(\d+)~',$p,$q))return [$k,'https://www.facebook.com/profile.php?id='.$q[1]];
      return [$k,$k==='facebook'?'https://www.facebook.com/'.strtok($p,'?'):strtok(strtok($u,'?'),'#')];}
    return null;}
  // Name or number used in chat links
  private static function handle($k,$u){
    $p=trim((string)parse_url($u,PHP_URL_PATH),'/');
    if($k==='facebook'){if(preg_match('~[?&]id=(\d+)~',$u,$m))return $m[1];if(preg_match('~(?:^|/|-)(\d{8,})$~',$p,$m))return $m[1];}
    if($k==='linkedin'||$k==='youtube')return '';
    return preg_match('~^@?([\w.]+)$~',$p,$m)?$m[1]:'';}
  // Where the button goes: [address, true when the text is filled in by the network itself]. Only Facebook and Telegram allow that
  static function chat($k,$u,$text){
    $h=self::handle($k,$u);
    if($h!=='')switch($k){
      case 'facebook':return ['https://m.me/'.$h.'?text='.rawurlencode(mb_substr($text,0,900)),true];
      case 'telegram':return ['https://t.me/'.$h.'?text='.rawurlencode($text),true];
      case 'instagram':return ['https://ig.me/m/'.$h,false];}
    return [$u,false];}
  // Pages a message can be sent to: [network => address]
  static function of($l){$o=[];foreach(jd(is_array($l)?($l['socials']??''):$l) as $k=>$u)if($k!=='youtube'&&isset(self::NAMES[$k])&&is_string($u)&&($p=self::page($u))&&$p[0]===$k)$o[$k]=$p[1];return $o;}
  // Add pages to a business. Known pages are replaced only by a valid new address
  static function save($lid,$list){
    $s=jd(DB::val('SELECT socials FROM leads WHERE id=?',[(int)$lid]));$n=[];
    foreach((array)$list as $u){if(!is_string($u)||trim($u)==='')continue;$p=self::page($u);if(!$p)throw new Exception('“'.mb_strimwidth($u,0,80,'…').'” is not the address of a social media page.');$s[$p[0]]=$p[1];$n[]=self::NAMES[$p[0]];}
    if($n)DB::update('leads',['socials'=>je($s)],'id=?',[(int)$lid]);return $n;}}
