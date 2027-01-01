<?php
// Your uploaded brand font for public pages: font.php?f=NAME (only the fonts chosen in Settings → Brand)
require __DIR__.'/app/bootstrap.php';
session_write_close();
$n=preg_replace('/[^a-z0-9_-]/i','',(string)($_GET['f']??''));$f=STORAGE.'/fonts/'.$n.'.ttf';
if($n===''||!in_array($n,[setting('font_heading'),setting('font_body')],true)||!is_file($f)){http_response_code(404);exit;}
header_remove('Set-Cookie');header('Content-Type: font/ttf');header('Cache-Control: public, max-age=2592000');header('Content-Length: '.filesize($f));readfile($f);
