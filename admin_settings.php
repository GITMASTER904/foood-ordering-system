<?php
session_start();
error_reporting(0);
if(!isset($_SESSION['admin'])){ header('Location: admin.php'); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed"); }

// Update Settings
if(isset($_POST['update_settings'])){
    $name = $_POST['platform_name'];
    $curr = $_POST['currency'];
    $tax = (float)$_POST['tax_percent'];
    $del = (float)$_POST['delivery_fee'];
    $min = (float)$_POST['min_order_amount'];
    $email = $_POST['support_email'];
    $phone = $_POST['support_phone'];
    $addr = $_POST['address'];

    $stmt = $conn->prepare("UPDATE settings SET platform_name=?, currency=?, tax_percent=?, delivery_fee=?, min_order_amount=?, support_email=?, support_phone=?, address=? WHERE id=1");
    $stmt->bind_param("ssdddsss", $name, $curr, $tax, $del, $min, $email, $phone, $addr);
    $stmt->execute();
    $stmt->close();
    $_SESSION['toast'] = "System Core parameters updated successfully";
    header("Location: admin_settings.php");
    exit();
}

// Fetch Settings
$res = mysqli_query($conn, "SELECT * FROM settings WHERE id=1");
$s = mysqli_fetch_assoc($res);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Core | FoodExpress Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --z-red: #e11d48;
            --sidebar-bg: #0f172a;
            --main-bg: #f8fafc;
            --z-border: #e2e8f0;
            --z-text: #1e293b;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--z-text); background: var(--main-bg); margin: 0; }

        .admin-layout { display: flex; height: 100vh; overflow: hidden; }
        
        .admin-sidebar {
            width: 280px; background: var(--sidebar-bg); color: #fff; display: flex; flex-direction: column;
            padding: 35px 20px; z-index: 100;
        }
        .sidebar-brand { font-size: 24px; font-weight: 900; margin-bottom: 45px; display: flex; align-items: center; gap: 12px; }
        .sidebar-brand span { color: var(--z-red); }

        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; }
        .menu-label { font-size: 10px; font-weight: 800; color: #64748b; letter-spacing: 1.5px; margin: 30px 0 15px 15px; text-transform: uppercase; }
        .sidebar-menu li a {
            display: flex; align-items: center; gap: 15px; padding: 14px 20px; border-radius: 14px;
            text-decoration: none; color: #94a3b8; font-size: 14px; font-weight: 700; transition: 0.3s;
        }
        .sidebar-menu li a.active { background: var(--z-red); color: #fff; box-shadow: 0 8px 20px rgba(225, 29, 72, 0.25); }

        .admin-main { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .admin-topbar { background: #fff; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--z-border); }

        .content-pad { padding: 40px; }
        
        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .core-box { background: #fff; padding: 35px; border-radius: 32px; border: 1px solid var(--z-border); animation: slideUp 0.6s cubic-bezier(0.23, 1, 0.32, 1); }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } }

        .core-head { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; }
        .core-icon { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; background: #f1f5f9; }
        .core-head h3 { font-size: 20px; font-weight: 900; margin: 0; letter-spacing: -0.5px; }

        .z-field { margin-bottom: 25px; }
        .z-field label { display: block; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 1px; }
        .z-input { width: 100%; padding: 16px 20px; border-radius: 16px; border: 1.5px solid #f1f5f9; background: #f8fafc; font-size: 14px; font-weight: 700; outline: none; transition: 0.3s; }
        .z-input:focus { border-color: var(--z-red); background: #fff; box-shadow: 0 0 0 4px rgba(225, 29, 72, 0.08); }
        
        .input-group { position: relative; }
        .input-symbol { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-weight: 800; color: #cbd5e1; font-size: 14px; }
        .input-group .z-input { padding-left: 40px; }

        .btn-commit { background: #111; color: #fff; padding: 18px 40px; border: none; border-radius: 20px; font-size: 16px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-commit:hover { background: var(--z-red); transform: translateY(-2px); box-shadow: 0 15px 30px rgba(225, 29, 72, 0.25); }

        .toast-core { position: fixed; bottom: 40px; right: 40px; background: #1e293b; color: #fff; padding: 18px 30px; border-radius: 20px; z-index: 5000; font-weight: 700; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; }
        @keyframes slideIn { from { transform: translateX(50px); opacity: 0; } }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-core" id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
<?php endif; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><span style="color:var(--z-red);">Food</span><span style="color:#fff; margin-left:10px;">Express</span></div>
        <ul class="sidebar-menu">
            <li class="menu-label">Intelligence</li>
            <li><a href="admin.php">📊 Overview</a></li>
            <li><a href="admin_orders.php">📦 Live Orders</a></li>
            <li><a href="admin_menu.php">🍕 Menu Engine</a></li>
            <li class="menu-label">Financials</li>
            <li><a href="admin_payments.php">💳 Transactions</a></li>
            <li><a href="admin_coupons.php">🎟️ Promotions</a></li>
            <li class="menu-label">Experience</li>
            <li><a href="admin_feedback.php">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php" class="active">⚙️ System Core</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; font-size: 15px; color: #64748b;">SYSTEM / <span style="color:#111">CORE CONFIG</span></div>
            <div style="display:flex; align-items:center; gap:20px;">
                <div style="font-size:20px; cursor:pointer;">🔔</div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
            </div>
        </header>

        <div class="content-pad">
            <div style="margin-bottom:35px; display:flex; justify-content:space-between; align-items:flex-end;">
                <div>
                    <h1 style="font-size:32px; font-weight:900; letter-spacing:-1px; margin:0;">Platform Parameters</h1>
                    <p style="color:#64748b; font-weight:600; margin:5px 0 0;">Modify the fundamental operational logic of your platform.</p>
                </div>
                <div style="background:#f0fdf4; color:#16a34a; padding:8px 16px; border-radius:12px; font-size:12px; font-weight:800; display:flex; align-items:center; gap:8px;">
                    <span style="width:8px; height:8px; background:#16a34a; border-radius:50%; display:inline-block;"></span> SYSTEM INTEGRITY: 100%
                </div>
            </div>

            <form method="POST">
                <div class="settings-grid">
                    
                    <div class="core-box">
                        <div class="core-head">
                            <div class="core-icon" style="color:#2563eb;">🏢</div>
                            <h3>Platform Identity</h3>
                        </div>
                        <div class="z-field">
                            <label>Master Platform Name</label>
                            <input type="text" name="platform_name" class="z-input" value="<?php echo htmlspecialchars($s['platform_name']); ?>" required>
                        </div>
                        <div class="z-field">
                            <label>Default Ledger Currency</label>
                            <select name="currency" class="z-input">
                                <option value="INR" <?php if($s['currency']=='INR') echo 'selected'; ?>>INR (₹) - Indian Rupee</option>
                                <option value="USD" <?php if($s['currency']=='USD') echo 'selected'; ?>>USD ($) - US Dollar</option>
                                <option value="EUR" <?php if($s['currency']=='EUR') echo 'selected'; ?>>EUR (€) - Euro</option>
                            </select>
                        </div>
                    </div>

                    <div class="core-box" style="animation-delay: 0.1s;">
                        <div class="core-head">
                            <div class="core-icon" style="color:#16a34a;">💰</div>
                            <h3>Financial Logic</h3>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                            <div class="z-field">
                                <label>Taxation (GST %)</label>
                                <div class="input-group">
                                    <span class="input-symbol">%</span>
                                    <input type="number" step="0.01" name="tax_percent" class="z-input" value="<?php echo $s['tax_percent']; ?>" required>
                                </div>
                            </div>
                            <div class="z-field">
                                <label>Standard Logistics</label>
                                <div class="input-group">
                                    <span class="input-symbol">₹</span>
                                    <input type="number" step="0.01" name="delivery_fee" class="z-input" value="<?php echo $s['delivery_fee']; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="z-field">
                            <label>Minimum Engagement Value</label>
                            <div class="input-group">
                                <span class="input-symbol">₹</span>
                                <input type="number" step="0.01" name="min_order_amount" class="z-input" value="<?php echo $s['min_order_amount']; ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="core-box" style="grid-column: 1 / -1; animation-delay: 0.2s;">
                        <div class="core-head">
                            <div class="core-icon" style="color:#7c3aed;">📞</div>
                            <h3>Communication Hub</h3>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px;">
                            <div class="z-field">
                                <label>Support Relay Email</label>
                                <input type="email" name="support_email" class="z-input" value="<?php echo htmlspecialchars($s['support_email']); ?>" required>
                            </div>
                            <div class="z-field">
                                <label>Hotline Connectivity</label>
                                <input type="text" name="support_phone" class="z-input" value="<?php echo htmlspecialchars($s['support_phone']); ?>" required>
                            </div>
                        </div>
                        <div class="z-field">
                            <label>Global Headquarters Address</label>
                            <textarea name="address" class="z-input" style="min-height:120px; resize:none;" required><?php echo htmlspecialchars($s['address']); ?></textarea>
                        </div>
                    </div>

                </div>

                <div style="text-align:right;">
                    <button type="submit" name="update_settings" class="btn-commit">Commit Core Changes ❯</button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    setTimeout(()=>{
        let t = document.getElementById('toast');
        if(t){ t.style.opacity = '0'; t.style.transform = 'translateX(20px)'; setTimeout(()=>t.remove(), 500); }
    }, 3000);
</script>

</body>
</html>
