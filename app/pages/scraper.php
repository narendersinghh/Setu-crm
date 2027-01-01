<?php
$title='Search Maps';$subtitle='Find businesses on Google Maps';
if(is_post()){
  $a=$_POST['a']??'';
  if($a==='create'){
    $kw=trim($_POST['keyword']??'');$loc=trim($_POST['location']??'');
    $n=(int)($_POST['limit']??20);$n=max(1,min(500,$n?:20));
    $src=in_array($_POST['source']??'',['places','serpapi'],true)?$_POST['source']:setting('maps_source','places');
    if($kw===''){flash('Please enter a keyword.','err');redirect(url('scraper',['new'=>1]));}
    if($src==='places'&&$n>60)flash('Google Places API returns at most 60 results per search – use SerpAPI for more. Fetching up to 60.','warn');
    if(setting('maps_skip_existing','1')==='1'&&($prev=DB::row('SELECT COUNT(*) n,MAX(c.created_at) at FROM campaigns c WHERE c.keyword=? AND c.location=?',[mb_substr($kw,0,180),mb_substr($loc,0,180)]))&&$prev['n'])flash('You searched this before ('.ago($prev['at']).'). Businesses you already have are skipped – only new ones are added, and they are checked with a free request first.','info');
    $id=DB::insert('campaigns',['keyword'=>mb_substr($kw,0,180),'location'=>mb_substr($loc,0,180),'limit_n'=>$src==='places'?min($n,60):$n,'source'=>$src]);
    Queue::push('search',$id);
    redirect(url('campaign',['id'=>$id]));}
  if($a==='delete'){
    $id=(int)$_POST['id'];
    $ids=array_column(DB::all('SELECT id FROM leads WHERE campaign_id=? AND is_lead=0',[$id]),'id');
    if($ids)Outreach::bulk('delete',$ids);
    // (a business kept from two deleted searches would clash on the unique key campaign + place)
    DB::q("UPDATE leads SET place_id=CONCAT(LEFT(place_id,170),'#',id) WHERE campaign_id=? AND place_id IN (SELECT place_id FROM (SELECT place_id FROM leads WHERE campaign_id=0) x)",[$id]);
    DB::q('UPDATE leads SET campaign_id=0 WHERE campaign_id=?',[$id]);
    DB::q("DELETE FROM jobs WHERE type='search' AND ref_id=?",[$id]);
    DB::q('DELETE FROM campaigns WHERE id=?',[$id]);
    flash('Search deleted. Businesses already moved to Leads were kept.');redirect(url('scraper'));}}
