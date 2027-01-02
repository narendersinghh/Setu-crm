<?php
// Report design "Bold & clear": one strong idea per page, large type, simple icons and a line that leads through the report. Colours: ReportTheme
final class DesignBold{
  const PAPER='portrait';
  static function web(array $v):string{Words::start($v['category']??'');try{return Words::html(BoldWeb::page($v));}finally{Words::stop();}}
  static function pdf(array $v):string{Words::start($v['category']??'');try{return BoldPdf::doc($v);}finally{Words::stop();}}}
