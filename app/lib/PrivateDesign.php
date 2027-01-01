<?php
// Designs of this installation only: storage/designs/KEY/design.php. The folder is not part of Setu, is never touched by updates and cannot be opened from the web.
// design.php returns ['name'=>…,'about'=>…,'report'=>class or null,'proposal'=>class or null,'icon'=>SVG shapes for a 96×60 box]. Report classes work like DesignSimple, proposal classes like ProposalView.
final class PrivateDesign{
  static function all(){static $c=null;if($c!==null)return $c;$c=[];
    foreach(glob(STORAGE.'/designs/*/design.php')?:[] as $f){$k=basename(dirname($f));if(!preg_match('/^[a-z0-9]{2,20}$/',$k))continue;
      try{$d=require $f;if(is_array($d)&&!empty($d['name']))$c[$k]=$d+['about'=>'','report'=>null,'proposal'=>null,'icon'=>'','time'=>max(array_map('filemtime',glob(dirname($f).'/*.php')))];}catch(Throwable $e){logmsg('Private design '.$k.': '.$e->getMessage());}}
    return $c;}
  static function reports(){$o=[];foreach(self::all() as $k=>$d)if($d['report']&&class_exists($d['report']))$o[$k]=[$d['name'],$d['about'],$d['report']];return $o;}
  // Proposals use the private design that is chosen as the default report design
  static function forProposal(){$d=self::all()[setting('report_design','classic')]??null;return $d&&$d['proposal']&&class_exists($d['proposal'])?$d:null;}
  // HTML of a proposal, or null = use Setu's own
  static function proposal($lead,$p,$pdf){$d=self::forProposal();if(!$d)return null;
    try{$c=$d['proposal'];$h=$pdf?$c::pdf($lead,$p):$c::web($lead,$p);return strlen((string)$h)<500?null:$h;}catch(Throwable $e){logmsg('Private proposal design: '.$e->getMessage().' in '.basename($e->getFile()).':'.$e->getLine().' – standard design used instead');return null;}}}