$rows=DB::all("SELECT c.*,COUNT(l.id) leads,SUM(l.website<>'') web,SUM(l.stage IN ('report_ready','contacted','opened','replied','won','lost')) rr,SUM(l.email_status IN ('sent','opened') OR l.wa_status IN ('sent','delivered','read','manual')) ct,SUM(l.replied_at IS NOT NULL) rp,SUM(l.is_lead) il FROM campaigns c LEFT JOIN leads l ON l.campaign_id=c.id GROUP BY c.id ORDER BY c.id DESC LIMIT 200");
$src=setting('maps_source','places');
$keyOk=$src==='serpapi'?setting('serpapi_key')!=='':setting('google_api_key')!=='';
$t=['f'=>0,'w'=>0,'r'=>0,'c'=>0,'p'=>0];foreach($rows as $x){$t['f']+=$x['leads'];$t['w']+=$x['web'];$t['r']+=$x['rr'];$t['c']+=$x['ct'];$t['p']+=$x['rp'];}
?>
<div class="card hero sm2"><div class="hero-t"><div><h2>Find businesses to help</h2><p class="muted mb0">Setu collects phone, email, website and reviews for you.</p></div><?php if(!$keyOk):?><a class="btn" href="<?=url('settings',['tab'=>'data'])?>"><?=icon('alert')?>Add your <?=$src==='serpapi'?'SerpAPI':'Google Maps'?> key first</a><?php endif?></div>
<form method="post" class="sf s4"><?=csrf_field()?><input type="hidden" name="a" value="create"><label class="kw">What?<input name="keyword" placeholder="e.g. dentist, interior designer, CA firm" required <?=isset($_GET['new'])?'autofocus':''?>></label><label>Where?<input name="location" placeholder="e.g. Baner, Pune"></label><label>How many?<input name="limit" type="number" min="1" max="500" value="20" list="lim" required><datalist id="lim"><option value="10"><option value="20"><option value="30"><option value="50"><option value="100"><option value="200"></datalist></label><button class="btn btn-lg sbtn"><?=icon('search')?>Search</button><details class="sfo"><summary>Options</summary><label>Data source<select name="source"><option value="places" <?=$src==='places'?'selected':''?>>Google Places (up to 60 per search)</option><option value="serpapi" <?=$src==='serpapi'?'selected':''?>>SerpAPI (100 and more)</option></select></label></details></form></div>
<?php if($t['r']||$t['c']):?><div class="stats"><?=kpi('Businesses found',number_format($t['f']),'pin','sky',round($t['w']/max(1,$t['f'])*100).'% have a website',url('prospects'))?><?php if($t['r']):?><?=kpi('Reports created',$t['r'],'file','violet','see all reports',url('reports'))?><?php endif?><?php if($t['c']):?><?=kpi('Contacted',$t['c'],'send','amber',round($t['p']/$t['c']*100,1).'% replied',url('prospects',['stage'=>'contacted_any']))?><?php endif?></div><?php endif?>
<div class="card p0"><div class="card-h"><h3><span class="hi c-orange"><?=icon('list')?></span>Your searches</h3><?php if($rows):?><span class="bdg c-gray"><?=count($rows)?></span><?php endif?></div><?php if(!$rows):?><div class="empty sm"><?=icon('map','eic')?><h4>No searches yet</h4><p>Type a business type and an area above. The results appear here within seconds.</p></div><?php else:?><div class="tw"><table class="tbl sr"><thead><tr><th>Search</th><th>Businesses</th><th>Progress</th><th></th></tr></thead><tbody><?php foreach($rows as $c):$pc=min(100,round($c['leads']/max(1,$c['limit_n'])*100));$pg=array_filter([(int)$c['rr']?(int)$c['rr'].' report'.($c['rr']>1?'s':''):'',(int)$c['ct']?(int)$c['ct'].' contacted':'',(int)$c['rp']?(int)$c['rp'].' replied':'',(int)$c['il']?(int)$c['il'].' in Leads':'']);?><tr><td class="biz"><a href="<?=url('campaign',['id'=>$c['id']])?>"><b><?=e($c['keyword'])?></b></a><small><?=icon('pin','xs')?> <?=e($c['location']?:'Any location')?> · <?=ago($c['created_at'])?></small></td><td><b><?=(int)$c['leads']?></b> <span class="muted sm"><?=$c['status']==='searching'?'of '.$c['limit_n']:'found'?></span><small class="muted sb2"><?=(int)$c['web']?> with a website<?=(int)$c['skipped']?' · '.(int)$c['skipped'].' already had':''?></small><?php if($c['status']==='searching'):?><div class="pb g"><i style="width:<?=$pc?>%"></i></div><?php endif?></td><td><?=$c['status']!=='ready'?cbadge($c['status']).' ':''?><span class="sm"><?=$pg?e(implode(' · ',$pg)):($c['status']==='ready'?'<span class="muted">Nothing sent yet</span>':'')?></span></td><td class="act"><a class="btn btn-sm" href="<?=url('campaign',['id'=>$c['id']])?>">Open</a><form method="post" onsubmit="return confirm('Delete this search and its businesses? (Businesses already in Leads are kept.)')"><?=csrf_field()?><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="ib red" title="Delete" aria-label="Delete this search"><?=icon('trash')?></button></form></td></tr><?php endforeach?></tbody></table></div><?php endif?></div>
