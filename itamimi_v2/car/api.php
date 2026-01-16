<?php
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$productsFile = 'products.json';
$categoriesFile = 'categories.json';

// Load products and categories
$products = file_exists($productsFile) ? json_decode(file_get_contents($productsFile), true) : [];
$categories = file_exists($categoriesFile) ? json_decode(file_get_contents($categoriesFile), true) : [];

if ($action === 'getProducts') {
    // Only return featured products for homepage
    $featured = array_filter($products, fn($p) => !empty($p['featured']) && $p['featured'] == 1);
    echo json_encode(array_values($featured));
    exit;
}

if ($action === 'getCategories') {
    echo json_encode($categories);
    exit;
}

// You can add "update product" logic here later if needed
?>
