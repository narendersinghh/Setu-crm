<?php
// Designs of this installation only: storage/designs/KEY/design.php. The folder is not part of Setu, is never touched by updates and cannot be opened from the web.
// design.php returns ['name'=>…,'about'=>…,'report'=>class or null,'proposal'=>class or null,'icon'=>SVG shapes for a 96×60 box]. Report classes work like DesignSimple, proposal classes like ProposalView.
final class PrivateDesign{
  static function all(){static $c=null;if($c!==null)return $c;$c=[];
    foreach(glob(STORAGE.'/designs/*/design.php')?:[] as $f){$k=basename(dirname($f));if(!preg_match('/^[a-z0-9]{2,20}$/',$k))continue;
      try{$d=require $f;if(is_array($d)&&!empty($d['name']))$c[$k]=$d+['about'=>'','report'=>null,'proposal'=>null,'icon'=>'','time'=>max(array_map('filemtime',glob(dirname($f).'/*.php')))];}catch(Throwable $e){logmsg('Private design '.$k.': '.$e->getMessage());}}
    return $c;}
  // Install or replace a design from a ZIP with one folder: NAME/design.php, more .php files and pictures. It is code, so only the super admin may do this (like updates). Returns its name
  static function install($zip,$size){
    if($size>8*1048576)throw new Exception('The ZIP is larger than 8 MB.');
    $z=new ZipArchive();if($z->open($zip)!==true)throw new Exception('This file is not a ZIP.');
    $F=[];$k='';$sum=0;
    try{for($i=0;$i<$z->numFiles;$i++){$st=$z->statIndex($i);$n=$st['name'];if(substr($n,-1)==='/')continue;
        if(!preg_match('~^([a-z0-9]{2,20})/([A-Za-z0-9][A-Za-z0-9_-]*\.(?:php|png|jpe?g|webp|svg|ttf|txt))$~',$n,$m)||($k!==''&&$m[1]!==$k))throw new Exception('The ZIP may hold one folder (small letters and numbers) with design.php and pictures. Not allowed: '.mb_substr($n,0,80));
        $k=$m[1];if(($sum+=$st['size'])>20*1048576||count($F)>100)throw new Exception('The design is too large.');$F[$m[2]]=$i;}
      if(!isset($F['design.php']))throw new Exception('The ZIP has no design.php.');
      $new=STORAGE.'/designs/.new-'.$k;$dir=STORAGE.'/designs/'.$k;$old=STORAGE.'/designs/.old-'.$k;self::wipe($new);self::wipe($old);
      if(!is_dir($new)&&!@mkdir($new,0755,true))throw new Exception('Cannot write to storage/designs – check the folder permissions.');
      foreach($F as $n=>$i){$c=$z->getFromIndex($i);if($c===false||file_put_contents($new.'/'.$n,$c)!==strlen($c)){self::wipe($new);throw new Exception('The design could not be saved – check free disk space.');}}}
    finally{$z->close();}
    if(is_dir($dir)&&!@rename($dir,$old)){self::wipe($new);throw new Exception('The old design could not be replaced.');}
    if(!@rename($new,$dir)){if(is_dir($old))@rename($old,$dir);throw new Exception('The design could not be installed.');}
    self::wipe($old);if(function_exists('opcache_invalidate'))foreach(array_keys($F) as $n)if(substr($n,-4)==='.php')@opcache_invalidate($dir.'/'.$n,true);
    if((string)setting('proposal_design')==='')Settings::set('proposal_design',$k);
    return $k;}
  static function remove($k){if(!preg_match('/^[a-z0-9]{2,20}$/',(string)$k))return;self::wipe(STORAGE.'/designs/'.$k);if(setting('report_design')===$k)Settings::set('report_design','bold');if(setting('proposal_design')===$k)Settings::set('proposal_design','');}
  private static function wipe($d){if(is_link($d)||!is_dir($d))return;foreach(array_diff(scandir($d)?:[],['.','..']) as $f)if(is_file($d.'/'.$f))@unlink($d.'/'.$f);@rmdir($d);}
  static function reports(){$o=[];foreach(self::all() as $k=>$d)if($d['report']&&class_exists($d['report']))$o[$k]=[$d['name'],$d['about'],$d['report']];return $o;}
  // Proposals use the private design chosen under Settings → Colours & fonts. '' = not chosen yet, 'setu' = the standard look
  static function forProposal(){return self::proposals()[(string)setting('proposal_design')]??null;}
  static function proposals(){return array_filter(self::all(),fn($d)=>$d['proposal']&&class_exists($d['proposal']));}
  // HTML of a proposal, or null = use Setu's own
  static function proposal($lead,$p,$pdf){$d=self::forProposal();if(!$d)return null;
    try{$c=$d['proposal'];$h=$pdf?$c::pdf($lead,$p):$c::web($lead,$p);return strlen((string)$h)<500?null:$h;}catch(Throwable $e){logmsg('Private proposal design: '.$e->getMessage().' in '.basename($e->getFile()).':'.$e->getLine().' – standard design used instead');return null;}}}
