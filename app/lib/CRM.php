<?php
// CRM leads: manual entry, captured leads (forms/ads/webhooks), statuses, custom fields
final class CRM{
  const CORE=['name','contact_name','email','phone','alt_phone','website','address','city','category','service','deal_value','message','tags','follow_up_at'];
  const TYPES=['text','textarea','number','date','select','checkbox','email','phone','url'];
  static function fields(){static $f=null;return $f??=DB::all('SELECT * FROM fields ORDER BY sort,id');}
  const ALIAS=['name'=>['company','company_name','business','business_name','organisation','organization','firm','shop_name'],'contact_name'=>['name','full_name','fullname','your_name','first_name','contact','contact_name','customer_name','person','contact_person'],'email'=>['email','email_address','e_mail','your_email','mail','work_email'],'phone'=>['phone','phone_number','mobile','mobile_number','contact_number','whatsapp','whatsapp_number','tel','telephone','your_phone','number','work_phone','phone_no','mobile_no'],'alt_phone'=>['alt_phone','alternate_phone','phone_2','landline'],'city'=>['city','location','town'],'address'=>['address','street_address','full_address'],'website'=>['website','url','site','web','website_url'],'service'=>['service','services','interested_in','product','requirement_type','enquiry_for','subject','select_service'],'message'=>['message','your_message','comments','comment','query','enquiry','details','description','notes','requirement'],'deal_value'=>['budget','deal_value','amount','value']];
  // Form-tool metadata that should not become lead fields
  const META=['page_url','user_agent','remote_ip','powered_by','referrer','referer','form_id','form_name','queried_id','g_recaptcha_response','_csrf','k','redirect','_hp','submit','action','nonce','wpnonce','hp','csrf','wp_http_referer'];
  // Column sizes: longer values are shortened instead of losing the whole enquiry
  const MAX=['name'=>250,'contact_name'=>190,'email'=>190,'phone'=>40,'alt_phone'=>40,'website'=>500,'address'=>500,'city'=>120,'category'=>190,'service'=>190,'tags'=>490,'message'=>15000];
  // Never stored: logins and card data from forms the site script may also see
  const SECRET='/password|passwd|(^|_)(pass|pwd|cvv|cvc|otp|pin)(_|$)|card_?(no|num)|credit_?card/';
  // Hindi/Marathi form labels
  const LOCAL=['नाम'=>'contact_name','नाव'=>'contact_name','फोन'=>'phone','फ़ोन'=>'phone','मोबाइल'=>'phone','मोबाईल'=>'phone','ईमेल'=>'email','संदेश'=>'message','शहर'=>'city','कंपनी'=>'name','पता'=>'address','पत्ता'=>'address'];
  static $merged=false; // true when create() added to an existing lead
  static function key($k){$k=trim((string)$k);$n=trim(strtolower(preg_replace('/[^a-z0-9]+/i','_',$k)),'_');return $n===''&&preg_match('/\p{L}/u',$k)?'field_'.substr(md5($k),0,6):$n;}
  // Which Setu field an incoming key fills automatically ('' = saved in notes)
  static function auto($nk){if(!in_array($nk,self::CORE,true))foreach(self::fields() as $f)if($f['fkey']===$nk)return 'cf:'.$f['fkey'];foreach(self::ALIAS as $f=>$alts)if(in_array($nk,$alts,true))return $f;if(preg_match('/(^|_)(last_name|surname|first|last)$/',$nk))return 'contact_name';
    // Loose match for labels like "Your mobile number" or "Which service?"
    foreach(['email'=>'email','mail'=>'email','phone'=>'phone','mobile'=>'phone','whatsapp'=>'phone','contact_no'=>'phone','company'=>'name','business'=>'name','budget'=>'deal_value','service'=>'service','city'=>'city','address'=>'address','website'=>'website','message'=>'message','requirement'=>'message','enquiry'=>'message','name'=>'contact_name'] as $w=>$f)if(strpos($nk,$w)!==false){
      // "Campaign name", "ad_name" … are not the person's name
      if($w==='name'&&preg_match('/^(username$|(ad|ads|adset|ad_set|adgroup|campaign|form|page|utm|product|file|platform|event|source)_)/',$nk))return '';
      return $f;}
    return '';}
  // Flatten payloads from Elementor (simple + "Advanced data"), nested JSON etc. Returns [fields, labels, meta]
  static function flatten($in){
    $lab=[];$meta=[];
    if(isset($in['fields'])&&is_array($in['fields'])){
      $f=[];foreach($in['fields'] as $k=>$x){
        if(is_array($x)&&array_key_exists('value',$x)){$id=self::key($x['id']??$k);$f[$id]=$x['value'];$lab[$id]=$x['title']??$id;}
        else{$id=self::key($k);$f[$id]=$x;$lab[$id]=(string)$k;}}
      foreach((array)($in['meta']??[]) as $k=>$x)$meta[self::key($k)]=is_array($x)?($x['value']??''):$x;
      if(isset($in['form']['name']))$meta['form_name']=$in['form']['name'];
      $in=$f+array_diff_key($in,['fields'=>1,'meta'=>1,'form'=>1]);}
    $out=[];
    // Any depth, e.g. WPForms: wpforms[fields][1][first]
    $walk=function($in,$px,$lp,$deep)use(&$walk,&$out,&$lab){
      foreach($in as $k=>$v){
        $nk=self::key($k);if($nk==='')continue;$id=$px.$nk;
        if(is_array($v)){
          $list=array_keys($v)===range(0,count($v)-1)&&$v;$box=in_array($nk,['form_fields','fields','data','lead','contact','input','form','wpforms'],true);
          if($deep<5&&$v&&(!$list||($box&&$deep))){$walk($v,$box?$px:$id.'_',$box?$lp:$lp.$k.' › ',$deep+1);continue;}
          $v=implode(', ',array_map('strval',array_filter($v,'is_scalar')));}
        if(preg_match(self::SECRET,$id)||isset($out[$id])&&trim((string)$v)==='')continue;
        $out[$id]=$v;$lab[$id]??=$lp.$k;}};
    $walk($in,'','',0);
    $pw=isset($out['powered_by']);
    foreach($out as $k=>$v)if(in_array($k,self::META,true)||($pw&&in_array($k,['date','time'],true))){$meta[$k]=$v;unset($out[$k]);}
    return [$out,$lab,$meta];}
  // Map incoming keys to Setu fields. $map = [incoming_key => setu_field | 'cf:key' | 'message' | 'ignore'] overrides automatic detection
  static function normalize($in,$map=[]){
    [$in,$lab]=self::flatten($in);
    $out=[];$rest=[];$custom=[];
    foreach($in as $nk=>$v){
      $v=trim((string)$v);if($v==='')continue;
      $t=$map[$nk]??'';if($t==='')$t=self::auto($nk);if($t===''&&isset($lab[$nk])){$t=self::auto(self::key($lab[$nk]));if($t==='')foreach(self::LOCAL as $w=>$f)if(mb_strpos($lab[$nk],$w)!==false){$t=$f;break;}}
      // Fields that only have a number as name: recognise email and phone by their value
      if($t===''&&preg_match('/^(field_?)?\d+$/',$nk))$t=filter_var($v,FILTER_VALIDATE_EMAIL)?'email':(preg_match('/^\+?[\d\s().-]{8,18}$/',$v)&&strlen(preg_replace('/\D/','',$v))>=8?'phone':'');
      if($t==='website'&&strpos($v,'.')===false)$t=''; // "Do you have a website?" – "No"
      if($t==='ignore')continue;
      if(strncmp($t,'cf:',3)===0){$custom[substr($t,3)]=$v;if(in_array($nk,self::ALIAS['deal_value'],true)&&!isset($out['deal_value']))$out['deal_value']=$v;continue;}
      if($t==='message'&&isset($out['message'])){$rest[$nk]=$v;continue;}
      if($t!==''&&in_array($t,self::CORE,true)||$t==='message'){if(isset($out[$t])&&($t==='address'||$t==='contact_name'&&preg_match('/(last|last_name|surname)$/',$nk)))$out[$t].=' '.$v;elseif(!isset($out[$t]))$out[$t]=$v;else $rest[$nk]=$v;continue;}
      $rest[$nk]=$v;}
    return [$out,$custom,$rest];}
  // First amount in a text: "₹50,000 - ₹1,00,000" → 50000, "Rs. 2 lakh" → 200000
  static function money($v){
    if(!preg_match('/(\d[\d,]*(?:\.\d+)?)\s*(k\b|lakhs?|lacs?|crores?|cr\b)?/iu',(string)$v,$m))return null;
    $n=(float)str_replace(',','',$m[1]);$u=strtolower($m[2]??'');
    // "10-15 lakh": the unit stands only after the second number
    if($u===''&&$n<1000&&preg_match('/^\D*[\d.,]+\s*(?:-|–|to)\s*\D{0,4}[\d.,]+\s*(k\b|lakhs?|lacs?|crores?|cr\b)/iu',(string)$v,$x))$u=strtolower($x[1]);
    $n*=$u===''?1:($u[0]==='k'?1000:($u[0]==='l'?100000:10000000));
    return $n>0?min($n,9999999999.99):null;}
  static function when($v){
    $v=trim((string)$v);if($v==='')return null;
    if(preg_match('~^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})(.*)$~',$v,$m)&&checkdate((int)$m[2],(int)$m[1],(int)$m[3]))$v=$m[3].'-'.$m[2].'-'.$m[1].$m[4];
    $t=strtotime($v);return $t&&$t>0?date('Y-m-d H:i:s',$t):null;}
  private static function tail($ph){return substr(preg_replace('/\D/','',(string)$ph),-10);}
  // A lead of the last 30 days with the same email or phone
  static function findDup($email,$ph){
    $email=strtolower(trim((string)$email));$tail=self::tail($ph);
    $w=[];$a=[];if($email!==''){$w[]='LOWER(email)=?';$a[]=$email;}
    if(strlen($tail)>=6){$w[]="RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),'(',''),')',''),'.',''),10)=?";$a[]=$tail;}
    return $w?DB::row('SELECT * FROM leads WHERE is_lead=1 AND created_at>NOW()-INTERVAL 30 DAY AND ('.implode(' OR ',$w).') ORDER BY id DESC LIMIT 1',$a):null;}
  // Create (or merge into a recent duplicate) a CRM lead. Returns lead id. $set = extra columns (assigned_to, notes)
  static function create($d,$source='manual',$detail='',$custom=[],$extra=[],$set=[]){
    self::$merged=false;
    $d=array_intersect_key($d,array_flip(self::CORE));
    // Public forms: names are used in emails and WhatsApp messages ("Hi …"), so they may not carry links or line breaks (nobody can use Setu to send their own links)
    if(in_array($source,['website','webhook','booking','facebook','google'],true))foreach(['name','contact_name','service','city','category'] as $k)if(isset($d[$k]))$d[$k]=trim(preg_replace(['~\S*(?:://|\bwww\.)\S*~iu','/[\s\x00-\x1f]+/u'],' ',(string)$d[$k])??'');
    $d['name']=trim($d['name']??'')?:trim($d['contact_name']??'')?:'Unnamed lead';
    if(isset($d['deal_value'])){
      $raw=trim((string)$d['deal_value']);$d['deal_value']=self::money($raw);
      if($raw!==''&&!preg_match('~^[₹$€£\s]*[\d,]+(\.\d+)?(\s*/-)?$~u',$raw))$d['message']=trim(($d['message']??'')."\nBudget: ".$raw);}
    if(isset($d['follow_up_at'])&&!($d['follow_up_at']=self::when($d['follow_up_at'])))unset($d['follow_up_at']);
    foreach(self::MAX as $k=>$n)if(isset($d[$k]))$d[$k]=mb_substr((string)$d[$k],0,$n);
    $email=strtolower(trim($d['email']??''));$ph=$d['phone']??'';$tags=[];
    if($extra)$custom['_extra']=$extra;
    // The same form sent twice at once must not become two leads
    $lock=$email||$ph?'setu-l-'.md5(ROOT.self::tail($ph).($ph?'':$email)):'';
    if($lock)DB::val('SELECT GET_LOCK(?,10)',[$lock]);
    try{
      $dup=self::findDup($email,$ph);
      if($dup){
        self::$merged=true;$id=(int)$dup['id'];
        $u=array_filter($d,fn($v)=>$v!==''&&$v!==null);unset($u['name']);
        // Contact details already known are kept; only gaps are filled
        foreach(['contact_name','email','phone','alt_phone','website','address','city','category'] as $k)if(trim((string)$dup[$k])!=='')unset($u[$k]);
        if(!empty($d['message']))$u['message']=mb_strcut(trim(($dup['message']?$dup['message']."\n---\n":'').$d['message']),0,60000);
        $sp=fn($s)=>array_values(array_filter(array_map('trim',explode(',',(string)$s)),'strlen'));
        $tags=array_diff($sp($d['tags']??''),$sp($dup['tags']));if($tags)$u['tags']=mb_substr(implode(', ',array_merge($sp($dup['tags']),$tags)),0,490);else unset($u['tags']);
        if(trim($set['notes']??'')!=='')$u['notes']=mb_strcut(trim($dup['notes']."\n".$set['notes']),0,60000);
        if(!empty($set['assigned_to'])&&!$dup['assigned_to'])$u['assigned_to']=$set['assigned_to'];
        DB::update('leads',$u+['custom'=>je(array_filter($custom,fn($v)=>$v!==''&&$v!==null)+jd($dup['custom']))],'id=?',[$id]);}
      else{
        $id=DB::insert('leads',$d+$set+['industry_id'=>Industry::find($d['category']??'')['id']??null,'campaign_id'=>0,'place_id'=>'crm-'.token(8),'is_lead'=>1,'source'=>$source,'source_detail'=>mb_substr($detail,0,180),'status'=>'new','stage'=>'new','custom'=>$custom?je($custom):null,'token'=>token(16),'lead_at'=>date('Y-m-d H:i:s'),'last_activity'=>date('Y-m-d H:i:s'),'phone_source'=>$ph?'form':'']);
        $tags=array_filter(array_map('trim',explode(',',$d['tags']??'')),'strlen');}}
    finally{if($lock)DB::val('SELECT RELEASE_LOCK(?)',[$lock]);}
    if(self::$merged)event($id,'enriched','New enquiry received again via '.(lead_sources()[$source][0]??$source).($detail?' ('.$detail.')':''),$source);
    else{event($id,'found','New lead from '.(lead_sources()[$source][0]??$source).($detail?' · '.$detail:''),$source);Automation::fire('lead_created',$id);}
    foreach($tags as $tg)Automation::fire('tag_added',$id,['tag'=>$tg]);
    return $id;}
  static function setStatus($id,$st,$note=''){
    if(!isset(crm_statuses()[$st]))return;
    $l=DB::row('SELECT status,stage FROM leads WHERE id=?',[$id]);
    if(!$l||$l['status']===$st)return;
    $u=['status'=>$st,'is_lead'=>1];
    if($st==='won')$u['stage']='won';
    if($st==='lost'&&$l['stage']!=='won')$u['stage']='lost';
    DB::update('leads',$u,'id=?',[$id]);
    event($id,'stage','Status: '.(crm_statuses()[$l['status']][0]??$l['status']).' → '.(crm_statuses()[$st][0]??$st).($note?' · '.$note:''));
    Automation::fire('status_changed',$id,['status'=>$st]);}
  static function addTag($id,$tag){
    $tag=trim(str_replace(',','',$tag));if($tag==='')return;
    $t=array_filter(array_map('trim',explode(',',(string)DB::val('SELECT tags FROM leads WHERE id=?',[$id]))));
    if(in_array($tag,$t,true))return;
    $t[]=$tag;DB::update('leads',['tags'=>mb_substr(implode(', ',$t),0,490)],'id=?',[$id]);
    event($id,'note','Tag added: '.$tag);
    Automation::fire('tag_added',$id,['tag'=>$tag]);}
  // Form control for a custom field
  static function input($f,$v=''){
    $n='cf['.e($f['fkey']).']';$req=$f['required']?' required':'';
    switch($f['type']){
      case 'textarea':return '<textarea name="'.$n.'" rows="2"'.$req.'>'.e($v).'</textarea>';
      case 'select':$o='<select name="'.$n.'"'.$req.'><option value="">—</option>';foreach(array_filter(array_map('trim',explode("\n",(string)$f['options']))) as $x)$o.='<option '.($x===$v?'selected':'').'>'.e($x).'</option>';return $o.'</select>';
      case 'checkbox':return '<span class="chk"><input type="hidden" name="'.$n.'" value=""><input type="checkbox" name="'.$n.'" value="Yes" '.($v?'checked':'').'> Yes</span>';
      default:$t=['number'=>'number','date'=>'date','email'=>'email','phone'=>'tel','url'=>'url'][$f['type']]??'text';return '<input type="'.$t.'" name="'.$n.'" value="'.e($v).'"'.$req.'>';}}
  static function saveCustom($id,$in){
    $c=jd(DB::val('SELECT custom FROM leads WHERE id=?',[$id]));
    foreach(self::fields() as $f)if(array_key_exists($f['fkey'],$in))$c[$f['fkey']]=mb_substr(trim((string)$in[$f['fkey']]),0,2000);
    DB::update('leads',['custom'=>je($c)],'id=?',[$id]);}
  // CSV import with header row. Returns [imported, merged into existing leads, skipped row numbers]
  static function import($file){
    @set_time_limit(0);
    $s=(string)file_get_contents($file);
    // Excel saves "Unicode text" as UTF-16 and plain CSV in the Windows code page
    if(strncmp($s,"\xFF\xFE",2)===0||strncmp($s,"\xFE\xFF",2)===0)$s=mb_convert_encoding(substr($s,2),'UTF-8',$s[0]==="\xFF"?'UTF-16LE':'UTF-16BE');
    elseif(!mb_check_encoding($s,'UTF-8'))$s=mb_convert_encoding($s,'UTF-8','Windows-1252');
    $s=preg_replace('/^\xEF\xBB\xBF/','',$s);
    $l1=strtok($s,"\r\n");if($l1===false)throw new Exception('Empty CSV');
    $sep=',';foreach([';',"\t",'|'] as $x)if(substr_count($l1,$x)>substr_count($l1,$sep))$sep=$x;
    $fh=fopen('php://temp','w+');fwrite($fh,str_replace(["\r\n","\r"],"\n",$s));rewind($fh);unset($s);
    $head=fgetcsv($fh,0,$sep,'"','');
    // "Name" is the business when the file also has a contact column (as in Setu's own export)
    $hk=array_map([self::class,'key'],$head);$map=in_array('name',$hk,true)&&array_intersect($hk,array_diff(self::ALIAS['contact_name'],['name']))?['name'=>'name']:[];
    $n=$m=0;$bad=[];$no=1;
    while(($row=fgetcsv($fh,0,$sep,'"',''))!==false){
      $no++;
      if(count(array_filter($row,fn($v)=>trim((string)$v)!==''))===0)continue;
      try{
        $in=[];foreach($head as $i=>$h){$v=(string)($row[$i]??'');$in[$h]=preg_match("/^'[=+@-]/",$v)?substr($v,1):$v;} // ' = Setu's own export protection
        [$d,$c,$rest]=self::normalize($in,$map);
        foreach($in as $h=>$v){$k=self::key($h);$k=['follow_up'=>'follow_up_at','next_follow_up'=>'follow_up_at'][$k]??$k;if(in_array($k,self::CORE,true)&&trim($v)!==''){if(!isset($d[$k]))$d[$k]=$v;if(($rest[self::key($h)]??null)===trim($v)&&$d[$k]===$v)unset($rest[self::key($h)]);}}
        if($rest)$d['message']=trim(($d['message']??'')."\n".implode("\n",array_map(fn($k,$v)=>"$k: $v",array_keys($rest),$rest)));
        self::create($d,'import','CSV '.date('d M Y'),$c);self::$merged?$m++:$n++;}
      catch(Throwable $e){$bad[]=$no;logmsg('CSV row '.$no.': '.$e->getMessage());}}
    fclose($fh);return [$n,$m,$bad];}}
