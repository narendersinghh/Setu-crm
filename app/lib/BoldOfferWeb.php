<?php
// Online page of a proposal in the look "Bold & clear". The base style (colours, type, route line, buttons) is BoldWeb::CSS, so report and proposal always match; CSS below holds only what a proposal adds.
// $d = ProposalView::data(). Prices are printed exactly as given there, always with their label and note.
final class BoldOfferWeb{
  // Signs like "2–3 weeks" and "Services – one page each" in plain words
  private static function x($s){return preg_replace(['/(\d)\s*[–—]\s*(\d)/u','/\s+[–—]\s+/u'],['$1 to $2',', '],trim((string)$s));}
  private static function t($s){return Report::t(self::x($s));}
  private static function ic($n,$w=1.9){return BoldKit::svg($n,'',$w);}
  private static function num($n){return ['none','one','two','three','four','five','six','seven','eight','nine','ten','eleven','twelve'][$n]??nf($n);}
  // The first $n sentences
  private static function one($s,$n=1,$max=170){$s=trim((string)$s);$q=preg_split('/(?<=[.!?…।])\s+(?=[\p{Lu}\p{Lo}\d"“₹])/u',$s);$o='';foreach($q as $i=>$x){if($i>=$n&&!preg_match('/\b(Dr|Mr|Mrs|Ms|St|No|Rs)\.$/u',$o))break;$o.=($o===''?'':' ').$x;}return BoldKit::cut($o,$max*$n);}
  private static function sec($cls,$icon,$h,$lead,$b,$id=''){
    return '<section class="'.$cls.'"'.($id?' id="'.$id.'"':'').'><div class="w"><i class="ln"></i><header class="hd"><span class="st">'.self::ic($icon).'</span><h2>'.self::t($h).'</h2>'.($lead!==''?'<p class="ld">'.self::t($lead).'</p>':'').'</header>'.$b.'</div></section>';}
  private static function ring($f,$c,$track,$sw){$r=200-$sw/2;$f=max(0,min(1,$f));
    return '<svg class="rg" viewBox="0 0 400 400" aria-hidden="true">'.($track?"<circle cx='200' cy='200' r='$r' fill='none' stroke='$track' stroke-width='$sw'/>":'').($f>0?BoldKit::arc(200,200,$r,0,$f,$c,$sw):'').'</svg>';}
  // Same as in BoldWeb: the logo for light backgrounds stands free when most of it can be seen
  private static function logo($bg,$h,$mw){
    $x=DesignSimple::logo($bg,$h,$mw);[$f,$chip]=Report::logoPick($bg);$f=ROOT.'/'.ltrim($f,'/');if($chip!==''||strpos($x,'<span')!==0||!function_exists('imagecreatefromstring')||!($i=@imagecreatefromstring((string)@file_get_contents($f))))return $x;
    $w=imagesx($i);$z=imagesy($i);if(!imageistruecolor($i))imagepalettetotruecolor($i);$n=$ok=0;for($a=0;$a<$w;$a+=max(1,intdiv($w,90)))for($b=0;$b<$z;$b+=max(1,intdiv($z,50))){$p=imagecolorat($i,$a,$b);if(($p>>24&127)<60){$n++;$ok+=DesignSimple::contrast(sprintf('#%06x',$p&0xFFFFFF),$bg)>=3?1:0;}}
    if(!$n||$ok/$n<.7)return $x;if($w/$z*$h>$mw)$h=$mw*$z/$w;return '<img src="'.Report::fileUri($f).'" alt="'.e(setting('company_name')).'" style="height:'.round($h).'px;width:'.round($h*$w/$z).'px">';}
  // Icon for a page of the website or a step of the work
  private static function pageIcon($s,$skip){
    foreach(['building-2'=>'/^(home|start)\b/i','user-round'=>'/doctor|trainer|faculty|team|about|credential/i','layout-grid'=>'/product|categor|project|propert|rooms|portfolio|arrival/i','camera'=>'/galler|photo|before|facilit/i','star'=>'/review|testimon|result|certificat/i','calendar-check'=>'/book|appoint|reserv|timetable|class|visit us/i','tag'=>'/price|menu|plan|package|offer|fee/i','file-text'=>'/quote|estimate|guide|enquiry|form|admission/i','message-circle'=>'/question|faq|help/i','map-pin'=>'/contact|map|location|area|nearby/i','stethoscope'=>'/treatment/i','wrench'=>'/service|how we/i'] as $n=>$r)if(!in_array($n,$skip,true)&&preg_match($r,$s))return $n;
    return BoldKit::iconFor($s,$skip,'file-text');}
  // Lines of text that fit into $w pixels at $pt points, at most $n
  private static function wrap($s,$w,$pt,$n){$o=[];$l='';foreach(preg_split('/\s+/u',trim((string)$s)) as $q){if($l!==''&&BoldKit::wid($l.' '.$q,$pt,'t')>$w){$o[]=$l;$l=$q;}else $l.=($l===''?'':' ').$q;}$o[]=$l;if(count($o)>$n){$o=array_slice($o,0,$n);$o[$n-1]=rtrim($o[$n-1],' ,&-').'…';}
    return array_map(function($x)use($w,$pt){while(BoldKit::wid($x,$pt,'t')>$w&&mb_strlen($x)>4)$x=mb_substr(rtrim($x,'…'),0,-1).'…';return $x;},$o);}
  private static function stars($K,$x,$y,$z,$r,$c,$off){for($i=0;$i<5;$i++)$K->s("<g transform='translate(".($x+$i*$z*1.12)." $y) scale(".round($z/24,3).")' fill='".($r>=$i+.75?$c:$off)."'>".BoldKit::ICON['star']."</g>");}

