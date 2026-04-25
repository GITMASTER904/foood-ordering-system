<?php
/**
 * includes/nav.php — Zomato-Inspired Premium Navbar
 */
if(!isset($page)) $page = '';
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$is_logged  = isset($_SESSION['user']);
?>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
    --z-red: #e11d48;
    --z-text: #1c1c1c;
    --z-gray: #696969;
    --z-border: #e8e8e8;
    --z-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.z-nav {
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 10%; height: 72px; background: #fff;
    position: sticky; top: 0; z-index: 1000;
    font-family: 'Plus Jakarta Sans', sans-serif;
    border-bottom: 1px solid var(--z-border);
    transition: 0.3s;
}
.z-nav.scrolled { height: 64px; box-shadow: var(--z-shadow); }

.z-brand {
    display: flex; align-items: center; gap: 8px;
    font-size: 26px; font-weight: 900; color: var(--z-text);
    text-decoration: none; letter-spacing: -1.2px;
}
.z-brand span { color: var(--z-red); }

/* Search Bar Mockup (Zomato Style) */
.z-search-container {
    flex: 1; max-width: 600px; margin: 0 40px;
    display: flex; align-items: center; background: #fff;
    border: 1px solid var(--z-border); border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04); height: 44px;
    overflow: hidden;
}
.z-loc-box {
    display: flex; align-items: center; gap: 8px; padding: 0 15px;
    border-right: 1px solid var(--z-border); color: var(--z-red);
    font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap;
}
.z-search-box {
    flex: 1; display: flex; align-items: center; gap: 10px; padding: 0 15px;
}
.z-search-box input {
    border: none; outline: none; width: 100%; font-size: 14px;
    color: var(--z-text); font-weight: 500;
}
.z-search-box input::placeholder { color: #999; }

.z-nav-links { display: flex; align-items: center; gap: 30px; }
.z-nav-links a {
    text-decoration: none; font-size: 15px; font-weight: 500;
    color: var(--z-gray); transition: 0.2s;
}
.z-nav-links a:hover, .z-nav-links a.active { color: var(--z-red); }

.z-user-btn {
    display: flex; align-items: center; gap: 10px; cursor: pointer;
    position: relative; padding: 5px;
}
.z-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: #fce8f3; color: var(--z-red);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 14px;
}
.z-user-name { font-size: 14px; font-weight: 700; color: var(--z-text); }

.z-cart-btn {
    position: relative; display: flex; align-items: center;
    text-decoration: none; color: var(--z-text); font-weight: 600; font-size: 15px;
}
.z-cart-badge {
    position: absolute; top: -8px; right: -12px;
    background: var(--z-red); color: #fff;
    font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 20px;
}

/* User Dropdown Premium */
.z-dropdown {
    position: absolute; top: calc(100% + 5px); right: 0;
    width: 240px; background: rgba(255, 255, 255, 0.95); 
    backdrop-filter: blur(20px); border-radius: 18px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.12); border: 1px solid rgba(255,255,255,0.7);
    padding: 12px; display: none; animation: zFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    z-index: 2000;
}
.z-dropdown::before {
    content: '';
    position: absolute;
    top: -15px;
    left: 0;
    width: 100%;
    height: 15px;
}
@keyframes zFadeIn { 
    from { opacity: 0; transform: translateY(10px) scale(0.98); } 
    to { opacity: 1; transform: translateY(0) scale(1); } 
}
.z-user-btn:hover .z-dropdown { display: block; }

.z-dropdown-header {
    padding: 8px 12px 15px; border-bottom: 1px solid #f1f5f9; margin-bottom: 10px;
}
.z-dropdown-header h5 { font-size: 13px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }

.z-dropdown a {
    display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px;
    font-size: 15px; font-weight: 600; color: #4b5563;
    text-decoration: none; transition: 0.3s;
}
.z-dropdown a span.icon { font-size: 18px; width: 24px; text-align: center; }
.z-dropdown a:hover { background: #fef2f2; color: var(--z-red); transform: translateX(5px); }
.z-dropdown .divider { height: 1px; background: #f1f5f9; margin: 10px 0; }
.z-dropdown a.logout-link { color: #ef4444; }
.z-dropdown a.logout-link:hover { background: #fef2f2; color: #dc2626; }

/* Mobile Menu */
.z-menu-toggle { display: none; font-size: 24px; cursor: pointer; }

@media (max-width: 1100px) {
    .z-search-container { display: none; }
}
@media (max-width: 768px) {
    .z-nav-links { display: none; }
    .z-menu-toggle { display: block; }
}
</style>

<nav class="z-nav" id="zNav">
    <a href="index.php" class="z-brand">
        <span style="color:var(--z-red);">Food</span><span style="color:var(--z-text); margin-left:5px;">Express</span>
    </a>

    <!-- Zomato Style Search -->
    <div class="z-search-container">
        <div class="z-loc-box">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            India
        </div>
        <form class="z-search-box" action="menu.php" method="get">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#999" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="search" placeholder="Search for restaurant, cuisine or a dish">
        </form>
    </div>

    <div class="z-nav-links">
        <a href="index.php" class="<?php echo $page==='home'?'active':''; ?>">Home</a>
        <a href="menu.php" class="<?php echo $page==='menu'?'active':''; ?>">Menu</a>
        <a href="feedback.php" class="<?php echo $page==='feedback'?'active':''; ?>">Feedback</a>
        
        <a href="cart.php" class="z-cart-btn">
            Cart
            <?php if($cart_count > 0): ?><span class="z-cart-badge"><?php echo $cart_count; ?></span><?php endif; ?>
        </a>

        <?php if($is_logged): ?>
            <div class="z-user-btn">
                <div class="z-avatar"><?php echo strtoupper(substr($_SESSION['user'], 0, 1)); ?></div>
                <div class="z-user-name"><?php echo explode(' ', htmlspecialchars($_SESSION['user']))[0]; ?></div>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="6 9 12 15 18 9"/></svg>
                
                <div class="z-dropdown">
                    <div class="z-dropdown-header">
                        <h5>Account Settings</h5>
                    </div>
                    <a href="my_orders.php"><span class="icon">🛍️</span> My Orders</a>
                    <a href="feedback.php"><span class="icon">⭐</span> Write Review</a>
                    <div class="divider"></div>
                    <a href="admin_feedback.php"><span class="icon">🛡️</span> Admin Panel</a>
                    <a href="logout.php" class="logout-link"><span class="icon">🚪</span> Logout</a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php" style="color: var(--z-text); font-weight: 700;">Log in</a>
            <a href="register.php" style="color: var(--z-red); font-weight: 800;">Sign up</a>
        <?php endif; ?>
    </div>

    <div class="z-menu-toggle">☰</div>
</nav>

<script>
window.addEventListener('scroll', function() {
    const nav = document.getElementById('zNav');
    if (window.scrollY > 40) {
        nav.classList.add('scrolled');
    } else {
        nav.classList.remove('scrolled');
    }
});
</script>
