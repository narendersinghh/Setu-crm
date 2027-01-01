<?php
// Public proposal of one business: proposal.php?t=LEAD_TOKEN&p=PROPOSAL&k=SIGNATURE (&pdf=1 → PDF, &dl=1 → download)
require __DIR__.'/app/bootstrap.php';
$staff=!empty($_SESSION['uid']);session_write_close();
header('X-Robots-Tag: noindex');header('Referrer-Policy: no-referrer');
$t=preg_replace('/[^a-f0-9]/','',(string)($_GET['t']??''));
$l=$t?DB::row('SELECT l.*,COALESCE(c.keyword,l.category) keyword FROM leads l LEFT JOIN campaigns c ON c.id=l.campaign_id WHERE l.token=?',[$t]):null;$p=$l?Proposal::get((int)($_GET['p']??0)):null;
if(!$p||!Proposal::check($p,$l,$_GET['k']??'')){http_response_code(404);exit('This proposal is not available any more. Please contact us for a new link.');}
// Count real views only (not your team, bots or link previews)
if(!$staff&&!preg_match('~bot|crawl|spider|facebookexternalhit|WhatsApp|preview|curl|wget|python|Headless~i',$_SERVER['HTTP_USER_AGENT']??'')){
  DB::q('UPDATE proposals SET views=views+1 WHERE id=?',[$p['id']]);
  if(!$l['proposal_viewed_at']){DB::update('leads',['proposal_viewed_at'=>date('Y-m-d H:i:s')],'id=?',[$l['id']]);event($l['id'],'viewed','Proposal opened by the business: '.$p['name'],'web');if($l['stage']==='contacted')stage($l['id'],'opened');}}
if(isset($_GET['pdf'])||isset($_GET['dl'])){
  $f=Proposal::pdf($l,$p);header('Content-Type: application/pdf');header('Content-Disposition: '.(isset($_GET['dl'])?'attachment':'inline').'; filename="'.Proposal::fileName($p).'"');header('Content-Length: '.filesize($f));readfile($f);Cron::kick();exit;}
echo PublicPage::wrap(ProposalView::web($l,$p),'Proposal for '.$l['name'],[['Download PDF',Proposal::link($l,$p).'&dl=1',0],['WhatsApp us',PublicPage::wa('Hi, I read your proposal for '.$l['name'].'.'),0],[setting('report_cta','Book a free strategy call'),Booking::link($l),1]]);
Cron::kick();