  // ---------- Pictures of the cover ----------
  // First idea of the website on a phone: the real name, rating and a call button
  private static function phone($d,$nm){
    $c=fn($n)=>ReportTheme::c($n);$K=new BoldKit(300,560);$W='#FFFFFF';$K->s("<rect width='300' height='560' rx='46' fill='".$c('dark')."'/><rect x='12' y='12' width='276' height='536' rx='35' fill='$W'/><rect x='112' y='22' width='76' height='9' rx='4.5' fill='".$c('dark')."'/>");
    $y=74;foreach(self::wrap($nm,204,18,2) as $s){$K->t(30,$y,$s,24,$c('main'),'l',2);$y+=28;}$K->s("<path d='M250 58h20M250 66h20M250 74h20' stroke='".$c('dark')."' stroke-width='3' stroke-linecap='round'/>");
    $t=$y-8;$sl=$d['cat']!==''?$d['cat'].($d['city']!==''?' in '.$d['city']:''):'Welcome';$L=self::wrap($sl,216,19.5,3);$h=92+count($L)*30;$K->s("<rect x='24' y='$t' width='252' height='$h' rx='22' fill='".$c('main')."'/>");
    $K->disc(BoldKit::iconFor($d['cat'],[],'building-2'),62,$t+44,26,$c('hi'),$c('dark'),30);$yy=$t+102;foreach($L as $s){$K->t(42,$yy,$s,26,$W,'l',2);$yy+=30;}$y=$t+$h+18;
    if($d['rating']>0&&$d['reviews']>0){self::stars($K,26,$y,26,$d['rating'],$c('hi'),$c('route'));$K->t(184,$y+22,nf($d['rating'],1),24,null,'l',2);$y+=42;}
    foreach([['phone','Call now','hi'],['message-circle','WhatsApp','pale']] as [$i,$s,$b]){$K->s("<rect x='24' y='$y' width='252' height='52' rx='26' fill='".$c($b)."'/>")->icon($i,90,$y+26,24,$c('dark'),2.3)->t(114,$y+34,$s,23,null,'l',1);$y+=62;}
    if($y<480)foreach([['map-pin',24],['camera',110],['star',196]] as [$i,$x])$K->s("<rect x='$x' y='$y' width='80' height='".(524-$y)."' rx='16' fill='".$c('pale')."'/>")->icon($i,$x+40,$y+(524-$y)/2,30,$c('main'));
    return $K->web('First idea of a website for '.$nm.' on a phone','ph');}
  // One large pin with the rating on a small street map
  private static function pin($d){
    $c=fn($n)=>ReportTheme::c($n);$K=new BoldKit(400,400);$K->s("<defs><clipPath id='mc'><circle cx='200' cy='200' r='168'/></clipPath></defs><g clip-path='url(#mc)'><rect width='400' height='400' fill='".$c('pale')."'/><g stroke='#FFFFFF' stroke-width='16' fill='none'><path d='M0 120H400M0 316H400M96 0V400M312 0V400'/><path d='M0 220H400M204 0V400' stroke-width='8'/></g>".BoldKit::pin(96,178,19,$c('mid')).BoldKit::pin(322,252,19,$c('mid')).BoldKit::pin(140,352,16,$c('mid'))."</g>".BoldKit::pin(200,320,86,$c('main')));
    if($d['rating']>0){$K->t(200,190,nf($d['rating'],1),74,'#FFFFFF','m',2);self::stars($K,143,206,20,$d['rating'],$c('hi'),$c('ring'));}else $K->icon('star',200,172,80,$c('hi'),1.7);
    return $K->web($d['rating']>0?'Your place on the map with '.nf($d['rating'],1).' stars':'Your place on the map','pn1');}

