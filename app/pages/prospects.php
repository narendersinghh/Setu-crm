<?php
$title='Businesses';$subtitle='Found on Google Maps';
if(is_post()){try{flash(e(Outreach::bulk($_POST['a']??'',array_map('intval',$_POST['ids']??[]))));if(($_POST['a']??'')==='pitch'&&Outreach::byHand($_POST['ch']??[]))redirect(url('outbox'));}catch(Throwable $e){flash(e($e->getMessage()),'err');}back(url('prospects'));}
$q=trim($_GET['q']??'');$st=$_GET['stage']??'';$cid=(int)($_GET['cid']??0);$web=$_GET['web']??'';$il=$_GET['il']??'';$ind=(int)($_GET['ind']??0);
$w=["l.source='maps'"];$a=[];
if($q!==''){$w[]='(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.category LIKE ? OR l.address LIKE ?)';array_push($a,...array_fill(0,5,'%'.$q.'%'));}
if(isset(stages()[$st])){$w[]='l.stage=?';$a[]=$st;}
if($st==='working')$w[]="l.stage IN ('queued','auditing','reporting','contacting')";
if($st==='contacted_any')$w[]="(l.email_status IN ('sent','opened') OR l.wa_status IN ('sent','delivered','read','manual'))";
if($st==='replied_any')$w[]='l.replied_at IS NOT NULL';
if($cid){$w[]='l.campaign_id=?';$a[]=$cid;}
if($ind){$w[]='l.industry_id=?';$a[]=$ind;}
if($web==='1')$w[]="l.website<>''";if($web==='0')$w[]="l.website=''";
if($il==='1')$w[]='l.is_lead=1';if($il==='0')$w[]='l.is_lead=0';
$where=implode(' AND ',$w);
$total=(int)DB::val("SELECT COUNT(*) FROM leads l WHERE $where",$a);
$per=50;$pg=max(1,(int)($_GET['p']??1));$pages=max(1,(int)ceil($total/$per));
if(isset($_GET['export']))Outreach::csv(DB::all("SELECT l.* FROM leads l WHERE $where ORDER BY l.id DESC",$a));
// (first only the ids of this page, then their rows: sorting whole rows is slow with many businesses)
$leads=DB::all("SELECT ".lead_cols()." FROM (SELECT l.id FROM leads l WHERE $where ORDER BY COALESCE(l.last_activity,l.created_at) DESC,l.id DESC LIMIT $per OFFSET ".(($pg-1)*$per).") x JOIN leads l ON l.id=x.id ORDER BY COALESCE(l.last_activity,l.created_at) DESC,l.id DESC",$a);
if(isset($_GET['partial'])){$selectable=true;require APP.'/views/leads_table.php';exit;}
$camps=DB::all('SELECT id,keyword,location FROM campaigns ORDER BY id DESC LIMIT 200');
$k=DB::row("SELECT COUNT(*) t,SUM(stage='new') nn,SUM(website='') nw,SUM(stage IN ('queued','auditing','reporting','contacting')) wk,SUM(stage='report_ready') rr,SUM(email_status IN ('sent','opened') OR wa_status IN ('sent','delivered','read','manual')) ct,SUM(replied_at IS NOT NULL) rp FROM leads WHERE source='maps'");
$qs=fn($x)=>url('prospects',array_filter(array_merge(['q'=>$q,'stage'=>$st,'cid'=>$cid?:'','ind'=>$ind?:'','web'=>$web,'il'=>$il],$x),'strlen'));
// Quick filters: [label, stage, website, number]
$chips=[['All','','',$k['t']],['New','new','',$k['nn']],['No website','','0',$k['nw']],['Report ready','report_ready','',$k['rr']],['Contacted','contacted_any','',$k['ct']],['Replied','replied_any','',$k['rp']]];
if((int)$k['wk']||$st==='working')$chips[]=['In progress','working','',$k['wk']];
$quick=false;foreach($chips as $c)if($st===$c[1]&&$web===$c[2])$quick=true;
$mo=count(array_filter([$cid?:'',$ind?:'',$il,$quick?'':$st.$web],'strlen'));$nf=count(array_filter([$q,$st,$cid?:'',$ind?:'',$web,$il],'strlen'));
?>
<form class="fbar biz-f" method="get"><input type="hidden" name="r" value="prospects"><label class="srch"><?=icon('search')?><input name="q" value="<?=e($q)?>" placeholder="Search name, phone, email, category…" aria-label="Search businesses"></label>
<div class="dd mf"><button type="button" class="btn<?=$mo?' nx':''?>" onclick="this.parentNode.classList.toggle('open')"><?=icon('filter')?>More filters<?=$mo?' ('.$mo.')':''?></button><div class="ddm"><div class="mf-b"><label>Search<select name="cid" class="<?=$cid?'on':''?>" onchange="this.form.submit()"><option value="">All searches</option><?php foreach($camps as $c):?><option value="<?=$c['id']?>" <?=$cid===(int)$c['id']?'selected':''?>><?=e(mb_strimwidth($c['keyword'].($c['location']?' · '.$c['location']:''),0,40,'…'))?></option><?php endforeach?></select></label><label>Industry<select name="ind" class="<?=$ind?'on':''?>" onchange="this.form.submit()"><option value="">All industries</option><?php foreach(Industry::all() as $c):?><option value="<?=$c['id']?>" <?=$ind===(int)$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach?></select></label><label>Stage<select name="stage" class="<?=$st?'on':''?>" onchange="this.form.submit()"><option value="">Any stage</option><option value="working" <?=$st==='working'?'selected':''?>>In progress</option><?php foreach(stages() as $kk=>[$lb]):?><option value="<?=$kk?>" <?=$st===$kk?'selected':''?>><?=e($lb)?></option><?php endforeach?><option value="contacted_any" <?=$st==='contacted_any'?'selected':''?>>Was contacted</option><option value="replied_any" <?=$st==='replied_any'?'selected':''?>>Has replied</option></select></label><label>Website<select name="web" class="<?=$web!==''?'on':''?>" onchange="this.form.submit()"><option value="">Any</option><option value="1" <?=$web==='1'?'selected':''?>>Has a website</option><option value="0" <?=$web==='0'?'selected':''?>>No website</option></select></label><label>Leads<select name="il" class="<?=$il!==''?'on':''?>" onchange="this.form.submit()"><option value="">Any</option><option value="0" <?=$il==='0'?'selected':''?>>Not in Leads</option><option value="1" <?=$il==='1'?'selected':''?>>In Leads</option></select></label><a class="btn" href="<?=$qs(['export'=>1])?>" title="Download this list as a CSV file"><?=icon('download')?>Download CSV</a></div></div></div>
<div class="chips mb0"><?php foreach($chips as [$lb,$cs,$cw,$n]):$on=$st===$cs&&$web===$cw;?><a href="<?=$qs(['stage'=>$cs,'web'=>$cw])?>" class="all <?=$on?'on':''?>"<?=$on?' aria-current="true"':''?>><?=e($lb)?> <em><?=number_format((int)$n)?></em></a><?php endforeach?><?php if($nf):?><a class="all clr" href="<?=url('prospects')?>"><?=icon('x')?>Clear</a><?php endif?></div></form>
<div class="card p0"><?php require APP.'/views/bulkbar.php';?><div id="live" <?=(int)$k['wk']?'data-live="'.e($qs(['p'=>$pg,'partial'=>1])).'"':''?>><?php $selectable=true;$emptyMsg=$nf?'No business matches these filters.':'Search Google Maps to find your first businesses.';require APP.'/views/leads_table.php';?><?php if(!$leads&&!$nf):?><div class="vm" style="margin:-20px 0 40px"><a href="<?=url('scraper',['new'=>1])?>">Search Maps →</a></div><?php endif?></div><?php if($pages>1):?><div class="pg"><span class="muted"><?=number_format($total)?> businesses</span><?php for($i=max(1,$pg-3);$i<=min($pages,$pg+3);$i++):?><a href="<?=$qs(['p'=>$i])?>" class="<?=$i===$pg?'on':''?>"><?=$i?></a><?php endfor?></div><?php endif?></div>
