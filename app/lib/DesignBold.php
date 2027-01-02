<?php
// Report design "Bold & clear": one strong idea per page, large type, simple icons and a line that leads through the report. Colours: ReportTheme
final class DesignBold{
  const PAPER='portrait';
  static function web(array $v):string{return BoldWeb::page($v);}
  static function pdf(array $v):string{return BoldPdf::doc($v);}}
