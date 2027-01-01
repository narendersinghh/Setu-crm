<?php
// Industries group businesses (Google category → industry) and hold the proposals written for them
final class Industry{
  // Words too general to decide an industry on their own: "Pet store" becomes its own industry instead of "Shop"
  const GENERIC=['shop','store','showroom','repair','cleaning','consultant','classes','training','institute','academy','supplier','manufacturer','developer','builder','property','industrial','engineering','factory','wholesaler','wholesale','distributor','exporter','contractor','construction','insurance','loan','financial','housing','hardware','gift','doctor','clinic','school','college','security services','swimming','bar','villa','steel','plastic','textile','chemical','packaging','machinery','printing'];
  // Google categories that say nothing about the business
  const EMPTY=['','establishment','point of interest','store','shop','service','services','business','company','local business','corporate office','premise','food','health','finance','general contractor'];
  private static $all=null;
  static function all(){return self::$all??=DB::all('SELECT * FROM industries ORDER BY name');}
  static function get($id){foreach(self::all() as $i)if((int)$i['id']===(int)$id)return $i;return null;}
  private static function norm($s){return trim(preg_replace('/\s+/u',' ',str_replace('_',' ',mb_strtolower((string)$s))));}
  static function words($s){return array_values(array_unique(array_filter(array_map([self::class,'norm'],preg_split('/[,\n]+/',(string)$s)),'strlen')));}
  // Industry of a Google category: same name, an exact word, or the longest specific word inside it
  static function find($cat){
    $t=self::norm($cat);if($t==='')return null;$best=null;$len=0;
    foreach(self::all() as $i){
      if(self::norm($i['name'])===$t)return $i;
      foreach(array_merge(self::words($i['keywords']),[self::norm($i['name'])]) as $w){
        if($w===$t)$n=1000;elseif(in_array($w,self::GENERIC,true)||!preg_match('/(?<![\p{L}\p{N}])'.preg_quote($w,'/').'(s|es)?(?![\p{L}\p{N}])/u',$t))continue;else $n=mb_strlen($w);
        if($n>$len){$best=$i;$len=$n;}}}
    return $best;}
  // Id of the industry of a fetched business; a category Setu does not know yet becomes a new industry
  static function detect($cat,$keyword=''){
    $c=self::norm($cat);if(in_array($c,self::EMPTY,true)){$c=self::norm($keyword);if($c===''||in_array($c,self::EMPTY,true))return null;$cat=$keyword;}
    if($i=self::find($cat))return (int)$i['id'];
    $id=self::add($cat,$c,1);
    if($id&&setting('auto_proposals','0')==='1')try{Proposal::aiStart(['kind'=>'website','industry_id'=>$id]);}catch(Throwable $e){logmsg('Proposal for new industry: '.$e->getMessage());}
    return $id;}
  // Add an industry, or give the existing one with this name. $words decide which businesses belong to it
  static function add($name,$words='',$auto=0){
    $name=trim(preg_replace('/\s+/u',' ',str_replace('_',' ',strip_tags((string)$name))));if($name==='')return null;
    $name=mb_substr(mb_strtoupper(mb_substr($name,0,1)).mb_substr($name,1),0,110);
    DB::q('INSERT IGNORE INTO industries (name,keywords,auto) VALUES (?,?,?)',[$name,'',$auto?1:0]);
    $id=(int)DB::val('SELECT id FROM industries WHERE name=?',[$name]);self::$all=null;
    self::learn($id,self::norm($name).','.$words);return $id;}
  // Add matching words (words of another industry are left alone), then move businesses of automatic industries that now fit better
  static function learn($id,$words){
    $i=self::get($id);if(!$i)return;$taken=[];foreach(self::all() as $x)if((int)$x['id']!==(int)$id&&(!$x['auto']||self::hasProposal($x['id'])))$taken=array_merge($taken,self::words($x['keywords']),[self::norm($x['name'])]);
    $w=self::words($i['keywords']);foreach(array_diff(self::words($words),$taken) as $x)if(mb_strlen(implode(', ',$w).$x)<1450)$w[]=$x;
    self::save($id,$i['name'],implode(', ',array_unique($w)));}
  static function save($id,$name,$words){
    $w=self::words($words);DB::update('industries',['name'=>mb_substr(trim($name),0,110),'keywords'=>mb_substr(implode(', ',$w),0,1490)],'id=?',[(int)$id]);self::$all=null;
    if(!$w)return;$v=array_slice($w,0,200);$in=implode(',',array_fill(0,count($v),'?'));
    DB::q("UPDATE leads l LEFT JOIN industries i ON i.id=l.industry_id SET l.industry_id=? WHERE l.category IN ($in) AND (l.industry_id IS NULL OR (i.auto=1 AND i.id<>? AND NOT EXISTS(SELECT 1 FROM proposals p WHERE p.industry_id=i.id)))",array_merge([(int)$id],$v,[(int)$id]));
    // An automatic industry with one of these names is now part of this one
    DB::q("DELETE FROM industries WHERE auto=1 AND name IN ($in) AND id<>? AND NOT EXISTS(SELECT 1 FROM leads l WHERE l.industry_id=industries.id) AND NOT EXISTS(SELECT 1 FROM proposals p WHERE p.industry_id=industries.id)",array_merge($v,[(int)$id]));self::$all=null;}
  static function hasProposal($id,$kind=''){return (bool)DB::val('SELECT id FROM proposals WHERE lead_id IS NULL AND industry_id=?'.($kind?' AND kind=?':'').' LIMIT 1',$kind?[(int)$id,$kind]:[(int)$id]);}
  // Move everything of one industry into another
  static function merge($from,$to){
    $a=self::get($from);$b=self::get($to);if(!$a||!$b||$a['id']===$b['id'])throw new Exception('Choose another industry to merge into.');
    DB::q('UPDATE leads SET industry_id=? WHERE industry_id=?',[$b['id'],$a['id']]);DB::q('UPDATE proposals SET industry_id=? WHERE industry_id=?',[$b['id'],$a['id']]);
    // Prices: the industry you keep wins, its empty fields take over the other one's
    $pr=[];foreach(['price','yearly','customer_value'] as $k)if($b[$k]===null&&$a[$k]!==null)$pr[$k]=$a[$k];if($pr)DB::update('industries',$pr,'id=?',[$b['id']]);
    DB::q('DELETE FROM industries WHERE id=?',[$a['id']]);self::$all=null;
    self::learn($b['id'],$a['name'].','.$a['keywords']);}
  static function delete($id){DB::q('UPDATE leads SET industry_id=NULL WHERE industry_id=?',[(int)$id]);DB::q('UPDATE proposals SET industry_id=NULL WHERE industry_id=?',[(int)$id]);DB::q('DELETE FROM industries WHERE id=?',[(int)$id]);self::$all=null;}
  // Numbers for the industries page
  static function stats($cid=0){
    return DB::all("SELECT i.*,COUNT(l.id) n,COALESCE(SUM(l.website=''),0) nw,(SELECT COUNT(*) FROM proposals p WHERE p.industry_id=i.id AND p.lead_id IS NULL AND p.kind='website' AND p.status='') pw,(SELECT COUNT(*) FROM proposals p WHERE p.industry_id=i.id AND p.lead_id IS NULL AND p.kind='marketing' AND p.status='') pm,(SELECT GROUP_CONCAT(p.id) FROM proposals p WHERE p.industry_id=i.id AND p.lead_id IS NULL AND p.status='writing') wr FROM industries i ".($cid?'':'LEFT ')."JOIN leads l ON l.industry_id=i.id AND l.source='maps'".($cid?' AND l.campaign_id='.(int)$cid:'').' GROUP BY i.id ORDER BY n DESC,i.name');}
  // First start: industries of the ready-made proposals, then the categories already in your data
  static function install(){
    foreach(DB::all("SELECT id,industry,keywords FROM proposals WHERE kind='website' AND lead_id IS NULL AND industry<>'' AND is_default=0 ORDER BY id") as $p)DB::update('proposals',['industry_id'=>self::add($p['industry'],$p['keywords'])],'id=?',[$p['id']]);
    foreach(DB::all("SELECT DISTINCT category FROM leads WHERE category<>'' AND industry_id IS NULL LIMIT 3000") as $r)if($id=self::detect($r['category']))DB::q('UPDATE leads SET industry_id=? WHERE category=? AND industry_id IS NULL',[$id,$r['category']]);}}
