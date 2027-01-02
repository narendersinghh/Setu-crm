<?php
// Proposal in the look "Bold & clear" for print: the offer that belongs to the report of BoldPdf, same type, icons and route line. Pages are drawn with absolute boxes, because dompdf has no flex or grid.
// The line enters and leaves every page at x = X, so it runs on when a page is left out. All facts and prices come from ProposalView::data()
final class BoldOfferPdf{
  use SoftwarePage;
  const X=746;const L=56;const W=666; // the line, left edge and width of the texts
  private $k;private $h='';private $bg;private $ft='mut';
  private function __construct($bg){$this->bg=$bg;$this->k=new BoldKit(794,1123);} // one pixel more than the page, so no edge shows
  private static function c($n){return $n[0]==='#'?$n:ReportTheme::c($n);}
  private static function x($s){return Words::fit(DesignSimple::txt($s));}
  // Lines needed; headline type is set a little tighter than the table of widths says
  private static function ln($s,$w,$pt,$k='r'){return BoldKit::lines($s,$k==='t'?$w*1.03:$w,$pt,$k);}
  // Icon for a text; places on the map get the cup instead of the phone that "number 1" would bring
  private static function ic($s,$skip=[],$else='lightbulb'){return preg_match('/number \d|\brank|top 3|first place/i',$s)&&!in_array('trophy',$skip,true)?'trophy':BoldKit::iconFor($s,$skip,$else);}
  // ---- Text ----
  // Text of at most $n lines at ($x,$y); returns where the next one can start. $k = r|b|t (normal, strong, headline), $o: l line height, a align, pre = strong words before it, prec their colour, whole = whole sentences
  private function put($x,$y,$w,$s,$pt,$n=1,$c='dark',$k='r',$o=[]){
    $s=self::x($s);if($s==='')return $y;$pre=isset($o['pre'])?$o['pre'].' ':'';$l=$o['l']??($k==='t'?.95:1.15);$r=BoldKit::fit($pre.$s,$k==='t'?$w*1.03:$w,$pt,$n,$k,!empty($o['whole']));if($pre!==''&&strpos($r,$pre)===0)$s=mb_substr($r,mb_strlen($pre));elseif($pre==='')$s=$r;
    $this->raw($x,$y,$w,($pre!==''?'<b style="color:'.self::c($o['prec']??$c).'">'.e(trim($pre)).'</b> ':'').e($s),$pt,$c,$k,['l'=>$l]+$o);
    return $y+self::ln($pre.$s,$w,$pt,$k)*BoldKit::lh($pt,$l);}
  private function raw($x,$y,$w,$html,$pt,$c='dark',$k='r',$o=[]){[$H,$B]=DesignSimple::face();$a=$o['a']??'left';
    $this->h.='<div style="position:absolute;left:'.round($x-($a==='center'?2:($a==='right'?4:0)),1).'px;top:'.round($y,1).'px;width:'.round($w+4,1).'px;text-align:'.$a.';font-family:\''.($k==='t'?$H:$B).'\';font-weight:'.['r'=>400,'b'=>600,'t'=>700][$k].';font-size:'.$pt.'pt;line-height:'.($o['l']??1.15).($k==='t'?';letter-spacing:'.round(-$pt*.026,2).'px;word-spacing:'.round($pt*.08,2).'px':'').';color:'.self::c($c).'">'.$html.'</div>';return $this;}
  // Height the text will need
  private static function high($s,$w,$pt,$n,$k='r',$l=null){$s=self::x($s);return $s===''?0:min($n,self::ln($s,$w,$pt,$k))*BoldKit::lh($pt,$l??($k==='t'?.95:1.15));}
  // Largest size between $a and $b points at which the text needs no more than $n lines
  private static function size($s,$w,$a,$b,$n=1,$k='t'){$s=self::x($s);for($z=$b;$z>$a;$z-=.5)if(self::ln($s,$w,$z,$k)<=$n&&self::longest($s,$z,$k)<=$w)return $z;return $a;}
  private static function longest($s,$pt,$k){return max(array_map(fn($q)=>BoldKit::wid($q,$pt,$k),preg_split('/\s+/u',$s)?:['']))*1.012;}
  // Heading = the message of the page, with one plain sentence below
  private function h1($s,$c='dark',$sub='',$sc=null){$z=self::size($s,self::W,29,41);$w=self::W;if(self::ln(self::x($s),$w,$z,'t')>1){$z=self::size($s,$w,29,41,2);$n=self::ln(self::x($s),$w,$z,'t');while($w>420&&self::ln(self::x($s),$w-20,$z,'t')===$n)$w-=20;} // one line, or lines of equal length
    $y=$this->put(self::L,44,$w,$s,$z,3,$c,'t',['l'=>.9])+13;return $sub===''?$y:$this->put(self::L,$y,self::W-6,$sub,14,2,$sc??$c);}
  // ---- Drawing ----
  private function box($x,$y,$w,$h,$c,$r=0){$this->k->s("<rect x='".round($x,1)."' y='".round($y,1)."' width='".round($w,1)."' height='".round($h,1)."' rx='$r' ry='$r' fill='".self::c($c)."'/>");return $this;}
  private function dot($x,$y,$r,$c){$this->k->s("<circle cx='".round($x,1)."' cy='".round($y,1)."' r='$r' fill='".self::c($c)."'/>");return $this;}
  // Line along points with round corners
  private function route($p,$c,$w=14,$r=44){
    $d='M'.$p[0][0].' '.$p[0][1];$n=count($p);$u=fn($a,$b)=>[$b[0]<=>$a[0],$b[1]<=>$a[1]];
    for($i=1;$i<$n-1;$i++){[$a,$b,$z]=[$p[$i-1],$p[$i],$p[$i+1]];$q=min($r,max(abs($b[0]-$a[0]),abs($b[1]-$a[1]))/($i>1?2:1),max(abs($z[0]-$b[0]),abs($z[1]-$b[1]))/($i<$n-2?2:1));$e=$u($a,$b);$f=$u($b,$z);$m=.4477*$q; // corner as a curve: a quarter circle
      $d.=' L'.round($b[0]-$e[0]*$q,2).' '.round($b[1]-$e[1]*$q,2).' C'.round($b[0]-$e[0]*$m,2).' '.round($b[1]-$e[1]*$m,2).' '.round($b[0]+$f[0]*$m,2).' '.round($b[1]+$f[1]*$m,2).' '.round($b[0]+$f[0]*$q,2).' '.round($b[1]+$f[1]*$q,2);}
    $this->k->s("<path d='$d L".$p[$n-1][0].' '.$p[$n-1][1]."' fill='none' stroke='".self::c($c)."' stroke-width='$w'/>");return $this;}
  // Station on the line: gap in the colour of the page, disc, icon or number
  private function stop($x,$y,$r,$bg,$fill,$ic,$c,$gap=5){if($gap)$this->dot($x,$y,$r+$gap,$bg);$this->dot($x,$y,$r,$fill);if(is_int($ic))$this->k->t($x,$y+$r*.36,$ic,round($r),self::c($c),'m',2);else $this->k->icon($ic,$x,$y,$r*1.08,self::c($c));return $this;}
  // Ring of small dots for something that does not exist yet
  private function dotted($cx,$cy,$r,$c,$z=3,$n=38){for($i=0;$i<$n;$i++)$this->dot($cx+sin(2*M_PI*$i/$n)*$r,$cy-cos(2*M_PI*$i/$n)*$r,$z,$c);return $this;}
  // Part of a circle as curves of at most a quarter (0-1, clockwise from the top)
  private static function turn($cx,$cy,$r,$a,$b,$c,$w){$n=max(1,(int)ceil(($b-$a)*4));$d='';$f=fn(...$z)=>implode(' ',array_map(fn($m)=>round($m,2),$z));
    for($i=0;$i<$n;$i++){$s=2*M_PI*($a+($b-$a)*$i/$n);$t=2*M_PI*($a+($b-$a)*($i+1)/$n);$q=4/3*tan(($t-$s)/4)*$r;$x0=$cx+sin($s)*$r;$y0=$cy-cos($s)*$r;$x1=$cx+sin($t)*$r;$y1=$cy-cos($t)*$r;
      if(!$i)$d='M'.$f($x0,$y0);$d.=' C'.$f($x0+cos($s)*$q,$y0+sin($s)*$q,$x1-cos($t)*$q,$y1-sin($t)*$q,$x1,$y1);}
    return "<path d='$d' fill='none' stroke='".self::c($c)."' stroke-width='$w'/>";}
  // Logo: the file made for light or dark backgrounds as it is, a plate behind it only when that file is missing
  private static function logo($bg,$h,$mw){$bg=self::c($bg);[$f,$chip]=Report::logoPick($bg);$z=$f&&!$chip?@getimagesize(ROOT.'/'.ltrim($f,'/')):null;if(!$z||!$z[1])return DesignSimple::logo($bg,$h,$mw);$k=min($h/$z[1],$mw/$z[0]);return '<img src="'.Report::fileUri(ROOT.'/'.ltrim($f,'/')).'" style="width:'.round($z[0]*$k).'px;height:'.round($z[1]*$k).'px">';}
  private static function word($n){return ['no','one','two','three','four','five','six','seven','eight','nine'][$n]??(string)$n;}

