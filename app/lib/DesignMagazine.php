<?php
use Dompdf\Dompdf;use Dompdf\Options;
// Report design "Magazine": calm editorial pages with large type. web() = one responsive page, pdf() = A4 portrait for dompdf.
// Both are built from the same sections (self::story); only the column markup and the style sheet differ.
final class DesignMagazine{
  const PAPER='portrait';
  const W=642;const H=952; // PDF: text width and usable page height in px (A4 minus margins, with a little safety)
  private static $pdf=false;private static $c=[];
  const NUM=['No','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve'];

  // ---------- Text and colour helpers ----------
  private static function t($s){ // escaped text; the PDF fonts have no Indian scripts, so mixed texts keep their Latin part there
    $s=trim((string)$s);if(!self::$pdf)return e($s);
    if(!self::$c['own']&&preg_match('/[\x{0900}-\x{0DFF}]/u',$s)){$l=self::latin($s);if($l!=='')$s=$l;}
    return self::miss(Report::t($s));}
  // PDF: a character missing in the uploaded font (₹ ✓ ★ …) is drawn with Inter
  private static function miss($h){return self::$pdf&&self::$c['miss']?preg_replace('/['.preg_quote(implode('',self::$c['miss']),'/').']+/u','<em style="font-style:normal;font-family:Inter">$0</em>',$h):$h;}
  // Uploaded brand font: [height ratio as dompdf sees it, missing characters, has Devanagari]
  private static function font($n){
    $f=STORAGE.'/fonts/'.preg_replace('/[^a-z0-9_-]/i','',$n).'.ttf';if($n===''||!is_file($f))return [1.33,[],false];
    try{$t=\FontLib\Font::load($f);$t->parse();$m=$t->getUnicodeCharMap()?:[];$h=$t->getData('hhea');$u=$t->getData('head','unitsPerEm')?:1000;$q=($h['ascent']-$h['descent'])/$u*1.1;$t->close();
      return [$q>.8&&$q<2.5?$q:1.33,array_values(array_filter(['₹','€','£','✓','★','×','÷','→','–','“','”','’','‘'],fn($c)=>!isset($m[mb_ord($c)]))),isset($m[0x0915])];}
    catch(Throwable $e){return [1.33,[],false];}}
  private static function latin($s){$l=preg_replace('/[\x{0900}-\x{0DFF}\x{200C}\x{200D}]+/u',' ',$s);$l=trim(preg_replace('/\s{2,}/',' ',$l)," \t–—-|,·:()");return preg_match('/\p{Latin}{3,}/u',$l)?$l:'';}
  private static function name($s,$m){ // short business name for tables
    if(self::$pdf&&!self::$c['own']&&preg_match('/[\x{0900}-\x{0DFF}]/u',$s))$s=self::latin($s)?:'Nearby business';return self::t(self::cut($s,$m));}
  private static function rgb($h){return array_map('hexdec',str_split(ltrim($h,'#'),2));}
  private static function hex($h,$d){$h=ltrim(trim((string)$h),'#');if(strlen($h)===3)$h=preg_replace('/./','$0$0',$h);return preg_match('/^[0-9a-f]{6}$/i',$h)?'#'.$h:$d;}
  private static function mix($a,$b,$f){$x=self::rgb($a);$y=self::rgb($b);return sprintf('#%02x%02x%02x',...array_map(fn($i)=>(int)round($x[$i]*(1-$f)+$y[$i]*$f),[0,1,2]));} // f=0 → a, f=1 → b
  private static function lum($h){$f=fn($c)=>($c/=255)<=.03928?$c/12.92:(($c+.055)/1.055)**2.4;[$r,$g,$b]=self::rgb($h);return .2126*$f($r)+.7152*$f($g)+.0722*$f($b);}
  private static function con($a,$b){$x=self::lum($a);$y=self::lum($b);return (max($x,$y)+.05)/(min($x,$y)+.05);}
  private static function on($bg){foreach(['#FFFFFF','#14161A'] as $x)if(self::con($x,$bg)>=4.5)return $x;return '#000000';} // readable text on any colour (black is the last resort for mid-tones)
  private static function colours($v){
    $P=self::hex($v['brand']['primary']??'','#0B0B0B');$A=self::hex($v['brand']['accent']??'','#B8860B');
    $on=self::on($P);
    $ti=self::mix(self::mix($A,$P,.25),'#FFFFFF',.9);
    $ac=$A;if(self::con($A,'#FFFFFF')<1.25)$ac=$P;for($i=0;$i<40&&self::con($ac,$ti)<4.6;$i++)$ac=self::mix($ac,'#000000',.08); // accent as text, readable on white and on the tint
    $on2=$on;foreach([.3,.22,.14,.07] as $f)if(self::con($x=self::mix($on,$P,$f),$P)>=4.6){$on2=$x;break;}
    $own=fn($k)=>!in_array(setting($k),['','Inter','DejaVu Sans','Helvetica','Times-Roman','Courier'],true)?str_replace(["'",'"','<',';'],'',(string)setting($k)):'';
    $fh=$own('font_heading');$fb=$own('font_body');$i=self::$pdf?[self::font($fh),self::font($fb)]:[[1.33,[],true],[1.33,[],true]];
    self::$c=['P'=>$P,'A'=>$A,'on'=>$on,'on2'=>$on2,'line'=>self::mix($P,$on,.24),'ac'=>$ac,'bar'=>self::con($A,$ti)<2.5?$ac:$A, // bar = accent for lines and shapes
      'ca'=>self::con($A,$P)>=3?$A:$on,
      'ti'=>$ti,'ink'=>'#14161A','tx'=>'#3C424B','mu'=>'#5A606A','ln'=>'#D8DBE0','bad'=>'#B42318','mid'=>'#8A5108','ok'=>'#14704A',
      'fh'=>$fh,'fb'=>$fb,'own'=>$i[0][2]&&$i[1][2],'miss'=>array_values(array_unique(array_merge($i[0][1],$i[1][1]))),'hm'=>$fh!==''?16:-4,'rh'=>$i[0][0],'rb'=>$i[1][0]];} // own = the uploaded fonts can write Hindi
  private static function n($x){return nf((float)$x);}
  private static function word($n,$low=false){$w=self::NUM[(int)$n]??self::n($n);return $low?strtolower($w):$w;}
  private static function cut($s,$m){return mb_strlen($s)>$m?rtrim(mb_substr($s,0,$m-1)).'…':$s;}
  // Size step for a text by its length: [[max length,size],…]
  private static function fit($s,$steps){$n=mb_strlen((string)$s);foreach($steps as [$m,$z])if($n<=$m)return $z;return end($steps)[1];}

  // ---------- Building blocks (same call for both outputs) ----------
  private static function cols($cells,$w,$cls=''){ // $w = percent widths
    if(!self::$pdf){$g=implode(' ',array_map(fn($x)=>'minmax(0,'.$x.'fr)',$w));return '<div class="g '.$cls.'" style="--g:'.$g.'">'.implode('',array_map(fn($x)=>'<div>'.$x.'</div>',$cells)).'</div>';}
    $o='';$n=count($cells);foreach(array_values($cells) as $i=>$x)$o.='<td style="width:'.$w[$i].'%"'.($i===$n-1?' class="z"':'').'>'.$x.'</td>';return '<table class="g '.$cls.'"><tr>'.$o.'</tr></table>';}
  // Rows of equal columns; a short last row is filled with empty cells
  private static function grid($cells,$per,$cls=''){$o=[];foreach(array_chunk($cells,$per) as $r)$o[]=self::cols(array_pad($r,$per,''),array_fill(0,$per,round(100/$per,2)),$cls);return $o;}
  private static function head($kick,$h,$lead=''){return '<div class="hd"><div class="k">'.self::t($kick).'</div><h2>'.(self::$pdf?preg_replace('/ (\S{1,9})$/u','&nbsp;$1',self::t($h)):self::t($h)).'</h2>'.($lead!==''?'<p class="lead">'.self::t($lead).'</p>':'').'</div>';}
  private static function quote($s){$z=self::fit($s,[[130,'q1'],[240,'q2'],[9999,'q3']]);return '<div class="q '.$z.'"><i></i><p>'.self::t($s).'</p></div>';}
  private static function bar($f,$c,$cls=''){$f=max(.6,min(100,$f));return '<div class="br '.$cls.'"><div style="width:'.round($f,1).'%;background:'.$c.'"></div></div>';}
  private static function lab($l,$s){return trim((string)$s)===''?'':'<p class="lb"><b>'.$l.'</b>'.self::t($s).'</p>';}
  private static function img($uri,$w,$cls='',$alt=''){return '<img src="'.$uri.'"'.(self::$pdf?' width="'.$w.'"':'').($cls?' class="'.$cls.'"':'').' alt="'.e($alt).'">';}

