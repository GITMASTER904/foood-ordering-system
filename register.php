<?php
error_reporting(0);
session_start();
$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database Connection Failed"); }

if(isset($_POST['register'])){
  $name      = $_POST['name'];
  $email     = $_POST['email'];
  $password  = $_POST['password'];
  $cpassword = $_POST['cpassword'];

  if($password != $cpassword){
    $error = "Passwords do not match.";
  } else {
    $check = mysqli_query($conn,"SELECT * FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
      $error = "An account with this email already exists.";
    } else {
      $hash = md5($password);
      mysqli_query($conn,"INSERT INTO users(name,email,password) VALUES('$name','$email','$hash')");
      $success = true;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>FoodExpress — Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
body{ min-height:100vh; display:flex; align-items:stretch; background:#0f0c29; }

.left-panel{
  flex:1; display:flex; flex-direction:column; align-items:center;
  justify-content:center;
  background:linear-gradient(-45deg,#ff512f,#dd2476,#0f0c29);
  background-size:300% 300%; animation:gradMove 8s ease infinite;
  padding:60px 40px; text-align:center; color:#fff;
}
@keyframes gradMove{
  0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%}
}
.left-panel .brand{ font-size:32px; font-weight:800; margin-bottom:16px; }
.left-panel .brand span{ color:#fff; opacity:0.8; }
.left-panel p{ color:rgba(255,255,255,0.7); font-size:15px; max-width:280px; line-height:1.7; }
.left-panel .illus{ font-size:90px; margin-bottom:24px; animation:float 3s ease-in-out infinite; }
@keyframes float{ 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
.perks{ display:flex; flex-direction:column; gap:10px; margin-top:28px; }
.perk{ display:flex; align-items:center; gap:10px; font-size:14px; color:rgba(255,255,255,0.8); }
.perk span:first-child{ font-size:20px; }

.right-panel{
  width:500px; flex-shrink:0; background:#fff;
  display:flex; flex-direction:column; align-items:center;
  justify-content:center; padding:52px 48px;
}
.form-header{ text-align:center; margin-bottom:28px; }
.form-header h2{ font-size:28px; font-weight:800; color:#111; margin-bottom:8px; }
.form-header p{ color:#6b7280; font-size:14px; }

.field{ margin-bottom:14px; }
.field label{ display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:6px; }
.field-wrap{ position:relative; }
.field-wrap .icon{ position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:15px; color:#9ca3af; pointer-events:none; }
input[type=text], input[type=email], input[type=password]{
  width:100%; padding:12px 16px 12px 42px;
  border:1.5px solid #e5e7eb; border-radius:12px;
  font-size:14px; color:#111; outline:none; transition:0.25s; background:#f9fafb;
}
input:focus{ border-color:#ff512f; background:#fff; box-shadow:0 0 0 3px rgba(255,81,47,0.1); }

.error-msg{
  display:flex; align-items:center; gap:8px;
  background:#fff1f0; border:1.5px solid #fee2e2;
  color:#ef4444; padding:11px 16px; border-radius:10px;
  font-size:14px; font-weight:500; margin-bottom:16px;
  animation:shake 0.4s ease;
}
@keyframes shake{
  0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-6px)} 40%,80%{transform:translateX(6px)}
}
.success-msg{
  display:flex; align-items:center; gap:8px;
  background:#f0fdf4; border:1.5px solid #bbf7d0;
  color:#10b981; padding:11px 16px; border-radius:10px;
  font-size:14px; font-weight:500; margin-bottom:16px;
}

.btn-submit{
  width:100%; padding:14px; background:linear-gradient(135deg,#ff512f,#dd2476);
  color:#fff; border:none; border-radius:12px; font-size:16px; font-weight:700;
  cursor:pointer; transition:0.3s; margin-top:8px;
}
.btn-submit:hover{ opacity:0.92; box-shadow:0 8px 25px rgba(221,36,118,0.35); transform:translateY(-1px); }

.link{ text-align:center; font-size:14px; color:#6b7280; margin-top:18px; }
.link a{ color:#ff512f; font-weight:700; }

.back-home{
  position:absolute; top:20px; left:20px;
  background:rgba(255,255,255,0.15); color:#fff; padding:8px 16px;
  border-radius:999px; font-size:13px; font-weight:600; transition:0.25s;
}
.back-home:hover{ background:rgba(255,255,255,0.25); }

@media(max-width:768px){
  body{ flex-direction:column; }
  .left-panel{ display:none; }
  .right-panel{ width:100%; padding:40px 24px; }
}
</style>
</head>
<body>

<!-- LEFT -->
<div class="left-panel">
  <a href="index.php" class="back-home">← Home</a>
  <div class="illus">🚀</div>
  <div class="brand">Join Food<span>Express</span></div>
  <p>Get access to hundreds of restaurants and exclusive deals.</p>
  <div class="perks">
    <div class="perk"><span>⚡</span><span>Fast 30-min delivery</span></div>
    <div class="perk"><span>🎁</span><span>Exclusive coupons & offers</span></div>
    <div class="perk"><span>⭐</span><span>Track your orders live</span></div>
  </div>
</div>

<!-- RIGHT -->
<div class="right-panel">
  <div class="form-header">
    <h2>Create account 🎉</h2>
    <p>It's free and takes less than a minute</p>
  </div>

  <?php if(isset($error)): ?>
    <div class="error-msg">⚠️ <?php echo $error; ?></div>
  <?php endif; ?>
  <?php if(isset($success) && $success): ?>
    <div class="success-msg">✅ Account created! <a href="login.php" style="color:#10b981;font-weight:700">Login now →</a></div>
  <?php endif; ?>

  <form method="POST" style="width:100%">
    <div class="field">
      <label>Full Name</label>
      <div class="field-wrap">
        <span class="icon">👤</span>
        <input type="text" name="name" placeholder="John Doe" required>
      </div>
    </div>
    <div class="field">
      <label>Email Address</label>
      <div class="field-wrap">
        <span class="icon">📧</span>
        <input type="email" name="email" placeholder="you@example.com" required>
      </div>
    </div>
    <div class="field">
      <label>Password</label>
      <div class="field-wrap">
        <span class="icon">🔒</span>
        <input type="password" name="password" placeholder="Min. 6 characters" required>
      </div>
    </div>
    <div class="field">
      <label>Confirm Password</label>
      <div class="field-wrap">
        <span class="icon">🔒</span>
        <input type="password" name="cpassword" placeholder="Repeat password" required>
      </div>
    </div>
    <button type="submit" name="register" class="btn-submit">Create Account →</button>
  </form>
  <div class="link">Already have an account? <a href="login.php">Sign in</a></div>
</div>
</body>
</html>