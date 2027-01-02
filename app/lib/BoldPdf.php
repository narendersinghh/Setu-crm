<?php
// Report design "Bold & clear" for print: A4 pages drawn with absolute boxes, because dompdf has no flex or grid. Every page is one object: a drawing below, measured texts above.
// One message per page, said in the heading. The route line enters and leaves every page at x = X, so it runs on from page to page, also when a page is left out.
final class BoldPdf{
  const X=746;const L=56;const W=666; // the line, left edge and width of the texts
  private $k;private $h='';private $bg;private $ft='mut';
  private function __construct($bg){$this->bg=$bg;$this->k=new BoldKit(794,1123);} // one pixel more than the page, so no edge shows
  private static function c($n){return $n[0]==='#'?$n:ReportTheme::c($n);}
  private static function x($s){return DesignSimple::txt($s);}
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
  // One short sentence that fits into $n lines: the first one, without what follows a colon when it is too long
  private static function one($s,$w,$pt,$n){$s=self::x($s);$a=preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u',$s);$s=array_shift($a);if(mb_strlen($s)<60&&$a&&self::ln($s.' '.$a[0],$w,$pt)<=$n)$s.=' '.$a[0];if(self::ln($s,$w,$pt)>$n&&preg_match('/^(.{18,}?)\s*(?:[:;(]|,\s(?:so|and|but|plus|with|such)\b)/u',$s,$m))$s=rtrim($m[1],' ,').'.';return $s;}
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
  private static function low($s){$s=(string)$s;return preg_match('/^\p{Lu}\p{Ll}/u',$s)&&!preg_match('/^(Google|WhatsApp|Facebook|Instagram|YouTube)/',$s)?mb_strtolower(mb_substr($s,0,1)).mb_substr($s,1):$s;}

  // ---- 1 Cover ----
  // Scores: [value, share 0-1 or null when missing, name, text below, icon]
  private static function scores($v){
    $w=fn($s)=>mb_strtolower(DesignSimple::word($s)[0]);$o=[];if($v['map_score']!==null)$o[]=[(string)$v['map_score'],$v['map_score']/100,'Google profile','of 100, '.$w($v['map_score']),'map-pin'];
    if($v['rating'])$o[]=[nf($v['rating'],1),$v['rating']/5,'Google rating',$v['reviews']?'of 5, '.nf($v['reviews']).' review'.($v['reviews']===1?'':'s'):'of 5','star'];
    $o[]=$v['web_score']!==null?[(string)$v['web_score'],$v['web_score']/100,'Website','of 100, '.$w($v['web_score']),'globe']:['',null,'Website',$v['website']!==''?'did not open':'none yet','globe'];
    $c=$v['counts'];if(count($o)<3&&$c['checks'])$o[]=[(string)$c['pass'],$c['pass']/$c['checks'],'Things already good','of '.$c['checks'].' we checked','list-checks'];
    if(count($o)<3&&$c['problems'])$o[]=[(string)$c['problems'],1,$c['problems']===1?'Thing to fix':'Things to fix','in this report','wrench'];
    return array_slice($o,0,3);}
  private static function cover($v,$sn){
    $p=new self('main');$X=self::X;$S=self::scores($v);$k=$p->k;
    $p->h.='<div style="position:absolute;left:'.self::L.'px;top:44px">'.self::logo('main',66,210).'</div>';
    $hl=$v['headline']!==''?$v['headline']:'What people see when they look for you online, and what to fix first.';$w=640;$hz=15.5;$hn=mb_strlen($hl)>150?4:3;$hh=self::high($hl,$w,$hz,$hn,'r',1.2);
    for($z=93;$z>30;$z--){$n=self::ln($sn,$w,$z,'t');if(self::longest($sn,$z,'t')<=$w&&$n<=($z>56?2:3)&&142+$n*BoldKit::lh($z,.84)+28+$hh<=560)break;}
    $y=$p->put(self::L-2,142,$w,$sn,$z,3,'#FFFFFF','t',['l'=>.84])+28;$p->put(self::L,$y,$w,$hl,$hz,$hn,'#FFFFFF','r',['l'=>1.2,'whole'=>1]);
    $R=182;$cx=$X-$R;$cy=806;[$a,$f,$n,$t,$ic]=$S[0];$k->s("<circle cx='$cx' cy='$cy' r='$R' fill='none' stroke='".self::c('ring')."' stroke-width='34'/>");$p->route([[$X,0],[$X,$cy]],'hi',34);
    if($f){$e=.25+min(1,max(.02,$f));$k->s(self::turn($cx,$cy,$R,.25,$e,'hi',34));$p->dot($cx+sin(2*M_PI*$e)*$R,$cy-cos(2*M_PI*$e)*$R,17,'hi');}else$p->dot($X,$cy,17,'hi');
    if($f!==null){$z=min(172,300/max(.1,BoldKit::wid($a,.75,'t')));$k->t($cx-3,$cy+$z*.2,$a,$z,'#FFFFFF','m',2);}else$k->icon($ic,$cx,$cy-26,118,'#FFFFFF',1.5);
    $p->put($cx-130,$cy+50,260,$n,14,1,'#FFFFFF','b',['a'=>'center']);$p->put($cx-130,$cy+77,260,$t,14,1,'#FFFFFF','r',['a'=>'center']);
    foreach(array_slice($S,1) as $i=>[$a,$f,$n,$t,$ic]){$y=[680,922][$i];
      if($f!==null){$k->s("<circle cx='137' cy='$y' r='70' fill='none' stroke='".self::c('ring')."' stroke-width='18'/>".($f>0?self::turn(137,$y,70,0,$f,'#FFFFFF',18):''));$z=min(50,96/max(.1,BoldKit::wid($a,.75,'t')));$k->t(136,$y+$z*.35,$a,$z,'#FFFFFF','m',2);}
      else{$p->dotted(137,$y,74,'#FFFFFF');$k->icon($ic,137,$y,50,'#FFFFFF',1.7);}
      $p->put(27,$y+91,220,$n,12,1,'#FFFFFF','b',['a'=>'center']);$p->put(27,$y+114,220,$t,12,1,'#FFFFFF','r',['a'=>'center']);}
    $p->put($cx-210,1034,420,'Online check, '.$v['month'].($v['city']!==''?', '.$v['city']:''),11,1,'#FFFFFF','r',['a'=>'center']);$p->ft='';return $p;}

  // ---- 2 What is already good ----
  private static function today($v){
    $A=array_slice(BoldKit::areas($v),0,12);$G=$v['strengths'];$c=$v['counts'];if(!$A&&!$G)return null;$p=new self('#FFFFFF');$k=$p->k;$X=self::X;$t=$c['checks'];$ok=$c['pass'];$few=$A&&count($A)<=3&&max(array_map(fn($q)=>$q[1]+$q[2]+$q[3],$A))<=5;
    $y=$p->h1(!$A?'This is already good':($ok===$t?'All '.$t.' things we checked are good':($ok*2>=$t?$ok.' of '.$t.' things are already good':($t-$ok).' of '.$t.' things need work')),'dark',$A?($few?'Each circle is one thing we checked'.($v['has_map']?' on Google.':'.'):'Each ring is one part of your business online. The number shows how many things are good.'):'');$B=$G?880:1122;
    if($A){$x=self::L;$y+=16;foreach([['main','good'],['hi','could be better'],['bad','please fix']] as [$q,$l]){$p->dot($x+8,$y+11,8,$q);$p->put($x+24,$y,200,$l,12.5,1,'dark');$x+=46+BoldKit::wid($l,12.5)*1.03;}$y+=44;
      if($few){ // few things: each one is a stop
        $n=count($A);$dy=$n>2?min($G?240:300,($B-$y-170)/($n-1)):min(240,($B-$y-60)/($n+.3));$y0=$y+50+($n<3?30:0);$Y=fn($i)=>$y0+$i*$dy;$pt=[[284,$Y(0)]];for($i=0;$i<$n-1;$i++){$s=$i%2?256:706;$pt[]=[$s,$Y($i)];$pt[]=[$s,$Y($i+1)];}
        if($n===2){$pt[]=[256,$Y(1)];$pt[]=[256,$Y(1)+$dy*.7];$pt[]=[$X,$Y(1)+$dy*.7];}else$pt[]=[$X,$Y($n-1)];$pt[]=[$X,$B];$p->route($pt,'route',14,60)->dot(284,$Y(0),7,'route');$all=array_merge(...array_values($v['tech']));
        foreach($A as $i=>[$n1,$g,$m,$b]){$y=$Y($i);$z=self::size($n1,176,12,17);$p->put(self::L,$y-28,178,$n1,$z,1,'dark','t');$p->put(self::L,$y+1,180,$g.' of '.($g+$m+$b).' good',12.5,1,'mut');$j=0;$bad=array_values(array_filter($all,fn($q)=>$q['area']===$n1&&$q['status']!=='pass'));
          for($r=0;$r<$g;$r++)$p->stop(318+$j++*78,$y,27,'#FFFFFF','main','check','#FFFFFF');
          foreach($bad as $q)$p->stop(318+$j++*78,$y,27,'#FFFFFF',$q['status']==='fail'?'bad':'hi',$q['status']==='fail'?self::ic($q['label'],[],'wrench'):'trending-up','dark');
          if($bad){$q=$bad[0];$p->put(292,$y+39,400,self::low($q['label']),12.5,1,$q['status']==='fail'?'badt':'dark','b',['pre'=>$q['status']==='fail'?'Please fix:':'Could be better:']);}}
      }else{ // many things: each area is a stop, its ring shows how many are good
        $m=count($A)>6?4:3;$R=array_chunk($A,$m);$n=count($R);$dy=min($G?270:320,($B-$y-20)/($n===2?2.25:$n));$r=min(50,$dy*.235);$y0=$y+$r+12+($n===1?50:0);$Y=fn($i)=>$y0+$i*$dy;$sp=$m===4?166:216;$pt=[[22,$Y(0)]];
        for($i=0;$i<$n-1;$i++){$s=$i%2?22:$X;$pt[]=[$s,$Y($i)];$pt[]=[$s,$Y($i+1)];}
        if($n===2){$pt[]=[22,$Y(1)];$pt[]=[22,$Y(1)+$dy*.72];$pt[]=[$X,$Y(1)+$dy*.72];}else$pt[]=[$X,$Y($n-1)];$pt[]=[$X,$B];$p->route($pt,'route',14,min(46,$dy/2))->dot(22,$Y(0),7,'route');
        foreach($R as $i=>$row)foreach($row as $j=>[$n1,$g,$q,$b]){$x=self::L+($m===4?66:106)+($i%2?$m-1-$j:$j)*$sp;$y=$Y($i);$t=$g+$q+$b;$p->dot($x,$y,$r+13,'#FFFFFF');$s=0;$gp=($g>0)+($q>0)+($b>0)>1?.014:0;
          foreach([[$g,'main'],[$q,'hi'],[$b,'bad']] as [$z,$cl])if($z){$k->s(self::turn($x,$y,$r,$s/$t+$gp,($s+$z)/$t-$gp,$cl,13));$s+=$z;}
          $k->t($x,$y+$r*.28,$g,round($r*.8),self::c('dark'),'m',2);$z=self::size($n1,154,11,14);$p->put($x-80,$y+$r+13,160,$n1,$z,1,'dark','t',['a'=>'center']);$p->put($x-80,$y+$r+34,160,$g.' of '.$t.' good',11.5,1,'mut','r',['a'=>'center']);}}
    }else$p->route([[$X,0],[$X,$B]],'route');
    if($G){$p->box(0,$B,794,1122-$B,'main')->route([[$X,$B],[$X,1122]],'#FFFFFF');$p->put(self::L,$B+22,500,'Keep this up',21,1,'#FFFFFF','t');$n=count($G);$w=(self::W-($n-1)*20)/$n;$sk=[];
      foreach($G as $i=>$s){$x=self::L+$i*($w+20);$sk[]=$ic=self::ic($s,$sk,'thumbs-up');$k->icon($ic,$x+15,$B+89,30,self::c('hi'));$p->put($x+44,$B+74,$w-44,$s,12.5,4,'#FFFFFF','r',['l'=>1.1]);}$p->ft='#FFFFFF';}
    return $p;}

  // ---- 3 Others nearby ----
  private static function nearby($v){
    $N=$v['compare'];if(count($N)<2)return null;usort($N,fn($a,$b)=>[$b['reviews'],$b['you']]<=>[$a['reviews'],$a['you']]);$N=array_slice($N,0,6);$max=max(array_column($N,'reviews'));if(!$max)return null;
    $my=$v['reviews'];$mo=count(array_filter($N,fn($q)=>!$q['you']&&$q['reviews']>$my));$s='You have '.($my?nf($my).' review'.($my===1?'':'s'):'no reviews yet').'. ';
    $s=$mo===0?'You have the most reviews nearby: '.nf($my):$s.($my===0?ucfirst(self::word($mo)).($mo===1?' other':' others').' nearby '.($mo===1?'has':'have').' some.':($mo===1?'Only one other nearby has more.':ucfirst(self::word($mo)).' others nearby have more.'));
    $p=new self('pale');$k=$p->k;$X=self::X;$T=$p->h1($s,'dark','A bigger pin means more Google reviews.')+14;$n=count($N);$m=$n>3?(int)ceil($n/2):$n;$rows=(int)ceil($n/$m);$E=$v['profile']?($rows>1?878:740):1122;$cw=self::W/$m;$tx=96;$rs=fn($i,$rm)=>max(25,$rm*sqrt($N[$i*$m]['reviews']/$max)); // rows are as high as their largest pin
    for($rm=min(96,$cw*.43);$rm>40;$rm--)if(array_sum(array_map(fn($i)=>2.72*$rs($i,$rm)+$tx+34,range(0,$rows-1)))<=$E-$T)break;$fr=($E-$T-array_sum(array_map(fn($i)=>2.72*$rs($i,$rm)+$tx,range(0,$rows-1))))/$rows;
    $tp=function($i)use($T,$rs,$rm,$tx,$fr){$y=$T;for($j=0;$j<=$i;$j++)$y+=2.72*$rs($j,$rm)+$tx+$fr;return round($y-$tx-$fr*.35,1);};for($i=1;$i<$m;$i++)$p->box(self::L+$i*$cw-3,$T+6,6,$E-$T,'#FFFFFF');
    $pt=[[$X,0],[$X,$tp(0)]];if($rows>1)array_push($pt,[22,$tp(0)],[22,$tp(1)],[$X,$tp(1)],[$X,$E]);else$pt[]=[-10,$tp(0)];$p->route($pt,'#FFFFFF',26,40)->route($pt,'main',12,40);if($rows===1)$p->route([[$X,$tp(0)-50],[$X,$E]],'main',12);
    foreach($N as $i=>$q){$y=$tp(intdiv($i,$m))-4;$x=self::L+($i%$m+.5)*$cw+(intdiv($i,$m)&&$n%$m?$cw/2:0);$r=max(25,$rm*sqrt($q['reviews']/$max));$u=$q['you'];$cl=$u?'#FFFFFF':self::c('dark');$k->s(BoldKit::pin(round($x,1),round($y-1.5,1),round($r+2.5,1),'#FFFFFF').BoldKit::pin(round($x,1),round($y-4,1),round($r,1),self::c($u?'main':'mid')));$cy=$y-4-1.72*$r;$a=nf($q['reviews']);$z=min($r*.72,$r*1.55/max(.1,BoldKit::wid($a,.75,'t')));
      $k->t($x,$cy+$z*($r>44?.2:.36),$a,round($z,1),$cl,'m',2);if($r>44)$k->t($x,$cy+$z*.24+19,'reviews',14,$cl,'m',0);
      $w=$cw-14;$nm=BoldKit::short(self::x($q['name']),42,$v['city']);$yy=$p->put($x-$w/2,$y+14,$w,$nm,$u?15:13,2,$u?'main':'dark','t',['a'=>'center','l'=>.92]);$p->put($x-$w/2,$yy+2,$w,($q['rating']?nf($q['rating'],1).' stars':'no stars yet').($q['website']?', has a website':', no website'),11,1,'dark','r',['a'=>'center']);}
    if($f=array_slice($v['profile'],0,3)){$p->box(0,$E,794,1122-$E,'#FFFFFF')->route([[$X,$E-1],[$X,1122]],'main',12);$p->put(self::L,$E+22,self::W,'You and the first three on Google Maps',19,1,'dark','t');$w=self::W/count($f);$y=$E+($E<800?110:78);
      foreach($f as $i=>$q){$x=self::L+$i*$w;$gd=$q['status']==='good';$k->disc($gd?'check':'trending-up',$x+24,$y+28,24,self::c($gd?'main':'hi'),self::c($gd?'#FFFFFF':'dark'),27);$a=self::x($q['you']);$b=self::x($q['top']);$l=self::low($q['label']);if($q['label']==='Website'){$a=$q['you']==='No'?'No website':'Has a website';$b.=' '.($q['top'][0]==='1'?'has':'have').' one';}elseif($q['label']==='Rating'){$a=str_replace(' ★',' stars',$q['you']);$b='their average: '.str_replace(' ★','',$q['top']);}else{$a.=' '.$l;$b='their average: '.$b;}
        $p->put($x+62,$y-4,$w-66,$a,17,1,'dark','t');$p->put($x+62,$y+27,$w-66,$b,12.5,1,'mut');}}
    return $p;}

  // ---- 4 How people become customers ----
  private static function journey($v){
    $j=$v['journey'];$po=$v['potential'];$F=[];foreach([['searches','people search each month','search'],['views','see you on Google','eye'],['actions','call, click or ask the way','phone'],['customers','become your customers','user-round']] as [$q,$l,$i])if($j[$q]>0)$F[]=[$l,$j[$q],$i];
    if(count($F)<3)$F=[];$hp=$po['possible']>$po['now']&&$po['possible']>0;$ST=array_slice($v['market']['stats'],0,3);$KW=$v['keywords'];if(!$F&&!$hp&&!$ST&&!$KW)return null;
    $p=new self('main');$k=$p->k;$X=self::X;$all=$j['searches']>0&&$j['customers']>0;
    $y=$p->h1($F?($all?'Of '.nf($j['searches']).' people who search, about '.nf($j['customers']).' come to you':'This is how people come to you'):($hp?'About '.nf($po['possible']).' people a month could contact you':($KW?'This is what people type on Google':'Good to know about your customers')),'#FFFFFF',$F?'The road gets narrower where people leave. All numbers are our estimate.':($hp?'Our estimate, not a promise.':''),'hip');
    if($F){$T=$y+34;$B=$hp?770:1122;$rh=($B-($hp?52:96)-$T-26)/count($F);$cx=142; // the road gets narrower with every step
      $mx=max(array_column($F,1));$hw=array_map(fn($q)=>max(7,86*sqrt($q[1]/$mx)),$F);$y0=$T+26;$n=count($F);$en=$y0+$n*$rh;$ps=[[$y0+34,$hw[0]]];for($i=0;$i<$n;$i++)$ps[]=[$y0+($i+.42)*$rh+($i?0:16),$hw[$i]];$ps[]=[$en,7];$a="M".($cx-7)." ".($y0-6)." L".($cx+7)." ".($y0-6);$b='';$py=$y0-6;$pw=7;
      foreach($ps as [$yy,$w]){$h=($yy-$py)*.5;$a.=" C".($cx+$pw)." ".($py+$h)." ".($cx+$w)." ".($yy-$h)." ".($cx+$w)." $yy";$b=" C".($cx-$w)." ".($yy-$h)." ".($cx-$pw)." ".($py+$h)." ".($cx-$pw)." $py".$b;$py=$yy;$pw=$w;}$k->s("<path d='$a L".($cx-7)." $en$b Z' fill='".self::c('hi')."'/>");
      $p->route([[$X,0],[$X,$T-4],[$cx,$T-4],[$cx,$y0+6]],'hi',14,26)->route([[$cx,$en-2],[$cx,$B-($hp?30:74)],[$X,$B-($hp?30:74)],[$X,$B]],'hi',14,30);
      foreach($F as $i=>[$l,$q,$ic]){$yc=$y0+$i*$rh+$rh*.34;$p->stop($cx,$yc,25,'','#FFFFFF',$ic,'main',0);$p->put(252,$yc-38,230,nf($q),36,1,'#FFFFFF','t',['l'=>.9]);$p->put(252,$yc+13,240,$l,13,1,'#FFFFFF');}
      if($KW){$yy=$y0+4;$p->put(500,$yy,222,'They type',13,1,'hip','b');$yy+=32;foreach(array_slice($KW,0,$hp?4:7) as $q){$s=self::x($q['phrase']);$l=min(2,self::ln($s,168,12));$hh=$l*18.6+20;if($yy+$hh>$en-10)break;$p->box(500,$yy,222,$hh,'ring',18);$k->icon('search',521,$yy+20,17,'#FFFFFF',2.4);$p->put(540,$yy+9,172,$s,12,2,'#FFFFFF','r',['l'=>1]);$yy+=$hh+10;}}
      if($hp){$p->box(0,$B,794,1122-$B,'pale');$p->dots($po,self::L,$B+26,self::W,19,1054);}$p->route([[$X,$B],[$X,1122]],'main');if(!$hp)$p->ft='#FFFFFF';
    }elseif($hp){$p->dots($po,self::L,$y+60,self::W,25,640,'#FFFFFF','hi','#FFFFFF');$B=700;$p->route([[$X,0],[$X,$B]],'hi');$p->box(0,$B,794,1122-$B,'pale')->route([[$X,$B],[$X,1122]],'main');if($KW)$p->chips($KW,$B+30,1050,'What people type on Google');elseif($ST)$p->facts($ST,$B+30);
    }else{$B=$KW&&$ST?620:1122;$p->route([[$X,0],[$X,$B]],'hi');if($KW)$p->chips($KW,$y+24,$B-20,'','ring','#FFFFFF');else$p->facts($ST,$y+40,'#FFFFFF');if($B<1122){$p->box(0,$B,794,1122-$B,'pale')->route([[$X,$B],[$X,1122]],'main');$p->facts($ST,$B+30);}else$p->ft='#FFFFFF';}
    return $p;}
  // One dot = a few people who get in touch: now and possible
  private function dots($po,$x,$y,$w,$z,$end,$c='dark',$new='hi',$now='main'){$n=$po['now'];
    $y=$this->put($x,$y,$w,$n>0?nf($n).' people contact you each month. It could be '.nf($po['possible']).'.':nf($po['possible']).' people a month could contact you.',$z,2,$c,'t')+10;foreach([1,2,5,10,20,50,100,200,500,1000,2000,5000,10000] as $u)if($po['possible']/$u<=40)break;
    $y=$this->put($x,$y,$w,'One dot is '.($u===1?'one person':nf($u).' people').'. Our estimate.',12.5,1,$c)+12;$al=max(1,(int)round($po['possible']/$u));$nw=min($al-1,(int)round($n/$u));$co=$al>24?16:max(8,min(12,$al));$ro=(int)ceil($al/$co);$d=min($w/$co,($end-$y-34)/$ro);
    for($i=0;$i<$al;$i++)$this->dot($x+$d*($i%$co+.5)-2,$y+$d*(intdiv($i,$co)+.5),round($d*.38,1),$i<$nw?$now:$new);$y+=$d*$ro+8;$this->dot($x+8,$y+11,8,$now);$this->put($x+24,$y,90,'today',12.5,1,$c);$this->dot($x+104,$y+11,8,$new);$this->put($x+120,$y,160,'could be added',12.5,1,$c);}
  private function chips($K,$y,$end,$hd,$bg='#FFFFFF',$c='dark'){if($hd!=='')$y=$this->put(self::L,$y,self::W,$hd,21,1,$c,'t')+16;$x=self::L;$z=14;foreach(array_slice($K,0,8) as $q){$s=BoldKit::cut(self::x($q['phrase']),40);$w=BoldKit::wid($s,$z)*1.02+70;if($x>self::L&&$x+$w>self::L+self::W){$x=self::L;$y+=62;}if($y+50>$end)break;$this->box($x,$y,$w,50,$bg,25);$this->k->icon('search',$x+28,$y+25,21,$bg==='#FFFFFF'?self::c('main'):$c,2.4);$this->put($x+48,$y+13,$w,$s,$z,1,$c,'r',['l'=>1.05]);$x+=$w+12;}}
  private function facts($S,$y,$c='dark'){$y=$this->put(self::L,$y,self::W,'Good to know',21,1,$c,'t')+22;$n=count($S);$w=(self::W-($n-1)*26)/$n;$r=min(82,$w/2-10);foreach($S as $i=>$s){$x=self::L+$i*($w+26);$cx=$x+$r+7;$cy=$y+$r+6;$a=self::x($s['value']);$z=min($r*.6,$r*1.5/max(.1,BoldKit::wid($a,.75,'t')));
      $pc=preg_match('/^(\d+(?:\.\d+)?)\s*%/',$a,$m)?$m[1]/100:(preg_match('/^(\d+) (?:in|of|out of) (\d+)$/',$a,$m)?$m[1]/max(1,$m[2]):null);
      if($pc!==null)$this->k->s("<circle cx='$cx' cy='$cy' r='$r' fill='none' stroke='".self::c($c==='dark'?'soft':'ring')."' stroke-width='14'/>".($pc>0?self::turn($cx,$cy,$r,0,min(1,$pc),$c==='dark'?'main':'hi',14):''));else$this->dot($cx,$cy,$r+7,'hi');
      if($z<14)$this->k->icon('chart-column',$cx,$cy,$r,self::c($pc!==null?$c:'dark'));else$this->k->t($cx,$cy+$z*.35,$a,round($z,1),self::c($pc!==null?$c:'dark'),'m',2);
      $yy=$this->put($x,$cy+$r+20,$w,($z<14?$a.' ':'').$s['label'],13,5,$c);$this->put($x,$yy+4,$w,$s['source']??'',9,2,$c==='dark'?'mut':$c);}}

  // ---- 5 What to fix first ----
  private static function fix($v){
    $F=$v['findings'];if(!$F)return null;$p=new self('main');$k=$p->k;$X=self::X;$top=array_slice($F,0,3);$re=array_slice($F,3,4);$n=count($top);
    $p->h1($n===1?'Fix this one thing first':'Fix these '.self::word($n).' things first','#FFFFFF');
    $B=$re?890:1122;$ys=$re?[262,502,742]:[[520],[360,740],[300,590,880]][$n-1];$H=$re?208:240;$z=$re?14:15;$XL=116;$XR=662;$pt=[[$X,0]];$hy=$re?142:$ys[0]-130;$sk=[];
    for($i=0;$i<$n;$i++){$x=$i%2?$XR:$XL;$px=$i?($i%2?$XL:$XR):$X;$m=$i?($ys[$i-1]+$ys[$i])/2:$hy;$pt[]=[$px,$m];$pt[]=[$x,$m];}
    if($re){$pt[]=[$XL,$B];$p->box(0,$B,794,1122-$B,'#FFFFFF')->route($pt,'#FFFFFF',14,54)->route([[$XL,$B],[$XL,968],[$X,968],[$X,1122]],'main',14,46);}
    else{$m=min(1040,$ys[$n-1]+150);$pt[]=[$n%2?$XL:$XR,$m];$pt[]=[$X,$m];$pt[]=[$X,1122];$p->route($pt,'#FFFFFF',14,54);}
    foreach($top as $i=>$q){$y=$ys[$i];$L=$i%2;$x=$L?self::L:210;$w=512;$sk[]=$ic=self::ic($q['title'],$sk,'wrench');$p->stop($L?$XR:$XL,$y,60,'','hi',$ic,'dark',0);
      $tz=self::size($q['title'],$w-36,18,24);$tn=self::ln(self::x($q['title']),$w-36,$tz,'t')>1?2:1;$th=self::high($q['title'],$w-36,$tz,2,'t');$do=self::one($q['fix']??'',$w-70,$z,2);$wy=preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u',self::x(($q['why']??'')?:($q['found']??'')));$wy=mb_strlen($wy[0])<45&&isset($wy[1])?$wy[1]:$wy[0];$lh=BoldKit::lh($z,1.13);
      $h=$th+10+($wy===''?0:min(2,self::ln($wy,$w,$z))*$lh+7)+($do===''?0:min(3,self::ln('Do this: '.$do,$w,$z))*$lh);$yy=$y-$h/2;$p->put($x,$yy,32,(string)($i+1),$tz,1,'hi','t');$yy=$p->put($x+34,$yy,$w-36,$q['title'],$tz,2,'#FFFFFF','t')+10;
      if($wy!=='')$yy=$p->put($x,$yy,$w,$wy,$z,2,'#FFFFFF','r',['l'=>1.13])+7;if($do!=='')$p->put($x,$yy,$w,$do,$z,$H-($yy-$y+$H/2)>=3*$lh?3:2,'#FFFFFF','r',['pre'=>'Do this:','prec'=>'hi','l'=>1.13]);}
    if($re){$m=count($re);$p->put(182,$B+20,500,'Later, the smaller things',17,1,'dark','t');$x0=$m>1?204:200;$d=$m>1?456/($m-1):0;$w=$m>1?min(190,$d-10):440;
      foreach($re as $i=>$q){$x=$x0+$i*$d;$p->stop($x,968,21,'#FFFFFF','main',$i+4,'#FFFFFF');$p->put($m>1?$x-$w/2:$x-20,997,$w,$q['title'],12,3,'dark','r',['a'=>$m>1?'center':'left','l'=>1.06]);}
    }else$p->ft='#FFFFFF';
    return $p;}

  // ---- 6 Ideas ----
  private static function ideas($v){
    $G=[];foreach([['On your Google profile',$v['maps_opportunities'],'do','map-pin'],['On your website',$v['website_opportunities'],'do','globe'],['To bring new people in',$v['marketing_ideas'],'what','megaphone'],['What others nearby do not offer yet',array_map(fn($q)=>['title'=>$q['gap'],'do'=>$q['win']??''],$v['market_gap']['items']),'do','lightbulb']] as $i=>$q)if($q[1]&&($i<3||count($G)<2))$G[]=$q;
    if(!$G)return null;$n=count($G);$c=$n>2?2:4;$tot=array_sum(array_map(fn($q)=>min($c,count($q[1])),$G));$p=new self('pale');$k=$p->k;$X=self::X;$T=$p->h1($tot===1?'One easy idea to bring more people':($tot<10?ucfirst(self::word($tot)):$tot).' easy ideas to bring more people','dark')+24;$x=92;$E=1046;$hh=min($n===1?700:480,($E-$T-26)/$n);if($n===1)$E=$T+$hh+60;
    $p->route([[$X,0],[$X,$T],[$x,$T],[$x,$E],[$X,$E],[$X,1122]],'main',14,40);
    foreach($G as $g=>[$hd,$r,$f,$ic]){$y=$T+34+$g*$hh;$p->stop($x,$y+44,40,'pale','hi',$ic,'dark',7);$p->put(160,$y+6,560,$hd,24,1,'dark','t');$yy=$y+60;$z=$n>2?14.2:13.5;$r=array_slice($r,0,$c);$rows=(int)ceil(count($r)/2);$rh=min(230,($hh-70)/$rows);$w=268;$sk=[];
      foreach($r as $i=>$q){$xx=160+($i%2)*($w+26);$Y=$yy+intdiv($i,2)*$rh;$sk[]=$q1=self::ic($q['title'],$sk);$p->k->disc($q1,$xx+21,$Y+23,21,'#FFFFFF',self::c('main'),24);$tz=self::size($q['title'],$w-52,14,16);if(self::ln(self::x($q['title']),$w-52,$tz,'t')>1)$tz=15;$p->put($xx+52,$Y+22-self::high($q['title'],$w-52,$tz,2,'t')/2,$w-52,$q['title'],$tz,2,'dark','t');
        $p->put($xx,$Y+56,$w,self::one($q[$f]??'',$w,$z,4),$z,max(2,min(6,(int)floor(($rh-62)/BoldKit::lh($z,1.12)))),'dark','r',['l'=>1.12]);}}
    return $p;}

  // ---- 7 Next 90 days ----
  private static function plan($v){
    $P=$v['plan'];if(!$P)return null;$p=new self('main');$k=$p->k;$X=self::X;$n=count($P);$t=$p->h1($n===1?'Your next 90 days':'Your next 90 days in '.self::word($n).' steps','#FFFFFF','The 12 small dots are 12 weeks. The bright ones show when.')+22;$O=array_slice($v['outcomes'],0,3);$R=$O?[]:array_filter(array_map(fn($q)=>$q['result']??'',$P));
    $x=98;$z=$n>2?13.5:15;$na=$n>2?2:3;$lw=$n>2?1:2;$w=548;$rh=$n>2?min(190,($O?572:($R?552:840))/$n):($O||$R?266:330);$e=$t+22+$n*$rh;$B=$O||$R?$e+48:1122;$p->route([[$X,0],[$X,$t],[$x,$t],[$x,$e],[$X,$e],[$X,$B]],'#FFFFFF',14,40);
    foreach($P as $i=>$q){$ac=array_slice((array)($q['actions']?:[]),0,$na);$tz=self::size($q['title'],$w,17,21);$h=27+self::high($q['title'],$w,$tz,2,'t')+6;foreach($ac as $s)$h+=self::high($s,$w-27,$z,$lw,'r',1.1)+4;$yc=$t+13+($i+.5)*$rh;$p->stop($x,$yc,38,'main','hi',$i+1,'dark',7);$y=$yc-$h/2;
      [$a,$b]=BoldKit::weeks($q['phase']??'',$i,$n);for($j=1;$j<=12;$j++)$p->dot(506+18*($j-.5),$y+12,6.6,$j>=$a&&$j<=$b?'hi':'ring');$p->put(172,$y,320,$q['phase']??'',14,1,'hi','b');$y=$p->put(172,$y+27,$w,$q['title'],$tz,2,'#FFFFFF','t')+6;
      foreach($ac as $s){$k->icon('check',181,$y+$z*.95,18,self::c('hi'),3);$y=$p->put(199,$y,$w-27,$s,$z,$lw,'#FFFFFF','r',['l'=>1.1])+4;}}
    if($O){$p->box(0,$B,794,1122-$B,'#FFFFFF')->route([[$X,$B],[$X,1122]],'main');$y=$p->put(self::L,$B+24,600,'What we aim for',22,1,'dark','t')+($B<780?34:16);$c=count($O);$w=(self::W-($c-1)*26)/$c;$sk=[];$mt=fn($q)=>trim(preg_replace('/\s*\(.*?\)/u','',$q['metric']));$mh=max(array_map(fn($q)=>self::high($mt($q),$w-62,13.5,2,'b',1.05),$O));
      foreach($O as $i=>$q){$x=self::L+$i*($w+26);$sk[]=$ic=self::ic($q['metric'],$sk,'target');$k->disc($ic,$x+25,$y+25,25,self::c('pale'),self::c('main'),28);$h=self::high($mt($q),$w-62,13.5,2,'b',1.05);$p->put($x+62,$y+25-$h/2,$w-62,$mt($q),13.5,2,'dark','b',['l'=>1.05]);$yy=$y+64;
        $tg=trim(preg_replace('/\s*\((aim|est\w*|estimate)\)/iu','',$q['target']??''));$tz=self::size($tg,$w,18,26);if(self::ln(self::x($tg),$w,$tz,'t')>1)$tz=self::size($tg,$w,16,22,2);$yy=$p->put($x,$yy,$w,$tg,$tz,2,'main','t')+6;$es=preg_match('/estimat|enquir/i',$q['metric'])?' Our estimate.':'';
        $a=($q['today']??'')!==''?'Today: '.self::low($q['today']).'.':'';$p->put($x,$yy,$w,trim($a.$es),13,2,'mut','r',['l'=>1.1]);}
    }elseif($R){$p->box(0,$B,794,1122-$B,'#FFFFFF')->route([[$X,$B],[$X,1122]],'main');$y=$p->put(self::L,$B+30,600,'What each step brings you',22,1,'dark','t')+34;$w=(self::W-($n-1)*22)/$n;foreach($R as $i=>$q){$x=self::L+$i*($w+22);$p->stop($x+26,$y+26,26,'','pale',$i+1,'main',0);$p->put($x,$y+66,$w,$q,$n>2?13.5:17,4,'dark','b');}
    }else$p->ft='#FFFFFF';
    return $p;}

  // ---- Small jobs for this week ----
  private static function week($v){
    $Q=$v['quick_wins'];if(!$Q)return null;$m=array_map('hexdec',str_split(substr(self::c('hi'),1),2));$bg=max($m)<230&&max($m)-min($m)<max($m)*.5?'pale':'hi'; // a dull highlight is no good for a whole page
    $p=new self($bg);$k=$p->k;$X=self::X;$n=count($Q);$y=$p->h1($n===1?'Do this small job this week':'Do these '.self::word($n).' small jobs this week','dark','You can do '.($n===1?'it':'them').' yourself, without us.');$T=$n<4?array_slice($v['trends'],0,3):[];$x=98;$t=$y+26;$B=$T?740:1122;$e=$B-62;$rh=min(200,($e-$t-30)/$n);$y0=$t+26+($e-$t-30-$rh*$n)/2;
    $p->route([[$X,0],[$X,$t],[$x,$t],[$x,$e],[$X,$e],[$X,$B]],'main',14,40);$z=$n>3?15:16;$sk=[];
    foreach($Q as $i=>$q){$y=$y0+$rh*($i+.5);$sk[]=$ic=self::ic($q['title'],$sk);$p->stop($x,$y,42,$bg,'#FFFFFF',$ic,'main',7);$w=540;$s=self::one($q['how']??'',$w,$z,3);$tz=self::size($q['title'],$w,18,25);$h=self::high($q['title'],$w,$tz,2,'t')+6+self::high($s,$w,$z,3);$a=$p->put(172,$y-$h/2,$w,$q['title'],$tz,2,'dark','t')+6;$p->put(172,$a,$w,$s,$z,3,'dark');}
    if($T){$p->box(0,$B,794,1122-$B,'#FFFFFF')->route([[$X,$B],[$X,1122]],'main');$p->put(self::L,$B+28,self::W,'What is changing around you',22,1,'dark','t');$n=count($T);$w=(self::W-($n-1)*26)/$n;foreach($T as $i=>$q){$x=self::L+$i*($w+26);$k->disc(self::ic($q['title'],[],'trending-up'),$x+26,$B+112,26,self::c('main'),'#FFFFFF',29);$yy=$p->put($x,$B+154,$w,$q['title'],15.5,2,'dark','t')+6;$p->put($x,$yy,$w,self::one($q['detail']??'',$w,13,4),13,4);}}else$p->ft='dark';
    return $p;}

  // ---- 8 Does it pay ----
  private static function pays($v){
    $r=$v['roi'];$W=array_slice($v['how_we_help'],0,3);if(!$r&&!$W)return null;$p=new self('#FFFFFF');$k=$p->k;$X=self::X;$S=170;$nc=fn($n)=>nf($n).' new customer'.($n==1?'':'s');
    if($r){$cy=$r['customers_year'];$cm=(int)ceil($r['customers_month']);$y=$p->h1($cy<=11?$nc($cy).' in a year '.($cy==1?'pays':'pay').' for our work':$nc($cm).' a month '.($cm===1?'pays':'pay').' for our work','dark','Each bar is one year of extra sales. The line is our price.');
      $cur=$v['cur'];$sc=$r['scenarios'];$mx=max(array_merge([$r['cost']],array_column($sc,'revenue')));$x0=self::L+160;$wm=self::W-160-112;$n=count($sc);$t=$y+30;$c=count($W);$hw=$c?(self::W-($c-1)*26)/$c:0;$rh=$c?min(132,max(92,(1050-$t-44-64-166-max(array_map(fn($q)=>self::high($q['service'],$hw,18.5,4,'t'),$W))-max(array_map(fn($q)=>self::high(self::one(($q['result']??'')?:($q['what']??''),$hw,15,5),$hw,15,5),$W)))/$n)):150;$px=$x0+$wm*$r['cost']/$mx;$h=$n*$rh;$hh=$W?60:70;$rr=$hh/2;
      foreach($sc as $i=>$q){$yy=$t+46+$i*$rh;$w=max($hh,$wm*$q['revenue']/$mx);$e=$q['extra'];$p->put(self::L,$yy-2,146,nf($e).' new',17,1,'dark','t');$p->put(self::L,$yy+25,148,($e==1?'customer':'customers').' a month',12,1,'mut');$p->box($x0,$yy,$w,$hh,'main',$rr);$cv=$px-$x0;
        if($cv>=$w-1)$p->box($x0,$yy,$w,$hh,'mid',$rr);elseif($cv>=$rr){$p->box($x0,$yy,$cv-1,$hh,'#FFFFFF')->box($x0,$yy,$hh,$hh,'mid',$rr)->box($x0+$rr,$yy,$cv-$rr,$hh,'mid');$m=min($x0+$hh,$x0+$w-$rr);if($m>$px)$p->box($px,$yy,$m-$px,$hh,'main');}
        $p->put($x0+$w+12,$yy+$rr-13,120,BoldKit::money($q['revenue'],$cur),15.5,1,'dark','t');}
      $pr='Our price: '.money($r['cost']).' for the first year';$pw=BoldKit::wid($pr,12.5,'b')*1.02+32;$lx=max(self::L,min($px-$pw/2,self::L+self::W-$pw));$p->box($px-2.5,$t+20,5,$h+12,'dark')->box($lx,$t-12,$pw,36,'hi',18);$p->put($lx+16,$t-5,$pw,$pr,12.5,1,'dark','b');
      $S=$p->put(self::L,$t+$h+44,self::W,'Our estimate: about '.money($r['customer_value']).' of sales per customer, before your own costs.',13.3,2,'mut')+40;}
    else{$y=$p->h1('This is how we can help you')+26;$n=count($W);$x=98;$e=1050;$rh=min(290,($e-$y-30)/$n);$e=$y+30+$rh*$n;$p->route([[$X,0],[$X,$y],[$x,$y],[$x,$e],[$X,$e],[$X,1122]],'main',14,40);$sk=[];
      foreach($W as $i=>$q){$yy=$y+15+$rh*($i+.5);$sk[]=$ic=self::ic($q['service'],$sk,'handshake');$p->stop($x,$yy,42,'#FFFFFF','hi',$ic,'dark',7);$w=540;$s=self::x($q['what']??'');$a=self::x($q['result']??'');$a1=$yy-(self::high($q['service'],$w,21,2,'t')+18+self::high($s,$w,14,4)+self::high($a,$w,14,2,'b'))/2;$a1=$p->put(176,$a1,$w,$q['service'],21,2,'dark','t')+9;$a1=$p->put(176,$a1,$w,$s,14,4,'dark','r',['whole'=>1])+9;$p->put(176,$a1,$w,$a,14,2,'main','b');}
      return $p;}
    if($W){$D=100;$p->route([[$X,0],[$X,$S],[22,$S],[22,$S+$D],[$X,$S+$D],[$X,1122]],'main',14,46);$y=$S+$D;$n=count($W);$w=(self::W-($n-1)*26)/$n;$sk=[];$p->put(self::L,$y-74,480,'This is how we can help',20,1,'dark','t');$yt=$y+56;$mt=max(array_map(fn($q)=>self::high($q['service'],$w,18.5,4,'t'),$W));
      foreach($W as $i=>$q){$x=self::L+$i*($w+26);$sk[]=$ic=self::ic($q['service'],$sk,'handshake');$p->stop($x+38,$y,36,'#FFFFFF','hi',$ic,'dark',7);$p->put($x,$yt,$w,$q['service'],18.5,4,'dark','t');$s=($q['result']??'')?:($q['what']??'');$p->put($x,$yt+$mt+10,$w,self::one($s,$w,15,5),15,5);}
    }else$p->route([[$X,0],[$X,1122]],'main');
    return $p;}

  // ---- 9 Closing ----
  private static function closing($v){
    $a=$v['agency'];$F=$v['findings'];$p=new self('pale');$k=$p->k;$X=self::X;$B=700;$R=128;$cx=$X-$R;$cy=864;$p->box(0,$B,794,1122-$B,'main')->route([[$X,0],[$X,$B]],'main',30)->route([[$X,$B],[$X,$cy]],'hi',30);
    $k->s("<circle cx='$cx' cy='$cy' r='$R' fill='none' stroke='".self::c('hi')."' stroke-width='30'/>");if($F)$k->t($cx-4,$cy+58,'1',164,'#FFFFFF','m',2);else$k->icon('message-circle',$cx,$cy,120,'#FFFFFF',1.6);
    $p->h.='<div style="position:absolute;left:48px;top:46px">'.self::logo('pale',150,360).'</div>';
    $y=$p->put(self::L-2,234,640,$F?'Shall we start with number one?':'Shall we talk?',$F?56:66,3,'dark','t',['l'=>.86])+18;
    $s=$v['closing']!==''?$v['closing']:'Tell us what matters most to you. We go through this report with you on a short, free call.';$y=min(616,max(540,$p->put(self::L,$y,630,$s,16,5,'dark','r',['whole'=>1,'l'=>1.18])+36));$x=self::L;
    foreach([[$v['book'],$v['cta'],'main','#FFFFFF'],[DesignSimple::wa($v['name']),'WhatsApp us','hi','dark']] as [$u,$s,$bg,$c])if($u){$s=BoldKit::cut(self::x($s),40);$w=BoldKit::wid($s,12.5,'b')*1.02+56;$p->box($x,$y,$w,52,$bg,26);$p->raw($x,$y+14,$w-4,'<a href="'.e($u).'" style="color:'.self::c($c).';text-decoration:none">'.e($s).'</a>',12.5,$c,'b',['a'=>'center']);$x+=$w+12;}
    $y=$p->put(self::L,$B+34,370,$a['name'],22,1,'#FFFFFF','t')+14;
    foreach([['phone',$a['phone'],'tel:'.preg_replace('/[^\d+]/','',(string)$a['phone'])],['mail',$a['email'],'mailto:'.$a['email']],['globe',$a['website'],'https://'.$a['website']],['user-round',linkedin_short(),linkedin_url()]] as [$ic,$s,$u])if((string)$s!==''){$k->icon($ic,self::L+12,$y+13,23,self::c('hi'));$z=self::size($s,350,10.5,13.5,1,'r');$p->raw(self::L+38,$y+(13.5-$z)*.8+1,360,'<a href="'.e($u).'" style="color:#FFFFFF;text-decoration:none">'.e(self::x($s)).'</a>',$z,'#FFFFFF');$y+=37;}
    $src=[];foreach($v['sources'] as $q){$s=trim(($q['publisher']??'')?:($q['title']??''));if($s!=='')$src[$s]=$s.(($q['year']??'')!==''?' '.$q['year']:'');}
    if($a['about'])$p->put(self::L,$y+12,390,self::one($a['about'],390,12.5,4),12.5,max(1,min(4,(int)floor((($src?1014:1060)-$y-12)/BoldKit::lh(12.5,1.15)))),'#FFFFFF');
    if($src)$p->put(self::L,1018,390,implode(', ',$src),8.8,3,'#FFFFFF','r',['pre'=>'Where the numbers come from:','l'=>1.08]);
    if($F){$p->put($cx-145,$cy+$R+26,290,$F[0]['title'],12.5,2,'#FFFFFF','b',['a'=>'center','l'=>1]);}
    $p->ft='#FFFFFF';return $p;}

  static function doc(array $v):string{
    $v['name']=DesignSimple::name($v['name'],$v['category']?:'Your business');$sn=BoldKit::short($v['name'],64,$v['city']);
    $P=array_values(array_filter([self::cover($v,$sn),self::today($v),self::nearby($v),self::journey($v),self::fix($v),self::ideas($v),self::plan($v),self::week($v),self::pays($v),self::closing($v)]));$n=count($P);$o='';
    foreach($P as $i=>$p){if($p->ft!==''){$p->put(self::L,1080,400,BoldKit::cut($sn,52),8.8,1,$p->ft);$p->put(self::L+366,1080,300,self::x($v['agency']['name']).', page '.($i+1),8.8,1,$p->ft,'r',['a'=>'right']);}
      $o.='<div style="position:relative;width:794px;height:1122px;overflow:hidden;background:'.self::c($p->bg).($i<$n-1?';page-break-after:always':'').'">'.$p->k->pdf(0,0).$p->h.'</div>';}
    return '<!doctype html><html><head><meta charset="utf-8"><title>'.e(self::x($v['name'])).'</title><style>'.DesignSimple::faces().'@page{size:A4 portrait;margin:0}body{margin:0;font-family:\''.DesignSimple::face()[1].'\',sans-serif;color:'.self::c('dark').'}b{font-weight:600}</style></head><body>'.$o.'</body></html>';}}
