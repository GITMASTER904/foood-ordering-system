<?php
session_start();
error_reporting(0);

// User Auth Guard
if(!isset($_SESSION['user'])){ header("Location: login.php"); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed"); }

$user_name = $_SESSION['user'];

// Fetch User Orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_name=? ORDER BY order_id DESC");
$stmt->bind_param("s", $user_name);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Stats calculation for the profile card
$total_orders = count($orders);
$total_spent = 0;
foreach($orders as $o) {
    if($o['order_status'] === 'Delivered') $total_spent += $o['total_amount'];
}
$reward_points = floor($total_spent / 10);
$membership = "Silver";
if($total_orders > 5) $membership = "Gold";
if($total_orders > 10) $membership = "Premium";

// Status Helper functions
function getStatusStep($status){
    $steps = ['Placed'=>1,'Accepted'=>2,'Preparing'=>3,'Out for Delivery'=>4,'Delivered'=>5];
    return $steps[$status] ?? 1;
}
function getStatusColor($status){
    $map = ['Placed'=>'#f59e0b','Accepted'=>'#3b82f6','Preparing'=>'#8b5cf6','Out for Delivery'=>'#f97316','Delivered'=>'#10b981','Cancelled'=>'#ef4444','Refunded'=>'#8b5cf6'];
    return $map[$status] ?? '#6b7280';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | FoodExpress</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray">

<!-- NAVBAR -->
<?php $page='orders'; include 'includes/nav.php'; ?>

<!-- HERO SECTION -->
<header class="my-orders-hero">
    <div class="reveal-text">
        <h1>My Orders</h1>
        <p>From cravings to satisfaction, track every delicious moment.</p>
    </div>
</header>

<!-- USER PROFILE CARD -->
<div class="user-summary-card reveal-text delay-1">
    <div class="user-profile">
        <div class="user-avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        <div class="user-info">
            <h2><?php echo htmlspecialchars($user_name); ?></h2>
            <p>Food Enthusiast since <?php echo date('M Y'); ?></p>
            <span class="membership-badge badge-<?php echo strtolower($membership); ?>">
                ✨ <?php echo $membership; ?> Member
            </span>
        </div>
    </div>
    <div class="user-stats">
        <div class="stat-item">
            <span class="val"><?php echo $total_orders; ?></span>
            <span class="lbl">Total Orders</span>
        </div>
        <div class="stat-item">
            <span class="val">₹<?php echo number_format($total_spent); ?></span>
            <span class="lbl">Total Spent</span>
        </div>
        <div class="stat-item">
            <span class="val"><?php echo $reward_points; ?></span>
            <span class="lbl">Reward Points</span>
        </div>
    </div>
</div>

<!-- FILTERS -->
<div class="order-filter-tabs reveal-text delay-2">
    <button class="tab-btn active" onclick="filterOrders('all', this)">All Orders</button>
    <button class="tab-btn" onclick="filterOrders('active', this)">Active</button>
    <button class="tab-btn" onclick="filterOrders('Delivered', this)">Delivered</button>
    <button class="tab-btn" onclick="filterOrders('Cancelled', this)">Cancelled</button>
</div>

<!-- ORDERS LIST -->
<div class="orders-container">
    <?php if($total_orders > 0): foreach($orders as $o): 
        $status = $o['order_status'];
        $color = getStatusColor($status);
        $items = json_decode($o['items_json'], true);
        $step = getStatusStep($status);
        $is_active = in_array($status, ['Placed','Accepted','Preparing','Out for Delivery']);
        $filter_type = $is_active ? 'active' : $status;
    ?>
    <div class="order-card-premium" data-status="<?php echo $filter_type; ?>">
        <div class="oc-header">
            <div class="oc-meta">
                <h3>Order #<?php echo $o['order_id']; ?></h3>
                <p><?php echo date('d M Y, h:i A', strtotime($o['order_date'])); ?></p>
            </div>
            <div class="oc-status" style="background:<?php echo $color; ?>15; color:<?php echo $color; ?>;">
                ● <?php echo $status; ?>
            </div>
        </div>

        <div class="oc-body">
            <?php
            // Prefer image from JSON if available (from newer orders)
            $display_img = "assets/images/default.jpg";
            if(!empty($items[0]['image']) && file_exists("assets/images/".$items[0]['image'])){
                $display_img = "assets/images/".$items[0]['image'];
            } else {
                // DB Fallback by name
                $first_item_name = $items[0]['name'] ?? '';
                $db_res = mysqli_query($conn, "SELECT image FROM foods WHERE name = '$first_item_name' LIMIT 1");
                if($db_row = mysqli_fetch_assoc($db_res)){
                    if(!empty($db_row['image']) && file_exists("assets/images/".$db_row['image'])){
                        $display_img = "assets/images/".$db_row['image'];
                    }
                }
                
                // Final fallback map for hardcoded items or if DB fails
                if($display_img === "assets/images/default.jpg") {
                    $food_images = ["biryani"=>"biryani.jpg","burger"=>"burger.jpg","coffee"=>"coffee.jpg","dosa"=>"dosa.jpg","icecream"=>"icecream.jpg","fries"=>"fries.jpg","momos"=>"momos.jpg","noodles"=>"noodles.jpg","paneer"=>"paneer.jpg","pasta"=>"pasta.jpg","pizza"=>"pizza.jpg","roll"=>"roll.jpg","samosa"=>"samosa.jpg","sandwich"=>"sandwich.jpg","taco"=>"taco.jpg"];
                    foreach($food_images as $key => $img) {
                        if(stripos($first_item_name, $key) !== false) {
                            $display_img = "assets/images/" . $img;
                            break;
                        }
                    }
                }
            }
            ?>
            <div class="oc-main-row">
                <div class="oc-img-container">
                    <img src="<?php echo $display_img; ?>" class="oc-food-img">
                </div>
                <div class="oc-info-col">
                    <div class="oc-food-list">
                        <?php 
                        $item_strings = [];
                        foreach($items as $i) $item_strings[] = "<span class='item-name'>".htmlspecialchars($i['name'])."</span><span class='item-qty'>x".$i['quantity']."</span>";
                        echo implode("<span class='item-sep'>•</span>", $item_strings);
                        ?>
                    </div>
                    <p class="oc-desc">From your favorite premium kitchen</p>
                </div>
            </div>
        </div>

        <?php if($is_active): ?>
        <div class="tracking-timeline-mini">
            <div class="t-mini-bar">
                <div class="t-mini-fill" style="width: <?php echo ($step/5)*100; ?>%;"></div>
            </div>
            <div class="t-mini-steps">
                <span class="<?php if($step>=1) echo 'active'; ?>">Placed</span>
                <span class="<?php if($step>=3) echo 'active'; ?>">Preparing</span>
                <span class="<?php if($step>=4) echo 'active'; ?>">On Way</span>
                <span class="<?php if($step>=5) echo 'active'; ?>">Delivered</span>
            </div>
        </div>
        <?php endif; ?>

        <div class="oc-footer">
            <div class="oc-total">
                <span class="lbl">Total Amount</span>
                <span class="val">₹<?php echo number_format($o['total_amount'], 2); ?></span>
            </div>
            <div class="oc-btns">
                <button class="btn-premium-p btn-p-white" onclick='openModal(<?php echo json_encode($o); ?>)'>Details</button>
                <?php if($status === 'Delivered'): ?>
                    <button class="btn-premium-p btn-p-orange" onclick="reorder('<?php echo htmlspecialchars($o['items_json']); ?>')">Reorder</button>
                    <button class="btn-premium-p btn-p-white" onclick="alert('Downloading invoice...')">📄</button>
                <?php endif; ?>
                <?php if($status === 'Placed'): ?>
                    <button class="btn-premium-p btn-p-white" style="color:#ef4444;" onclick="alert('Cancel request submitted.')">Cancel</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; else: ?>
    <!-- EMPTY STATE -->
    <div class="empty-state-premium reveal-text">
        <div class="empty-illustration">🍱</div>
        <h3>No orders yet</h3>
        <p>Your order history is empty. Time to discover your next favorite meal and experience the joy of fast delivery!</p>
        <a href="menu.php" class="btn-premium-p">
            Explore Menu
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- DETAILS MODAL -->
<div class="premium-modal-overlay" id="orderModal">
    <div class="premium-modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
            <h2 style="font-size:24px; font-weight:900;">Order Summary</h2>
            <button onclick="closeModal()" style="background:#f1f5f9; border:none; width:40px; height:40px; border-radius:50%; font-size:18px; cursor:pointer;">✕</button>
        </div>
        <div id="modalBody"></div>
    </div>
</div>

<div id="toast">🎉 Added to cart!</div>

<script src="script.js"></script>
<script>
function filterOrders(status, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.order-card-premium').forEach(card => {
        if(status === 'all') {
            card.style.display = 'block';
        } else {
            card.style.display = (card.dataset.status === status) ? 'block' : 'none';
        }
    });
}

