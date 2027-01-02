<?php
// Installations from before the colour themes keep their look: report colours from the brand colours, proposals with the own design that was used so far
return [function(){
  $d=(string)setting('report_design');if($d==='')return;
  if((string)setting('report_theme')==='')Settings::set('report_theme','brand');
  if((string)setting('proposal_design')===''&&preg_match('/^[a-z0-9]{2,20}$/',$d)&&is_file(STORAGE.'/designs/'.$d.'/design.php'))Settings::set('proposal_design',$d);}];
