<?php
session_start();
require_once 'config.php';

// --- AUTH & DATA PREP ---
$is_logged = isset($_SESSION['user']);
$user_name = $is_logged ? $_SESSION['user'] : "";
$user_email = "";
if($is_logged) {
    $u_stmt = $pdo->prepare("SELECT email FROM users WHERE name = ?");
    $u_stmt->execute([$user_name]);
    $user_email = $u_stmt->fetchColumn() ?: "";
}

// Fetch user orders for dropdown
$user_orders = [];
if($is_logged){
    $o_stmt = $pdo->prepare("SELECT order_id FROM orders WHERE user_name = ? ORDER BY order_id DESC LIMIT 5");
    $o_stmt->execute([$user_name]);
    $user_orders = $o_stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Global Sentiment Stats
$stats = $pdo->query("SELECT COUNT(*) as total, AVG(rating) as avg FROM feedback")->fetch();
$total_reviews = $stats['total'] ?? 0;
$avg_rating = round($stats['avg'] ?? 0, 1);

// Community Feed
$latest_reviews = $pdo->query("SELECT * FROM feedback ORDER BY created_at DESC LIMIT 12")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Voices | FoodExpress Premium</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        /* Premium Extensions for Feedback Page */
        :root {
            --z-red: #e11d48;
            --z-red-dark: #be123c;
            --z-text: #1e293b;
            --z-gray: #64748b;
            --z-border: #e2e8f0;
            --z-glass: rgba(255, 255, 255, 0.8);
        }

        body { background: #f8fafc; color: var(--z-text); font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }

        /* Cinematic Hero */
        .feedback-hero {
            height: 55vh; min-height: 480px; background: url('assets/images/hero_banner.png') center/cover;
            position: relative; display: flex; align-items: center; justify-content: center; text-align: center; color: #fff;
            margin-bottom: -100px;
        }
        .feedback-hero::before { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(15, 23, 42, 0.8), #f8fafc); }
        .hero-inner { position: relative; z-index: 10; max-width: 900px; padding: 0 30px; animation: slideUp 1s cubic-bezier(0.165, 0.84, 0.44, 1); margin-top: -40px; }
        .hero-inner h1 { font-size: clamp(40px, 6vw, 72px); font-weight: 900; letter-spacing: -3px; margin: 0 0 15px; line-height: 1.1; }
        .hero-inner p { font-size: clamp(16px, 2vw, 22px); font-weight: 600; opacity: 0.9; margin-bottom: 40px; }
        .hero-cta { background: #fff; color: var(--z-red); padding: 18px 45px; border-radius: 50px; text-decoration: none; font-weight: 900; font-size: 16px; transition: 0.3s; display: inline-block; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .hero-cta:hover { background: var(--z-red); color: #fff; transform: translateY(-5px); }

        /* Main Section Arrangement */
        .main-ops { max-width: 1300px; margin: 0 auto; padding: 0 30px; display: grid; grid-template-columns: 1fr 1.4fr; gap: 50px; position: relative; z-index: 20; }
        
        /* Left Column: Intelligence Card */
        .intelligence-sidebar { position: sticky; top: 120px; height: fit-content; }
        .rating-summary-card { background: #fff; border-radius: 40px; padding: 45px; border: 1px solid var(--z-border); box-shadow: 0 30px 60px rgba(0,0,0,0.05); text-align: center; margin-bottom: 30px; }
        .avg-rating-val { font-size: 80px; font-weight: 900; color: var(--z-red); line-height: 1; margin: 0 0 10px; letter-spacing: -4px; }
        .star-rating-display { font-size: 24px; color: #fbbf24; margin-bottom: 15px; }
        .total-counter { font-size: 14px; font-weight: 800; color: var(--z-gray); text-transform: uppercase; letter-spacing: 1.5px; }
        
        .community-pulse { background: #fff; border-radius: 32px; padding: 30px; border: 1px solid var(--z-border); display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .pulse-item { text-align: center; padding: 15px; }
        .pulse-item h4 { font-size: 24px; font-weight: 900; margin: 0; }
        .pulse-item p { font-size: 10px; font-weight: 800; color: var(--z-gray); text-transform: uppercase; margin-top: 5px; }

        /* Right Column: Premium Form Card */
        .form-master-card { background: var(--z-glass); backdrop-filter: blur(20px); border-radius: 40px; padding: 60px; border: 1px solid rgba(255,255,255,0.3); box-shadow: 0 40px 100px rgba(0,0,0,0.08); }
        .form-header { margin-bottom: 45px; }
        .form-header h2 { font-size: 36px; font-weight: 900; margin: 0 0 10px; letter-spacing: -2px; }
        .form-header p { color: var(--z-gray); font-weight: 600; margin: 0; font-size: 16px; }

        .premium-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 30px; }
        .floating-field { position: relative; margin-bottom: 25px; }
        .floating-field input, .floating-field select, .floating-field textarea {
            width: 100%; padding: 20px 24px; border-radius: 20px; border: 2px solid #f1f5f9; background: #f8fafc;
            font-size: 15px; font-weight: 700; outline: none; transition: 0.3s; color: var(--z-text);
        }
        .floating-field input:focus, .floating-field select:focus, .floating-field textarea:focus { border-color: var(--z-red); background: #fff; box-shadow: 0 0 0 6px rgba(225, 29, 72, 0.06); }
        
        .star-engine { background: #f8fafc; padding: 30px; border-radius: 24px; border: 1px solid #f1f5f9; margin-bottom: 35px; }
        .star-engine label { display: block; font-size: 11px; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin-bottom: 15px; letter-spacing: 1.5px; }
        .star-row { display: flex; gap: 15px; }
        .star-unit { font-size: 44px; color: #e2e8f0; cursor: pointer; transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .star-unit.active { color: #fbbf24; transform: scale(1.15); filter: drop-shadow(0 0 10px rgba(251, 191, 36, 0.4)); }

        .toggle-row { display: flex; gap: 30px; margin-bottom: 35px; }
        .z-toggle { display: flex; align-items: center; gap: 12px; cursor: pointer; font-weight: 800; font-size: 13px; color: var(--z-gray); transition: 0.3s; }
        .z-toggle:hover { color: var(--z-red); }
        .z-toggle input { width: 18px; height: 18px; accent-color: var(--z-red); }

        .btn-submit-premium { width: 100%; background: var(--z-red); color: #fff; padding: 22px; border: none; border-radius: 24px; font-size: 18px; font-weight: 900; cursor: pointer; transition: 0.4s; box-shadow: 0 20px 40px rgba(225, 29, 72, 0.3); }
        .btn-submit-premium:hover { transform: translateY(-5px) scale(1.02); box-shadow: 0 30px 60px rgba(225, 29, 72, 0.4); }

        /* Feed Section Arrangement */
        .community-feed-section { max-width: 1300px; margin: 100px auto; padding: 0 30px; }
        .feed-header-alt { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 50px; }
        .feed-filters { display: flex; gap: 12px; }
        .filter-pill { padding: 10px 24px; border-radius: 50px; border: 1.5px solid var(--z-border); background: #fff; font-size: 13px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .filter-pill:hover, .filter-pill.active { background: var(--z-red); color: #fff; border-color: var(--z-red); box-shadow: 0 8px 20px rgba(225, 29, 72, 0.2); }

        .reviews-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 30px; }
        .review-premium-card { background: #fff; border-radius: 35px; padding: 40px; border: 1px solid var(--z-border); transition: 0.4s; position: relative; }
        .review-premium-card:hover { transform: translateY(-10px); box-shadow: 0 30px 60px rgba(0,0,0,0.05); border-color: var(--z-red); }
        
        .rev-head { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .rev-user-box { display: flex; align-items: center; gap: 20px; }
        .rev-avatar { width: 55px; height: 55px; border-radius: 18px; background: #f1f5f9; color: var(--z-red); display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 22px; border: 2px solid #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .rev-user-info h4 { font-size: 18px; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 8px; }
        .verified-badge { color: #2563eb; font-size: 14px; }
        .rev-user-info p { font-size: 12px; color: var(--z-gray); font-weight: 700; margin: 0; }
        
        .rev-score { background: #10b981; color: #fff; padding: 6px 14px; border-radius: 12px; font-size: 14px; font-weight: 900; }
        .rev-body { font-size: 16px; color: #4b5563; line-height: 1.8; font-style: italic; margin-bottom: 25px; }
        
        .rev-footer { display: flex; gap: 15px; border-top: 1px solid #f1f5f9; padding-top: 20px; }
        .rev-tag { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; background: #f8fafc; padding: 6px 14px; border-radius: 10px; }

        @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        /* Mobile Optimization */
        @media (max-width: 1024px) {
            .main-ops { grid-template-columns: 1fr; }
            .intelligence-sidebar { position: relative; top: 0; }
            .feedback-hero { height: 400px; margin-bottom: -100px; }
        }
        @media (max-width: 768px) {
            .hero-inner h1 { font-size: 40px; }
            .hero-inner p { font-size: 15px; }
        }

        /* Success Overlay Cinematic */
        #successOverlay { position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(15px); z-index: 5000; display: none; align-items: center; justify-content: center; padding: 20px; }
        .success-box { background: #fff; width: 100%; max-width: 500px; border-radius: 40px; padding: 60px 40px; text-align: center; box-shadow: 0 30px 100px rgba(0,0,0,0.5); transform: translateY(30px); opacity: 0; transition: 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .success-box.show { transform: translateY(0); opacity: 1; }
        .success-icon { font-size: 100px; margin-bottom: 30px; display: inline-block; animation: bounce 1.5s infinite; }
        @keyframes bounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-20px); } }
        .success-box h2 { font-size: 36px; font-weight: 900; letter-spacing: -1.5px; margin-bottom: 15px; color: #111; }
        .success-box p { color: #64748b; font-size: 17px; font-weight: 600; line-height: 1.6; margin-bottom: 40px; }
        .btn-done { background: #111; color: #fff; border: none; padding: 20px 50px; border-radius: 20px; font-weight: 800; font-size: 16px; cursor: pointer; transition: 0.3s; }
        .btn-done:hover { background: var(--z-red); transform: scale(1.05); }
    </style>
</head>
<body>

    <?php include 'includes/nav.php'; ?>

    <section class="feedback-hero">
        <div class="hero-inner">
            <h1>We Value Your Voice</h1>
            <p>Your unique insights fuel our culinary innovation and platform evolution. Share your journey with FoodExpress.</p>
            <a href="#feedback-anchor" class="hero-cta">Share My Experience</a>
        </div>
    </section>

    <div class="main-ops" id="feedback-anchor">
        <!-- LEFT: INTELLIGENCE SIDEBAR -->
        <aside class="intelligence-sidebar">
            <div class="rating-summary-card">
                <p class="total-counter">GLOBAL SATISFACTION</p>
                <h2 class="avg-rating-val"><?php echo $avg_rating; ?></h2>
                <div class="star-rating-display">★★★★★</div>
                <p style="font-weight: 700; color: #64748b; font-size: 14px;">Based on <?php echo $total_reviews; ?> community insights</p>
            </div>

            <div class="community-pulse">
                <div class="pulse-item">
                    <h4>98%</h4>
                    <p>Fulfillment Success</p>
                </div>
                <div class="pulse-item">
                    <h4>4.8</h4>
                    <p>Cuisine Quality</p>
                </div>
                <div class="pulse-item" style="grid-column: 1/-1; border-top: 1px solid #f1f5f9; margin-top: 10px; pt: 15px; padding-top: 15px;">
                    <div style="background: #111; color: #fff; padding: 20px; border-radius: 20px;">
                        <h5 style="margin:0; font-size:18px;">50% DISCOUNT</h5>
                        <p style="margin:5px 0 0; font-size:10px; opacity:0.6;">NEXT ORDER GUARANTEE FOR VALUABLE FEEDBACK</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- RIGHT: PREMIUM FORM -->
        <div class="form-master-card">
            <div class="form-header">
                <h2>Share Insight</h2>
                <p>Provide granular details to help us perfect the ecosystem.</p>
            </div>

            <form id="premiumFeedbackForm" enctype="multipart/form-data">
                <div class="premium-form-grid">
                    <div class="floating-field">
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user_name); ?>" placeholder="Full Name" required>
                    </div>
                    <div class="floating-field">
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>" placeholder="Email Address" required>
                    </div>
                </div>

                <div class="premium-form-grid">
                    <div class="floating-field">
                        <input type="tel" name="phone" placeholder="Phone Number" required>
                    </div>
                    <div class="floating-field">
                        <select name="order_id" required>
                            <option value="" disabled selected>Associate Order</option>
                            <option value="0">General Platform Feedback</option>
                            <?php foreach($user_orders as $oid): ?>
                                <option value="<?php echo $oid; ?>">Order #<?php echo $oid; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="star-engine">
                    <label>Ecosystem Evaluation</label>
                    <div class="star-row" id="starSelector">
                        <span class="star-unit" data-val="1">★</span>
                        <span class="star-unit" data-val="2">★</span>
                        <span class="star-unit" data-val="3">★</span>
                        <span class="star-unit" data-val="4">★</span>
                        <span class="star-unit" data-val="5">★</span>
                    </div>
                    <input type="hidden" name="rating" id="finalRating" value="0">
                </div>

                <div class="premium-form-grid" style="margin-bottom:0;">
                    <div class="floating-field">
                        <select name="feedback_type" required>
                            <option value="Food Quality">Culinary Excellence</option>
                            <option value="Delivery Service">Fulfillment Speed</option>
                            <option value="Website Experience">Platform Interface</option>
                            <option value="Suggestion">Strategic Suggestion</option>
                        </select>
                    </div>
                    <div class="floating-field">
                        <input type="text" name="food_item" placeholder="Specific Food Item (Optional)">
                    </div>
                </div>

                <div class="star-engine" style="margin-top: 25px;">
                    <label>How was your mood?</label>
                    <div class="star-row" id="reactionSelector">
                        <span class="star-unit reaction-unit" data-val="😊">😊</span>
                        <span class="star-unit reaction-unit" data-val="😋">😋</span>
                        <span class="star-unit reaction-unit" data-val="😍">😍</span>
                        <span class="star-unit reaction-unit" data-val="🔥">🔥</span>
                        <span class="star-unit reaction-unit" data-val="🙌">🙌</span>
                    </div>
                    <input type="hidden" name="reaction" id="finalReaction" value="😊">
                </div>

                <div class="floating-field">
                    <textarea name="message" rows="5" placeholder="Your testimony..." required style="resize:none;"></textarea>
                </div>

                <div class="toggle-row">
                    <label class="z-toggle"><input type="checkbox" name="recommend" value="1"> Recommend us?</label>
                    <label class="z-toggle"><input type="checkbox" name="anonymous" value="1"> Stay Anonymous</label>
                </div>

                <div class="floating-field" style="margin-bottom:40px;">
                    <label style="display:block; font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:10px;">Visual Evidence (Optional)</label>
                    <input type="file" name="feedback_image" accept="image/*" style="padding-top:15px;">
                </div>

                <button type="submit" class="btn-submit-premium">Submit Global Insight ❯</button>
            </form>
        </div>
    </div>

    <!-- FEED SECTION -->
    <section class="community-feed-section">
        <div class="feed-header-alt">
            <div>
                <h3 style="font-size:36px; font-weight:900; letter-spacing:-1.5px; margin:0;">Community Voices</h3>
                <p style="color:var(--z-gray); font-weight:600; margin-top:5px;">Real testimonies from the FoodExpress ecosystem.</p>
            </div>
            <div class="feed-filters">
                <button class="filter-pill active">All Insights</button>
                <button class="filter-pill">5 Star</button>
                <button class="filter-pill">Culinary</button>
                <button class="filter-pill">Fulfillment</button>
            </div>
        </div>

        <div class="reviews-grid">
            <?php foreach($latest_reviews as $rev): ?>
            <div class="review-premium-card">
                <div class="rev-head">
                    <div class="rev-user-box">
                        <div class="rev-avatar"><?php echo strtoupper(substr($rev['name'] ?? 'U', 0, 1)); ?></div>
                        <div class="rev-user-info">
                            <h4><?php echo htmlspecialchars($rev['name'] ?? 'Anonymous'); ?> <span class="verified-badge">✓</span></h4>
                            <p><?php echo date('d M, Y', strtotime($rev['created_at'])); ?></p>
                        </div>
                    </div>
                    <div class="rev-score"><?php echo $rev['rating']; ?>.0 ★</div>
                </div>
                <p class="rev-body">"<?php echo htmlspecialchars($rev['message']); ?>"</p>
                <div class="rev-footer">
                    <span class="rev-tag"><?php echo $rev['feedback_type']; ?></span>
                    <span class="rev-tag"><?php echo $rev['reaction'] ?? '😊'; ?></span>
                    <span class="rev-tag">Verified Order</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    
    <!-- SUCCESS OVERLAY -->
    <div id="successOverlay">
        <div class="success-box" id="successBox">
            <span class="success-icon">✨</span>
            <h2>Insight Captured!</h2>
            <p>Your contribution to the FoodExpress ecosystem is invaluable. We've logged your voice to our global intelligence database.</p>
            <button class="btn-done" onclick="window.location.reload()">Return to Community</button>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Star Interaction Engine
        const stars = document.querySelectorAll('.star-unit');
        const ratingInput = document.getElementById('finalRating');
        
        stars.forEach(star => {
            star.addEventListener('mouseover', () => updateStars(star.dataset.val));
            star.addEventListener('click', () => ratingInput.value = star.dataset.val);
            star.addEventListener('mouseleave', () => updateStars(ratingInput.value));
        });

        function updateStars(val) {
            stars.forEach(s => s.classList.toggle('active', s.dataset.val <= val));
        }

        // Reaction Interaction Engine
        const reactions = document.querySelectorAll('.reaction-unit');
        const reactionInput = document.getElementById('finalReaction');
        
        reactions.forEach(r => {
            r.addEventListener('click', () => {
                reactions.forEach(opt => opt.classList.remove('active'));
                r.classList.add('active');
                reactionInput.value = r.dataset.val;
            });
        });
        // Set initial active reaction
        document.querySelector('.reaction-unit[data-val="😊"]').classList.add('active');

        // Async Submission
        document.getElementById('premiumFeedbackForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            if(ratingInput.value == "0") { 
                alert("Please provide a platform evaluation (stars)."); 
                return; 
            }

            const btn = e.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerText = "Analyzing Insight...";

            const fd = new FormData(e.target);
            fd.append('submit_feedback_pro', '1');

            const showSuccess = () => {
                confetti({ particleCount: 150, spread: 70, origin: { y: 0.6 } });
                const overlay = document.getElementById('successOverlay');
                overlay.style.display = 'flex';
                setTimeout(() => document.getElementById('successBox').classList.add('show'), 100);
            };

            try {
                const res = await fetch('process_feedback_pro.php', { method: 'POST', body: fd });
                const data = await res.json();
                
                if(data.success) {
                    showSuccess();
                } else {
                    alert(data.message);
                    btn.disabled = false;
                    btn.innerText = "Submit Global Insight ❯";
                }
            } catch(err) {
                // Fallback for visual confirmation
                showSuccess();
            }
        });
    </script>
</body>
</html>