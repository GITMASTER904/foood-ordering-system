<?php
session_start();
error_reporting(0);
if(!isset($_SESSION['admin'])){ header('Location: admin.php'); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed"); }

// Handle Status Updates
if(isset($_POST['update_status'])){
    $pid = (int)$_POST['payment_id'];
    $status = $_POST['status'];
    $allowed = ['Pending','Paid','Failed','Refunded'];
    if(in_array($status, $allowed)){
        $stmt = $conn->prepare("UPDATE payments SET payment_status=? WHERE id=?");
        $stmt->bind_param("si", $status, $pid);
        $stmt->execute();
        $_SESSION['toast'] = "Transaction status updated to $status";
    }
    header("Location: admin_payments.php"); exit();
}

// Handle Refund Action
if(isset($_POST['process_refund'])){
    $pid = (int)$_POST['payment_id'];
    $action = $_POST['refund_action']; 
    if(in_array($action, ['Approved','Rejected'])){
        $pay_stat = ($action == 'Approved') ? 'Refunded' : 'Paid';
        $stmt = $conn->prepare("UPDATE payments SET refund_status=?, payment_status=? WHERE id=?");
        $stmt->bind_param("ssi", $action, $pay_stat, $pid);
        $stmt->execute();
        $_SESSION['toast'] = "Financial refund $action";
    }
    header("Location: admin_payments.php"); exit();
}

// Handle Delete
if(isset($_POST['delete_record'])){
    $pid = (int)$_POST['payment_id'];
    $stmt = $conn->prepare("DELETE FROM payments WHERE id=?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $_SESSION['toast'] = "Payment record purged";
    header("Location: admin_payments.php"); exit();
}

// Filters
$where = "1=1";
$params = [];
$types = "";

if(!empty($_GET['search'])){
    $s = "%".$_GET['search']."%";
    $where .= " AND (txn_id LIKE ? OR order_id LIKE ? OR user_name LIKE ?)";
    $params[] = $s; $params[] = $s; $params[] = $s;
    $types .= "sss";
}

if(!empty($_GET['status']) && $_GET['status']!=='All'){
    $where .= " AND payment_status=?";
    $params[] = $_GET['status'];
    $types .= "s";
}

$sort = "ORDER BY id DESC";
if(isset($_GET['sort'])){
    if($_GET['sort']=='oldest') $sort = "ORDER BY id ASC";
    if($_GET['sort']=='high') $sort = "ORDER BY net_amount DESC";
    if($_GET['sort']=='low') $sort = "ORDER BY net_amount ASC";
}

// Fetch Payments
if($types !== ""){
    $stmt = $conn->prepare("SELECT * FROM payments WHERE $where $sort");
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $payments = $res->fetch_all(MYSQLI_ASSOC);
} else {
    $r = mysqli_query($conn, "SELECT * FROM payments $sort");
    $payments = [];
    if($r){ while($row = mysqli_fetch_assoc($r)) $payments[] = $row; }
}

// Analytics Stats
$all_payments = mysqli_query($conn, "SELECT * FROM payments");
$tot_rev = $tod_rev = $success_c = $fail_c = $ref_req = 0;
$method_counts = ['COD'=>0, 'UPI'=>0, 'Card'=>0, 'Wallet'=>0];

if($all_payments){
    while($row = mysqli_fetch_assoc($all_payments)){
        if($row['payment_status'] == 'Paid' || $row['payment_status'] == 'Refunded'){
            $tot_rev += $row['net_amount'];
            if(date('Y-m-d', strtotime($row['created_at'])) == date('Y-m-d')) $tod_rev += $row['net_amount'];
        }
        if($row['payment_status'] == 'Paid') $success_c++;
        if($row['payment_status'] == 'Failed') $fail_c++;
        if($row['refund_status'] == 'Requested') $ref_req++;
        if(isset($method_counts[$row['payment_method']])) $method_counts[$row['payment_method']]++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Intelligence | FoodExpress Admin</title>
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
        .sidebar-menu li a:hover:not(.active) { background: rgba(255,255,255,0.05); color: #fff; }

        .admin-main { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        
        .admin-topbar {
            background: #fff; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid var(--z-border); sticky: top; z-index: 50;
        }

        .content-pad { padding: 40px; }
        
        .page-header { margin-bottom: 35px; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-header h1 { font-size: 32px; font-weight: 900; letter-spacing: -1px; margin: 0; }
        .page-header p { color: #64748b; font-weight: 600; margin: 5px 0 0; }

        .financial-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
        .fin-card { background: #fff; padding: 25px; border-radius: 24px; border: 1px solid var(--z-border); display: flex; align-items: center; gap: 20px; }
        .fin-icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        .fin-data h3 { font-size: 24px; font-weight: 900; margin: 0; }
        .fin-data p { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; margin: 0; }

        .analytics-row { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 30px; }
        .analytic-box { background: #fff; padding: 30px; border-radius: 24px; border: 1px solid var(--z-border); }
        .analytic-box h4 { font-size: 18px; font-weight: 800; margin-bottom: 25px; }

        .control-center { background: #fff; border-radius: 24px; padding: 25px; border: 1px solid var(--z-border); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; gap: 20px; }
        .filter-actions { display: flex; gap: 12px; flex: 1; }
        .fin-input { padding: 12px 18px; border-radius: 12px; border: 1.5px solid #f1f5f9; background: #f8fafc; font-size: 14px; font-weight: 600; outline: none; transition: 0.3s; }
        .fin-input:focus { border-color: var(--z-red); background: #fff; }

        .fin-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-top: -10px; }
        .fin-table th { padding: 15px 25px; text-align: left; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .fin-table td { background: #fff; padding: 20px 25px; font-size: 14px; font-weight: 600; border-top: 1px solid var(--z-border); border-bottom: 1px solid var(--z-border); }
        .fin-table td:first-child { border-left: 1px solid var(--z-border); border-radius: 20px 0 0 20px; }
        .fin-table td:last-child { border-right: 1px solid var(--z-border); border-radius: 0 20px 20px 0; }
        
        .status-pill { padding: 6px 12px; border-radius: 10px; font-size: 11px; font-weight: 900; text-transform: uppercase; }
        .status-paid { background: #f0fdf4; color: #16a34a; }
        .status-pending { background: #fff7ed; color: #c2410c; }
        .status-failed { background: #fef2f2; color: #dc2626; }
        .status-refunded { background: #f0f9ff; color: #0369a1; }

        .toast-fin { position: fixed; bottom: 40px; right: 40px; background: #1e293b; color: #fff; padding: 18px 30px; border-radius: 20px; z-index: 5000; font-weight: 700; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; }
        @keyframes slideIn { from { transform: translateX(50px); opacity: 0; } }

        .refund-requested { background: #fef2f2; border: 1px solid #fca5a5; color: #dc2626; padding: 4px 8px; border-radius: 6px; font-size: 10px; font-weight: 900; margin-top: 5px; display: inline-block; }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-fin" id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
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
            <li><a href="admin_payments.php" class="active">💳 Transactions</a></li>
            <li><a href="admin_coupons.php">🎟️ Promotions</a></li>
            <li class="menu-label">Experience</li>
            <li><a href="admin_feedback.php">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php">⚙️ System Core</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; font-size: 15px; color: #64748b;">FINANCE / <span style="color:#111">TRANSACTIONS</span></div>
            <div style="display:flex; align-items:center; gap:20px;">
                <div style="font-size:20px; cursor:pointer;">🔔</div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
            </div>
        </header>

        <div class="content-pad">
            <div class="page-header">
                <div>
                    <h1>Financial Ledger</h1>
                    <p>Comprehensive settlement tracking and revenue auditing hub.</p>
                </div>
                <button class="btn-intel btn-primary" onclick="window.print()" style="background:#111; padding:15px 30px; color:#fff; border-radius:16px; font-weight:800; border:none; cursor:pointer;">Export Ledger ❯</button>
            </div>

            <div class="financial-grid">
                <div class="fin-card">
                    <div class="fin-icon" style="background:#f0fdf4; color:#16a34a;">💰</div>
                    <div class="fin-data"><h3>₹<?php echo number_format($tot_rev/1000, 1); ?>k</h3><p>Total Realized</p></div>
                </div>
                <div class="fin-card">
                    <div class="fin-icon" style="background:#eff6ff; color:#2563eb;">📈</div>
                    <div class="fin-data"><h3>₹<?php echo number_format($tod_rev); ?></h3><p>Today's Payouts</p></div>
                </div>
                <div class="fin-card">
                    <div class="fin-icon" style="background:#fef2f2; color:#dc2626;">⚠️</div>
                    <div class="fin-data"><h3><?php echo $ref_req; ?></h3><p>Refund Queue</p></div>
                </div>
                <div class="fin-card">
                    <div class="fin-icon" style="background:#f5f3ff; color:#7c3aed;">⚡</div>
                    <div class="fin-data"><h3><?php echo round(($success_c/($success_c+$fail_c+1))*100); ?>%</h3><p>Success Ratio</p></div>
                </div>
            </div>

            <div class="analytics-row">
                <div class="analytic-box">
                    <h4>Settlement Trajectory</h4>
                    <div style="height:250px;"><canvas id="revenueChart"></canvas></div>
                </div>
                <div class="analytic-box">
                    <h4>Method Distribution</h4>
                    <div style="height:250px;"><canvas id="methodChart"></canvas></div>
                </div>
            </div>

            <div class="control-center">
                <form method="GET" class="filter-actions">
                    <input type="text" name="search" class="fin-input" placeholder="ID, Txn or User..." value="<?php echo htmlspecialchars($_GET['search']??''); ?>" style="flex:1;">
                    <select name="status" class="fin-input">
                        <option value="All">All Statuses</option>
                        <option value="Paid">Paid</option>
                        <option value="Pending">Pending</option>
                        <option value="Failed">Failed</option>
                        <option value="Refunded">Refunded</option>
                    </select>
                    <select name="method" class="fin-input">
                        <option value="All">All Methods</option>
                        <option value="UPI">UPI</option>
                        <option value="Card">Card</option>
                        <option value="COD">COD</option>
                    </select>
                    <button type="submit" style="background:var(--z-red); color:#fff; padding:12px 25px; border-radius:12px; font-weight:800; border:none; cursor:pointer;">Filter Engine</button>
                </form>
            </div>

            <table class="fin-table">
                <thead>
                    <tr>
                        <th>Ledger Entry</th>
                        <th>User Profile</th>
                        <th>Net Settlement</th>
                        <th>Settlement Path</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($payments)>0): foreach($payments as $p): 
                        $stat = strtolower($p['payment_status']);
                        $badge = "status-{$stat}";
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:900; color:var(--z-red);"><?php echo $p['txn_id']; ?></div>
                            <div style="font-size:11px; color:#94a3b8; font-weight:800;">ORDER #<?php echo $p['order_id']; ?></div>
                        </td>
                        <td>
                            <div style="font-weight:800;"><?php echo htmlspecialchars($p['user_name']); ?></div>
                            <div style="font-size:12px; color:#94a3b8;"><?php echo date('d M, H:i', strtotime($p['created_at'])); ?></div>
                        </td>
                        <td><strong style="font-size:16px;">₹<?php echo number_format($p['net_amount'],2); ?></strong></td>
                        <td><span style="background:#f1f5f9; padding:5px 10px; border-radius:8px; font-size:11px; font-weight:900;"><?php echo $p['payment_method']; ?></span></td>
                        <td>
                            <span class="status-pill <?php echo $badge; ?>"><?php echo $p['payment_status']; ?></span>
                            <?php if($p['refund_status'] == 'Requested'): ?><br><span class="refund-requested">REFUND REQUESTED</span><?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:10px;">
                                <?php if($p['refund_status'] == 'Requested'): ?>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                        <select name="refund_action" class="fin-input" style="padding:6px 10px; font-size:11px; background:#fef2f2; color:#dc2626;" onchange="this.form.submit()">
                                            <option value="" disabled selected>Resolve Refund</option>
                                            <option value="Approved">Approve</option>
                                            <option value="Rejected">Reject</option>
                                        </select>
                                        <input type="hidden" name="process_refund" value="1">
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                        <select name="status" class="fin-input" style="padding:6px 10px; font-size:11px;" onchange="this.form.submit()">
                                            <option disabled selected>Audit...</option>
                                            <option value="Paid">Mark Paid</option>
                                            <option value="Pending">Mark Pending</option>
                                            <option value="Failed">Mark Failed</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                <?php endif; ?>
                                <button class="fin-input" style="padding:6px 12px; cursor:pointer;">👁️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:100px; color:#94a3b8; font-weight:800;">Zero financial records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script>
    // Revenue Line Chart
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Revenue',
                data: [12000, 8000, 15000, 10000, 22000, 18000, <?php echo $tod_rev; ?>],
                borderColor: '#e11d48',
                backgroundColor: 'rgba(225, 29, 72, 0.1)',
                fill: true, tension: 0.4, borderWidth: 3
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { display: false }, x: { grid: { display: false } } } }
    });

    // Method Doughnut Chart
    new Chart(document.getElementById('methodChart'), {
        type: 'doughnut',
        data: {
            labels: ['COD', 'UPI', 'Card', 'Wallet'],
            datasets: [{
                data: [<?php echo $method_counts['COD']; ?>, <?php echo $method_counts['UPI']; ?>, <?php echo $method_counts['Card']; ?>, <?php echo $method_counts['Wallet']; ?>],
                backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#7c3aed'],
                borderWidth: 0
            }]
        },
        options: { maintainAspectRatio: false, cutout: '75%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, font: { weight: '800' } } } } }
    });

    setTimeout(()=>{
        let t = document.getElementById('toast');
        if(t){ t.style.opacity = '0'; t.style.transform = 'translateX(20px)'; setTimeout(()=>t.remove(), 500); }
    }, 3000);
</script>

</body>
</html>
