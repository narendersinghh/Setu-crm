<?php
// Keeps the estimates of an audit report believable for this kind of business in this area. The AI writes the numbers, these limits have the last word.
// Basis: Google reviews of the business and its rivals (they show how much demand there really is nearby), the place on Maps, and usual customer values by business type.
// A number without any basis is left out (0 or ''), and every design then hides that part. fix() can run again on its own result.
final class Sane{
  // Highest believable value of one customer in the first year, in INR. First match wins. Your own value in a proposal always goes first (Roi::values)
  const VALUE=['manufactur|industr|supplier|wholesal|export|distribut'=>500000,'real estate|propert|builder|developer'=>300000,'interior|architect|construct|contractor|modular|solar'=>300000,'banquet|wedding|event|caterer'=>200000,'jewel'=>100000,'car dealer|motor dealer|showroom'=>80000,'photograph|videograph'=>80000,'furnitur|mattress'=>60000,'hospital|surg|ivf|fertility|cosmetic clinic|hair transplant'=>60000,'coaching|school|college|academy|institute|class|tuition|training'=>50000,'lawyer|advocate|legal|accountant|chartered|consult|agency|software|marketing'=>50000,'travel|tour'=>40000,'dent|ortho'=>25000,'mover|packer'=>25000,'electronic|mobile|computer|laptop|appliance'=>25000,'gym|fitness|yoga|dance'=>15000,'garage|car repair|car service|auto|tyre|mechanic'=>15000,'clinic|doctor|physio|diagnos|patholog|skin|eye|optic|vet'=>10000,'hotel|resort|guest|homestay'=>10000,'boutique|cloth|garment|fashion|shoe|textile|tailor'=>10000,'salon|beauty|spa|barber|parlour|parlor'=>5000,'pest|clean|plumb|electric|repair|laundr'=>5000,'grocer|kirana|pharm|medical|chemist|stationer|general store|supermarket'=>3000,'restaurant|cafe|café|coffee|food|bak|sweet|dhaba|pizza|bar|juice'=>2000];
  private static function n($v){return is_scalar($v)?(float)preg_replace('/[^\d.]/','',(string)$v):0.0;}
  // Two leading digits are enough for an estimate: 4,133 → 4,100
  private static function tidy($v){$v=(float)$v;if($v<20)return (int)round($v);$p=10**(floor(log10($v))-1);return (int)(round($v/$p)*$p);}
  static function value($lead){if(setting('currency','INR')!=='INR')return 0;$c=mb_strtolower(trim(($lead['category']??'').' '.($lead['keyword']??'')));foreach(self::VALUE as $r=>$v)if(preg_match('/(?<!\p{L})(?:'.$r.')/u',$c))return $v;return 20000;}
  // Limits for one business; searches = 0 means there is no basis for demand numbers
  static function limits($lead,$comp){
    $own=(int)($lead['reviews']??0);$top=max(0,$own,...array_map(fn($c)=>(int)($c['reviews']??0),array_values((array)$comp)));$pos=(int)($lead['position']??0);$b=$top>0;
    $s=$b?self::tidy(min(50000,max(200,$top*10))):0;
    return ['searches'=>$s,'view_share'=>$pos>0&&$pos<=3?.6:($pos>0&&$pos<=10?.35:.15),'now'=>$b?(int)min(2000,max(5,ceil($own*.5))):0,'potential'=>$b?(int)min(2500,max(8,ceil($top*.5))):0,'reviews_6m'=>$own+max(15,(int)ceil($top*.15)),'value'=>self::value($lead)];}
  // The same limits in words, for the AI that writes the report
  static function prompt($lead,$comp){$l=self::limits($lead,$comp);$c=setting('currency_symbol','₹');
    return "\n\nLIMITS FOR ESTIMATES (calculated from the real Google reviews of this business and its rivals; the owner knows the local market and will notice impossible numbers):\n".($l['searches']?'- monthly_searches: at most '.$l['searches'].". Nobody in a small town searches thousands of times for a small niche.\n- profile_views: at most ".round($l['view_share']*100)."% of the searches; actions: at most 15% of the views.\n- current_enquiries_month: at most ".$l['now'].'; potential_enquiries_month: at most '.$l['potential'].", and never more than double today's number.\n- Target for Google reviews in 6 months: at most ".$l['reviews_6m'].".\n":"- There is no basis for demand numbers. Set every number in market, journey and opportunity to 0 and leave outcomes empty.\n").($l['value']?'- customer_value: a typical first-year value of one customer for this business type in this city, at most '.$c.nf($l['value']).".\n":'')."- conversion_rate: 5 to 30.\nUse lower numbers when in doubt. Every number in the texts must match these fields. Never promise or guarantee a result, and never write that results double, triple or grow \"10x\".";}
  // Does a sentence promise more than the numbers allow? $gain = believable extra enquiries a month, $max = enquiries possible in total, $s = searches
  private static function wild($x,$gain,$max,$s){
    if(preg_match('/guarantee|\b(?:double|triple|quadruple)[sd]?\b(?![- ](?:check|tap|click|bed|room|door))|\b\d{1,3}\s?[x×](?!\d)|\bno\.?\s?1\b|#\s?1\b/iu',$x)&&!preg_match('/\bnot?\b[^.]{0,20}guarantee|guarantee[^.]{0,25}(?:work|page(?!\s*(?:one|1\b))|card|question|customers ask)/iu',$x))return true;
    $N='(\d[\d,]*(?:\.\d+)?)\s*(?:\+|k\b)?';
    if(preg_match_all('/(?:'.$N.'\s*(?:–|-|to)\s*)?'.$N.'\s+(?:(?:more|new|extra|additional|potential|missed|online|phone)\s+){0,2}(enquir|inquir|customer|client|patient|call|lead|booking|order|appointment|search|people search)/iu',$x,$m,PREG_SET_ORDER))foreach($m as $y){
      $v=self::n($y[2]);$q=preg_match('/search/i',$y[3])?$s:(preg_match('/more|new|extra|additional|add|missed/i',$x)?$gain:$max);if($v>$q*1.25+1&&!preg_match('/\bof\s+(?:100|10)\b/',$x)&&preg_match('/month|week|day|year|add|bring|get|win|gain|miss|lose|losing/i',$x))return true;}
    return (bool)(preg_match('/(\d{3,})\s?%/',$x)&&!preg_match('/100\s?%/',$x))||(bool)preg_match('/(?:₹|\$|€|£|rs\.?\s?)\s?[\d.,]+\s*(?:lakh|crore|k|m)?[^.]{0,30}(?:more sales|extra sales|revenue|lost|losing|missed)/iu',$x);}
  private static function text($t,...$a){$t=(string)$t;if($t===''||!preg_match('/\d|guarantee|double|triple/i',$t))return $t;
    return implode("\n\n",array_filter(array_map(fn($p)=>trim(implode(' ',array_filter(preg_split('/(?<=[.!?।])\s+/u',trim($p)),fn($x)=>!self::wild($x,...$a)))),preg_split('/\n\s*\n/',$t)),'strlen'));}
  static function fix($d,$lead,$comp){
    $l=self::limits($lead,$comp);$op=is_array($d['opportunity']??null)?$d['opportunity']:[];$j=is_array($d['journey']??null)?$d['journey']:[];$mk=is_array($d['market']??null)?$d['market']:[];$n=fn($v)=>self::n($v);
    // Value of a customer and share of enquiries that become customers
    $v=$n($op['customer_value']??0);if($l['value']&&$v>$l['value'])$op['customer_value']=$v=(int)($l['value']/2);
    $r=$n($op['conversion_rate']??0);if($r>0&&$r<1)$r*=100;if($r>0)$op['conversion_rate']=$r=min(30,max(5,$r));
    // Demand: searches → profile views → actions
    $s=min($l['searches'],max($n($mk['monthly_searches']??0),$n($j['monthly_searches']??0)));$s=$s>0?self::tidy($s):0;
    if(isset($mk['monthly_searches'])||$s)$mk['monthly_searches']=$s;
    // Enquiries: today, and at most double with the work
    $now=min($l['now'],$n($op['current_enquiries_month']??0));$pot=$n($op['potential_enquiries_month']??0);
    $pot=min($pot,$l['potential'],max($now*2,$now+5));if($s>0)$pot=min($pot,max(1,floor($s*.1)));if($pot<=$now)$pot=0;if(!$l['searches']||!$pot)$now=$pot=0;
    if($op){$op['current_enquiries_month']=(int)round($now);$op['potential_enquiries_month']=(int)round($pot);}$gain=max(0,$pot-$now);
    if($j){$w=min($n($j['profile_views']??0),$s*$l['view_share']);$a=min($n($j['actions']??0),$w*.15);if($a>0&&$a<$now)$a=min($w,$now);
      $cu=$a>0?min($n($j['customers']??0),$a,max(1,round(($now?:$a*.3)*($r?:20)/100))):0;$j['monthly_searches']=$s;$j['profile_views']=$w>0?self::tidy($w):0;$j['actions']=$a>0?max(1,self::tidy($a)):0;$j['customers']=(int)$cu;}
    // Goals: believable steps only. The number of today's reviews is known, so it is the real one
    $o=[];foreach(is_array($d['outcomes']??null)?$d['outcomes']:[] as $x){if(!is_array($x)||!$l['searches'])continue;$g=is_scalar($x['target']??null)?(string)$x['target']:'';$y=is_scalar($x['today']??null)?(string)$x['today']:'';$big=fn($q)=>preg_match_all('/\d[\d,]*(?:\.\d+)?/',$q,$m)?max(array_map($n,$m[0])):0;$G=$big($g);$Y=$big($y);
      if(preg_match('/review/i',(string)($x['metric']??''))&&!preg_match('/rating|star|repl|answer/i',(string)$x['metric'])){$x['today']=nf((int)($lead['reviews']??0));if($G>$l['reviews_6m'])$x['target']=nf($l['reviews_6m']);}
      elseif(preg_match('/rating|star/i',(string)($x['metric']??''))){if($G>5)continue;}
      elseif(strpos($g,'%')!==false?$G>100||$G>50&&strpos($g,'+')!==false:($Y>0&&$G>$Y*2.2&&$G>5)||preg_match('/call|enquir|lead|customer|booking|order|patient/i',(string)($x['metric']??''))&&$G>max($pot,$now)*1.25+1)continue;
      $o[]=$x;}
    $d['outcomes']=$o;
    // Statistics need a named source
    if(isset($mk['stats'])&&is_array($mk['stats']))$mk['stats']=array_values(array_filter($mk['stats'],fn($x)=>is_array($x)&&is_scalar($x['source']??null)&&trim((string)$x['source'])!==''));
    foreach(['opportunity'=>$op,'journey'=>$j,'market'=>$mk] as $k=>$x)if($x||isset($d[$k]))$d[$k]=$x;
    // Sentences that promise more than these numbers are taken out
    $a=[$gain,$pot?:$now,$s];foreach(['headline','summary','closing','competitors_insight'] as $k)if(is_string($d[$k]??null))$d[$k]=self::text($d[$k],...$a);
    if(is_string($d['market']['insight']??null))$d['market']['insight']=self::text($d['market']['insight'],...$a);
    foreach(['findings'=>['why'],'maps_opportunities'=>['why','effect'],'website_opportunities'=>['why','effect'],'plan'=>['result'],'how_we_help'=>['what','result'],'marketing_ideas'=>['what']] as $k=>$f)foreach(is_array($d[$k]??null)?$d[$k]:[] as $i=>$x)foreach($f as $y)if(is_array($x)&&is_string($x[$y]??null))$d[$k][$i][$y]=self::text($x[$y],...$a);
    return Price::visible()?$d:Price::hideAll($d);}}
