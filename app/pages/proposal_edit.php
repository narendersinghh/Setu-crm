<?php
$id=$_GET['id']??'new';
$p=$id==='new'?['id'=>0,'kind'=>isset(Proposal::KINDS[$_GET['k']??''])?$_GET['k']:'website','name'=>'','industry'=>Industry::get((int)($_GET['ind']??0))['name']??'','keywords'=>'','fit'=>'','headline'=>'','intro'=>'','pages'=>'','features'=>'','benefits'=>'','faq'=>'','timeline'=>'','price'=>null,'yearly'=>null,'customer_value'=>null,'close_rate'=>null,'samples'=>'','pdf'=>'','active'=>1,'is_default'=>0]:Proposal::get((int)$id);
if(!$p){flash('Proposal not found.','err');redirect(url('proposals'));}
$title=$p['id']?'Edit proposal':'New proposal';$subtitle=$p['name']?:'One offer for one kind of business';
if(is_post()){
  $d=[];$T=fn($k,$n)=>mb_substr(trim((string)($_POST[$k]??'')),0,$n);
  foreach(['name'=>180,'industry'=>110,'keywords'=>790,'headline'=>240,'timeline'=>110,'intro'=>3000,'pages'=>4000,'features'=>4000,'benefits'=>3000,'faq'=>4000,'samples'=>3000] as $k=>$n)$d[$k]=$T($k,$n);
  foreach(['price','yearly','customer_value','close_rate'] as $k)$d[$k]=$p[$k]; // kept when a typed price is wrong
  $d['kind']=isset(Proposal::KINDS[$_POST['kind']??''])?$_POST['kind']:$p['kind'];$d['fit']=isset(Proposal::FITS[$_POST['fit']??''])?$_POST['fit']:'';$d['active']=empty($_POST['active'])&&!$p['is_default']?0:1;
  try{
    $d=['price'=>Price::read($_POST['price']??'','One-time price'),'yearly'=>Price::readYearly($_POST['yearly']??'',$p['yearly'],'Price '.Price::per($pp=Price::posted()),$pp),'customer_value'=>Price::read($_POST['customer_value']??'','What one customer is worth'),'close_rate'=>Price::read(str_replace('%','',$T('close_rate',20)),'Enquiries that become customers')]+$d;
    if($d['close_rate']>100)throw new Exception('Enquiries that become customers: write a number from 0 to 100.');
    if(($_POST['a']??'')==='ai'){
      $own=$p['id']&&!empty($p['lead_id'])?DB::row('SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.id=?',[$p['lead_id']]):null;
      if($p['id'])DB::update('proposals',['price'=>$d['price'],'yearly'=>$d['yearly'],'customer_value'=>$d['customer_value'],'close_rate'=>$d['close_rate'],'samples'=>$d['samples'],'fit'=>$d['fit']],'id=?',[$p['id']]);
      Proposal::aiStart(['id'=>$p['id'],'kind'=>$d['kind'],'industry'=>$d['industry']?:$d['name'],'notes'=>$_POST['notes']??'','lead'=>$own]);
      flash('The AI is writing. This takes about a minute.');redirect(url('proposals',['k'=>$d['kind']]));}
    if($d['name']==='')throw new Exception('Give the proposal a name.');
    foreach(Proposal::lines($d['samples']) as $s)if(!preg_match('~https?://\S+$~i',$s))throw new Exception('Write each example as “Name | https://…”.');
    if(!empty($_POST['remove_pdf']))$d['pdf']='';
    $fe=$_FILES['pdf']['error']??UPLOAD_ERR_NO_FILE;
    if(in_array($fe,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true))throw new Exception('The PDF is larger than your hosting allows ('.ini_get('upload_max_filesize').').');
    if($fe===UPLOAD_ERR_OK&&is_uploaded_file($_FILES['pdf']['tmp_name'])){
      if((string)file_get_contents($_FILES['pdf']['tmp_name'],false,null,0,5)!=='%PDF-')throw new Exception('Please upload a PDF file.');
      @mkdir(ROOT.'/storage/uploads',0755,true);$d['pdf']='storage/uploads/proposal-'.token(6).'.pdf';if(!move_uploaded_file($_FILES['pdf']['tmp_name'],ROOT.'/'.$d['pdf']))throw new Exception('The PDF could not be saved – check the permissions of storage/uploads.');}
    $d['industry_id']=$d['industry']!==''&&empty($p['lead_id'])?Industry::add($d['industry'],$d['keywords']):null;
    if($p['id']){DB::update('proposals',$d,'id=?',[$p['id']]);$nid=$p['id'];}else{$nid=DB::insert('proposals',$d);if(!DB::val('SELECT id FROM proposals WHERE kind=? AND is_default=1',[$d['kind']]))DB::update('proposals',['is_default'=>1],'id=?',[$nid]);}
    if(!empty($_POST['go_preview']))redirect(url('proposals',['preview'=>$nid]));
    flash('Proposal saved.');redirect(url('proposals',['k'=>$d['kind']]));}
  catch(Throwable $e){$_SESSION['prop']=$d;flash(e($e->getMessage()),'err');redirect(url('proposal_edit',['id'=>$p['id']?:'new','k'=>$d['kind']]));}}
