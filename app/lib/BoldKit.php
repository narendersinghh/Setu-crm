<?php
// Shared parts of the report design "Bold & clear": colours of the theme, icons, drawings with real text, and texts that are measured before they are printed.
// A drawing is SVG; its labels are kept apart, because the PDF writes them as real text.
final class BoldKit{
  public $w;public $h;private $b='';private $x=[];
  function __construct($w,$h){$this->w=$w;$this->h=$h;}
  static function c($n){return ReportTheme::c($n);}
  function s($b){$this->b.=$b;return $this;}
  // Text: $y = baseline, $a = l|m|r, $f = 0 normal, 1 strong, 2 headline type
  function t($x,$y,$s,$z=14,$c=null,$a='l',$f=0){$this->x[]=[$x,$y,(string)Words::fit($s),$z,$c??self::c('dark'),$a,$f];return $this;}
  // Icon $n in a square of $z px around its middle ($x,$y)
  function icon($n,$x,$y,$z=24,$c='#FFFFFF',$w=1.9){$k=$z/24;$this->b.="<g transform='translate(".round($x-$z/2,2)." ".round($y-$z/2,2).") scale(".round($k,4).")' fill='none' stroke='$c' stroke-width='$w' stroke-linecap='round' stroke-linejoin='round'>".self::ICON[$n]."</g>";return $this;}
  // Icon on a round area
  function disc($n,$x,$y,$r,$bg,$c,$z=0){return $this->s("<circle cx='$x' cy='$y' r='$r' fill='$bg'/>")->icon($n,$x,$y,$z?:$r*1.1,$c);}
  function web($say='',$cls=''){$o='';foreach($this->x as [$x,$y,$s,$z,$c,$a,$f])$o.='<text x="'.round($x,1).'" y="'.round($y,1).'" font-size="'.$z.'" fill="'.$c.'" text-anchor="'.['l'=>'start','m'=>'middle','r'=>'end'][$a].'" font-weight="'.[400,600,700][$f].'"'.($f===2?' class="ht" letter-spacing="'.round(-.02*$z,2).'"':'').'>'.e(Report::glyphs($s)).'</text>';
    return '<svg class="ch '.$cls.'" viewBox="0 0 '.$this->w.' '.$this->h.'" role="img" aria-label="'.e($say).'" xmlns="http://www.w3.org/2000/svg">'.$this->b.$o.'</svg>';}
  // For the PDF: picture and labels at ($X,$Y), $k = scale. Fonts: the brand fonts when they are set
  function pdf($X,$Y,$k=1){$o='<img src="'.self::uri($this->w,$this->h,$this->b).'" style="position:absolute;left:'.$X.'px;top:'.$Y.'px;width:'.round($this->w*$k).'px;height:'.round($this->h*$k).'px">';[$H,$B]=DesignSimple::face();
    foreach($this->x as [$x,$y,$s,$z,$c,$a,$f]){$z*=$k;$o.='<div style="position:absolute;white-space:nowrap;line-height:1;left:'.round($X+$x*$k-($a==='l'?0:($a==='m'?300:600)),1).'px;top:'.round($Y+$y*$k-$z*($f===2?1.0:1.04),1).'px;width:600px;text-align:'.['l'=>'left','m'=>'center','r'=>'right'][$a].';font-size:'.round($z,1).'px;color:'.$c.';font-family:\''.($f===2?$H:$B).'\';font-weight:'.[400,600,700][$f].($f===2?';letter-spacing:'.round(-.02*$z,2).'px':'').'">'.e(DesignSimple::txt($s)).'</div>';}
    return $o;}
  static function uri($w,$h,$b){return 'data:image/svg+xml;base64,'.base64_encode("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 $w $h' width='$w' height='$h'>$b</svg>");}
  // Icon alone: picture for the PDF, inline SVG for the web
  static function pic($n,$c,$z=24,$w=1.9){return self::uri(24,24,"<g fill='none' stroke='$c' stroke-width='$w' stroke-linecap='round' stroke-linejoin='round'>".self::ICON[$n]."</g>");}
  static function svg($n,$cls='',$w=1.9){return '<svg class="ic '.$cls.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.self::ICON[$n].'</svg>';}
  // A fitting icon for a job or idea, found in its words. $skip = icons already used nearby
  static function iconFor($s,$skip=[],$else='lightbulb'){
    foreach(['link'=>'/website link|link on|linked/i','star'=>'/review|rating|stars|praise/i','camera'=>'/photo|picture|image|video/i','calendar-check'=>'/appoint|book(ing)?\b|reserv|timetable|slot/i','message-circle'=>'/whatsapp|enquir|inquir|message|chat|form\b/i','phone'=>'/phone|call\b|calls\b|number/i','stethoscope'=>'/doctor|treatment|clinic|patient|health/i','shield-check'=>'/secure|security|trust|privacy|policy|certificate|insur/i','wallet'=>'/price|charge|cost|fee|billing|payment/i','clock'=>'/hours|opening|slow|speed|fast|timing/i','tag'=>'/categor|service|offer|menu/i','map-pin'=>'/maps|position|rank|area|address|near|local/i','search'=>'/search|google|seo|title|keyword|found/i','globe'=>'/website|site\b|page|online/i','megaphone'=>'/post|update|social|camp|campaign|festival|event|facebook|instagram/i','chart-column'=>'/measure|count|analytics|track|report/i','users'=>'/famil|customer|people|visitor|school|communit/i','smartphone'=>'/mobile|phone screen/i'] as $n=>$r)if(!in_array($n,$skip,true)&&preg_match($r,$s))return $n;
    foreach([$else,'lightbulb','wrench','target','rocket','list-checks','thumbs-up','file-text'] as $n)if(!in_array($n,$skip,true))return $n;return $else;}
  // Part of a circle from $from to $to (0–1, clockwise from the top)
  static function arc($cx,$cy,$r,$from,$to,$c,$sw,$cap='round'){
    if($to-$from>=.9999)return "<circle cx='$cx' cy='$cy' r='$r' fill='none' stroke='$c' stroke-width='$sw'/>";
    $p=fn($v)=>round($cx+sin(2*M_PI*$v)*$r,2).' '.round($cy-cos(2*M_PI*$v)*$r,2);
    return "<path d='M".$p($from)." A$r $r 0 ".($to-$from>.5?1:0)." 1 ".$p($to)."' fill='none' stroke='$c' stroke-width='$sw' stroke-linecap='$cap'/>";}
  // Map pin whose tip is at ($x,$y); $r = radius of its head
  static function pin($x,$y,$r,$c){$cy=$y-1.72*$r;$a=.58;$dx=round(cos($a)*$r,2);$dy=round(sin($a)*$r,2);return "<path d='M$x $y L".($x-$dx)." ".($cy+$dy)." A$r $r 0 1 1 ".($x+$dx)." ".($cy+$dy)." Z' fill='$c'/>";}
  // Shorten at a word, never in the middle of one
  static function cut($s,$n){$s=trim((string)$s);if(mb_strlen($s)<=$n)return $s;$x=mb_substr($s,0,$n-1);$p=mb_strrpos($x,' ');if($p>$n*.6)$x=mb_substr($x,0,$p);return rtrim($x,' ,.;:-–&(').'…';}
  // Real letter widths (hundredths of the font size) of Inter, Inter SemiBold and Inter Tight Bold, from space to ~
  const W=['r'=>[28,29,47,63,64,98,64,30,36,36,50,66,29,46,29,36,63,41,61,62,65,61,62,57,62,62,29,30,66,66,66,51,97,69,65,73,72,60,59,75,74,27,57,67,57,90,75,76,64,76,64,64,65,74,69,99,68,68,63,36,36,36,47,46,32,56,61,57,61,58,37,61,59,24,24,55,24,88,59,60,61,61,38,53,33,59,56,82,55,56,55,43,33,43,66],'b'=>[25,32,52,64,65,100,66,33,37,37,54,67,32,47,32,38,66,42,62,64,67,63,64,58,64,64,32,33,67,67,67,54,100,73,66,74,72,61,59,75,75,28,58,70,57,92,76,77,65,77,65,65,66,74,73,102,72,71,65,37,38,37,48,47,35,57,62,58,62,59,39,63,61,26,26,57,26,90,61,61,62,62,40,55,35,61,59,84,57,59,57,45,36,45,67],'t'=>[20,31,53,62,62,83,64,31,34,34,53,65,32,44,30,36,66,40,60,63,65,61,63,55,63,63,30,31,65,65,65,53,100,71,63,72,69,58,55,73,71,25,54,66,54,88,70,75,61,75,62,62,64,70,71,100,68,69,63,34,36,34,45,44,43,55,60,55,60,56,35,60,59,24,24,55,24,88,59,58,60,60,38,53,36,59,55,82,54,55,54,44,34,44,65]];
  // Width of a text in pixels at $pt points; letters outside the table count as wide
  static function wid($s,$pt,$k='r'){$o=0;foreach(mb_str_split($s) as $c){$i=mb_ord($c)-32;$o+=$i>=0&&$i<95?self::W[$k][$i]:(mb_strpos('’‘…·',$c)!==false?40:70);}return $o*$pt/75;}
  // Number of lines the text needs in a box $w pixels wide
  static function lines($s,$w,$pt,$k='r'){$n=1;$x=0;$sp=self::wid(' ',$pt,$k);foreach(preg_split('/\s+/u',trim((string)$s)) as $q){$l=self::wid($q,$pt,$k)*1.012;if($x&&$x+$sp+$l>$w){$n++;$x=$l;}else $x+=($x?$sp:0)+$l;}return $n;}
  // Shorten to $n lines: whole sentences where asked and possible, else at a word
  static function fit($s,$w,$pt,$n,$k='r',$whole=false){$s=trim((string)$s);if(self::lines($s,$w,$pt,$k)<=$n)return $s;
    if($whole){$o='';foreach(preg_split('/(?<=[.!?])\s+/u',$s) as $x){if(self::lines($o.' '.$x,$w,$pt,$k)>$n)break;$o.=($o===''?'':' ').$x;}if($o!=='')return $o;}
    $q=preg_split('/\s+/u',$s);while(count($q)>1){array_pop($q);$x=preg_replace('/(\s+(and|or|the|a|an|to|of|for|with|in|on|at|by|your|from|&))+$/iu','',rtrim(implode(' ',$q),' ,.;:-–&(')).'…';if(self::lines($x,$w,$pt,$k)<=$n)return $x;}return self::cut($s,12);}
  // Height of one line in the PDF
  static function lh($pt,$l){return $pt*4/3*$l*1.21;}
  // Short business name: what stands before a comma, dash or the town
  static function short($s,$n=24,$city=''){$s=trim(preg_split('/\s*[,|(]|\s+[-–]\s+|\s*[-–]\s*(?=(?:best|top|no\.?\s*1|number one|leading|famous)\b)/iu',(string)$s)[0]);if($city!=='')$s=trim(preg_replace('/\s+'.preg_quote($city,'/').'.*$/iu','',$s))?:$s;if($s===mb_strtoupper($s))$s=mb_convert_case($s,MB_CASE_TITLE);return self::cut(rtrim($s,'. '),$n);}
  // First and last week of a phase such as "Weeks 1-2", "Month 2", "Week 5 onwards"
  static function weeks($p,$i,$n){$p=strtolower((string)$p);preg_match_all('/\d+/',$p,$m);$m=array_map('intval',$m[0]);if($m){if(strpos($p,'month')!==false)[$a,$b]=[($m[0]-1)*4+1,min(12,end($m)*4)];elseif(strpos($p,'day')!==false)[$a,$b]=[(int)floor(max(0,$m[0]-1)/7)+1,(int)ceil(end($m)/7)];else[$a,$b]=[$m[0],end($m)];if($a>=1&&$a<=12&&$b>=$a)return [$a,min(12,$b)];}$s=12/$n;return [(int)floor($i*$s)+1,(int)floor(($i+1)*$s)];}
  static function money($v,$cur){if($v>=10000000)return $cur.rtrim(rtrim(number_format($v/10000000,1),'0'),'.').' crore';if($v>=100000)return $cur.rtrim(rtrim(number_format($v/100000,1),'0'),'.').' lakh';return $cur.nf($v);}
  // Checks per area: [[name, fine, to improve, to fix], …]
  static function areas($v){$o=[];foreach($v['tech'] as $r)foreach($r as $x){$o[$x['area']]??=[$x['area'],0,0,0];$o[$x['area']][['pass'=>1,'warn'=>2,'fail'=>3][$x['status']]]++;}return array_values($o);}
  const ICON=['map-pin'=>"<path d='M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0'/><circle cx='12' cy='10' r='3'/>",
    'globe'=>"<circle cx='12' cy='12' r='10'/><path d='M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20'/><path d='M2 12h20'/>",
    'star'=>"<path d='M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z'/>",
    'phone'=>"<path d='M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384'/>",
    'message-circle'=>"<path d='M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719'/>",
    'stethoscope'=>"<path d='M11 2v2'/><path d='M5 2v2'/><path d='M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1'/><path d='M8 15a6 6 0 0 0 12 0v-3'/><circle cx='20' cy='10' r='2'/>",
    'heart-pulse'=>"<path d='M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5'/><path d='M3.22 13H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27'/>",
    'search'=>"<path d='m21 21-4.34-4.34'/><circle cx='11' cy='11' r='8'/>",
    'link'=>"<path d='M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71'/><path d='M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71'/>",
    'calendar-check'=>"<path d='M8 2v4'/><path d='M16 2v4'/><rect width='18' height='18' x='3' y='4' rx='2'/><path d='M3 10h18'/><path d='m9 16 2 2 4-4'/>",
    'clock'=>"<circle cx='12' cy='12' r='10'/><path d='M12 6v6l4 2'/>",
    'check'=>"<path d='M20 6 9 17l-5-5'/>",
    'camera'=>"<path d='M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z'/><circle cx='12' cy='13' r='3'/>",
    'users'=>"<path d='M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'/><path d='M16 3.128a4 4 0 0 1 0 7.744'/><path d='M22 21v-2a4 4 0 0 0-3-3.87'/><circle cx='9' cy='7' r='4'/>",
    'user-round'=>"<circle cx='12' cy='8' r='5'/><path d='M20 21a8 8 0 0 0-16 0'/>",
    'trophy'=>"<path d='M10 14.66v1.626a2 2 0 0 1-.976 1.696A5 5 0 0 0 7 21.978'/><path d='M14 14.66v1.626a2 2 0 0 0 .976 1.696A5 5 0 0 1 17 21.978'/><path d='M18 9h1.5a1 1 0 0 0 0-5H18'/><path d='M4 22h16'/><path d='M6 9a6 6 0 0 0 12 0V3a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1z'/><path d='M6 9H4.5a1 1 0 0 1 0-5H6'/>",
    'trending-up'=>"<path d='M16 7h6v6'/><path d='m22 7-8.5 8.5-5-5L2 17'/>",
    'wrench'=>"<path d='M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z'/>",
    'lightbulb'=>"<path d='M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5'/><path d='M9 18h6'/><path d='M10 22h4'/>",
    'megaphone'=>"<path d='M11 6a13 13 0 0 0 8.4-2.8A1 1 0 0 1 21 4v12a1 1 0 0 1-1.6.8A13 13 0 0 0 11 14H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z'/><path d='M6 14a12 12 0 0 0 2.4 7.2 2 2 0 0 0 3.2-2.4A8 8 0 0 1 10 14'/><path d='M8 6v8'/>",
    'qr-code'=>"<rect width='5' height='5' x='3' y='3' rx='1'/><rect width='5' height='5' x='16' y='3' rx='1'/><rect width='5' height='5' x='3' y='16' rx='1'/><path d='M21 16h-3a2 2 0 0 0-2 2v3'/><path d='M21 21v.01'/><path d='M12 7v3a2 2 0 0 1-2 2H7'/><path d='M3 12h.01'/><path d='M12 3h.01'/><path d='M12 16v.01'/><path d='M16 12h1'/><path d='M21 12v.01'/><path d='M12 21v-1'/>",
    'shield-check'=>"<path d='M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z'/><path d='m9 12 2 2 4-4'/>",
    'file-text'=>"<path d='M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z'/><path d='M14 2v5a1 1 0 0 0 1 1h5'/><path d='M10 9H8'/><path d='M16 13H8'/><path d='M16 17H8'/>",
    'list-checks'=>"<path d='M13 5h8'/><path d='M13 12h8'/><path d='M13 19h8'/><path d='m3 17 2 2 4-4'/><path d='m3 7 2 2 4-4'/>",
    'tag'=>"<path d='M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z'/><circle cx='7.5' cy='7.5' r='.5' fill='currentColor'/>",
    'indian-rupee'=>"<path d='M6 3h12'/><path d='M6 8h12'/><path d='m6 13 8.5 8'/><path d='M6 13h3'/><path d='M9 13c6.667 0 6.667-10 0-10'/>",
    'target'=>"<circle cx='12' cy='12' r='10'/><circle cx='12' cy='12' r='6'/><circle cx='12' cy='12' r='2'/>",
    'rocket'=>"<path d='M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5'/><path d='M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09'/><path d='M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z'/><path d='M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05'/>",
    'mail'=>"<path d='m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7'/><rect x='2' y='4' width='20' height='16' rx='2'/>",
    'arrow-right'=>"<path d='M5 12h14'/><path d='m12 5 7 7-7 7'/>",
    'chart-column'=>"<path d='M3 3v16a2 2 0 0 0 2 2h16'/><path d='M18 17V9'/><path d='M13 17V5'/><path d='M8 17v-3'/>",
    'circle-alert'=>"<circle cx='12' cy='12' r='10'/><line x1='12' x2='12' y1='8' y2='12'/><line x1='12' x2='12.01' y1='16' y2='16'/>",
    'smartphone'=>"<rect width='14' height='20' x='5' y='2' rx='2' ry='2'/><path d='M12 18h.01'/>",
    'thumbs-up'=>"<path d='M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z'/><path d='M7 10v12'/>",
    'handshake'=>"<path d='m11 17 2 2a1 1 0 1 0 3-3'/><path d='m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4'/><path d='m21 3 1 11h-2'/><path d='M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3'/><path d='M3 4h8'/>",
    'wallet'=>"<path d='M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1'/><path d='M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4'/>",
    'building-2'=>"<path d='M10 12h4'/><path d='M10 8h4'/><path d='M14 21v-3a2 2 0 0 0-4 0v3'/><path d='M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2'/><path d='M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16'/>",
    'eye'=>"<path d='M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0'/><circle cx='12' cy='12' r='3'/>",
    'layout-grid'=>"<rect width='7' height='7' x='3' y='3' rx='1'/><rect width='7' height='7' x='14' y='3' rx='1'/><rect width='7' height='7' x='14' y='14' rx='1'/><rect width='7' height='7' x='3' y='14' rx='1'/>",
    'mouse-pointer-click'=>"<path d='M14 4.1 12 6'/><path d='m5.1 8-2.9-.8'/><path d='m6 12-1.9 2'/><path d='M7.2 2.2 8 5.1'/><path d='M9.037 9.69a.498.498 0 0 1 .653-.653l11 4.5a.5.5 0 0 1-.074.949l-4.349 1.041a1 1 0 0 0-.74.739l-1.04 4.35a.5.5 0 0 1-.95.074z'/>"]; // icons: Lucide (lucide.dev), ISC licence
}
