<?php
session_start();
error_reporting(0);
if(!isset($_SESSION['admin'])){ header('Location: admin.php'); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed"); }

// Create Coupon
if(isset($_POST['add_coupon'])){
    $code = strtoupper($_POST['code']);
    $pct = (int)$_POST['discount'];
    $expiry = $_POST['expiry'];
    
    $stmt = $conn->prepare("INSERT INTO coupons (code, discount_pct, expiry) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $code, $pct, $expiry);
    $stmt->execute();
    $stmt->close();
    $_SESSION['toast'] = "New promotional engine activated: $code";
    header("Location: admin_coupons.php");
    exit();
}

// Delete Coupon
if(isset($_POST['delete_coupon'])){
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM coupons WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['toast'] = "Promotion campaign terminated";
    header("Location: admin_coupons.php");
    exit();
}

$res = mysqli_query($conn, "SELECT * FROM coupons ORDER BY id DESC");
$total_c = mysqli_num_rows($res);

// Stats
$active_c = 0; $expiring_c = 0; $avg_disc = 0;
if($total_c > 0){
    $all = mysqli_query($conn, "SELECT * FROM coupons");
    $total_pct = 0;
    while($row = mysqli_fetch_assoc($all)){
        $is_expired = (strtotime($row['expiry']) < time());
        if(!$is_expired) $active_c++;
        if(!$is_expired && (strtotime($row['expiry']) < strtotime('+2 days'))) $expiring_c++;
        $total_pct += $row['discount_pct'];
    }
    $avg_disc = round($total_pct / $total_c);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promotion Intelligence | FoodExpress Admin</title>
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
        
        .promotion-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
        .promo-card { background: #fff; padding: 25px; border-radius: 24px; border: 1px solid var(--z-border); display: flex; align-items: center; gap: 20px; }
        .promo-icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; }

        .promo-layout { display: grid; grid-template-columns: 380px 1fr; gap: 30px; align-items: start; }
        
        .creation-box { background: #fff; border-radius: 28px; padding: 35px; border: 1px solid var(--z-border); box-shadow: 0 15px 40px rgba(0,0,0,0.03); }
        .creation-box h2 { font-size: 22px; font-weight: 900; margin-bottom: 30px; letter-spacing: -0.5px; }

        .z-field { margin-bottom: 25px; }
        .z-field label { display: block; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 1px; }
        .z-input { width: 100%; padding: 16px 20px; border-radius: 16px; border: 1.5px solid #f1f5f9; background: #f8fafc; font-size: 14px; font-weight: 700; outline: none; transition: 0.3s; }
        .z-input:focus { border-color: var(--z-red); background: #fff; box-shadow: 0 0 0 4px rgba(225, 29, 72, 0.08); }

        .btn-activate { width: 100%; background: #111; color: #fff; padding: 18px; border: none; border-radius: 18px; font-size: 16px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-activate:hover { background: var(--z-red); transform: translateY(-2px); box-shadow: 0 15px 30px rgba(225, 29, 72, 0.3); }

        .coupon-stack { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .coupon-ticket { 
            background: #fff; border-radius: 24px; padding: 30px; border: 2px dashed #e2e8f0; position: relative; 
            overflow: hidden; transition: 0.4s; display: flex; flex-direction: column; justify-content: space-between;
        }
        .coupon-ticket::before, .coupon-ticket::after { content: ''; position: absolute; left: -15px; top: 50%; width: 30px; height: 30px; background: var(--main-bg); border-radius: 50%; transform: translateY(-50%); border: 2px dashed #e2e8f0; }
        .coupon-ticket::after { left: auto; right: -15px; }
        .coupon-ticket:hover { transform: translateY(-5px); border-color: var(--z-red); box-shadow: 0 20px 40px rgba(0,0,0,0.05); }

        .ticket-badge { position: absolute; top: 12px; right: 12px; font-size: 9px; font-weight: 900; padding: 4px 10px; border-radius: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-active { background: #f0fdf4; color: #16a34a; }
        .badge-expired { background: #fef2f2; color: #dc2626; }

        .ticket-code { font-size: 28px; font-weight: 900; letter-spacing: 2px; color: #111; margin-bottom: 10px; font-family: 'Courier New', Courier, monospace; }
        .ticket-offer { color: var(--z-red); font-size: 18px; font-weight: 800; margin-bottom: 20px; }
        .ticket-expiry { font-size: 12px; font-weight: 700; color: #94a3b8; display: flex; align-items: center; gap: 8px; }

        .toast-promo { position: fixed; bottom: 40px; right: 40px; background: #1e293b; color: #fff; padding: 18px 30px; border-radius: 20px; z-index: 5000; font-weight: 700; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; }
        @keyframes slideIn { from { transform: translateX(50px); opacity: 0; } }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-promo" id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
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
            <li><a href="admin_coupons.php" class="active">🎟️ Promotions</a></li>
            <li class="menu-label">Experience</li>
            <li><a href="admin_feedback.php">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php">⚙️ System Core</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; font-size: 15px; color: #64748b;">MARKETING / <span style="color:#111">PROMOTIONS</span></div>
            <div style="display:flex; align-items:center; gap:20px;">
                <div style="font-size:20px; cursor:pointer;">🔔</div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
            </div>
        </header>

        <div class="content-pad">
            <div style="margin-bottom:35px;">
                <h1 style="font-size:32px; font-weight:900; letter-spacing:-1px; margin:0;">Campaign Intelligence</h1>
                <p style="color:#64748b; font-weight:600; margin:5px 0 0;">Deploy and monitor platform-wide promotional engines.</p>
            </div>

            <div class="promotion-metrics">
                <div class="promo-card">
                    <div class="promo-icon" style="background:#f0fdf4; color:#16a34a;">✅</div>
                    <div style="line-height:1.2;"><h3><?php echo $active_c; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Active Engines</p></div>
                </div>
                <div class="promo-card">
                    <div class="promo-icon" style="background:#fef2f2; color:#dc2626;">⏳</div>
                    <div style="line-height:1.2;"><h3><?php echo $expiring_c; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Expiring Soon</p></div>
                </div>
                <div class="promo-card">
                    <div class="promo-icon" style="background:#eff6ff; color:#2563eb;">⚡</div>
                    <div style="line-height:1.2;"><h3><?php echo $avg_disc; ?>%</h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Avg. Yield</p></div>
                </div>
                <div class="promo-card">
                    <div class="promo-icon" style="background:#f5f3ff; color:#7c3aed;">🎟️</div>
                    <div style="line-height:1.2;"><h3><?php echo $total_c; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Total Deployed</p></div>
                </div>
            </div>

            <div class="promo-layout">
                <div class="creation-box">
                    <h2>Deploy New Engine</h2>
                    <form method="POST">
                        <div class="z-field">
                            <label>Campaign Identifier</label>
                            <input type="text" name="code" class="z-input" placeholder="e.g. MEGA60" required style="text-transform:uppercase;">
                        </div>
                        <div class="z-field">
                            <label>Yield Percentage (%)</label>
                            <input type="number" name="discount" class="z-input" placeholder="e.g. 25" min="1" max="100" required>
                        </div>
                        <div class="z-field">
                            <label>Termination Date</label>
                            <input type="date" name="expiry" class="z-input" required>
                        </div>
                        <button type="submit" name="add_coupon" class="btn-activate">Activate Promotion ❯</button>
                    </form>
                </div>

                <div class="stack-box">
                    <h2 style="font-size:22px; font-weight:900; margin-bottom:25px;">Live Promotional Stack (<?php echo $total_c; ?>)</h2>
                    <div class="coupon-stack">
                        <?php if($total_c > 0): while($c = mysqli_fetch_assoc($res)): 
                            $is_expired = (strtotime($c['expiry']) < time());
                        ?>
                        <div class="coupon-ticket" style="<?php if($is_expired) echo 'opacity:0.5; filter:grayscale(0.8);'; ?>">
                            <div>
                                <span class="ticket-badge <?php echo $is_expired ? 'badge-expired' : 'badge-active'; ?>">
                                    <?php echo $is_expired ? 'Expired' : 'Active'; ?>
                                </span>
                                <div class="ticket-code"><?php echo $c['code']; ?></div>
                                <div class="ticket-offer">⚡ <?php echo $c['discount_pct']; ?>% OFF SAVINGS</div>
                            </div>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
                                <div class="ticket-expiry">📅 VALID TILL <?php echo strtoupper(date('d M Y', strtotime($c['expiry']))); ?></div>
                                <form method="POST" onsubmit="return confirm('Deactivate this promotion?');">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" name="delete_coupon" style="background:none; border:none; cursor:pointer; color:#dc2626; font-weight:900; font-size:11px; letter-spacing:1px;">TERMINATE</button>
                                </form>
                            </div>
                        </div>
                        <?php endwhile; else: ?>
                        <div style="grid-column:1/-1; background:#fff; padding:60px; border-radius:24px; text-align:center; color:#94a3b8; font-weight:700; border:2px dashed #e2e8f0;">No active promotions detected in current sector.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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