  // Highlight colour as a page; a dull one becomes the pale page
  private static function warm(){$m=array_map('hexdec',str_split(substr(self::c('hi'),1),2));return max($m)<230&&max($m)-min($m)<max($m)*.5?'pale':'hi';}
  private static function pageIcon($s,$skip,$first=false){
    if($first&&preg_match('/home|start|main/i',$s))return 'building-2';
    foreach(['file-text'=>'/menu|blog|news|article|guide/i','star'=>'/review|testimon/i','message-circle'=>'/faq|question/i','calendar-check'=>'/book|appoint|reserv|timetable/i','camera'=>'/galler|photo|portfolio|project|before/i','map-pin'=>'/contact|location|visit|find us|\bmap/i','users'=>'/about|team|story|who we/i','stethoscope'=>'/doctor|treatment/i','tag'=>'/price|fee|offer|package|arrival/i','layout-grid'=>'/product|categor|collection|catalog|shop/i','list-checks'=>'/service|course|what we/i'] as $n=>$r)if(!in_array($n,$skip,true)&&preg_match($r,$s))return $n;
    return self::ic($s,$skip,'file-text');}
  // Features in everyday groups: [heading, icon, lines]
  private static function groups($f){$g=[['So people find you','search',[]],['So people choose you','star',[]],['So people can reach you','phone',[]],['So all of it works well','thumbs-up',[]]];
    foreach($f as $s)$g[preg_match('/track|count|cost of|report|one list|payment|double/i',$s)?3:(preg_match('/review|trust|menu|catalog|collection|offer|gallery|price/i',$s)?1:(preg_match('/whatsapp|enquir|appoint|booking|\border|request|form\b|message/i',$s)?2:(preg_match('/google|maps|search|nearby|post|found|instagram|facebook|social|\bads?\b/i',$s)?0:3)))][2][]=$s;
    return array_values(array_filter($g,fn($q)=>$q[2]));}