  // ---------- Sections ----------
  private static function cover($d){
    $nm=BoldKit::short($d['name'],90,$d['city'])?:$d['name'];$k=max(array_map(fn($x)=>BoldKit::wid($x,75,'t'),preg_split('/[\s-]+/u',$nm)))/100;$l=mb_strlen($nm);[$a,$b,$x]=$l<=24?[17,9.6,160]:($l<=42?[12.5,6.4,100]:[9.6,4.5,70]);
    return '<section class="m cov of"><div class="w"><div class="ct"><p class="kk">'.($d['web']?'A new website for':($d['site']?'A better website for':'Our offer for')).'</p><h1 style="--k:'.round($k,2).';--a:'.$a.'vw;--b:'.$b.'vw;--x:'.$x.'px">'.self::t($nm).'</h1><p class="ld">'.self::t(BoldKit::cut($d['head'],150)).'</p><p class="bt"><a class="b2" href="#'.($d['show']?'price':($d['pages']?'get':'start')).'">'.(!$d['show']?'See what you get':($d['one']||$d['yr']?'See your price':'What does it cost?')).'</a></p></div>'
      .'<div class="big'.($d['site']?' hasph':'').'"><i class="dn"></i>'.($d['site']?'<svg class="rg" viewBox="0 0 400 400" aria-hidden="true"><circle cx="200" cy="200" r="182" fill="'.ReportTheme::c('ring').'" stroke="'.ReportTheme::c('hi').'" stroke-width="36"/></svg>':self::ring(1,ReportTheme::c('hi'),'',36)).'<i class="tl"></i>'.($d['site']?self::phone($d,$nm):self::pin($d)).'</div>'.($d['site']?'<p class="when">A first idea. We make the real design together with you.</p>':'').'</div></section>';}

  private static function found($d){
    $b='';foreach($d['why'] as [$a,$s]){$cl='';
      if(preg_match('~^(\d+) / 100$~',$a,$m)){$n=(int)$m[1];$pic=self::ring($n/100,ReportTheme::c($n<60?'bad':'main'),ReportTheme::c('route'),44).'<b>'.$n.'</b>';$h=strpos($s,'Google Maps')!==false?'Your Google profile':'Your website';$s=preg_replace('/^This is the score of .*? in our check\. /','Score out of 100. ',$s);$cl=$n<60?'bad':'';}
      elseif(strpos($a,'star')!==false){$pic=self::ring($d['rating']/5,ReportTheme::c('hi'),ReportTheme::c('route'),44).'<b>'.nf($d['rating'],1).'</b>';$h=$a;}
      else{$pic='<svg class="rg" viewBox="0 0 400 400" aria-hidden="true"><circle cx="200" cy="200" r="188" fill="none" stroke="'.ReportTheme::c('bad').'" stroke-width="22" stroke-linecap="round" stroke-dasharray="1 42.800"/></svg>'.self::ic('globe');$h=$a==='No website'?'No website yet':$a;$cl='bad';}
      $b.='<li class="'.$cl.'"><span class="fr">'.$pic.'</span><div><h3>'.self::t($h).'</h3><p>'.self::t($s).'</p></div></li>';}
    return $b?self::sec('wh fo','search','This is what we found','','<ul class="fd3 n'.count($d['why']).'">'.$b.'</ul>'.($d['intro']!==''?'<p class="in">'.self::t(self::one($d['intro'],2)).'</p>':'')):'';}

