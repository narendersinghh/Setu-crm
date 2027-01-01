<?php
if(isset($_GET['logout'])){if(hash_equals(csrf(),(string)($_GET['t']??''))){$_SESSION=[];session_destroy();}redirect('index.php?r=login');}
if(user())redirect('index.php');
$err='';
if(is_post()){
  // Brute-force guard for 15 minutes (a new browser session does not reset it): 10 tries per IP address, 50 per account from all addresses together
  $em=is_string($_POST['email']??'')?trim($_POST['email']??''):'';$pw=is_string($_POST['password']??'')?$_POST['password']??'':'';
  $ip=ip_key();$ac='a:'.substr(hash('sha256',mb_strtolower($em)),0,40);
  if(!throttle($ip,10)||!throttle($ac,50)){$err='Too many failed attempts. Please wait 15 minutes and try again.';}
  else{
    $u=DB::row('SELECT * FROM users WHERE email=?',[$em]);
    // An unknown email takes as long as a wrong password, so nobody can find out which accounts exist
    if(password_verify($pw,$u['password']??(string)DB::val('SELECT password FROM users ORDER BY id LIMIT 1'))&&$u){
      if(isset($u['active'])&&!$u['active'])$err='Your account has been deactivated. Ask your admin to switch it on.';
      else{session_regenerate_id(true);unset($_SESSION['at'],$_SESSION['st'],$_SESSION['csrf']);$_SESSION['uid']=$u['id'];$_SESSION['pf']=pw_mark($u['password']);DB::q('DELETE FROM login_fails WHERE ip IN (?,?)',[$ip,$ac]);try{DB::update('users',['last_login'=>date('Y-m-d H:i:s')],'id=?',[$u['id']]);}catch(Throwable $e){}$go=$_SESSION['go']??null;unset($_SESSION['go']);redirect(is_array($go)&&time()-$go[1]<900&&strncmp($go[0],'oauth.php?',10)===0?$go[0]:'index.php');}}
    else $err='Invalid email or password.';}}
$bare=true;$title='Sign in';?>
<div class="auth"><div class="auth-l"><img class="logo-i lg" src="assets/img/setu-logo.webp" alt="Setu"><h2>Setu</h2><p>The bridge between you and your next customer. Find businesses on Google Maps, send them reports and offers, collect leads from forms and ads, and follow up automatically.</p><ul><li><span class="ni c-orange"><?=icon('map')?></span>Find businesses on Google Maps</li><li><span class="ni c-violet"><?=icon('spark')?></span>Audit reports and proposals in your design</li><li><span class="ni c-green"><?=icon('users')?></span>All leads in one place, from forms and ads</li><li><span class="ni c-teal"><?=icon('cal')?></span>Bookings synced with Google Calendar</li><li><span class="ni c-pink"><?=icon('bot')?></span>Automatic WhatsApp, email and phone calls</li></ul></div><form class="auth-r" method="post"><?=csrf_field()?><div class="auth-m"><img src="assets/img/setu-logo.png" alt="">Setu</div><h1>Welcome back</h1><p class="muted">Sign in to continue</p><?php if($err):?><div class="al al-err"><?=icon('alert')?><span><?=e($err)?></span></div><?php endif?><label>Email<input type="email" name="email" autocomplete="username" required autofocus value="<?=e($em??'')?>"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="btn btn-p btn-b">Sign in</button></form></div>