  // Cover drawing: a quiet street map, other businesses as dots and "you" as the one pin in the accent colour
  private static function map($w=794,$h=560,$dots=true,$r1=64,$r2=104){
    $c=self::$c;$l=self::mix($c['P'],$c['on'],.13);$l2=self::mix($c['P'],$c['on'],.22);$d=self::mix($c['P'],$c['on'],.42);$a=$c['ca'];
    $s='';foreach(['M-10 96L300 60L804 128','M-10 214L330 190L804 262','M-10 352L804 388','M-10 470L420 452L804 500','M84 -10L140 900','M214 -10L249 900','M344 -10L330 200L366 570L380 900','M604 -10L582 900','M708 -10L733 900','M-10 612L380 590L804 634','M-10 742L804 716','M380 666L582 680','M236 280L596 318','M460 40L452 246','M344 120L596 156','M120 420L366 428','M590 210L804 190','M236 130L344 124','M460 394L472 606'] as $p)$s.="<path d='$p' stroke='$l' stroke-width='1.6' fill='none'/>";
    foreach(['M-10 560L268 300L470 180L804 -20','M500 -10L520 220L486 570L440 900'] as $p)$s.="<path d='$p' stroke='$l2' stroke-width='6' fill='none'/>";
    if($dots)foreach([[150,140],[276,246],[392,92],[636,84],[668,232],[742,322],[412,352],[560,430],[176,388]] as [$x,$y])$s.="<circle cx='$x' cy='$y' r='5.5' fill='$d'/>";
    $s.="<circle cx='520' cy='222' r='$r1' fill='none' stroke='$a' stroke-width='1.2'/><circle cx='520' cy='222' r='$r2' fill='none' stroke='$a' stroke-width='.6'/><path d='M520 224C502 198 492 184 492 168A28 28 0 0 1 548 168C548 184 538 198 520 224Z' fill='$a'/><circle cx='520' cy='168' r='10.5' fill='".$c['P']."'/>";
    return Illus::uri("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 794 $h' width='$w' height='$h'>$s</svg>");}
  // Dots: every dot is one possible new customer a year, the first ones pay for the work
  private static function dots($need,$all){
    $c=self::$c;$per=min(self::$pdf?20:14,max(10,$all));$r=11;$st=32;$o='';$y=0;
    for($i=0;$i<$all;$i++){$x=($i%$per)*$st+$r+1;$y=intdiv($i,$per)*$st+$r+1;$o.=$i<$need?"<circle cx='$x' cy='$y' r='$r' fill='{$c['bar']}'/>":"<circle cx='$x' cy='$y' r='".($r-.8)."' fill='none' stroke='#747A84' stroke-width='1.5'/>";}
    $w=$per*$st;$h=$y+$r+2;return ["<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 $w $h' width='$w' height='$h'>$o</svg>",$w];}