  // Pages of the website, or steps of the work, as stops on the route: [[small label, title, note], …]
  private static function stops($d){
    $o=[];foreach($d['pages'] as [$a,$b]){if($d['web']){$o[]=['',$a,$b];continue;}
      if(preg_match('/^(.{2,70}?)(?:\s*:|\s+[–—])\s+(.+)$/us',$b,$m))$o[]=[$a,$m[1],mb_strtoupper(mb_substr($m[2],0,1)).mb_substr($m[2],1)];else $o[]=$b===''?['',$a,'']:[$a,$b,''];}
    return $o;}
  private static function route($R){
    $u=[];$h=[];foreach($R as [$l,$s,$n]){$i=self::pageIcon($s,$u);$u[]=$i;if(count($u)>12)$u=[];$h[]='<div class="sp"><span>'.self::ic($i).'</span><div>'.($l!==''?'<small>'.self::t($l).'</small>':'').'<h3>'.self::t(BoldKit::cut($s,70)).'</h3>'.($n!==''?'<p>'.self::t(BoldKit::cut($n,110)).'</p>':'').'</div></div>';}
    $n=count($h);$per=$n<=5?$n:($n===6||$n===9?3:4);$q=array_chunk($h,$per);$o='';foreach($q as $i=>$r)$o.='<li style="--p:'.$per.'"><i class="a"></i>'.($i?'':'<i class="b"></i>').implode('',$r).'</li>';
    return '<ol class="rt">'.$o.(count($q)%2?'<li class="nl" aria-hidden="true"><i class="a"></i></li>':'').'</ol>';}
  private static function get($d){
    $R=self::stops($d);$n=count($R);$tm=self::x($d['time']);if(!$R)return $d['web']||$d['intro']===''?'':($d['why']?'':self::sec('p','rocket','This is what we do for you',self::one($d['intro'],2),''));
    $m=array_slice($R,9);$R=array_slice($R,0,9);$more='';foreach($m as [$l,$s,$x])$more.='<li><h4>'.self::t($s).'</h4>'.($x!==''?'<p>'.self::t($x).'</p>':'').'</li>';
    $ld=$d['web']?($n===1?'One page with everything on it.':ucfirst(self::num($n)).' pages. Each one answers a question your customers have.'):($tm!==''?(preg_match('/^(starts?|ready|from|within)\b/i',$tm)?$tm.'.':'Ready in '.$tm.'.'):'');if(!$d['why']&&$d['intro']!=='')$ld=self::one($d['intro'],2);
    return self::sec('p sna ge',$d['web']?'globe':'rocket',$d['web']?'This is your new website':'This is what we do for you',$ld,self::route($R).($more?'<details class="all"><summary>Show '.self::num(count($m)).' more</summary><div><ul class="mo">'.$more.'</ul></div></details>':''),'get');}

  private static function feats($d){
    $F=$d['feat'];if(!$F)return '';$G=['So people can reach you'=>[],'So people find you on Google'=>[],'So it works well every day'=>[]];
    foreach($F as $s)$G[preg_match('/call button|whatsapp|form\b|enquir(y|ies) (form|that)|book|appoint|reserv|direct|order|request|quote/i',$s)&&!preg_match('/count|track|review request|visitors/i',$s)?'So people can reach you':(preg_match('/google|found|find you|nearby|search|post|review|maps|ads?\b|entries|brings?/i',$s)&&!preg_match('/count|track/i',$s)?'So people find you on Google':'So it works well every day')][]=$s;
    [$a,$b]=array_keys($G);if(count($G[$b])===1&&$G[$a]){$G=['So people find you and reach you'=>array_merge($G[$a],$G[$b])]+array_slice($G,2);} // no group with a single line
    $G=array_filter($G);if(count($F)<5||count($G)<2)$G=[''=>$F];$u=[];$o='';$n=0;$more='';
    foreach($G as $h=>$r){$o.='<div>'.($h!==''?'<h3>'.$h.'</h3>':'').'<ul>';foreach($r as $s){$u[]=$i=BoldKit::iconFor($s,$u,'check');if(count($u)>9)$u=[];if(++$n>14)$more.='<li><span>'.self::ic($i).'</span>'.self::t($s).'</li>';else $o.='<li><span>'.self::ic($i).'</span>'.self::t(BoldKit::cut($s,90)).'</li>';}$o.='</ul></div>';}
    return self::sec('m fe','list-checks','All of this is included','','<div class="fg n'.count($G).'">'.$o.'</div>'.($more?'<details class="all"><summary>Show '.self::num($n-14).' more</summary><div class="fg"><ul>'.$more.'</ul></div></details>':''));}

