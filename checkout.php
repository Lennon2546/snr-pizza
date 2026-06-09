<?php
header("Content-Type: application/json");
require_once 'db.php';

// Get the raw JSON payload sent from JavaScript
$inputData = file_get_contents("php://input");
$data = json_decode($inputData, true);

if (!empty($data) && isset($data['cartItems']) && isset($data['totalPrice'])) {
    
    $totalPrice = $data['totalPrice'];
    $cartItems = $data['cartItems'];

    // 1. Insert into the main orders table
    $stmt = $conn->prepare("INSERT INTO orders (total_amount) VALUES (?)");
    $stmt->bind_param("d", $totalPrice);
    
    if ($stmt->execute()) {
        $orderId = $conn->insert_id; // Get the ID of the newly created order
        $stmt->close();

        // 2. Insert each item from the cart array into order_items
        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, pizza_name, price, quantity) VALUES (?, ?, ?, ?)");
        
        foreach ($cartItems as $item) {
            $pizzaName = $item['name'];
            $price = $item['price'];
            $quantity = $item['quantity'];
            
            $itemStmt->bind_param("isdi", $orderId, $pizzaName, $price, $quantity);
            $itemStmt->execute();
        }
        $itemStmt->close();

        // Send a success message back to your JavaScript frontend
        echo json_encode(["status" => "success", "message" => "Order placed successfully! Order ID: " . $orderId]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to save the main order record."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid order data received."]);
}

$conn->close();
?>