  // ---------- The story: [key => [contents title, [block,…]]] – a block is never split over two pages ----------
  private static function story($v){
    $c=self::$c;$S=[];$web=$v['has_web'];$R=is_array($v['roi'])&&($v['roi']['cost']??0)>0&&($v['roi']['customers_year']??0)>0?$v['roi']:null;$F=$v['findings'];$m=fn($x)=>self::t($v['cur']).self::n($x);$zs=fn($x,$a,$b)=>($l=mb_strlen($x))>$b?' s2':($l>$a?' s1':''); // smaller steps for long numbers
    $own=$v['category']!==''?mb_strtolower($v['category']):'business';
    $sc=fn($s)=>$s>=75?['Good',$c['ok']]:($s>=50?['Needs work',$c['mid']]:['Weak',$c['bad']]);
    $imp=fn($f)=>match(strtolower($f['impact']??'')){'high'=>'<b style="color:'.$c['bad'].'">High impact</b>','medium'=>'<b style="color:'.$c['mid'].'">Medium impact</b>','low'=>'<b>Low impact</b>',default=>''};

    // 1 The short version
    $n=count($F);$B=[];
    $h=$n?self::word($n).($n===1?' problem stands':' problems stand').' between you and more customers':'Where your business stands today';
    $sum=$v['summary'];$B[]=self::head('The short version',$h,$sum[0]??'').(isset($sum[1])?'<p class="bd">'.implode('</p><p class="bd">',array_map([self::class,'t'],array_slice($sum,1))).'</p>':'');
    $big=[];$cell=fn($num,$suf,$lab,$x)=>'<div class="nm">'.$num.'<small>'.$suf.'</small></div>'.$x.'<p class="nl">'.$lab.'</p>';
    if($v['map_score']!==null){[$w,$k]=$sc($v['map_score']);$big[]=$cell($v['map_score'],'/100',"Google Maps profile<br><b style=\"color:$k\">$w</b>",self::bar($v['map_score'],$k));}
    if($v['web_score']!==null){[$w,$k]=$sc($v['web_score']);$big[]=$cell($v['web_score'],'/100',"Website<br><b style=\"color:$k\">$w</b>",self::bar($v['web_score'],$k));}
    elseif(!$web)$big[]=$cell('0','',"Website<br><b style=\"color:{$c['bad']}\">You have none yet</b>",self::bar(0,$c['bad']));
    if($v['rating'])$big[]=$cell(nf($v['rating'],1),'/5','Google rating<br>from '.self::n($v['reviews']).($v['reviews']===1?' review':' reviews'),self::bar($v['rating']*20,$c['ink']));
    if($v['position']&&count($big)<4)$big[]=$cell('#'.$v['position'],'','Position on Google Maps'.($v['keyword']!==''?'<br>for “'.self::t(self::cut($v['keyword'],28)).'”':''),'<div class="br"></div>');
    if($big)$B[]='<div class="nums">'.self::cols($big,array_fill(0,count($big),round(100/count($big),2)),'n'.count($big)).'</div>';
    if($F){$r='';foreach(array_slice($F,0,3) as $i=>$f)$r.=self::cols(['<div class="no">'.($i+1).'</div>','<h3 class="h4">'.self::t($f['title']).'</h3><p>'.self::t(($f['why']??'')?:($f['found']??'')).'</p>'],[11,89],'li rail');
      $B[]='<h3 class="sh">'.($n>=3?'What costs you the most':'What costs you customers').'</h3>'.$r;}
    if($v['strengths']){$r='';foreach($v['strengths'] as $s)$r.='<p class="ck">'.(self::$pdf?'<span>'.self::miss('✓').'</span>':'').self::t($s).'</p>';$B[]=self::cols(['<h3 class="sh">What already works</h3>',$r],[34,66],'top');}
    if(count($B)>1||$sum)$S['short']=['The short version',$B];

    // 2 Findings: the costly ones in full, the others shorter
    if($F){$B=[];$hi=max(3,$v['counts']['high']??0);$ck=$v['counts']['checks']??0;
      foreach($F as $i=>$f){$rail='<p class="rl">'.self::t($f['area']??'').'<br>'.$imp($f).'</p>';
        $B[]=self::cols([$rail,$i<$hi
          ?'<h3 class="t1">'.self::t($f['title']).'</h3><p class="fd">'.self::t($f['found']??'').'</p>'.(($f['why']??'').($f['fix']??'')!==''?self::cols([self::lab('What it costs you',$f['why']??''),self::lab('The fix',$f['fix']??'')],[50,50],'in'):'')
          :'<h3 class="t2">'.self::t($f['title']).'</h3><p>'.self::t(trim(($f['found']??'').' '.($f['why']??''))).'</p>'.(($f['fix']??'')!==''?'<p class="fx"><b>The fix:</b> '.self::t($f['fix']).'</p>':'')],[24,76],'li rail');}
      $B[0]=self::head('What is holding you back',$web?'The problems, and what each one costs you':'What customers cannot find today',$ck?'We checked '.self::n($ck).' points the way a customer and Google would. These matter most, with the costliest first.':'These matter most, with the costliest first.').$B[0];
      $S['find']=['What is holding you back',$B];}

    // 3 Google Maps opportunities: first idea large, the others in two columns
    if($O=$v['maps_opportunities']){
      $one=fn($o,$big=false)=>'<h3 class="'.($big?'ot':'h4 ot').'">'.self::t($o['title']).'</h3><p>'.self::t($o['why']??'').'</p>'.(($o['do']??'')!==''?'<p class="do"><b>Do this:</b> '.self::t($o['do']).'</p>':'').(($o['effect']??'')!==''?'<p class="do"><b>Result:</b> '.self::t($o['effect']).'</p>':'');
      $B=self::grid(array_map(fn($o)=>$one($o),count($O)%2?array_slice($O,1):$O),2,'li two');
      $h=self::head('Google Maps opportunities','Your Google profile can bring in more calls','For many people your Google profile is the first thing they see of your business. Here is what would make them choose you.');
      if(count($O)%2)array_unshift($B,$h.self::cols([$one($O[0],true)],[100],'li big1'));else $B[0]=$h.$B[0];
      $S['maps']=['Google Maps opportunities',$B];}

    // 4 Website opportunities / website plan
    if($O=$v['website_opportunities']){$B=[];
      foreach($O as $o)$B[]=self::cols(['<h3 class="h4 ot">'.self::t($o['title']).'</h3>'.(($o['effect']??'')!==''?'<p class="ef">'.self::t($o['effect']).'</p>':''),'<p>'.self::t($o['why']??'').'</p>'.(($o['do']??'')!==''?'<p class="do"><b>'.($web?'Do this':'What we would build').':</b> '.self::t($o['do']).'</p>':'')],[38,62],'li');
      $B[0]=self::head($web?'Website opportunities':'Website plan',$web?'Turn more visitors into enquiries':'What a website would bring you',$web?'Your website already exists. These additions would give more visitors a reason to contact you.':'Today people who want to know more have nowhere to go. A website answers their questions day and night, and sends them to your phone or WhatsApp.').$B[0];
      $S['web']=[$web?'Website opportunities':'Website plan',$B];}

    // 5 Competitors
    $C=$v['compare'];if(count($C)>1||$v['competitors_insight']!==''){$B=[];$h='How you compare with others nearby';$ot=array_filter($C,fn($x)=>!$x['you']);
      if($ot){$me=(int)$C[0]['reviews'];$mo=count(array_filter($ot,fn($x)=>$x['reviews']>$me));$al=count($ot);
        $h=$mo===0?'You have the most reviews. Now make more of them':($mo===$al?($al===1?'Your closest competitor shows more reviews':'All '.self::word($al,true).' competitors show more reviews than you'):self::word($mo).' of '.self::word($al,true).' competitors '.($mo===1?'shows':'show').' more reviews than you');
        $mx=max(1,...array_map(fn($x)=>$x['reviews'],$C));$r='';
        foreach($C as $x){$y=$x['you'];$r.='<tr'.($y?' class="me"':'').'><td class="nme">'.self::name($x['name'],self::$pdf?44:60).($y?' <span>(you)</span>':'').'</td><td class="r">'.($x['rating']?nf($x['rating'],1):'–').'</td><td class="r">'.self::n($x['reviews']).'</td><td class="rv">'.self::bar(100*$x['reviews']/$mx,$y?$c['bar']:'#B4B9C1','sl').'</td><td class="r">'.($x['position']?'#'.$x['position']:'–').'</td><td class="r">'.($x['website']?'Yes':'<b style="color:'.$c['bad'].'">No</b>').'</td></tr>';}
        $B[]='<table class="tb cmp"><tr><th>Business</th><th class="r">Rating</th><th class="r">Reviews</th><th class="rv"></th><th class="r">On Maps</th><th class="r">Website</th></tr>'.$r.'</table>';}
      if($v['competitors_insight']!=='')$B[]=self::quote($v['competitors_insight']);
      $B[0]=self::head('You and your competitors',$h,$ot&&$v['keyword']!==''?'These businesses appear next to yours when someone looks for “'.self::cut($v['keyword'],50).'” on Google Maps.':'').$B[0];
      $S['comp']=['You and your competitors',$B];}

    // 6 Market and demand
    $M=$v['market'];$J=$v['journey'];$se=$M['searches']?:$J['searches'];$B=[];
    if($M['insight']!=='')$B[]=self::quote($M['insight']);
    $st=array_filter([['People who search',$J['searches']],['Look at your profile',$J['views']],['Call, message or ask for directions',$J['actions']],['Become customers',$J['customers']]],fn($x)=>$x[1]>0);
    if(count($st)>2){$mx=max(array_column($st,1));$r='';foreach($st as $k=>[$l,$x])$r.='<tr><td class="jl">'.$l.'</td><td class="jb">'.self::bar(100*$x/$mx,$k===array_key_last($st)?$c['bar']:'#9AA0A9','th').'</td><td class="jn">'.self::n($x).'</td></tr>';
      $B[]='<h3 class="sh">From search to customer, in one month</h3><table class="jr">'.$r.'</table><p class="nt">'.(stripos($J['note'],'estimate')===false?'Estimate. ':'').self::t($J['note']).'</p>';}
    if($M['stats']){$g=self::grid(array_map(fn($x)=>'<div class="st">'.self::t($x['value']).'</div><p>'.self::t($x['label']??'').'</p>'.(($x['source']??'')!==''?'<p class="sr">Source: '.self::t($x['source']).'</p>':''),$M['stats']),2,'li two');$g[0]='<h3 class="sh">What research says</h3>'.$g[0];array_push($B,...$g);}
    if($v['trends']){$T=$v['trends'];$k=count($T);$B[]='<h3 class="sh">What is changing</h3>'.self::cols(array_map(fn($x)=>'<h3 class="h4">'.self::t($x['title']).'</h3><p>'.self::t($x['detail']??'').'</p>',$T),array_fill(0,$k,round(100/$k,2)),'li two');}
    if($B){$B[0]=self::head('Market and demand',$se&&$M['term']!==''?'About '.self::n($se).' searches a month for “'.self::cut($M['term'],60).'”':'How customers choose a '.$own.($v['city']!==''?' in '.$v['city']:'')).$B[0];$S['market']=['Market and demand',$B];}

    // 7 Market gap and search phrases
    $G=$v['market_gap'];$B=[];
    foreach($G['items'] as $g)$B[]=self::cols(['<h3 class="t2">'.self::t($g['gap']).'</h3>',(($g['evidence']??'')!==''?'<p>'.self::t($g['evidence']).'</p>':'').(($g['win']??'')!==''?'<p class="do"><b>How you win it:</b> '.self::t($g['win']).'</p>':'')],[38,62],'li');
    if($v['keywords']){$r='';foreach($v['keywords'] as $k)if(!self::$pdf||self::$c['own']||!preg_match('/[\x{0900}-\x{0DFF}]/u',$k['phrase']))$r.='<tr><td class="ph">'.self::t($k['phrase']).'</td><td>'.self::t($k['intent']??'').'</td><td>'.self::t($k['target']??'').'</td></tr>';
      if($r!=='')$B[]='<h3 class="sh">What people type into Google</h3><table class="tb kw"><tr><th>Search phrase</th><th>The person is</th><th>Where you should appear</th></tr>'.$r.'</table>';}
    if($B||$G['summary']!==''){$h=$G['items']||$G['summary']!==''?self::head('The market gap','What nobody nearby offers clearly',$G['summary']):self::head('Search phrases','Be there when people search');
      if($B)$B[0]=$h.$B[0];else $B=[$h];$S['gap']=[$G['items']||$G['summary']!==''?'The market gap':'Search phrases',$B];}

    // 8 Marketing ideas
    if($I=$v['marketing_ideas']){$B=[];foreach($I as $i)$B[]=self::cols(['<p class="wh">'.self::t(($i['when']??'')?:'Any time').'</p>','<h3 class="t2">'.self::t($i['title']).'</h3><p>'.self::t($i['what']??'').'</p>'.(($i['channel']??'')!==''?'<p class="sr">Where: '.self::t($i['channel']).'</p>':'')],[34,66],'li rail');
      $B[0]=self::head('Marketing ideas',self::word(count($I)).(count($I)===1?' idea':' ideas').' made for your business','Each one has a best time. Start with the one that comes next.').$B[0];$S['ideas']=['Marketing ideas',$B];}

    // 9 What is possible
    $O=$v['potential'];$B=[];if($R&&($R['customer_value']??0)>0){$O['customer_value']=$R['customer_value'];if(($R['close_rate']??0)>0)$O['rate']=$R['close_rate']/100;$O['revenue_year']=round($O['missed']*12*$O['rate']*$O['customer_value']);} // same figures as the cost page
    if($O['missed']>0){$mx=max(1,$O['possible']);$hz=$zs(self::n($mx),2,3);
      $B[]=self::head('What is possible',self::n($O['missed']).' more enquir'.($O['missed']==1?'y':'ies').' a month '.($O['missed']==1?'is':'are').' within reach','An estimate of what your business could receive once the problems in this report are fixed.')
        .self::cols(['<div class="hg mu'.$hz.'">'.self::n($O['now']).'</div><p class="nl">enquiries a month today</p>'.self::bar(100*$O['now']/$mx,'#9AA0A9','th'),'<div class="hg'.$hz.'">'.self::n($O['possible']).'</div><p class="nl">enquiries a month possible</p>'.self::bar(100,$c['bar'],'th')],[50,50],'two')
        .($O['revenue_year']>0?'<p class="lead sm">If '.self::n($O['rate']*100).' of 100 enquiries become customers and a customer is worth '.$m($O['customer_value']).', that is about <b>'.$m($O['revenue_year']).' more sales a year</b>.</p>':'').'<p class="nt">Estimate, not a promise. '.self::t($O['assumptions']).'</p>';}
    if($v['outcomes']){$r='';foreach($v['outcomes'] as $o)$r.='<tr><td class="ph">'.self::t($o['metric']).'</td><td>'.self::t($o['today']??'').'</td><td class="tg">'.self::t($o['target']??'').'</td><td>'.self::t($o['timeframe']??'').'</td></tr>';
      $B[]=($B?'<h3 class="sh">What you would notice</h3>':self::head('What is possible','What you would notice')).'<table class="tb ou"><tr><th>What we measure</th><th>Today</th><th>Target</th><th>Within</th></tr>'.$r.'</table>';}
    if($B)$S['possible']=['What is possible',$B];

    // 10 Does it pay for itself?
    if($R){$B=[];$cy=(int)ceil($R['customers_year']);$cv=(float)($R['customer_value']??0);$mo=$cv>0?max(1,(int)ceil(round($R['cost']/$cv/12,6))):0;
      $B[]=self::head('Does it pay for itself?',$cy===1?'One new customer a year pays for it':($cy<=12||!$mo?self::word($cy).' new customers a year pay for it':self::word($mo).' new customers a month pay for it'),(string)($R['plain']??''))
        .'<div class="eq'.$zs(self::n(max($R['cost'],$cv)),7,9).'">'.self::cols(array_merge(['<div class="en">'.$m($R['cost']).'</div><p class="nl">cost of our work <br>in the first year</p>'],$cv>0?['<div class="en"><u>'.self::miss('÷').'</u>'.$m($cv).'</div><p class="nl">what one customer <br>is worth to you</p>']:[],['<div class="en hi"><u>=</u>'.self::n($cy).'</div><p class="nl">new customer'.($cy===1?'':'s').' needed <br>in the whole year</p>']),$cv>0?[36,36,28]:[60,40],'e3').'</div>';
      $all=(int)floor(round(isset($R['expected_month'])?$R['expected_month']*12:$O['missed']*12*$O['rate'],6));
      if($all>$cy&&$cy<=60){$sh=min(60,$all);[$svg,$w]=self::dots($cy,$sh);
        $B[]='<h3 class="sh">You need '.self::n($cy).'. About '.self::n($all).' are possible.</h3>'.self::img(Illus::uri($svg),min(self::W,$w),'dt',$cy.' of '.$sh.' circles filled').'<p class="nt">Each circle is one possible new customer a year (estimate)'.($all>$sh?'; the first '.$sh.' of '.self::n($all).' are shown':'').'. The filled '.($cy===1?'one pays':'ones pay').' for our work. The others are extra sales for you.</p>';}
      elseif($all>0&&$all<$cy)$B[]='<p class="lead sm">To be open with you: our careful estimate for your business is about '.self::n($all).' new customer'.($all===1?'':'s').' a year. At that pace the work needs longer than one year to pay for itself.</p>';
      if(!empty($R['scenarios'])){$r='';foreach($R['scenarios'] as $x){$net=(float)($x['net']??0);$r.='<tr><td class="ph">'.self::n($x['extra']??0).' a month</td><td class="r">'.$m($x['revenue']??0).'</td><td class="r tg"'.($net<0?' style="color:'.$c['bad'].'"':'').'>'.($net<0?'–':'').$m(abs($net)).'</td><td class="r">'.rtrim(rtrim(nf((float)($x['times']??0),1),'0'),'.').self::miss('×').'</td></tr>';}
        $B[]='<h3 class="sh">What different results would mean</h3><table class="tb sc"><tr><th>New customers</th><th class="r">Extra sales in a year</th><th class="r">Left after our cost</th><th class="r">Sales compared<br>with cost</th></tr>'.$r.'</table>';}
      if(count($R['options']??[])>1){$r='';foreach($R['options'] as $x)$r.='<tr><td class="ph">'.self::t($x['label']??'').'</td><td class="r">'.$m($x['cost']??0).'</td><td class="r">'.self::n(ceil((float)($x['customers_year']??0))).'</td></tr>';
        $B[]='<h3 class="sh">Your options</h3><table class="tb op"><tr><th>Option</th><th class="r">First-year cost</th><th class="r">Customers needed a year</th></tr>'.$r.'</table>';}
      $as=(string)($R['assumptions']??'');$B[count($B)-1].='<p class="nt">'.(stripos($as,'estimate')===false?'<b>These are estimates, not a promise.</b> ':'').self::t($as).'</p>';
      $S['roi']=['Does it pay for itself?',$B];}

    // 11 Plan
    if($L=$v['plan']){$B=[];foreach($L as $x){$a='';foreach(array_filter((array)($x['actions']??[]),'is_scalar') as $y)$a.='<p class="ac">'.self::t($y).'</p>';
        $B[]=self::cols(['<p class="wh">'.self::t($x['phase']??'').'</p>','<h3 class="t2">'.self::t($x['title']).'</h3>'.$a.(($x['result']??'')!==''?'<p class="do"><b>Result:</b> '.self::t($x['result']).'</p>':'')],[30,70],'li rail');}
      $B[0]=self::head('The 90-day plan','What happens, and when').$B[0];$S['plan']=['The 90-day plan',$B];}

    // 12 Quick wins
    if($Q=$v['quick_wins']){$B=self::grid(array_map(fn($q,$i)=>self::cols(['<div class="no s">'.($i+1).'</div>','<h3 class="h4">'.self::t($q['title']).'</h3><p>'.self::t($q['how']??'').'</p>'],[14,86],'num'),$Q,array_keys($Q)),2,'li two');
      $B[0]=self::head('Quick wins','Free things you can do yourself this week').$B[0];$S['wins']=['Quick wins',$B];}

    // 13 How we can help
    if($W=$v['how_we_help']){$B=[];foreach($W as $w)$B[]=self::cols(['<h3 class="t2">'.self::t($w['service']).'</h3>','<p>'.self::t($w['what']??'').'</p>'.(($w['result']??'')!==''?'<p class="do"><b>Result:</b> '.self::t($w['result']).'</p>':'')],[42,58],'li');
      $B[0]=self::head('How we can help','If you would rather have it done for you').$B[0];
      if(!empty($v['proposal']['name'])){$p=$v['proposal'];$hl=str_replace('{{business_name}}',$v['name'],(string)($p['headline']??''));if(strpos($hl,'{{')!==false)$hl='';$B[]='<div class="pr"><p class="sr">Our suggestion for you</p><h3 class="t1">'.self::t($p['name']).'</h3>'.($hl!==''?'<p>'.self::t($hl).'</p>':'').'</div>';}
      $S['help']=['How we can help',$B];}

    // 14 Technical check: compact, problems first
    if($v['tech']){$B=[];$ic=fn($s)=>self::img(Charts::icon($s,self::$pdf?11:16),11,'',['fail'=>'To fix: ','warn'=>'To improve: ','pass'=>'Fine: '][$s]??'');
      $N=$v['counts'];
      foreach($v['tech'] as $g=>$T){$k=['fail'=>0,'warn'=>0,'pass'=>0];foreach($T as $x)$k[$x['status']]=($k[$x['status']]??0)+1;
        $per=(int)ceil(count($T)/3);$cc=array_map(fn($p)=>implode('',array_map(fn($x)=>'<p class="tk">'.$ic($x['status']).self::t($x['label']).'</p>',$p)),array_chunk($T,max(1,$per)));
        $B[]='<div class="tg0"><h3 class="h4">'.self::t($g).'</h3><p class="sr key">'.implode('',array_map(fn($s,$w)=>'<span>'.self::img(Charts::icon($s,self::$pdf?11:16),11).'&nbsp;'.$k[$s].' '.$w.'</span> ',['fail','warn','pass'],['to fix','to improve','fine'])).'</p></div>'.self::cols(array_pad($cc,3,''),[33.3,33.3,33.4],'tech');}
      $B[0]=self::head('Technical check','The technical side at a glance',$N['checks']?self::n($N['checks']).' points checked: '.$N['fail'].' to fix, '.$N['warn'].' to improve and '.$N['pass'].' already fine.':'').$B[0];
      $ct=array_filter([$v['agency']['phone'],$v['agency']['email']]);$B[]='<div class="mr"><p>'.self::t($v['more']).'</p>'.($ct?'<p class="sr">'.implode(' &nbsp;·&nbsp; ',array_map(fn($x)=>'<a href="'.e(strpos($x,'@')?'mailto:'.$x:'tel:'.preg_replace('/[^\d+]/','',$x)).'">'.self::t($x).'</a>',$ct)).'</p>':'').'</div>';
      $S['tech']=['Technical check',$B];}

    // 15 Sources
    if($v['sources']){$cells=[];foreach($v['sources'] as $i=>$s){$pb=implode(', ',array_filter([$s['publisher']??'',$s['year']??'']));$cells[]='<p class="so"><a href="'.e(safe_url($s['url'])).'" target="_blank" rel="noopener">'.self::t(($s['title']??'')?:$s['url']).'</a>'.($pb!==''?'<br>'.self::t($pb):'').'</p>';}
      $g=self::grid($cells,2,'so2');$S['src']=['Sources',['<div class="hd sm"><div class="k">Sources</div></div>'.implode('',$g)]];}
    return $S;}

