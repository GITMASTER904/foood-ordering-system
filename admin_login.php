<?php
session_start();
// If already logged in as admin, go straight to dashboard
if(isset($_SESSION['admin'])){ header("Location: admin.php"); exit(); }

$error = "";
if(isset($_POST['admin_login'])){
  $u = trim($_POST['username']);
  $p = trim($_POST['password']);
  // Hardcoded admin credentials – change these to suit your needs
  if($u === 'admin' && $p === 'admin@123'){
    $_SESSION['admin'] = 'Administrator';
    header("Location: admin.php");
    exit();
  } else {
    $error = "Invalid username or password.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>Admin Login — FoodExpress</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #e11d48;
  --secondary: #0f172a;
  --accent: rgba(225, 29, 72, 0.1);
}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Plus Jakarta Sans',sans-serif;}
body{min-height:100vh;display:flex;background:var(--secondary);}

/* LEFT PANEL */
.left{
  flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;
  background:linear-gradient(-45deg, var(--secondary), #1e293b, var(--accent));
  background-size:300% 300%;animation:grad 8s ease infinite;
  padding:60px 48px;color:#fff;text-align:center;position:relative;
}
@keyframes grad{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}
.left .shield{font-size:80px;margin-bottom:24px;animation:float 3s ease-in-out infinite;}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
.left .brand{font-size:30px;font-weight:800;margin-bottom:10px;}
.left .brand span{color:var(--primary);}
.left p{color:rgba(255,255,255,0.6);font-size:15px;max-width:280px;line-height:1.7;margin-bottom:32px;}
.features{display:flex;flex-direction:column;gap:12px;width:100%;max-width:300px;}
.feat{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.1);padding:12px 16px;border-radius:12px;font-size:14px;color:rgba(255,255,255,0.85);}
.feat .fi{font-size:20px;}
.back-home{
  position:absolute;top:20px;left:20px;
  background:rgba(255,255,255,0.1);color:#fff;padding:8px 16px;
  border-radius:999px;font-size:13px;font-weight:600;transition:0.25s;
}
.back-home:hover{background:rgba(255,255,255,0.2);}

/* RIGHT PANEL */
.right{
  width:460px;flex-shrink:0;background:#fff;
  display:flex;flex-direction:column;align-items:center;
  justify-content:center;padding:60px 48px;
}
.badge{
  display:inline-flex;align-items:center;gap:6px;
  background:var(--accent);color:var(--primary);padding:6px 14px;
  border-radius:999px;font-size:12px;font-weight:700;
  letter-spacing:0.5px;text-transform:uppercase;margin-bottom:20px;
}
.right h2{font-size:28px;font-weight:800;color:#111;margin-bottom:6px;text-align:center;}
.right .sub{color:#64748b;font-size:14px;text-align:center;margin-bottom:32px;}

.field{margin-bottom:18px;width:100%;}
.field label{display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:7px;}
.field-wrap{position:relative;}
.field-wrap .fi{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;pointer-events:none;}
.field-wrap input{
  width:100%;padding:13px 16px 13px 44px;
  border:1.5px solid #e2e8f0;border-radius:12px;
  font-size:14px;color:#111;outline:none;background:#f8fafc;transition:0.25s;
}
.field-wrap input:focus{border-color:var(--primary);background:#fff;box-shadow:0 0 0 3px var(--accent);}
.toggle-pw{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:#94a3b8;padding:0;}

.error-box{
  display:flex;align-items:center;gap:8px;
  background:#fef2f2;border:1.5px solid #fee2e2;
  color:#ef4444;padding:12px 16px;border-radius:10px;
  font-size:14px;font-weight:500;margin-bottom:18px;width:100%;
  animation:shake 0.4s ease;
}
@keyframes shake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}

.hint-box{
  background:var(--accent);border:1.5px solid var(--primary-soft);
  padding:12px 16px;border-radius:10px;width:100%;
  font-size:13px;color:var(--primary);margin-bottom:20px;
  display:flex;align-items:flex-start;gap:8px;
}
.hint-box .hi{font-size:16px;flex-shrink:0;margin-top:1px;}

.btn-login{
  width:100%;padding:14px;background:#111;color:#fff;
  border:none;border-radius:12px;font-size:16px;font-weight:700;
  cursor:pointer;transition:0.3s;margin-top:4px;
}
.btn-login:hover{background:var(--primary);box-shadow:0 8px 25px rgba(225,29,72,0.25);transform:translateY(-1px);}

.back-link{text-align:center;font-size:13px;color:#64748b;margin-top:22px;}
.back-link a{color:var(--primary);font-weight:700;text-decoration:none;}

@media(max-width:768px){
  .left{display:none;}
  .right{width:100%;padding:40px 24px;}
}
</style>
</head>
<body>

<!-- LEFT -->
<div class="left">
  <a href="index.php" class="back-home">← Back to Site</a>
  <div class="shield">
    <div style="display:inline-flex; align-items:center; justify-content:center; width:80px; height:80px; background:rgba(255,255,255,0.1); color:#fff; border-radius:24px; box-shadow:0 8px 30px rgba(0,0,0,0.2); backdrop-filter:blur(8px);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:40px; height:40px;">
        <path d="M3 19h18"/><path d="M12 4c-5 0-9 4.5-9 10h18c0-5.5-4-10-9-10Z"/><path d="M12 4v-2"/>
      </svg>
    </div>
  </div>
  <div class="brand">Food<span>Express</span></div>
  <p>Secure admin portal to manage your restaurant platform.</p>
  <div class="features">
    <div class="feat"><span class="fi">📦</span> Manage all orders & statuses</div>
    <div class="feat"><span class="fi">🍽</span> Control menu & food items</div>
    <div class="feat"><span class="fi">⭐</span> View customer feedback</div>
    <div class="feat"><span class="fi">💰</span> Track revenue & analytics</div>
  </div>
</div>

<!-- RIGHT -->
<div class="right">
  <div class="badge">🔒 Admin Access Only</div>
  <h2>Welcome Back</h2>
  <p class="sub">Sign in to your admin dashboard</p>

  <?php if($error): ?>
    <div class="error-box">⚠️ <?php echo $error; ?></div>
  <?php endif; ?>

  <div class="hint-box">
    <span class="hi">💡</span>
    <span>Default credentials: &nbsp;<strong>admin</strong> / <strong>admin@123</strong></span>
  </div>

  <form method="POST" style="width:100%">
    <div class="field">
      <label>Username</label>
      <div class="field-wrap">
        <span class="fi">👤</span>
        <input type="text" name="username" placeholder="admin" value="admin" required>
      </div>
    </div>
    <div class="field">
      <label>Password</label>
      <div class="field-wrap">
        <span class="fi">🔒</span>
        <input type="password" id="pw" name="password" placeholder="••••••••" required>
        <button type="button" class="toggle-pw" onclick="document.getElementById('pw').type==='password'?document.getElementById('pw').type='text':document.getElementById('pw').type='password'">👁</button>
      </div>
    </div>
    <button type="submit" name="admin_login" class="btn-login">Sign In to Dashboard →</button>
  </form>
  <div class="back-link"><a href="index.php">← Return to main website</a></div>
</div>
</body>
</html>
