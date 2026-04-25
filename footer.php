<!-- MODERN PREMIUM FOOTER -->
<footer class="main-footer-premium">
    <div class="footer-top-container">
        <div class="footer-brand-row">
            <h2 class="footer-logo">Food<span>Express</span></h2>
            <div class="footer-selectors">
                <button class="selector-btn"><span>🇮🇳</span> India</button>
                <button class="selector-btn"><span>🌐</span> English</button>
            </div>
        </div>

        <div class="footer-grid-v2">
            <div class="footer-col">
                <h4>About FoodExpress</h4>
                <ul>
                    <li><a href="#">Who We Are</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Work With Us</a></li>
                    <li><a href="#">Investor Relations</a></li>
                    <li><a href="#">Report Fraud</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Foodieverse</h4>
                <ul>
                    <li><a href="index.php">FoodExpress</a></li>
                    <li><a href="#">Feeding India</a></li>
                    <li><a href="#">Hyperpure</a></li>
                    <li><a href="#">Expressland</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>For Restaurants</h4>
                <ul>
                    <li><a href="#">Partner With Us</a></li>
                    <li><a href="#">Apps For You</a></li>
                </ul>
                <h4 style="margin-top: 20px;">For Enterprises</h4>
                <ul>
                    <li><a href="#">FoodExpress For Work</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Learn More</h4>
                <ul>
                    <li><a href="#">Privacy</a></li>
                    <li><a href="#">Security</a></li>
                    <li><a href="#">Terms</a></li>
                    <li><a href="#">Sitemap</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Social Links</h4>
                <div class="social-icons">
                    <a href="#" class="social-circle fb"></a>
                    <a href="#" class="social-circle tw"></a>
                    <a href="#" class="social-circle ig"></a>
                    <a href="#" class="social-circle yt"></a>
                </div>
                <div class="app-badges">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/3/3c/Download_on_the_App_Store_Badge.svg" alt="App Store">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" alt="Play Store">
                </div>
            </div>
        </div>

        <div class="footer-bottom-v2">
            <p>By continuing past this page, you agree to our Terms of Service, Cookie Policy, Privacy Policy and Content Policies. All trademarks are properties of their respective owners. <?php echo date('Y'); ?> © FoodExpress™ Ltd. All rights reserved.</p>
        </div>
    </div>
</footer>

<style>
.main-footer-premium { background: #f8f8f8; padding: 60px 0 30px 0; color: #1c1c1c; font-family: 'Plus Jakarta Sans', sans-serif; border-top: 1px solid #eee; }
.footer-top-container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
.footer-brand-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
.footer-logo { font-size: 32px; font-weight: 900; letter-spacing: -1.5px; color: #1c1c1c; }
.footer-logo span { color: #e11d48; }
.footer-selectors { display: flex; gap: 15px; }
.selector-btn { padding: 8px 16px; border: 1px solid #ccc; border-radius: 8px; background: #fff; cursor: pointer; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 8px; transition: 0.2s; }
.selector-btn:hover { background: #f1f5f9; }

.footer-grid-v2 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 30px; margin-bottom: 50px; }
.footer-col h4 { font-weight: 700; margin-bottom: 15px; text-transform: uppercase; font-size: 13px; letter-spacing: 1.2px; color: #1c1c1c; }
.footer-col ul { list-style: none; padding: 0; margin: 0; }
.footer-col li { margin-bottom: 10px; }
.footer-col a { color: #696969; text-decoration: none; font-size: 14px; font-weight: 500; transition: 0.2s; }
.footer-col a:hover { color: #1c1c1c; }

.social-icons { display: flex; gap: 12px; margin-bottom: 20px; }
.social-circle { width: 28px; height: 28px; background: #1c1c1c; border-radius: 50%; transition: 0.3s; opacity: 0.8; }
.social-circle:hover { transform: translateY(-3px); opacity: 1; }
.app-badges img { height: 32px; display: block; margin-bottom: 12px; cursor: pointer; transition: 0.3s; }
.app-badges img:hover { transform: scale(1.05); }

.footer-bottom-v2 { border-top: 1px solid #e8e8e8; padding-top: 25px; }
.footer-bottom-v2 p { font-size: 13px; color: #4f4f4f; line-height: 1.6; opacity: 0.8; }

@media (max-width: 900px) {
    .footer-grid-v2 { grid-template-columns: repeat(3, 1fr); gap: 40px; }
}
@media (max-width: 600px) {
    .footer-grid-v2 { grid-template-columns: repeat(2, 1fr); }
    .footer-brand-row { flex-direction: column; align-items: flex-start; gap: 20px; }
}
</style>