function openModal(order) {
    const items = JSON.parse(order.items_json);
    let itemsList = items.map(i => {
        let itemImg = "assets/images/default.jpg";
        if(i.image) itemImg = "assets/images/" + i.image;
        
        return `
        <div style="display:flex; align-items:center; gap:15px; padding:12px 0; border-bottom:1px solid #f1f5f9;">
            <div style="width:45px; height:45px; border-radius:10px; overflow:hidden; flex-shrink:0; border:1px solid #eee;">
                <img src="${itemImg}" style="width:100%; height:100%; object-fit:cover;">
            </div>
            <div style="flex:1;">
                <p style="font-weight:700; color:#1e293b; font-size:14px; margin-bottom:2px;">${i.name}</p>
                <p style="color:#94a3b8; font-weight:600; font-size:12px;">₹${i.price} × ${i.quantity}</p>
            </div>
            <span style="font-weight:800; color:#1e293b; font-size:15px;">₹${i.total}</span>
        </div>`;
    }).join('');

    document.getElementById('modalBody').innerHTML = `
        <div style="margin-bottom:25px; background:linear-gradient(135deg, #f8fafc, #f1f5f9); padding:20px; border-radius:20px; border:1px solid #e2e8f0;">
            <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                <div>
                    <p style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; letter-spacing:0.5px;">Order ID</p>
                    <p style="font-size:14px; font-weight:800; color:#1e293b;">#${order.order_id}</p>
                </div>
                <div style="text-align:right;">
                    <p style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; letter-spacing:0.5px;">Payment</p>
                    <p style="font-size:13px; font-weight:700; color:#1e293b;">${order.payment_method} • <span style="color:#10b981;">${order.payment_status}</span></p>
                </div>
            </div>
            <p style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; letter-spacing:0.5px;">Delivery Address</p>
            <p style="font-size:13px; font-weight:600; color:#475569; line-height:1.5;">${order.delivery_address}</p>
        </div>
        <div style="margin-bottom:25px;">
            <p style="font-size:11px; font-weight:800; color:#1e293b; text-transform:uppercase; margin-bottom:15px; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
                <span style="width:20px; height:2px; background:#ff5200;"></span> Order Items
            </p>
            <div style="max-height:300px; overflow-y:auto; padding-right:5px;">
                ${itemsList}
            </div>
            <div style="display:flex; justify-content:space-between; margin-top:25px; padding-top:20px; border-top:2px dashed #e2e8f0;">
                <span style="font-size:18px; font-weight:900; color:#1e293b;">Grand Total</span>
                <span style="font-size:22px; font-weight:900; color:#ff5200;">₹${order.total_amount}</span>
            </div>
        </div>
    `;
    document.getElementById('orderModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('orderModal').style.display = 'none';
}

function reorder(itemsJson) {
    fetch('reorder.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({items: itemsJson})
    }).then(res => res.json()).then(data => {
        if(data.success) {
            showToast("Added to cart! Redirecting...");
            setTimeout(() => window.location.href = 'cart.php', 1200);
        } else {
            alert(data.message || "Failed to reorder.");
        }
    });
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.innerText = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}

// Close modal on escape
window.addEventListener('keydown', (e) => {
    if(e.key === 'Escape') closeModal();
});
</script>
</body>
</html>
