<?php
session_start();
if(!isset($_SESSION['admin'])){ header('Location: admin.php'); exit(); }
require_once 'config.php';

// Secure Delete Logic
if(isset($_POST['delete_fb'])){
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM feedback WHERE id=?");
    $stmt->execute([$id]);
    $_SESSION['toast'] = "Insight purged from Intelligence Hub";
    header("Location: admin_feedback.php");
    exit();
}

// Filtering Logic
$where = [];
$params = [];

if(!empty($_GET['rating'])){
    $where[] = "rating = ?";
    $params[] = (int)$_GET['rating'];
}
if(!empty($_GET['type'])){
    $where[] = "feedback_type = ?";
    $params[] = $_GET['type'];
}

$sql = "SELECT * FROM feedback";
if(!empty($where)){
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedback_list = $stmt->fetchAll();

// Stats for Dashboard
$total_reviews = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$avg_rating = round($pdo->query("SELECT AVG(rating) FROM feedback")->fetchColumn() ?? 0, 1);
$satisfaction = round(($avg_rating / 5) * 100);

// Rating Distribution Data
$distribution = [];
for($i=5; $i>=1; $i--){
    $count = $pdo->query("SELECT COUNT(*) FROM feedback WHERE rating = $i")->fetchColumn();
    $distribution[$i] = [
        'count' => $count,
        'pct' => ($total_reviews > 0) ? round(($count / $total_reviews) * 100) : 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Intelligence | FoodExpress Admin</title>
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
        
        .sentiment-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
        .sent-card { background: #fff; padding: 25px; border-radius: 24px; border: 1px solid var(--z-border); display: flex; align-items: center; gap: 20px; }
        .sent-icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; }

        .intelligence-row { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 30px; }
        .intel-box { background: #fff; padding: 30px; border-radius: 24px; border: 1px solid var(--z-border); }
        .intel-box h4 { font-size: 18px; font-weight: 800; margin-bottom: 25px; }

        /* Rating Distribution Heatmap */
        .heat-row { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .heat-row span { width: 60px; font-size: 12px; font-weight: 800; color: #64748b; }
        .heat-bar-bg { flex: 1; height: 8px; background: #f8fafc; border-radius: 4px; overflow: hidden; }
        .heat-bar-fill { height: 100%; background: #fbbf24; border-radius: 4px; }

        .fb-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 30px; }
        .fb-intel-card { background: #fff; border-radius: 32px; padding: 35px; border: 1px solid var(--z-border); transition: 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); position: relative; }
        .fb-intel-card:hover { transform: translateY(-8px); box-shadow: 0 30px 60px rgba(0,0,0,0.08); border-color: var(--z-red); }
        
        .fb-reaction { position: absolute; top: 35px; right: 35px; font-size: 28px; }
        .fb-header { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
        .fb-avatar { width: 50px; height: 50px; border-radius: 16px; background: #fef2f2; color: var(--z-red); display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 20px; }
        
        .fb-quote { font-size: 15px; color: #475569; line-height: 1.8; margin-bottom: 25px; font-style: italic; border-left: 3px solid #f1f5f9; padding-left: 20px; }
        
        .tag-pill { padding: 6px 14px; border-radius: 10px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .tag-service { background: #eff6ff; color: #2563eb; }
        .tag-recommend { background: #f0fdf4; color: #16a34a; }
        .tag-warning { background: #fef2f2; color: #dc2626; }

        .fb-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--z-border); padding-top: 25px; margin-top: 25px; }
        .fb-email { font-size: 12px; font-weight: 700; color: #94a3b8; }
        .btn-purge { background: #fff1f2; color: #e11d48; border: none; padding: 10px 18px; border-radius: 12px; font-size: 12px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-purge:hover { background: #e11d48; color: #fff; }

        .toast-fb { position: fixed; bottom: 40px; right: 40px; background: #1e293b; color: #fff; padding: 18px 30px; border-radius: 20px; z-index: 5000; font-weight: 700; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.4s; }
        @keyframes slideIn { from { transform: translateX(50px); opacity: 0; } }
    </style>
</head>
<body>

<?php if(isset($_SESSION['toast'])): ?>
    <div class="toast-fb" id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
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
            <li><a href="admin_feedback.php" class="active">⭐ Customer Voices</a></li>
            <li><a href="admin_settings.php">⚙️ System Core</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div style="font-weight: 800; font-size: 15px; color: #64748b;">EXPERIENCE / <span style="color:#111">VOICES</span></div>
            <div style="display:flex; align-items:center; gap:20px;">
                <div style="font-size:20px; cursor:pointer;">🔔</div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=e11d48&color=fff&bold=true" style="width:40px; height:40px; border-radius:12px;">
            </div>
        </header>

        <div class="content-pad">
            <div style="margin-bottom:35px;">
                <h1 style="font-size:32px; font-weight:900; letter-spacing:-1px; margin:0;">Sentiment Intelligence</h1>
                <p style="color:#64748b; font-weight:600; margin:5px 0 0;">Gain cognitive insights from your community's active feedback.</p>
            </div>

            <div class="sentiment-grid">
                <div class="sent-card">
                    <div class="sent-icon" style="background:#f0fdf4; color:#16a34a;">⭐</div>
                    <div style="line-height:1.2;"><h3><?php echo $avg_rating; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Avg Rating</p></div>
                </div>
                <div class="sent-card">
                    <div class="sent-icon" style="background:#eff6ff; color:#2563eb;">🧠</div>
                    <div style="line-height:1.2;"><h3><?php echo $satisfaction; ?>%</h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Net Sentiment</p></div>
                </div>
                <div class="sent-card">
                    <div class="sent-icon" style="background:#f5f3ff; color:#7c3aed;">💬</div>
                    <div style="line-height:1.2;"><h3><?php echo $total_reviews; ?></h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Total Voices</p></div>
                </div>
                <div class="sent-card">
                    <div class="sent-icon" style="background:#fff7ed; color:#c2410c;">⚡</div>
                    <div style="line-height:1.2;"><h3>Active</h3><p style="font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase;">Momentum</p></div>
                </div>
            </div>

            <div class="intelligence-row">
                <div class="intel-box">
                    <h4>Rating Distribution Map</h4>
                    <?php foreach($distribution as $stars => $data): ?>
                    <div class="heat-row">
                        <span><?php echo $stars; ?> Stars</span>
                        <div class="heat-bar-bg"><div class="heat-bar-fill" style="width: <?php echo $data['pct']; ?>%;"></div></div>
                        <span style="width:35px; text-align:right; font-size:12px; font-weight:800; color:#94a3b8;"><?php echo $data['pct']; ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="intel-box" style="display:flex; flex-direction:column; justify-content:center; text-align:center;">
                    <div style="font-size:48px; margin-bottom:15px;">🤩</div>
                    <h3 style="margin:0;">Community Health</h3>
                    <p style="color:#16a34a; font-weight:800; margin-top:5px;">GROWING POSITIVELY</p>
                </div>
            </div>

            <div class="fb-grid">
                <?php foreach($feedback_list as $fb): 
                    $name = $fb['name'] ?? 'Guest User';
                ?>
                <div class="fb-intel-card">
                    <div class="fb-reaction"><?php echo $fb['reaction'] ?? '😊'; ?></div>
                    <div class="fb-header">
                        <div class="fb-avatar"><?php echo strtoupper(substr($name, 0, 1)); ?></div>
                        <div>
                            <h4 style="margin:0; font-size:16px; font-weight:800;"><?php echo htmlspecialchars($name); ?></h4>
                            <p style="margin:0; font-size:12px; color:#94a3b8; font-weight:700;"><?php echo date('d M, H:i', strtotime($fb['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div style="color:#fbbf24; font-size:14px; margin-bottom:15px;">
                        <?php for($i=1;$i<=5;$i++) echo $i <= $fb['rating'] ? '★' : '☆'; ?>
                    </div>

                    <div class="fb-quote">
                        "<?php echo nl2br(htmlspecialchars($fb['message'])); ?>"
                    </div>

                    <?php if(!empty($fb['image'])): ?>
                        <img src="<?php echo $fb['image']; ?>" style="width:100%; height:200px; object-fit:cover; border-radius:20px; margin-bottom:20px; cursor:pointer;" onclick="window.open(this.src)">
                    <?php endif; ?>

                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <span class="tag-pill tag-service"><?php echo htmlspecialchars($fb['feedback_type']); ?></span>
                        <span class="tag-pill <?php echo $fb['recommend'] == 'Yes' ? 'tag-recommend' : 'tag-warning'; ?>">
                            <?php echo $fb['recommend'] == 'Yes' ? '✅ Recommends' : '❌ Critical'; ?>
                        </span>
                    </div>

                    <div class="fb-footer">
                        <div class="fb-email"><?php echo htmlspecialchars($fb['email'] ?? 'hidden@user.com'); ?></div>
                        <form method="POST" onsubmit="return confirm('Archive this voice from history?');">
                            <input type="hidden" name="id" value="<?php echo $fb['id']; ?>">
                            <button type="submit" name="delete_fb" class="btn-purge">Purge Voice</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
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