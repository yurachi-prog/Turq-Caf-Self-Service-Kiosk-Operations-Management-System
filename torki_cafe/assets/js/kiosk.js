// ============================================================
// Turq Café — Kiosk JavaScript
// ============================================================

const cart = {};   // { product_id: { name, price, qty, emoji } }

// ── Category Filter ──────────────────────────────────────
document.querySelectorAll('.cat-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const cat = tab.dataset.cat;
    document.querySelectorAll('.menu-section').forEach(sec => {
      sec.style.display = (cat === 'All' || sec.dataset.cat === cat) ? '' : 'none';
    });
  });
});

// ── Add to Cart ──────────────────────────────────────────
function addToCart(id, name, price, emoji) {
  if (cart[id]) {
    cart[id].qty++;
  } else {
    cart[id] = { name, price: parseFloat(price), qty: 1, emoji };
  }
  updateCartUI();
  showToast('➕ ' + name + ' added to cart');
  document.querySelector('[data-card-id="' + id + '"]')?.classList.add('in-cart');
}

// ── Cart UI ──────────────────────────────────────────────
function updateCartUI() {
  const totalItems = Object.values(cart).reduce((s, i) => s + i.qty, 0);
  const totalAmt   = Object.values(cart).reduce((s, i) => s + i.price * i.qty, 0);

  // Header badge
  document.querySelectorAll('.cart-count').forEach(el => el.textContent = totalItems);

  // Drawer items
  const itemsEl = document.getElementById('cartItems');
  if (!itemsEl) return;

  if (totalItems === 0) {
    itemsEl.innerHTML = `
      <div class="cart-empty">
        <div class="empty-icon">🛒</div>
        <p>Your cart is empty.<br>Browse the menu to add items.</p>
      </div>`;
    document.getElementById('cartTotal').textContent = '₱0.00';
    document.getElementById('checkoutBtn').disabled = true;
    return;
  }

  document.getElementById('checkoutBtn').disabled = false;

  let html = '';
  for (const [id, item] of Object.entries(cart)) {
    html += `
      <div class="cart-item">
        <div class="cart-item-icon">${item.emoji}</div>
        <div class="cart-item-info">
          <div class="cart-item-name">${escHtml(item.name)}</div>
          <div class="cart-item-price">₱${item.price.toFixed(2)} × ${item.qty} = ₱${(item.price * item.qty).toFixed(2)}</div>
        </div>
        <div class="qty-controls">
          <button class="qty-btn" onclick="changeQty(${id}, -1)">−</button>
          <span class="qty-display">${item.qty}</span>
          <button class="qty-btn" onclick="changeQty(${id}, 1)">+</button>
        </div>
      </div>`;
  }
  itemsEl.innerHTML = html;
  document.getElementById('cartTotal').textContent = '₱' + totalAmt.toFixed(2);
}

function changeQty(id, delta) {
  if (!cart[id]) return;
  cart[id].qty += delta;
  if (cart[id].qty <= 0) {
    delete cart[id];
    document.querySelector('[data-card-id="' + id + '"]')?.classList.remove('in-cart');
  }
  updateCartUI();
}

// ── Cart Drawer Toggle ───────────────────────────────────
function openCart() {
  document.getElementById('cartDrawer').classList.add('open');
  document.getElementById('cartOverlay').classList.add('open');
  updateCartUI();
}

function closeCart() {
  document.getElementById('cartDrawer').classList.remove('open');
  document.getElementById('cartOverlay').classList.remove('open');
}

// ── Checkout ─────────────────────────────────────────────
function checkout() {
  if (Object.keys(cart).length === 0) return;
  const payment = document.getElementById('paymentMethod').value;

  const items = Object.entries(cart).map(([id, item]) => ({
    product_id: parseInt(id),
    qty: item.qty,
    unit_price: item.price
  }));

  showLoading();

  fetch('/torki_cafe/api/place_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ items, payment_method: payment })
  })
  .then(r => r.json())
  .then(data => {
    hideLoading();
    if (data.success) {
      window.location.href = '/torki_cafe/kiosk/confirm.php?order_id=' + data.order_id;
    } else {
      showToast('❌ ' + (data.message || 'Order failed. Try again.'));
    }
  })
  .catch(() => {
    hideLoading();
    showToast('❌ Network error. Please try again.');
  });
}

// ── Toast ─────────────────────────────────────────────────
function showToast(msg) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

// ── Loading ───────────────────────────────────────────────
function showLoading() {
  document.getElementById('loadingOverlay')?.classList.add('show');
}

function hideLoading() {
  document.getElementById('loadingOverlay')?.classList.remove('show');
}

// ── Live Clock ────────────────────────────────────────────
function updateClock() {
  const el = document.getElementById('kioskTime');
  if (!el) return;
  el.textContent = new Date().toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' });
}

setInterval(updateClock, 1000);
updateClock();

// ── Feedback Star Rating ──────────────────────────────────
let selectedRating = 0;

document.querySelectorAll('.star-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    selectedRating = parseInt(btn.dataset.value);
    document.querySelectorAll('.star-btn').forEach((s, i) => {
      s.classList.toggle('active', i < selectedRating);
    });
    document.getElementById('ratingInput').value = selectedRating;
  });
});

// ── Feedback Submit ───────────────────────────────────────
const fbForm = document.getElementById('feedbackForm');
if (fbForm) {
  fbForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!selectedRating) {
      showToast('⭐ Please select a rating first.');
      return;
    }
    showLoading();
    const fd = new FormData(fbForm);
    fetch('/torki_cafe/api/save_feedback.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        hideLoading();
        if (data.success) {
          window.location.href = '/torki_cafe/kiosk/index.php?thanks=1';
        } else {
          showToast('❌ ' + (data.message || 'Failed to save feedback.'));
        }
      })
      .catch(() => { hideLoading(); showToast('❌ Network error.'); });
  });
}

// ── Util ──────────────────────────────────────────────────
function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
