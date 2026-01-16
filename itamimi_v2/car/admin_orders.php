<?php
// admin_orders.php
// all code made by Marwan Ahmed Mohamed Ahmed Aly

$ordersFile = __DIR__ . '/orders.json';
$orders = file_exists($ordersFile) ? json_decode(file_get_contents($ordersFile), true) : [];
if (!is_array($orders)) $orders = [];

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])) {
    $action = $_POST['action'];
    $oid = $_POST['order_id'];

    foreach ($orders as $key => &$o) {
        if (isset($o['order_id']) && $o['order_id'] === $oid) {
            if ($action === 'approve') {
                // Save current order for bot
                $orderFile = __DIR__ . '/current_order.json';
                file_put_contents($orderFile, json_encode($o, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                

                $result = json_decode($output, true);
                if ($result && isset($result['success']) && $result['success']) {
                    $o['status'] = 'approved';
                    $o['shipping_reference'] = $result['reference'] ?? 'NO_REF';
                } else {
                    $o['status'] = 'shipping_failed';
                    $o['shipping_error'] = $result['error'] ?? ('Bot failed: '.$output);
                }
            } elseif ($action === 'decline') {
                $o['status'] = 'declined';
            } elseif ($action === 'delete') {
                unset($orders[$key]); // remove the order
            }
            $o['admin_action_at'] = date('c');
            break;
        }
    }
    unset($o);

    // Reindex to avoid broken JSON arrays
    $orders = array_values($orders);

    file_put_contents($ordersFile, json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header("Location: admin_orders.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin - Orders</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {font-family:sans-serif;background:#f2f2f2;padding:20px}
    h1 {color:#333}
    .order-card {
      background:#fff;
      padding:12px;
      border-radius:8px;
      margin-bottom:12px;
      box-shadow:0 2px 6px rgba(0,0,0,0.1);
    }
    .btn {
      padding:8px 10px;
      border-radius:6px;
      background:#4b0082;
      color:#fff;
      text-decoration:none;
      border:none;
      cursor:pointer;
      margin-top:6px;
    }
    .btn-danger {background:#cc0000}
    .btn-delete {background:#555}
    ul.products {margin:8px 0; padding-left:20px;}
    ul.products li {margin-bottom:4px;}
  </style>
</head>
<body>
  <h1>Orders (Admin)</h1>
  <?php if (empty($orders)): ?>
    <p>No orders yet.</p>
  <?php else: ?>
    <?php foreach ($orders as $order): ?>
      <div class="order-card">
        <strong>Order ID:</strong> <?php echo htmlspecialchars($order['order_id']); ?> <br>
        <strong>Created:</strong> <?php echo htmlspecialchars($order['created_at']); ?> <br>
        <strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?><br>
        <strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?> — <?php echo htmlspecialchars($order['phone']); ?><br>
        <strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?> — <?php echo htmlspecialchars($order['area']); ?><br>
        <strong>Shipping:</strong> <?php echo htmlspecialchars($order['shipping_cost']); ?> EGP<br>

        <!-- Products list -->
        <strong>Products:</strong>
        <ul class="products">
          <?php
          $totalProducts = 0;
          if (!empty($order['items']) && is_array($order['items'])) {
              foreach ($order['items'] as $p) {
                  echo "<li>".htmlspecialchars($p['name'])." — ".htmlspecialchars($p['price'])." EGP</li>";
                  $totalProducts += floatval($p['price']);
              }
          } elseif (!empty($order['product'])) {
              // fallback for old orders with single product
              echo "<li>".htmlspecialchars($order['product']['name'])." — ".htmlspecialchars($order['product']['price'])." EGP</li>";
              $totalProducts += floatval($order['product']['price']);
          }
          ?>
        </ul>

        <strong>Total:</strong> <?php echo $totalProducts + floatval($order['shipping_cost']); ?> EGP<br>

        <?php if (!empty($order['shipping_reference'])): ?>
          <strong>Shipping ref:</strong> <?php echo htmlspecialchars($order['shipping_reference']); ?><br>
        <?php endif; ?>

        <?php if ($order['status'] === 'pending_admin'): ?>
          <form method="post" style="display:inline">
            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
            <input type="hidden" name="action" value="approve">
            <button class="btn">Approve & Send to Shipping</button>
          </form>
          <form method="post" style="display:inline">
            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
            <input type="hidden" name="action" value="decline">
            <button class="btn btn-danger">Decline</button>
          </form>
        <?php else: ?>
          <em>Already handled by admin.</em>
        <?php endif; ?>

        <!-- Delete order button -->
        <form method="post" style="display:inline; margin-left:10px;">
          <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-delete">❌ Delete</button>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
