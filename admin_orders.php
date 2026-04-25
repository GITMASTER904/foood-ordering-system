<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Admin Auth Guard
if(!isset($_SESSION['admin'])){ header("Location: admin.php"); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed"); }

// Handle Status Update Securely
if(isset($_POST['update_status'])){
    $oid = (int)$_POST['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    $allowed = ['Placed','Accepted','Preparing','Out for Delivery','Delivered','Cancelled'];
    
    if(in_array($new_status, $allowed)){
        $stmt = $conn->prepare("UPDATE orders SET order_status=? WHERE order_id=?");
        $stmt->bind_param("si", $new_status, $oid);
        $stmt->execute();
        $_SESSION['toast'] = "Order #{$oid} transitioned to {$new_status}";
    }
    header("Location: admin_orders.php"); exit();
}

// Handle Internal Dispatch (Manual Order Entry)
if(isset($_POST['internal_dispatch'])){
    $name = mysqli_real_escape_string($conn, $_POST['user_name']);
    $amount = (float)$_POST['total_amount'];
    $payment = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $items = mysqli_real_escape_string($conn, $_POST['items_info'] ?? 'Internal Dispatch Order');
    
    $stmt = $conn->prepare("INSERT INTO orders (user_name, total_amount, order_status, payment_method, items_json) VALUES (?, ?, 'Accepted', ?, ?)");
    $stmt->bind_param("sdss", $name, $amount, $payment, $items);
    
    if($stmt->execute()){
        $_SESSION['toast'] = "Internal Dispatch Registered Successfully!";
    } else {
        $_SESSION['toast'] = "Error registering dispatch: " . $conn->error;
    }
    header("Location: admin_orders.php"); exit();
}

// Filtering Logic
$where = "1=1";
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : "";
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : "All";

if(!empty($search)) $where .= " AND (user_name LIKE '%$search%' OR order_id LIKE '%$search%')";
if($status_filter !== 'All') $where .= " AND order_status='$status_filter'";

$res = mysqli_query($conn, "SELECT * FROM orders WHERE $where ORDER BY order_id DESC");
$orders = [];
if($res) { while($row = mysqli_fetch_assoc($res)) $orders[] = $row; }

// Real-time Intelligence Metrics
$total_v = count($orders);
$pending_v = 0; $in_transit_v = 0; $realized_v = 0;
foreach($orders as $o){
    if($o['order_status'] === 'Placed' || $o['order_status'] === 'Accepted') $pending_v++;
    if($o['order_status'] === 'Out for Delivery' || $o['order_status'] === 'Preparing') $in_transit_v++;
    if($o['order_status'] === 'Delivered') $realized_v += $o['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fulfillment Intelligence | FoodExpress Admin</title>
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
        
        .ops-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; }
        .ops-title h1 { font-size: 32px; font-weight: 900; letter-spacing: -1.5px; margin: 0; }
        .ops-title .pulse-wrap { display: flex; align-items: center; gap: 10px; color: #64748b; font-weight: 700; margin-top: 5px; }
        .pulse-icon { width: 8px; height: 8px; background: #16a34a; border-radius: 50%; box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2); animation: pulse 1.5s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0px rgba(22, 163, 74, 0.4); } 100% { box-shadow: 0 0 0 10px rgba(22, 163, 74, 0); } }

        .intel-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
        .metric-card { background: #fff; padding: 25px; border-radius: 28px; border: 1px solid var(--z-border); display: flex; align-items: center; gap: 20px; transition: 0.3s; }
        .metric-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); }
        .metric-icon { width: 55px; height: 55px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 24px; }

        .control-hub { background: #fff; padding: 20px; border-radius: 24px; border: 1px solid var(--z-border); margin-bottom: 30px; display: flex; gap: 15px; align-items: center; }
        .hub-input { padding: 14px 20px; border-radius: 16px; border: 1.5px solid #f1f5f9; background: #f8fafc; font-size: 14px; font-weight: 700; outline: none; transition: 0.3s; }
        .hub-input:focus { border-color: var(--z-red); background: #fff; }

        .fulfillment-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; }
        .fulfillment-table th { padding: 10px 25px; text-align: left; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1.5px; }
        .fulfillment-row td { background: #fff; padding: 25px; font-size: 14px; font-weight: 700; border-top: 1px solid var(--z-border); border-bottom: 1px solid var(--z-border); transition: 0.3s; }
        .fulfillment-row td:first-child { border-left: 1px solid var(--z-border); border-radius: 24px 0 0 24px; }
        .fulfillment-row td:last-child { border-right: 1px solid var(--z-border); border-radius: 0 24px 24px 0; }
        .fulfillment-row:hover td { background: #fcfcfc; border-color: var(--z-red); transform: scale(1.005); z-index: 10; position: relative; }

        .status-pill { padding: 8px 16px; border-radius: 14px; font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
        .pill-placed { background: #fff7ed; color: #c2410c; }
        .pill-preparing { background: #f0f9ff; color: #0369a1; }
        .pill-out { background: #f5f3ff; color: #7c3aed; }
        .pill-delivered { background: #f0fdf4; color: #16a34a; }

        .btn-action { padding: 12px 20px; border-radius: 14px; font-size: 13px; font-weight: 800; border: none; cursor: pointer; transition: 0.3s; }
        .btn-primary { background: var(--z-red); color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #475569; }

        .modal-blur { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(15px); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
        .modal-content { background: #fff; width: 100%; max-width: 550px; border-radius: 40px; padding: 50px; animation: modalSlide 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        @keyframes modalSlide { from { transform: translateY(50px); opacity: 0; } }

        .toast-notif { position: fixed; bottom: 40px; left: 40px; background: #1e293b; color: #fff; padding: 20px 35px; border-radius: 24px; z-index: 5000; font-weight: 800; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; border-left: 5px solid var(--z-red); }
        @keyframes slideIn { from { transform: translateX(-50px); opacity: 0; } }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-notif" id="toast">✨ <?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
<?php endif; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><span style="color:var(--z-red);">Food</span><span style="color:#fff; margin-left:10px;">Express</span></div>
        <ul class="sidebar-menu">
            <li class="menu-label">Intelligence</li>
            <li><a href="admin.php">📊 Overview</a></li>
            <li><a href="admin_orders.php" class="active">📦 Live Orders</a></li>
            <li><a href="admin_menu.php">🍕 Menu Engine</a></li>
            <li class="menu-label">Financials</li>
            <li><a href="admin_payments.php">💳 Transactions</a></li>
            <li><a href="admin_coupons.php">🎟️ Promotions</a></li>
            <li class="menu-label">Experience</li>
            <li><a href="admin_feedback.php">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php">⚙️ System Core</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; color: #64748b;">DASHBOARD / <span style="color:#111">FULFILLMENT OPS</span></div>
            <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
        </header>

        <div class="content-pad">
            <div class="ops-header">
                <div class="ops-title">
                    <h1>Fulfillment Intelligence</h1>
                    <div class="pulse-wrap"><div class="pulse-icon"></div> Real-time operational monitoring active.</div>
                </div>
                <div style="display:flex; gap:12px;">
                    <button class="btn-action btn-ghost" onclick="window.print()">🖨️ Print Batch</button>
                    <button class="btn-action btn-primary" onclick="openDispatchModal()">+ Internal Dispatch</button>
                </div>
            </div>

            <div class="intel-metrics">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#eff6ff; color:#2563eb;">📦</div>
                    <div><h3><?php echo $total_v; ?></h3><p style="font-size:10px; font-weight:800; color:#94a3b8;">TOTAL ORDERS</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#fff7ed; color:#c2410c;">⌛</div>
                    <div><h3><?php echo $pending_v; ?></h3><p style="font-size:10px; font-weight:800; color:#94a3b8;">AWAITING PREP</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f5f3ff; color:#7c3aed;">🚚</div>
                    <div><h3><?php echo $in_transit_v; ?></h3><p style="font-size:10px; font-weight:800; color:#94a3b8;">IN MOTION</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f0fdf4; color:#16a34a;">💰</div>
                    <div><h3>₹<?php echo number_format($realized_v/1000, 1); ?>k</h3><p style="font-size:10px; font-weight:800; color:#94a3b8;">REALIZED VALUATION</p></div>
                </div>
            </div>

            <form method="GET" class="control-hub">
                <input type="text" name="search" class="hub-input" placeholder="Filter by Order ID or User..." style="flex:1;" value="<?php echo htmlspecialchars($search); ?>">
                <select name="status" class="hub-input" style="width:200px;" onchange="this.form.submit()">
                    <option value="All">All Operations</option>
                    <option value="Placed" <?php if($status_filter=='Placed') echo 'selected'; ?>>New Placed</option>
                    <option value="Preparing" <?php if($status_filter=='Preparing') echo 'selected'; ?>>Preparing</option>
                    <option value="Out for Delivery" <?php if($status_filter=='Out for Delivery') echo 'selected'; ?>>Out for Delivery</option>
                    <option value="Delivered" <?php if($status_filter=='Delivered') echo 'selected'; ?>>Delivered</option>
                </select>
                <button type="submit" class="btn-action btn-primary">Sync Intelligence</button>
                <a href="admin_orders.php" class="btn-action btn-ghost" style="text-decoration:none;">Reset Vector</a>
            </form>

            <table class="fulfillment-table">
                <thead>
                    <tr>
                        <th>Ident</th>
                        <th>User & Timeline</th>
                        <th>Valuation</th>
                        <th>Fulfillment Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($orders) > 0): foreach($orders as $o): 
                        $stat = $o['order_status'];
                        $pill = 'pill-placed';
                        if($stat == 'Preparing') $pill = 'pill-preparing';
                        elseif($stat == 'Out for Delivery') $pill = 'pill-out';
                        elseif($stat == 'Delivered') $pill = 'pill-delivered';
                    ?>
                    <tr class="fulfillment-row">
                        <td style="color:var(--z-red);">#<?php echo $o['order_id']; ?></td>
                        <td>
                            <div style="font-size:15px;"><?php echo htmlspecialchars($o['user_name']); ?></div>
                            <div style="font-size:11px; color:#94a3b8; font-weight:600;"><?php echo date('H:i, d M', strtotime($o['order_date'])); ?></div>
                        </td>
                        <td style="font-size:16px;">₹<?php echo number_format($o['total_amount'], 2); ?></td>
                        <td><span class="status-pill <?php echo $pill; ?>"><?php echo $stat; ?></span></td>
                        <td>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                                    <select name="status" class="hub-input" style="padding:8px 12px; font-size:12px; margin:0;" onchange="this.form.submit()">
                                        <option disabled selected>Transition to...</option>
                                        <option value="Accepted">Accepted</option>
                                        <option value="Preparing">Preparing</option>
                                        <option value="Out for Delivery">Dispatch</option>
                                        <option value="Delivered">Mark Delivered</option>
                                        <option value="Cancelled">Purge/Cancel</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                                <button onclick="auditOrder(<?php echo $o['order_id']; ?>)" class="btn-action btn-ghost" style="padding:8px 14px;">Audit</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:120px 0;">
                            <div style="font-size:60px; margin-bottom:20px;">🏜️</div>
                            <h3 style="font-size:24px; font-weight:900; margin:0;">Zero Operations Found</h3>
                            <p style="color:#64748b; font-weight:600;">The current fulfillment vector is empty.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<div class="modal-blur" id="auditModal">
    <div class="modal-content">
        <h2 style="font-size:32px; font-weight:900; margin:0 0 10px; letter-spacing:-1.5px;">Order Audit <span id="audit-id" style="color:var(--z-red);"></span></h2>
        <p style="color:#64748b; font-weight:600; margin-bottom:35px;">Granular fulfillment trail and transaction telemetry.</p>
        
        <div style="background:#f8fafc; border-radius:24px; padding:30px; border:1px solid #f1f5f9; margin-bottom:30px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:14px;"><span>Fulfillment Vector:</span><strong id="audit-status" style="text-transform:uppercase; color:var(--z-red);">...</strong></div>
            <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:14px;"><span>User Identification:</span><strong id="audit-user">...</strong></div>
            <div style="display:flex; justify-content:space-between; font-size:14px;"><span>Realized Valuation:</span><strong id="audit-price" style="font-size:20px;">...</strong></div>
        </div>
        
        <button onclick="document.getElementById('auditModal').style.display='none'" style="width:100%; padding:20px; background:#111; color:#fff; border:none; border-radius:20px; font-weight:900; cursor:pointer; font-size:16px;">Close Intelligence ❯</button>
    </div>
</div>

<script>
    function auditOrder(id){
        document.getElementById('audit-id').innerText = '#' + id;
        document.getElementById('auditModal').style.display = 'flex';
    }

    function openDispatchModal(){
        document.getElementById('dispatchModal').style.display = 'flex';
    }

    function closeDispatchModal(){
        document.getElementById('dispatchModal').style.display = 'none';
    }

    setTimeout(()=>{
        let t = document.getElementById('toast');
        if(t){ t.style.opacity = '0'; t.style.transform = 'translateX(-20px)'; setTimeout(()=>t.remove(), 500); }
    }, 4000);
</script>

<!-- INTERNAL DISPATCH MODAL -->
<div class="modal-blur" id="dispatchModal">
    <div class="modal-content">
        <h2 style="font-size:32px; font-weight:900; margin:0 0 10px; letter-spacing:-1.5px;">Internal Dispatch</h2>
        <p style="color:#64748b; font-weight:600; margin-bottom:35px;">Manually register a fulfillment request in the ecosystem.</p>
        
        <form method="POST">
            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:8px;">Recipient Name</label>
                <input type="text" name="user_name" class="hub-input" style="width:100%; box-sizing:border-box;" placeholder="e.g. Staff / Event Guest" required>
            </div>
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
                <div>
                    <label style="display:block; font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:8px;">Valuation (₹)</label>
                    <input type="number" name="total_amount" class="hub-input" style="width:100%; box-sizing:border-box;" placeholder="0.00" step="0.01" required>
                </div>
                <div>
                    <label style="display:block; font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:8px;">Protocol</label>
                    <select name="payment_method" class="hub-input" style="width:100%; box-sizing:border-box;">
                        <option value="Internal">Internal Credit</option>
                        <option value="Cash">Cash Transaction</option>
                        <option value="Comp">Complimentary</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:35px;">
                <label style="display:block; font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:8px;">Manifest / Notes</label>
                <textarea name="items_info" class="hub-input" style="width:100%; height:80px; box-sizing:border-box; resize:none;" placeholder="Items list or reason for dispatch..."></textarea>
            </div>
            
            <div style="display:flex; gap:15px;">
                <button type="button" onclick="closeDispatchModal()" class="btn-action btn-ghost" style="flex:1;">Cancel</button>
                <button type="submit" name="internal_dispatch" class="btn-action btn-primary" style="flex:1;">Authorize Dispatch ❯</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
