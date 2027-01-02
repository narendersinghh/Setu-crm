<?php
// Public report: report.php?t=TOKEN → online report page (link mode) or PDF; &dl=1 / &pdf=1 → PDF; ?proposal=TOKEN → website proposal PDF
require __DIR__.'/app/bootstrap.php';
$staff=(bool)user();
session_write_close();
$t=qs_hex(isset($_GET['t'])?'t':'proposal');
$r=$t?DB::row('SELECT * FROM reports WHERE token=?',[$t]):null;
if(!$r)PublicPage::gone('This report is not available any more','Contact us and we will send you a new link.');
header('X-Robots-Tag: noindex');
if(isset($_GET['proposal'])){
  // Links of messages sent before the proposal library
  $l=DB::row('SELECT * FROM leads WHERE id=?',[$r['lead_id']]);$p=$l?Proposal::forLead($l):null;
  if(!$p)PublicPage::gone('This proposal is not available any more','Contact us and we will send you a new link.');redirect(Proposal::link($l,$p,true));}
$l=DB::row('SELECT * FROM leads WHERE id=?',[$r['lead_id']]);
// Count only real external views (not your team, bots or link previews)
$bot=preg_match('~bot|crawl|spider|facebookexternalhit|WhatsApp|preview|curl|wget|python|Headless~i',$_SERVER['HTTP_USER_AGENT']??'');
if(!$staff&&!$bot){
  DB::q('UPDATE reports SET views=views+1 WHERE id=?',[$r['id']]);
  if((int)$r['views']===0){event($r['lead_id'],'viewed','Report opened by the business','web');if(in_array($l['stage']??'',['contacted','report_ready'],true))stage($r['lead_id'],'opened');}}
$mode=report_mode();
$wantPdf=isset($_GET['dl'])||isset($_GET['pdf'])||($mode==='pdf'&&!isset($_GET['web']));
if($wantPdf&&($mode!=='link'||$staff)){
  $f=Report::pdfFile($r);if(!$f)PublicPage::gone('This report cannot be opened right now','Please try again later, or contact us for a new link.');
  header('Content-Type: application/pdf');
  header('Content-Disposition: '.(isset($_GET['dl'])?'attachment':'inline').'; filename="Audit-Report-'.preg_replace('/[^a-z0-9]+/i','-',$l['name']??'report').'.pdf"');
  header('Content-Length: '.filesize($f));readfile($f);Cron::kick();exit;}
// Online report in the chosen design (staff can try another look with &design=… and &theme=…)
if($staff&&isset($_GET['theme']))ReportTheme::preview((string)$_GET['theme']);
$k=ReportData::design($staff&&isset($_GET['design'])?(string)$_GET['design']:($r['design']?:(string)$l['report_design']));
$html=Report::webHtml($r,$k);if(!$html)PublicPage::gone('This report cannot be opened right now','Please try again later, or contact us for a new link.');
echo PublicPage::wrap($html,'Online check for '.$l['name'],[['Download PDF',$mode!=='link'?'report.php?t='.$t.'&dl=1':'',0],['WhatsApp us',PublicPage::wa('Hi, I read your online check for '.$l['name'].'.'),0],[setting('report_cta','Book a free strategy call'),Booking::link($l),1]],strpos($html,'class="slide')!==false,isset(PrivateDesign::all()[$k])?null:ReportTheme::pair());
Cron::kick();
