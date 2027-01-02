<?php
final class Outreach{
  // Start audit → report → (optional) contact for the given leads
  static function initiate($ids,$o){
    [$in,$v]=DB::in($ids);$n=0;
    // Several reports at once → their AI writing goes out as one batch (faster overall, half price, no long server waits)
    $bulk=count($v)>=max(2,(int)setting('batch_min','4'));
    foreach(DB::all("SELECT id,stage FROM leads WHERE id IN ($in)",$v) as $l){
      if(in_array($l['stage'],['queued','auditing','reporting','contacting'],true))continue;
      DB::q("DELETE FROM jobs WHERE ref_id=? AND type IN ('audit','report','contact') AND status='pending'",[$l['id']]);
      DB::update('leads',['abort_flag'=>0,'progress'=>1,'progress_msg'=>'Waiting in queue','last_error'=>null],'id=?',[$l['id']]);
      Queue::push('audit',$l['id'],['auto'=>!empty($o['auto']),'pw'=>(int)($o['pw']??0),'pn'=>(int)($o['pn']??0),'bulk'=>$bulk]);
      stage($l['id'],'queued','Process initiated'.(!empty($o['auto'])?' (auto-contact on)':''));$n++;}
    return $n;}
  // Businesses of a search by situation (the guided steps on the search page)
  static function scope($cid,$s){
    $w=['new'=>"stage='new'",'noweb'=>"website='' AND stage NOT IN ('won','lost','replied') AND (phone<>'' OR email<>'')",'web'=>"website<>'' AND stage IN ('new','failed','skipped') AND NOT EXISTS(SELECT 1 FROM reports r WHERE r.lead_id=leads.id)",'ready'=>"stage='report_ready' AND (phone<>'' OR email<>'')"][$s]??null;
    return $w?array_column(DB::all("SELECT id FROM leads WHERE campaign_id=? AND $w ORDER BY position,id",[(int)$cid]),'id'):[];}
  // Numbers and example for the "Send pitch" window
  static function pitchInfo($ids,$o){
    if(!$ids)return ['error'=>'No business selected.','total'=>0];[$in,$v]=DB::in($ids);
    $r=DB::row("SELECT COUNT(*) total,SUM(website='') noweb,SUM(phone<>'') phone,SUM(email<>'') email,SUM(email_status IN ('sent','opened') OR wa_status IN ('sent','delivered','read','manual')) contacted,SUM(NOT EXISTS(SELECT 1 FROM reports r WHERE r.lead_id=leads.id)) noreport FROM leads WHERE id IN ($in)",$v);
    $l=DB::row("SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.id IN ($in) ORDER BY (l.phone<>'' OR l.email<>'') DESC,l.position,l.id LIMIT 1",$v);
    if(!$l)return ['error'=>'No business selected.','total'=>0];
    $o['proposal']=$l['website']?$o['prop_w']:$o['prop_n'];$p=self::preview($l,$o);
    return array_map('intval',$r)+['name'=>$l['name'],'lead'=>(int)$l['id'],'has_web'=>$l['website']!=='','ai'=>($p['best']===null||Proposal::match($l)['score']<12)?(Industry::get($l['industry_id'])['name']??($l['category']?:$l['keyword'])):'','kind'=>Proposal::kind($l),'groups'=>($o['what']??'')==='report'?[]:self::groups($ids,$o),
      'preview'=>['subject'=>$p['subject'],'email'=>$p['email'],'whatsapp'=>$p['whatsapp'],'files'=>$p['files'],'warnings'=>count($ids)===1?$p['warnings']:array_values(array_filter($p['warnings'],fn($w)=>!preg_match('/^No /',$w))),'best'=>$p['best']['name']??'','best_why'=>$p['best_why'],'link'=>$p['proposal']?Proposal::link($l,$p['proposal']):'']];}
  // Which proposal how many businesses get
  private static function groups($ids,$o){
    $auto=fn($x)=>!is_numeric($x);[$in,$v]=DB::in($ids);$g=[];
    foreach(['website'=>['prop_n',"website=''"],'marketing'=>['prop_w',"website<>''"]] as $k=>[$f,$w]){
      $x=array_column(DB::all("SELECT id FROM leads WHERE $w AND id IN ($in)",$v),'id');if(!$x)continue;
      if($auto($o[$f]??''))foreach(Proposal::summary($x) as $s)$g[]=$s;
      elseif((int)$o[$f]===0)$g[]=['name'=>'No proposal','n'=>count($x)];
      elseif($p=Proposal::get($o[$f]))$g[]=['name'=>$p['name'],'n'=>count($x)];}
    return $g;}
  // Options of the "Send pitch" window
  static function posted(){$g=fn($k)=>is_string($_POST[$k]??null)?trim($_POST[$k]):'';return ['what'=>$g('what'),'channels'=>(array)($_POST['ch']??[]),'prop_n'=>$g('prop_n'),'prop_w'=>$g('prop_w'),'design'=>$g('design'),'subject'=>$g('subject'),'wa_text'=>$g('wa_text'),'email_text'=>$g('email_text'),'tw'=>$g('tw'),'te'=>$g('te'),'again'=>!empty($_POST['again'])];}
  static function bulk($a,$ids){
    if(!$ids)return 'Tick at least one first.';
    if($a==='initiate'){Proposal::choose($ids,$_POST['ip_n']??null,'website');Proposal::choose($ids,$_POST['ip_w']??null,'marketing');if(($_POST['idesign']??'')!=='')self::design($ids,$_POST['idesign']);}
    if($a==='initiate')return pl(self::initiate($ids,['auto'=>!empty($_POST['auto']),'pw'=>$_POST['pw']??0,'pn'=>$_POST['pn']??0]),'report').' started. Follow the progress under Activity.';
    if($a==='pitch'){$o=self::posted();return self::pitch($ids,$o);}
    [$in,$v]=DB::in($ids);
    if($a==='contact'){$n=0;foreach(DB::all("SELECT l.id FROM leads l WHERE l.id IN ($in) AND EXISTS(SELECT 1 FROM reports r WHERE r.lead_id=l.id)",$v) as $l){DB::update('leads',['abort_flag'=>0],'id=?',[$l['id']]);self::schedule($l['id']);$n++;}return $n.' message'.($n===1?'':'s').' scheduled'.($n<count($ids)?' (leads without a report were skipped)':'').'.';}
    if($a==='won'||$a==='lost'){foreach($ids as $i){stage($i,$a,'Marked as '.($a==='won'?'Won':'Not interested'));if($a==='won')self::promote($i,'won');elseif(DB::val('SELECT is_lead FROM leads WHERE id=?',[$i]))CRM::setStatus($i,'lost');}return count($ids).' updated.';}
    if($a==='promote'){foreach($ids as $i)self::promote($i);return count($ids).' moved to Leads.';}
    if($a==='abort')return Queue::abort($ids).' stopped.';
    if(strpos($a,'status:')===0){$st=substr($a,7);if(isset(crm_statuses()[$st]))foreach($ids as $i)CRM::setStatus($i,$st);return pl(count($ids),'business','businesses').' updated.';}
    if($a==='delete'){
      foreach(DB::all("SELECT id FROM appointments WHERE status='scheduled' AND start_at>NOW() AND lead_id IN ($in)",$v) as $ap)try{GCal::cancel($ap['id']);}catch(Throwable $e){logmsg('Calendar: '.$e->getMessage());}
      foreach(DB::all("SELECT pdf FROM reports WHERE lead_id IN ($in)",$v) as $r)@unlink(ROOT.'/'.$r['pdf']);foreach(['reports','events','messages','job_steps','ai_batch'] as $t)DB::q("DELETE FROM $t WHERE lead_id IN ($in)",$v);DB::q("DELETE FROM jobs WHERE type NOT IN ('search','auto','proposal') AND ref_id IN ($in)",$v);foreach(['appointments','calls','automation_runs','proposals','drafts'] as $t)DB::q("DELETE FROM $t WHERE lead_id IN ($in)",$v);DB::q("DELETE FROM leads WHERE id IN ($in)",$v);return pl(count($ids),'business','businesses').' deleted.';}
    return 'Unknown action';}
  static function csv($rows){
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="setu-'.date('Ymd-His').'.csv"');
    $o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");
    // Cells starting with = + - @ would run as formulas in Excel/Sheets
    $cl=fn($r)=>array_map(fn($v)=>is_string($v)&&$v!==''&&strpbrk($v[0],"=+-@\t\r\n")!==false&&!is_numeric($v)?"'".$v:$v,$r);
    $fs=DB::all('SELECT fkey,label FROM fields ORDER BY sort,id');
    fputcsv($o,array_merge(['Name','Contact person','Category','Address','City','Phone','Alt phone','Email','Website','Source','Source detail','Status','Service','Deal value','Tags','Follow-up','Rating','Reviews','Maps URL','Website score','Maps score','Outreach stage','Email status','WhatsApp status','Replied at','Created'],array_column($fs,'label')),',','"','');
    foreach($rows as $l){$c=jd($l['custom']);fputcsv($o,$cl(array_merge([$l['name'],$l['contact_name'],$l['category'],$l['address'],$l['city'],$l['phone'],$l['alt_phone'],$l['email'],$l['website'],$l['source'],$l['source_detail'],crm_statuses()[$l['status']][0]??$l['status'],$l['service'],$l['deal_value'],$l['tags'],$l['follow_up_at'],$l['rating'],$l['reviews'],$l['maps_url'],$l['web_score'],$l['map_score'],stages()[$l['stage']][0]??$l['stage'],$l['email_status'],$l['wa_status'],$l['replied_at'],$l['created_at']],array_map(fn($f)=>is_array($c[$f['fkey']]??'')?implode(', ',$c[$f['fkey']]):($c[$f['fkey']]??''),$fs))),',','"','');}
    exit;}
  static function schedule($lid,$now=false,$p=[]){
    $gap=max(0,(int)setting('send_gap','90'));
    $last=DB::val("SELECT MAX(run_after) FROM jobs WHERE type='contact' AND status IN ('pending','running')");
    $t=max(time(),$last?strtotime($last)+$gap:0);
    if($now)$t=time();
    DB::q("DELETE FROM jobs WHERE type='contact' AND ref_id=? AND status='pending'",[$lid]);
    Queue::push('contact',$lid,$p,date('Y-m-d H:i:s',$t));
    event($lid,'scheduled','Outreach scheduled for '.date('d M, h:i A',$t));}
  static function message($type,$lead){
    $p=DB::row('SELECT * FROM prompts WHERE type=? ORDER BY is_active DESC,id LIMIT 1',[$type]);
    return $p?[$p['subject'],$p['content']]:['',''];}
  static function report($lid){return DB::row('SELECT * FROM reports WHERE lead_id=? ORDER BY id DESC LIMIT 1',[$lid]);}
  // PDFs to attach. $what: both | report | proposal; $pp = proposal row or null
  static function files($lead,$what='both',$pp=null){
    $f=[];if(report_mode()==='link')return $f;
    if($what!=='proposal'){
      $r=self::report($lead['id']);if(!$r)throw new Exception('No report generated yet');
      $pf=Report::pdfFile($r);if(!$pf)throw new Exception('Report PDF could not be created - regenerate the report');
      $f[]=['path'=>$pf,'url'=>base_url('report.php?t='.$r['token'].'&dl=1'),'name'=>'Audit-Report-'.preg_replace('/[^a-z0-9]+/i','-',mb_substr($lead['name'],0,40)).'.pdf'];}
    if($pp&&$what!=='report')$f[]=['path'=>Proposal::pdf($lead,$pp),'url'=>Proposal::link($lead,$pp,true),'name'=>Proposal::fileName($pp)];
    return $f;}
  // Everything one message needs. $o: what, subject, text (both channels), wa_text, email_text, tw / te (message template ids)
  private static function compose($l,$o=[]){
    $what=in_array($o['what']??'',['report','proposal'],true)?$o['what']:'both';
    $rep=self::report($l['id']);$pp=$what==='report'?null:($what==='proposal'?Proposal::forLead($l):Proposal::toSend($l));
    if($what==='both'&&!$rep&&!$pp)$pp=Proposal::forLead($l);
    if($what==='both'&&!$rep&&$pp)$what='proposal'; // not audited yet: the proposal alone
    $vars=lead_vars($l)+['proposal_link'=>$pp?Proposal::link($l,$pp):'','proposal_name'=>$pp['name']??''];
    $sfx=$what==='proposal'?'_proposal':($l['website']?'':'_noweb');$manual=WhatsApp::provider()==='manual';
    $own=fn($id,$ty)=>$id&&($x=DB::row('SELECT subject,content FROM prompts WHERE id=? AND type LIKE ?',[(int)$id,$ty.'%']))?[$x['subject'],$x['content']]:self::message($ty.$sfx,$l);
    [$sub,$em]=$own($o['te']??0,'email');[,$wa]=$own($o['tw']??0,'whatsapp');
    foreach(['text','wa_text'] as $k)if(trim((string)($o[$k]??''))!=='')$wa=$o[$k];foreach(['text','email_text'] as $k)if(trim((string)($o[$k]??''))!=='')$em=$o[$k];
    if(trim((string)($o['subject']??''))!=='')$sub=$o['subject'];
    // Links are added when the text does not contain them (by hand nothing can be attached, so then always)
    $add=function($b,$always)use($what,$rep,$pp,$vars){
      if(report_mode()==='pdf'&&!$always)return $b;$has=fn($k)=>strpos($b,'{{'.$k.'}}')!==false||($vars[$k]!==''&&strpos($b,$vars[$k])!==false);
      if($what!=='proposal'&&$rep&&!$has('report_link'))$b.="\n\nYour report: {{report_link}}";
      if($pp&&!$has('proposal_link'))$b.="\n\nYour proposal: {{proposal_link}}";return $b;};
    return ['what'=>$what,'report'=>$rep,'proposal'=>$pp,'vars'=>$vars,'subject'=>tpl($sub,$vars),'email'=>tpl($add($em,false),$vars),'whatsapp'=>tpl($add($manual?str_ireplace(['I have attached','We have attached'],'Here is',$wa):$wa,$manual),$vars)];}
  // What would be sent to this business (nothing is sent)
  static function preview($lead,$o=[]){
    if(isset($o['proposal'])&&$o['proposal']!=='')$lead['proposal_id']=$o['proposal']==='auto'?-1:(int)$o['proposal'];
    $c=self::compose($lead,$o);$m=Proposal::match($lead);$w=[];$pp=$c['proposal'];
    if(!$lead['phone'])$w[]='No phone number – WhatsApp is not possible.';if(!$lead['email'])$w[]='No email address – email is not possible.';
    if($lead['email']&&!Mailer::ready())$w[]='Email is not set up yet (Settings → Messaging → Email).';
    if($lead['phone']&&WhatsApp::provider()==='manual')$w[]='WhatsApp is in manual mode: the message goes to “Ready to send”, where you send it with one tap.';
    if($lead['phone']&&WhatsApp::provider()==='cloud'&&setting('wa_template'))$w[]='WhatsApp sends your approved template “'.setting('wa_template').'” as first message; Meta does not allow free text there.';
    if($c['what']!=='proposal'&&!$c['report'])$w[]='No audit report yet – create it first.';
    if($c['what']==='proposal'&&!$pp)$w[]='No proposal chosen.';
    $fi=[];if(report_mode()!=='link'){if($c['what']!=='proposal'&&$c['report'])$fi[]='Audit report (PDF)';if($pp)$fi[]=$pp['name'].' (PDF)';}
    return ['what'=>$c['what'],'proposal'=>$pp,'why'=>$pp&&$m['p']&&(int)$m['p']['id']===(int)$pp['id']?$m['why']:'','best'=>$m['p'],'best_why'=>$m['why'],'subject'=>$c['subject'],'email'=>$c['email'],'whatsapp'=>$c['whatsapp'],'files'=>$fi,'warnings'=>$w];}
  // Send audit report and / or proposal to one or many businesses. $o: what, channels, prop_n / prop_w (choice for businesses without / with a website), design, texts (see compose), again, now
  static function pitch($ids,$o=[]){
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)$ids))));if(!$ids)throw new Exception('Select at least one business.');
    $ch=array_values(array_intersect((array)($o['channels']??['email','whatsapp']),['email','whatsapp']));if(!$ch)throw new Exception('Choose WhatsApp, email or both.');
    Proposal::choose($ids,$o['prop_n']??null,'website');Proposal::choose($ids,$o['prop_w']??null,'marketing');
    if(($o['design']??'')!=='')self::design($ids,$o['design']);
    $pl=['channels'=>$ch,'pick'=>1]+array_filter(array_intersect_key($o,array_flip(['what','subject','text','wa_text','email_text','tw','te','again'])),fn($v)=>is_scalar($v)&&trim((string)$v)!=='');
    [$in,$v]=DB::in($ids);$n=$no=$old=$empty=0;$hand=self::byHand($ch);
    foreach(DB::all("SELECT * FROM leads WHERE id IN ($in) ORDER BY position,id",$v) as $l){
      $can=(in_array('email',$ch,true)&&$l['email'])||(in_array('whatsapp',$ch,true)&&$l['phone']);if(!$can){$no++;continue;}
      if(empty($o['again'])&&!((in_array('email',$ch,true)&&$l['email']&&!in_array($l['email_status'],['sent','opened'],true))||(in_array('whatsapp',$ch,true)&&$l['phone']&&!in_array($l['wa_status'],['sent','delivered','read','manual'],true)))){$old++;continue;}
      $c=self::compose($l,$o);if($c['what']==='proposal'?!$c['proposal']:!$c['report']){$empty++;continue;}
      DB::update('leads',['abort_flag'=>0],'id=?',[$l['id']]);
      // By hand nothing has to be sent in the background: prepare the message at once
      if($hand)try{self::contact($l['id'],$pl+['force'=>1]);}catch(Throwable $e){stage($l['id'],$l['stage']);logmsg('Prepare message '.$l['id'].': '.$e->getMessage());$empty++;continue;}
      else self::schedule($l['id'],!empty($o['now'])||count($ids)===1,$pl);
      $n++;}
    Cron::spawn();$gap=(int)setting('send_gap','90');$man=WhatsApp::provider()==='manual'&&in_array('whatsapp',$ch,true);
    return ($hand&&$n?$n.' WhatsApp message'.($n>1?'s are':' is').' ready. Open each chat and press send.':($n?$n.' message'.($n>1?'s are':' is').' on the way'.($n>1&&$gap&&!$man?', one every '.$gap.' seconds':'').'.'.($man?' WhatsApp messages wait for you in “Ready to send”.':''):'Nothing was sent.'))
      .($no?' '.$no.' skipped: no phone or email for the chosen channel.':'').($old?' '.$old.' skipped: already contacted (tick “send again” to include them).':'').($empty?' '.$empty.' skipped: '.(($o['what']??'')==='proposal'?'no proposal chosen.':'no audit report yet.'):'');}
  // ---------- Ready to send: written now, sent by a person later ----------
  // Indian landlines have no WhatsApp; other countries cannot be checked by the number
  static function waOk($phone){$n=phone_norm($phone);return strlen($n)>=8&&(strpos($n,'91')!==0||strlen($n)!==12||(bool)preg_match('/^91[6-9]\d{9}$/',$n));}
  // Write the WhatsApp message and / or email of one business and keep both on the list. Sends nothing. $o as in compose() + channels, whatsapp_number, email_to
  // Returns [channel => 'ready' or the reason why not]
  // File with finished texts (from your AI tool): saves missing emails and social pages, own proposals, and puts the messages on the list. Sends nothing
  static function import($json){
    $j=json_decode((string)$json,true);$B=is_array($j)?($j['businesses']??null):null;if(!is_array($B)||!$B)throw new Exception('This is not a file with prepared messages.');if(count($B)>200)throw new Exception('Please import at most 200 businesses at once.');
    $ok=0;$miss=[];$S=fn($v,$n)=>is_string($v)?mb_substr(trim($v),0,$n):'';
    foreach($B as $b){$id=(int)(is_array($b)?($b['business_id']??0):0);$l=$id?DB::row('SELECT * FROM leads WHERE id=?',[$id]):null;
      try{if(!$l||!lead_ok($l))throw new Exception('not found');
        $em=strtolower($S($b['email']??'',190));if($em!==''&&!filter_var($em,FILTER_VALIDATE_EMAIL))$em='';if($em!==''&&!$l['email'])DB::update('leads',['email'=>$em],'id=?',[$id]);
        if(!empty($b['social_links'])&&is_array($b['social_links']))foreach($b['social_links'] as $u)try{Social::save($id,[$u]);}catch(Throwable $e){$miss[]=$l['name'].': '.$e->getMessage();}
        $wb=$S($b['website']??'',300);if($wb!==''&&!$l['website']&&preg_match('~^https?://[^\s"\'<>]+$~i',$wb))DB::update('leads',['website'=>$wb,'raw'=>je(['site_unlinked'=>1]+jd($l['raw']))],'id=?',[$id]); // found elsewhere, so the Google profile has no link to it
        $nt=$S($b['check_first']??'',400);if($nt!==''&&!DB::val("SELECT id FROM events WHERE lead_id=? AND type='note' AND message=? LIMIT 1",[$id,'Check first: '.$nt]))event($id,'note','Check first: '.$nt);
        if(($b['what']??'')==='none'){$none=($none??0)+1;continue;}
        if(!empty($b['proposal'])&&is_array($b['proposal'])){$p=Proposal::get(Proposal::saveOwn(DB::row('SELECT * FROM leads WHERE id=?',[$id]),$b['proposal'],$S($b['proposal_kind']??'',20)));
          if(strlen((string)ProposalView::web(DB::row('SELECT * FROM leads WHERE id=?',[$id]),$p))<500)throw new Exception('the proposal could not be drawn');}
        $r=self::prepare($id,array_filter(['what'=>$S($b['what']??'both',10),'wa_text'=>$S($b['whatsapp_text']??'',3000),'whatsapp_number'=>$S($b['whatsapp_number']??'',40),'email_to'=>$em,'subject'=>$S($b['email_subject']??'',250),'email_text'=>$S($b['email_text']??'',8000),'social_text'=>$S($b['social_text']??'',900)],fn($v)=>$v!==''));
        $n=count(array_keys($r,'ready',true));$ok+=$n;if(!$n)$miss[]=$l['name'].': '.implode(', ',array_unique($r));}
      catch(Throwable $e){$miss[]=($l['name']??'Business '.$id).': '.$e->getMessage();}}
    return ['ready'=>$ok,'businesses'=>count($B),'problems'=>$miss];}
  static function prepare($lid,$o=[]){
    $l=DB::row('SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.id=?',[$lid]);if(!$l)throw new Exception('This business does not exist.');
    $ch=array_intersect((array)($o['channels']??['whatsapp','email','social']),['whatsapp','email','social']);$c=self::compose($l,$o);$r=[];
    if($c['what']==='proposal'?!$c['proposal']:!$c['report'])throw new Exception($l['name'].': '.($c['what']==='proposal'?'no proposal yet.':'no audit report yet.'));
    if(in_array('whatsapp',$ch,true)){
      $to=trim((string)($o['whatsapp_number']??''))?:$l['phone'];
      if(in_array($l['wa_status'],['sent','delivered','read','manual'],true))$r['whatsapp']='already sent';
      elseif(!$to)$r['whatsapp']='no phone number';elseif(!self::waOk($to))$r['whatsapp']='landline number, no WhatsApp';
      else{$b=$c['whatsapp'];
        DB::q("DELETE FROM messages WHERE lead_id=? AND channel='whatsapp' AND direction='out' AND status='queued'",[$lid]);DB::insert('messages',['lead_id'=>$lid,'channel'=>'whatsapp','status'=>'queued','addr'=>mb_substr($to,0,40),'body'=>$b]);DB::update('leads',['wa_status'=>'queued'],'id=?',[$lid]);$r['whatsapp']='ready';}}
    if(in_array('email',$ch,true)){
      $to=strtolower(trim((string)($o['email_to']??''))?:(string)$l['email']);
      if(in_array($l['email_status'],['sent','opened'],true))$r['email']='already sent';
      elseif(!filter_var($to,FILTER_VALIDATE_EMAIL))$r['email']='no email address';
      else{DB::q("DELETE FROM drafts WHERE lead_id=? AND channel='email'",[$lid]);DB::insert('drafts',['lead_id'=>$lid,'channel'=>'email','addr'=>mb_substr($to,0,190),'subject'=>mb_substr(trim(preg_replace('/\s+/',' ',$c['subject'])),0,250),'body'=>$c['email'],'what'=>$c['what'],'proposal_id'=>$c['proposal']['id']??null]);$r['email']='ready';}}
    if(in_array('social',$ch,true)){
      if(!Social::of($l))$r['social']='no social media page known';
      elseif(DB::val("SELECT id FROM messages WHERE lead_id=? AND channel='social' AND direction='out' LIMIT 1",[$lid]))$r['social']='already sent';
      else{DB::q("DELETE FROM drafts WHERE lead_id=? AND channel='social'",[$lid]);DB::insert('drafts',['lead_id'=>$lid,'channel'=>'social','body'=>trim((string)($o['social_text']??''))!==''?tpl($o['social_text'],$c['vars']):$c['whatsapp'],'what'=>$c['what'],'proposal_id'=>$c['proposal']['id']??null]);$r['social']='ready';}}
    if(in_array('ready',$r,true))event($lid,'note','Messages prepared, nothing sent yet: '.implode(', ',array_keys($r,'ready',true)),'auto');
    return $r;}
  // Send one waiting email now, with its PDFs. The list keeps it when sending fails
  static function sendDraft($id){
    $d=DB::row("SELECT * FROM drafts WHERE id=? AND channel='email'",[(int)$id]);if(!$d)throw new Exception('This email is not on the list any more.');
    if(!Mailer::ready())throw new Exception('Email is not set up yet. Open Settings → Connections → Email.');
    // Two clicks must never send two emails
    if(!DB::q('UPDATE drafts SET busy_at=NOW() WHERE id=? AND (busy_at IS NULL OR busy_at<NOW()-INTERVAL 5 MINUTE)',[$d['id']])->rowCount())throw new Exception('This email is being sent right now.');
    $lid=(int)$d['lead_id'];
    try{
      $l=DB::row('SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.id=?',[$lid]);if(!$l)throw new Exception('This business does not exist any more.');
      $pp=$d['proposal_id']?Proposal::get($d['proposal_id']):null;$att=[];foreach(self::files($l,$d['what'],$pp) as $f)$att[$f['name']]=$f['path'];
      self::email($lid,$d['addr'],$d['subject'],$d['body'],$att);}
    catch(Throwable $e){DB::update('drafts',['busy_at'=>null,'error'=>mb_substr($e->getMessage(),0,390)],'id=?',[$d['id']]);throw $e;}
    DB::q('DELETE FROM drafts WHERE id=?',[$d['id']]);DB::update('leads',['email_status'=>'sent'],'id=?',[$lid]);
    event($lid,'sent','Email sent to '.$d['addr'].($att?' with '.pl(count($att),'PDF'):''),'email');
    if($pp)DB::q('UPDATE proposals SET sent=sent+1 WHERE id=?',[$pp['id']]);self::sentByHand($lid);return $d['addr'];}
  // After a message was sent by a person
  static function sentByHand($lid){
    $l=DB::row('SELECT * FROM leads WHERE id=?',[$lid]);if(!$l)return;
    if(!in_array($l['stage'],['opened','replied','won','lost'],true))stage($lid,'contacted');
    if($l['is_lead']&&$l['status']==='new')CRM::setStatus($lid,'contacted');}
  static function waiting(){return (int)DB::val("SELECT COUNT(*) FROM messages WHERE channel='whatsapp' AND direction='out' AND status='queued'")+(int)DB::val('SELECT COUNT(*) FROM drafts');}
  // WhatsApp without an API and no email: messages are only prepared
  static function byHand($ch){return $ch===['whatsapp']&&WhatsApp::provider()==='manual';}
  // Change the look of the latest report of these businesses (also for reports still to be written)
  static function design($ids,$k){
    if(!isset(ReportData::designs()[$k]))throw new Exception('Unknown report design.');[$in,$v]=DB::in($ids);
    DB::q("UPDATE leads SET report_design=? WHERE id IN ($in)",array_merge([$k],$v));
    DB::q("UPDATE reports SET pdf='',design=? WHERE lead_id IN ($in) AND design<>?",array_merge([$k],$v,[$k]));}
  static function contact($lid,$p=[]){
    $l=DB::row('SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.id=?',[$lid]);
    if(!$l)return;
    if($l['abort_flag'])throw new Aborted('Stopped by user');
    $limit=(int)setting('daily_limit','60');
    if($limit&&empty($p['force'])&&(int)DB::val("SELECT COUNT(DISTINCT lead_id) FROM messages WHERE direction='out' AND created_at>=CURDATE() AND created_at<CURDATE()+INTERVAL 1 DAY")>=$limit){
      // Tomorrow from 10:00, keeping the normal gap between two sends
      $ten=strtotime(date('Y-m-d 10:00:00',strtotime('+1 day')));$last=DB::val("SELECT MAX(run_after) FROM jobs WHERE type='contact' AND status='pending'");
      Queue::push('contact',$lid,$p,date('Y-m-d H:i:s',max($ten,$last&&strtotime($last)>=$ten?strtotime($last)+max(0,(int)setting('send_gap','90')):0)));
      event($lid,'scheduled','Daily sending limit reached – moved to tomorrow');return;}
    if(setting('skip_contacted')==='1'&&empty($p['force'])&&empty($p['again'])&&$l['source']==='maps'&&($o=DB::row("SELECT id,campaign_id FROM leads WHERE place_id=? AND id<>? AND (email_status IN ('sent','opened') OR wa_status IN ('sent','delivered','read','manual')) LIMIT 1",[$l['place_id'],$lid]))){
      stage($lid,'skipped','Skipped – already contacted in campaign #'.$o['campaign_id']);return;}
    stage($lid,'contacting');
    Queue::progress($lid,95,'Sending email & WhatsApp');
    $c=self::compose($l,$p);$pp=$c['proposal'];$vars=$c['vars'];$pick=!empty($p['pick']);$again=!empty($p['again'])||!empty($p['force']);
    if($c['what']==='proposal'&&!$pp)throw new Exception('No proposal chosen for this business');
    $files=!empty($p['channels'])&&self::byHand($p['channels'])?[]:self::files($l,$c['what'],$pp);$tx=$c['what']==='proposal'?'proposal':($pp?'report and proposal':'report');
    $ok=0;$err=[];
    $ch=$p['channels']??['email','whatsapp'];
    if(in_array('email',$ch,true)&&($pick||setting('send_email')==='1')&&$l['email']&&($again||!in_array($l['email_status'],['sent','opened'],true))){
      if(!Mailer::ready()){$err[]='Email: not set up';event($lid,'error','Email not sent – set up email in Settings → Email','email');}
      else try{
        $sub=$c['subject'];$text=$c['email'];
        $att=[];foreach($files as $f)$att[$f['name']]=$f['path'];
        self::email($lid,$l['email'],$sub,$text,$att);
        DB::update('leads',['email_status'=>'sent'],'id=?',[$lid]);
        DB::q("DELETE FROM drafts WHERE lead_id=? AND channel='email'",[$lid]);event($lid,'sent','Email sent to '.$l['email'].' ('.$tx.($att?', '.count($att).' PDF attached':', as link').')','email');$ok++;}
      catch(Throwable $e){DB::update('leads',['email_status'=>'failed'],'id=?',[$lid]);event($lid,'error','Email failed: '.$e->getMessage(),'email');$err[]='Email: '.$e->getMessage();}}
    if(in_array('whatsapp',$ch,true)&&($pick||setting('send_whatsapp')==='1')&&$l['phone']&&($again||!in_array($l['wa_status'],['sent','delivered','read','manual'],true))){
      $text=$c['whatsapp'];
      try{
        $id=WhatsApp::send($l['phone'],$text,$files,$vars,true);
        if($id==='manual'){DB::q("DELETE FROM messages WHERE lead_id=? AND channel='whatsapp' AND status='queued'",[$lid]);DB::insert('messages',['lead_id'=>$lid,'channel'=>'whatsapp','status'=>'queued','body'=>$text]);DB::update('leads',['wa_status'=>'queued'],'id=?',[$lid]);event($lid,'wa_manual','WhatsApp message with '.$tx.' is ready – open “Ready to send”','whatsapp');}
        else{DB::insert('messages',['lead_id'=>$lid,'channel'=>'whatsapp','status'=>'sent','ext_id'=>mb_substr($id,0,190),'body'=>$text]);DB::update('leads',['wa_status'=>'sent'],'id=?',[$lid]);event($lid,'sent','WhatsApp sent to '.phone_norm($l['phone']).' ('.$tx.')','whatsapp');$ok++;}}
      catch(Throwable $e){DB::update('leads',['wa_status'=>'failed'],'id=?',[$lid]);event($lid,'error','WhatsApp failed: '.$e->getMessage(),'whatsapp');$err[]='WhatsApp: '.$e->getMessage();}}
    DB::update('leads',['progress'=>100,'progress_msg'=>$ok?'Sent':'Done'],'id=?',[$lid]);
    if($ok&&$pp){DB::q('UPDATE proposals SET sent=sent+1 WHERE id=?',[$pp['id']]);if($l['is_lead']&&in_array($l['status'],['new','contacted','qualified'],true))CRM::setStatus($lid,'proposal');}
    $back=$c['report']?'report_ready':'new';
    $l2=DB::row('SELECT email_status,wa_status FROM leads WHERE id=?',[$lid]);
    if($ok||in_array($l2['email_status'],['sent','opened'],true)||in_array($l2['wa_status'],['sent','delivered','read','manual'],true))stage($lid,'contacted');
    elseif($l2['wa_status']==='queued')stage($lid,$back);
    elseif($err)throw new Exception(implode(' | ',$err));
    else stage($lid,$back,'No email or WhatsApp number available to contact');}
  // Send an email to a lead and keep it in the lead's conversation (Emails tab). $reply = message row being answered.
  static function email($lid,$to,$sub,$text,$att=[],$reply=null){
    $to=trim((string)$to);if(!filter_var($to,FILTER_VALIDATE_EMAIL))throw new Exception('“'.mb_substr($to,0,80).'” is not a valid email address.');$sub=trim(preg_replace('/[\r\n]+/',' ',(string)$sub));
    $tk=token(12);$dom=substr(strrchr(Mailer::from()?:'setu@localhost','@'),1)?:'localhost';$mid='<setu.'.$tk.'@'.$dom.'>';$hd=[];
    if($reply){$ref=trim(($reply['in_reply_to']?:'').' '.($reply['msg_id']?:''));if($reply['msg_id']){$hd['In-Reply-To']=$reply['msg_id'];$hd['References']=trim($ref);}}
    $sent=Mailer::send($to,$sub,Mailer::html($text,base_url('track.php?t='.$tk)),$text,$att,['msg_id'=>$mid,'headers'=>$hd]);
    // SMTP/PHP mail use our Message-ID; services return their own when they share it
    $msgId=Mailer::mode()==='api'?(preg_match('/^<[^>]+@[^>]+>$/',(string)$sent)?$sent:''):$mid;
    return DB::insert('messages',['lead_id'=>$lid,'channel'=>'email','direction'=>'out','status'=>'sent','ext_id'=>mb_substr((string)$sent,0,190),'msg_id'=>mb_substr($msgId,0,250),'in_reply_to'=>mb_substr((string)($reply['msg_id']??''),0,250),'addr'=>mb_substr(strtolower($to),0,190),'subject'=>mb_substr($sub,0,250),'body'=>$text,'token'=>$tk]);}
  // Pull new emails from the inbox; replies from leads land in their conversation (Emails tab)
  static function syncInbox(){
    if(!Mailer::imapOn())return 0;
    $n=0;
    foreach(Mailer::fetchNew() as $m)try{if(self::store($m))$n++;}catch(Throwable $e){logmsg('Inbox message from '.$m['from'].': '.$e->getMessage());}
    Settings::set('imap_last',time());
    return $n;}
  // Save one received email in the matching lead's conversation; returns the lead id (0 = not from a lead, ignored)
  static function store($m){
    $mine=strtolower(Mailer::from());
    if($m['from']===''||$m['from']===$mine||$m['auto']&&!$m['in_reply_to'])return 0;
    if($m['msg_id']!==''&&DB::val("SELECT id FROM messages WHERE channel='email' AND direction='in' AND msg_id=?",[$m['msg_id']]))return 0;
    // Which lead: the conversation it answers, else the sender's address
    $lid=0;$ids=array_values(array_filter(preg_split('/\s+/',$m['in_reply_to'].' '.$m['references'])));
    if($ids){$in=implode(',',array_fill(0,count($ids),'?'));$lid=(int)DB::val("SELECT lead_id FROM messages WHERE channel='email' AND msg_id IN ($in) ORDER BY id DESC LIMIT 1",$ids);}
    if(!$lid)$lid=(int)DB::val('SELECT id FROM leads WHERE LOWER(email)=? ORDER BY is_lead DESC,last_activity DESC LIMIT 1',[$m['from']]);
    if(!$lid)return 0;
    DB::insert('messages',['lead_id'=>$lid,'channel'=>'email','direction'=>'in','status'=>'received','msg_id'=>mb_substr($m['msg_id'],0,250),'in_reply_to'=>mb_substr($m['in_reply_to'],0,250),'addr'=>mb_substr($m['from'],0,190),'subject'=>mb_substr($m['subject'],0,250),'body'=>$m['text'],'is_read'=>0,'created_at'=>$m['date']]);
    // Bounces and out-of-office answers are shown in the conversation but are not replies from a person
    if(!empty($m['bounce'])){
      if($ids)DB::q("UPDATE messages SET status='failed' WHERE channel='email' AND direction='out' AND msg_id IN ($in)",$ids);
      DB::q("UPDATE leads SET email_status='failed' WHERE id=? AND email_status='sent'",[$lid]);
      event($lid,'error','Email could not be delivered (returned by the mail server)','email');return $lid;}
    if($m['auto']){event($lid,'note','Automatic reply received: '.mb_strimwidth($m['subject'],0,120,'…'),'email');return $lid;}
    $was=DB::val('SELECT replied_at FROM leads WHERE id=?',[$lid]);
    self::markReplied($lid,'email',$m['text']);
    if($was)event($lid,'replied','New email: '.mb_strimwidth($m['subject'],0,120,'…'),'email');
    return $lid;}
  static function markReplied($lid,$via,$msg=''){
    $l=DB::row('SELECT replied_at FROM leads WHERE id=?',[$lid]);
    if(!$l)return;
    // Another reply later on: running automations still have to stop
    if($l['replied_at']){DB::update('leads',['replied_at'=>date('Y-m-d H:i:s')],'id=?',[$lid]);if($via!=='email')event($lid,'replied','Replied via '.$via.($msg?': '.mb_substr($msg,0,300):''),$via);Automation::onReply($lid);return;}
    DB::update('leads',['replied_at'=>date('Y-m-d H:i:s'),'replied_via'=>$via,'stage'=>'replied'],'id=?',[$lid]);
    event($lid,'replied','Replied via '.$via.($msg?': '.mb_substr($msg,0,300):''),$via);
    if(setting('promote_on_reply')==='1')self::promote($lid,'contacted');
    Automation::onReply($lid);
    Automation::fire('replied',$lid);}
  // Move a scraped business into the CRM Leads list
  static function promote($lid,$status='new'){
    $l=DB::row('SELECT is_lead,status FROM leads WHERE id=?',[$lid]);
    if(!$l)return;
    if($l['is_lead']){if($status==='won'&&$l['status']!=='won')CRM::setStatus($lid,'won');return;}
    DB::update('leads',['is_lead'=>1,'status'=>$status,'lead_at'=>date('Y-m-d H:i:s')],'id=?',[$lid]);
    event($lid,'stage','Moved to Leads ('.(crm_statuses()[$status][0]??$status).')');
    Automation::fire('lead_created',$lid);
    if($status!=='new')Automation::fire('status_changed',$lid,['status'=>$status]);}
  static function checkReplies(){return self::syncInbox();}}