  // ---- 1 Cover ----
  private static function cover($d,$sn){
    $p=new self('main');$k=$p->k;$X=self::X;$L=self::L;$p->h.='<div style="position:absolute;left:'.$L.'px;top:44px">'.self::logo('main',66,210).'</div>';
    $p->put($L,140,300,'For',20,1,'hi','t');$w=640;$hz=22;$hh=self::high($d['head'],$w,$hz,3,'t',1.02);for($z=92;$z>30;$z--){$n=self::ln($sn,$w,$z,'t');if(self::longest($sn,$z,'t')<=$w&&$n<=($z>52?2:3)&&172+$n*BoldKit::lh($z,.84)+26+$hh<=480)break;}
    $y=$p->put($L-2,170,$w,$sn,$z,3,'#FFFFFF','t',['l'=>.84])+26;$p->put($L,$y,$w,$d['head'],$hz,3,'#FFFFFF','t',['l'=>1.02]);
    $what=function($y,$w)use($p,$d,$L){$y=$p->put($L,$y,$w,$d['pname'],19,3,'hi','t',['l'=>1])+8;return $p->put($L,$y,$w,'Our offer, '.date('F Y'),13.5,1,'#FFFFFF');};
    if($d['site']){ // their website on a phone, drawn with simple shapes
      $px=436;$py=514;$pw=276;$ph=562;$ly=968;$p->route([[$X,0],[$X,$ly],[92,$ly]],'hi',34,70)->dot(92,$ly,17,'hi');
      $p->box($px,$py,$pw,$ph,'dark',40)->box($px+10,$py+10,$pw-20,$ph-20,'#FFFFFF',31)->box($px+$pw/2-34,$py+19,68,9,'dark',4.5);$ix=$px+26;$iw=$pw-52;
      $nm=BoldKit::fit($sn,$iw-26,13.5,1,'t');$p->put($ix,$py+42,$iw-22,$nm,13.5,1,'dark','t');foreach([0,7,14] as $q)$p->box($ix+$iw-20,$py+47+$q,20,3,'dark',1.5);
      $sl=$d['cat']!==''?$d['cat'].($d['city']!==''?' in '.$d['city']:''):$sn;$p->box($px+10,$py+80,$pw-20,190,'pale');$k->disc(preg_match('/hospital|clinic|doctor|dent|health/i',$d['cat'])?'stethoscope':BoldKit::iconFor($d['cat'],[],'building-2'),$ix+28,$py+122,28,self::c('main'),'#FFFFFF',32);
      $zz=self::size($sl,$iw,14,19,2);$p->put($ix,$py+162,$iw,$sl,$zz,3,'dark','t',['l'=>.95]);$good=$d['rating']>=4&&$d['reviews']>0;$y=$py+286;
      if($good){$k->icon('star',$ix+11,$y+11,22,self::c('main'),2.4);$p->put($ix+30,$y,$iw-28,nf($d['rating'],1).' from '.nf($d['reviews']).' review'.($d['reviews']===1?'':'s'),12.5,1,'dark','b');$y+=37;}
      foreach([['Call now','phone','main','#FFFFFF'],['WhatsApp','message-circle','hi','dark']] as [$s,$ic,$bg,$c]){$p->box($ix,$y,$iw,48,$bg,24);$k->icon($ic,$ix+52,$y+24,23,self::c($c),2.2);$p->put($ix+74,$y+12,$iw-80,$s,14,1,$c,'b');$y+=56;}
      $y+=2;$sk=['phone','message-circle','star'];foreach(array_slice($d['web']&&count($d['pages'])>1?array_slice($d['pages'],1):[['Services',''],['Gallery',''],['Visit us','']],0,2) as $q){if($y+36>$py+$ph-18)break;$p->box($ix,$y,$iw,40,'pale',12);$sk[]=$ic=self::pageIcon($q[0],$sk);$k->icon($ic,$ix+22,$y+20,19,self::c('main'),2.2);$s=trim(preg_split('~\s*(?:&|/|,|\(|\b(?:and|with|for)\b)\s*~u',$q[0])[0]?:$q[0]);$p->put($ix+40,$y+9,$iw-46,$s,12,1,'dark','b');$y+=46;}
      $y=$what(570,350)+26;$p->put($L,$y,350,$d['web']?'This is a first idea. We make the real design together with you.':'This is a first idea of your better website.',13.5,3,'#FFFFFF');
      foreach([['phone','Call'],['message-circle','Message'],['map-pin','Visit']] as $i=>[$ic,$s]){$x=98+$i*124;$p->stop($x,$ly,40,'main','#FFFFFF',$ic,'main',0);$p->put($x-60,$ly+50,120,$s,13.5,1,'#FFFFFF','b',['a'=>'center']);}
      $p->put($L,$ly-88,350,'One tap to',13.5,1,'#FFFFFF','b');
    }else{ // their place on the map
      $r=150;$cx=512;$ly=1000;$cy=$ly-17-1.72*$r;foreach([[330,548,330,1122],[694,548,694,1122]] as [$a,$b,$q,$e])$k->s("<path d='M$a $b L$q $e' stroke='".self::c('ring')."' stroke-width='10' fill='none'/>");foreach([600,800] as $q)$k->s("<path d='M330 $q L794 $q' stroke='".self::c('ring')."' stroke-width='10' fill='none'/>");
      foreach([[372,690,17],[650,910,20],[376,920,14],[664,640,14]] as [$a,$b,$q])$k->s(BoldKit::pin($a,$b,$q,self::c('mid')));
      $p->route([[$X,0],[$X,$ly],[-20,$ly]],'hi',34,70);$k->s(BoldKit::pin($cx,$ly-8,$r+9,self::c('main')).BoldKit::pin($cx,$ly-17,$r,'#FFFFFF'));
      if($d['rating']>0){$k->t($cx-2,$cy+32,nf($d['rating'],1),124,self::c('main'),'m',2);$p->put($cx-120,$cy+46,240,'stars, '.nf($d['reviews']).' review'.($d['reviews']===1?'':'s'),14,1,'dark','b',['a'=>'center']);}else{$k->icon('search',$cx,$cy-18,120,self::c('main'),1.9);$p->put($cx-120,$cy+58,240,'Found here',16,1,'dark','b',['a'=>'center']);}
      $y=$what(600,246)+30;$p->put($L,$y,246,'We help more people nearby find you on Google.',15,4,'#FFFFFF');}
    $p->ft='';return $p;}

