<?php
// categories.php - lists unique categories found in products.json
// all code made by Marwan Ahmed Mohamed Ahmed Aly
$dataFile = __DIR__ . '/products.json';
$raw = file_exists($dataFile) ? file_get_contents($dataFile) : '[]';
$products = json_decode($raw, true);
if (!is_array($products)) $products = [];

// normalize to simple numerically indexed array
$products = array_values($products);

// helper to read category from a product object (supports multiple key names)
function get_category($p) {
    $keys = ['category','Category','categories','Categories','cat','type'];
    foreach ($keys as $k) {
        if (isset($p[$k]) && trim($p[$k]) !== '') return trim($p[$k]);
    }
    return '';
}

// collect unique categories
$categories = [];
foreach ($products as $p) {
    $c = get_category($p);
    if ($c !== '' && !in_array($c, $categories)) $categories[] = $c;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Categories - Itamimi</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="../style.css">


  <style>
    .product-card {
      display:block;
      border:1px solid #ddd;
      padding:20px;
      border-radius:8px;
      background:#fff;
      box-shadow:0 4px 12px rgba(0,0,0,0.06);
      text-align:center;
      text-decoration:none;
      color:#000;
    }
    .product-card:hover { background:#f9f9f9; }
    /* Floating Cart */
    #cart-icon {
       position: fixed; top: 30px; left: 85px;
      background: #0f0913; color: #fff;
      border-radius: 50%; width: 50px; height: 50px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; z-index: 2000;
    }
    #cart-count {
      background: red;
      border-radius: 50%;
      padding: 2px 6px;
      margin-left: 6px;
      position: relative;
      top: -15px;
    }
    #cart-popup {
      display: none;
      position: fixed;
      top: 70px;
      left: 20px;
      width: 280px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 10px;
      padding: 12px;
      z-index: 2000;
      box-shadow: 0 6px 16px rgba(0,0,0,0.2);
    }
    #cart-popup ul { list-style:none;padding:0;margin:0;max-height:200px;overflow-y:auto; }
    #cart-popup li { padding:6px;border-bottom:1px solid #eee; }
    #checkout-btn {
      margin-top:10px;
      width:100%;
      padding:8px;
      background:#000;
      color:#fff;
      border:none;
      border-radius:6px;
      cursor:pointer;
    }
    header {
      background: linear-gradient(to right, #35b3fc, #101eda);
      color: white;
      padding: 10px;
    }
    .hero {
      background: linear-gradient(to right, #08293b, #08293b);
      color: white;
      padding: 20px;
      text-align: center;
    }
    footer{
      background: linear-gradient(to right, #08293b, #08293b);
      color: white;
      padding: 20px;
      text-align: center;
    }
  </style>
</head>
<body>
<header>
  <div class="logo"><a href="../index.html"><img src="../logo1.png" alt="Logo"></a></div>
  <nav>
    <ul>
      <li><a href="../index.html">Home</a></li>
      <li><a href="../contact.html">Contact</a></li>
    </ul>
  </nav>
</header>

<main>
  <h2>All Categories</h2>

  <?php if (empty($categories)): ?>
    <p>No categories found. (Make sure products.json has a "category" field.)</p>
    <pre style="white-space:pre-wrap;"><?php echo htmlspecialchars(json_encode(array_slice($products,0,5), JSON_PRETTY_PRINT)); ?></pre>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($categories as $cat): ?>
        <a class="product-card" href="category.php?category=<?php echo urlencode($cat); ?>">
          <div class="category-inner">
            <h3><?php echo htmlspecialchars($cat); ?></h3>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<!-- Floating Cart -->
<div id="cart-icon">🛒 <span id="cart-count">0</span></div>
<div id="cart-popup">
  <h3>Your Cart</h3>
  <ul id="cart-items"></ul>
  <button id="checkout-btn">Pay Now</button>
</div>

<footer>
  <p>&copy; 2025 Itamimi Marketplace</p>
</footer>

<script>
let cart = JSON.parse(localStorage.getItem("cart")) || [];

function updateCartUI() {
  document.getElementById("cart-count").textContent = cart.length;
  const itemsEl = document.getElementById("cart-items");
  itemsEl.innerHTML = "";
  cart.forEach((p)=> {
    itemsEl.innerHTML += `<li>${p.name} - $${p.price}</li>`;
  });
}

document.getElementById("cart-icon").addEventListener("click", ()=>{
  const popup = document.getElementById("cart-popup");
  popup.style.display = (popup.style.display==="block" ? "none" : "block");
});

document.getElementById("checkout-btn").addEventListener("click", ()=>{
  localStorage.setItem("cart", JSON.stringify(cart));
  window.location.href = "order.php";
});

updateCartUI();
</script>
</body>
</html>