  // Cover lines: the three most telling facts of this report
  private static function lines($v){
    $o=[];$n=count($v['findings']);if($n)$o[]=[$n,$n===1?'problem that costs you customers':'problems that cost you customers','find'];
    if($v['potential']['missed']>0)$o[]=['+'.self::n($v['potential']['missed']),'enquiries a month within reach (estimate)','possible'];
    if($k=count($v['market_gap']['items']))$o[]=[$k,$k===1?'gap in the market nobody fills':'gaps in the market nobody fills','gap'];
    $r=$v['roi'];if(count($o)<3&&is_array($r)&&($r['customers_year']??0)>0&&($r['cost']??0)>0)$o[]=[self::n(ceil($r['customers_year'])),'new customers a year would pay for the work','roi'];
    if(count($o)<3&&($q=count($v['quick_wins'])))$o[]=[$q,'things you can do yourself this week','wins'];
    return array_slice($o,0,3);}
  private static function title($v){ // business name; a name only in an Indian script becomes "Dentist in Pune" in the PDF
    $n=$v['name'];if(self::$pdf&&!self::$c['own']&&preg_match('/[\x{0900}-\x{0DFF}]/u',$n))$n=self::latin($n)?:(($v['category']?:'Your business').($v['city']!==''?' in '.$v['city']:''));return $n;}
  private static function contact($v){$a=$v['agency'];$o=[];
    if($a['phone'])$o[]=['Call or WhatsApp',$a['phone'],'tel:'.preg_replace('/[^\d+]/','',$a['phone'])];if($a['email'])$o[]=['Email',$a['email'],'mailto:'.$a['email']];if($a['website'])$o[]=['Website',$a['website'],safe_url('https://'.$a['website'])];if(!empty($a['linkedin']))$o[]=['LinkedIn',linkedin_short(),$a['linkedin']];return $o;}
  private static function ending($v){return $v['closing']!==''?$v['closing']:'Thank you for reading. If you have a question about anything in this report, we are happy to answer it.';}