  // ---- 2 What we found ----
  private static function found($d,$sn){
    $F=$d['why'];$in=self::x(str_replace($d['name'],mb_substr($sn,-1)==='…'?'your business':$sn,$d['intro']));$in=preg_replace_callback('/(^|[.!?]\s+)(\p{Ll})/u',fn($m)=>$m[1].mb_strtoupper($m[2]),$in);if(!$F&&$in==='')return null;$p=new self('#FFFFFF');$k=$p->k;$X=self::X;$n=count($F);$y=$p->h1($F?'This is what we found':'Why this helps you','dark',$F?'We looked you up, as a customer would.':'')+26;
    $iz=18;$ih=self::high($in,self::W-90,$iz,7,'r',1.2);$B=$in===''?1122:($n?min(880,(int)(1122-110-$ih)):$y+40);
    if($n){$e=$B-54;$rh=($e-$y)/$n;$big=$n===1;$R=$big?136:min(92,$rh*.34);$XL=self::L+$R+4;$XR=self::L+self::W-$R-4;$pt=[[$X,0]];for($i=0;$i<$n;$i++){$x=$i%2?$XR:$XL;$pt[]=[$i?($i%2?$XL:$XR):$X,$y+$i*$rh];$pt[]=[$x,$y+$i*$rh];}$pt[]=[$n%2?$XL:$XR,$e];$pt[]=[$X,$e];$pt[]=[$X,$B];$p->route($pt,'route',14,46);
      foreach($F as $i=>[$a,$t]){$x=$i%2?$XR:$XL;$yc=$y+($i+.5)*$rh;$p->dot($x,$yc,$R+13,'#FFFFFF');$no=false;
        if(preg_match('~^(\d+) / 100$~',$a,$m)||preg_match('~^([\d.]+) stars$~',$a,$m)){$f=min(1,(float)$m[1]/(strpos($a,'stars')?5:100));$k->s("<circle cx='$x' cy='$yc' r='$R' fill='none' stroke='".self::c('route')."' stroke-width='20'/>".($f>0?self::turn($x,$yc,$R,0,$f,$f<.8?'hi':'main',20):''));$k->t($x-1,$yc+$R*.24,$m[1],round($R*.7),self::c('dark'),'m',2);
          $h=strpos($a,'stars')?$m[1].' stars on Google':(strpos($t,'Google Maps')!==false?'Your Google profile: ':'Your website: ').$m[1].' of 100';$t=preg_replace('/^This is the score of your .+? in our check\. /','',$t);}
        else{$no=true;$p->dot($x,$yc,$R-8,'badp');$p->dotted($x,$yc,$R+2,'bad',4);$k->icon('globe',$x,$yc,$R*.95,self::c('badt'),1.7);$h=['No website'=>'You have no website yet','Not opening'=>'Your website did not open','Not built yet'=>'Your website is not built yet'][$a]??$a;}
        $t=preg_replace('/^We could not find a website for your business\. /','',preg_replace('/^Your website did not open when we checked it\. /','',$t));
        $w=self::W-2*$R-50;$tt=$big?19:15.5;$tx=$i%2?self::L:$x+$R+36;$tz=self::size($h,$w,20,$big?36:27);if($big||self::ln($h,$w,$tz,'t')>1)$tz=self::size($h,$w,20,$big?36:27,2);$hh=self::high($h,$w,$tz,2,'t')+10+self::high($t,$w,$tt,4);$q=$p->put($tx,$yc-$hh/2,$w,$h,$tz,2,$no?'badt':'dark','t')+10;$p->put($tx,$q,$w,$t,$tt,4);}
    }else$p->route([[$X,0],[$X,$B]],'route');
    if($in!==''){$p->box(0,$B,794,1122-$B,'main')->route([[$X,$B],[$X,1122]],'#FFFFFF');$yy=$B+max(34,(1122-$B-50-$ih)/2);$k->disc('lightbulb',self::L+30,$yy+34,30,self::c('hi'),self::c('dark'),36);$p->put(self::L+84,$yy,self::W-90,$in,$iz,7,'#FFFFFF','r',['l'=>1.2,'whole'=>1]);$p->ft='#FFFFFF';}
    return $p;}

  // ---- 3 The pages of the website, as stops on the line ----
  private static function pages($d){
    $P=[];foreach($d['pages'] as $q)$P[mb_strtolower($q[0])]??=$q;$P=array_values($P);$n=count($P);if(!$n||!$d['web'])return null;$p=new self('pale');$X=self::X;
    $y=$p->h1('This is your new website','dark',$n===1?'One page that answers what your customers ask.':ucfirst(self::word($n)).' pages. Each one answers a question your customers have.')+24;$m=$n>10?3:($n>3?2:1);$sk=[];
    if($m===1){$p->rows(array_map(fn($q)=>['',$q[0],[$q[1]]],$P),$y,1050,'pale','main','dark','dark',array_map(function($q)use(&$sk){return $sk[]=self::pageIcon($q[0],$sk,!$sk);},$P));return $p;}
    $R=array_chunk($P,$m);$c=count($R);$r=min(56,(1068-$y)/$c*.27);$dy=$c%2?(1068-$y)/$c:(1036-$y-2*$r-76)/($c-1);$cw=self::W/$m;$Y=fn($i)=>$y+$r+8+$i*$dy;
    // The line runs right to left, then left to right, and so on; it always ends on the right
    $pt=[[$X,0],[$X,$Y(0)]];for($i=0;$i<$c-1;$i++){$s=$i%2?$X:22;$pt[]=[$s,$Y($i)];$pt[]=[$s,$Y($i+1)];}
    if($c%2){$e=$Y($c-1)+$dy*.76;array_push($pt,[22,$Y($c-1)],[22,$e],[$X,$e],[$X,1122]);}else array_push($pt,[$X,$Y($c-1)],[$X,1122]);$p->route($pt,'main',14,min(50,$dy/3));
    foreach($R as $i=>$row)foreach($row as $j=>[$a,$b]){$x=self::L+($j+.5)*$cw+(count($row)<$m?($m-count($row))*$cw/2:0);$sk[]=$ic=self::pageIcon($a,$sk,!$sk);$p->stop($x,$Y($i),$r,'pale',$i||$j?'#FFFFFF':'hi',$ic,$i||$j?'main':'dark',8);
      $w=$cw-24;$lf=$dy-2*$r-34;$tz=self::size($a,$w,13,$m>2?15:18,1);$q=$p->put($x-$w/2,$Y($i)+$r+14,$w,$a,$tz,2,'dark','t',['a'=>'center'])+2;if($b!==''&&$lf>56)$p->put($x-$w/2,$q,$w,$b,$m>2?11.5:13.5,2,'dark','r',['a'=>'center','l'=>1.08]);}
    return $p;}

