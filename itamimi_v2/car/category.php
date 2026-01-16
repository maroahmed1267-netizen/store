<?php
// category.php - shows products filtered by ?category=Name
// all code made by Marwan Ahmed Mohamed Ahmed Aly

$category = trim($_GET['category'] ?? $_GET['name'] ?? '');

$dataFile = __DIR__ . '/products.json';
$raw = file_exists($dataFile) ? file_get_contents($dataFile) : '[]';
$products = json_decode($raw, true);
if (!is_array($products)) $products = [];
$products = array_values($products);

function get_category($p) {
    $keys = ['category','Category','categories','Categories','cat','type'];
    foreach ($keys as $k) {
        if (isset($p[$k]) && trim($p[$k]) !== '') return trim($p[$k]);
    }
    return '';
}

// filter - case-insensitive exact match first; fallback to substring match
$filtered = [];
if ($category !== '') {
    foreach ($products as $index => $p) {
        $c = get_category($p);
        if ($c === '') continue;
        if (strcasecmp($c, $category) === 0) {
            $filtered[$index] = $p;
            continue;
        }
        if (stripos($c, $category) !== false || stripos($category, $c) !== false) {
            $filtered[$index] = $p;
        }
    }
} else {
    foreach ($products as $i => $p) $filtered[$i] = $p;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?php echo $category ? htmlspecialchars($category) : 'Products'; ?> - Itamimi</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="../style.css">
  <style>
    .product-card {
      border:1px solid #ddd;
      padding:12px;
      border-radius:8px;
      background:#fff;
      box-shadow:0 4px 12px rgba(0,0,0,0.06);
      text-align:center;
    }
    .btn-order {
      display:inline-block;
      margin-top:8px;
      padding:8px 12px;
      background:#2a8f2a;
      color:#fff;
      border-radius:6px;
      text-decoration:none;
      font-size:14px;
      border:0;
      cursor:pointer;
    }
    .btn-order:hover { opacity:0.9; }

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
    #cart-popup li {
      padding:6px;
      border-bottom:1px solid #eee;
      display:flex;
      justify-content:space-between;
      align-items:center;
    }
    #cart-popup li button {
      background:transparent;
      border:none;
      color:red;
      cursor:pointer;
      font-size:16px;
    }
    #checkout-btn {
      margin-top:10px;
      width:100%;
      padding:8px;
      background:#4b0082;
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
  <h2><?php echo $category ? 'Category: '.htmlspecialchars($category) : 'All Products'; ?></h2>

  <?php if (empty($filtered)): ?>
    <p>No products found in this category.</p>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($filtered as $index => $prod): ?>
        <?php
          $linkId = isset($prod['id']) && $prod['id'] !== '' ? $prod['id'] : $index;
          $pname = htmlspecialchars($prod['name'] ?? 'Unnamed');
          $pprice = htmlspecialchars($prod['price'] ?? '0');
        ?>
        <div class="product-card">
          <a href="product.php?id=<?php echo urlencode($linkId); ?>">
            <img src="<?php echo htmlspecialchars($prod['image'] ?? 'placeholder.jpg'); ?>" alt="<?php echo $pname; ?>">
            <h3><?php echo $pname; ?></h3>
          </a>
          <p>Price: EGP <?php echo $pprice ; ?></p>
          <p><?php echo (!empty($prod['stock']) && $prod['stock'] !== 'out') ? 'In Stock' : 'Out of Stock'; ?></p>
          
          <!-- Add to Cart button -->
          <button class="btn-order" onclick="addToCart('<?php echo $linkId; ?>','<?php echo $pname; ?>','<?php echo $pprice; ?>')">
            Add to Cart
          </button>
        </div>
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
  cart.forEach((p, i)=> {
    itemsEl.innerHTML += `
      <li>
        ${p.name} - $${p.price}
        <button onclick="removeFromCart(${i})">❌</button>
      </li>`;
  });
}

function removeFromCart(index){
  cart.splice(index,1);
  localStorage.setItem("cart", JSON.stringify(cart));
  updateCartUI();
}

document.getElementById("cart-icon").addEventListener("click", ()=>{
  const popup = document.getElementById("cart-popup");
  popup.style.display = (popup.style.display==="block" ? "none" : "block");
});

function addToCart(id,name,price){
  cart.push({id,name,price});
  localStorage.setItem("cart", JSON.stringify(cart));
  updateCartUI();
  alert(name + " added to cart!");
}

document.getElementById("checkout-btn").addEventListener("click", ()=>{
  localStorage.setItem("cart", JSON.stringify(cart));
  window.location.href = "order.php";
});

updateCartUI();
</script>
</body>
</html>
