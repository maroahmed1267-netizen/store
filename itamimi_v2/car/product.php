<?php
// product.php - robust lookup by id or index
// all code made by Marwan Ahmed Mohamed Ahmed Aly

$raw = file_exists('products.json') ? file_get_contents('products.json') : '[]';
$products = json_decode($raw, true);
if (!is_array($products)) $products = [];
$products = array_values($products);

$param = $_GET['id'] ?? $_GET['index'] ?? '';
$product = null;

// If numeric and exists as index, use it
if ($param !== '') {
    if (is_numeric($param) && isset($products[(int)$param])) {
        $product = $products[(int)$param];
    } else {
        foreach ($products as $p) {
            if (isset($p['id']) && (string)$p['id'] === (string)$param) {
                $product = $p;
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?php echo $product ? htmlspecialchars($product['name']) : 'Product Not Found'; ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="style.css">
  <style>
    .product-details {
      display: flex;
      align-items: flex-start;
      gap: 20px;
      padding: 20px;
      background: #fff;
      border-radius: 8px;
      max-width: 900px;
      margin: 20px auto;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    .product-details img {
      max-width: 250px;
      border-radius: 6px;
    }
    .product-info { flex: 1; }
    .btn-order {
      display: inline-block;
      margin-top: 12px;
      padding: 10px 16px;
      background: #4b0082;
      color: #fff;
      border-radius: 6px;
      text-decoration: none;
      font-size: 16px;
      cursor: pointer;
      border: none;
    }
    .btn-order:hover { background: #36005e; }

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
    #cart-popup ul { list-style:none; padding:0; margin:0; max-height:200px; overflow-y:auto; }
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
    .btn-order{
background-color: #0f0913;


    }
  </style>
</head>
<body>
<header>
  <div class="logo"><a href="index.html"><img src="logo1.png" alt="Logo"></a></div>
  <nav>
    <ul>
      <li><a href="index.html">Home</a></li>
      <li><a href="categories.php">Categories</a></li>
      <li><a href="contact.html">Contact</a></li>
    </ul>
  </nav>
</header>

<main>
  <?php if ($product): ?>
    <div class="product-details">
      <div>
        <img src="<?php echo htmlspecialchars($product['image'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        <!-- Order Now button -->
        <a class="btn-order" href="order.php?product_id=<?php echo urlencode($product['id'] ?? ''); ?>">Order Now</a>
        <!-- Add to Cart button -->
        <button class="btn-order" onclick="addToCart('<?php echo $product['id'] ?? ''; ?>','<?php echo htmlspecialchars($product['name']); ?>','<?php echo htmlspecialchars($product['price']); ?>')">Add to Cart</button>
      </div>
      <div class="product-info">
        <h2><?php echo htmlspecialchars($product['name']); ?></h2>
        <p><strong>Price:</strong> $<?php echo htmlspecialchars($product['price']); ?></p>
        <p><strong>Details:</strong> <?php echo htmlspecialchars($product['details'] ?? 'No details'); ?></p>
        <p><strong>Status:</strong> <?php echo (!empty($product['stock']) && $product['stock'] !== 'out') ? 'In Stock' : 'Out of Stock'; ?></p>
      </div>
    </div>
  <?php else: ?>
    <h2>Product not found.</h2>
    <p>Make sure the link uses either <code>?id=PRODUCT_ID</code> (product['id']) or <code>?id=INDEX_NUMBER</code>.</p>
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
