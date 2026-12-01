<?php
session_start();
$SMS = require __DIR__.'/sms_config.php';
$db = new mysqli('localhost','root','','water_station');
$db->set_charset('utf8mb4');
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function need($role,$to){ if(!isset($_SESSION['u']) || $_SESSION['u']['role']!=$role){ header("Location: $to"); exit; } }
if(!$db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->num_rows){
  $h = password_hash('admin123', PASSWORD_DEFAULT);
  $db->query("INSERT INTO users(fullname,phone,address,password,role,verified) VALUES('Administrator','admin','Station','$h','admin',1)");
}

/* ---------- Real-number / real-Gmail checks ---------- */
const PREFIXES = ['0905','0906','0907','0908','0909','0910','0911','0912','0913','0914','0915','0916','0917','0918','0919','0920','0921','0922','0923','0924','0925','0926','0927','0928','0929','0930','0931','0932','0933','0934','0935','0936','0937','0938','0939','0940','0941','0942','0943','0944','0945','0946','0947','0948','0949','0950','0951','0955','0956','0961','0962','0963','0965','0966','0967','0968','0969','0970','0973','0974','0975','0976','0977','0978','0979','0981','0985','0989','0991','0992','0993','0994','0995','0996','0997','0998','0999'];
function check_phone($p){
  if(!preg_match('/^09[0-9]{9}$/',$p)) return 'Phone must be exactly 11 digits, start with 09, numbers only.';
  if(!in_array(substr($p,0,4),PREFIXES)) return 'That phone prefix is not a valid Philippine mobile network.';
  $l=substr($p,4);
  if(count(array_unique(str_split($l)))<=2 || strpos('0123456789',$l)!==false || strpos('9876543210',$l)!==false || preg_match('/(\d)\1{4,}/',substr($p,2)))
    return 'That looks like a fake phone number. Please use your real number.';
  return '';
}
function check_email($m){
  $m=strtolower(trim($m));
  if(!preg_match('/^(?!.*\.\.)[a-z0-9][a-z0-9.]{4,28}[a-z0-9]@gmail\.com$/',$m)) return 'Enter a valid Gmail address (example: juan.delacruz@gmail.com).';
  if(!preg_match('/[a-z]/',$m) || preg_match('/(.)\1{4,}/',$m) || preg_match('/(test|fake|sample|example|asdf|qwer|abcd|1234|noemail|dummy|temp|email@|none@)/',$m))
    return 'That looks like a fake Gmail account. Please use your real Gmail.';
  return '';
}

