<?php
// Schools and hospitals do not have customers: in their reports and proposals the standard sentences speak of parents and students, or of patients
final class Words{
  private static $on='';
  static function start($category){$c=(string)$category;self::$on='';
    if(preg_match('/driving|veterinar|\bvet\b|\bpet\b|animal/i',$c))return;
    if(preg_match("/(?<![\\p{L}])(?:pre|play)?school(?!\\s*(?:bus|uniform|suppl|bag|furniture))|kindergarten|educational institution|child care agency|day care/iu",$c))self::$on='school';
    elseif(preg_match('/hospital|clinic|doctor|dentist|dental|physiotherap|nursing home|medical cent/i',$c))self::$on='patient';}
  static function school($category){$o=self::$on;self::start($category);$r=self::$on==='school';self::$on=$o;return $r;}
  static function stop(){self::$on='';}
  static function fit($s){
    if(!self::$on||stripos((string)$s,'customer')===false)return $s;$s=(string)$s;
    if(self::$on==='school'){
      // new ones, a number of them, or people who become one = students. Everybody who looks, asks or compares = parents
      $s=preg_replace_callback("/\\b(new |one |bring(?:s|ing)? you (?:new )?|become (?:your )?|\\d[\\d.,]* (?:new )?|(?:a|of a) (?=customer is)|value of (?:a|one) )(customer)(s?)\\b/iu",fn($m)=>$m[1].'student'.$m[3],$s);
      $s=preg_replace('/\bcustomer(s?)(?= (?:a|every|per) month\b)/u','student$1',$s);
      $s=preg_replace('/\byour customers\b/u','parents',$s);}
    $w=self::$on==='school'?'parent':'patient';
    return preg_replace_callback('/\b(customer)(s?)\b/iu',fn($m)=>($m[1][0]==='C'?ucfirst($w):$w).$m[2],$s);}
  // Only the visible text of a page, never its code
  static function html($h){if(!self::$on)return $h;return preg_replace_callback('~(<(?:style|script)\b.*?</(?:style|script)>)|>([^<]+)<~is',fn($m)=>($m[1]??'')!==''?$m[1]:'>'.self::fit($m[2]).'<',$h)??$h;}}