  private static function gains($d){
    $b='';$u=[];foreach($d['ben'] as [$a,$s]){$u[]=$i=BoldKit::iconFor($a.' '.$s,$u,'thumbs-up');$b.='<li><span class="di">'.self::ic($i).'</span><h3>'.self::t($a).'</h3>'.($s!==''?'<p>'.self::t(self::one($s)).'</p>':'').'</li>';}
    return $b?self::sec('p ga','thumbs-up','This is what changes for you','','<ul class="bn n'.count($d['ben']).'">'.$b.'</ul>'):'';}

  private static function work($d){
    if(!$d['web'])return '';$b='';foreach(ProposalView::WEB as $i=>[$a,$s])$b.='<li><span class="no">'.($i+1).'</span><div><h3>'.self::t($a).'</h3><p>'.self::t($s).'</p></div></li>';$tm=self::x($d['time']);
    return self::sec(($d['pages']||$d['feat']||$d['ben']?'wh':'p').' wo','handshake','How we work together','',($tm!==''?'<p class="tm"><strong>'.self::t($tm).'</strong>'.(preg_match('/^start/i',$tm)?'':'from our first call to your open website').'</p>':'').'<ol class="ps hw" style="--n:4">'.$b.'</ol>');}

  private static function price($d){
    $r=[];if($d['one'])$r[]=[$d['yr']?'To start':'The full price',$d['one'],'You pay this once.'];if($d['yr'])$r[]=[$d['yr'][0],$d['yr'][1],$d['yr'][2].'.'];$b='';$n=count($r);
    foreach($r as [$l,$p,$s])$b.='<li><span>'.self::t($l).'</span><strong>'.self::t($p).'</strong><p>'.self::t($s).'</p></li>';
    if($b)$b='<ul class="pz n'.$n.'">'.$b.'</ul>';
    $q=$d['pay'];$how=$q?'<details class="all"><summary>How we counted</summary><div><p>'.self::t($q['text']).'</p></div></details>':'';$ask=$d['book']?'<p class="bt"><a class="b1" href="'.e(safe_url($d['book'])).'">'.self::t($d['cta']).'</a></p>':'';
    // Prices hidden: what new customers could bring, and nothing at all when the value of a customer is not known
    if(!$d['show']){if(!$q)return '';foreach($q['scenarios'] as $i=>$x)$b.='<li'.($i?' class="s2"':'').'><span>'.$x['extra'].' new customer'.($x['extra']===1?'':'s').' a month</span><strong>'.self::t(setting('currency_symbol','₹').nf($x['revenue'])).'</strong><p>of extra sales in a year</p></li>';
      return self::sec('h pc','user-round','What new customers can bring you','This is our estimate, not a promise.','<ul class="pz ga">'.$b.'</ul>'.$how.($d['later']?'<p class="ex1">'.self::ic('megaphone').'<span><b>If you like, we also bring you customers from Google every month.</b> You can decide this later.</span></p>':'').$ask);}
    if($n&&$q)$b.='<div class="py"><h3 class="h3">'.self::t($q['head']).'</h3><p>This is our estimate.</p>'.$how.'</div>';
    if($d['extra'])$b.='<p class="ex1">'.self::ic('megaphone').'<span><b>If you like, we also bring you customers from Google every month.</b> Price: '.self::t($d['extra']).'. You can decide this later.</span></p>';
    return self::sec('h pc','tag',$n?'Your price':'Your price depends on what you need',$n?($d['feat']?'Everything above is included.':''):'Tell us a little about your business. We send you a clear price in writing.',$b.$ask,'price');}

  private static function ask($d){
    $b='';foreach($d['faq'] as [$q,$a])if($a!=='')$b.='<details><summary>'.self::t($q).'</summary><p>'.self::t($a).'</p></details>';
    $s='';foreach($d['samples'] as [$l,$u,$h])$s.='<li><a href="'.e(safe_url($u)).'" target="_blank" rel="noopener"><span><b>'.self::t($l).'</b>'.($h!==$l?'<small>'.e(BoldKit::cut($h,44)).'</small>':'').'</span>'.self::ic('arrow-right',2.2).'</a></li>';
    if($s)$s='<ul class="sa">'.$s.'</ul>';
    return ($b?self::sec('wh qa','message-circle','Good questions','','<div class="qq">'.$b.'</div>'):'').($s?self::sec('p','eye','See some of our work','',$s):'');}

