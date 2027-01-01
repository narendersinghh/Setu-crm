<?php
final class Migrator{
  static function pending(){
    DB::q("CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(120) PRIMARY KEY,ran_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done=array_column(DB::all('SELECT name FROM migrations'),'name');
    $all=array_map(fn($f)=>basename($f,'.php'),glob(APP.'/migrations/*.php'));
    sort($all);
    return array_values(array_diff($all,$done));}
  // After an update: run new migrations once, also when two requests (or the scheduler) arrive together
  static function auto(){
    $v=APP_VERSION.'#'.count(glob(APP.'/migrations/*.php'));
    if(setting('db_version')===$v)return;
    try{self::run();Settings::set('db_version',$v);}catch(Throwable $e){logmsg('Migration: '.$e->getMessage());}}
  static function run(){
    if(!(int)DB::val("SELECT GET_LOCK(CONCAT('setu-',MD5(DATABASE())),60)"))throw new Exception('Another database update is still running – try again in a minute.');
    try{return self::runAll();}finally{DB::val("SELECT RELEASE_LOCK(CONCAT('setu-',MD5(DATABASE())))");}}
  private static function runAll(){
    $ran=[];
    foreach(self::pending() as $m){
      $sql=require APP.'/migrations/'.$m.'.php';
      foreach((array)$sql as $s){if(is_callable($s))$s();else DB::pdo()->exec($s);}
      DB::insert('migrations',['name'=>$m]);
      $ran[]=$m;}
    Seed::defaults();
    return $ran;}}