if(!empty($_SESSION['prop'])){$p=$_SESSION['prop']+$p;unset($_SESSION['prop']);}
$v=fn($k)=>e((string)($p[$k]??''));$num=fn($k)=>$p[$k]===null?'':rtrim(rtrim(number_format((float)$p[$k],2,'.',''),'0'),'.');$sym=e(setting('currency_symbol','₹'));
// The price that is used when a field stays empty
$own=!empty($p['lead_id'])?DB::row('SELECT * FROM leads WHERE id=?',[$p['lead_id']]):null;$iid=$p['industry_id']??null;if(!$iid)foreach(Industry::all() as $i)if(mb_strtolower($i['name'])===mb_strtolower($p['industry']))$iid=$i['id'];
$g=Price::normal($own?:[],['industry_id'=>$iid]);$src=fn($k)=>Price::source($g['from'][$k],$g['industry']);$per=Price::per();$web=$p['kind']==='website';
$PL=['website'=>['Website price, paid once',Price::show($g['website']),'Empty: '.money($g['website']).', '.$src('website').'.','Care after the launch, '.$per,'None','Optional, for hosting and updates.'],'marketing'=>['Set-up price, paid once','None','Optional, paid once at the start.','Marketing price, '.$per,Price::showYearly($g['marketing']),'Empty: '.price_yearly($g['marketing']).', '.$src('marketing').'.']];[$la,$ha,$na,$lb2,$hb,$nb]=$PL[$web?'website':'marketing'];
?>
<a class="back" href="<?=url('proposals',['k'=>$p['kind']])?>">← Proposals</a>
<form method="post" enctype="multipart/form-data" class="g3 mt"><?=csrf_field()?><div class="col"><div class="card frm"><div class="card-h"><h3><span class="hi c-teal"><?=icon('target')?></span>Who is it for?</h3></div>
<label>Kind<select name="kind"><?php foreach(Proposal::KINDS as $k=>[$lb,$ds]):?><option value="<?=$k?>" <?=$p['kind']===$k?'selected':''?>><?=e($lb)?></option><?php endforeach?></select></label>
<label>Industry<input name="industry" list="inds" value="<?=$v('industry')?>" placeholder="e.g. Dental clinic"></label>
<label>Words that match<textarea name="keywords" rows="6" placeholder="dentist, dental clinic, orthodontist"><?=$v('keywords')?></textarea><datalist id="inds"><?php foreach(Industry::all() as $i)echo '<option>'.e($i['name']).'</option>';?></datalist><small>Google Maps categories and search words, separated by commas. A business whose category contains one of them gets this proposal as best match.</small></label>
<label>Best for<select name="fit"><?php foreach(Proposal::FITS as $k=>$lb):?><option value="<?=$k?>" <?=$p['fit']===$k?'selected':''?>><?=e($lb)?></option><?php endforeach?></select></label>
<label>Wishes for the AI (optional)<textarea name="notes" rows="3" placeholder="e.g. mention online payments, offer free hosting for one year"></textarea></label><button class="btn" name="a" value="ai" formnovalidate <?=$p['id']?'onclick="return confirm(\'Replace the text of this proposal with a new one from the AI?\')"':''?>><?=icon('spark')?><?=$p['id']?'Write it again with AI':'Write it with AI'?></button></div>
<div class="card frm"><div class="card-h"><h3><span class="hi c-green"><?=icon('tag')?></span>Price</h3></div>
<?=Price::field()?><p class="hint mt0">A price here is used for every business that gets this proposal. Leave it empty to use the price from <a class="lnk" href="<?=url('prices')?>">Prices</a>.</p>
<?php if($own&&($own['price']!==null||$own['price_yearly']!==null)):?><div class="al al-info"><?=icon('tag')?><span><?=e($own['name'])?> has its own price (<?=e(implode(', ',array_filter([$own['price']!==null?'website '.money($own['price']):'',$own['price_yearly']!==null?'marketing '.price_yearly($own['price_yearly']):''])))?>). It is used instead of the price here. <a href="<?=url('lead',['id'=>$own['id']])?>">Open the business</a></span></div><?php endif?>
<label><span data-pl="0"><?=e($la)?></span> (<?=$sym?>)<input name="price" inputmode="decimal" autocomplete="off" value="<?=e(Price::show($p['price']))?>" placeholder="<?=e($ha)?>"><small data-pl="2"><?=e($na)?></small></label><label><span data-pl="3"><?=e($lb2)?></span> (<?=$sym?>)<input name="yearly" inputmode="decimal" autocomplete="off" value="<?=e(Price::showYearly($p['yearly']))?>" placeholder="<?=e($hb)?>"><small data-pl="5"><?=e($nb)?></small></label>
<label>What one customer is worth to them (<?=$sym?>)<input name="customer_value" inputmode="decimal" autocomplete="off" value="<?=e(Price::show($p['customer_value']))?>" placeholder="<?=$g['customer_value']>0?e(Price::show($g['customer_value'])):'e.g. 5,000'?>"><small>Average amount one new customer brings. Used for “how many customers pay back the price”. Empty: <?=$g['customer_value']>0?'the amount of the industry “'.e($g['industry']).'”':'the AI estimate in audit reports'?>.</small></label>
<label>Enquiries that become customers (%)<input name="close_rate" inputmode="decimal" value="<?=$num('close_rate')?>" placeholder="e.g. 20"></label></div></div>
<div class="col"><div class="card frm"><div class="card-h"><h3><span class="hi c-indigo"><?=icon('file')?></span>What they read</h3></div>
<label>Name<input name="name" value="<?=$v('name')?>" required placeholder="e.g. Dental clinic website"></label><label>Headline<input name="headline" value="<?=$v('headline')?>" placeholder="The main benefit in one line"></label>
<label>Introduction<textarea name="intro" rows="4"><?=$v('intro')?></textarea><small>You can use {{business_name}}, {{city}} and {{category}}.</small></label>
<div class="g2 mb0"><label><?=$p['kind']==='website'?'Pages of the website':'Steps of the work'?> (one per line)<textarea name="pages" rows="9"><?=$v('pages')?></textarea></label><label>What is included (one per line)<textarea name="features" rows="9"><?=$v('features')?></textarea></label></div>
<label>Why it matters to their customers (one per line: title | text)<textarea name="benefits" rows="4"><?=$v('benefits')?></textarea></label><label>Questions and answers (one per line: question | answer)<textarea name="faq" rows="4"><?=$v('faq')?></textarea></label><label>Time needed<input name="timeline" value="<?=$v('timeline')?>" placeholder="2–3 weeks"></label>
<label>Examples of your work (one per line)<textarea name="samples" rows="3" placeholder="Smile Dental | https://example.com"><?=$v('samples')?></textarea></label></div>
<div class="card frm"><div class="card-h"><h3><span class="hi c-amber"><?=icon('upload')?></span>Your own PDF (optional)</h3></div><p class="hint mt0">Setu makes a PDF in your brand design from the text above, personal for every business. Upload your own PDF if you want to send that one instead.</p><?php if($p['pdf']):?><p class="sm"><b>Your PDF is used.</b></p><label class="chk"><input type="checkbox" name="remove_pdf" value="1"> Remove it and use the automatic PDF</label><?php endif?><label>PDF file<input type="file" name="pdf" accept=".pdf"></label><label class="chk"><input type="checkbox" name="active" value="1" <?=$p['active']?'checked':''?>> Offer this proposal</label>
<div class="row"><button class="btn btn-p"><?=icon('check')?>Save</button><button class="btn" name="go_preview" value="1"><?=icon('eye')?>Save &amp; preview</button></div></div></div></form>
<script>(function(){var P=<?=json_encode($PL,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE)?>,k=document.querySelector('select[name=kind]'),f=k.form;k.addEventListener('change',function(){var t=P[k.value];f.querySelectorAll('[data-pl]').forEach(function(x){x.textContent=t[x.dataset.pl]});f.price.placeholder=t[1];f.yearly.placeholder=t[4]})})()</script>
