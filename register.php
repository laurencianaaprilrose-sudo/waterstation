<?php require 'config.php';
$err=''; $ok='';
if($_SERVER['REQUEST_METHOD']=='POST'){
  $n=trim($_POST['fullname']); $p=$_POST['phone']; $m=strtolower(trim($_POST['email'])); $a=trim($_POST['address']); $pw=$_POST['password'];
  $err = check_phone($p) ?: check_email($m);
  if(!$err && strlen($pw)<6) $err='Password must be at least 6 characters.';
  if(!$err && $pw!==$_POST['confirm']) $err='Passwords do not match.';
  if(!$err){
    $st=$db->prepare("DELETE FROM users WHERE verified=0 AND (phone=? OR email=?)"); $st->bind_param('ss',$p,$m); $st->execute();
    $st=$db->prepare("SELECT id FROM users WHERE phone=? OR email=?"); $st->bind_param('ss',$p,$m); $st->execute();
    if($st->get_result()->num_rows) $err='Phone number or Gmail is already registered.';
    else{
      $h=password_hash($pw,PASSWORD_DEFAULT);
      $st=$db->prepare("INSERT INTO users(fullname,email,phone,address,password) VALUES(?,?,?,?,?)");
      $st->bind_param('sssss',$n,$m,$p,$a,$h); $st->execute();
      $uid=$db->insert_id;
      $err=issue_otp($uid,$p);
      if($err) $db->query("DELETE FROM users WHERE id=$uid");
      else { $_SESSION['pending']=$uid; $_SESSION['flash']='We sent a 6-digit code to your phone.'; header('Location: verify.php'); exit; }
    }
  }
}
auth_top('Create account','A code will be sent to your mobile number'); ?>
<script>const PREFIX=<?=json_encode(PREFIXES)?>;</script>
<?php if($err) echo "<div class='err'>".e($err)."</div>"; if($ok) echo "<div class='ok'>$ok</div>"; ?>
<form method="post">
<label>Full Name</label><input name="fullname" required value="<?=e($_POST['fullname']??'')?>">
<label>Gmail Account</label><input id="email" type="email" name="email" placeholder="yourname@gmail.com" required value="<?=e($_POST['email']??'')?>">
<div class="hint" id="ehint"></div>
<label>Phone Number</label><input id="phone" name="phone" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX" required value="<?=e($_POST['phone']??'')?>">
<div class="hint" id="phint"></div>
<label>Delivery Address</label><textarea name="address" rows="2" required><?=e($_POST['address']??'')?></textarea>
<label>Password</label><input type="password" name="password" required>
<label>Confirm Password</label><input type="password" name="confirm" required>
<button class="full">Register & Send Code</button></form>
<div class="link">Already registered? <a href="index.php">Login</a></div>
<?php auth_bottom(); ?>
