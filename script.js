/* ===== FoodExpress – script.js ===== */

/* ── 1. NAVBAR SCROLL EFFECT ── */
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
  if (window.scrollY > 60) {
    navbar.classList.add('scrolled');
  } else {
    navbar.classList.remove('scrolled');
  }
  toggleBackToTop();
});

/* ── 2. HAMBURGER MOBILE MENU ── */
const hamburger = document.getElementById('hamburger');
const navLinks  = document.getElementById('navLinks');
hamburger?.addEventListener('click', () => {
  navLinks.classList.toggle('open');
  hamburger.classList.toggle('active');
});
// Close on link click
navLinks?.querySelectorAll('a').forEach(a => {
  a.addEventListener('click', () => {
    navLinks.classList.remove('open');
    hamburger.classList.remove('active');
  });
});

/* ── 3. SEARCH ── */
function doSearch() {
  const q = document.getElementById('searchInput')?.value.trim().toLowerCase();
  if (!q) return;
  filterRestaurants(q, 'search');
  document.getElementById('restaurants')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
document.getElementById('searchInput')?.addEventListener('keydown', e => {
  if (e.key === 'Enter') doSearch();
});

/* ── 4. CATEGORY FILTER (from hero section) ── */
function filterCategory(cat) {
  setFilterByValue(cat);
  document.getElementById('restaurants')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ── 5. RESTAURANT FILTER TABS ── */
let activeFilter = 'all';

function setFilter(btn, filter) {
  activeFilter = filter;
  document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  filterRestaurants('', filter);
}

function setFilterByValue(filter) {
  activeFilter = filter;
  document.querySelectorAll('.filter-tab').forEach(b => {
    b.classList.toggle('active', b.dataset.filter === filter);
  });
  filterRestaurants('', filter);
}

function filterRestaurants(query, filter) {
  const cards = document.querySelectorAll('.rest-card');
  let visibleCount = 0;

  cards.forEach(card => {
    const name  = (card.dataset.name  || '').toLowerCase();
    const tags  = (card.dataset.tags  || '').toLowerCase();
    const matchFilter = !filter || filter === 'all' || tags.includes(filter);
    const matchSearch = !query || name.includes(query) || tags.includes(query);

    if (matchFilter && matchSearch) {
      card.classList.remove('hidden');
      visibleCount++;
    } else {
      card.classList.add('hidden');
    }
  });

  const noResults = document.getElementById('noResults');
  if (noResults) noResults.style.display = visibleCount === 0 ? 'block' : 'none';
}

/* ── 6. STATS COUNTER ── */
function animateCounter(id, target, suffix = '+') {
  const el = document.getElementById(id);
  if (!el) return;
  let current = 0;
  const increment = Math.ceil(target / 80);
  const timer = setInterval(() => {
    current = Math.min(current + increment, target);
    el.textContent = current.toLocaleString() + (current >= target ? suffix : '');
    if (current >= target) clearInterval(timer);
  }, 20);
}

const statsObserver = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      animateCounter('statOrders', 50000);
      animateCounter('statRest', 500);
      animateCounter('statCustomers', 120000);
      statsObserver.disconnect();
    }
  });
}, { threshold: 0.3 });

const statsSection = document.querySelector('.stats-section');
if (statsSection) statsObserver.observe(statsSection);

/* ── 7. SCROLL REVEAL ── */
const revealObserver = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
    }
  });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

document.querySelectorAll('.reveal-up, .reveal-left, .reveal-right').forEach((el, i) => {
  el.style.transitionDelay = `${(i % 4) * 0.08}s`;
  revealObserver.observe(el);
});

/* ── 8. COPY COUPON CODE ── */
function copyCode(code) {
  navigator.clipboard.writeText(code).then(() => {
    showToast(`✅ Code "${code}" copied to clipboard!`);
  }).catch(() => {
    showToast(`Code: ${code}`);
  });
}

/* ── 9. TOAST NOTIFICATION ── */
function showToast(msg, duration = 3000) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = msg;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), duration);
}

/* ── 10. BACK TO TOP ── */
const backToTopBtn = document.getElementById('backToTop');
function toggleBackToTop() {
  if (!backToTopBtn) return;
  backToTopBtn.classList.toggle('visible', window.scrollY > 400);
}
function scrollToTop() {
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

/* ── 11. STICKY NAV STYLE ON SCROLL ── */
document.addEventListener('DOMContentLoaded', () => {
  const style = document.createElement('style');
  style.textContent = `.navbar.scrolled{box-shadow:0 4px 30px rgba(0,0,0,0.12);background:rgba(255,255,255,0.98);}`;
  document.head.appendChild(style);

  // Trigger reveal for elements already in viewport
  document.querySelectorAll('.reveal-up, .reveal-left, .reveal-right').forEach(el => {
    const rect = el.getBoundingClientRect();
    if (rect.top < window.innerHeight) el.classList.add('visible');
  });
});

/* ── 12. SMOOTH CATEGORY CARD HOVER ── */
document.querySelectorAll('.cat-card').forEach(card => {
  card.addEventListener('mouseenter', () => card.style.willChange = 'transform');
  card.addEventListener('mouseleave', () => card.style.willChange = '');
});

/* ── 13. ORDER NOW BUTTON RIPPLE ── */
document.querySelectorAll('.btn-order').forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    const ripple = document.createElement('span');
    ripple.style.cssText = `
      position:absolute;border-radius:50%;
      background:rgba(255,255,255,0.4);
      width:60px;height:60px;
      left:${e.offsetX - 30}px;top:${e.offsetY - 30}px;
      transform:scale(0);animation:rippleAnim .5s linear;
      pointer-events:none;
    `;
    this.style.position = 'relative';
    this.style.overflow = 'hidden';
    this.appendChild(ripple);
    const style = document.createElement('style');
    style.textContent = `@keyframes rippleAnim{to{transform:scale(3);opacity:0;}}`;
    document.head.appendChild(style);
    setTimeout(() => ripple.remove(), 500);
    setTimeout(() => window.location.href = this.href, 350);
  });
});

/* ── 14. SEARCH INPUT LIVE FILTER ── */
document.getElementById('searchInput')?.addEventListener('input', function() {
  if (this.value.trim() === '') {
    filterRestaurants('', activeFilter);
  }
});
