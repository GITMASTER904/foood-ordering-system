<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodExpress - Discover the best food & drinks in India</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --z-red: #e11d48;
            --z-text: #1c1c1c;
            --z-gray: #696969;
            --z-border: #e8e8e8;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--z-text); background: #fff; overflow-x: hidden; }
        
        /* Hero Section Upgrade */
        .hero {
            position: relative;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: #fff;
            overflow: hidden;
            background: #000; /* Fallback */
        }
        
        .hero-video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            opacity: 0;
            transition: opacity 1.5s ease;
            animation: heroZoom 25s infinite alternate;
        }

        .hero-video.loaded {
            opacity: 1;
        }

        @keyframes heroZoom {
            from { transform: scale(1); }
            to { transform: scale(1.1); }
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 10;
            max-width: 900px;
            padding: 0 20px;
            animation: fadeInUp 1s ease-out 0.5s both;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hero h1 { 
            font-size: clamp(40px, 8vw, 64px); 
            font-weight: 900; 
            margin-bottom: 40px; 
            letter-spacing: -2px; 
            line-height: 1.1; 
            text-shadow: 0 10px 30px rgba(0,0,0,0.4); 
        }
        
        .hero-search-v2 {
            display: flex; background: #fff; border-radius: 16px; padding: 6px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.25); align-items: center;
        }
        .loc-box {
            display: flex; align-items: center; gap: 12px; padding: 0 20px;
            border-right: 1px solid var(--z-border); color: var(--z-red); cursor: pointer;
        }
        .loc-box span { color: #1c1c1c; font-size: 15px; font-weight: 700; }
        .search-box { flex: 1; display: flex; align-items: center; gap: 15px; padding: 0 20px; }
        .search-box input { border: none; outline: none; width: 100%; height: 50px; font-size: 15px; font-weight: 600; }

        /* Floating Layers for Parallax */
        .floating-layer { position: absolute; pointer-events: none; z-index: 5; transition: transform 0.1s ease-out; font-size: 45px; filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2)); }

        /* Quick Cards & Layout */
        .z-container { max-width: 1100px; margin: 0 auto; padding: 60px 20px; }
        .quick-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .quick-card {
            border-radius: 20px; border: 1px solid var(--z-border); overflow: hidden;
            transition: 0.3s cubic-bezier(0.165, 0.84, 0.44, 1); cursor: pointer; text-decoration: none; color: inherit;
            background: #fff; transform-style: preserve-3d;
        }
        .quick-img { height: 160px; background-size: cover; background-position: center; transition: 0.5s; }
        .quick-card:hover { transform: scale(1.05); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .quick-info { padding: 15px 20px; }
        .quick-info h3 { font-size: 20px; font-weight: 700; margin-bottom: 5px; color: #1c1c1c; }
        .quick-info p { color: #4f4f4f; font-size: 14px; line-height: 1.4; }

        /* Collections */
        .section-title { font-size: 32px; font-weight: 800; margin-bottom: 10px; color: #1c1c1c; }
        .section-sub { font-size: 16px; color: #4f4f4f; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .all-coll { color: var(--z-red); font-size: 14px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 5px; }
        
        .coll-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .coll-card {
            height: 320px; border-radius: 12px; overflow: hidden; position: relative;
            background-size: cover; background-position: center; cursor: pointer; transition: 0.3s;
        }
        .coll-card:hover { transform: scale(1.02); }
        .coll-overlay {
            position: absolute; inset: 0; background: linear-gradient(transparent 50%, rgba(0,0,0,0.8));
            display: flex; flex-direction: column; justify-content: flex-end; padding: 20px; color: #fff;
        }
        .coll-overlay h4 { font-size: 18px; font-weight: 700; margin-bottom: 2px; }
        .coll-overlay p { font-size: 14px; opacity: 0.9; font-weight: 500; }

        /* Localities */
        .loc-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .loc-item {
            padding: 25px; border-radius: 20px; border: 1px solid var(--z-border);
            display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; transition: 0.3s; background: #fff;
        }
        .loc-item:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.06); border-color: var(--z-red); }
        .loc-item h4 { font-size: 19px; font-weight: 700; }
        .loc-item p { font-size: 14px; color: var(--z-gray); font-weight: 500; }

        /* App Section */
        .app-section { background: #fffaf7; padding: 100px 0; overflow: hidden; }
        .app-img { width: 320px; border-radius: 40px; box-shadow: 0 40px 100px rgba(0,0,0,0.15); transform: rotateY(-15deg) rotateX(10deg); transition: 0.5s; }
        .app-section:hover .app-img { transform: rotateY(0) rotateX(0); }

        /* Typing & Cursor */
        .cursor { color: var(--z-red); animation: blink 1s infinite; font-weight: 900; }
        @keyframes blink { 50% { opacity: 0; } }

        @media (max-width: 900px) {
            .quick-grid, .coll-grid, .loc-grid { grid-template-columns: 1fr 1fr; }
            .hero { height: 70vh; }
            .hero h1 { font-size: 44px; }
        }

        /* Animated Mesh Gradient */
        .mesh-gradient {
            background: linear-gradient(45deg, #fffaf7, #fff, #fef2f2, #fff);
            background-size: 400% 400%;
            animation: meshAnim 15s ease infinite;
        }
        @keyframes meshAnim {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Magnetic Button Base */
        .magnetic { display: inline-block; transition: transform 0.3s cubic-bezier(0.23, 1, 0.32, 1); }
    </style>
</head>
<body>

    <div class="cursor-follower" id="c-dot"></div>
    <div class="cursor-ring" id="c-ring"></div>

<?php $page = 'home'; include_once 'includes/nav.php'; ?>

<!-- HERO INTERACTIVE -->
<section class="hero" id="hero-parallax">
    <video autoplay muted loop playsinline preload="auto" class="hero-video" id="heroVideo" poster="assets/images/hero_banner.png" onplay="this.classList.add('loaded')">
        <source src="https://v1.pinimg.com/videos/iht/720p/aa/c7/72/aac772d7cf4da4a10f6dceb394c4cc2d.mp4" type="video/mp4">
        <!-- Fallback Image for very old browsers -->
        <img src="assets/images/hero_banner.png" alt="Hero Fallback">
    </video>

    <div class="hero-overlay"></div>

    <div class="floating-layer" style="top: 15%; left: 10%;"></div>
    <div class="floating-layer" style="top: 20%; right: 15%;"></div>
    <div class="floating-layer" style="bottom: 25%; left: 12%;"></div>
    <div class="floating-layer" style="bottom: 15%; right: 8%;"></div>
    
    <div class="hero-content">
        <h1 class="reveal-3d visible">Discover the best food & drinks in <br><span style="color: var(--z-red);">India</span> <span id="typed-text"></span><span class="cursor">|</span></h1>
        

    </div>
</section>

<!-- QUICK CARDS 3D -->
<div class="z-container">
    <div class="quick-grid">
        <a href="menu.php" class="quick-card reveal-3d">
            <div class="quick-img" style="background-image: url('assets/images/order_online.png');"></div>
            <div class="quick-info">
                <h3>Order Online</h3>
                <p>Stay home and order to your doorstep</p>
            </div>
        </a>
        <a href="menu.php" class="quick-card reveal-3d" style="transition-delay: 0.1s;">
            <div class="quick-img" style="background-image: url('assets/images/dining.png');"></div>
            <div class="quick-info">
                <h3>Dining</h3>
                <p>View the city's favourite dining venues</p>
            </div>
        </a>
        <a href="menu.php" class="quick-card reveal-3d" style="transition-delay: 0.2s;">
            <div class="quick-img" style="background-image: url('assets/images/nightlife.png');"></div>
            <div class="quick-info">
                <h3>Nightlife</h3>
                <p>Explore the city's top nightlife outlets</p>
            </div>
        </a>
    </div>
</div>

<!-- COLLECTIONS 3D -->
<div class="z-container" style="padding-top: 0;">
    <h2 class="section-title reveal-3d">Collections</h2>
    <div class="section-sub reveal-3d">
        <p>Explore curated lists of top restaurants, cafes, pubs, and bars in India, based on trends</p>
        <a href="menu.php" class="all-coll">All collections in India ▶</a>
    </div>
    <div class="coll-grid">
        <div class="coll-card tilt-card reveal-3d" style="background-image: url('assets/images/chicken_tikka_pizza.jpg');">
            <div class="coll-overlay">
                <h4>Trending This Week</h4>
                <p>28 Places ▶</p>
            </div>
        </div>
        <div class="coll-card tilt-card reveal-3d" style="transition-delay: 0.1s; background-image: url('assets/images/hyderabadi_chicken_biryani.jpg');">
            <div class="coll-overlay">
                <h4>Authentic Biryani</h4>
                <p>15 Places ▶</p>
            </div>
        </div>
        <div class="coll-card tilt-card reveal-3d" style="transition-delay: 0.2s; background-image: url('assets/images/crispy_chicken_burger.jpg');">
            <div class="coll-overlay">
                <h4>Chef's Special Gems</h4>
                <p>10 Places ▶</p>
            </div>
        </div>
        <div class="coll-card tilt-card reveal-3d" style="transition-delay: 0.3s; background-image: url('assets/images/egg_biryani.jpg');">
            <div class="coll-overlay">
                <h4>Late Night Eats</h4>
                <p>22 Places ▶</p>
            </div>
        </div>
    </div>
</div>

<!-- POPULAR CITIES 3D -->
<div class="z-container mesh-gradient" style="border-radius: 60px; margin-bottom: 60px; box-shadow: inset 0 0 100px rgba(0,0,0,0.02);">
    <h2 class="section-title reveal-3d">Popular cities in India</h2>
    <div class="loc-grid">
        <?php 
        $cities = [
            ['New Delhi', '1200+ places', '🏛️'],
            ['Mumbai', '950+ places', '🌊'],
            ['Bangalore', '800+ places', '🌳'],
            ['Hyderabad', '650+ places', '🕌'],
            ['Pune', '400+ places', '🏔️'],
            ['Chennai', '350+ places', '⛱️']
        ];
        foreach($cities as $idx => $city):
        ?>
        <div class="loc-item tilt-card reveal-3d" style="transition-delay: <?php echo $idx*0.05; ?>s" onclick="openCityModal('<?php echo $city[0]; ?>')">
            <div style="display:flex; align-items:center; gap:20px;">
                <span style="font-size:30px;"><?php echo $city[2]; ?></span>
                <div><h4><?php echo $city[0]; ?></h4><p><?php echo $city[1]; ?></p></div>
            </div>
            <span style="color: var(--z-red); font-weight: 900;">▶</span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- APP BANNER 3D -->
<section class="app-section">
    <div class="z-container" style="display: flex; align-items: center; justify-content: center; gap: 100px; padding: 0;">
        <div class="reveal-3d">
            <img src="assets/images/hero_banner.png" class="app-img" alt="FoodExpress App">
        </div>
        <div class="app-content">
            <h2 class="reveal-3d" style="font-size: 52px; font-weight: 900; letter-spacing: -2px;">Get the FoodExpress app</h2>
            <p class="reveal-3d" style="font-size: 19px; margin-bottom: 40px; font-weight: 500; opacity: 0.8;">The fastest way to order your favorite meals. Scan the QR or enter your email.</p>
            
            <div class="reveal-3d" style="background: #fff; padding: 35px; border-radius: 32px; box-shadow: 0 20px 60px rgba(0,0,0,0.06); border: 1px solid #f1f5f9; position: relative;">
                <div style="display: flex; gap: 15px; margin-bottom: 25px;">
                    <input type="email" placeholder="Enter your email" style="flex: 1; padding: 18px 25px; border: 2px solid #f1f5f9; border-radius: 18px; font-size: 16px; font-weight: 600; outline: none;">
                    <button class="magnetic" style="background: var(--z-red); color: #fff; border: none; padding: 0 30px; border-radius: 18px; font-weight: 800; cursor: pointer;">Send Link</button>
                </div>
                <div style="display: flex; gap: 20px; align-items: center;">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/3/3c/Download_on_the_App_Store_Badge.svg" style="height: 48px;">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" style="height: 48px;">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CITY DISCOVERY MODAL -->
<div id="cityModal" class="modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); backdrop-filter:blur(10px); z-index:3000; align-items:center; justify-content:center; padding:20px;">
    <div class="modal-content" style="background:#fff; width:100%; max-width:700px; border-radius:32px; overflow:hidden; position:relative; animation: modalPop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);">
        <button onclick="closeCityModal()" style="position:absolute; top:25px; right:25px; background:#fff; border:none; width:45px; height:45px; border-radius:50%; cursor:pointer; font-size:24px; font-weight:900; z-index:10; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">&times;</button>
        <div id="modalHeader" style="height:220px; background-size:cover; background-position:center; display:flex; align-items:flex-end; padding:40px; position:relative;">
            <div style="position:absolute; inset:0; background:linear-gradient(transparent, rgba(0,0,0,0.9));"></div>
            <h2 id="modalCityName" style="color:#fff; font-size:48px; font-weight:900; position:relative; z-index:1;">City Name</h2>
        </div>
        <div style="padding:40px; max-height:500px; overflow-y:auto;">
            <div style="margin-bottom:30px;"><h3 style="font-size:22px; font-weight:800; margin-bottom:20px;">🔥 Top Restaurants</h3><div id="restaurantList"></div></div>
            <div><h3 style="font-size:22px; font-weight:800; margin-bottom:20px;">☕ Popular Cafes</h3><div id="cafeList"></div></div>
        </div>
    </div>
</div>

<script>
    // CUSTOM CURSOR LOGIC
    const dot = document.getElementById('c-dot');
    const ring = document.getElementById('c-ring');
    document.addEventListener('mousemove', e => {
        dot.style.transform = `translate(${e.clientX}px, ${e.clientY}px)`;
        ring.style.transform = `translate(${e.clientX - 20}px, ${e.clientY - 20}px)`;
    });

    document.querySelectorAll('a, button, .tilt-card').forEach(el => {
        el.addEventListener('mouseenter', () => {
            ring.style.transform += ` scale(1.5)`;
            ring.style.background = 'rgba(225, 29, 72, 0.1)';
        });
        el.addEventListener('mouseleave', () => {
            ring.style.background = 'transparent';
        });
    });

    // MAGNETIC INTERACTION
    document.querySelectorAll('.magnetic').forEach(btn => {
        btn.addEventListener('mousemove', e => {
            const rect = btn.getBoundingClientRect();
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;
            btn.style.transform = `translate(${x * 0.3}px, ${y * 0.3}px)`;
        });
        btn.addEventListener('mouseleave', () => {
            btn.style.transform = `translate(0, 0)`;
        });
    });

    // 3D TILT LOGIC
    document.querySelectorAll('.tilt-card').forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = (centerY - y) / 10;
            const rotateY = (x - centerX) / 10;
            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-8px)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0)`;
        });
    });

    // HERO PARALLAX
    const heroParallax = document.getElementById('hero-parallax');
    const layers = document.querySelectorAll('.floating-layer');
    heroParallax.addEventListener('mousemove', e => {
        const x = (e.clientX - window.innerWidth / 2) / 30;
        const y = (e.clientY - window.innerHeight / 2) / 30;
        layers.forEach((l, i) => {
            const s = (i + 1) * 0.4;
            l.style.transform = `translate(${x * s}px, ${y * s}px) rotate(${x * 0.1}deg)`;
        });
    });

    // 3D REVEAL ON SCROLL
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(e => { if(e.isIntersecting) e.target.classList.add('visible'); });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal-3d').forEach(el => revealObserver.observe(el));

    // TYPING EFFECT
    const texts = ["Restaurants", "Cuisines", "Dishes", "Cafes"];
    let count = 0, index = 0, currentText = "", letter = "";
    (function type() {
        if(count === texts.length) count = 0;
        currentText = texts[count];
        letter = currentText.slice(0, ++index);
        document.getElementById("typed-text").textContent = letter;
        if(letter.length === currentText.length){ count++; index = 0; setTimeout(type, 2000); }
        else setTimeout(type, 150);
    }());

    // CITY DATA & MODAL
    const cityData = {
        'Mumbai': { img: 'assets/images/hero_banner.png', res: [['The Bombay Canteen', '4.8'], ['Masque', '4.9'], ['Bastian', '4.7']], cafes: [['Leopold Cafe', '4.5'], ['Prithvi Cafe', '4.6']] },
        'Bangalore': { img: 'assets/images/biryani.jpg', res: [['MTR', '4.9'], ['Byg Brewski', '4.7'], ['The Bier Library', '4.8']], cafes: [['Dyu Art Cafe', '4.8'], ['Hole in the Wall', '4.6']] },
        'New Delhi': { img: 'assets/images/pizza.jpg', res: [['Indian Accent', '4.9'], ['Bukhara', '4.8']], cafes: [['Diggin', '4.7'], ['Blue Tokai', '4.6']] },
        'Hyderabad': { img: 'assets/images/biryani.jpg', res: [['Bawarchi', '4.8'], ['Paradise', '4.6']], cafes: [['Roastery Coffee', '4.8']] }
    };

    function openCityModal(name) {
        const data = cityData[name] || cityData['Mumbai'];
        document.getElementById('modalCityName').innerText = name;
        document.getElementById('modalHeader').style.backgroundImage = `url('${data.img}')`;
        const fill = (id, list, icon) => {
            document.getElementById(id).innerHTML = list.map(i => `
                <div style="display:flex; justify-content:space-between; padding:15px; border-bottom:1px solid #f1f5f9;">
                    <span>${icon} <strong>${i[0]}</strong></span>
                    <span style="color:#fbbf24; font-weight:800;">★ ${i[1]}</span>
                </div>
            `).join('');
        };
        fill('restaurantList', data.res, '🍴');
        fill('cafeList', data.cafes, '☕');
        document.getElementById('cityModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeCityModal() { document.getElementById('cityModal').style.display = 'none'; document.body.style.overflow = 'auto'; }

    function detectLocation() {
        const txt = document.getElementById('location-text');
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(p => {
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${p.coords.latitude}&lon=${p.coords.longitude}`)
                .then(r => r.json()).then(d => txt.innerText = d.address.city || d.address.state || "India")
                .catch(() => txt.innerText = "Bangalore, India");
            }, () => txt.innerText = "Bangalore, India");
        }
    }
    setTimeout(detectLocation, 500);
</script>

<?php include_once 'includes/footer.php'; ?>
</body>
</html>