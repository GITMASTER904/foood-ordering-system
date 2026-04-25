<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
if(!isset($_SESSION['admin'])){ header('Location: admin.php'); exit(); }

$conn = mysqli_connect("localhost","root","","food_order_db");
if(!$conn){ die("Database connection failed: " . mysqli_connect_error()); }

// --- SELF-HEALING DATABASE MIGRATION (Safe & Robust) ---
$conn->query("CREATE TABLE IF NOT EXISTS food_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(100),
    image VARCHAR(255) DEFAULT 'default.jpg',
    stock INT DEFAULT 100,
    status VARCHAR(50) DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Check and Add missing columns safely to avoid "Incorrect table definition" error
$columns_to_check = [
    'description' => "TEXT AFTER name",
    'category'    => "VARCHAR(100) AFTER price",
    'stock'       => "INT DEFAULT 100 AFTER image",
    'status'      => "VARCHAR(50) DEFAULT 'Available' AFTER stock",
    'created_at'  => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER status"
];

foreach ($columns_to_check as $col => $definition) {
    $check = $conn->query("SHOW COLUMNS FROM food_items LIKE '$col'");
    if($check->num_rows == 0) {
        $conn->query("ALTER TABLE food_items ADD $col $definition");
    }
}

// Auto-seed if empty for immediate visual feedback
$count_res = mysqli_query($conn, "SELECT COUNT(*) as c FROM food_items");
$count_row = mysqli_fetch_assoc($count_res);
if($count_row['c'] == 0){
    $conn->query("INSERT INTO food_items (name, description, price, category, image, stock, status) VALUES 
    ('Signature Truffle Burger', 'Premium wagyu beef with black truffle aioli', 499.00, 'Burger', 'burger.jpg', 50, 'Available'),
    ('Royal Hyderabadi Biryani', 'Authentic slow-cooked saffron biryani', 349.00, 'Biryani', 'biryani.jpg', 30, 'Available'),
    ('Artisanal Pepperoni Pizza', 'Hand-stretched sourdough with spicy pepperoni', 599.00, 'Pizza', 'pizza.jpg', 20, 'Available')");
}

// --- CRUD OPERATIONS ---

// Create / Update
if(isset($_POST['save_food'])){
    $id = (int)$_POST['id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $cat = mysqli_real_escape_string($conn, $_POST['category']);
    $stock = (int)$_POST['stock'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $image = $_FILES['image']['name'];
    if($image){
        $target = "assets/images/" . basename($image);
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
    } else {
        $image = $_POST['existing_image'];
        if(empty($image)) $image = 'default.jpg';
    }

    if($id > 0){
        $stmt = $conn->prepare("UPDATE food_items SET name=?, description=?, price=?, category=?, image=?, stock=?, status=? WHERE id=?");
        $stmt->bind_param("ssdisssi", $name, $desc, $price, $cat, $image, $stock, $status, $id);
        $stmt->execute();
        $_SESSION['toast'] = "Delicacy parameters recalibrated";
    } else {
        $stmt = $conn->prepare("INSERT INTO food_items (name, description, price, category, image, stock, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdisss", $name, $desc, $price, $cat, $image, $stock, $status);
        $stmt->execute();
        $_SESSION['toast'] = "New delicacy deployed to ecosystem";
    }
    header("Location: admin_menu.php"); exit();
}

// Delete
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM food_items WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['toast'] = "Inventory asset purged";
    header("Location: admin_menu.php"); exit();
}

// Search & Filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : "";
$filter_cat = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : "";

$query = "SELECT * FROM food_items WHERE 1=1";
if(!empty($search)) $query .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
if(!empty($filter_cat)) $query .= " AND category = '$filter_cat'";
$query .= " ORDER BY id DESC";

$res = mysqli_query($conn, $query);
$items = [];
while($row = mysqli_fetch_assoc($res)) $items[] = $row;

// Metrics
$total_v = count($items);
$out_of_stock = 0;
foreach($items as $it) if($it['stock'] <= 0) $out_of_stock++;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Intelligence | FoodExpress Admin</title>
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
        
        .intel-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
        .metric-card { background: #fff; padding: 25px; border-radius: 24px; border: 1px solid var(--z-border); display: flex; align-items: center; gap: 20px; }
        .metric-icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; }

        .filter-bar { display: flex; gap: 20px; margin-bottom: 30px; align-items: center; }
        .z-search-wrap { position: relative; flex: 1; }
        .z-search-wrap input { width: 100%; padding: 14px 20px 14px 50px; border-radius: 16px; border: 1.5px solid var(--z-border); background: #f8fafc; font-weight: 600; outline: none; }
        .z-search-wrap .icon { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #94a3b8; }

        .item-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px; }
        .intel-card { background: #fff; border-radius: 32px; border: 1px solid var(--z-border); overflow: hidden; transition: 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); position: relative; }
        .intel-card:hover { transform: translateY(-10px); box-shadow: 0 30px 60px rgba(0,0,0,0.1); border-color: var(--z-red); }
        
        .card-img { width: 100%; height: 200px; object-fit: cover; }
        .card-content { padding: 25px; }
        .card-cat { font-size: 11px; font-weight: 800; color: var(--z-red); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .card-title { font-size: 18px; font-weight: 900; color: #111; margin-bottom: 8px; }
        .card-desc { font-size: 13px; color: #64748b; line-height: 1.6; margin-bottom: 20px; height: 40px; overflow: hidden; }
        
        .card-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-top: 15px; border-top: 1px solid #f1f5f9; }
        .meta-price { font-size: 20px; font-weight: 900; color: #111; }
        .meta-stock { font-size: 12px; font-weight: 700; color: #94a3b8; }

        .card-actions { display: grid; grid-template-columns: 1fr auto; gap: 10px; }
        .btn-card { padding: 12px; border-radius: 14px; font-size: 12px; font-weight: 800; cursor: pointer; transition: 0.3s; border: none; }
        .btn-edit { background: #f1f5f9; color: #475569; }
        .btn-delete { background: #fff1f2; color: #e11d48; width: 45px; display: flex; align-items: center; justify-content: center; }
        .btn-delete:hover { background: #e11d48; color: #fff; }

        .deploy-btn { position: fixed; bottom: 40px; right: 40px; background: #111; color: #fff; padding: 20px 40px; border-radius: 20px; font-weight: 900; cursor: pointer; box-shadow: 0 20px 40px rgba(0,0,0,0.2); transition: 0.3s; z-index: 1000; border: none; }
        .deploy-btn:hover { background: var(--z-red); transform: translateY(-5px); }

        .z-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(10px); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
        .modal-box { background: #fff; width: 100%; max-width: 600px; border-radius: 40px; padding: 50px; animation: modalIn 0.4s; }
        @keyframes modalIn { from { transform: scale(0.9); opacity: 0; } }

        .z-input { width: 100%; padding: 16px 20px; border-radius: 16px; border: 1.5px solid #f1f5f9; background: #f8fafc; font-size: 14px; font-weight: 700; outline: none; margin-bottom: 20px; transition: 0.3s; }
        .z-input:focus { border-color: var(--z-red); background: #fff; }

        .toast-notif { position: fixed; bottom: 40px; left: 40px; background: #1e293b; color: #fff; padding: 18px 35px; border-radius: 20px; z-index: 5000; font-weight: 800; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; border-left: 5px solid var(--z-red); }
        @keyframes slideIn { from { transform: translateX(-50px); opacity: 0; } }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-notif" id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
<?php endif; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><span style="color:var(--z-red);">Food</span><span style="color:#fff; margin-left:8px;">Express</span></div>
        <ul class="sidebar-menu">
            <li class="menu-label">Intelligence</li>
            <li><a href="admin.php">📊 Overview</a></li>
            <li><a href="admin_orders.php">📦 Live Orders</a></li>
            <li><a href="admin_menu.php" class="active">🍕 Menu Engine</a></li>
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
            <div style="font-weight: 800; font-size: 15px; color: #64748b;">INVENTORY / <span style="color:#111">MENU INTELLIGENCE</span></div>
            <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
        </header>

        <div class="content-pad">
            <div style="margin-bottom:40px;">
                <h1 style="font-size:32px; font-weight:900; letter-spacing:-1px; margin:0;">Delicacy Ecosystem</h1>
                <p style="color:#64748b; font-weight:600; margin:5px 0 0;">Managing high-performance culinary assets and stock levels.</p>
            </div>

            <div class="intel-metrics">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f0fdf4; color:#16a34a;">🍲</div>
                    <div style="line-height:1.2;"><h3><?php echo $total_v; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Live Items</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#fef2f2; color:#dc2626;">📉</div>
                    <div style="line-height:1.2;"><h3><?php echo $out_of_stock; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Out of Stock</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#eff6ff; color:#2563eb;">📦</div>
                    <div style="line-height:1.2;"><h3>Active</h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Inventory Sync</p></div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f5f3ff; color:#7c3aed;">⚡</div>
                    <div style="line-height:1.2;"><h3>Optimal</h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">System Health</p></div>
                </div>
            </div>

            <div class="filter-bar">
                <form class="z-search-wrap" method="GET">
                    <span class="icon">🔍</span>
                    <input type="text" name="search" placeholder="Search delicacies by name or keywords..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <select onchange="location.href='admin_menu.php?category='+this.value" class="z-input" style="width:200px; margin:0;">
                    <option value="">All Categories</option>
                    <option value="Burger" <?php if($filter_cat=='Burger') echo 'selected'; ?>>Burger</option>
                    <option value="Pizza" <?php if($filter_cat=='Pizza') echo 'selected'; ?>>Pizza</option>
                    <option value="Biryani" <?php if($filter_cat=='Biryani') echo 'selected'; ?>>Biryani</option>
                    <option value="Dessert" <?php if($filter_cat=='Dessert') echo 'selected'; ?>>Dessert</option>
                </select>
            </div>

            <div class="item-grid">
                <?php foreach($items as $f): 
                    $img = $f['image'];
                    if(!file_exists("assets/images/$img") || empty($img)) $img = "default.jpg";
                ?>
                <div class="intel-card">
                    <img src="assets/images/<?php echo $img; ?>" class="card-img">
                    <div class="card-content">
                        <div class="card-cat"><?php echo htmlspecialchars($f['category'] ?? 'General'); ?></div>
                        <div class="card-title"><?php echo htmlspecialchars($f['name']); ?></div>
                        <p class="card-desc"><?php echo htmlspecialchars($f['description']); ?></p>
                        
                        <div class="card-meta">
                            <div class="meta-price">₹<?php echo number_format($f['price']); ?></div>
                            <div class="meta-stock">Stock: <?php echo $f['stock']; ?> units</div>
                        </div>

                        <div class="card-actions">
                            <button class="btn-card btn-edit" onclick='openEditModal(<?php echo json_encode($f); ?>)'>Update Parameters</button>
                            <a href="admin_menu.php?delete=<?php echo $f['id']; ?>" class="btn-card btn-delete" onclick="return confirm('Purge this delicacy permanently?')">🗑️</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<button class="deploy-btn" onclick="openAddModal()">+ Deploy New Delicacy</button>

<div class="z-modal" id="intelModal">
    <div class="modal-box">
        <h2 id="modalTitle" style="font-size:32px; font-weight:900; margin-bottom:10px; letter-spacing:-1px;">Deploy Delicacy</h2>
        <p style="color:#64748b; font-weight:600; margin-bottom:30px;">Maintain the high-performance culinary ecosystem.</p>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="f_id" value="0">
            <input type="hidden" name="existing_image" id="f_existing_img">
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div class="z-field"><label>Delicacy Name</label><input type="text" name="name" id="f_name" class="z-input" required></div>
                <div class="z-field"><label>Category</label>
                    <select name="category" id="f_cat" class="z-input">
                        <option value="Burger">Burger</option>
                        <option value="Pizza">Pizza</option>
                        <option value="Biryani">Biryani</option>
                        <option value="Dessert">Dessert</option>
                    </select>
                </div>
            </div>

            <div class="z-field"><label>Ecosystem Description</label><textarea name="description" id="f_desc" class="z-input" style="height:80px;"></textarea></div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div class="z-field"><label>Valuation (INR)</label><input type="number" step="0.01" name="price" id="f_price" class="z-input" required></div>
                <div class="z-field"><label>Stock Level</label><input type="number" name="stock" id="f_stock" class="z-input" required></div>
            </div>

            <div class="z-field"><label>Visual Identity (Image)</label><input type="file" name="image" class="z-input"></div>

            <div style="display:flex; gap:20px; margin-top:10px;">
                <button type="submit" name="save_food" class="deploy-btn" style="position:static; flex:2;">Commit Delicacy ❯</button>
                <button type="button" onclick="closeModal()" class="btn-card" style="flex:1; background:#f1f5f9; border-radius:20px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').innerText = "Deploy New Delicacy";
        document.getElementById('f_id').value = 0;
        document.getElementById('f_name').value = "";
        document.getElementById('f_desc').value = "";
        document.getElementById('f_price').value = "";
        document.getElementById('f_stock').value = "100";
        document.getElementById('intelModal').style.display = 'flex';
    }

    function openEditModal(data) {
        document.getElementById('modalTitle').innerText = "Update Parameters";
        document.getElementById('f_id').value = data.id;
        document.getElementById('f_name').value = data.name;
        document.getElementById('f_desc').value = data.description;
        document.getElementById('f_price').value = data.price;
        document.getElementById('f_stock').value = data.stock;
        document.getElementById('f_cat').value = data.category;
        document.getElementById('f_existing_img').value = data.image;
        document.getElementById('intelModal').style.display = 'flex';
    }

    function closeModal() { document.getElementById('intelModal').style.display = 'none'; }

    setTimeout(()=>{
        let t = document.getElementById('toast');
        if(t){ t.style.opacity = '0'; t.style.transform = 'translateX(-20px)'; setTimeout(()=>t.remove(), 500); }
    }, 3000);
</script>

</body>
</html>
