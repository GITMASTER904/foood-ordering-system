<?php
error_reporting(0);
session_start();

// Handle AJAX Quantity Update
if(isset($_POST['ajax_update'])){
    $index = (int)$_POST['index'];
    $qty = (int)$_POST['qty'];
    if(isset($_SESSION['cart'][$index])){
        $_SESSION['cart'][$index]['quantity'] = $qty;
        $_SESSION['cart'][$index]['total'] = $_SESSION['cart'][$index]['price'] * $qty;
    }
    
    // Recalculate totals
    $subtotal = 0;
    foreach($_SESSION['cart'] as $item){
        $subtotal += $item['total'];
    }
    echo json_encode(['status'=>'success', 'subtotal'=>$subtotal]);
    exit();
}

if(isset($_GET['remove'])){
  $index = $_GET['remove'];
  unset($_SESSION['cart'][$index]);
  $_SESSION['cart'] = array_values($_SESSION['cart']);
  header("Location: cart.php");
  exit();
}
if(isset($_POST['clear_cart'])){ unset($_SESSION['cart']); header("Location: cart.php"); exit(); }

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | FoodExpress</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --z-red: #e11d48;
            --z-red-soft: rgba(225, 29, 72, 0.08);
            --z-text: #1c1c1c;
            --z-gray: #64748b;
            --z-border: #f1f5f9;
        }

        body { background: #f8fafc; color: var(--z-text); }

        /* Cart Hero Section */
        .cart-hero { height: 320px; background: url('assets/images/hero_banner.png') center/cover; position: relative; display: flex; align-items: center; justify-content: center; text-align: center; color: #fff; margin-bottom: -100px; }
        .cart-hero::before { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.6), rgba(248,250,252,1)); }
        .hero-content { position: relative; z-index: 10; padding: 0 20px; }
        .hero-content h1 { font-size: 52px; font-weight: 900; letter-spacing: -2px; margin-bottom: 10px; }
        .hero-content p { font-size: 16px; font-weight: 600; opacity: 0.9; }

        /* Progress Stepper */
        .cart-stepper { display: flex; justify-content: center; gap: 40px; margin-top: 30px; }
        .step { display: flex; align-items: center; gap: 8px; opacity: 0.5; font-weight: 700; font-size: 14px; }
        .step.active { opacity: 1; color: var(--z-red); }
        .step-num { width: 24px; height: 24px; border: 2px solid currentColor; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; }

        /* Main Grid */
        .cart-grid { max-width: 1200px; margin: 0 auto 100px; padding: 0 20px; display: grid; grid-template-columns: 1fr 400px; gap: 40px; position: relative; z-index: 20; }

        /* Cart Items Column */
        .cart-card { background: #fff; border-radius: 32px; padding: 40px; border: 1px solid var(--z-border); box-shadow: 0 20px 40px rgba(0,0,0,0.03); }
        .item-row { display: flex; gap: 25px; padding-bottom: 30px; border-bottom: 1px solid var(--z-border); margin-bottom: 30px; position: relative; transition: 0.3s ease; }
        .item-row:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .item-row:hover { transform: translateX(5px); }

        .item-img-box { width: 120px; height: 120px; border-radius: 20px; overflow: hidden; border: 1px solid var(--z-border); box-shadow: 0 10px 25px rgba(0,0,0,0.05); flex-shrink: 0; }
        .item-img-box img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
        .item-row:hover .item-img-box img { transform: scale(1.1); }

        .item-details { flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .item-top { display: flex; justify-content: space-between; align-items: flex-start; }
        .item-name { font-size: 18px; font-weight: 800; color: #111; margin-bottom: 4px; }
        .item-tag { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; letter-spacing: 1px; }
        .item-price { font-size: 18px; font-weight: 900; color: var(--z-red); }

        .item-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; }
        .qty-wrapper { display: flex; align-items: center; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 14px; overflow: hidden; padding: 2px; }
        .qty-btn { width: 34px; height: 34px; border: none; background: transparent; font-size: 18px; font-weight: 700; cursor: pointer; color: #64748b; transition: 0.2s; display: flex; align-items: center; justify-content: center; }
        .qty-btn:hover { background: #fff; color: var(--z-red); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .qty-val { width: 30px; text-align: center; border: none; background: transparent; font-size: 15px; font-weight: 800; color: #111; }

        .remove-btn { color: #94a3b8; font-size: 13px; font-weight: 700; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: 0.2s; }
        .remove-btn:hover { color: #ef4444; }

        /* Summary Sidebar */
        .summary-glass { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(20px); border-radius: 32px; border: 1px solid rgba(255,255,255,0.7); padding: 40px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08); position: sticky; top: 110px; }
        .summary-glass h3 { font-size: 24px; font-weight: 900; margin-bottom: 25px; border-bottom: 2px solid #111; padding-bottom: 12px; display: inline-block; }

        .promo-pill { display: flex; background: #f1f5f9; border-radius: 16px; padding: 6px; margin-bottom: 25px; border: 1px dashed #cbd5e1; }
        .promo-pill input { flex: 1; border: none; background: transparent; padding: 10px 15px; font-size: 13px; font-weight: 700; outline: none; text-transform: uppercase; }
        .promo-pill button { background: #111; color: #fff; border: none; padding: 0 20px; border-radius: 12px; font-size: 12px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .promo-pill button:hover { background: var(--z-red); }

        .bill-calc { display: flex; flex-direction: column; gap: 14px; margin-bottom: 30px; }
        .bill-row { display: flex; justify-content: space-between; font-size: 15px; font-weight: 600; color: #64748b; }
        .bill-row.total { font-size: 20px; font-weight: 900; color: #111; margin-top: 10px; border-top: 2px solid #111; padding-top: 20px; }

        .btn-pay { width: 100%; background: var(--z-red); color: #fff; padding: 18px; border: none; border-radius: 20px; font-size: 17px; font-weight: 800; cursor: pointer; transition: 0.3s; box-shadow: 0 10px 25px rgba(225, 29, 72, 0.25); display: flex; align-items: center; justify-content: center; gap: 12px; }
        .btn-pay:hover { background: #be123c; transform: translateY(-3px); box-shadow: 0 15px 35px rgba(225, 29, 72, 0.35); }

        /* Empty State */
        .empty-cart-cinematic { text-align: center; padding: 100px 40px; background: #fff; border-radius: 40px; border: 1px solid var(--z-border); box-shadow: 0 20px 60px rgba(0,0,0,0.04); grid-column: 1 / -1; }
        .empty-cart-cinematic span { font-size: 120px; display: block; margin-bottom: 30px; animation: float 3s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-20px); } }
        .empty-cart-cinematic h2 { font-size: 36px; font-weight: 900; margin-bottom: 15px; }
        .empty-cart-cinematic p { font-size: 18px; color: #64748b; max-width: 500px; margin: 0 auto 40px; line-height: 1.6; }

        @media(max-width: 1024px) {
            .cart-grid { grid-template-columns: 1fr; }
            .cart-hero { height: 250px; }
        }
        @media(max-width: 768px) {
            .item-row { flex-direction: column; }
            .item-img-box { width: 100%; height: 200px; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <?php include 'includes/nav.php'; ?>

    <!-- HERO -->
    <section class="cart-hero">
        <div class="hero-content">
            <h1 class="reveal-text">Shopping Cart</h1>
            <div class="cart-stepper reveal-text delay-1">
                <div class="step active"><span class="step-num">1</span> Cart</div>
                <div class="step"><span class="step-num">2</span> Checkout</div>
                <div class="step"><span class="step-num">3</span> Payment</div>
            </div>
        </div>
    </section>

    <div class="cart-grid">
        <?php if(!empty($_SESSION['cart'])): 
            $subtotal = 0;
            $platform_fee = 10;
            $delivery_fee = 40;
        ?>
        <!-- LEFT: ITEMS -->
        <div class="cart-left">
            <div class="cart-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
                    <h2 style="font-size: 24px; font-weight: 900;"><?php echo $cart_count; ?> Items in your cart</h2>
                    <form method="POST">
                        <button type="submit" name="clear_cart" style="background: none; border: none; color: #ef4444; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px;">🗑️ Clear All</button>
                    </form>
                </div>

                <?php foreach($_SESSION['cart'] as $index => $item):
                    $subtotal += $item['total'];
                    $image = "assets/images/" . ($item['image'] ?? 'default.jpg');
                    $is_veg = !preg_match('/chicken|meat|beef|mutton|fish/i', $item['name']);
                ?>
                <div class="item-row" data-index="<?php echo $index; ?>" data-price="<?php echo $item['price']; ?>">
                    <div class="item-img-box">
                        <img src="<?php echo $image; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    </div>
                    <div class="item-details">
                        <div class="item-top">
                            <div>
                                <h3 class="item-name"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <span class="item-tag"><?php echo $is_veg ? '🟢 Pure Veg' : '🔴 Non-Veg'; ?> • Prepared Fresh</span>
                            </div>
                            <div class="item-price">₹<span class="row-total"><?php echo number_format($item['total'], 2); ?></span></div>
                        </div>

                        <div class="item-actions">
                            <div class="qty-wrapper">
                                <button class="qty-btn" onclick="updateCartQty(this, -1)">−</button>
                                <input type="text" value="<?php echo $item['quantity']; ?>" class="qty-val" readonly>
                                <button class="qty-btn" onclick="updateCartQty(this, 1)">+</button>
                            </div>
                            <a href="cart.php?remove=<?php echo $index; ?>" class="remove-btn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                Remove
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- RIGHT: SUMMARY -->
        <div class="cart-right">
            <div class="summary-glass">
                <h3>Order Summary</h3>
                
                <div class="promo-pill">
                    <input type="text" id="promo-code" placeholder="Promo Code">
                    <button onclick="applyPromo()">Apply</button>
                </div>
                <div id="promo-msg" style="font-size: 12px; font-weight: 700; margin-bottom: 15px; display: none;"></div>

                <div class="bill-calc">
                    <div class="bill-row"><span>Items Subtotal</span><span>₹<span id="bill-subtotal"><?php echo number_format($subtotal, 2); ?></span></span></div>
                    <div class="bill-row" id="discount-row" style="display: none; color: #059669;"><span>Discount</span><span>-₹<span id="bill-discount">0.00</span></span></div>
                    <div class="bill-row"><span>Delivery Fee</span><span>₹<?php echo number_format($delivery_fee, 2); ?></span></div>
                    <div class="bill-row"><span>Platform Fee</span><span>₹<?php echo number_format($platform_fee, 2); ?></span></div>
                    <?php $tax = round($subtotal * 0.05); ?>
                    <div class="bill-row"><span>GST (5%)</span><span>₹<span id="bill-tax"><?php echo number_format($tax, 2); ?></span></span></div>
                    
                    <div class="bill-row total"><span>Grand Total</span><span>₹<span id="bill-grand"><?php echo number_format($subtotal + $delivery_fee + $platform_fee + $tax, 2); ?></span></span></div>
                </div>

                <a href="order.php" style="text-decoration: none;">
                    <button class="btn-pay">
                        Proceed to Checkout
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </a>
                
                <p style="text-align: center; margin-top: 20px; font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">
                    🚚 Secure 45-min Delivery Guarantee
                </p>
            </div>
        </div>

        <?php else: ?>
        <!-- EMPTY STATE -->
        <div class="empty-cart-cinematic reveal-text">
            <span>🥗</span>
            <h2>Your cart is a blank canvas</h2>
            <p>Hunger strikes at the most unexpected times. Go ahead, fill your plate with our chef's special recommendations!</p>
            <a href="menu.php" class="btn-pay" style="display: inline-flex; width: auto; padding: 18px 50px;">Explore Our Menu</a>
        </div>
        <?php endif; ?>
    </div>

    <script>
        let currentDiscount = 0;

        function applyPromo(){
            const code = document.getElementById('promo-code').value.toUpperCase();
            const msg = document.getElementById('promo-msg');
            const sub = parseFloat(document.getElementById('bill-subtotal').innerText.replace(/,/g, ''));
            
            msg.style.display = 'block';
            
            if(code === 'NEWUSER20'){
                currentDiscount = sub * 0.20;
                msg.innerText = '✅ Code NEWUSER20 applied! 20% off saved.';
                msg.style.color = '#059669';
            } else if(code === 'FOOD60'){
                currentDiscount = 60;
                msg.innerText = '✅ Code FOOD60 applied! ₹60 off saved.';
                msg.style.color = '#059669';
            } else {
                currentDiscount = 0;
                msg.innerText = '❌ Invalid or expired promo code.';
                msg.style.color = '#ef4444';
            }
            
            recalcBill();
        }

        function updateCartQty(btn, change){
            const input = btn.parentElement.querySelector('.qty-val');
            let newQty = parseInt(input.value) + change;
            if(newQty < 1) return;
            if(newQty > 20) return;
            input.value = newQty;

            const row = btn.closest('.item-row');
            const index = row.getAttribute('data-index');
            const price = parseFloat(row.getAttribute('data-price'));
            
            // UI Update
            row.querySelector('.row-total').innerText = (price * newQty).toLocaleString(undefined, {minimumFractionDigits: 2});

            // AJAX Sync
            const fd = new FormData();
            fd.append('ajax_update', '1');
            fd.append('index', index);
            fd.append('qty', newQty);

            fetch('cart.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success'){
                    document.getElementById('bill-subtotal').innerText = data.subtotal.toLocaleString(undefined, {minimumFractionDigits: 2});
                    // Re-apply discount if percentage based
                    const code = document.getElementById('promo-code').value.toUpperCase();
                    if(code === 'NEWUSER20'){
                        currentDiscount = data.subtotal * 0.20;
                    }
                    recalcBill();
                }
            });
        }

        function recalcBill(){
            const sub = parseFloat(document.getElementById('bill-subtotal').innerText.replace(/,/g, ''));
            const delivery = 40;
            const platform = 10;
            const tax = Math.round((sub - currentDiscount) * 0.05);
            
            if(currentDiscount > 0){
                document.getElementById('discount-row').style.display = 'flex';
                document.getElementById('bill-discount').innerText = currentDiscount.toLocaleString(undefined, {minimumFractionDigits: 2});
            } else {
                document.getElementById('discount-row').style.display = 'none';
            }

            document.getElementById('bill-tax').innerText = tax.toLocaleString(undefined, {minimumFractionDigits: 2});
            document.getElementById('bill-grand').innerText = (sub - currentDiscount + delivery + platform + tax).toLocaleString(undefined, {minimumFractionDigits: 2});
        }
    </script>

</body>
</html>