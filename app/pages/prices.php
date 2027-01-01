<?php
$title='Prices';$subtitle='What you charge, in one place';
if(!can('prospecting')||!mod('prospecting'))denied();
$adm=can('settings');
if(is_post()){
  $a=$_POST['a']??'';$to=url('prices');$pp=Price::posted();
  // Price of one business: from its own page (Price::box) or from the list below
  if($a==='lead'){$id=(int)($_POST['id']??0);$l=DB::row('SELECT * FROM leads WHERE id=?',[$id]);
    if(!$l){flash('This business does not exist any more.','err');redirect($to);}if(!lead_ok($l))denied('That lead is assigned to someone else.');
    $to=Price::back($_POST['back']??'',url('lead',['id'=>$id]));
    try{if(!empty($_POST['clear'])){Price::saveLead($l,null,null);flash(e($l['name']).' gets the normal price again.');}
      else{$w=Price::read($_POST['price']??'','Website price');$y=Price::readYearly($_POST['yearly']??'',$l['price_yearly'],'Marketing price',$pp);Price::saveLead($l,$w,$y);flash($w===null&&$y===null?e($l['name']).' gets the normal price.':'Price of '.e($l['name']).' saved.');}}
    catch(Throwable $e){flash(e($e->getMessage()),'err');}
    redirect($to);}
  try{
    if($a==='standard'){if(!$adm)denied('Only an admin can change the standard prices.');
      $w=Price::read($_POST['website']??'','Website price');$y=Price::readYearly($_POST['marketing']??'',setting('yearly_fee',null),'Marketing price',$pp);
      if($w===null||$y===null)throw new Exception('Write both standard prices. Write 0 when you do not have one.');
      Settings::many(['website_fee'=>$w,'yearly_fee'=>$y,'price_period'=>($_POST['period']??'')==='year'?'year':'month','services'=>mb_substr(trim(is_string($_POST['services']??null)?$_POST['services']:setting('services')),0,5000)]);flash('Standard prices saved.');}
    if($a==='industries'){$F=['p'=>['price','website price'],'y'=>['yearly','marketing price'],'c'=>['customer_value','one customer is worth']];$in=[];foreach($F as $k=>$_)$in[$k]=is_array($_POST[$k]??null)?$_POST[$k]:[];$set=[];
      // Only the fields that were sent are changed; nothing is saved when one of them is wrong
      foreach(Industry::all() as $i)foreach($F as $k=>[$col,$lb])if(array_key_exists($i['id'],$in[$k])){$t=$in[$k][$i['id']];$v=$k==='y'?Price::readYearly($t,$i[$col],$i['name'].', '.$lb,$pp):Price::read($t,$i['name'].', '.$lb);if(($v===null)!==($i[$col]===null)||(float)$v!==(float)$i[$col])$set[$i['id']][$col]=$v;}
      // An industry with a price is yours now: automatic sorting must not dissolve it
      foreach($set as $id=>$d)DB::update('industries',$d+(array_filter($d,fn($v)=>$v!==null)?['auto'=>0]:[]),'id=?',[$id]);
      flash($set?'Prices of '.count($set).' '.(count($set)>1?'industries':'industry').' saved.':'Nothing was changed.');}}
  catch(Throwable $e){$_SESSION['prices_in']=array_intersect_key($_POST,array_flip(['a','p','y','c','website','marketing','period','services','pp']));flash(e($e->getMessage()).' Nothing was saved.','err');}
  redirect($to);}
// What was typed comes back after a mistake
$re=$_SESSION['prices_in']??[];unset($_SESSION['prices_in']);if(($re['pp']??Price::period())!==Price::period())$re=[];
$was=fn($a,$k,$else)=>($re['a']??'')===$a&&is_string($re[$k]??null)?$re[$k]:$else;
$sym=e(setting('currency_symbol','₹'));$per=Price::per();$wf=(float)setting('website_fee','0');$yf=(float)setting('yearly_fee','0');$rows=Industry::stats();
// Proposals with a price of their own: they are used before the price of the industry
$own=[];foreach(DB::all("SELECT id,name,kind,industry_id,price,yearly,customer_value FROM proposals WHERE lead_id IS NULL AND status='' AND active=1 AND (price IS NOT NULL OR yearly IS NOT NULL OR customer_value IS NOT NULL) ORDER BY name") as $p)
  foreach(['p'=>$p['kind']==='website'&&$p['price']!==null?money($p['price']):'','y'=>$p['kind']==='marketing'&&$p['yearly']!==null?price_yearly($p['yearly']):'','c'=>$p['customer_value']!==null?money($p['customer_value']):''] as $k=>$t)
    if($t!=='')$own[(int)$p['industry_id']][$k][]='<small class="pr-n"><a class="lnk" href="'.url('proposal_edit',['id'=>$p['id']]).'">'.e($p['name']).'</a> uses '.e($t).' instead</small>';
