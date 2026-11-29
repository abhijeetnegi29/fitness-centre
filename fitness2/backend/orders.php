<?php
session_start();
require 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET orders (admin)
if ($method === 'GET') {
    $result = $conn->query("SELECT o.*, u.name as user_name, u.email as user_email 
                            FROM orders o 
                            LEFT JOIN users u ON o.user_id = u.id 
                            ORDER BY o.created_at DESC");
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    echo json_encode(["status" => "success", "orders" => $orders]);
    exit;
}

// POST — save order
$data = json_decode(file_get_contents("php://input"), true);

$user_id  = intval($data['user_id'] ?? 0);
$items    = $data['items'] ?? [];   // array of {name, price, qty}
$total    = floatval($data['total'] ?? 0);

if (!$user_id || empty($items) || $total <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid order data"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO orders (user_id, items, total) VALUES (?, ?, ?)");
$items_json = json_encode($items);
$stmt->bind_param("isd", $user_id, $items_json, $total);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Order placed", "order_id" => $stmt->insert_id]);
} else {
    echo json_encode(["status" => "error", "message" => "Order failed"]);
}
