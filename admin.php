<?php
session_start();
error_reporting(0);

// Basic Mock Auth for UI
if(isset($_POST['admin_login'])){
    if($_POST['username'] == 'admin' && $_POST['password'] == 'admin'){
        $_SESSION['admin'] = 'Administrator';
        header("Location: admin.php");
        exit();
    } else {
        $login_error = "Invalid credentials. Use admin / admin";
    }
}

if(isset($_GET['logout'])){
    unset($_SESSION['admin']);
    header("Location: admin.php");
    exit();
}

$conn = mysqli_connect("localhost","root","","food_order_db");

if(isset($_SESSION['admin'])){
    // Fetch stats
    $total_orders = $total_users = $total_revenue = $pending_orders = 0;
    if($conn){
        $q1 = mysqli_query($conn,"SELECT COUNT(*) as c FROM orders");
        if($q1) { $r = mysqli_fetch_assoc($q1); $total_orders = $r['c'] ?? 0; }
        
        $q2 = mysqli_query($conn,"SELECT COUNT(*) as c FROM users");
        if($q2) { $r = mysqli_fetch_assoc($q2); $total_users = $r['c'] ?? 0; }
        
        $q3 = mysqli_query($conn,"SELECT SUM(total_amount) as s FROM orders WHERE order_status='Delivered'");
        if($q3) { $r = mysqli_fetch_assoc($q3); $total_revenue = $r['s'] ?? 0; }
        
        $q4 = mysqli_query($conn,"SELECT COUNT(*) as c FROM orders WHERE order_status='Placed' OR order_status='Preparing'");
        if($q4) { $r = mysqli_fetch_assoc($q4); $pending_orders = $r['c'] ?? 0; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intelligence Suite | FoodExpress Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .hero-banner {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff;
            padding: 45px; border-radius: 35px; margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15); position: relative; overflow: hidden;
        }
        .hero-banner::after { content: ''; position: absolute; right: -50px; top: -50px; width: 250px; height: 250px; background: rgba(225,29,72,0.1); border-radius: 50%; }
        .hero-text h1 { font-size: 34px; font-weight: 900; margin: 0 0 10px; letter-spacing: -1.5px; }
        .hero-text p { font-size: 15px; opacity: 0.7; font-weight: 500; margin: 0; }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: #fff; padding: 30px; border-radius: 28px; border: 1px solid var(--z-border); transition: 0.4s; }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 25px 40px rgba(0,0,0,0.06); }
        .stat-icon { width: 50px; height: 50px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 20px; }
        .stat-info h2 { font-size: 30px; font-weight: 900; margin: 0 0 5px; letter-spacing: -1px; }
        .stat-info p { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin: 0; letter-spacing: 0.5px; }

        .analytics-row { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 40px; }
        .chart-box { background: #fff; padding: 35px; border-radius: 32px; border: 1px solid var(--z-border); min-height: 400px; display: flex; flex-direction: column; }
        .chart-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .chart-head h3 { font-size: 20px; font-weight: 800; margin: 0; }

        .ledger-box { background: #fff; padding: 35px; border-radius: 32px; border: 1px solid var(--z-border); }
        .ledger-table { width: 100%; border-collapse: collapse; }
        .ledger-table th { text-align: left; padding: 20px; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; border-bottom: 1.5px solid #f1f5f9; }
        .ledger-table td { padding: 22px 20px; font-size: 14px; font-weight: 700; border-bottom: 1px solid #f8fafc; }
        
        .status-pill { padding: 6px 14px; border-radius: 12px; font-size: 11px; font-weight: 900; text-transform: uppercase; }
        .pill-delivered { background: #f0fdf4; color: #16a34a; }
        .pill-pending { background: #fff7ed; color: #c2410c; }
    </style>
</head>
<body>

<?php if(!isset($_SESSION['admin'])): ?>
<!-- Re-using existing premium login if not authenticated -->
<div style="height:100vh; background:#0f172a; display:flex; align-items:center; justify-content:center;">
    <form method="POST" style="background:#fff; padding:50px; border-radius:32px; width:410px; box-shadow:0 40px 100px rgba(0,0,0,0.4);">
        <h2 style="font-size:32px; font-weight:900; margin:0 0 10px; letter-spacing:-1.5px;">Admin Intelligence</h2>
        <p style="color:#64748b; font-weight:600; margin-bottom:35px;">Enter secure credentials to proceed.</p>
        <input type="text" name="username" placeholder="admin" style="width:100%; padding:16px; border-radius:14px; border:1.5px solid #f1f5f9; background:#f8fafc; margin-bottom:15px; outline:none; font-weight:700;">
        <input type="password" name="password" placeholder="admin" style="width:100%; padding:16px; border-radius:14px; border:1.5px solid #f1f5f9; background:#f8fafc; margin-bottom:30px; outline:none; font-weight:700;">
        <button type="submit" name="admin_login" style="width:100%; padding:20px; background:#111; color:#fff; border:none; border-radius:16px; font-weight:900; cursor:pointer; font-size:16px; margin-bottom:15px; transition:0.3s;">Authorize Access</button>
        <a href="index.php" style="display:block; text-align:center; width:100%; padding:16px; border-radius:16px; color:#64748b; font-weight:800; text-decoration:none; font-size:14px; border:1.5px solid #f1f5f9; transition:0.3s;" onmouseover="this.style.background='#f8fafc'; this.style.color='#111'" onmouseout="this.style.background='transparent'; this.style.color='#64748b'">❮ Return to Marketplace</a>
    </form>
</div>
<?php else: ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><span style="color:var(--z-red);">Food</span><span style="color:#fff; margin-left:10px;">Express</span></div>
        <ul class="sidebar-menu">
            <li class="menu-label">Intelligence</li>
            <li><a href="admin.php" class="active">📊 Overview</a></li>
            <li><a href="admin_orders.php">📦 Live Orders</a></li>
            <li><a href="admin_menu.php">🍕 Menu Engine</a></li>
            <li class="menu-label">Financials</li>
            <li><a href="admin_payments.php">💳 Transactions</a></li>
            <li><a href="admin_coupons.php">🎟️ Promotions</a></li>
            <li class="menu-label">Experience</li>
            <li><a href="admin_feedback.php">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php">⚙️ System Core</a></li>
        </ul>
        <div style="margin-top:auto;">
            <a href="admin.php?logout=1" style="display:flex; align-items:center; gap:12px; padding:16px; background:#fff1f2; color:#e11d48; border-radius:16px; text-decoration:none; font-weight:900; font-size:14px;">🚪 Secure Logout</a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; color: #64748b;">DASHBOARD / <span style="color:#111">INTELLIGENCE</span></div>
            <div style="display:flex; align-items:center; gap:25px;">
                <div style="font-size:20px; cursor:pointer;">🔔</div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
            </div>
        </header>

        <div class="content-pad">
            <div class="hero-banner">
                <div class="hero-text">
                    <h1>Operational Intelligence 👋</h1>
                    <p>Real-time ecosystem performance tracking and fulfillment monitoring.</p>
                </div>
                <div style="display:flex; gap:15px; position:relative; z-index:10;">
                    <a href="admin_orders.php" style="background:rgba(255,255,255,0.1); color:#fff; text-decoration:none; padding:12px 25px; border-radius:14px; font-weight:800; font-size:13px; backdrop-filter:blur(10px);">Pending Orders</a>
                    <a href="index.php" target="_blank" style="background:#fff; color:#111; text-decoration:none; padding:12px 25px; border-radius:14px; font-weight:800; font-size:13px;">View Live Site</a>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#eff6ff; color:#2563eb;">📦</div>
                    <div class="stat-info"><h2><?php echo number_format($total_orders); ?></h2><p>Total Fulfilled</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#f0fdf4; color:#16a34a;">💰</div>
                    <div class="stat-info"><h2>₹<?php echo number_format($total_revenue/1000, 1); ?>k</h2><p>Realized Income</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#fef2f2; color:#dc2626;">⏳</div>
                    <div class="stat-info"><h2><?php echo $pending_orders; ?></h2><p>Queue Momentum</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#f5f3ff; color:#7c3aed;">👥</div>
                    <div class="stat-info"><h2><?php echo number_format($total_users); ?></h2><p>System Users</p></div>
                </div>
            </div>

            <div class="analytics-row">
                <div class="chart-box">
                    <div class="chart-head"><h3>Revenue Trajectory</h3><div style="font-size:11px; font-weight:900; color:#94a3b8;">7 DAY TREND</div></div>
                    <div style="flex:1;"><canvas id="revenueChart"></canvas></div>
                </div>
                <div class="chart-box">
                    <div class="chart-head"><h3>Fulfillment Mix</h3></div>
                    <div style="flex:1;"><canvas id="fulfillmentChart"></canvas></div>
                </div>
            </div>

            <div class="ledger-box">
                <div class="chart-head">
                    <h3 style="margin-bottom:0;">Recent Ecosystem Activity</h3>
                    <a href="admin_orders.php" style="color:var(--z-red); font-size:12px; font-weight:900; text-decoration:none;">VIEW FULL LEDGER ❯</a>
                </div>
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>IDENTIFIER</th>
                            <th>CURATOR</th>
                            <th>VALUATION</th>
                            <th>STATUS</th>
                            <th>TIME</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $orders = mysqli_query($conn, "SELECT * FROM orders ORDER BY order_id DESC LIMIT 5");
                        while($o = mysqli_fetch_assoc($orders)):
                            $stat = $o['order_status'];
                        ?>
                        <tr>
                            <td style="color:var(--z-red); font-weight:900;">#<?php echo $o['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($o['user_name']); ?></td>
                            <td>₹<?php echo number_format($o['total_amount'], 2); ?></td>
                            <td><span class="status-pill <?php echo $stat=='Delivered' ? 'pill-delivered' : 'pill-pending'; ?>"><?php echo $stat; ?></span></td>
                            <td style="color:#94a3b8; font-size:12px;"><?php echo date('H:i, d M', strtotime($o['order_date'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php endif; ?>

<script>
if(document.getElementById('revenueChart')){
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                data: [12, 19, 15, 25, 22, 30, 28],
                borderColor: '#e11d48',
                backgroundColor: 'rgba(225, 29, 72, 0.05)',
                fill: true,
                tension: 0.4,
                borderWidth: 4,
                pointRadius: 0
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { display: false }, x: { grid: { display: false } } }
        }
    });
}
if(document.getElementById('fulfillmentChart')){
    new Chart(document.getElementById('fulfillmentChart'), {
        type: 'doughnut',
        data: {
            labels: ['Delivered', 'Pending'],
            datasets: [{
                data: [75, 25],
                backgroundColor: ['#16a34a', '#f1f5f9'],
                borderWidth: 0
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20, font: { weight: '800' } } } },
            cutout: '80%'
        }
    });
}
</script>
</body>
</html>