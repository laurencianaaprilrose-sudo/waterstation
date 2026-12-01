<?php require 'config.php';
if(empty($_SESSION['pending'])){ header('Location: index.php'); exit; }
$id=(int)$_SESSION['pending']; $o=$SMS['otp']; $err=''; $ok='';
$get=fn()=>$db->query("SELECT * FROM users WHERE id=$id AND verified=0")->fetch_assoc();
$u=$get();
if(!$u){ unset($_SESSION['pending']); header('Location: index.php'); exit; }
if($_SERVER['REQUEST_METHOD']=='POST'){
  if(isset($_POST['cancel'])){ $db->query("DELETE FROM users WHERE id=$id AND verified=0"); unset($_SESSION['pending']); header('Location: register.php'); exit; }
  if(isset($_POST['resend'])){ $err=issue_otp($id,$u['phone']); if(!$err) $ok='A new code was sent.'; }
  else{
    $code=preg_replace('/\D/','',$_POST['code']??'');
    if(!$u['otp_hash'] || time()>$u['otp_expires']) $err='This code has expired. Please request a new code.';
    elseif($u['otp_attempts']>=$o['max_attempts']) $err='Too many wrong attempts. Please request a new code.';
    elseif(strlen($code)==6 && password_verify($code,$u['otp_hash'])){
      $db->query("UPDATE users SET verified=1,otp_hash=NULL,otp_attempts=0 WHERE id=$id");
      unset($_SESSION['pending']); $_SESSION['flash']='Phone verified! Registration successful. You can now login.';
      header('Location: index.php'); exit;
    } else {
      $n=$u['otp_attempts']+1; $left=$o['max_attempts']-$n;
      $db->query("UPDATE users SET otp_attempts=$n".($left<=0?",otp_hash=NULL":"")." WHERE id=$id");
      $err=$left>0?"Incorrect code. $left attempt(s) left.":'Incorrect code. No attempts left, please request a new code.';
    }
  }
  $u=$get();
}
if(!empty($_SESSION['flash'])){ $ok=$ok?:$_SESSION['flash']; unset($_SESSION['flash']); }
$wait=max(0,$o['cooldown']-(time()-(int)$u['otp_sent_at']));
$mask=substr($u['phone'],0,4).'****'.substr($u['phone'],-3);
auth_top('Verify your phone',"Enter the 6-digit code sent to $mask"); ?>
<?php if($ok) echo "<div class='ok'>".e($ok)."</div>"; if($err) echo "<div class='err'>".e($err)."</div>"; ?>
<?php if($SMS['driver']=='log') echo "<div class='err' style='background:#fff6d6;color:#8a6100;border-color:#f3dd9a'>Test mode: the code is saved in sms_log.txt (no real SMS is sent).</div>"; ?>
<form method="post">
<input class="otp" id="code" name="code" inputmode="numeric" maxlength="6" placeholder="••••••" autocomplete="one-time-code" required autofocus>
<button class="full">Verify</button></form>
<form method="post" class="two">
<button name="resend" value="1" class="ghost" id="resend" data-wait="<?=$wait?>">Resend code</button>
<button name="cancel" value="1" class="ghost" formnovalidate>Wrong number?</button></form>
<?php auth_bottom(); ?>
