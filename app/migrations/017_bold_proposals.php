<?php
// Existing installations keep their proposal look. Ready-made lines that nobody changed are replaced by the same in simpler words
return [function(){
  if((string)setting('report_design')!==''&&(string)setting('proposal_design')==='')Settings::set('proposal_design','setu');
  foreach(DB::all("SELECT id,pages,features FROM proposals") as $p){$d=[];foreach(['pages','features'] as $k){$o=(string)$p[$k];$n=implode("\n",array_map(fn($x)=>ProposalSeeds::PLAIN[trim($x)]??rtrim($x,"\r"),explode("\n",$o)));if($n!==str_replace("\r",'',$o))$d[$k]=$n;}if($d)DB::update('proposals',$d,'id=?',[$p['id']]);}}];