function save_img($key){
  if(empty($_FILES[$key]['tmp_name']) || $_FILES[$key]['error']) return '';
  $i=@getimagesize($_FILES[$key]['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$i['mime']??''] ?? '';
  if(!$ext || $_FILES[$key]['size']>3*1024*1024) return '';
  $n='p'.time().rand(100,999).'.'.$ext; move_uploaded_file($_FILES[$key]['tmp_name'],__DIR__.'/img/'.$n); return $n;
}
/* ---------- SMS sending + one-time code (OTP) ---------- */
function http_post($url,$body,$headers=[],$auth=null){
  $c=curl_init($url);
  curl_setopt_array($c,[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>15]);
  if($auth) curl_setopt($c,CURLOPT_USERPWD,$auth);
  $r=curl_exec($c); $code=curl_getinfo($c,CURLINFO_HTTP_CODE); $er=curl_error($c); curl_close($c);
  return [$code,$r,$er];
}
function sms_send($to,$text){ // returns '' on success, or an error message
  global $SMS; $d=$SMS['driver'];
  if($d=='log'){ file_put_contents(__DIR__.'/sms_log.txt',date('Y-m-d H:i:s')." $to  $text\n",FILE_APPEND); return ''; }
  if($d=='semaphore'){ $c=$SMS['semaphore'];
    [$code,$r,$er]=http_post('https://api.semaphore.co/api/v4/messages',http_build_query(['apikey'=>$c['apikey'],'number'=>$to,'message'=>$text,'sendername'=>$c['sendername']])); }
  elseif($d=='android'){ $c=$SMS['android'];
    [$code,$r,$er]=http_post($c['url'],json_encode(['textMessage'=>['text'=>$text],'phoneNumbers'=>['+63'.substr($to,1)]]),['Content-Type: application/json'],$c['username'].':'.$c['password']); }
  else return 'Unknown SMS driver.';
  return ($er==='' && $code>=200 && $code<300) ? '' : "gateway error ($code) $er";
}
function issue_otp($uid,$phone){ // returns '' on success, or an error message
  global $db,$SMS; $o=$SMS['otp'];
  $row=$db->query("SELECT otp_sent_at FROM users WHERE id=".(int)$uid)->fetch_assoc();
  $wait=$o['cooldown']-(time()-(int)$row['otp_sent_at']);
  if($wait>0) return "Please wait {$wait}s before requesting a new code.";
  $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
  $err=sms_send($phone,"Living Water: your verification code is $code. It expires in ".($o['ttl']/60)." minutes. Do not share it.");
  if($err) return 'The SMS could not be sent ('.$err.').';
  $h=password_hash($code,PASSWORD_DEFAULT); $exp=time()+$o['ttl']; $now=time();
  $st=$db->prepare("UPDATE users SET otp_hash=?,otp_expires=?,otp_attempts=0,otp_sent_at=? WHERE id=?");
  $st->bind_param('siii',$h,$exp,$now,$uid); $st->execute(); return '';
}
/* ---------- Layout helpers ---------- */
function auth_top($title,$sub){
  echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>".e($title)." | Living Water</title><link rel='stylesheet' href='style.css?v=".filemtime(__DIR__.'/style.css')."'></head><body class='auth'>
  <section class='hero'><i class='b b1'></i><i class='b b2'></i><i class='b b3'></i><i class='b b4'></i>
   <img class='pic' src='img/refill-station.jpg' alt='Refilling station'><img class='pic2' src='img/round-jug.jpg' alt='5 gallon jug'><h1>Living Water</h1><p>Water Refilling Station · Pure. Fresh. Delivered.</p>
   <div class='chips'><span>Mineral <b>₱20</b></span><span>Purified <b>₱25</b></span><span>Alkaline <b>₱30</b></span></div>
   <small>Open daily 7:30 AM – 5:00 PM · Free delivery for 2+ containers</small></section>
  <section class='formside'><div class='fbox'><h2>".e($title)."</h2><p class='sub'>".e($sub)."</p>";
}
function auth_bottom(){ echo "</div></section><script src='app.js?v=".filemtime(__DIR__.'/app.js')."'></script></body></html>"; }

function top($title,$menu,$active){
  $u=$_SESSION['u'];
  echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>".e($title)." | Living Water</title><link rel='stylesheet' href='../style.css?v=".filemtime(__DIR__.'/style.css')."'></head><body>
  <div class='app'><aside><div class='brand'><span>💧</span><div>Living Water<small>".($u['role']=='admin'?'Admin Panel':'Customer Portal')."</small></div></div><nav>";
  foreach($menu as $k=>$m) echo "<a class='".($k==$active?'on':'')."' href='{$m[2]}'><em>{$m[0]}</em>{$m[1]}</a>";
  echo "</nav><div class='me'><div class='av'>".e(strtoupper($u['fullname'][0]))."</div><div><b>".e($u['fullname'])."</b><small>".e($u['role'])."</small></div><a href='../logout.php' title='Logout'>⏻</a></div></aside>
  <main><header><h1>".e($title)."</h1><span>".date('D, M j Y')."</span></header>";
}
function bottom(){ echo "</main></div><script src='../app.js?v=".filemtime(__DIR__.'/app.js')."'></script></body></html>"; }
function badge($s){ return "<span class='badge s-".str_replace(' ','',$s)."'>".e($s)."</span>"; }
