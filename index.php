<?php require 'config.php';
if(isset($_SESSION['u'])){ header('Location: '.($_SESSION['u']['role']=='admin'?'admin/dashboard.php':'user/dashboard.php')); exit; }
$err='';
if($_SERVER['REQUEST_METHOD']=='POST'){
  $id=strtolower(trim($_POST['login']));
  $st=$db->prepare("SELECT * FROM users WHERE phone=? OR email=?"); $st->bind_param('ss',$id,$id); $st->execute();
  $u=$st->get_result()->fetch_assoc();
  if($u && password_verify($_POST['password'],$u['password'])){
    if(!$u['verified']){
      $_SESSION['pending']=$u['id'];
      if(!$u['otp_hash'] || time()>$u['otp_expires']) issue_otp($u['id'],$u['phone']);
      $_SESSION['flash']='Please verify your phone number with the code we sent by SMS.'; header('Location: verify.php'); exit;
    }
    $_SESSION['u']=$u; header('Location: index.php'); exit; }
  $err='Invalid login details or password.';
}
auth_top('Welcome back','Login to order fresh water'); ?>
<?php if(!empty($_SESSION['flash'])){ echo "<div class='ok'>".e($_SESSION['flash'])."</div>"; unset($_SESSION['flash']); } if($err) echo "<div class='err'>".e($err)."</div>"; ?>
<form method="post">
<label>Phone Number or Gmail (admin: username)</label><input name="login" required autofocus>
<label>Password</label><input type="password" name="password" required>
<button class="full">Login</button></form>
<div class="link">New customer? <a href="register.php">Create an account</a></div>
<?php auth_bottom(); ?>
