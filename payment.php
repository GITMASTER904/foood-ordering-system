<?php
error_reporting(0);
session_start();
$conn = mysqli_connect("localhost","root","","food_order_db");

if(empty($_SESSION['cart'])){ header("Location: menu.php"); exit(); }

$total = 0;
foreach($_SESSION['cart'] as $item) $total += $item['total'];

$gst      = $total * 0.05;
$delivery = 40;
$discount = 0;
$coupon_msg = "";

if(isset($_POST['apply_coupon'])){
  if($_POST['coupon']=="FLAT10"){
    $discount = $total * 0.10;
    $_SESSION['discount'] = $discount;
    $coupon_msg = "success";
  } else {
    $coupon_msg = "error";
  }
}
if(isset($_SESSION['discount'])) $discount = $_SESSION['discount'];

if(isset($_POST['pay'])){
  $method     = $_POST['method'];
  $address    = $_POST['address'];
  $final      = $total + $gst + $delivery - $discount;
  $user_name  = isset($_SESSION['user']) ? $_SESSION['user'] : 'Guest';
  $items_json = mysqli_real_escape_string($conn, json_encode($_SESSION['cart']));

  // Try to store user_name + items; fall back gracefully if columns don't exist yet
  $res = mysqli_query($conn,"INSERT INTO orders(total_amount,order_status,order_date,payment_method,address,user_name,items_json)
    VALUES('$final','Placed',NOW(),'$method','$address','$user_name','$items_json')");
  if(!$res){
    // Fallback: insert without new columns (schema not yet updated)
    mysqli_query($conn,"INSERT INTO orders(total_amount,order_status,order_date,payment_method,address)
      VALUES('$final','Placed',NOW(),'$method','$address')");
  }
  unset($_SESSION['cart']); unset($_SESSION['discount']);
  echo "<script>
    document.addEventListener('DOMContentLoaded',()=>{
      document.getElementById('success-overlay').style.display='flex';
      setTimeout(()=>window.location='my_orders.php',3200);
    });
  </script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>FoodExpress — Checkout</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
body{ background:#f7f7fa; color:#111; }

/* NAVBAR */
.navbar{
  display:flex; align-items:center; gap:16px;
  padding:14px 48px; background:rgba(255,255,255,0.94);
  backdrop-filter:blur(16px); box-shadow:0 2px 16px rgba(0,0,0,0.07);
  position:sticky; top:0; z-index:1000;
}
.logo{ font-size:21px; font-weight:800; color:#ff5200; }
.back-btn{
  background:#f1f5f9; color:#374151; padding:7px 14px;
  border-radius:8px; font-size:13px; font-weight:600; transition:0.25s;
}
.back-btn:hover{ background:#e2e8f0; }

/* STEPS */
.steps{
  display:flex; justify-content:center; align-items:center;
  gap:0; padding:28px 10%; background:#fff;
  border-bottom:1px solid #f0f0f5;
}
.step{ display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:#9ca3af; }
.step.active{ color:#ff5200; }
.step.done{ color:#10b981; }
.step-num{
  width:28px; height:28px; border-radius:50%; background:#e5e7eb; color:#6b7280;
  display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700;
}
.step.active .step-num{ background:#ff5200; color:#fff; }
.step.done .step-num{ background:#10b981; color:#fff; }
.step-line{ width:60px; height:2px; background:#e5e7eb; margin:0 4px; }

/* PAGE */
.page-wrap{ max-width:1050px; margin:0 auto; padding:36px 24px 64px; }
.checkout{ display:grid; grid-template-columns:1fr 360px; gap:28px; align-items:start; }

/* BOX */
.box{
  background:#fff; border-radius:16px;
  box-shadow:0 2px 16px rgba(0,0,0,0.07); padding:28px;
}
.box h3{ font-size:17px; font-weight:800; margin-bottom:20px; color:#111; }
.box h3 + p{ font-size:13px; color:#6b7280; margin-top:-14px; margin-bottom:20px; }

/* FORM ELEMENTS */
label.field-label{ display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:6px; margin-top:16px; }
label.field-label:first-child{ margin-top:0; }
input[type=text],input[type=email],textarea{
  width:100%; padding:12px 16px; border:1.5px solid #e5e7eb;
  border-radius:10px; font-size:14px; outline:none; color:#111;
  background:#f9fafb; transition:0.2s; font-family:'Inter',sans-serif;
}
input:focus, textarea:focus{ border-color:#ff5200; background:#fff; box-shadow:0 0 0 3px rgba(255,82,0,0.1); }
textarea{ resize:vertical; min-height:90px; }

/* PAYMENT METHODS */
.methods{ display:flex; flex-direction:column; gap:12px; margin-top:4px; }
.method-card{
  display:flex; align-items:center; gap:14px; padding:14px 18px;
  border:2px solid #e5e7eb; border-radius:12px; cursor:pointer;
  transition:0.25s; background:#f9fafb;
}
.method-card:hover{ border-color:#ff5200; background:#fff4f0; }
.method-card input[type=radio]{ accent-color:#ff5200; width:18px; height:18px; flex-shrink:0; }
.method-card .method-info{ flex:1; }
.method-card .method-title{ font-size:14px; font-weight:700; color:#111; }
.method-card .method-sub{ font-size:12px; color:#6b7280; margin-top:2px; }
.method-card .method-icon{ font-size:24px; }
.method-card.selected{ border-color:#ff5200; background:#fff4f0; }

/* QR */
.qr-box{
  text-align:center; padding:20px; background:#f7f7fa;
  border-radius:12px; margin-top:14px; display:none;
  border:1.5px dashed #e5e7eb;
}
.qr-box img{ width:120px; margin-bottom:8px; }
.qr-box p{ font-size:13px; color:#6b7280; font-weight:500; }

/* COUPON */
.coupon-row{ display:flex; gap:10px; margin-top:14px; }
.coupon-row input{ flex:1; }
.coupon-btn{
  padding:0 18px; background:#fbbf24; color:#111; border:none;
  border-radius:10px; font-weight:700; font-size:13px; cursor:pointer;
  white-space:nowrap; transition:0.25s;
}
.coupon-btn:hover{ background:#f59e0b; }
.coupon-msg{ font-size:13px; font-weight:600; margin-top:8px; padding:8px 12px; border-radius:8px; }
.coupon-msg.success{ background:#f0fdf4; color:#10b981; }
.coupon-msg.error{ background:#fff1f0; color:#ef4444; }

/* ITEMS LIST */
.order-item{
  display:flex; justify-content:space-between; padding:10px 0;
  border-bottom:1px solid #f0f0f5; font-size:14px; color:#374151;
}
.order-item:last-child{ border-bottom:none; }
.order-item span:last-child{ font-weight:600; color:#111; }
.bill-divider{ height:1px; background:#f0f0f5; margin:12px 0; }
.bill-row{ display:flex; justify-content:space-between; padding:6px 0; font-size:14px; color:#6b7280; }
.bill-total{ display:flex; justify-content:space-between; padding:12px 0; font-size:18px; font-weight:800; color:#111; }

/* PLACE ORDER BTN */
.btn-place{
  width:100%; padding:15px; background:#ff5200; color:#fff;
  border:none; border-radius:12px; font-size:16px; font-weight:800;
  cursor:pointer; transition:0.3s; margin-top:20px;
  display:flex; align-items:center; justify-content:center; gap:8px;
}
.btn-place:hover{ background:#e04800; box-shadow:0 8px 25px rgba(255,82,0,0.4); transform:translateY(-1px); }

/* SUCCESS OVERLAY */
#success-overlay{
  position:fixed; inset:0; background:rgba(0,0,0,0.6);
  display:none; align-items:center; justify-content:center; z-index:9999;
}
.success-card{
  background:#fff; border-radius:24px; padding:48px 40px; text-align:center;
  max-width:380px; animation:popIn 0.4s ease;
}
@keyframes popIn{ from{transform:scale(0.8);opacity:0} to{transform:scale(1);opacity:1} }
.success-icon{ font-size:64px; margin-bottom:16px; display:block; }
.success-card h2{ font-size:24px; font-weight:800; margin-bottom:8px; }
.success-card p{ color:#6b7280; font-size:14px; }

@media(max-width:900px){
  .checkout{ grid-template-columns:1fr; }
  .navbar{ padding:12px 16px; }
  .page-wrap{ padding:24px 16px 48px; }
  .steps{ padding:20px 16px; }
  .step-line{ width:30px; }
}
</style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
  <a href="cart.php" class="back-btn">← Back to Cart</a>
  <div class="logo">🍔 FoodExpress</div>
</div>

<!-- STEPS -->
<div class="steps">
  <div class="step done"><div class="step-num">✓</div> Cart</div>
  <div class="step-line"></div>
  <div class="step active"><div class="step-num">2</div> Checkout</div>
  <div class="step-line"></div>
  <div class="step"><div class="step-num">3</div> Confirmation</div>
</div>

<div class="page-wrap">
  <div class="checkout">

    <!-- LEFT: FORM -->
    <div>
      <div class="box" style="margin-bottom:20px">
        <h3>📍 Delivery Address</h3>
        <form method="POST" id="payForm">
          <label class="field-label">Full Address</label>
          <textarea name="address" placeholder="House/Flat No., Street, City, Pincode" required></textarea>

          <label class="field-label" style="margin-top:24px">💳 Payment Method</label>
          <div class="methods">
            <label class="method-card" onclick="selectMethod(this,'UPI')">
              <input type="radio" name="method" value="UPI" required onclick="showQR(true)">
              <div class="method-info">
                <div class="method-title">UPI / QR Code</div>
                <div class="method-sub">Pay via Google Pay, PhonePe, Paytm</div>
              </div>
              <span class="method-icon">📱</span>
            </label>
            <label class="method-card" onclick="selectMethod(this,'Card')">
              <input type="radio" name="method" value="Card" onclick="showQR(false)">
              <div class="method-info">
                <div class="method-title">Credit / Debit Card</div>
                <div class="method-sub">Visa, Mastercard, RuPay</div>
              </div>
              <span class="method-icon">💳</span>
            </label>
            <label class="method-card" onclick="selectMethod(this,'Cash')">
              <input type="radio" name="method" value="Cash" onclick="showQR(false)">
              <div class="method-info">
                <div class="method-title">Cash on Delivery</div>
                <div class="method-sub">Pay when your order arrives</div>
              </div>
              <span class="method-icon">💵</span>
            </label>
          </div>

          <div class="qr-box" id="qr">
            <p>Scan to pay via UPI</p>
            <img src="assets/images/qr.png" alt="QR Code">
          </div>

          <button class="btn-place" name="pay" type="submit">🔒 Place Order</button>
        </form>
      </div>
    </div>

    <!-- RIGHT: SUMMARY -->
    <div class="box" style="position:sticky;top:90px">
      <h3>🧾 Order Summary</h3>
      <?php foreach($_SESSION['cart'] as $item): ?>
        <div class="order-item">
          <span><?php echo htmlspecialchars($item['name']); ?> × <?php echo $item['quantity']; ?></span>
          <span>₹<?php echo $item['total']; ?></span>
        </div>
      <?php endforeach; ?>

      <div class="bill-divider"></div>
      <div class="bill-row"><span>Item Total</span><span>₹<?php echo $total; ?></span></div>
      <div class="bill-row"><span>GST (5%)</span><span>₹<?php echo round($gst); ?></span></div>
      <div class="bill-row"><span>Delivery Fee</span><span>₹<?php echo $delivery; ?></span></div>
      <?php if($discount > 0): ?>
      <div class="bill-row" style="color:#10b981"><span>Discount</span><span>−₹<?php echo round($discount); ?></span></div>
      <?php endif; ?>
      <div class="bill-divider"></div>
      <div class="bill-total"><span>Total</span><span>₹<?php echo round($total+$gst+$delivery-$discount); ?></span></div>

      <!-- COUPON -->
      <form method="POST">
        <div class="coupon-row">
          <input type="text" name="coupon" placeholder="Coupon code (FLAT10)">
          <button class="coupon-btn" name="apply_coupon">Apply</button>
        </div>
        <?php if($coupon_msg === 'success'): ?>
          <div class="coupon-msg success">✅ 10% discount applied!</div>
        <?php elseif($coupon_msg === 'error'): ?>
          <div class="coupon-msg error">❌ Invalid coupon code.</div>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<!-- SUCCESS OVERLAY -->
<div id="success-overlay">
  <div class="success-card">
    <span class="success-icon">🎉</span>
    <h2>Order Placed!</h2>
    <p>Your food is being prepared. Redirecting you home...</p>
  </div>
</div>

<script>
function showQR(show){
  document.getElementById('qr').style.display = show ? 'block' : 'none';
}
function selectMethod(el, val){
  document.querySelectorAll('.method-card').forEach(c=>c.classList.remove('selected'));
  el.classList.add('selected');
}
</script>
</body>
</html>