  // ---------- Online version ----------
  static function web(array $v):string{
    self::$pdf=false;self::colours($v);$c=self::$c;$nm=self::title($v);$a=$v['agency'];$S=self::story($v);
    $z=self::fit($nm,[[12,'n-xl'],[24,'n-l'],[44,'n-m'],[9999,'n-s']]);$logo=str_replace('alt=""','alt="'.e($a['name']).'"',Report::logoImg($c['P']));
    $o='<header class="cover"><div class="w ct"><b>Growth audit</b><span>'.e($v['month']).'</span></div><img class="map" src="'.self::map(794,560,true,44,68).'" alt=""><div class="w cm"><h1 class="'.$z.'">'.self::t($nm).'</h1>'.($v['headline']!==''?'<p class="dk">'.self::t($v['headline']).'</p>':'');
    if($L=self::lines($v)){$o.='<div class="cl">';foreach($L as [$n,$t,$k])$o.='<a href="#'.(isset($S[$k])?$k:'short').'"><b>'.$n.'</b><span>'.$t.'</span></a>';$o.='</div>';}
    $o.='<p class="by">Prepared by '.self::t($a['name']?:'us').($v['city']!==''?' for a local business in '.self::t($v['city']):'').', '.e($v['date']).'</p></div></header>';
    $o.='<nav class="toc"><div class="w"><span>In this report</span><ul>';foreach($S as $k=>[$t])$o.='<li><a href="#'.$k.'">'.self::t($t).'</a></li>';$o.='</ul></div></nav><main>';
    foreach($S as $k=>[$t,$B]){$o.='<section id="'.$k.'"><div class="w">';foreach($B as $b)$o.='<div class="b">'.$b.'</div>';$o.='</div></section>';}
    $o.='</main><footer class="end"><div class="w"><h2>Let'.self::miss('’').'s talk about '.self::t(mb_strlen($nm)>40?'your business':$nm).'</h2><p class="dk">'.self::t(self::ending($v)).'</p>'.($v['book']!==''?'<a class="bt" href="'.e(safe_url($v['book'])).'">'.self::t($v['cta']).'</a>':'').'<div class="cl">';
    foreach(self::contact($v) as [$l,$x,$u])$o.='<a href="'.e($u).'"><small>'.$l.'</small><span>'.self::t($x).'</span></a>';
    $o.='</div><div class="by">'.($logo?$logo.' ':'').'<span>'.($logo?'':self::t($a['name']).($a['about']?'. ':'')).self::t($a['about']).'</span></div></div></footer>';
    $fh=$c['fh']?"'{$c['fh']}',":'';$fb=$c['fb']?"'{$c['fb']}',":'';
    $css=<<<CSS
*{box-sizing:border-box}html{scroll-padding-top:84px;-webkit-text-size-adjust:100%}@media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
body{margin:0;background:#fff;color:{$c['tx']};font:400 18px/1.6 {$fb}Inter,'Noto Sans Devanagari',system-ui,sans-serif;-webkit-font-smoothing:antialiased;overflow-wrap:break-word}
h1,h2,h3,p{margin:0}h1,h2,h3,h4,.nm,.st,.hg,.en,.no,.wh,.q p,.cl b,.jn{font-family:{$fh}'Inter Tight',Inter,'Noto Sans Devanagari',system-ui,sans-serif;color:{$c['ink']};font-weight:700;text-wrap:balance}
a{color:inherit}img{max-width:100%}.w{max-width:1080px;margin:0 auto;padding:0 clamp(22px,5vw,48px)}main b{font-weight:600;color:{$c['ink']}}
.cover,.end{background:{$c['P']};color:{$c['on']};position:relative;overflow:hidden}.cover b,.cover h1,.end h2,.end b{color:{$c['on']}}
.cover{min-height:calc(100vh - 64px);min-height:calc(100svh - 64px);display:flex;flex-direction:column}.cover .w{width:100%}.map{display:block;flex:1 1 auto;width:100%;height:clamp(190px,30vh,460px);object-fit:cover;object-position:66% 30%;border:solid {$c['line']};border-width:1px 0}
.ct{display:flex;justify-content:space-between;align-items:center;gap:20px;font-size:16px;line-height:1.4;padding-top:20px!important;padding-bottom:20px!important}.ct span{color:{$c['on2']}}
.cover .cm{padding-top:clamp(28px,5vh,56px);padding-bottom:30px}.cover h1{letter-spacing:-.03em;line-height:1;max-width:14ch}.n-xl{font-size:clamp(64px,min(13vw,19vh),150px)}.n-l{font-size:clamp(50px,min(9.5vw,15vh),112px)}.n-m{font-size:clamp(40px,6.6vw,78px)}.cover h1.n-m{max-width:18ch}.n-s{font-size:clamp(32px,5vw,58px)}.cover h1.n-s{max-width:24ch;line-height:1.1}
.dk{font-size:clamp(20px,2.4vw,27px);line-height:1.4;max-width:34em;margin-top:22px;text-wrap:pretty}
.cl{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:32px;margin-top:clamp(26px,4.4vh,56px);border-top:1px solid {$c['line']};padding-top:20px}.cl a{text-decoration:none;display:block}.cl b{display:block;font-size:44px;line-height:1.1;color:{$c['ca']};letter-spacing:-.02em}.cl span{display:block;font-size:16px;line-height:1.4;max-width:15em}.cover .cl span{text-decoration:underline;text-decoration-color:{$c['line']};text-underline-offset:4px}.cl a:hover span{text-decoration-color:currentColor}
.by{color:{$c['on2']};font-size:15px;margin-top:32px}
.toc{border-bottom:1px solid {$c['ln']};padding:30px 0;font-size:16px}.toc .w{display:grid;grid-template-columns:24% 1fr;gap:20px}.toc span{color:{$c['mu']}}.toc ul{list-style:none;margin:0;padding:0;columns:3;column-gap:32px}.toc li{break-inside:avoid}.toc a{text-decoration:underline;text-decoration-color:#A4AAB3;text-underline-offset:4px;color:{$c['ink']};display:block;padding:4px 0}.toc a:hover{color:{$c['ac']};text-decoration-color:currentColor}
section{padding:clamp(64px,9vw,124px) 0 0}main>section:last-child{padding-bottom:clamp(64px,9vw,124px)}
#roi{background:{$c['ti']};margin-top:clamp(64px,9vw,124px);padding-bottom:clamp(56px,8vw,110px)}#roi .br,#roi .tb td{border-color:rgba(20,22,26,.16)}#roi .eq{border-color:rgba(20,22,26,.25)}
.hd{border-top:2px solid {$c['ink']};padding-top:14px;margin-bottom:clamp(30px,4vw,52px)}.k{font-weight:600;color:{$c['ac']};font-size:16px}.hd h2{font-size:clamp(34px,5.4vw,66px);line-height:1.07;letter-spacing:-.013em;max-width:15em;margin-top:clamp(22px,3.4vw,44px)}.lead{font-size:clamp(20px,2vw,24px);line-height:1.5;margin-top:22px;max-width:36em;color:{$c['tx']}}.lead.sm{margin-top:34px}.hd.sm{margin-bottom:10px}
.bd{max-width:42em;margin:-14px 0 20px}.hd+.bd{margin-top:calc(20px - clamp(30px,4vw,52px))}
.g{display:grid;grid-template-columns:var(--g);gap:14px 44px}.li{border-top:1px solid {$c['ln']};padding:26px 0 30px}.li p{max-width:40em}.b+.b{margin-top:0}
.sh{font-size:clamp(23px,2.3vw,29px);line-height:1.25;letter-spacing:-.004em;margin:56px 0 20px}.top .sh{margin-top:0}.top{border-top:1px solid {$c['ln']};padding-top:28px;margin-top:28px}
.nums{margin:26px 0 0}.nm{font-size:clamp(50px,6vw,82px);line-height:1;letter-spacing:-.012em}.nm small{font-size:.32em;color:{$c['mu']};font-weight:600;letter-spacing:0;margin-left:3px}.nl{line-height:1.45;font-size:16px}
.br{height:3px;background:{$c['ln']};margin:16px 0 12px}.br div{height:100%}.br.th{height:14px;background:none}.br.sl{height:10px;background:none;margin:0;flex:1}
.no{font-size:52px;line-height:1;color:{$c['ac']};letter-spacing:-.03em}.no.s{font-size:34px}.h4{font-size:20px;line-height:1.35;margin-bottom:6px}.ot{letter-spacing:0}
.ck{padding:0 0 12px 30px;position:relative;color:{$c['ink']}}.ck:before{content:"";position:absolute;left:3px;top:7px;width:7px;height:13px;border:solid {$c['ok']};border-width:0 2.5px 2.5px 0;transform:rotate(42deg)}
.rl{font-size:16px;line-height:1.5}.t1{font-size:clamp(25px,2.9vw,36px);line-height:1.2;letter-spacing:-.008em;margin-bottom:12px}.t2{font-size:clamp(21px,2vw,25px);line-height:1.28;letter-spacing:0;margin-bottom:8px}.fd{font-size:clamp(18px,1.7vw,20px)}.in{margin-top:22px;gap:18px 36px}.lb{font-size:17px}.lb b{display:block}.fx,.do{margin-top:10px!important}
.ef{color:{$c['mu']}}.big1 h3{font-size:clamp(25px,2.9vw,36px);line-height:1.2;letter-spacing:-.008em;margin-bottom:10px}
.q{padding:46px 0 40px;max-width:900px}.q i{display:block;width:64px;height:4px;background:{$c['bar']};margin-bottom:22px}.q p{font-weight:600;letter-spacing:-.012em;line-height:1.32;text-wrap:pretty}.q1 p{font-size:clamp(26px,3.5vw,42px)}.q2 p{font-size:clamp(23px,2.8vw,34px)}.q3 p{font-size:clamp(20px,2.2vw,27px);line-height:1.4}.hd+.q{padding-top:0}
.tb{width:100%;border-collapse:collapse;font-size:17px;line-height:1.45}.tb th{font-weight:400;color:{$c['mu']};font-size:15px;text-align:left;padding:0 18px 10px 0;border-bottom:1px solid {$c['ink']};vertical-align:bottom}.tb td{padding:15px 18px 15px 0;border-bottom:1px solid {$c['ln']};vertical-align:middle;font-variant-numeric:tabular-nums}.tb .r{text-align:right}.tb tr>:last-child{padding-right:0}.ph,.tg{color:{$c['ink']};font-weight:600}.tg{color:{$c['ac']}}
.cmp .nme{width:32%}.cmp th{white-space:nowrap}.cmp .me td{font-weight:600;color:{$c['ink']}}.cmp .nme span{font-weight:400;color:{$c['mu']}}.rv{width:30%}
.jr{width:100%;border-collapse:collapse}.jr td{padding:9px 0;vertical-align:middle}.jl{width:30%;padding-right:20px!important;line-height:1.35}.jn{width:110px;text-align:right;font-size:28px}.jr .br{margin:0;height:22px}.nt{font-size:15.5px;line-height:1.55;color:{$c['mu']};margin-top:18px;max-width:46em}.nt b{color:{$c['tx']}}
.st{font-size:clamp(48px,5.6vw,76px);line-height:1.05;letter-spacing:-.03em;margin-bottom:6px}.sr{font-size:15px;color:{$c['mu']};margin-top:6px}.wh{font-size:clamp(20px,1.9vw,24px);line-height:1.25;color:{$c['ac']}}.ac{padding-left:20px;position:relative}.ac:before{content:"";position:absolute;left:0;top:.78em;width:9px;height:1.5px;background:{$c['mu']}}
.hg{font-size:clamp(84px,14vw,184px);line-height:.95;letter-spacing:-.015em}.hg.s1{font-size:clamp(76px,11vw,140px)}.hg.s2{font-size:clamp(54px,7.6vw,96px);letter-spacing:-.03em}.hg.mu{color:#7C828C}.hg+.nl{margin-top:10px}
.eq{border-top:1px solid {$c['ln']};border-bottom:1px solid {$c['ln']};padding:30px 0}.en{font-size:clamp(34px,4.6vw,58px);line-height:1.1;letter-spacing:-.03em}.s1 .en{font-size:clamp(32px,3.7vw,46px)}.s2 .en{font-size:clamp(28px,3vw,37px)}.en u{text-decoration:none;color:#747A84;font-weight:600;margin-right:.28em}.en.hi{color:{$c['ac']}}.e3 .nl{margin-top:8px}.dt{display:block;width:min(100%,560px)}
.num{gap:14px}.pr{border-top:2px solid {$c['ink']};margin-top:22px;padding-top:16px}.pr .t1{margin:10px 0 8px}
.tg0{display:flex;align-items:baseline;gap:16px;flex-wrap:wrap;border-top:1px solid {$c['ln']};padding:18px 0 10px;margin-top:22px}.tg0 h3,.tg0 p{margin:0}.key img{width:14px;height:14px;vertical-align:-2px}.key span{white-space:nowrap;margin-right:14px}.mr a{text-underline-offset:3px}.tech{gap:0 32px}.tk{font-size:15px;line-height:1.4;padding:4px 0 4px 26px;position:relative}.tk img{position:absolute;left:0;top:6px;width:16px;height:16px}.mr{border-top:2px solid {$c['ink']};margin-top:34px;padding-top:18px}.mr p:first-child{font-size:20px;color:{$c['ink']};font-weight:600}
.so{font-size:15.5px;line-height:1.5;padding:9px 0;color:{$c['mu']}}.so a{color:{$c['ink']}}.so2{gap:0 44px}
.end{padding:clamp(72px,11vw,150px) 0 48px}.end h2{font-size:clamp(40px,7vw,88px);line-height:1.03;letter-spacing:-.03em;max-width:12em}.bt{display:inline-block;background:{$c['ca']};color:#fff;font-weight:600;text-decoration:none;padding:18px 30px;margin-top:38px;font-size:18px}.bt:hover{text-decoration:underline}.end .cl small{display:block;color:{$c['on2']};font-size:15px}.end .cl span{font-size:18px;max-width:none;text-decoration:underline;text-underline-offset:4px;text-decoration-thickness:1px;overflow-wrap:anywhere}.end .by{display:flex;align-items:center;gap:18px;margin-top:56px}.end .by img{max-height:46px;max-width:160px}
a:focus-visible{outline:3px solid {$c['ac']};outline-offset:3px}.cover a:focus-visible,.end a:focus-visible{outline-color:{$c['on']}}
@media(max-width:1000px){.e3 br{display:none}}
@media(max-width:700px){html{scroll-padding-top:120px}.cover{min-height:calc(100vh - 104px);min-height:calc(100svh - 104px)}}
@media(max-width:760px){body{font-size:17px}.g{grid-template-columns:minmax(0,1fr);gap:10px}.li{padding:24px 0 26px}.two{gap:26px}.li.two{padding:0;border:0;gap:0}.li.two>div:not(:empty){border-top:1px solid {$c['ln']};padding:22px 0 24px}.li.two>div:empty{display:none}.rail{grid-template-columns:minmax(0,1fr)}.num,.nums .g.n2,.nums .g.n3,.nums .g.n4{grid-template-columns:var(--g)}.nums .g.n3,.nums .g.n4{grid-template-columns:repeat(2,minmax(0,1fr));gap:30px 24px}.li.rail:has(>div>.no){grid-template-columns:46px minmax(0,1fr)}.rl br{display:none}.rl b{margin-left:10px}
.cl{gap:16px;grid-template-columns:minmax(0,1fr)}.cl a{display:grid;grid-template-columns:88px 1fr;align-items:center}.cl b{font-size:34px}.cl span{max-width:none}.end .cl a{display:block}.map{height:34vh}.toc .w{grid-template-columns:1fr;gap:8px}.toc ul{columns:1}.toc a{padding:9px 0}
.e3{gap:20px}.e3 br{display:none}.tech{gap:0}.tb{font-size:16px}.jl{width:42%;font-size:16px}.jn{width:76px;font-size:22px}.sh{margin-top:44px}
.tb:not(.op):not(.cmp),.tb:not(.op):not(.cmp) tbody,.tb:not(.op):not(.cmp) tr,.tb:not(.op):not(.cmp) td{display:block;text-align:left}.tb:not(.op):not(.cmp) tr:first-child{display:none}.tb:not(.op):not(.cmp) tr{border-top:1px solid {$c['ln']};padding:16px 0}.tb:not(.op):not(.cmp) td{border:0;padding:2px 0}.tb:not(.op):not(.cmp) .ph{font-size:18px}
.kw td:nth-child(2):before{content:"The person is: "}.kw td:nth-child(3):before{content:"Appear on: "}.ou td:nth-child(2):before{content:"Today: "}.ou td:nth-child(3):before{content:"Target: "}.ou td:nth-child(4):before{content:"Within: "}.sc td:nth-child(1):before{content:"New customers: "}.sc td:nth-child(2):before{content:"Extra sales in a year: "}.sc td:nth-child(3):before{content:"Left after our cost: "}.sc td:nth-child(4):before{content:"Sales compared with cost: "}.tb td:before{color:{$c['mu']};font-weight:400}
.cmp th:nth-child(5),.cmp td:nth-child(5),.cmp .rv{display:none}.cmp .nme{width:auto}.cmp td,.cmp th{padding-right:12px}}
@page{size:A4;margin:16mm 15mm}@media print{*{-webkit-print-color-adjust:exact;print-color-adjust:exact}body{font-size:10.5pt;padding:0!important}.wb,.toc{display:none!important}.w{max-width:none;padding:0}.cover,.end{margin:0;padding:12mm;break-inside:avoid}.cover{break-after:page}.end{break-before:page}.cover{min-height:255mm}.map{height:90mm}section{padding:0 0 12mm}section+section{padding-top:4mm}.b,.li,tr,.hd{break-inside:avoid}.hd,.sh,h3,h4{break-after:avoid}.hd h2{font-size:26pt}.t1,.big1 h3{font-size:16pt}.t2,.wh{font-size:13pt}.lead{font-size:13pt}.h4{font-size:12pt}.hg{font-size:72pt}.nm,.st{font-size:34pt}.no{font-size:28pt}.tk,.sr,.nt,.so,.tb th{font-size:8.5pt}.tb,.rl,.nl,.lb{font-size:10pt}.li{padding:5mm 0}.sh{margin-top:8mm}}
CSS;
    $css=str_replace('.bt{display:inline-block;background:'.$c['ca'].';color:#fff','.bt{display:inline-block;background:'.$c['ca'].';color:'.self::on($c['ca']),$css);
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Growth audit for '.self::t($v['name']).'</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Inter+Tight:wght@600;700;800&amp;display=swap"><style>'.$css.'</style></head><body>'.$o.'</body></html>';}

  // ---------- PDF ----------
  static function pdf(array $v):string{
    self::$pdf=true;self::colours($v);$c=self::$c;$nm=self::title($v);$a=$v['agency'];$S=self::story($v);
    $css=self::css();$flat=[];foreach($S as $k=>[$t,$B])foreach($B as $i=>$b)$flat[]=['k'=>$k,'first'=>$i===0,'html'=>$b];
    $ht=self::measure($flat,$css);$pages=$ht?self::paginate($flat,$ht):null;$pn=[];$o='';$no=1;
    if(!$flat);elseif($pages)foreach($pages as [$from,$to,$gap]){$no++;$t=!array_filter(array_slice($flat,$from,$to-$from),fn($b)=>$b['k']!=='roi');$o.=$t?'<div class="pg on"><div class="full tint"></div>':'<div class="pg">'; // tinted cost page
        for($i=$from;$i<$to;$i++){if($flat[$i]['first'])$pn[$flat[$i]['k']]=$no;$top=$i===$from?0:($flat[$i]['first']?56+$gap*3:$gap);$o.='<div class="b'.($i===$from?' b0':'').'"'.($top>=1?' style="padding-top:'.round($top).'px"':'').'>'.$flat[$i]['html'].'</div>';}
        $o.='<table class="foot"><tr><td>'.self::t(self::cut($nm,60)).'</td><td style="text-align:right">'.$no.'</td></tr></table></div>';}
    else{$o='<div class="pg">';foreach($flat as $i=>$b)$o.='<div class="b"'.($i&&$b['first']?' style="padding-top:56px"':'').'>'.$b['html'].'</div>';$o.='</div>';} // measuring failed: plain flow
    // Cover
    $z=self::fit($nm,[[9,118],[13,96],[22,76],[40,56],[70,42],[9999,32]]);$logo=Report::logoImg($c['P'],'max-height:50px;max-width:190px');
    $cv='<div class="full"><img class="map" src="'.self::map(794,900).'" width="801" alt=""><div class="in1"><table class="g"><tr><td>'.($logo?:'<b class="an">'.self::t($a['name']).'</b>').'</td><td class="z" style="text-align:right;color:'.$c['on2'].'">Growth audit<br>'.e($v['month']).'</td></tr></table></div>'
      .'<div class="in2"><h1 style="font-size:'.$z.'px;letter-spacing:'.($z>60?-1.5:-.6).'px;line-height:'.round(($z>60?1:1.08)/$c['rh'],3).'">'.self::t($nm).'</h1>'.($v['headline']!==''?'<p class="dk" style="font-size:'.self::fit($v['headline'],[[110,23],[170,20],[9999,17]]).'px">'.self::t($v['headline']).'</p>':'');
    if($L=self::lines($v)){$cells=[];foreach($L as [$n,$t,$k])$cells[]='<div class="cn">'.$n.'</div><p>'.$t.(isset($pn[$k])?'<br><span>Page '.$pn[$k].'</span>':'').'</p>';$cv.='<div class="cl">'.self::cols(array_pad($cells,3,''),[33.3,33.3,33.4]).'</div>';}
    $cv.='<p class="by">Prepared by '.self::t($a['name']?:'us').', '.e($v['date']).'</p></div></div>';
    // Closing page
    $ch='';foreach(self::contact($v) as [$l,$x,$u])$ch.='<tr><td class="cw">'.$l.'</td><td class="z"><a href="'.e($u).'">'.self::t($x).'</a></td></tr>';
    $ba=self::on($c['ca']);$tn=mb_strlen($nm)>40?'your business':$nm;
    $en='<div class="pg"><div class="full"><img class="map" src="'.self::map(794,900,false).'" width="801" alt="" style="top:0"><div class="in2"><h1 style="font-size:'.self::fit($tn,[[14,62],[26,52],[9999,46]]).'px;line-height:'.round(1.05/$c['rh'],3).'">Let'.self::miss('’').'s talk about'.(mb_strlen($tn)>8?'<br>':' ').self::t($tn).'</h1><p class="dk" style="font-size:'.self::fit(self::ending($v),[[200,19],[9999,16]]).'px">'.self::t(self::ending($v)).'</p>'
      .($v['book']!==''?'<p class="bw"><a class="bt" style="background:'.$c['ca'].';color:'.$ba.'" href="'.e(safe_url($v['book'])).'">'.self::t($v['cta']).'</a></p>':'').($ch?'<table class="ch">'.$ch.'</table>':'')
      .'<div class="by">'.($logo?$logo.'<br>':self::t($a['name']).($a['about']?'. ':'')).($a['about']?self::t(self::cut($a['about'],160)):'').'</div></div></div></div>';
    return '<!doctype html><html><head><meta charset="utf-8"><title>Growth audit for '.self::t($nm).'</title><style>@page{size:A4 portrait;margin:19mm 20mm 23mm 20mm}'.$css.'</style></head><body><div class="cv">'.$cv.'</div>'.$o.$en.'</body></html>';}
  // Real heights of all blocks (one dry run on a very tall page) so that pages can be composed instead of guessed
  private static function measure($flat,$css){
    try{$h='';foreach($flat as $i=>$b)$h.='<div class="b" data-b="'.$i.'">'.$b['html'].'</div>';
      $x=new Options();$x->set(['isRemoteEnabled'=>false,'isHtml5ParserEnabled'=>true,'chroot'=>[ROOT.'/app/fonts',ROOT.'/assets',STORAGE.'/fonts',STORAGE.'/designs',STORAGE.'/uploads'],'fontDir'=>STORAGE.'/fonts','fontCache'=>STORAGE.'/fonts','tempDir'=>STORAGE.'/tmp','defaultFont'=>'DejaVu Sans','dpi'=>96]);
      $d=new Dompdf($x);$r=[];$d->setCallbacks([['event'=>'end_frame','f'=>function($f)use(&$r){$n=$f->get_node();if($n instanceof DOMElement&&$n->hasAttribute('data-b'))$r[(int)$n->getAttribute('data-b')]=$f->get_margin_height()/.75;}]]);
      $d->loadHtml('<html><head><meta charset="utf-8"><style>@page{size:595.28pt 60000pt;margin:0 20mm}'.$css.'</style></head><body>'.$h.'</body></html>','UTF-8');$d->render();
      return count($r)===count($flat)?$r:null;}
    catch(Throwable $e){logmsg('Magazine layout: '.$e->getMessage());return null;}}
  // Choose the page breaks with the least empty space: [[from,to,extra gap],…]
  private static function paginate($f,$h){
    $n=count($f);$best=[0=>0.0];$prev=[];
    for($j=1;$j<=$n;$j++){$best[$j]=INF;$u=0;
      for($i=$j-1;$i>=0;$i--){ // page holds blocks i…j-1
        $u+=$h[$i]+($i<$j-1&&$f[$i+1]['first']?56:0);if($u>self::H&&$i<$j-1)break;
        $e=max(0,1-$u/self::H);$mid=0;for($k=$i+1;$k<$j;$k++)if($f[$k]['first'])$mid++;
        $one=!$f[$i]['first']&&($i+1>=$j||$f[$i+1]['first'])?12:0;if($j<$n&&!$f[$j]['first']&&$f[$j-1]['first'])$one+=24; // no single item left alone
        $roi=count(array_filter(array_slice($f,$i,$j-$i),fn($b)=>$b['k']==='roi'));if($roi&&$roi<$j-$i)$one+=30; // the cost page stands alone
        $cost=$best[$i]+100*$e*$e+($e>.45?40:0)+$mid*5+($f[$i]['first']?0:5)+$one+2;if($cost<$best[$j]){$best[$j]=$cost;$prev[$j]=[$i,$u,$mid];}}}
    $o=[];for($j=$n;$j>0;$j=$i){[$i,$u,$mid]=$prev[$j];$sl=max(0,self::H-$u);$w=$j-$i-1+$mid*2;array_unshift($o,[$i,$j,$w?min(26,$sl*.75/$w):0]);} // spread a little of the rest between blocks
    return $o;}
  private static function css(){$c=self::$c;$fh=($c['fh']?"'{$c['fh']}',":'')."'InterTight'";$fb=($c['fb']?"'{$c['fb']}',":'')."'Inter'";
    // dompdf multiplies line-height by the font's own height (1.33 for Inter), so the normal values below are converted per rule
    $ff='';foreach(array_unique(array_filter([$c['fh'],$c['fb']])) as $n){$f=STORAGE.'/fonts/'.preg_replace('/[^a-z0-9_-]/i','',$n).'.ttf'; // an uploaded font has one weight: use it for bold too, otherwise dompdf skips it
      if(is_file($f))foreach([500,600,700] as $w)$ff.="@font-face{font-family:'$n';font-weight:$w;src:url('".str_replace('\\','/',$f)."') format('truetype');}";}
    return Report::fonts().$ff.self::lh(<<<CSS
body,div,p,h1,h2,h3,h4,table,td,th,img{margin:0;padding:0}body{font-family:$fb;font-size:13.5px;line-height:1.5;color:{$c['tx']}}table{width:100%;border-collapse:collapse}td,th{vertical-align:top;text-align:left}a{color:inherit;text-decoration:none}b{font-weight:600;color:{$c['ink']}}
h1,h2,h3,h4,.nm,.st,.hg,.en,.no,.wh,.q p,.cn,.jn{font-family:$fh;font-weight:700;color:{$c['ink']}}.pg{page-break-before:always}.b{page-break-inside:avoid}
.foot{position:absolute;left:0;top:262mm;width:170mm;font-size:11px;color:{$c['mu']}}.b0 .sh{padding-top:0}
.full{position:absolute;left:-20.5mm;top:-19.5mm;width:211.5mm;height:298.5mm;background:{$c['P']};color:{$c['on']}}.tint{background:{$c['ti']}}.on .b{position:relative}.full b,.full h1{color:{$c['on']}}.map{position:absolute;left:0;top:33.5mm}.in1{position:absolute;left:0;top:0;width:170mm;height:21.5mm;padding:12mm 21mm 0 20.5mm;font-size:13px;line-height:1.45;border-bottom:1px solid {$c['line']};background:{$c['P']}}.in1 td{vertical-align:middle}.an{font-size:17px}
.in2{position:absolute;left:0;width:170mm;bottom:0;padding:13mm 21mm 17mm 20.5mm;background:{$c['P']};border-top:1px solid {$c['line']}}.in2 h1{letter-spacing:-.6px}.dk{margin-top:20px;line-height:1.4;width:560px}.cl{border-top:1px solid {$c['line']};margin-top:40px;padding-top:14px}.cn{font-size:38px;line-height:1.1;color:{$c['ca']}}.cl p{font-size:13px;line-height:1.4}.cl span{color:{$c['on2']}}.by{color:{$c['on2']};font-size:12px;margin-top:36px}
.bw{margin-top:34px}.bt{display:inline-block;font-weight:600;font-size:15px;padding:13px 24px 14px}.ch{margin-top:36px;border-top:1px solid {$c['line']}}.ch a{text-decoration:underline}.mr a{text-decoration:underline}.ch td{padding:11px 0;border-bottom:1px solid {$c['line']};font-size:15px}.ch .cw{width:30%;color:{$c['on2']}}
.g td{padding-right:28px}.g td.z{padding-right:0}.hd{border-top:2px solid {$c['ink']};padding-top:9px;margin-bottom:26px}.k{font-weight:600;color:{$c['ac']};font-size:12.5px}.hd h2{font-size:37px;line-height:1.08;letter-spacing:-.4px;margin-top:22px;width:580px}.lead{font-size:16.5px;line-height:1.48;margin-top:13px;width:580px}.lead.sm{margin-top:24px;font-size:16px}.hd.sm{margin-bottom:6px}.bd{margin:-12px 0 14px;width:580px}
.li{border-top:1px solid {$c['ln']}}.li td{padding-top:14px;padding-bottom:17px}.li .g td{padding-top:0;padding-bottom:0}
.sh{font-size:19px;line-height:1.25;letter-spacing:0;padding:24px 0 11px}.top{border-top:1px solid {$c['ln']};margin-top:10px}.top .sh{padding:0}.top td{padding-top:15px}
.nums{padding:6px 0 4px}.nm{font-size:52px;line-height:1;letter-spacing:-.6px}.nm small{font-size:16px;padding-left:3px;color:{$c['mu']};letter-spacing:0}.nl{line-height:1.42;font-size:12.5px}.br{height:3px;background:{$c['ln']};margin:9px 0 8px}.br div{height:3px}.br.th{height:11px;background:none}.br.th div{height:11px}.br.sl{height:8px;background:none;margin:0}.br.sl div{height:8px}
.no{font-size:38px;line-height:.95;color:{$c['ac']};letter-spacing:-1px}.no.s{font-size:25px}.h4{font-size:15px;line-height:1.3;letter-spacing:.1px;margin-bottom:3px}.ck{padding:0 0 6px 20px;position:relative;color:{$c['ink']}}.ck span{position:absolute;left:0;top:0;color:{$c['ok']};font-weight:700}
.rl{font-size:12.5px;line-height:1.5}.t1{font-size:23px;line-height:1.18;letter-spacing:0;margin-bottom:6px}.t2{font-size:17.5px;line-height:1.26;letter-spacing:.1px;margin-bottom:4px}.fd{font-size:14.5px}.in{margin-top:11px}.lb{font-size:12.8px}.lb b{display:block}.fx,.do{margin-top:5px}.ef{color:{$c['mu']}}.big1 h3{font-size:23px;line-height:1.18;letter-spacing:0;margin-bottom:5px}
.q{padding:18px 0 20px}.q i{display:block;width:44px;height:3px;background:{$c['bar']};margin-bottom:13px}.q p{font-weight:600;line-height:1.32;letter-spacing:0;width:600px}.q1 p{font-size:27px}.q2 p{font-size:22px}.q3 p{font-size:18px;line-height:1.38}
.tb{font-size:13px;line-height:1.4}.tb th{font-weight:400;color:{$c['mu']};font-size:11.5px;padding:0 14px 6px 0;border-bottom:1px solid {$c['ink']};vertical-align:bottom}.tb td{padding:9px 14px 9px 0;border-bottom:1px solid {$c['ln']};vertical-align:middle}.tb th{white-space:nowrap}.tb .r{text-align:right}.tb .r:last-child{padding-right:0}.ph,.tg{color:{$c['ink']};font-weight:600}.tb .tg{color:{$c['ac']}}
.cmp .nme{width:34%}.cmp .me td{font-weight:600;color:{$c['ink']}}.cmp .nme span{font-weight:400;color:{$c['mu']}}.rv{width:26%}.jr td{padding:6px 0;vertical-align:middle}.jr .jl{width:33%;padding-right:14px}.jr .jn{width:14%;text-align:right;font-size:21px}.jr .br{margin:0;height:16px}.jr .br div{height:16px}.nt{font-size:11.5px;line-height:1.5;color:{$c['mu']};margin-top:10px}.nt b{color:{$c['tx']}}
.st{font-size:46px;line-height:1.05;letter-spacing:-.5px;margin-bottom:3px}.sr{font-size:11.5px;color:{$c['mu']};margin-top:3px}.wh{font-size:17.5px;line-height:1.24;color:{$c['ac']}}.ac{padding-left:0}.hg{font-size:132px;line-height:.9;letter-spacing:-1.5px;padding-top:12px}.hg.s1{font-size:104px;letter-spacing:-1px}.hg.s2{font-size:68px;letter-spacing:-.5px}.hg.mu{color:#7C828C}.hg+.nl{margin-top:{$c['hm']}px}.hg.s1+.nl,.hg.s2+.nl{margin-top:12px}.s1 .en{font-size:30px}.s2 .en{font-size:24px}
.eq{border-top:1px solid {$c['ln']};border-bottom:1px solid {$c['ln']};padding:16px 0 18px}.en{font-size:38px;line-height:1.1;letter-spacing:-.4px}.en u{text-decoration:none;color:#747A84;font-weight:600;padding-right:10px}.en.hi{color:{$c['ac']}}.e3 .nl{margin-top:4px}.dt{margin-bottom:6px}
.num td{padding-right:8px}.pr{border-top:2px solid {$c['ink']};padding-top:10px}.pr .t1{margin:5px 0 4px}.tg0{border-top:1px solid {$c['ln']};padding:10px 0 7px}.tg0 h3{margin:0}.key span{padding-right:12px}.key img{margin-bottom:-2px}.tech td{padding-right:14px}.tk{font-size:11.5px;line-height:1.35;padding:0 0 4px 18px;position:relative}.tk img{position:absolute;left:0;top:2px}.mr{border-top:2px solid {$c['ink']};margin-top:16px;padding-top:10px}.mr p{color:{$c['ink']};font-weight:600;font-size:15px}.mr .sr{font-weight:400;font-size:12.5px;color:{$c['tx']}}
.so{font-size:11.5px;line-height:1.45;color:{$c['mu']};padding-bottom:7px}.so a{color:{$c['ink']};text-decoration:underline}
CSS);}
  private static function lh($s){return preg_replace_callback('/([^{}]+)\{([^}]*line-height:[^}]*)\}/',function($m){
    $q=preg_match('/h[1-4]\b|\.(nm|st|hg|en|no|wh|cn|jn|t1|t2|sh|big1)\b|\.q\d? ?p?/',$m[1])?self::$c['rh']:self::$c['rb'];return $m[1].'{'.preg_replace_callback('/line-height:([\d.]+)/',fn($x)=>'line-height:'.round($x[1]/$q,3),$m[2]).'}';},$s);}}
