<?php
header('Content-Type: application/json');
include 'db.php';

// Get JSON raw input stream
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid or empty order data received.']);
    exit();
}

$items = $data['items'];
$total_amount = 0;

// Calculate total securely from backend dataset pricing records
foreach ($items as $item) {
    $product_id = intval($item['id']);
    $qty = intval($item['quantity']);
    
    $res = mysqli_query($conn, "SELECT price FROM products WHERE id = $product_id");
    if ($row = mysqli_fetch_assoc($res)) {
        $total_amount += floatval($row['price']) * $qty;
    }
}

// 1. Insert into main tracking orders log table
$insert_order = "INSERT INTO orders (total_amount, created_at) VALUES ($total_amount, NOW())";
if (mysqli_query($conn, $insert_order)) {
    $order_id = mysqli_insert_id($conn);
    
    // 2. Insert breakages safely inside your structured sub logs matrix
    foreach ($items as $item) {
        $product_id = intval($item['id']);
        $qty = intval($item['quantity']);
        $price = floatval($item['price']);
        
        mysqli_query($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ($order_id, $product_id, $qty, $price)");
    }
    
    echo json_encode(['success' => true, 'order_id' => $order_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save transaction record structure details.']);
}
?>