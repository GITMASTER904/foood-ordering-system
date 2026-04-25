<?php
error_reporting(0);
session_start();

$conn = mysqli_connect("localhost","root","","food_order_db");

/* ADD TO CART */
if(isset($_POST['add_cart'])){
  $id    = $_POST['id'];
  $name  = $_POST['name'];
  $price = $_POST['price'];
  $qty   = $_POST['quantity'];
  $image = $_POST['image']; // Added image
  $total = $price * $qty;
  $_SESSION['cart'][] = [
    "id"       => $id,
    "name"     => $name,
    "price"    => $price,
    "quantity" => $qty,
    "image"    => $image, // Store image in session
    "total"    => $total
  ];
  header("Location: menu.php?added=1");
  exit();
}

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

$search = "";
if(isset($_GET['search'])){
  $search = $_GET['search'];
  $result = mysqli_query($conn,"SELECT * FROM foods WHERE name LIKE '%$search%'");
}else{
  $result = mysqli_query($conn,"SELECT * FROM foods");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>FoodExpress — Premium Menu</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<?php $page='menu'; include 'includes/nav.php'; ?>

<!-- FLOATING CART -->
<div class="floating-cart" onclick="window.location.href='cart.php'">
  🛒 <span class="cart-count-badge" id="cart-count"><?php echo $cart_count; ?></span>
</div>

<!-- MENU HEADER -->
<header class="menu-header" id="menu-video-header">
  <video autoplay muted loop playsinline preload="auto" class="header-video" id="menuVideo" poster="assets/images/burger.jpg" onplay="this.classList.add('loaded')">
    <source src="https://v1.pinimg.com/videos/mc/720p/17/3a/b1/173ab104b03febb134ee7649e08d9ff3.mp4" type="video/mp4">
  </video>
  <div class="menu-header-overlay"></div>
  <div class="menu-header-content">
    <div class="menu-badge reveal-text">🍽️ Our Signature Selection</div>
    <h1 class="reveal-text delay-1">Explore Our <span>Delicious</span> Menu</h1>
    <p class="reveal-text delay-2">Crafted with passion, delivered with speed. Discover flavors that excite.</p>
    
    <!-- Search Bar Removed as per request -->
  </div>
</header>

<!-- PANORAMIC SPECIAL OFFERS -->
<section class="special-offers">
  <div class="section-container">
    <div class="section-top">
      <h2>🔥 Limited Time Deals</h2>
      <div class="countdown">Ends in <span id="timer">02:45:00</span></div>
    </div>
    
    <div class="offer-grid">
      <!-- OFFER 1: BIRYANI -->
      <div class="offer-card">
        <div class="offer-bg" style="background-image: url('assets/images/biryani_feast_promo.png');"></div>
        <div class="offer-overlay"></div>
        <div class="offer-content">
          <div class="offer-tag">Buy 1 Get 1 Free</div>
          <h3>Royal Biryani Feast</h3>
          <p>Order any Chicken or Mutton Biryani and get another absolutely free.</p>
          <button class="btn-claim" onclick="openOffersModal('biryani')">Claim Offer →</button>
        </div>
      </div>

      <!-- OFFER 2: PIZZA -->
      <div class="offer-card">
        <div class="offer-bg" style="background-image: url('https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&q=80&w=2070');"></div>
        <div class="offer-overlay"></div>
        <div class="offer-content">
          <div class="offer-tag">Flat 50% OFF</div>
          <h3>Italian Pizza Fest</h3>
          <p>Enjoy a delicious 50% discount on all premium large pizzas today.</p>
          <button class="btn-claim" onclick="openOffersModal('pizza')">View Menu →</button>
        </div>
      </div>
    </div>
  </div>
</section>

  <!-- MENU MAIN AREA -->
  <section class="menu-main">
    <div class="section-container">
      <!-- CONTROLS ROW -->
      <div class="menu-controls-row">
        <!-- CATEGORY TABS -->
        <div class="category-tabs" id="category-tabs">
          <button class="cat-tab active" data-cat="all">🍽 All</button>
          <button class="cat-tab" data-cat="pizza">🍕 Pizza</button>
          <button class="cat-tab" data-cat="burger">🍔 Burger</button>
          <button class="cat-tab" data-cat="biryani">🍛 Biryani</button>
          <button class="cat-tab" data-cat="chinese">🍜 Chinese</button>
          <button class="cat-tab" data-cat="south-indian">🥞 South Indian</button>
          <button class="cat-tab" data-cat="desserts">🍦 Desserts</button>
          <button class="cat-tab" data-cat="drinks">🥤 Drinks</button>
        </div>

        <!-- SORT DROPDOWN -->
        <div class="sort-dropdown">
          <select id="sort-select">
            <option value="popular">🔥 Popular Items</option>
            <option value="rating">⭐ Top Rated</option>
            <option value="fast">⚡ Fast Delivery</option>
            <option value="low-high">💰 Price: Low to High</option>
            <option value="high-low">💎 Price: High to Low</option>
          </select>
        </div>
      </div>

    <!-- FOOD GRID -->
    <div class="food-grid" id="food-grid">
    <?php
    if($result && mysqli_num_rows($result) > 0):
      $i = 0;
      while($row = mysqli_fetch_assoc($result)):
        $image = "assets/images/default.jpg";
        if(!empty($row['image']) && file_exists("assets/images/".$row['image'])){
          $image = "assets/images/".$row['image'];
        }
        $i++;
        $old_price = $row['price'] + rand(50, 150); // mock old price
        $rating = (rand(40, 49) / 10); // mock rating 4.0 - 4.9
        $time = rand(15, 45); // mock delivery time
        
        // Assign mock category for JS filter demo
        $cats = ['pizza', 'burger', 'biryani', 'chinese', 'desserts', 'drinks'];
        $rand_cat = $cats[array_rand($cats)];
        // Very basic logic to assign veg/nonveg
        $is_veg = !preg_match('/chicken|meat|beef|mutton|fish/i', $row['name']);
    ?>
      <div class="food-card" data-category="<?php echo $rand_cat; ?>">
        <button class="wishlist-btn">❤️</button>
        <div class="food-img-wrap">
          <img src="<?php echo $image; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
          <?php if($is_veg): ?>
            <div class="badge"><span style="color:#059669;">●</span> Veg</div>
          <?php else: ?>
            <div class="badge"><span style="color:#dc2626;">▲</span> Non-Veg</div>
          <?php endif; ?>
          <button class="quick-view">Quick View</button>
        </div>
        <div class="food-info">
          <div class="food-meta">
            <span class="rating">⭐ <?php echo $rating; ?></span>
            <span class="time">🕒 <?php echo $time; ?> mins</span>
          </div>
          <h3 class="food-title"><?php echo htmlspecialchars($row['name']); ?></h3>
          <p class="food-desc">Authentic and delicious <?php echo htmlspecialchars($row['name']); ?> prepared with the freshest ingredients.</p>
          
          <form method="POST" class="food-price-row">
            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($row['name']); ?>">
            <input type="hidden" name="price" value="<?php echo $row['price']; ?>">
            <input type="hidden" name="image" value="<?php echo $row['image']; ?>">
            
            <div class="price">
              <span class="current-price">₹<?php echo $row['price']; ?></span>
              <span class="old-price">₹<?php echo $old_price; ?></span>
            </div>
            
            <div class="action-wrap">
              <div class="qty-selector">
                <button type="button" class="qty-btn minus" onclick="updateQty(this, -1)">-</button>
                <input type="text" name="quantity" value="1" readonly class="qty-input">
                <button type="button" class="qty-btn plus" onclick="updateQty(this, 1)">+</button>
              </div>
              <button type="submit" name="add_cart" class="add-btn">Add</button>
            </div>
          </form>
        </div>
      </div>
    <?php endwhile; else: ?>
      <div class="empty-state">
        <span class="icon">🍳</span>
        <h3>No dishes found</h3>
        <p>We couldn't find anything matching your search. Try another keyword!</p>
      </div>
    <?php endif; ?>
    </div>
  </div>
</section>

<!-- TOAST NOTIFICATION -->
<div class="toast-msg" id="toast">
  <div class="toast-icon">✅</div>
  <div>
    <h4 style="font-size: 15px; font-weight: 700; margin-bottom: 2px;">Added to Cart!</h4>
    <p style="font-size: 13px; color: rgba(255,255,255,0.7);">Item has been successfully added.</p>
  </div>
</div>

<!-- OFFERS MODAL -->
<div class="z-modal" id="offersModal">
    <div class="modal-overlay" onclick="closeOffersModal()"></div>
    <div class="modal-content-wrapper" style="max-width: 900px;">
        <button class="modal-close-btn" onclick="closeOffersModal()">✕</button>
        <div class="modal-header" style="border: none; padding-bottom: 0;">
            <div class="modal-badge">🔥 EXCLUSIVE MEGA DEALS</div>
            <h2 id="offerTitle" style="font-size: 36px; letter-spacing: -1.5px; margin-top: 10px;">Select Your Combo</h2>
        </div>
        <div class="modal-body" id="offerBody" style="padding: 30px;">
            <!-- Combo Grid will be injected here -->
        </div>
    </div>
</div>

<style>
.z-modal { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
.z-modal.active { display: flex; }
.modal-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); }
.modal-content-wrapper { position: relative; background: #fff; width: 100%; border-radius: 40px; overflow: hidden; animation: modalSlide 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
@keyframes modalSlide { from { transform: translateY(50px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
.modal-close-btn { position: absolute; top: 25px; right: 25px; background: #fff; border: none; width: 40px; height: 40px; border-radius: 50%; font-size: 20px; cursor: pointer; z-index: 100; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: 0.3s; }
.modal-close-btn:hover { background: var(--primary); color: #fff; transform: rotate(90deg); }

.combo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.combo-card { 
    background: #f8fafc; border-radius: 28px; padding: 24px; border: 1px solid #e2e8f0; 
    display: flex; gap: 20px; align-items: center; transition: 0.3s; cursor: pointer;
}
.combo-card:hover { transform: translateY(-5px); background: #fff; box-shadow: 0 20px 40px rgba(0,0,0,0.05); border-color: var(--primary-soft); }
.combo-img { width: 120px; height: 120px; border-radius: 20px; object-fit: cover; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
.combo-info h4 { font-size: 18px; font-weight: 800; color: #1e293b; margin-bottom: 6px; }
.combo-info p { font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 12px; }
.combo-price { font-size: 20px; font-weight: 900; color: var(--primary); display: flex; align-items: center; gap: 8px; }
.combo-price span { font-size: 14px; color: #94a3b8; text-decoration: line-through; font-weight: 600; }
</style>

<script>
const combosData = {
    'biryani': {
        title: "Mega Biryani Combos",
        items: [
            {
                name: "Royal Duo Pack",
                desc: "2 Chicken Biryani + 2 Thums Up (250ml) + Extra Salan & Raita",
                price: 549,
                old: 899,
                img: "https://images.unsplash.com/photo-1563379091339-03b21bc4a4f8?auto=format&fit=crop&q=80&w=200"
            },
            {
                name: "Biryani Party Box",
                desc: "3 Hyderabadi Biryanis + 1 Plate Chicken 65 + 1L Beverage",
                price: 999,
                old: 1499,
                img: "https://images.unsplash.com/photo-1589302168068-964664d93dc0?auto=format&fit=crop&q=80&w=200"
            }
        ]
    },
    'pizza': {
        title: "Italian Pizza Combos",
        items: [
            {
                name: "Pizza & Wings Duo",
                desc: "1 Large Farmhouse Pizza + 4pcs Chicken Wings + Garlic Bread",
                price: 699,
                old: 1199,
                img: "https://images.unsplash.com/photo-1594007654729-407eedc4be65?auto=format&fit=crop&q=80&w=200"
            },
            {
                name: "Family Pizza Feast",
                desc: "2 Medium Pizzas + 1 Stuffed Garlic Bread + 1.25L Pepsi",
                price: 849,
                old: 1599,
                img: "https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&q=80&w=200"
            }
        ]
    }
};

function openOffersModal(type) {
    const data = combosData[type];
    if(!data) return;

    document.getElementById('offerTitle').innerText = data.title;
    const container = document.getElementById('offerBody');
    
    let html = '<div class="combo-grid">';
    data.items.forEach(item => {
        html += `
            <div class="combo-card" onclick="addComboToCart('${item.name}', ${item.price})">
                <img src="${item.img}" class="combo-img" alt="${item.name}">
                <div class="combo-info">
                    <h4>${item.name}</h4>
                    <p>${item.desc}</p>
                    <div class="combo-price">₹${item.price} <span>₹${item.old}</span></div>
                    <div style="margin-top:10px; font-size:12px; font-weight:800; color:var(--primary);">+ ADD TO CART</div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
    document.getElementById('offersModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeOffersModal() {
    document.getElementById('offersModal').classList.remove('active');
    document.body.style.overflow = 'auto';
}

function addComboToCart(name, price) {
    // Mock add to cart logic for combo
    const toast = document.getElementById('toast');
    toast.classList.add('show');
    setTimeout(()=> toast.classList.remove('show'), 3000);
    closeOffersModal();
}

// Qty update
function updateQty(btn, change) {
  let input = btn.parentElement.querySelector('.qty-input');
  let val = parseInt(input.value);
  let newVal = val + change;
  if(newVal >= 1 && newVal <= 10) {
    input.value = newVal;
  }
}

// Category Tabs Logic
const tabs = document.querySelectorAll('.cat-tab');
const cards = document.querySelectorAll('.food-card');

tabs.forEach(tab => {
  tab.addEventListener('click', () => {
    tabs.forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const filter = tab.getAttribute('data-cat');
    cards.forEach(card => {
      if (filter === 'all' || card.getAttribute('data-category') === filter) {
        card.style.display = 'flex';
        card.style.animation = 'none'; card.offsetHeight; card.style.animation = null; 
      } else {
        card.style.display = 'none';
      }
    });
  });
});

// Countdown Timer logic
function startTimer(duration, display) {
  let timer = duration, hours, minutes, seconds;
  setInterval(function () {
    hours = parseInt(timer / 3600, 10);
    minutes = parseInt((timer % 3600) / 60, 10);
    seconds = parseInt(timer % 60, 10);
    hours = hours < 10 ? "0" + hours : hours;
    minutes = minutes < 10 ? "0" + minutes : minutes;
    seconds = seconds < 10 ? "0" + seconds : seconds;
    if(display) display.textContent = hours + ":" + minutes + ":" + seconds;
    if (--timer < 0) { timer = duration; }
  }, 1000);
}
const timerDisplay = document.querySelector('#timer');
if(timerDisplay) startTimer(2 * 3600 + 45 * 60, timerDisplay);

// Toast logic
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('added')) {
  const toast = document.getElementById('toast');
  toast.classList.add('show');
  setTimeout(()=> toast.classList.remove('show'), 3000);
  window.history.replaceState({}, document.title, window.location.pathname);
}
</script>
</body>
</html>