<?php
session_start();

// ✅ Step 1 — Protect the admin panel (redirect to login if not logged in)
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// ✅ Step 2 — Optional auto logout after 30 minutes of inactivity
$timeout = 30 * 60; // 30 minutes
if (isset($_SESSION['last_login']) && (time() - $_SESSION['last_login']) > $timeout) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}
$_SESSION['last_login'] = time();


// Path to JSON database
$dataFile = __DIR__ . '/products.json';

// Load products
$products = [];
if (file_exists($dataFile)) {
    $products = json_decode(file_get_contents($dataFile), true);
    if (!is_array($products)) {
        $products = [];
    }
}


// Fixed category list
$categories = [
    "Headphones",
    "Smartwatches",
    "Microphones",
    "standes",
    "wholesales",
    "Accessories",
    "Powerbank"
];

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $newProduct = [
        "id"       => uniqid(),
        "name"     => $_POST['name'],
        "price"    => $_POST['price'],
        "discount" => $_POST['discount'],
        "image"    => $_POST['image'],
        "category" => $_POST['category'],
        "stock"    => $_POST['stock'],
        "details"  => $_POST['details'],
        "featured" => isset($_POST['featured']) ? 1 : 0
    ];
    $products[] = $newProduct;
    file_put_contents($dataFile, json_encode($products, JSON_PRETTY_PRINT));
    header("Location: admin.php");
    exit;
}

// Handle Delete Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = $_POST['id'];
    $products = array_filter($products, fn($p) => $p['id'] !== $id);
    file_put_contents($dataFile, json_encode(array_values($products), JSON_PRETTY_PRINT));
    header("Location: admin.php");
    exit;
}

// Handle Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = $_POST['id'];
    foreach ($products as &$product) {
        if ($product['id'] === $id) {
            $product['name']     = $_POST['name'];
            $product['price']    = $_POST['price'];
            $product['discount'] = $_POST['discount'];
            $product['image']    = $_POST['image'];
            $product['category'] = $_POST['category'];
            $product['stock']    = $_POST['stock'];
            $product['details']  = $_POST['details'];
            $product['featured'] = isset($_POST['featured']) ? 1 : 0;
        }
    }
    file_put_contents($dataFile, json_encode($products, JSON_PRETTY_PRINT));
    header("Location: admin.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Tamimi Marketplace</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background:#f5f5f5;
        }
        h1 {
            color: #4b0082;
        }
        .product {
            background: #fff;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow:0 2px 5px rgba(0,0,0,0.1);
        }
        form {
            margin-top: 10px;
        }
        input, select {
            margin: 5px;
            padding: 8px;
        }
        button {
            padding: 8px 12px;
            background: #4b0082;
            color:#fff;
            border:none;
            border-radius:5px;
            cursor:pointer;
        }
        button:hover {
            background:#36005e;
        }
        .add-form {
            background:#fff;
            padding:20px;
            border-radius:8px;
            margin-bottom:20px;
        }
    </style>
</head>
<body>
    <h1>Admin Panel - Tamimi Marketplace</h1>

    <a href="logout.php" style="background:#e74c3c;color:#fff;padding:8px 12px;border-radius:5px;text-decoration:none;">Logout</a>

    <div class="add-form">
        <h2>Add Product</h2>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Product Name" required>
            <input type="number" name="price" placeholder="Price" required>
            <input type="number" name="discount" placeholder="Discount %" value="0">
            <input type="text" name="image" placeholder="Image URL">
            
            <!-- Category dropdown -->
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="details" placeholder="Details" required>
            <select name="stock">
                <option value="in">In Stock</option>
                <option value="out">Out of Stock</option>
            </select>
            <label>
                <input type="checkbox" name="featured" value="1"> Show on Homepage (Featured)
            </label>
            <button type="submit">Add Product</button>
        </form>
    </div>

    <h2>Manage Products</h2>
    <?php foreach ($products as $product): ?>
        <div class="product">
            <form method="post">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>">
                <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>">
                <input type="number" name="price" value="<?= htmlspecialchars($product['price']) ?>">
                <input type="number" name="discount" value="<?= htmlspecialchars($product['discount']) ?>">
                <input type="text" name="image" value="<?= htmlspecialchars($product['image']) ?>">

                <!-- Category dropdown -->
                <select name="category" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat ?>" <?= ($product['category']===$cat)?"selected":"" ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>

                <input type="text" name="details" value="<?= htmlspecialchars($product['details']) ?>">
                <select name="stock">
                    <option value="in" <?= $product['stock']==="in"?"selected":"" ?>>In Stock</option>
                    <option value="out" <?= $product['stock']==="out"?"selected":"" ?>>Out of Stock</option>
                </select>
                <label>
                    <input type="checkbox" name="featured" value="1" <?= !empty($product['featured']) && $product['featured']==1 ? "checked" : "" ?>>
                    Show on Homepage (Featured)
                </label>
                <button type="submit">Save Changes</button>
            </form>
            <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>">
                <button type="submit" style="background:red;">Delete</button>
            </form>
        </div>
    <?php endforeach; ?>
</body>
</html>