  private static function close($d){
    $t=fn($s)=>self::t($s);$tel=preg_replace('/[^\d+]/','',$d['phone']);$lg=self::logo(ReportTheme::c('pale'),200,520);$li=linkedin_url();$ct='';
    foreach([['phone',$d['phone'],$tel?'tel:'.$tel:''],['mail',$d['email'],$d['email']?'mailto:'.$d['email']:''],['globe',$d['site_url'],$d['site_url']?'https://'.$d['site_url']:''],['user-round',$li?linkedin_short():'',$li]] as [$i,$s,$u])if($s&&$u)$ct.='<li><a href="'.e($u).'"'.(strpos($u,'http')===0?' target="_blank" rel="noopener"':'').'>'.self::ic($i).'<span>'.$t($s).'</span></a></li>';
    return '<section class="p en1" id="start"><div class="w"><i class="ln"></i>'.($lg?'<div class="lg">'.$lg.'</div>':'').'<h2 class="hq">Shall we start?</h2><p class="ld">The first step is a short, free call. We answer your questions and agree on what comes next.</p><p class="bt">'
      .($d['book']?'<a class="b1" href="'.e(safe_url($d['book'])).'">'.$t($d['cta']).'</a>':'').($d['wa']?'<a class="b2" href="'.e($d['wa']).'" target="_blank" rel="noopener">'.self::ic('message-circle',2.1).'WhatsApp us</a>':'').($tel?'<a class="b3" href="tel:'.e($tel).'">'.self::ic('phone',2.1).'Call us</a>':'').'</p></div></section>'
      .'<section class="m en2"><div class="w"><div class="big"><i class="tl"></i>'.self::ring(1,ReportTheme::c('hi'),'',36).'<p><span class="bi">'.self::ic('phone',1.6).'</span><b>A short, free call</b></p></div><div class="ab"><h3 class="h3">'.$t($d['co']).'</h3><ul>'.$ct.'</ul>'.(($cr=Software::creative())?'<p class="cmk"><b>'.$t($cr[0]).'</b> <a href="'.e(linkedin_url()).'" target="_blank" rel="noopener">'.$t($cr[1]).'</a></p>':'').($d['about']!==''?'<p class="tx">'.$t(self::one($d['about'])).'</p>':'').'</div></div></section>';}

