<?php
// chatbot.php - simple rule-based bot

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = strtolower(trim($_POST['msg'] ?? ''));

    $response = "I'm not sure about that. Please ask about orders or shipping.";

    if (strpos($msg, "order") !== false || strpos($msg, "buy") !== false) {
        $response = "To order from us, it's simple! Choose your product, press 'Order Now', then fill your info. You will pay shipping + product total. 📦";
    }
    elseif (strpos($msg, "shipping") !== false || strpos($msg, "delivery") !== false) {
        $response = "We deliver through Sariah. Shipping costs depend on your area. 🚚";
    }
    elseif (strpos($msg, "payment") !== false || strpos($msg, "pay") !== false) {
        $response = "Payment is Cash on Delivery. 💵";
    }
    elseif (strpos($msg, "hello") !== false || strpos($msg, "hi") !== false) {
        $response = "Hello 👋! How can I help you with your order today?";
    }

    echo $response;
    exit;
}
