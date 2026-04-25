<?php
require_once 'config.php';
session_start();

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = md5($_POST['password']);

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
        $stmt->execute([$email, $password]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user'] = $user['name']; // Fixed: using 'name' as per actual schema
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password. Please try again.";
        }
    } catch (PDOException $e) {
        $error = "Login failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<style>
:root {
  --primary: #e11d48;
  --primary-hover: #be123c;
  --dark: #0f172a;
  --gray: #64748b;
  --light-gray: #f8fafc;
  --white: #ffffff;
}

body.auth-body {
  margin: 0;
  padding: 0;
  display: flex;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', sans-serif;
  background-color: #fff;
}

.left-panel {
  flex: 1.2;
  background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  padding: 60px;
  color: #fff;
  position: relative;
  overflow: hidden;
}

.left-panel::before {
  content: '';
  position: absolute;
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(255,82,0,0.15) 0%, transparent 70%);
  top: -100px;
  left: -100px;
  border-radius: 50%;
}

.back-home {
  position: absolute;
  top: 40px;
  left: 40px;
  color: rgba(255,255,255,0.7);
  text-decoration: none;
  font-weight: 700;
  font-size: 14px;
  transition: 0.3s;
  z-index: 10;
}

.back-home:hover { color: #fff; transform: translateX(-5px); }

.illus { margin-bottom: 30px; position: relative; z-index: 2; }
.left-panel .brand { font-size: 48px; font-weight: 900; margin-bottom: 15px; letter-spacing: -1.5px; position: relative; z-index: 2; }
.left-panel .brand span { color: #ff5200; }
.left-panel p { font-size: 18px; color: rgba(255,255,255,0.7); text-align: center; max-width: 400px; line-height: 1.6; position: relative; z-index: 2; font-weight: 500; }

.right-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  padding: 60px;
  background: #fff;
}

.form-container { width: 100%; max-width: 400px; }

.form-header { text-align: center; margin-bottom: 40px; }
.form-header h2 { font-size: 32px; font-weight: 900; color: #111; margin-bottom: 10px; letter-spacing: -0.5px; }
.form-header p { color: #6b7280; font-weight: 600; font-size: 15px; }

.field { margin-bottom: 24px; width: 100%; }
.field label { display: block; font-size: 13px; font-weight: 800; color: #111; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
.field-wrap { position: relative; display: flex; align-items: center; }
.field-wrap .icon { position: absolute; left: 16px; font-size: 18px; pointer-events: none; }
.field-wrap input {
  width: 100%;
  padding: 14px 14px 14px 48px;
  border-radius: 12px;
  border: 2px solid #f0f0f5;
  background: #f9fafb;
  font-size: 15px;
  font-weight: 600;
  transition: 0.3s;
  outline: none;
}
.field-wrap input:focus { border-color: #ff5200; background: #fff; box-shadow: 0 0 0 4px rgba(255,82,0,0.1); }

.toggle-pw {
  position: absolute;
  right: 16px;
  background: none;
  border: none;
  cursor: pointer;
  font-size: 18px;
  padding: 0;
  color: #9ca3af;
  transition: 0.2s;
}
.toggle-pw:hover { color: #111; }

.error-msg {
  width: 100%;
  background: #fef2f2;
  color: #ef4444;
  padding: 14px;
  border-radius: 12px;
  margin-bottom: 24px;
  font-size: 14px;
  font-weight: 700;
  border: 1.5px solid #fee2e2;
  text-align: center;
}

.btn-submit {
  width: 100%;
  background: #111;
  color: #fff;
  padding: 16px;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 800;
  border: none;
  cursor: pointer;
  transition: 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
  margin-top: 10px;
}
.btn-submit:hover { background: #ff5200; transform: translateY(-3px); box-shadow: 0 10px 25px rgba(255,82,0,0.3); }

.link { margin-top: 30px; text-align: center; color: #6b7280; font-weight: 700; font-size: 14px; }
.link a { color: #ff5200; text-decoration: none; border-bottom: 1.5px solid rgba(255,82,0,0.2); transition: 0.2s; }
.link a:hover { border-color: #ff5200; }

@media (max-width: 900px) {
  .left-panel { display: none; }
  .right-panel { padding: 40px 20px; }
}
</style>

<body class="auth-body">

<div class="left-panel">
  <a href="index.php" class="back-home">← Back to Home</a>
  <div class="illus">
    <div style="display:inline-flex; align-items:center; justify-content:center; width:100px; height:100px; background:rgba(255,255,255,0.1); color:#fff; border-radius:30px; box-shadow:0 12px 40px rgba(0,0,0,0.2); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.1);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:50px; height:50px;">
        <path d="M3 19h18"/><path d="M12 4c-5 0-9 4.5-9 10h18c0-5.5-4-10-9-10Z"/><path d="M12 4v-2"/>
      </svg>
    </div>
  </div>
  <div class="brand">Food<span>Express</span></div>
  <p>Discover the best food & drinks in your city. Delivered hot, fresh and on time.</p>
</div>

<div class="right-panel">
  <div class="form-container">
    <div class="form-header">
      <h2>Welcome back 👋</h2>
      <p>Please enter your details to sign in</p>
    </div>

    <?php if(isset($error)): ?>
      <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="field">
        <label for="email">Email Address</label>
        <div class="field-wrap">
          <span class="icon">📧</span>
          <input type="email" id="email" name="email" placeholder="you@example.com" required>
        </div>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="field-wrap">
          <span class="icon">🔒</span>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
          <button type="button" class="toggle-pw" onclick="togglePw()">👁</button>
        </div>
      </div>
      <button type="submit" name="login" class="btn-submit">Sign In →</button>
    </form>

    <div class="link">Don't have an account? <a href="register.php">Create one free</a></div>
  </div>
</div>

<script>
function togglePw(){
  const pw = document.getElementById('password');
  const btn = event.currentTarget;
  if(pw.type === 'password'){
    pw.type = 'text';
    btn.innerText = '👓';
  } else {
    pw.type = 'password';
    btn.innerText = '👁';
  }
}
</script>
</body>
</html>