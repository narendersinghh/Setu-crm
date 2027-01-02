<?php
// "Does it pay for itself?" – simple arithmetic from your price and the value of one customer. No AI, always an estimate.
final class Roi{
  // Value of one customer and % of enquiries that become customers: from the proposal, otherwise the AI's estimate. [value, rate %]
  static function values($d,$offer){
    $n=fn($v)=>is_scalar($v)?(float)preg_replace('/[^\d.]/','',(string)$v):0.0;$op=(array)($d['opportunity']??[]);
    $cv=(float)($offer['customer_value']??0);if($cv<=0)$cv=$n($op['customer_value']??0);
    $cr=(float)($offer['close_rate']??0);if($cr<=0){$cr=$n($op['conversion_rate']??0);if($cr>0&&$cr<1)$cr*=100;}
    return [$cv,$cr>0?min(100.0,$cr):20.0];}
  // What new customers could bring, without any price: 1, 2 and 3 more a month (more when one customer is worth little). null = no value known
  static function gain($cv){
    $cv=(float)$cv;if($cv<=0)return null;$m=fn($v)=>setting('currency_symbol','₹').nf($v);$st=[];
    foreach($cv>=2000?[1,2,3]:($cv>=500?[2,4,6]:[5,10,15]) as $x)$st[]=['extra'=>$x,'revenue'=>$x*12*$cv];$n=$st[0]['extra'];
    return ['n'=>$n,'customer_value'=>$cv,'scenarios'=>$st,'head'=>$n.' new customer'.($n===1?'':'s').' a month could bring '.$m($st[0]['revenue']).' a year',
      'text'=>'We count '.$m($cv).' of sales from one new customer. '.$n.' a month is '.($n*12).' in a year: '.($n*12).' × '.$m($cv).' = '.$m($st[0]['revenue']).'. These are sales before your own costs. It is an estimate, not a promise, and your own numbers may be different.'];}
  // Value of one customer for a proposal: yours, otherwise the estimate of the audit report of this business
  static function value($lead,$offer){
    $v=(float)($offer['customer_value']??0);if($v>0||empty($lead['id']))return $v;static $c=[];$id=(int)$lead['id'];
    if(!isset($c[$id])){$c[$id]=0.0;try{$r=DB::row('SELECT * FROM reports WHERE lead_id=? ORDER BY id DESC LIMIT 1',[$id]);$d=$r?jd($r['html']):[];if(!empty($d['opportunity'])){$d=Sane::fix(ReportData::clean($d),$lead,Report::competitors($lead));$c[$id]=self::values($d,[])[0];}}catch(Throwable $e){logmsg('Customer value for a proposal: '.$e->getMessage());}}
    return $c[$id];}
  // 120000 → "₹1.2 lakh" for narrow places such as charts
  static function short($v){
    $c=setting('currency_symbol','₹');$s=$v<0?'-':'';$v=abs($v);$f=fn($x)=>$x<10?(string)round($x,1):(string)round($x);
    if(setting('currency','INR')==='INR')return $s.$c.($v>=1e7?$f($v/1e7).' crore':($v>=1e5?$f($v/1e5).' lakh':nf($v)));
    return $s.$c.($v>=1e6?$f($v/1e6).'M':($v>=1e5?$f($v/1e3).'K':nf($v)));}
  static function calc($lead,$d){
    $o=Proposal::offer($lead);[$cv,$cr]=self::values($d,$o);$web=$o['kind']==='website';
    $one=max(0,(float)$o['one_time']);$yr=max(0,(float)$o['yearly']);$cost=$one+$yr;
    if($cost<=0||$cv<=0)return null;
    $money=fn($v)=>setting('currency_symbol','₹').nf($v);$pl=fn($n,$w)=>nf($n).' '.$w.($n===1?'':'s');
    $need=fn($c)=>max(1,(int)ceil(round($c/$cv,6)));$cy=$need($cost);$cm=$cost/$cv/12;$m=(int)ceil(round($cm,6));
    // Scenarios: 1, 2, 5 customers a month for most businesses; around the break-even point when one customer is worth little
    $set=$cm<.5?[1,2,3]:($cm<=2?[1,2,5]:[(int)ceil($cm/2),$m,$m*2]);$sc=[];
    foreach(array_values(array_unique($set)) as $x){$rev=$x*12*$cv;$sc[]=['extra'=>$x,'revenue'=>$rev,'net'=>$rev-$cost,'times'=>round($rev/$cost,1)];}
    $opt=[['label'=>$o['name'],'cost'=>$cost,'customers_year'=>$cy]];
    if($web&&($mk=(float)$o['marketing'])>0)$opt[]=['label'=>'Website + one year of marketing','cost'=>$cost+$mk,'customers_year'=>$need($cost+$mk)];
    // What the report's own estimate would bring, so the two can be compared honestly
    $op=(array)($d['opportunity']??[]);$n=fn($k)=>is_scalar($op[$k]??null)?(float)preg_replace('/[^\d.]/','',(string)$op[$k]):0.0;
    $exp=round(max(0,$n('potential_enquiries_month')-$n('current_enquiries_month'))*$cr/100,1);
    return ['name'=>$o['name'],'kind'=>$o['kind'],'one_time'=>$one,'yearly'=>$yr,'cost'=>$cost,'month_cost'=>round($cost/12),'customer_value'=>$cv,'close_rate'=>$cr,
      'customers_year'=>$cy,'customers_month'=>ceil(round($cm*10,4))/10,'enquiries_year'=>($ey=(int)ceil(round($cy*100/$cr,6))),'enquiries_month'=>(int)ceil($ey/12),
      'expected_month'=>$exp,'covers'=>$exp>0?$exp>=$cm:null,'scenarios'=>$sc,'options'=>$opt,
      'assumptions'=>'This is an estimate, not a promise: it counts '.$money($cv).' as the average value of one customer and '.round($cr).'% of enquiries becoming customers, and shows sales before your own costs.',
      'plain'=>$cy<=11?($cy===1?'Just 1 new customer':'Only '.$cy.' new customers').' in the whole first year would cover the full cost.':$pl($m,'new customer').' a month would cover the whole cost.'];}}
