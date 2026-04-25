<?php
session_start();
error_reporting(0);

// Redirect if cart is empty
if (!isset($_SESSION['cart']) || count($_SESSION['cart']) == 0) {
    header("Location: menu.php");
    exit();
}

// Database Connection
require_once 'config.php';

// Fetch Settings (Tax, Delivery)
$settings_res = mysqli_query($conn, "SELECT * FROM settings WHERE id=1");
$settings = mysqli_fetch_assoc($settings_res);
$tax_pct = $settings['tax_pct'] ?? 5;
$delivery_fee = $settings['delivery_fee'] ?? 40;
$platform_fee = 10;

// Calculate Totals
$item_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $item_total += ($item['price'] * $item['quantity']);
}

$tax_amount = ($item_total * $tax_pct) / 100;
$grand_total = $item_total + $tax_amount + $delivery_fee + $platform_fee;

// Handle Promo Code
$discount = 0;
if (isset($_SESSION['coupon'])) {
    $discount = ($item_total * $_SESSION['coupon']['pct']) / 100;
    $grand_total -= $discount;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | FoodExpress</title>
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

        /* Checkout Grid Layout */
        .checkout-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 420px; gap: 40px; }
        
        .checkout-left { display: flex; flex-direction: column; gap: 30px; }
        
        /* Premium Cards */
        .premium-card { background: #fff; border-radius: 28px; padding: 35px; border: 1px solid var(--z-border); box-shadow: 0 10px 30px rgba(0,0,0,0.03); transition: 0.3s ease; }
        .premium-card:hover { transform: translateY(-3px); box-shadow: 0 15px 40px rgba(0,0,0,0.05); }
        
        .section-header { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; }
        .step-pill { width: 36px; height: 36px; background: #111; color: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; box-shadow: 0 8px 15px rgba(0,0,0,0.1); }
        .section-header h2 { font-size: 22px; font-weight: 900; letter-spacing: -0.5px; }

        /* Address Selection UI */
        .address-picker { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
        .addr-card { border: 2px solid #f1f5f9; border-radius: 20px; padding: 25px; cursor: pointer; transition: 0.3s; position: relative; background: #fcfcfc; }
        .addr-card:hover { border-color: #111; background: #fff; }
        .addr-card.active { border-color: var(--z-red); background: #fffafb; }
        .addr-card .type { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; letter-spacing: 1px; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .addr-card h4 { font-size: 16px; font-weight: 800; margin-bottom: 8px; }
        .addr-card p { font-size: 14px; color: #64748b; line-height: 1.5; }
        .check-circle { position: absolute; top: 20px; right: 20px; width: 24px; height: 24px; border: 2px solid #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: 0.3s; }
        .addr-card.active .check-circle { background: var(--z-red); border-color: var(--z-red); color: #fff; }

        /* Payment Tab System */
        .pay-tabs { display: flex; gap: 12px; margin-bottom: 30px; background: #f1f5f9; padding: 6px; border-radius: 16px; }
        .p-tab { flex: 1; padding: 12px; border: none; border-radius: 12px; font-weight: 800; font-size: 14px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; color: #64748b; background: transparent; }
        .p-tab.active { background: #fff; color: #111; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }

        /* Card Input UI */
        .card-preview { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%); width: 100%; border-radius: 20px; padding: 30px; color: #fff; margin-bottom: 25px; position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(49, 46, 129, 0.2); }
        .card-preview::after { content: ''; position: absolute; top: -50%; right: -20%; width: 250px; height: 250px; background: rgba(255,255,255,0.05); border-radius: 50%; }
        .chip { width: 45px; height: 35px; background: #e2e8f0; border-radius: 8px; margin-bottom: 30px; }
        .c-number { font-size: 22px; font-weight: 600; letter-spacing: 3px; margin-bottom: 25px; }
        .c-details { display: flex; justify-content: space-between; }
        .c-label { font-size: 10px; opacity: 0.6; text-transform: uppercase; margin-bottom: 4px; }
        .c-val { font-size: 14px; font-weight: 700; }

        /* Input Fields */
        .z-input-group { margin-bottom: 20px; }
        .z-input-group label { display: block; font-size: 12px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px; }
        .z-input { width: 100%; padding: 16px 20px; border: 2px solid #f1f5f9; border-radius: 16px; font-size: 15px; font-weight: 600; outline: none; transition: 0.3s; background: #fcfcfc; }
        .z-input:focus { border-color: #111; background: #fff; }

        /* Sticky Summary */
        .checkout-right { position: sticky; top: 110px; height: fit-content; }
        .summary-glass { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(20px); border-radius: 32px; border: 1px solid rgba(255,255,255,0.7); padding: 40px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08); }
        .summary-title { font-size: 24px; font-weight: 900; margin-bottom: 25px; border-bottom: 2px solid #111; padding-bottom: 15px; display: inline-block; }
        
        .order-items-list { max-height: 260px; overflow-y: auto; padding-right: 15px; margin-bottom: 30px; }
        .order-items-list::-webkit-scrollbar { width: 4px; }
        .order-items-list::-webkit-scrollbar-thumb { background: #eee; border-radius: 4px; }
        
        .sum-item { display: flex; gap: 15px; margin-bottom: 20px; align-items: center; }
        .sum-img { width: 54px; height: 54px; border-radius: 12px; overflow: hidden; border: 1px solid #f1f5f9; flex-shrink: 0; }
        .sum-img img { width: 100%; height: 100%; object-fit: cover; }
        .sum-info h4 { font-size: 14px; font-weight: 800; color: #111; margin-bottom: 2px; }
        .sum-info p { font-size: 12px; color: #94a3b8; font-weight: 600; }
        .sum-price { margin-left: auto; font-weight: 800; font-size: 15px; }

        .bill-calc { display: flex; flex-direction: column; gap: 14px; margin-bottom: 30px; padding-top: 25px; border-top: 1px dashed #e2e8f0; }
        .bill-row { display: flex; justify-content: space-between; font-size: 15px; font-weight: 600; color: #64748b; }
        .bill-row.total { font-size: 20px; font-weight: 900; color: #111; margin-top: 10px; border-top: 2px solid #111; padding-top: 20px; }

        .btn-confirm { width: 100%; background: var(--z-red); color: #fff; padding: 20px; border: none; border-radius: 20px; font-size: 17px; font-weight: 800; cursor: pointer; transition: 0.3s; box-shadow: 0 10px 25px rgba(225, 29, 72, 0.25); display: flex; align-items: center; justify-content: center; gap: 12px; }
        .btn-confirm:hover { background: #be123c; transform: translateY(-3px); box-shadow: 0 15px 35px rgba(225, 29, 72, 0.35); }
        .btn-confirm:disabled { opacity: 0.6; cursor: not-allowed; }

        /* Success Overlay Cinematic */
        #successOverlay { position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(12px); z-index: 5000; display: none; align-items: center; justify-content: center; }
        .success-box { background: #fff; width: 100%; max-width: 460px; border-radius: 40px; padding: 60px 40px; text-align: center; box-shadow: 0 30px 100px rgba(0,0,0,0.5); transform: translateY(30px); opacity: 0; transition: 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .success-box.show { transform: translateY(0); opacity: 1; }
        .success-icon { font-size: 90px; margin-bottom: 30px; display: inline-block; animation: bounce 1s infinite; }
        @keyframes bounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }

        /* Secure Bank Gateway UI */
        #bankOverlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); z-index: 4000; display: none; align-items: center; justify-content: center; }
        .bank-window { background: #fff; width: 100%; max-width: 400px; border-radius: 24px; overflow: hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.4); animation: slideUp 0.4s ease; }
        @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .bank-top { background: #1e3a8a; color: #fff; padding: 25px; text-align: center; }
        .bank-top h3 { font-size: 16px; font-weight: 800; text-transform: uppercase; letter-spacing: 2px; }
        .bank-body { padding: 40px; text-align: center; }
        .otp-display { font-size: 14px; color: #64748b; margin-bottom: 25px; }
        .otp-inputs { display: flex; gap: 12px; justify-content: center; margin-bottom: 30px; }
        .otp-inputs input { width: 50px; height: 60px; text-align: center; font-size: 24px; font-weight: 800; border: 2px solid #e2e8f0; border-radius: 14px; background: #f8fafc; transition: 0.3s; }
        .otp-inputs input:focus { border-color: #1e3a8a; outline: none; background: #fff; box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.1); }
        .btn-bank-pay { background: #1e3a8a; color: #fff; border: none; width: 100%; padding: 18px; border-radius: 14px; font-weight: 800; font-size: 16px; cursor: pointer; transition: 0.3s; }
        .btn-bank-pay:hover { background: #1e40af; }

        /* Add New Address Modal */
        #addressModal { position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(10px); z-index: 6000; display: none; align-items: center; justify-content: center; padding: 20px; }
        .addr-modal-box { background: #fff; width: 100%; max-width: 500px; border-radius: 32px; padding: 40px; box-shadow: 0 30px 80px rgba(0,0,0,0.4); animation: slideUp 0.3s ease; }
        .modal-header-x { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .modal-header-x h3 { font-size: 24px; font-weight: 900; letter-spacing: -0.5px; }
        .close-x { font-size: 24px; cursor: pointer; color: #94a3b8; transition: 0.2s; }
        .close-x:hover { color: #111; transform: scale(1.1); }
        .addr-type-tabs { display: flex; gap: 10px; margin-bottom: 25px; }
        .type-tab { flex: 1; padding: 12px; border: 2px solid #f1f5f9; border-radius: 12px; font-weight: 800; font-size: 13px; color: #64748b; cursor: pointer; text-align: center; transition: 0.3s; }
        .type-tab.active { border-color: var(--z-red); background: #fffafb; color: var(--z-red); }
    </style>
</head>
<body>

    <!-- PREMIUM NAVBAR -->
    <?php include 'includes/nav.php'; ?>

    <div class="checkout-container">
        <div class="checkout-left">
            
            <div style="margin-bottom: 20px;">
                <p style="color: var(--z-red); font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 8px;">Safe & Secure Checkout</p>
                <h1 style="font-size: 42px; font-weight: 900; letter-spacing: -1.5px;">Complete Your Order</h1>
            </div>

            <!-- STEP 1: ADDRESS -->
            <div class="premium-card">
                <div class="section-header">
                    <div class="step-pill">1</div>
                    <h2>Delivery Address</h2>
                </div>
                <div class="address-picker" id="addressPicker">
                    <div class="addr-card active" onclick="selectAddr(this)">
                        <div class="check-circle">✓</div>
                        <span class="type">🏠 Home</span>
                        <h4>John Doe</h4>
                        <p>402, Sky High Apartments, Electronic City, Bangalore - 560100</p>
                    </div>
                    <div class="addr-card" onclick="selectAddr(this)">
                        <div class="check-circle"></div>
                        <span class="type">💼 Office</span>
                        <h4>Work Desk</h4>
                        <p>Block A, 5th Floor, Tech Park, Whitefield, Bangalore - 560066</p>
                    </div>
                </div>
                <button onclick="openAddressModal()" style="margin-top: 20px; background: none; border: 2px dashed #e2e8f0; width: 100%; padding: 15px; border-radius: 16px; font-weight: 700; color: #94a3b8; cursor: pointer;">+ Add New Address</button>
            </div>

            <!-- STEP 2: PAYMENT -->
            <div class="premium-card">
                <div class="section-header">
                    <div class="step-pill">2</div>
                    <h2>Payment Method</h2>
                </div>
                
                <div class="pay-tabs">
                    <button class="p-tab active" onclick="switchPay('card', this)"><span>💳</span> Card</button>
                    <button class="p-tab" onclick="switchPay('upi', this)"><span>📱</span> UPI</button>
                    <button class="p-tab" onclick="switchPay('cod', this)"><span>💵</span> Cash</button>
                </div>

                <div id="pay-card-ui">
                    <div class="card-preview">
                        <div class="chip"></div>
                        <div class="c-number" id="prev-num">•••• •••• •••• ••••</div>
                        <div class="c-details">
                            <div><div class="c-label">Card Holder</div><div class="c-val" id="prev-name">YOUR NAME</div></div>
                            <div><div class="c-label">Expires</div><div class="c-val" id="prev-exp">MM/YY</div></div>
                        </div>
                    </div>
                    <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="z-input-group" style="grid-column: span 2;">
                            <label>Card Number</label>
                            <input type="text" class="z-input" placeholder="0000 0000 0000 0000" oninput="updateCard(this, 'num')">
                        </div>
                        <div class="z-input-group">
                            <label>Expiry Date</label>
                            <input type="text" class="z-input" placeholder="MM/YY" oninput="updateCard(this, 'exp')">
                        </div>
                        <div class="z-input-group">
                            <label>CVV</label>
                            <input type="password" class="z-input" placeholder="***">
                        </div>
                    </div>
                </div>

                <div id="pay-upi-ui" style="display: none;">
                    <div class="z-input-group">
                        <label>UPI ID</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="upi-id" class="z-input" placeholder="username@upi">
                            <button id="btn-upi-verify" class="btn-bank-pay" style="width: auto; padding: 0 30px;" onclick="verifyUPI()">Verify</button>
                        </div>
                        <p id="upi-msg" style="font-size: 12px; font-weight: 700; margin-top: 10px; display: none;"></p>
                    </div>
                </div>

                <div id="pay-cod-ui" style="display: none;">
                    <div style="background: #fffbeb; border: 1.5px solid #fde68a; padding: 25px; border-radius: 20px; display: flex; gap: 15px;">
                        <span style="font-size: 24px;">💡</span>
                        <div>
                            <h4 style="color: #92400e; margin-bottom: 5px;">Cash on Delivery</h4>
                            <p style="color: #b45309; font-size: 14px; font-weight: 500;">Please keep exact change ready to help our delivery partners. You can also pay via QR at the time of delivery.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 3: NOTES -->
            <div class="premium-card">
                <div class="section-header">
                    <div class="step-pill">3</div>
                    <h2>Order Notes</h2>
                </div>
                <textarea class="z-input" placeholder="Any special requests? (e.g. Please don't ring the bell, keep it spicy...)" style="height: 120px; resize: none;"></textarea>
            </div>
        </div>

        <div class="checkout-right">
            <div class="summary-glass">
                <h3 class="summary-title">Order Summary</h3>
                
                <div class="order-items-list">
                    <?php foreach ($_SESSION['cart'] as $item): 
                        $img = "assets/images/" . ($item['image'] ?? 'default.jpg');
                    ?>
                    <div class="sum-item">
                        <div class="sum-img"><img src="<?php echo $img; ?>"></div>
                        <div class="sum-info">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p>Qty: <?php echo $item['quantity']; ?></p>
                        </div>
                        <div class="sum-price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="bill-calc">
                    <div class="bill-row"><span>Items Subtotal</span><span>₹<?php echo number_format($item_total, 2); ?></span></div>
                    <div class="bill-row"><span>Delivery Fee</span><span>₹<?php echo number_format($delivery_fee, 2); ?></span></div>
                    <div class="bill-row"><span>Taxes & Fees</span><span>₹<?php echo number_format($tax_amount + $platform_fee, 2); ?></span></div>
                    <?php if ($discount > 0): ?>
                    <div class="bill-row" style="color: #10b981;"><span>Coupon Discount</span><span>-₹<?php echo number_format($discount, 2); ?></span></div>
                    <?php endif; ?>
                    <div class="bill-row total"><span>Total to Pay</span><span>₹<?php echo number_format($grand_total, 2); ?></span></div>
                </div>

                <button class="btn-confirm" onclick="processPayment()">
                    Securely Place Order
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
                
                <p style="text-align: center; margin-top: 20px; font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">
                    🛡️ Verified & Secure Payment
                </p>
            </div>
        </div>
    </div>

    <!-- BANK OVERLAY -->
    <div id="bankOverlay">
        <div class="bank-window">
            <div class="bank-top"><h3>Secure 3D Gateway</h3></div>
            <div class="bank-body">
                <p class="otp-display">We have sent a 4-digit code to your mobile number.</p>
                <div class="otp-inputs">
                    <input type="text" maxlength="1" class="o-box">
                    <input type="text" maxlength="1" class="o-box">
                    <input type="text" maxlength="1" class="o-box">
                    <input type="text" maxlength="1" class="o-box">
                </div>
                <button class="btn-bank-pay" onclick="submitOrder()">Verify & Authorize Payment</button>
                <p style="margin-top: 20px; font-size: 12px; color: #ef4444; font-weight: 700; cursor: pointer;" onclick="document.getElementById('bankOverlay').style.display='none'">Cancel Transaction</p>
            </div>
        </div>
    </div>

    <!-- NEW ADDRESS MODAL -->
    <div id="addressModal">
        <div class="addr-modal-box">
            <div class="modal-header-x">
                <h3>Add New Address</h3>
                <span class="close-x" onclick="closeAddressModal()">✕</span>
            </div>
            
            <div class="addr-type-tabs">
                <div class="type-tab active" onclick="setType('🏠 Home', this)">Home</div>
                <div class="type-tab" onclick="setType('💼 Office', this)">Office</div>
                <div class="type-tab" onclick="setType('📍 Other', this)">Other</div>
            </div>

            <div class="z-input-group">
                <label>Receiver's Name</label>
                <input type="text" id="new-name" class="z-input" placeholder="e.g. Rahul Sharma">
            </div>

            <div class="z-input-group">
                <label>Phone Number</label>
                <input type="text" id="new-phone" class="z-input" placeholder="e.g. +91 98765 43210">
            </div>

            <div class="z-input-group">
                <label>Full Address</label>
                <textarea id="new-addr" class="z-input" placeholder="Flat No, Street, Landmark, Pincode" style="height: 100px; resize: none;"></textarea>
            </div>

            <button class="btn-confirm" onclick="addNewAddress()">Save & Deliver Here</button>
        </div>
    </div>

    <!-- SUCCESS OVERLAY -->
    <div id="successOverlay">
        <div class="success-box" id="successBox">
            <span class="success-icon">🍱</span>
            <h2 style="font-size: 32px; font-weight: 900; margin-bottom: 12px;">Order Successful!</h2>
            <p style="color: #64748b; font-weight: 500; margin-bottom: 40px; line-height: 1.6;">Your order has been received and is being prepared with love. Redirecting to tracking...</p>
            <button class="btn-confirm" onclick="window.location.href='my_orders.php'">Track Order Now</button>
        </div>
    </div>

    <script>
        let currentMethod = 'card';
        let currentType = '🏠 Home';

        function openAddressModal() {
            document.getElementById('addressModal').style.display = 'flex';
        }

        function closeAddressModal() {
            document.getElementById('addressModal').style.display = 'none';
        }

        function setType(type, btn) {
            currentType = type;
            document.querySelectorAll('.type-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
        }

        function addNewAddress() {
            const name = document.getElementById('new-name').value;
            const addr = document.getElementById('new-addr').value;
            
            if(!name || !addr) {
                alert("Please fill in the required fields.");
                return;
            }

            const picker = document.getElementById('addressPicker');
            const newCard = document.createElement('div');
            newCard.className = 'addr-card';
            newCard.onclick = function() { selectAddr(this); };
            newCard.innerHTML = `
                <div class="check-circle"></div>
                <span class="type">${currentType}</span>
                <h4>${name}</h4>
                <p>${addr}</p>
            `;
            
            picker.appendChild(newCard);
            selectAddr(newCard);
            closeAddressModal();
            
            // Reset fields
            document.getElementById('new-name').value = '';
            document.getElementById('new-phone').value = '';
            document.getElementById('new-addr').value = '';
        }

        function selectAddr(el) {
            document.querySelectorAll('.addr-card').forEach(c => c.classList.remove('active'));
            el.classList.add('active');
        }

        function switchPay(method, btn) {
            currentMethod = method;
            document.querySelectorAll('.p-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            
            ['card', 'upi', 'cod'].forEach(m => {
                document.getElementById(`pay-${m}-ui`).style.display = (m === method) ? 'block' : 'none';
            });
        }

        function updateCard(input, field) {
            const val = input.value || (field === 'num' ? '•••• •••• •••• ••••' : 'MM/YY');
            document.getElementById(`prev-${field}`).innerText = val;
        }

        function verifyUPI() {
            const upiId = document.getElementById('upi-id').value;
            const msg = document.getElementById('upi-msg');
            const btn = document.getElementById('btn-upi-verify');

            if (!upiId || !upiId.includes('@')) {
                msg.style.display = 'block';
                msg.style.color = '#ef4444';
                msg.innerText = '❌ Please enter a valid UPI ID (e.g. name@upi)';
                return;
            }

            btn.disabled = true;
            btn.innerText = 'Verifying...';
            msg.style.display = 'none';

            // Mock Verification Delay
            setTimeout(() => {
                btn.disabled = false;
                btn.innerText = 'Verified ✓';
                btn.style.background = '#059669';
                msg.style.display = 'block';
                msg.style.color = '#059669';
                msg.innerText = '✅ UPI ID verified successfully for ' + upiId.split('@')[0];
            }, 1500);
        }

        function processPayment() {
            if(currentMethod === 'cod') {
                submitOrder();
            } else {
                document.getElementById('bankOverlay').style.display = 'flex';
            }
        }

        function submitOrder() {
            document.getElementById('bankOverlay').style.display = 'none';
            
            const btn = document.querySelector('.btn-confirm');
            btn.disabled = true;
            btn.innerText = 'Processing...';

            const formData = new FormData();
            formData.append('payment_method', currentMethod);
            formData.append('total_amount', <?php echo $grand_total; ?>);

            fetch('process_order.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    const overlay = document.getElementById('successOverlay');
                    overlay.style.display = 'flex';
                    setTimeout(() => document.getElementById('successBox').classList.add('show'), 100);
                } else {
                    alert(data.message || 'Error processing order');
                    btn.disabled = false;
                    btn.innerText = 'Securely Place Order';
                }
            });
        }

        // Auto-focus OTP
        document.querySelectorAll('.o-box').forEach((box, i, all) => {
            box.oninput = () => { if(box.value && i < 3) all[i+1].focus(); };
        });
    </script>

</body>
</html>
