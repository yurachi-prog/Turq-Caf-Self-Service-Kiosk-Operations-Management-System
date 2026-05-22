<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$menu = get_menu_by_category($pdo);
$categories = array_keys($menu);

// Product emoji map by category
$catEmoji = [
  'Beverages' => '☕',
  'Food'      => '🍽️',
  'Pastries'  => '🥐',
  'Desserts'  => '🍮',
  'Add-ons'   => '✨',
];
$prodEmoji = [
  'Caramel Macchiato'   => '☕', 'Iced Americano'    => '🧊', 'Matcha Latte'   => '🍵',
  'Classic Cappuccino'  => '☕', 'Spanish Latte'     => '☕', 'Hot Chocolate'  => '🍫',
  'Taro Milk Tea'       => '🧋', 'Mango Smoothie'    => '🥭', 'Bacon Egg Croissant' => '🥚',
  'Club Sandwich'       => '🥪', 'Pasta Aglio e Olio'=> '🍝','Chicken Rice Bowl'  => '🍗',
  'Blueberry Muffin'   => '🫐', 'Butter Croissant'  => '🥐', 'Cinnamon Roll'  => '🌀',
  'Chocolate Lava Cake'=> '🍫', 'Strawberry Cheesecake'=>'🍓','Matcha Parfait' => '🍵',
  'Extra Espresso Shot'=> '☕', 'Pearl Topping'     => '⚪',
];

$showThanks = isset($_GET['thanks']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Turq Café — Self-Service Kiosk</title>
  <meta name="description" content="Order your favorite drinks and food at Turq Café's self-service kiosk. Browse our full menu and place your order now.">
  <link rel="stylesheet" href="/torki_cafe/assets/css/kiosk.css">
</head>
<body>

<div class="toast" id="toast"><?php if ($showThanks): ?>💚 Thank you for your feedback!<?php endif; ?></div>
<?php if ($showThanks): ?>
<script>
  // Auto-show and auto-dismiss the thank-you toast after 4 seconds
  document.addEventListener('DOMContentLoaded', function() {
    var t = document.getElementById('toast');
    if (t && t.textContent.trim()) {
      setTimeout(function() { t.classList.add('show'); }, 100);
      setTimeout(function() { 
        t.classList.remove('show'); 
        if (window.history.replaceState) {
          window.history.replaceState(null, null, window.location.pathname);
        }
      }, 4100);
    }
  });
</script>
<?php endif; ?>

<div class="loading-overlay" id="loadingOverlay">
  <div class="spinner"></div>
</div>

<!-- ── Cart Overlay & Drawer ──────────────────────────── -->
<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>
<div class="cart-drawer" id="cartDrawer">
  <div class="cart-header">
    <h2>🛒 Your Order</h2>
    <button class="close-cart" onclick="closeCart()">✕</button>
  </div>
  <div class="cart-items" id="cartItems">
    <div class="cart-empty">
      <div class="empty-icon">🛒</div>
      <p>Your cart is empty.<br>Browse the menu to add items.</p>
    </div>
  </div>
  <div class="cart-footer">
    <div class="cart-total-row">
      <span class="cart-total-label">Total Amount</span>
      <span class="cart-total-amount" id="cartTotal">₱0.00</span>
    </div>
    <select class="payment-select" id="paymentMethod">
      <option value="Cash">💵 Cash</option>
      <option value="GCash">📱 GCash</option>
      <option value="Card">💳 Card</option>
    </select>
    <button class="checkout-btn" id="checkoutBtn" onclick="checkout()" disabled>
      Place Order →
    </button>
  </div>
</div>

<!-- ── Header ────────────────────────────────────────── -->
<header class="kiosk-header">
  <div class="kiosk-logo">
    <div class="kiosk-logo-icon">☕</div>
    <div class="kiosk-logo-text">
      <span class="brand">Turq Café</span>
      <span class="tagline">Self-Service Kiosk</span>
    </div>
  </div>
  <div class="kiosk-header-right">
    <span class="kiosk-time" id="kioskTime"></span>
    <button class="cart-btn" onclick="openCart()" id="cartHeaderBtn">
      🛒 Cart <span class="cart-count">0</span>
    </button>
  </div>
</header>

<!-- ── Hero ──────────────────────────────────────────── -->
<section class="kiosk-hero">
  <h1>Welcome to <span>Turq Café</span></h1>
  <p>Browse our menu below and tap any item to add it to your order</p>
</section>

<!-- ── Category Tabs ─────────────────────────────────── -->
<div class="category-tabs">
  <button class="cat-tab active" data-cat="All">All</button>
  <?php foreach ($categories as $cat): ?>
    <button class="cat-tab" data-cat="<?= h($cat) ?>"><?= h($catEmoji[$cat] ?? '') ?> <?= h($cat) ?></button>
  <?php endforeach; ?>
</div>

<!-- ── Menu Grid ──────────────────────────────────────── -->
<main class="kiosk-main">
  <?php foreach ($menu as $category => $products): ?>
  <div class="menu-section" data-cat="<?= h($category) ?>">
    <h2 class="section-heading"><?= h($catEmoji[$category] ?? '') ?> <?= h($category) ?></h2>
    <div class="menu-grid">
      <?php foreach ($products as $p): 
        $emoji = $prodEmoji[$p['product_name']] ?? $catEmoji[$category] ?? '🍽️';
      ?>
      <div class="product-card <?= $p['is_available'] ? '' : 'unavailable' ?>"
           data-card-id="<?= $p['product_id'] ?>"
           onclick="<?= $p['is_available'] ? "addToCart({$p['product_id']},'" . addslashes($p['product_name']) . "',{$p['price']},'{$emoji}')" : '' ?>">
        <div class="product-img"><?= $emoji ?></div>
        <span class="product-badge <?= $p['is_available'] ? 'badge-available' : 'badge-unavailable' ?>">
          <?= $p['is_available'] ? 'Available' : 'Sold Out' ?>
        </span>
        <div class="product-info">
          <div class="product-name"><?= h($p['product_name']) ?></div>
          <div class="product-desc"><?= h($p['description']) ?></div>
          <div class="product-footer">
            <span class="product-price"><?= peso($p['price']) ?></span>
            <?php if ($p['is_available']): ?>
              <button class="add-btn" onclick="event.stopPropagation(); addToCart(<?= $p['product_id'] ?>,'<?= addslashes($p['product_name']) ?>',<?= $p['price'] ?>,'<?= $emoji ?>')">+</button>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</main>

<script src="/torki_cafe/assets/js/kiosk.js?v=<?= time() ?>"></script>
</body>
</html>
