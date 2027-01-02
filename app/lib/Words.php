<?php
// Schools do not have customers: in their reports and proposals the standard sentences speak of parents and students instead
final class Words{
  private static $on=false;
  static function start($category){self::$on=(bool)preg_match("/(?<![\\p{L}])(?:pre|play)?school(?!\\s*(?:bus|uniform|suppl|bag|furniture))|kindergarten|educational institution|child care agency|day care/iu",(string)$category)&&!preg_match('/driving/i',(string)$category);}
  static function stop(){self::$on=false;}
  static function fit($s){
    if(!self::$on||stripos((string)$s,'customer')===false)return $s;
    // new ones, a number of them, or people who become one = students. Everybody who looks, asks or compares = parents
    $s=preg_replace_callback("/\\b(new |one |bring(?:s|ing)? you (?:new )?|become (?:your )?|\\d[\\d.,]* (?:new )?|(?:a|of a) (?=customer is)|value of (?:a|one) )(customer)(s?)\\b/iu",fn($m)=>$m[1].'student'.$m[3],(string)$s);
    $s=preg_replace('/\bcustomer(s?)(?= (?:a|every|per) month\b)/u','student$1',$s);
    $s=preg_replace('/\byour customers\b/u','parents',$s);
    return preg_replace_callback('/\b(customer)(s?)\b/iu',fn($m)=>($m[1][0]==='C'?'Parent':'parent').$m[2],$s);}
  // Only the visible text of a page, never its code
  static function html($h){if(!self::$on)return $h;return preg_replace_callback('~(<(?:style|script)\b.*?</(?:style|script)>)|>([^<]+)<~is',fn($m)=>($m[1]??'')!==''?$m[1]:'>'.self::fit($m[2]).'<',$h)??$h;}}
