<?php
// What a business pays. The first price found wins: this business → its proposal → its industry → your standard price.
// Marketing prices are always stored for one year; people type and see them per month or per year (setting price_period)
final class Price{
  const MAX=9999999999;
  // The business with its price columns, also when only a part of the row was loaded
  private static function lead($l){
    $l=(array)$l;foreach(['price','price_yearly','industry_id'] as $k)if(!array_key_exists($k,$l))return empty($l['id'])?$l:$l+(DB::row('SELECT * FROM leads WHERE id=?',[(int)$l['id']])?:[]);
    return $l;}
  // ['website'=>one-time price,'marketing'=>price of one year,'customer_value'=>n (0 = not set),'from'=>[each => business|proposal|industry|standard|''],'industry'=>name]
  // A website proposal decides only the website price (its yearly price is the care after launch), a marketing proposal only the marketing price
  static function get($lead,$proposal=null){
    $l=self::lead($lead);$p=$proposal?:[];$k=$p['kind']??'';$i=Industry::get((int)(($l['industry_id']??0)?:($p['industry_id']??0)))?:[];
    $pick=function($a){foreach($a as $w=>$v)if($v!==null&&$v!=='')return [(float)$v,$w];return [0.0,''];};
    [$w,$wf]=$pick(['business'=>$l['price']??null,'proposal'=>$k==='website'?($p['price']??null):null,'industry'=>$i['price']??null,'standard'=>(float)setting('website_fee','0')]);
    [$m,$mf]=$pick(['business'=>$l['price_yearly']??null,'proposal'=>$k==='marketing'?($p['yearly']??null):null,'industry'=>$i['yearly']??null,'standard'=>(float)setting('yearly_fee','0')]);
    [$c,$cf]=$pick(['proposal'=>$p['customer_value']??null,'industry'=>$i['customer_value']??null]);
    return ['website'=>$w,'marketing'=>$m,'customer_value'=>$c,'from'=>['website'=>$wf,'marketing'=>$mf,'customer_value'=>$cf],'industry'=>$i['name']??''];}
  // The price that applies when the business has none of its own
  static function normal($lead,$proposal=null){return self::get(['price'=>null,'price_yearly'=>null]+self::lead($lead),$proposal);}
  // {{yearly_fee}}, {{package_price}} and {{website_fee}} of one business. $p false = the proposal it gets
  static function vars($lead,$p=false){
    $g=self::get($lead,$p===false?Proposal::forLead($lead):$p);
    return ['yearly_fee'=>number_format($g['marketing']),'package_price'=>price_yearly($g['marketing']),'website_fee'=>number_format($g['website'])];}
  // ---------- Hidden prices ----------
  // Are prices shown in audit reports and proposals? Off unless you turn it on under My offers → Prices. Inside Setu you always see them
  static function visible(){return setting('show_prices','0')==='1';}
  // Values of the price placeholders for a text that goes into a proposal. Hidden: a dummy price, so hide() takes the whole sentence out
  static function printed($lead,$p){$v=self::vars($lead,$p);return self::visible()?$v:array_map(fn()=>setting('currency_symbol','₹').'1 once',$v);}
  private static function patterns(){static $r=null;if($r)return $r;
    $a='(?:'.preg_quote((string)setting('currency_symbol','₹'),'~').'|₹|\$|€|£|\bRs\.?|\bINR)\s?\d(?:[\d,.]*\d)?(?:\s?(?:lakh|crore|k)\b)?(?:\s?/-)?';
    $u='(?:one[- ]time|once|upfront|(?:a|per|each|every)\s+(?:month|year)|/\s?(?:month|year|mo|yr)\b|monthly|yearly|annually|for\s+(?:the|one|a)\s+(?:first\s+|whole\s+)?(?:year|month))';
    return $r=[$a,$u];}
  // Does this sentence name OUR price? The value of a customer or a market figure is not a price
  private static function priced($s){[$a,$u]=self::patterns();$w='(?:our|us|we|website|plan|package|service|offer|price|fee)';
    return preg_match('~'.$a.'~iu',$s)&&(preg_match('~'.$a.'\s*,?\s*(?:one[- ]time|once|upfront)\b~iu',$s)||preg_match('~'.$a.'\s*,?\s*'.$u.'~iu',$s)&&preg_match('~\b'.$w.'\b~iu',$s)||preg_match('~\b(?:our|website|plan|package|price|fee)\b[^.!?]{0,60}(?:\bis\b|\bcosts?\b|\bfor\b|\bat\b|\bfrom\b|:|,|\()\s*(?:only |just |about )?'.$a.'~iu',$s)&&!preg_match('~\b(?:worth|value|sales|brings?)\b~iu',$s));}
  // Takes prices out of a text: "Hospital website, ₹25,000 one time" → "Hospital website"; a sentence that is about the price goes completely
  static function hide($t){
    if(!is_string($t)||$t===''||!preg_match('~'.self::patterns()[0].'~iu',$t))return $t;[$a,$u]=self::patterns();$one=$a.'(?:\s*,?\s*'.$u.')?';
    return implode("\n",array_map(function($l)use($one){if(!self::priced($l))return $l;$o=[];
      foreach(preg_split('~(?<=[.!?।])(?<!Rs\.)\s+~u',$l) as $s){
        if(self::priced($s)){$s=preg_replace('~\s*(?:[,;:(–—-]\s*|\s)(?:(?:for|at|from|only|just)\s+)*'.$one.'(?:\s*(?:\+|and|or)\s*'.$one.')*\)?\s*([.!?]?)\s*$~iu','$1',$s);if(self::priced($s)||preg_match('~\b(?:is|are|costs?|price|fee|for|at|only|just)\W*$~iu',$s))$s='';}
        if(trim($s)!=='')$o[]=$s;}
      return implode(' ',$o);},explode("\n",$t)));}
  // The same for a whole report. Market figures with a source stay
  static function hideAll($d){$w=function($x,$k)use(&$w){if(is_array($x)){foreach($x as $i=>$y)if(!in_array((string)$i,['sources','url','stats'],true))$x[$i]=$w($y,$i);return $x;}return self::hide($x);};return $w($d,'');}
  // Where a price comes from, in words
  static function source($from,$industry=''){return ['business'=>'price of this business','proposal'=>'price in the proposal','industry'=>'price of the industry “'.$industry.'”','standard'=>'your standard price'][$from]??'';}
  // ---------- Typing prices ----------
  static function period(){return price_monthly()?'month':'year';}
  static function per($period=null){return ($period??self::period())==='month'?'per month':'per year';}
  // Number for an input: 25000.00 → 25,000
  static function show($v){if($v===null||$v==='')return '';$s=nf($v,2);return strpos($s,'.')!==false?rtrim(rtrim($s,'0'),'.'):$s;}
  // Stored price of one year → what the input shows
  static function showYearly($v,$period=null){return $v===null||$v===''?'':self::show(($period??self::period())==='month'?round($v/12,2):$v);}
  // Typed price → number, null when empty. Commas, spaces and the currency sign are fine
  static function read($text,$label='Price'){
    $t=is_scalar($text)?preg_replace('/[\s,\x{00A0}]+/u','',str_replace((string)setting('currency_symbol','₹'),'',(string)$text)):'?';if($t==='')return null;
    if($t===null||!preg_match('/^(\d+\.?\d*|\.\d+)$/D',$t))throw new Exception($label.': “'.mb_strimwidth(is_scalar($text)?trim((string)$text):'',0,30,'…').'” is not a price. Write only a number, for example 25,000.');
    if((float)$t>self::MAX)throw new Exception($label.': this number is too large.');
    return round((float)$t,2);}
  // Typed marketing price (per month or per year) → price of one year. An unchanged field keeps the exact stored value
  static function readYearly($text,$old=null,$label='Marketing price',$period=null){
    $v=self::read($text,$label);if($v===null)return null;$period=$period??self::period();
    if($old!==null&&$old!==''&&abs($v-(float)self::read(self::showYearly($old,$period)))<.005)return $old;
    if($period==='month')$v=round($v*12,2);if($v>self::MAX)throw new Exception($label.': this number is too large.');return $v;}
  // Period a form was shown in (hidden field "pp"), so a price typed per month is never read as per year
  static function posted($k='pp'){$v=$_POST[$k]??'';return in_array($v,['month','year'],true)?$v:self::period();}
  static function field(){return '<input type="hidden" name="pp" value="'.self::period().'">';}
  // ---------- Price of one business ----------
  static function saveLead($l,$price,$yearly){
    DB::update('leads',['price'=>$price,'price_yearly'=>$yearly],'id=?',[(int)$l['id']]);
    $same=fn($a,$b)=>($a===null)===($b===null)&&(float)$a===(float)$b;if($same($l['price'],$price)&&$same($l['price_yearly'],$yearly))return;
    $t=array_filter([$price!==null?'website '.money($price):'',$yearly!==null?'marketing '.price_yearly($yearly):'']);event($l['id'],'note',$t?'Own price: '.implode(', ',$t):'Own price removed, the normal price is used');}
  // Only addresses inside Setu: index.php?r=page&…
  static function back($u,$else){return is_string($u)&&strlen($u)<600&&preg_match('~^index\.php\?r=[a-z_]+(&[\w.\-=%&+\[\]]*)?(#[\w-]*)?$~D',$u)?$u:$else;}
  // Card "Price for this business" (a form of its own: do not put it inside another form). '' when the user may not set prices
  static function box($lead,$back=null){
    if(empty($lead['id'])||!can('prospecting')||!mod('prospecting'))return '';
    $l=self::lead($lead);$n=self::normal($l,Proposal::forLead($l));$own=($l['price']??null)!==null||($l['price_yearly']??null)!==null;$s=e(setting('currency_symbol','₹'));
    $back=self::back($back??'index.php?'.($_SERVER['QUERY_STRING']??''),url('lead',['id'=>$l['id']]));
    $in=fn($k,$lb,$v,$ph,$from)=>'<label>'.$lb.' ('.$s.')<input name="'.$k.'" inputmode="decimal" autocomplete="off" value="'.e($v).'" placeholder="'.e($ph).'"><small>'.($v!==''?'Without it: '.$s.e($ph).', ':'Now: '.$s.e($ph).', ').e(self::source($from,$n['industry'])).'</small></label>';
    return '<form class="card frm" method="post" action="'.url('prices').'">'.csrf_field().self::field().'<input type="hidden" name="a" value="lead"><input type="hidden" name="id" value="'.(int)$l['id'].'"><input type="hidden" name="back" value="'.e($back).'"><div class="card-h"><h3><span class="hi c-green">'.icon('tag').'</span>Price for this business</h3>'.($own?'<span class="bdg bdg-green">own price</span>':'').'</div><p class="hint mt0">Fill in only what should be different for this business.</p>'
      .$in('price','Website, paid once',self::show($l['price']??null),self::show($n['website']),$n['from']['website']).$in('yearly','Marketing, '.self::per(),self::showYearly($l['price_yearly']??null),self::showYearly($n['marketing']),$n['from']['marketing'])
      .'<div class="row"><button class="btn btn-p btn-sm">'.icon('check').'Save price</button>'.($own?'<button class="btn btn-sm" name="clear" value="1">Use the normal price again</button>':'').'</div></form>';}}