  // Steps below each other on the line: [label, title, texts]. Returns where the line goes back to the right
  private function rows($S,$t,$e,$bg,$line,$c,$lc,$ic=null,$to=1122){$X=self::X;$x=102;$n=count($S);$rh=min($n<3?440:300,($e-$t-22)/$n);$e=min($e,$t+22+$rh*$n+($n<4?10:0));$w=540;$this->route([[$X,0],[$X,$t],[$x,$t],[$x,$e],[$X,$e],[$X,$to]],$line,14,40);$z=$rh>140?16:($rh>112?14.5:13);$mz=$rh>140?25:($rh>112?21:18);
    foreach($S as $i=>[$l,$h,$T]){$T=array_filter($T,'strlen');$tz=self::size($h,$w,16,$mz);$hh=($l!==''?27:0)+($h!==''?self::high($h,$w,$tz,2,'t')+6:0);foreach($T as $s)$hh+=self::high($s,$w,$z,2);$yc=$t+12+($i+.5)*$rh;$this->stop($x,$yc,min(44,$rh*.33),$bg,'hi',$ic[$i]??$i+1,'dark',7);$y=$yc-$hh/2;
      if($l!=='')$y=$this->put(178,$y,$w,$l,14,1,$lc,'b')+3;if($h!=='')$y=$this->put(178,$y,$w,$h,$tz,2,$c,'t')+6;foreach($T as $s)$y=$this->put(178,$y,$w,$s,$z,2,$c);}
    return $e;}

  // ---- 3 or 5 The steps, one after the other ----
  private static function steps($d){
    if($d['web'])$S=array_map(fn($q)=>['',$q[0],[$q[1]]],ProposalView::WEB);else{$S=[];foreach(array_slice($d['pages'],0,8) as [$a,$b])$S[]=preg_match('/^(.{2,60}?)(?::|\s[–-])\s+(.+)$/us',$b,$m)?[$a,$m[1],[mb_strtoupper(mb_substr($m[2],0,1)).mb_substr($m[2],1)]]:[$a,$b,[]];foreach($S as &$q)if(preg_match('/^Step \d+$/',$q[0]))$q[0]='';unset($q);}
    $t=$d['time'];if(!$S&&$t==='')return null;$web=$d['web'];$p=new self($web?'#FFFFFF':'main');$X=self::X;$y=$p->h1($web?'How we work together':'This is what we do for you',$web?'dark':'#FFFFFF',$web?'Four easy steps. You always know what comes next.':'One step after the other, in this order.')+24;
    $B=$t!==''?886:1122;$p->rows($S,$y,$B-($t!==''?56:72),$web?'#FFFFFF':'main',$web?'main':'#FFFFFF',$web?'dark':'#FFFFFF',$web?'main':'hi',null,$B);
    if($t!==''){$bg=$web?self::warm():'#FFFFFF';$p->box(0,$B,794,1122-$B,$bg)->route([[$X,$B],[$X,1122]],'main');$dt=preg_match('/^\W*\d/u',$t);$a=$dt?($web?'From the first call to your open website':'This is how long it takes'):'When can we start?';$q=$p->put(self::L+100,$B+50,self::W-110,$a,14.5,1,'dark','b')+6;$p->put(self::L+100,$q,self::W-110,$t,self::size($t,self::W-110,20,40),2,'dark','t');$p->stop(self::L+40,$B+94,40,'','main','clock','#FFFFFF',0);$p->ft='dark';}
    elseif(!$web)$p->ft='#FFFFFF';
    return $p;}

  // ---- 4 What is included ----
  private static function included($d){
    $G=self::groups($d['feat']);if(!$G)return null;$w=$d['web'];$p=new self($w?'main':'pale');$k=$p->k;$X=self::X;$c=$w?'#FFFFFF':'dark';$N=count($d['feat']);$y=$p->h1('All of this is included',$c,!empty($d['ads'])?'Only the money for the ads is extra. It goes to Google or Facebook.':(!$d['show']?($N>3?ucfirst($N<10?self::word($N):(string)$N).' things, all part of one offer.':'It is all part of one offer.'):($N>3?'You do not pay extra for any of these '.($N<10?self::word($N):$N).' things.':'You do not pay extra for it.')))+24;$n=count($G);$e=1050;$x=102;$iw=506;
    $hz=$N<6?28:22;for($z=$N<6?19:17;$z>11.5;$z-=.5){$hs=array_map(function($g)use($z,$iw,$hz){$h=$hz+26;foreach($g[2] as $s)$h+=max(34,self::high($s,$iw,$z,2,'r',1.1)+8);return $h;},$G);if(array_sum($hs)+$n*26<=$e-$y-20)break;}
    $gp=($e-$y-10-array_sum($hs))/$n;$rg=min(20,($gp-26)/max(1,$N/$n+1));$rg=max(0,$rg);$p->route([[$X,0],[$X,$y],[$x,$y],[$x,$e],[$X,$e],[$X,1122]],$w?'#FFFFFF':'main',14,40);$yy=$y+10;
    foreach($G as $i=>[$h,$ic,$f]){$H=$hs[$i]+$rg*count($f);$sl=($e-$y-10-array_sum($hs)-$rg*$N)/$n;$q=$yy+$sl/2;$p->stop($x,$q+22,42,$p->bg,'hi',$ic,'dark',7);$q=$p->put(178,$q+2-($hz-22)*.7,540,$h,$hz,1,$w?'hi':'main','t')+12;
      foreach($f as $s){$k->disc('check',189,$q+$z*.86,11.5,self::c($w?'#FFFFFF':'main'),self::c($w?'main':'#FFFFFF'),16);$q+=max(34,$p->put(212,$q,$iw,$s,$z,2,$c,'r',['l'=>1.1])-$q+8)+$rg;}$yy+=$H+$sl;}
    if($w)$p->ft='#FFFFFF';return $p;}