  static function page(array $d):string{
    $nm=BoldKit::short($d['name'],90,$d['city'])?:$d['name'];foreach(['head','intro'] as $k)$d[$k]=str_replace($d['name'],$nm,$d[$k]); // the short name inside sentences
    $o=self::cover($d).self::found($d).self::get($d).self::feats($d).self::gains($d).self::work($d).Software::web(Software::data($d['cat']),fn(...$a)=>self::sec(...$a)).self::price($d).self::ask($d).self::close($d);
    $vr='';foreach(['main','hi','dark','pale','route','mid','soft','ring','mut','hip','bad','badt','badp'] as $n)$vr.="--$n:".ReportTheme::c($n).';';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Proposal for '.self::t($d['name']).'</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Inter+Tight:wght@600;700;800&amp;display=swap"><style>:root{'.$vr.'}'.strtr(BoldWeb::CSS.Software::CSS.self::CSS,DesignSimple::stacks()).'</style></head><body>'.$o.'</body></html>';}

  // Names of BoldWeb::CSS used here: w hd st ln cov ct big tl dn rg ld bt b1 b2 b3 all di ps no en1 en2 ab lg hq
  const CSS='
@media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
.kk{font-size:clamp(20px,1.9vw,27px);font-weight:600;color:var(--hip);margin-bottom:12px}.of .bt{margin-top:26px}.of .b2{color:var(--dark)}.ph,.pn1{position:absolute}.ph{width:72%;left:14%;top:50%;transform:translateY(-50%);overflow:visible}.pn1{inset:0;width:100%;height:100%}.ph text,.pn1 text{font-family:§B}.ph .ht,.pn1 .ht{font-family:§H;letter-spacing:-.005em;word-spacing:.1em}.of>.w>.big.hasph{margin-top:88px;margin-bottom:58px}.of .when{margin-top:34px}
.fd3{display:grid;gap:30px;margin-top:34px}.fd3 li{display:grid;grid-template-columns:96px 1fr;gap:18px}.fr{position:relative;width:96px;height:96px;display:flex;align-items:center;justify-content:center}.fr b{font:700 32px/1 §H;letter-spacing:-.02em}.fr .ic{width:42px;height:42px;color:var(--badt)}.fd3 h3{font-size:26px;margin:4px 0 6px}.bad h3,.bad .fr b{color:var(--badt)}.in{font:700 23px/1.32 §H;word-spacing:.06em;margin-top:34px;max-width:30em}
.rt{margin-top:32px;position:relative}.rt i,.nl{display:none}.sp{position:relative;display:grid;grid-template-columns:56px 1fr;gap:14px;padding-bottom:22px;align-items:center}.sp::before{content:"";position:absolute;left:22px;top:0;bottom:0;width:var(--l);background:var(--ln)}.rt li:nth-last-child(1 of :not(.nl)) .sp:last-child::before{bottom:auto;height:40px}.sp>span{position:relative;width:56px;height:56px;border-radius:50%;background:var(--hi);display:flex;align-items:center;justify-content:center;align-self:start}.sp>span .ic{width:28px;height:28px}.sp h3{font-size:22px;line-height:1.2}.sp small{display:block;font-weight:600;color:var(--main);font-size:16px}.sp p{font-size:17px;line-height:1.4;margin-top:3px}.mo{display:grid;gap:14px}
.fg{display:grid;gap:36px;margin-top:30px}.fg h3{font-size:25px;color:var(--hi);margin-bottom:16px}.fg ul{display:grid;gap:13px}.fg li{display:grid;grid-template-columns:44px 1fr;gap:14px;align-items:center;font-size:19px;line-height:1.35}.fg li span{width:44px;height:44px;border-radius:50%;background:var(--hi);color:var(--dark);display:flex;align-items:center;justify-content:center}
.bn{display:grid;gap:26px;margin-top:32px}.bn li{display:grid;grid-template-columns:60px 1fr;gap:4px 16px}.bn .di{grid-row:span 2}.bn h3{font-size:24px;align-self:end}.bn p{grid-column:2}.bn li>h3:last-child{align-self:center;grid-row:span 2}
.tm{margin-top:26px;font-size:19px}.tm strong{display:block;font-size:clamp(46px,7vw,104px);line-height:1;letter-spacing:-.025em;color:var(--main);margin-bottom:8px}.hw p{margin-top:6px}.hw>li::before{background:var(--main)}
.pz{display:grid;gap:30px;margin-top:30px}.pz span{display:block;font-size:20px;font-weight:600}.pz strong{display:block;font-size:clamp(64px,10.5vw,168px);line-height:1;letter-spacing:-.03em;margin:4px 0 8px -.03em;color:var(--main)}.pz p{font-size:19px}.ga .s2 strong{font-size:clamp(40px,5vw,76px)}.pc .ga+.all{margin-top:30px}.py{margin-top:38px}.pp{display:flex;flex-wrap:wrap;gap:8px}.pp span{width:50px;height:50px;border-radius:50%;background:var(--main);color:#FFFFFF;display:flex;align-items:center;justify-content:center}.pp .ic{width:28px;height:28px}.py .h3{margin:18px 0 6px}.py .all{margin-top:18px}.ex1{display:flex;gap:16px;background:#FFFFFF;border-radius:24px;padding:20px;margin-top:32px;max-width:820px}.ex1 .ic{width:32px;height:32px;color:var(--main)}.h .b1:focus-visible{outline-color:var(--dark)}
.qq{margin-top:26px;max-width:900px;border-bottom:3px solid var(--route)}.qq details{border-top:3px solid var(--route)}.qq summary{padding:16px 0;font:700 22px/1.25 §H;word-spacing:.05em}.qq details p{padding:0 40px 22px 0}.sa{display:grid;gap:12px;margin-top:30px}.sa a{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:64px;background:#FFFFFF;border-radius:22px;padding:16px 20px;text-decoration:none;font-size:20px;overflow-wrap:anywhere}.sa small{display:block;color:var(--mut)}.sa .ic{color:var(--main)}
@media(max-width:699px){.hw p{margin-top:4px}.of .ld{font-size:20px}}
@media(min-width:700px){.of>.w>.big.hasph{margin-bottom:60px}.fd3{grid-template-columns:repeat(3,1fr);gap:40px}.fd3.n1{grid-template-columns:1fr}.fd3.n2{grid-template-columns:1fr 1fr}.fd3 li{display:block}.fd3.n1 li{display:grid}.fr{width:132px;height:132px;margin-bottom:22px}.fr b{font-size:44px}.fr .ic{width:56px;height:56px}.fd3.n1 li{grid-template-columns:132px 1fr;gap:36px;align-items:center}.fg.n2,.fg.n3{grid-template-columns:1fr 1fr}.fg.n1 ul{grid-template-columns:1fr 1fr}.bn{grid-template-columns:1fr 1fr;gap:40px}.pz.n2,.ga{grid-template-columns:1fr 1fr}.ga li:first-child{grid-column:1/-1}.pz.n2 strong{font-size:clamp(56px,7.4vw,118px)}.sa{grid-template-columns:1fr 1fr}.sp h3{font-size:24px}}
@media(min-width:1000px){.of>.w>.big.hasph{--d:clamp(330px,31vw,440px);margin:54px 0 54px}.of .when{align-self:end}.of .bt{margin-top:34px}.ph{width:66%;left:17%}
.in{font-size:30px;margin-top:64px}.fd3{margin-top:54px;gap:56px}.fr{width:170px;height:170px}.fd3.n1 li{grid-template-columns:170px 1fr}.fd3.n1 .fr{margin-bottom:0}.fr b{font-size:58px}.fr .ic{width:74px;height:74px}.fd3 h3{font-size:32px}.fd3 p{font-size:20px}
.rt{margin:64px calc(-1*var(--q)) 0 0}.rt i{display:block}.rt>li{position:relative;display:grid;grid-template-columns:repeat(var(--p),1fr);gap:0 20px;padding:0 var(--q) 58px 48px}.sp{display:block;text-align:center;padding:0 4px}.sp::before{display:none}.sp>span{width:104px;height:104px;margin:0 auto 18px;box-shadow:0 0 0 10px var(--pale);z-index:1}.sp>span .ic{width:50px;height:50px}.sp h3{font-size:26px}.sp small{font-size:18px;margin-bottom:4px}.sp p{font-size:18px;margin-top:6px}
.rt .a{position:absolute;left:87px;right:87px;top:39px;height:var(--l);background:var(--ln)}.rt .b,.rt>li::after{content:"";position:absolute;width:88px;border:var(--l) solid var(--ln)}.rt .b{right:0;bottom:calc(100% - 39px - var(--l));height:3000px;border-left:0;border-top:0;border-radius:0 0 87px 0}.rt>li:nth-child(odd)::after{left:0;top:39px;height:calc(100% + var(--l));border-right:0;border-radius:87px 0 0 87px}.rt>li:nth-child(even)::after{right:0;top:39px;height:calc(100% + var(--l));border-left:0;border-radius:0 87px 87px 0}.rt>li:last-child::after{height:3000px;border-bottom:0;border-radius:0 87px 0 0}.rt>.nl{display:block;min-height:66px;padding:0}.ge .all{position:relative;z-index:1}
.fg{margin-top:54px;gap:56px}.fg.n3{grid-template-columns:repeat(3,1fr)}.fg h3{font-size:30px;margin-bottom:24px}.fg ul{gap:18px}.fg li{grid-template-columns:54px 1fr;font-size:20px}.fg li span{width:54px;height:54px}.fg .ic{width:28px;height:28px}
.bn{margin-top:54px}.bn.n3{grid-template-columns:repeat(3,1fr)}.bn.n4{grid-template-columns:1fr 1fr;gap:54px 72px}.bn h3{font-size:30px}.bn li{grid-template-columns:84px 1fr;gap:4px 24px}.bn .di{width:84px;height:84px}.bn .di .ic{width:42px;height:42px}
.tm{margin-top:34px;font-size:22px}.hw{position:relative}.hw::before{content:"";position:absolute;left:30px;right:calc(-1*var(--q) + 4px);top:17px;height:var(--l);background:var(--main)}.hw .no{box-shadow:0 0 0 8px #FFFFFF}.p .hw .no{box-shadow:0 0 0 8px var(--pale)}.hw h3{font-size:32px}.hw p{margin-top:10px}
.pz{margin-top:44px}.pz span{font-size:26px}.pz p{font-size:22px}.py{margin-top:64px}.pp span{width:72px;height:72px}.pp .ic{width:40px;height:40px}.ex1{padding:28px 32px;margin-top:48px;font-size:21px}.ex1 .ic{width:44px;height:44px}
.qq{margin-top:44px}.qq summary{font-size:28px;padding:22px 0}.qq details p{font-size:20px;padding-bottom:30px}.sa{margin-top:44px;gap:20px}.sa a{padding:26px 30px;font-size:24px}}
';}