$note=fn($i,$k)=>implode('',$own[$i][$k]??[]);
$biz=DB::all('SELECT l.id,l.name,l.city,l.price,l.price_yearly,i.name ind FROM leads l LEFT JOIN industries i ON i.id=l.industry_id WHERE (l.price IS NOT NULL OR l.price_yearly IS NOT NULL)'.scope().' ORDER BY l.name LIMIT 300');
// A proposal written for one business can hold a price too
$bp=DB::all("SELECT p.id pid,p.name pname,p.kind,p.price,p.yearly,l.id,l.name,l.city FROM proposals p JOIN leads l ON l.id=p.lead_id WHERE p.status='' AND p.active=1 AND ((p.kind='website' AND p.price IS NOT NULL AND l.price IS NULL) OR (p.kind='marketing' AND p.yearly IS NOT NULL AND l.price_yearly IS NULL))".scope().' ORDER BY l.name LIMIT 100');
$pv=fn($v,$y=false)=>$v===null?'<span class="muted">normal price</span>':'<b>'.e($y?price_yearly($v):money($v)).'</b>'.($y?'':' <small class="muted">once</small>');
?>
<style>.pr-t td{vertical-align:top}.pr-t td:first-child{padding-top:15px}.pr-t th{white-space:normal;position:static}.pr-t th small{display:block;text-transform:none;letter-spacing:0;font-weight:500;font-size:11.5px}.pr-t input{max-width:170px;height:36px;font-variant-numeric:tabular-nums}.pr-t input:not(:placeholder-shown){font-weight:600}.pr-t input.ch{border-color:var(--pri)}
.pr-n{display:block;margin-top:5px;font-size:12px;line-height:1.4;color:var(--mut);max-width:230px}.pr-n .lnk{display:inline;font-size:12px}.pr-s{position:sticky;bottom:0;z-index:2;display:flex;align-items:center;gap:14px;padding:12px 20px;background:var(--card);border-top:1px solid var(--line);border-radius:0 0 var(--r) var(--r)}.pr-f{margin:0;height:36px;width:220px}.pr-m{display:grid;grid-template-columns:minmax(0,1fr) 130px;gap:10px}
@media(max-width:700px){.pr-t thead{display:none}.pr-t,.pr-t tbody,.pr-t tr,.pr-t td{display:block}.pr-t tr[hidden]{display:none}.pr-t tr{padding:14px 16px;border-bottom:1px solid var(--line)}.pr-t tbody tr:nth-child(even) td,.pr-t tbody tr:hover td{background:none}.pr-t td,.pr-t td:first-child,.pr-t td:last-child{padding:0;border:0}.pr-t td+td{display:grid;grid-template-columns:minmax(0,1fr) 150px;gap:2px 12px;align-items:center;margin-top:9px}.pr-t td[data-l]:before{content:attr(data-l);font-size:13px;color:var(--mut)}.pr-t td .pr-n{grid-column:1/-1;max-width:none;margin:0}.pr-t input{max-width:none;height:40px}.pr-f{width:100%}.pr-s{padding:12px 16px}.pr-b td+td{display:flex;justify-content:space-between}.pr-b td.act{justify-content:flex-start}}</style>
<p class="hint mt0" style="margin-bottom:16px">Setu uses the first price it finds: the price of the business, then the price in its proposal, then the price of its industry, then your standard price.</p>
<div class="g3"><form class="card frm" method="post" id="prstd"><?=csrf_field()?><input type="hidden" name="a" value="standard"><?=Price::field()?><div class="card-h"><h3><span class="hi c-green"><?=icon('tag')?></span>Standard prices</h3></div>
<label>Website, paid once (<?=$sym?>)<input name="website" inputmode="decimal" autocomplete="off" required value="<?=e($was('standard','website',Price::show($wf)))?>" <?=$adm?'':'disabled'?>><?=$note(0,'p')?></label>
<div class="pr-m"><label>Marketing (<?=$sym?>)<input name="marketing" inputmode="decimal" autocomplete="off" required value="<?=e($was('standard','marketing',Price::showYearly($yf)))?>" data-y="<?=$yf?>" <?=$adm?'':'disabled'?>></label><label>Shown<select name="period" <?=$adm?'':'disabled'?>><?php foreach(['month','year'] as $x):?><option value="<?=$x?>" <?=$was('standard','period',Price::period())===$x?'selected':''?>><?=Price::per($x)?></option><?php endforeach?></select></label></div>
<p class="hint mt0" id="prsum" aria-live="polite"><?=e(money(round($yf/12)).' a month is '.money($yf).' a year.')?></p><?=$note(0,'y')?><p class="hint">Customers see the marketing price the way you choose here, and you type all marketing prices the same way.</p>
<label>Services you offer (one per line)<textarea name="services" rows="6" <?=$adm?'':'disabled'?>><?=e($was('standard','services',setting('services')))?></textarea><small>The AI uses this list when it writes reports and proposals.</small></label>
<?=$adm?'<button class="btn btn-p">'.icon('check').'Save</button>':'<p class="hint">Only an admin can change the standard prices.</p>'?></form>
<div class="col"><div class="card p0"><div class="card-h"><div><h3><span class="hi c-pink"><?=icon('layers')?></span>Price by industry</h3><p class="hint">Leave a field empty to use the standard price, shown in grey.</p></div><?php if(count($rows)>12):?><input class="pr-f" id="prf" type="search" placeholder="Find an industry" aria-label="Find an industry"><?php endif?></div>
<?php if($rows):?><form method="post" id="prind"><?=csrf_field()?><input type="hidden" name="a" value="industries"><?=Price::field()?><table class="tbl pr-t"><thead><tr><th>Industry</th><th>Website (<?=$sym?>)<small>paid once</small></th><th>Marketing (<?=$sym?>)<small><?=$per?></small></th><th>One customer is worth (<?=$sym?>)<small>optional, for “does it pay back?”</small></th></tr></thead><tbody>
<?php foreach($rows as $i):$id=(int)$i['id'];$in=function($k,$v,$ph,$lb)use($id,$i,$re,$note){$t=($re['a']??'')==='industries'&&is_array($re[$k]??null)&&is_string($re[$k][$id]??null)?$re[$k][$id]:$v;return '<input name="'.$k.'['.$id.']" inputmode="decimal" autocomplete="off" aria-label="'.e($i['name'].', '.$lb).'" value="'.e($t).'" data-o="'.e($v).'" placeholder="'.e($ph).'">'.$note($id,$k);};?>
<tr data-n="<?=e(mb_strtolower($i['name']))?>"><td><b><?=e($i['name'])?></b><small class="muted" style="display:block"><?=$i['n']?(int)$i['n'].((int)$i['n']===1?' business':' businesses'):'no businesses yet'?></small></td><td data-l="Website, paid once"><?=$in('p',Price::show($i['price']),Price::show($wf),'website price')?></td><td data-l="Marketing, <?=$per?>"><?=$in('y',Price::showYearly($i['yearly']),Price::showYearly($yf),'marketing price '.$per)?></td><td data-l="One customer is worth"><?=$in('c',Price::show($i['customer_value']),'not set','one customer is worth')?></td></tr><?php endforeach?>
</tbody></table><p class="empty sm" id="prnone" hidden>No industry with this name.</p><div class="pr-s"><button class="btn btn-p"><?=icon('check')?>Save all</button><span class="hint mt0" id="prch" aria-live="polite"></span></div></form>
<?php else:?><p class="empty sm">No industries yet. They appear after your first map search, or <a class="lnk" href="<?=url('industries')?>">add them yourself</a>.</p><?php endif?></div>
<div class="card p0"><div class="card-h"><div><h3><span class="hi c-blue"><?=icon('user')?></span>Businesses with their own price</h3><p class="hint">To give one business its own price, open the business and use “Price for this business”.</p></div></div>
<?php if($biz||$bp):?><table class="tbl pr-t pr-b"><thead><tr><th>Business</th><th>Website</th><th>Marketing</th><th></th></tr></thead><tbody><?php foreach($biz as $b):?><tr><td><a class="lnk" href="<?=url('lead',['id'=>$b['id']])?>"><?=e($b['name'])?></a><small class="muted" style="display:block"><?=e(implode(' · ',array_filter([$b['ind'],$b['city']])))?></small></td><td data-l="Website"><span><?=$pv($b['price'])?></span></td><td data-l="Marketing"><span><?=$pv($b['price_yearly'],true)?></span></td><td class="act"><form method="post" onsubmit="return confirm('Use the normal price for this business again?')"><?=csrf_field()?><input type="hidden" name="a" value="lead"><input type="hidden" name="id" value="<?=(int)$b['id']?>"><input type="hidden" name="back" value="<?=e(url('prices'))?>"><button class="btn btn-sm btn-r" name="clear" value="1" aria-label="Remove the price of <?=e($b['name'])?>"><?=icon('trash')?>Remove</button></form></td></tr><?php endforeach?>
<?php foreach($bp as $b):?><tr><td><a class="lnk" href="<?=url('lead',['id'=>$b['id']])?>"><?=e($b['name'])?></a><small class="muted" style="display:block">price in the proposal written for it</small></td><td data-l="Website"><span><?=$pv($b['kind']==='website'?$b['price']:null)?></span></td><td data-l="Marketing"><span><?=$pv($b['kind']==='marketing'?$b['yearly']:null,true)?></span></td><td class="act"><a class="btn btn-sm" href="<?=url('proposal_edit',['id'=>$b['pid']])?>"><?=icon('edit')?>Open proposal</a></td></tr><?php endforeach?></tbody></table><?php if(count($biz)===300):?><p class="hint" style="padding:0 20px 14px">The first 300 are shown.</p><?php endif?>
<?php else:?><p class="empty sm">No business has its own price.</p><?php endif?></div></div></div>
<script>(function(){
var inr=<?=setting('currency','INR')==='INR'?'true':'false'?>,S=<?=json_encode((string)setting('currency_symbol','₹'),JSON_HEX_TAG|JSON_HEX_AMP)?>,f=document.getElementById('prstd'),m=f.marketing,pp=f.pp,y=+m.dataset.y;
function n(v,d){return v.toLocaleString(inr?'en-IN':'en-US',{maximumFractionDigits:d==null?2:d})}function num(s){s=s.split(S).join('').replace(/[\s,]/g,'');return /^(\d+\.?\d*|\.\d+)$/.test(s)?+s:NaN}
function show(){return n(pp.value==='month'?Math.round(y/12*100)/100:y)}function sum(){document.getElementById('prsum').textContent=isNaN(y)?'':S+n(Math.round(y/12),0)+' a month is '+S+n(Math.round(y),0)+' a year.'}
// y = price of one year. Month <-> year: a saved price is converted, a number you just typed stays as you typed it
var y0=y,ed=false;function read(){var v=num(m.value);y=y0;ed=m.value!==show()&&v!==num(show());if(ed)y=pp.value==='month'?v*12:v;sum()}
m.addEventListener('input',read);f.period.addEventListener('change',function(){pp.value=this.value;if(ed)read();else{y=y0;m.value=show();sum()}});
if(f.period.value!==pp.value)pp.value=f.period.value;read();
var g=document.getElementById('prind');if(!g)return;var I=[].slice.call(g.querySelectorAll('input[data-o]')),c=document.getElementById('prch');
function ch(){var k=0;I.forEach(function(i){var d=i.value.trim()!==i.dataset.o;i.classList.toggle('ch',d);if(d)k++});c.textContent=k?k+(k>1?' changes':' change')+' not saved yet':''}
g.addEventListener('input',ch);ch();
// Send only what was changed (hosts limit the number of fields)
g.addEventListener('submit',function(){I.forEach(function(i){i.disabled=i.value.trim()===i.dataset.o})});window.addEventListener('pageshow',function(){I.forEach(function(i){i.disabled=false});ch()});
var q=document.getElementById('prf');if(q)q.addEventListener('input',function(){var t=q.value.trim().toLowerCase(),k=0;g.querySelectorAll('tr[data-n]').forEach(function(r){r.hidden=r.dataset.n.indexOf(t)<0;if(!r.hidden)k++});document.getElementById('prnone').hidden=k>0});
})()</script>
