<?php
define('ROOT',dirname(__DIR__));
define('APP',ROOT.'/app');
define('STORAGE',ROOT.'/storage');
define('APP_VERSION',trim((string)@file_get_contents(ROOT.'/VERSION'))?:'1.0.0');
if(!is_file(ROOT.'/config.php')){
  if(PHP_SAPI==='cli'){fwrite(STDERR,"Not installed. Open install.php in your browser.\n");exit(1);}
  header('Location: install.php');exit;}
$GLOBALS['CFG']=require ROOT.'/config.php';
error_reporting(E_ALL);
ini_set('display_errors',!empty($GLOBALS['CFG']['debug'])?'1':'0');
ini_set('log_errors','1');
ini_set('error_log',STORAGE.'/logs/php-error-'.substr(hash('sha256','log'.$GLOBALS['CFG']['app_key']),0,10).'.log');
ini_set('zend.exception_ignore_args','1'); // no passwords or keys in error logs
mb_internal_encoding('UTF-8');
// Setu's own classes; the PDF and mail libraries are only loaded when one of them is used
spl_autoload_register(function($c){static $v=null;$f=APP.'/lib/'.$c.'.php';if(is_file($f)){require $f;return;}$v??=require APP.'/vendor/autoload.php';$v->loadClass($c);});
require APP.'/helpers.php';
date_default_timezone_set(setting('timezone','Asia/Kolkata')?:'Asia/Kolkata');
DB::q("SET time_zone=?",[date('P')]);
$https=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'||strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https';
// Sent from here because updates never change the .htaccess of an installation. Scripts in the pages are allowed, scripts from other servers are not
if(PHP_SAPI!=='cli'&&!headers_sent()){
  header_remove('X-Powered-By');
  header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' data: https://fonts.gstatic.com; img-src 'self' data: blob: https:; media-src 'self' https:; connect-src 'self'; frame-src 'self' blob:; object-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
  header('X-Frame-Options: SAMEORIGIN');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
  if($https)header('Strict-Transport-Security: max-age=15552000');}
if(PHP_SAPI!=='cli'&&session_status()===PHP_SESSION_NONE){
  ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
  session_name('setu_sid');
  session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>$https]);
  session_start();}
