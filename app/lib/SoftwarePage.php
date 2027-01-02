<?php
// Page "custom software" of the PDF, the same in the report and in the proposal
trait SoftwarePage{
  private static function software($cat){
    $d=Software::data($cat);if(!$d)return null;$p=new self('dark');$k=$p->k;$X=self::X;$L=self::L;$W=self::W;
    $y=$p->h1($d['head'],'#FFFFFF',$d['sub'])+22;$p->route([[$X,0],[$X,1122]],'hi');$h=374;Software::screen($k,$L,$y,$W-6,$h,$d);$y+=$h+10;
    $y=$p->put($L,$y,$W,'An example. We build yours around your work.',11.5,1,'#FFFFFF')+22;$c=$d['cost'];$e=$c?846:920;$rh=($e-$y)/2;$cw=($W-30)/2;
    foreach($d['ben'] as $i=>[$a,$b]){$x=$L+($i%2)*($cw+30);$yy=$y+intdiv($i,2)*$rh;$k->disc(Software::icon($a),$x+26,$yy+28,26,self::c('hi'),self::c('dark'),29);$q=$p->put($x+66,$yy+2,$cw-70,$a,16,2,'hi','t')+5;$p->put($x+66,$q,$cw-70,$b,13,3,'#FFFFFF');}
    $B=$c?856:948;$H=$c?72:104;$p->box($L,$B,$W-6,$H,'hi',18);$z=$c?34:50;$p->put($L+22,$B+($H-BoldKit::lh($z,.95))/2+2,150,'2%',$z,1,'dark','t');$w=$W-($c?170:210);$zz=$c?14:16.5;$p->put($L+($c?128:176),$B+($H-self::high($d['ten'],$w,$zz,2))/2,$w,$d['ten'],$zz,2,'dark','b');
    if($c)foreach([[$c['software'],'a month or less for software','Our estimate. It can be lower.'],[$c['person'],'a month for one more employee','About. Your numbers may differ.']] as $i=>[$m,$a,$b]){$x=$L+$i*($cw+14);$k->s("<rect x='".($x+2)."' y='944' width='".($cw+6)."' height='112' rx='18' fill='".self::c('dark')."' stroke='".self::c('hi')."' stroke-width='3'/>");$q=$p->put($x+20,955,$cw-30,Software::money($m),23,1,'#FFFFFF','t')+2;$q=$p->put($x+20,$q,$cw-26,$a,13,1,'hi','b')+3;$p->put($x+20,$q,$cw-26,$b,11,1,'#FFFFFF');}
    $p->ft='#FFFFFF';return $p;}}