  // ---- What changes for the business ----
  private static function gains($d){
    $n=count($d['ben']);if(!$n)return null;$bg=self::warm();$p=new self($bg);$y=$p->h1('This is what changes for you','dark')+22;$sk=[];$ic=array_map(function($q)use(&$sk){return $sk[]=self::ic($q[0].' '.$q[1],$sk,'thumbs-up');},$d['ben']);
    $X=self::X;$x=102;$e=1050;$rh=min($n<2?700:440,($e-$y-22)/$n);$e=$y+22+$rh*$n;$p->route([[$X,0],[$X,$y],[$x,$y],[$x,$e],[$X,$e],[$X,1122]],'main',14,40);
    foreach($d['ben'] as $i=>[$a,$b]){$yc=$y+12+($i+.5)*$rh;$p->stop($x,$yc,46,$bg,'#FFFFFF',$ic[$i],'main',7);$tz=self::size($a,540,20,30);$h=self::high($a,540,$tz,2,'t')+8+self::high($b,540,17,3);$q=$p->put(178,$yc-$h/2,540,$a,$tz,2,'dark','t')+8;$p->put(178,$q,540,$b,17,3);}
    $p->ft='dark';return $p;}

  // ---- 6 Price ----
  // Prices hidden: what new customers could bring. Left out when the value of a customer is not known
  private static function bring($d){
    $q=$d['pay'];if(!$q)return null;$p=new self('main');$k=$p->k;$X=self::X;$S=$q['scenarios'];$lb=fn($x)=>$x['extra'].' new customer'.($x['extra']===1?'':'s').' a month';$m=fn($v)=>self::x(setting('currency_symbol','₹').nf($v));
    $p->h1('What new customers can bring you','#FFFFFF','This is our estimate, not a promise.');$B=746;$R=206;$cx=$X-$R;$cy=440;$p->route([[$X,0],[$X,$B]],'hi',30);$k->s("<circle cx='$cx' cy='$cy' r='$R' fill='none' stroke='".self::c('hi')."' stroke-width='30'/>");
    $p->put($cx-160,$cy-78,320,$lb($S[0]),17,1,'hi','b',['a'=>'center']);$z=self::size($m($S[0]['revenue']),330,24,60);$p->put($cx-165,$cy-BoldKit::lh($z,.95)/2+2,330,$m($S[0]['revenue']),$z,1,'#FFFFFF','t',['a'=>'center']);$p->put($cx-150,$cy+46,300,'of extra sales in a year',14,1,'#FFFFFF','r',['a'=>'center']);
    $w=$cx-$R-30-self::L;foreach(array_slice($S,1) as $i=>$x){$y=$cy-112+$i*132;$p->put(self::L,$y,$w,$lb($x),12.5,2,'hi','b',['l'=>1.05]);$p->put(self::L,$y+40,$w,$m($x['revenue']),self::size($m($x['revenue']),$w,16,30),1,'#FFFFFF','t');}
    $p->box(0,$B,794,1122-$B,'#FFFFFF')->route([[$X,$B],[$X,1122]],'main');$y=$p->put(self::L,$B+44,self::W,'How we counted',22,1,'dark','t')+8;$y=$p->put(self::L,$y,self::W-20,$q['text'],14,5,'dark','r',['whole'=>1])+34;
    if($d['later']){$k->disc('megaphone',self::L+34,$y+36,34,self::c('hi'),self::c('dark'),40);$a=$p->put(self::L+92,$y+6,self::W-100,'Later, if you like: new customers every month',17,2,'dark','t')+4;$p->put(self::L+92,$a,self::W-100,'We can also bring you customers from Google. You can decide later.',13.5,2);}
    return $p;}
  private static function price($d){
    if(!$d['show'])return self::bring($d);
    $r=[];if($d['one'])$r[]=[$d['yr']?'To start':($d['web']?'For everything':'In total'),$d['one'],'paid once'];if($d['yr'])$r[]=$d['yr'];$y=$d['pay'];$ex=$d['extra'];$p=new self('main');$k=$p->k;$X=self::X;$n=count($r);
    $p->h1($n?'Your price':'Your price, in writing','#FFFFFF',$n>1?'You pay one part once and the other part '.(price_monthly()?'every month.':'every year.'):($n?($d['one']?'One price, paid once. Everything in this proposal is included.':(!empty($d['ads'])?'One clear price for our work. Only the money for the ads is extra.':'One clear price. Everything in this proposal is included.')):'It depends on what you need. Tell us, and we send you a clear price.'));
    $low=$y||$ex;$B=$low?746:1122;$R=$low?206:262;$cx=$X-$R;$cy=$low?440:476;$p->route([[$X,0],[$X,$B]],'hi',30);$k->s("<circle cx='$cx' cy='$cy' r='$R' fill='none' stroke='".self::c('hi')."' stroke-width='30'/>");
    $in=function($cx,$cy,$w,$q,$z)use($p){[$l,$v,$s]=$q;$v=self::x($v);$z=self::size($v,$w,20,$z);$h=BoldKit::lh($z,.95);$p->put($cx-$w/2,$cy-$h/2-34,$w,$l,$w>200?17:13,1,'hi','b',['a'=>'center']);$p->put($cx-$w/2,$cy-$h/2+2,$w,$v,$z,1,'#FFFFFF','t',['a'=>'center']);$p->put($cx-$w/2+8,$cy+$h/2+6,$w-16,$s,$w>200?14:12,2,'#FFFFFF','r',['a'=>'center','l'=>1.1]);};
    if($n){$in($cx,$cy,2*$R-70,end($r),$low?62:78);if($n>1){$r2=112;$x2=self::L+$r2+8;$k->s("<circle cx='$x2' cy='".($cy+40)."' r='$r2' fill='none' stroke='#FFFFFF' stroke-width='16'/>");$in($x2,$cy+40,2*$r2-44,$r[0],34);$k->s("<path d='M".($x2+$r2)." ".($cy-122)." h28 M".($x2+$r2+14)." ".($cy-136)." v28' stroke='#FFFFFF' stroke-width='8' fill='none'/>");}}
    else{$k->icon('message-circle',$cx,$cy-30,110,'#FFFFFF',1.6);$p->put($cx-150,$cy+48,300,'Ask us for your price',17,1,'#FFFFFF','b',['a'=>'center']);}
    // What the price covers
    $np=count(array_unique(array_map(fn($q)=>mb_strtolower($q[0].($d['web']?'':$q[1])),$d['pages'])));$nf=count($d['feat']);$I=[];if($np)$I[]=[$d['web']?'globe':'list-checks',$d['web']?($np===1?'Your page':'All '.$np.' pages'):'All '.$np.' steps'];if($nf)$I[]=['check',$nf===1?'The thing on our list':'All '.$nf.' listed things'];if($d['time']!=='')$I[]=['clock',(preg_match('/^\W*\d/u',$d['time'])?'Ready in ':'').$d['time']];if(!$I)$I=[['handshake','We agree on it before we start']];
    if($low&&$n<2){$m=count($I);$st=min(112,330/max(1,$m));$y0=$cy-($m-1)*$st/2;foreach($I as $i=>[$ic,$s]){$q=$y0+$i*$st;$k->disc($ic,self::L+30,$q,30,'#FFFFFF',self::c('main'),34);$h=self::high($s,160,15.5,3,'b',1.08);$p->put(self::L+74,$q-$h/2,$cx-$R-22-self::L-74,$s,15.5,3,'#FFFFFF','b',['l'=>1.08]);}}
    elseif(!$low){$m=count($I);$w=(self::W-($m-1)*24)/$m;foreach($I as $i=>[$ic,$s]){$x=self::L+$i*($w+24);$k->disc($ic,$x+$w/2,868,50,'#FFFFFF',self::c('main'),56);$p->put($x,936,$w,$s,18,3,'#FFFFFF','t',['a'=>'center','l'=>1]);}}
    if($low){$p->box(0,$B,794,1122-$B,'#FFFFFF')->route([[$X,$B],[$X,1122]],'main');$yy=$B+($ex?34:54);
      if($y){$yy=$p->put(self::L,$yy,self::W,$y['head'],$ex?22:28,2,'dark','t')+10;$yy=$p->put(self::L,$yy,self::W,'Our estimate: one customer brings about '.money($y['customer_value']).'. Your numbers may differ.',13.5,2,'mut')+22;}
      if($ex){$yy=$y?max($yy,$B+220):$B+84;$k->disc('megaphone',self::L+42,$yy+50,42,self::c('hi'),self::c('dark'),48);$q=$p->put(self::L+110,$yy,self::W-116,$y?'Later, if you like: new customers every month':'Later, if you like: we bring you new customers every month',$y?17:22,2,'dark','t')+8;$q=$p->put(self::L+110,$q,self::W-116,'Our marketing plan is '.$ex.'.',$y?14.5:18,1,'main','b')+4;$p->put(self::L+110,$q,self::W-116,'It is not part of this price. You can decide later.',$y?13.5:15,1);}
    }else$p->ft='#FFFFFF';
    return $p;}

