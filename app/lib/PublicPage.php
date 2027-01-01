<?php
// Top bar (logo, buttons) around public pages: online report and online proposal
final class PublicPage{
  const BAR='.wb{position:fixed;top:0;left:0;right:0;z-index:9;height:64px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:0 20px;background:var(--wb);color:var(--wt);border-bottom:1px solid var(--wl);font-family:Inter,system-ui,sans-serif}.wb-l{display:flex;align-items:center;gap:12px;min-width:0}.wb-l>span:last-child{min-width:0;overflow:hidden}.wb-l b{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.wb-l img{height:38px;max-width:120px;object-fit:contain}.wb-l b{display:block;font-size:14px}.wb-l small{display:block;font-size:12px;color:var(--wt);opacity:.86;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.wb-r{display:flex;gap:8px;flex:none}.wbb{display:inline-flex;align-items:center;height:38px;padding:0 14px;border-radius:10px;border:1px solid var(--wl);color:var(--wt);text-decoration:none;font-size:13.5px;font-weight:600}.wbb.pri{background:var(--wa);border-color:var(--wa);color:var(--wc)}@media(max-width:700px){.wb{height:104px;padding:10px 12px;gap:0 8px;flex-wrap:wrap;align-content:space-between}.wb-l{width:100%}.wb-l img{height:32px}.wb-r{width:100%;gap:6px}.wbb{flex:1 1 auto;justify-content:center;height:36px;font-size:12px;padding:0 6px;white-space:nowrap;min-width:0}}@media(max-width:370px){.wbb{font-size:11px;padding:0 4px}.wb-r{gap:4px}body{padding-top:120px}}@media print{.wb{display:none}}';
  // Classic report only: shows the slides as one continuous page
  const SLIDES='@media screen{html{background:#E9ECF2}body{padding:84px 0 40px}.rw{width:297mm;margin:0 auto;background:#fff;border-radius:14px;box-shadow:0 10px 40px rgba(15,23,42,.14);overflow:hidden;zoom:var(--z,1)}.rw .slide{width:auto;height:auto!important;min-height:0;overflow:visible!important;page-break-after:auto;break-after:auto;padding-bottom:14mm}.rw .slide+.slide{border-top:1px solid #E6EAF2}.rw .slide:not(.cover):not(.close) .sb{flex:none}.rw .cover,.rw .close{min-height:190mm;padding:0!important}.rw .cover{border-radius:0}.rw *{-webkit-line-clamp:unset!important}.rw .pno{display:none}}';
  // Uploaded brand fonts for the browser (the designs use the family names)
  static function fonts(){$o='';foreach(array_unique([setting('font_heading'),setting('font_body')]) as $n)if($n&&preg_match('/^[a-z0-9_-]+$/i',$n)&&is_file(STORAGE.'/fonts/'.$n.'.ttf'))$o.="@font-face{font-family:'$n';src:url('".e(base_url('font.php?f='.$n))."') format('truetype');font-display:swap}";return $o;}
  // Bar in the brand colours: [background, text, line, button, button text]. Each text is the black or white that reads better
  static function lum($h){$h=ltrim((string)$h,'#');if(!preg_match('/^[0-9a-f]{6}$/i',$h))$h='0B0B0B';$v=array_map(fn($x)=>($x=hexdec($x)/255)<=.03928?$x/12.92:(($x+.055)/1.055)**2.4,str_split($h,2));return .2126*$v[0]+.7152*$v[1]+.0722*$v[2];}
  static function bar(){
    $P=setting('brand_primary','#0B0B0B');$A=setting('brand_accent','#B8860B');$r=fn($a,$b)=>(max($a,$b)+.05)/(min($a,$b)+.05);$p=self::lum($P);$a=self::lum($A);
    $tx=fn($l)=>$r($l,1)>=$r($l,0)?'#FFFFFF':'#111111';$t=$tx($p);if($r($p,$a)<1.8){$A=$t;$a=self::lum($t);}
    return [$P,$t,$t==='#FFFFFF'?'rgba(255,255,255,.34)':'rgba(0,0,0,.3)',$A,$tx($a)];}
  // $links = [[label,url,primary?],…]
  static function wrap($html,$sub,$links,$slides=false){
    $bar='<div class="wb"><div class="wb-l">'.Report::logoImg(self::bar()[0]).'<span><b>'.e(setting('company_name')).'</b><small>'.e($sub).'</small></span></div><div class="wb-r">';
    foreach($links as [$lb,$u,$pri])if($u!=='')$bar.='<a class="wbb'.($pri?' pri':'').'" href="'.e($u).'"'.(strpos($u,'https://wa.me/')===0?' target="_blank" rel="noopener"':'').'>'.e($lb).'</a>';
    $bar.='</div></div>';
    $js=$slides?'<script>(function(){var r=document.querySelector(".rw");function f(){r.style.setProperty("--z",Math.min(1,(document.documentElement.clientWidth-24)/1123))}f();addEventListener("resize",f)})()</script>':'';
    [$w1,$w2,$w3,$w4,$w5]=self::bar();$css='<style>:root{--wb:'.$w1.';--wt:'.$w2.';--wl:'.$w3.';--wa:'.$w4.';--wc:'.$w5.'}'.self::fonts().($slides?self::SLIDES:'@media screen{body{padding-top:64px!important}@media(max-width:700px){body{padding-top:104px!important}}}').self::BAR.'</style>';
    $vp=stripos($html,'name="viewport"')===false?'<meta name="viewport" content="width=device-width,initial-scale=1">':'';
    return fonts_async(self::files(str_replace(['</head>','<body>','</body>'],[$css.$vp.'</head>','<body>'.$bar.($slides?'<main class="rw">':''),($slides?'</main>':'').$js.'</body>'],$html)));}
  // Photos and logos become files of their own in the browser (assets/uploads/p, named after their content): the text is there
  // sooner, a picture shown twice is loaded once, and it is kept for the next page. When a file cannot be saved the picture stays in the page
  private static function files($html){
    $d='assets/uploads/p';
    return preg_replace_callback('~data:image/(png|jpe?g|webp);base64,([A-Za-z0-9+/=]{4000,}+)~',function($m)use($d){
      $f=$d.'/'.sha1($m[2]).'.'.($m[1]==='jpeg'?'jpg':$m[1]);if(is_file(ROOT.'/'.$f))return $f;
      if(!is_dir(ROOT.'/'.$d)&&!@mkdir(ROOT.'/'.$d,0755,true))return $m[0];
      $t=ROOT.'/'.$f.'.'.bin2hex(random_bytes(4));$b=base64_decode($m[2],true);
      if($b===false||@file_put_contents($t,$b)!==strlen($b)||!@rename($t,ROOT.'/'.$f)){@unlink($t);return $m[0];}
      return $f;},$html)??$html;}
  static function wa($text){$ph=preg_replace('/[^\d]/','',(string)setting('company_phone'));return $ph?'https://wa.me/'.(strlen($ph)===10?setting('default_country_code','91'):'').$ph.'?text='.rawurlencode($text):'';}}
