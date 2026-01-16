<?php
// all code made by Marwan Ahmed Mohamed Ahmed Aly
// order.php - Handles checkout from cart or single product

function load_products(){
    $file = __DIR__ . '/products.json';
    $raw = file_exists($file) ? file_get_contents($file) : '[]';
    $p = json_decode($raw, true);
    if(!is_array($p)) $p = [];
    return array_values($p);
}

// find product by id OR index
function find_product($products, $param){
    if($param === null || $param === '') return null;
    if(is_numeric($param) && isset($products[(int)$param])) return $products[(int)$param];
    foreach($products as $prod){
        if(isset($prod['id']) && (string)$prod['id'] === (string)$param) return $prod;
    }
    return null;
}

// shipping rates
$areas = [
  "Cairo (Nasr City)" => 40,
  "Cairo (Giza)" => 45,
  "Alexandria" => 60,
  "Giza" => 50,
  "Helwan" => 55,
  "Shubra" => 35,
  "6th of October" => 55,
  "Other (Egypt)" => 80
];

// Load product if direct checkout (fallback, usually from cart)
$products = load_products();
$productParam = $_GET['product_id'] ?? $_GET['id'] ?? '';
$product = find_product($products, $productParam);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $phone2 = trim($_POST['phone2'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $area = trim($_POST['area'] ?? '');
    $shipping_cost = floatval($_POST['shipping_cost'] ?? 0);

    // cart items from hidden JSON
    $cart_json = $_POST['cart_items'] ?? '[]';
    $cart_items = json_decode($cart_json, true);
    if (!is_array($cart_items)) $cart_items = [];

    // validation
    if ($customer_name === '') $errors[] = "Please enter your name.";
    if ($phone === '') $errors[] = "Please enter a phone number.";
    if ($address === '') $errors[] = "Please enter an address.";
    if ($area === '' || !array_key_exists($area, $areas)) $errors[] = "Please select a valid area.";
    if (empty($cart_items)) $errors[] = "Your cart is empty.";

    if (empty($errors)) {
        $total_price = 0;
        foreach($cart_items as $item){
            $total_price += floatval($item['price']);
        }
        $total_price += $shipping_cost;

        $order = [
            'order_id' => uniqid('ord_'),
            'created_at' => date('c'),
            'status' => 'pending_admin',
            'customer_name' => htmlspecialchars($customer_name, ENT_QUOTES),
            'phone' => htmlspecialchars($phone, ENT_QUOTES),
            'phone2' => htmlspecialchars($phone2, ENT_QUOTES),
            'address' => htmlspecialchars($address, ENT_QUOTES),
            'area' => $area,
            'shipping_cost' => $shipping_cost,
            'items' => $cart_items,
            'total' => $total_price
        ];

        // save order
        $ordersFile = __DIR__ . '/orders.json';
        $orders = [];
        if (file_exists($ordersFile)) {
            $orders = json_decode(file_get_contents($ordersFile), true);
            if (!is_array($orders)) $orders = [];
        }
        $orders[] = $order;
        file_put_contents($ordersFile, json_encode($orders, JSON_PRETTY_PRINT));

        $success = true;
    }
  
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Order - Itamimi</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .order-form { max-width:700px; margin:20px auto; background:#fff; padding:18px; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,.08); }
    .order-form label{display:block;margin:8px 0 4px}
    .order-form input, .order-form textarea, .order-form select{width:100%;padding:8px;border:1px solid #ddd;border-radius:6px}
    .order-summary{background:#fafafa;padding:12px;border-radius:8px;margin-top:12px}
    .btn {display:inline-block;padding:10px 14px;background:#4b0082;color:#fff;border-radius:8px;text-decoration:none;border:none;cursor:pointer}
  </style>
</head>
<body>
  <main>
    <div class="order-form">
      <?php if ($success): ?>
        <h2>Order received ✅</h2>
        <p>Thank you — your order has been saved and is waiting for admin approval.</p>
        <p>ALL you have to do send the shipping money to this number 01008179188.</p>
        <p>Order ID: <strong><?php echo htmlspecialchars($order['order_id']); ?></strong></p>
        <p><a href="../index.html" class="btn">Back to shop</a></p>
      <?php else: ?>
        <h2>Checkout</h2>

        <?php if (!empty($errors)): ?>
          <div style="background:#ffecec;padding:10px;border-radius:6px;margin-bottom:10px">
            <?php foreach($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
          </div>
        <?php endif; ?>

        <form method="post" id="orderForm">
          <input type="hidden" name="cart_items" id="cart_items">
          <input type="hidden" name="shipping_cost" id="shipping_cost" value="<?php echo reset($areas); ?>">

          <label>Your name</label>
          <input type="text" name="customer_name" required>

          <label>Phone number</label>
          <input type="text" name="phone" required>

          <label>Secondary phone (optional)</label>
          <input type="text" name="phone2">

          <label>Address</label>
          <textarea name="address" rows="3" required></textarea>

          <label>Area</label>
          <div style="display:flex;gap:10px;align-items:center">
            <select name="area" id="areaSelect" required>
              <?php foreach($areas as $name => $cost): ?>
                <option value="<?php echo htmlspecialchars($name); ?>" data-cost="<?php echo htmlspecialchars($cost); ?>">
                  <?php echo htmlspecialchars($name); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div id="shippingDisplay" style="min-width:150px;padding:8px;background:#f0f0ff;border-radius:6px">
              Shipping: <span id="shipCost"><?php echo htmlspecialchars(reset($areas)); ?></span> EGP
            </div>
          </div>

          <div class="order-summary">
            <h3>Items in Cart</h3>
            <ul id="cart-list"></ul>
            <strong>Shipping:</strong> <span id="summaryShip"><?php echo htmlspecialchars(reset($areas)); ?></span> EGP<br>
            <strong>Total:</strong> <span id="summaryTotal">0</span> EGP
          </div>

          <div style="margin-top:12px">
            <button type="submit" class="btn">Submit order</button>
            <a href="../index.html" class="btn" style="background:#777;margin-left:8px">Cancel</a>
          </div>
        </form>

        <script>
        let cart = JSON.parse(localStorage.getItem("cart")) || [];
        const listEl = document.getElementById("cart-list");
        const hiddenInput = document.getElementById("cart_items");
        const summaryTotal = document.getElementById("summaryTotal");
        const summaryShip = document.getElementById("summaryShip");
        const shipCostEl = document.getElementById("shipCost");
        const shippingCostInput = document.getElementById("shipping_cost");
        const areaSelect = document.getElementById("areaSelect");

        function renderCart(){
          listEl.innerHTML = "";
          let total = 0;
          cart.forEach(item=>{
            listEl.innerHTML += `<li>${item.name} - ${item.price} EGP</li>`;
            total += parseFloat(item.price);
          });
          const ship = parseFloat(areaSelect.selectedOptions[0].dataset.cost || 0);
          total += ship;
          summaryShip.textContent = ship.toFixed(2);
          shipCostEl.textContent = ship.toFixed(2);
          shippingCostInput.value = ship.toFixed(2);
          summaryTotal.textContent = total.toFixed(2);
          hiddenInput.value = JSON.stringify(cart);
        }

        areaSelect.addEventListener("change", renderCart);
        renderCart();
        </script>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