  // ---- 7 Questions and samples ----
  private static function questions($d){
    $Q=$d['faq'];$S=$d['samples'];if(!$Q&&!$S)return null;$p=new self('pale');$k=$p->k;$X=self::X;$y=$p->h1($Q?'Good questions':'Have a look at our work','dark')+24;$n=count($Q);$m=count($S);$e=$Q&&$S?1050-min(300,70+(int)ceil($m/2)*74):1050;
    if($Q){$x=102;$rh=min(300,($e-$y-20)/$n);$e=$y+20+$rh*$n;$to=$S?$e:1122;$p->route([[$X,0],[$X,$y],[$x,$y],[$x,$e],[$X,$e],[$X,1122]],'main',14,40);
      foreach($Q as $i=>[$a,$b]){$yc=$y+10+($i+.5)*$rh;$p->stop($x,$yc,min(40,$rh*.34),'pale','hi','message-circle','dark',7);$z=$rh>200?17:($rh>150?15.5:13.5);$tz=self::size($a,540,$rh>110?17:15,$rh>200?25:($rh>110?22:17),2);$th=self::high($a,540,$tz,2,'t');$l=max(1,min(5,(int)floor(($rh-$th-16)/BoldKit::lh($z,1.15))));$h=$th+5+self::high($b,540,$z,$l);$q=$p->put(178,$yc-$h/2,540,$a,$tz,2,'dark','t')+5;$p->put(178,$q,540,$b,$z,$l,'dark','r',['whole'=>1]);}
      $y=$e+30;if($S)$y=$p->put(self::L,$y,500,'Have a look at our work',20,1,'dark','t')+12;
    }else$p->route([[$X,0],[$X,1122]],'main');
    if($S){$co=!$Q&&$m<4?1:2;$ro=(int)ceil($m/$co);$gx=22;$w=(self::W-10-($co-1)*$gx)/$co;$h=min($co===1?460:260,(1060-$y)/$ro-18);
      foreach($S as $i=>[$a,$u,$s]){$x=self::L+($i%$co)*($w+$gx);$yy=$y+intdiv($i,$co)*($h+18);if($h<90){$p->box($x,$yy,$w,$h,'#FFFFFF',14);$k->disc('globe',$x+32,$yy+$h/2,19,self::c('main'),'#FFFFFF',22);$q=$p->link($x+62,$yy+$h/2-22,$w-70,$a,$u,15,'dark','t');$p->link($x+62,$q,$w-70,$s,$u,10.8,'mut');continue;}
        $p->box($x,$yy,$w,$h,'main',20)->box($x+4,$yy+46,$w-8,$h-50,'#FFFFFF',16)->box($x+4,$yy+46,$w-8,24,'#FFFFFF');foreach([0,1,2] as $q)$p->dot($x+26+$q*20,$yy+24,6,$q?($q>1?'#FFFFFF':'mid'):'hi');$p->link($x+92,$yy+13,$w-110,$s,$u,$co===1?13:11,'#FFFFFF');
        $b=$yy+46+($h-50)/2;if($h>220){$hh=$h*.36;$p->box($x+4,$yy+46,$w-8,$h-50-$hh,'pale');$b-=$hh/2;$cw=($w-8-4*18)/3;for($j=0;$j<3;$j++){$a1=$x+22+$j*($cw+18);$p->box($a1,$yy+$h-$hh+12,$cw,$hh-62,$j?'route':'soft',9)->box($a1,$yy+$h-40,$cw*.7,9,'soft',4.5);}} // simple page in the window
$g=min(46,$h*.17);$k->disc('globe',$x+34+$g,$b,$g,self::c('hi'),self::c('dark'),$g*1.2);$tw=$w-2*$g-76;$tz=self::size($a,$tw,15,$co===1?34:20,2);$th=self::high($a,$tw,$tz,2,'t');$q=$p->link($x+52+2*$g,$b-$th/2-12,$tw,$a,$u,$tz,'dark','t',2);$p->link($x+52+2*$g,$q+4,$tw,'Open this website',$u,$co===1?15:12,'main','b');}}
    return $p;}
  private function link($x,$y,$w,$s,$u,$pt,$c,$k='r',$n=1){$s=BoldKit::fit(self::x($s),$k==='t'?$w*1.03:$w,$pt,$n,$k);if($n<2&&BoldKit::wid($s,$pt,$k)>$w){while(mb_strlen($s)>4&&BoldKit::wid($s.'…',$pt,$k)>$w)$s=mb_substr($s,0,-1);$s.='…';}$this->raw($x,$y,$w,'<a href="'.e(safe_url($u)).'" style="color:'.self::c($c).';text-decoration:none">'.e($s).'</a>',$pt,$c,$k,['l'=>$k==='t'?.95:1.15]);return $y+self::ln($s,$w,$pt,$k)*BoldKit::lh($pt,$k==='t'?.95:1.15);}

