<?php
// One prepared data set for every report design: clean values, plain language, nothing missing. Texts are NOT escaped – a design escapes them with e().
final class ReportData{
  // key => [name, description, class]. Each class has: const PAPER='portrait'|'landscape'; static web(array $v):string and static pdf(array $v):string (complete HTML documents)
  static function designs(){return PrivateDesign::reports()+array_filter([
    'bold'=>['Bold & clear','One strong idea per page: large type, simple icons and charts. Good for every business.','DesignBold'],
    'classic'=>['Classic slides','Landscape presentation. Good for calls and screen sharing.',null],
    'magazine'=>['Magazine','Elegant editorial pages with large type and calm spacing. Good for premium clients.','DesignMagazine'],
    'dashboard'=>['Scorecard','Colourful infographic: scores, charts and quick facts at a glance.','DesignDashboard'],
    'simple'=>['Simple & friendly','Short, big and easy to read on a phone. Good for WhatsApp and busy shop owners.','DesignSimple'],
  ],fn($d)=>!$d[2]||class_exists($d[2]));}
  static function design($k=''){$d=self::designs();return isset($d[$k])?$k:(isset($d[setting('report_design','classic')])?setting('report_design','classic'):'classic');}
  // Plain names for the technical checks: audit label => [short name, what it means for the business when it is not right]
  const PLAIN=['Website link on Google'=>['Website link on Google works','People who click your website on Google see an error, although your website works.'],'Website is reachable'=>['Website opens','Visitors or our check could not open the website normally.'],'Secure HTTPS (SSL)'=>['Secure website (padlock)','Browsers warn visitors that the site is not secure.'],'SSL certificate validity'=>['Security certificate up to date','The security certificate is about to end or has ended.'],'HTTP → HTTPS redirect'=>['Always opens the secure version','Some visitors still land on the unsafe version.'],'Mixed content'=>['All parts load securely','Some pictures or files load in an unsafe way.'],'Mobile friendly (viewport)'=>['Made for mobile phones','The site is not set up for phone screens.'],'Canonical tag'=>['One clear address per page','Google may see the same page twice.'],'Language declared'=>['Page language is set','Google has to guess the language.'],'Favicon'=>['Small logo in the browser tab','No small logo shows beside your name.'],'robots.txt'=>['Guide file for Google','Google gets no guidance for your site.'],'XML sitemap'=>['Page list for Google','Google may miss some of your pages.'],'Search engine indexing'=>['Visible on Google','The page asks Google to hide it.'],
    'Page load speed'=>['Opening speed','The page is slow to open, so some visitors leave.'],'HTML page weight'=>['Light home page','The home page is heavy for mobile data.'],'Render-blocking files'=>['Shows content quickly','Too many files must load before anything appears.'],'Image optimisation'=>['Picture sizes','Some pictures are too heavy and slow the site down.'],'Modern image formats (WebP/AVIF)'=>['Modern picture files','Newer picture files would load faster.'],'Lazy-loading images'=>['Pictures load when needed','All pictures load at once and slow the page.'],'Google PageSpeed (mobile)'=>['Google speed test (phone)','Google’s own test finds the site slow on phones.'],
    'SEO title tag'=>['Page title on Google','The title does not clearly say what you do and where.'],'Meta description'=>['Short text shown on Google','The text under your name on Google is missing or weak.'],'H1 heading'=>['Clear main heading','The main heading is missing or unclear.'],'Heading structure (H2/H3)'=>['Clear sub-headings','The page is hard to scan quickly.'],'City in title / main heading'=>['City named in the title','Google cannot easily link the page to your city.'],'Main service keyword in title/description'=>['Main service named in the title','Your main service is not named where Google looks first.'],'Image alt text'=>['Pictures described for Google','Google cannot understand some of your pictures.'],'Local business schema markup'=>['Business details Google can read','Google cannot easily read your address and hours from the site.'],
    'Content depth (homepage)'=>['Enough information on the home page','The home page says too little about your services.'],'Blog / fresh content'=>['Helpful articles','No articles answer the questions customers ask.'],'Dedicated service pages'=>['A page for each service','We did not find a separate page for each service.'],'Website freshness'=>['Looks up to date','An old year at the bottom makes the site look forgotten.'],
    'Analytics / tracking'=>['Visitor counting','You cannot see how many people visit or enquire.'],'Ads tracking pixel (Meta)'=>['Ready for Facebook & Instagram ads','Ads cannot reach your past visitors again.'],'Click-to-call button'=>['Tap to call','We found no number on the home page that starts a call with one tap.'],'WhatsApp chat button'=>['WhatsApp button','We did not find a WhatsApp button on the home page.'],'Enquiry / contact form'=>['Enquiry form','We did not find a question form on the home page.'],'Clear call-to-action'=>['Clear next step','Visitors are not told to call, book or ask for a price.'],
    'Google Maps embed / link'=>['Link to your Google Maps','Visitors cannot open directions from the site.'],'City / area mentioned on site'=>['Your area is mentioned','The site hardly mentions the area you serve.'],'Phone matches Google listing (NAP)'=>['Same phone number everywhere','We did not find your Google phone number on the home page.'],'Privacy policy / terms'=>['Privacy page','There is no privacy page, which ads and careful customers expect.'],'Testimonials / reviews on site'=>['Customer reviews on the site','Happy customers are not shown on the site.'],'About page'=>['About us page','Visitors cannot see who is behind the business.'],'Domain age'=>['Age of the web address','A new web address needs time to earn trust.'],'Social media links'=>['Social media links','Few or no links to your social pages.'],'Social sharing preview (Open Graph)'=>['Picture when shared on WhatsApp','Shared links show no picture.'],'Broken internal links'=>['All links work','Some links lead to an error page.'],'Inner pages: meta descriptions'=>['Google text for inner pages','Some inner pages have no short text for Google.'],'Unique page titles'=>['Every page has its own title','Several pages use the same title.'],
    'Google Maps ranking position'=>['Place on Google Maps'],'Website linked on profile'=>['Website on your profile'],'Phone number on profile'=>['Phone number on your profile'],'Primary category'=>['Main business category'],'Secondary categories'=>['More business categories']];
  // Plain names for score areas and finding areas
  const AREAS=['Technical'=>'Website basics','Performance'=>'Speed','On-page SEO'=>'Found on Google','Content'=>'Information','Conversion'=>'Calls & enquiries','Local SEO'=>'Local search','Social'=>'Social media','Reputation'=>'Reviews & rating','Visibility'=>'Place on Maps','Profile'=>'Profile details'];
  static function area($k){return self::AREAS[$k]??(string)$k;}
  static function label($k){return self::PLAIN[$k][0]??(string)$k;}
  // One plain sentence about a check: fixed wording for website checks, the first sentence of the result for Google Maps checks
  static function say($c){$x=self::PLAIN[$c['label']][1]??'';if($x!=='')return $x;$d=trim((string)($c['detail']??''));return preg_match('/^.+?[.!?](?=\s)/su',$d,$m)?$m[0]:$d;}
  // "You against the top 3" on Google Maps: [label, you, top 3, status good|low|'']. Only rows with known values on both sides
  static function profile($lead,$a,$comp){
    if(empty($a['map']))return [];$m=(array)($a['map']['meta']??[]);$t=array_slice((array)$comp,0,3);$o=[];
    $avg=fn($k,$d)=>($v=array_filter(array_map(fn($c)=>(float)($c[$k]??0),$t)))?round(array_sum($v)/count($v),$d):0;
    $add=function($l,$y,$c,$f=null)use(&$o){if($c)$o[]=['label'=>$l,'you'=>$f?$f($y):(string)$y,'top'=>$f?$f($c):(string)$c,'status'=>$y>=$c?'good':'low'];};
    if(!Auditor::noReviews($lead))$add('Reviews',(int)$lead['reviews'],(int)(($m['competitor_avg_reviews']??0)?:$avg('reviews',0)),'number_format');
    if((float)$lead['rating'])$add('Rating',(float)$lead['rating'],(float)(($m['competitor_avg_rating']??0)?:$avg('rating',1)),fn($v)=>nf($v,1).' ★');
    if(isset($m['photos'],$m['competitor_avg_photos']))$add('Photos',(int)$m['photos'],(int)$m['competitor_avg_photos'],fn($v)=>!empty($m['photos_max'])&&$v>=$m['photos_max']?$m['photos_max'].'+':(string)$v);
    if($t&&array_key_exists('website',$t[0])&&($w=count(array_filter($t,fn($c)=>!empty($c['website']))))){$dn=!empty($a['website']['meta']['down']);$o[]=['label'=>'Website','you'=>empty($lead['website'])||$dn?'No':'Yes','top'=>$w.' of '.count($t),'status'=>empty($lead['website'])||$dn?'low':'good'];} // an address without a working page is no website
    return $o;}
  // Rows of one section: needs a text in $need; lists inside a row (plan actions) stay lists of texts, anything else unexpected becomes ''
  private static function rows($x,$need,$max){$o=[];foreach(is_array($x)?$x:[] as $r)if(is_array($r)&&is_scalar($r[$need]??null)&&trim((string)$r[$need])!==''){foreach($r as $k=>$v)$r[$k]=is_scalar($v)?trim((string)$v):($k==='actions'&&is_array($v)?self::texts($v,5):'');$o[]=$r;}return array_slice($o,0,$max);}
  private static function texts($x,$max){return array_slice(array_values(array_filter(array_map(fn($v)=>is_scalar($v)?trim((string)$v):'',(array)$x),'strlen')),0,$max);}
  // AI answers are not always shaped as asked: bring every section into the agreed form
  static function clean($d){
    foreach(['findings'=>['title',9],'maps_opportunities'=>['title',6],'website_opportunities'=>['title',6],'marketing_ideas'=>['title',5],'keywords'=>['phrase',8],'industry_trends'=>['title',3],'outcomes'=>['metric',4],'plan'=>['title',4],'quick_wins'=>['title',5],'how_we_help'=>['service',3],'sources'=>['url',14]] as $k=>[$need,$max])$d[$k]=self::rows($d[$k]??[],$need,$max);
    foreach(['headline','summary','closing','competitors_insight'] as $k)if(!is_scalar($d[$k]??''))$d[$k]='';
    foreach(['market','journey','opportunity','market_gap'] as $k)if(!is_array($d[$k]??[]))$d[$k]=[];
    if(isset($d['market_gap'][0]))$d['market_gap']=['items'=>$d['market_gap']];
    foreach(['market'=>['stats','value',4],'journey'=>['','',0],'opportunity'=>['','',0],'market_gap'=>['items','gap',4]] as $k=>[$list,$need,$max])foreach($d[$k]??[] as $x=>$v)$d[$k][$x]=$x===$list?self::rows($v,$need,$max):(is_scalar($v)?$v:'');
    $d['strengths']=self::texts($d['strengths']??[],3);return $d;}
  static function make($lead,$a,$d,$hasWeb,$comp,$pid=0,$made=null){
    $d=Sane::fix(self::clean($d),$lead,$comp);$n=fn($v)=>(float)preg_replace('/[^\d.]/','',is_scalar($v)?(string)$v:'');
    $map=!empty($a['map']);$ms=$map&&($lead['map_score']??null)!==null?(int)$lead['map_score']:null;$ws=$hasWeb&&($lead['web_score']??null)!==null?(int)$lead['web_score']:null;
    $op=(array)($d['opportunity']??[]);$ce=$n($op['current_enquiries_month']??0);$pe=$n($op['potential_enquiries_month']??0);[$cv,$cr]=Roi::values($d,Proposal::offer($lead));$cr/=100; // same customer value and rate as in the "does it pay back" part
    $F=self::rows($d['findings']??[],'title',9);$rk=fn($x)=>['high'=>0,'medium'=>1,'low'=>2][strtolower($x['impact']??'')]??3;usort($F,fn($x,$y)=>$rk($x)<=>$rk($y));
    // Schools have classes, not services
    if(Words::school($lead['category']??''))foreach((array)($a['website']['checks']??[]) as $i=>$c)if(($c['label']??'')==='Dedicated service pages')unset($a['website']['checks'][$i]);
    $checks=array_merge(array_map(fn($c)=>$c+['src'=>'Google Maps'],$a['map']['checks']??[]),$hasWeb?array_map(fn($c)=>$c+['src'=>'Website'],$a['website']['checks']??[]):[]);
    $cnt=['pass'=>0,'warn'=>0,'fail'=>0];foreach($checks as $c)$cnt[$c['status']]=($cnt[$c['status']]??0)+1;
    // Technical checks, kept compact: [area => [['label','status','say' = one plain sentence],…]] problems first
    $tech=[];foreach(['fail','warn','pass'] as $st)foreach($checks as $c)if($c['status']===$st)$tech[$c['src']][]=['label'=>self::label($c['label']),'status'=>$st,'detail'=>$c['detail'],'say'=>self::say($c),'area'=>self::area($c['cat']??$c['src']),'w'=>$c['w']??1];
    $mk=(array)($d['market']??[]);$jr=(array)($d['journey']??[]);$gap=(array)($d['market_gap']??[]);
    $made=$made?strtotime($made):time();
    $you=['name'=>$lead['name'],'rating'=>$lead['rating']!==null&&$lead['rating']!==''?(float)$lead['rating']:null,'reviews'=>(int)$lead['reviews'],'position'=>(int)($lead['position']??0)?:null,'website'=>!empty($lead['website'])&&empty($a['website']['meta']['down']),'you'=>true];
    return [
      'lead'=>$lead,'name'=>$lead['name'],'category'=>(string)$lead['category'],'city'=>(string)$lead['city'],'address'=>(string)$lead['address'],'website'=>(string)$lead['website'],'keyword'=>(string)($lead['keyword']??''),
      'has_web'=>$hasWeb,'has_map'=>$map,'web_score'=>$ws,'map_score'=>$ms, // scores 0–100 or null
      'position'=>$map?$you['position']:null,'rating'=>$you['rating'],'reviews'=>$you['reviews'],
      'date'=>date('d M Y',$made),'month'=>date('F Y',$made),
      'headline'=>trim((string)($d['headline']??'')),'summary'=>self::texts(preg_split('/\n\s*\n/',(string)($d['summary']??'')),3),'strengths'=>self::texts($d['strengths']??[],3),
      'counts'=>$cnt+['problems'=>count($F),'high'=>count(array_filter($F,fn($x)=>$rk($x)===0)),'checks'=>count($checks)],
      'findings'=>$F, // area,title,found,why,fix,impact(High|Medium|Low),effort
      'maps_opportunities'=>$map?self::rows($d['maps_opportunities']??[],'title',6):[], // title,why,do,effect
      'website_opportunities'=>self::rows($d['website_opportunities']??[],'title',6), // title,why,do,effect
      'market_gap'=>['summary'=>trim((string)($gap['summary']??'')),'items'=>self::rows($gap['items']??[],'gap',4)], // gap,evidence,win
      'marketing_ideas'=>self::rows($d['marketing_ideas']??[],'title',5), // title,what,channel,when
      'keywords'=>self::rows($d['keywords']??[],'phrase',8), // phrase,intent,target
      'market'=>['term'=>(string)($mk['search_term']??''),'searches'=>$n($mk['monthly_searches']??0),'insight'=>trim((string)($mk['insight']??'')),'stats'=>self::rows($mk['stats']??[],'value',4)], // stats: value,label,source
      'trends'=>self::rows($d['industry_trends']??[],'title',3), // title,detail
      'journey'=>['searches'=>$n($jr['monthly_searches']??0),'views'=>$n($jr['profile_views']??0),'actions'=>$n($jr['actions']??0),'customers'=>$n($jr['customers']??0),'note'=>trim((string)($jr['note']??''))],
      'competitors_insight'=>trim((string)($d['competitors_insight']??'')),
      'compare'=>$map&&!Auditor::noReviews($lead)?array_merge([$you],array_map(fn($c)=>['name'=>(string)($c['name']??''),'rating'=>isset($c['rating'])?(float)$c['rating']:null,'reviews'=>(int)($c['reviews']??0),'position'=>(int)($c['position']??0)?:null,'website'=>!empty($c['website']),'you'=>false],array_slice(array_values(array_filter((array)$comp,fn($c)=>!Auditor::hiddenReviews($c))),0,5))):[],
      'potential'=>['now'=>$ce,'possible'=>$pe,'missed'=>max(0,(int)round($pe-$ce)),'customer_value'=>$cv,'rate'=>$cr,'revenue_year'=>round(max(0,$pe-$ce)*12*$cr*$cv),'assumptions'=>trim((string)($op['assumptions']??''))],
      'outcomes'=>self::rows($d['outcomes']??[],'metric',4), // metric,today,target,timeframe
      'roi'=>Price::visible()?Roi::calc($lead,$d):null, // contains the price; null = prices are hidden or unknown, leave the section out
      'gain'=>Roi::gain($cv), // what new customers could bring, without a price; null = leave it out
      'plan'=>self::rows($d['plan']??[],'title',4), // phase,title,actions[],result
      'quick_wins'=>self::rows($d['quick_wins']??[],'title',5), // title,how
      'how_we_help'=>self::rows($d['how_we_help']??[],'service',3), // service,what,result
      'proposal'=>Proposal::forLead($lead+['audit'=>$a]), // matching proposal row or null
      'sources'=>self::rows($d['sources']??[],'url',14), // title,publisher,year,url
      'tech'=>$tech,'profile'=>self::profile($lead,$a,$comp), // profile: label,you,top,status
      'closing'=>trim((string)($d['closing']??'')),
      'agency'=>['name'=>setting('company_name'),'phone'=>setting('company_phone'),'email'=>setting('company_email'),'website'=>preg_replace('~^https?://|/$~','',(string)setting('company_website')),'linkedin'=>linkedin_url(),'about'=>setting('company_about'),'sender'=>setting('sender_name'),'services'=>self::texts(explode("\n",(string)setting('services')),6)],
      'brand'=>array_combine(['primary','accent'],ReportTheme::pair()),'cur'=>setting('currency_symbol','₹'),
      'book'=>!empty($lead['token'])?Booking::link($lead):'','cta'=>setting('report_cta','Book a free strategy call'),
      'more'=>'This is a short overview. Contact us for the detailed technical report.','pid'=>$pid];}}
