<?php
// Colour themes of the audit reports (Settings → Reports & sending). One theme = a full set of colours that stay readable together
final class ReportTheme{
  // main = large areas and your own marks (white text on it), hi = highlight (dark text on it), dark = headings and text, pale = light page, route = quiet line on white,
  // mid and soft = the other businesses in charts, ring = quiet line on main, mut = small text, hip = light highlight text on main, bad/badt/badp = needs attention: area, text, light area
  const T=[
    'blue'=>['Blue & yellow',['main'=>'#173DD1','hi'=>'#FFD23F','dark'=>'#0E1B4D','pale'=>'#E8EEFF','route'=>'#CFDAFC','mid'=>'#9DB2F3','soft'=>'#BCCAF8','ring'=>'#4A6AE6','mut'=>'#4A5790','hip'=>'#FFE88A','bad'=>'#FF6B57','badt'=>'#B5321F','badp'=>'#FFE4E0']],
    'green'=>['Green & lime',['main'=>'#0F6B52','hi'=>'#D4F05A','dark'=>'#0B2F27','pale'=>'#E5F5EE','route'=>'#C6E6DA','mid'=>'#8CC9B3','soft'=>'#B4DCCD','ring'=>'#3A8E76','mut'=>'#43655B','hip'=>'#E6F8A0','bad'=>'#FF7A59','badt'=>'#B03A1C','badp'=>'#FFE7DF']],
    'plum'=>['Plum & apricot',['main'=>'#A82A57','hi'=>'#FFB88F','dark'=>'#4A1942','pale'=>'#FCECE7','route'=>'#F4D2CF','mid'=>'#DFA0B4','soft'=>'#EFC6CF','ring'=>'#C55C80','mut'=>'#6E4763','hip'=>'#FFD9C2','bad'=>'#F2602C','badt'=>'#9E3E08','badp'=>'#FFE8D8']],
    'teal'=>['Teal & peach',['main'=>'#0B6475','hi'=>'#FFC6A5','dark'=>'#08313A','pale'=>'#E4F3F5','route'=>'#C2E2E6','mid'=>'#86C0CA','soft'=>'#B2D8DE','ring'=>'#3A8795','mut'=>'#42646B','hip'=>'#FFDFCE','bad'=>'#F4674C','badt'=>'#AE341B','badp'=>'#FFE5DF']],
    'navy'=>['Navy & sky',['main'=>'#22325C','hi'=>'#86DAFF','dark'=>'#141D38','pale'=>'#EBF1F9','route'=>'#D2DEED','mid'=>'#A2B5D2','soft'=>'#C5D2E5','ring'=>'#4E608F','mut'=>'#535F7C','hip'=>'#C4ECFF','bad'=>'#FF7A66','badt'=>'#B0351F','badp'=>'#FFE6E1']]];
  private static $now='';
  // Themes to choose from: key => [name, colours]. "brand" = made from the colours in Settings → Colours & fonts
  static function all(){return self::T+['brand'=>['My brand colours',self::mix(setting('brand_primary','#0B0B0B'),setting('brand_accent','#B8860B'))]];}
  static function key(){return self::$now!==''?self::$now:(isset(self::T[$k=(string)setting('report_theme','blue')])||$k==='brand'?$k:'blue');}
  // Only for this request (preview)
  static function preview($k){if(isset(self::T[$k])||$k==='brand')self::$now=$k;}
  static function c($n){static $c=[];$k=self::key();$c[$k]??=self::all()[$k][1];return $c[$k][$n];}
  // [primary, accent] for the designs that work with two colours
  static function pair(){return self::key()==='brand'?[setting('brand_primary','#0B0B0B'),setting('brand_accent','#B8860B')]:[self::c('main'),self::c('hi')];}
  // A full theme out of two colours
  static function mix($P,$A){
    $P=DesignSimple::hex($P,'#173DD1');$A=DesignSimple::hex($A,'#FFD23F');$m=DesignSimple::text($P,'#FFFFFF');$t=fn($f)=>Illus::tint($m,$f);
    $h=$A;for($i=0;$i<14&&(DesignSimple::contrast($h,$m)<3||DesignSimple::contrast($h,'#14141A')<7);$i++)$h=Illus::tint($h,.14);
    $d=$m;for($i=0;$i<20&&DesignSimple::contrast($d,'#FFFFFF')<14;$i++)$d=DesignSimple::shade($d,.14);$p=$t(.91);
    return ['main'=>$m,'hi'=>$h,'dark'=>$d,'pale'=>$p,'route'=>$t(.78),'mid'=>$t(.56),'soft'=>$t(.7),'ring'=>$t(.28),'mut'=>DesignSimple::text($t(.25),$p),'hip'=>Illus::tint($h,.5),'bad'=>'#FF7A66','badt'=>'#B0351F','badp'=>'#FFE6E1'];}
  // Small picture of a theme for the settings page
  static function swatch($k){$c=self::all()[$k][1];return "<svg viewBox='0 0 96 60' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><rect width='96' height='60' fill='{$c['main']}'/><path d='M74 0V34a17 17 0 1 1-17-17' fill='none' stroke='{$c['ring']}' stroke-width='6'/><path d='M74 0V34a17 17 0 1 1-26-14.400' fill='none' stroke='{$c['hi']}' stroke-width='6'/><rect x='9' y='12' width='22' height='5' rx='2' fill='#fff'/><rect x='9' y='21' width='15' height='5' rx='2' fill='#fff'/><rect y='51' width='96' height='9' fill='{$c['pale']}'/><circle cx='12' cy='55.500' r='2.500' fill='{$c['main']}'/><circle cx='21' cy='55.500' r='2.500' fill='{$c['mid']}'/><circle cx='30' cy='55.500' r='2.500' fill='{$c['bad']}'/></svg>";}
}