  // ---- 8 Closing ----
  private static function closing($d){
    $p=new self('pale');$k=$p->k;$X=self::X;$B=690;$R=132;$cx=$X-$R;$cy=868;$p->box(0,$B,794,1122-$B,'main')->route([[$X,0],[$X,$B]],'main',30)->route([[$X,$B],[$X,$cy]],'hi',30);$k->s("<circle cx='$cx' cy='$cy' r='$R' fill='none' stroke='".self::c('hi')."' stroke-width='30'/>");$k->icon('handshake',$cx,$cy,136,'#FFFFFF',1.5);
    $p->h.='<div style="position:absolute;left:48px;top:46px">'.self::logo('pale',150,360).'</div>';$y=$p->put(self::L-2,244,640,'Shall we start?',66,2,'dark','t',['l'=>.86])+24;
    $y=$p->put(self::L,$y,620,'Book a short, free call. We answer your questions, agree on the details and start the work.',18,4,'dark','r',['l'=>1.2])+40;$x=self::L;
    foreach([[$d['book'],$d['cta'],'main','#FFFFFF'],[$d['wa'],'WhatsApp us','hi','dark']] as [$u,$s,$bg,$c])if($u){$s=BoldKit::cut(self::x($s),40);$w=BoldKit::wid($s,14,'b')*1.02+60;$p->box($x,$y,$w,60,$bg,30);$p->raw($x,$y+17,$w-4,'<a href="'.e($u).'" style="color:'.self::c($c).';text-decoration:none">'.e($s).'</a>',14,$c,'b',['a'=>'center']);$x+=$w+14;}
    $y=$p->put(self::L,$B+38,370,$d['co'],22,1,'#FFFFFF','t')+16;
    foreach([['phone',$d['phone'],'tel:'.preg_replace('/[^\d+]/','',$d['phone'])],['mail',$d['email'],'mailto:'.$d['email']],['globe',$d['site_url'],'https://'.$d['site_url']],['user-round',linkedin_short(),linkedin_url()]] as [$ic,$s,$u])if((string)$s!==''){$k->icon($ic,self::L+12,$y+13,23,self::c('hi'));$z=self::size($s,350,10.5,13.5,1,'r');$p->raw(self::L+38,$y+(13.5-$z)*.8+1,360,'<a href="'.e($u).'" style="color:#FFFFFF;text-decoration:none">'.e(self::x($s)).'</a>',$z,'#FFFFFF');$y+=39;}
    if($cr=Software::creative()){$p->put(self::L,$y+12,390,$cr[0],15,1,'hi','t');$p->raw(self::L,$y+35,400,'<a href="'.e(linkedin_url()).'" style="color:#FFFFFF">'.e($cr[1]).'</a>',12.5,'#FFFFFF');}
    elseif($d['about']!=='')$p->put(self::L,$y+14,390,preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u',self::x($d['about']))[0],13,max(1,min(4,(int)floor((1060-$y-14)/BoldKit::lh(13,1.15)))),'#FFFFFF');
    $p->put($cx-150,$cy+$R+26,300,$d['pname'],13.5,2,'#FFFFFF','b',['a'=>'center','l'=>1]);$p->ft='#FFFFFF';return $p;}

  static function doc(array $d):string{
    $sn=BoldKit::short(self::x($d['name']),64,$d['city']);$M=!$d['web'];
    $P=array_values(array_filter([self::cover($d,$sn),self::found($d,$sn),$M?self::steps($d):self::pages($d),self::included($d),self::gains($d),$M?null:self::steps($d),self::software($d['cat']),self::price($d),self::questions($d),self::closing($d)]));$n=count($P);$o='';
    foreach($P as $i=>$p){if($p->ft!==''){$p->put(self::L,1080,400,BoldKit::cut($sn,52),8.8,1,$p->ft);$p->put(self::L+366,1080,300,self::x($d['co']).', page '.($i+1),8.8,1,$p->ft,'r',['a'=>'right']);}
      $o.='<div style="position:relative;width:794px;height:1122px;overflow:hidden;background:'.self::c($p->bg).($i<$n-1?';page-break-after:always':'').'">'.$p->k->pdf(0,0).$p->h.'</div>';}
    return '<!doctype html><html><head><meta charset="utf-8"><title>'.e('Proposal for '.self::x($d['name'])).'</title><style>'.DesignSimple::faces().'@page{size:A4 portrait;margin:0}body{margin:0;font-family:\''.DesignSimple::face()[1].'\',sans-serif;color:'.self::c('dark').'}b{font-weight:600}</style></head><body>'.$o.'</body></html>';}}
