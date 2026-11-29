<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Access denied"]);
    exit;
}

$section = $_GET['section'] ?? 'dashboard';

switch ($section) {

    case 'dashboard':
        $users   = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'")->fetch_assoc()['c'];
        $orders  = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
        $revenue = $conn->query("SELECT SUM(total) as t FROM orders")->fetch_assoc()['t'] ?? 0;
        $todayOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['c'];
        echo json_encode([
            "status" => "success",
            "users" => $users,
            "orders" => $orders,
            "revenue" => $revenue,
            "todayOrders" => $todayOrders
        ]);
        break;

    case 'users':
        $result = $conn->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        echo json_encode(["status" => "success", "users" => $users]);
        break;

    case 'toggle_user':
        $id = intval($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? 'user';
        if (!$id) { echo json_encode(["status" => "error", "message" => "Invalid ID"]); break; }
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("si", $role, $id);
        $stmt->execute();
        echo json_encode(["status" => "success", "message" => "User updated"]);
        break;

    case 'delete_user':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(["status" => "error", "message" => "Invalid ID"]); break; }
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "success", "message" => "User deleted"]);
        break;

    case 'orders':
        $result = $conn->query("SELECT o.id, o.items, o.total, o.status, o.created_at, u.name, u.email
                                FROM orders o LEFT JOIN users u ON o.user_id = u.id
                                ORDER BY o.created_at DESC");
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $row['items'] = json_decode($row['items'], true);
            $orders[] = $row;
        }
        echo json_encode(["status" => "success", "orders" => $orders]);
        break;

    case 'update_order':
        $id = intval($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        if (!$id) { echo json_encode(["status" => "error", "message" => "Invalid ID"]); break; }
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        echo json_encode(["status" => "success", "message" => "Order updated"]);
        break;

    case 'delete_order':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(["status" => "error", "message" => "Invalid ID"]); break; }
        $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode(["status" => "success", "message" => "Order deleted"]);
        break;

    case 'feedback':
        $result = $conn->query("SELECT trainer, rating, feedback, created_at FROM feedbacks ORDER BY created_at DESC");
        $feedbacks = [];
        while ($row = $result->fetch_assoc()) $feedbacks[] = $row;
        echo json_encode(["status" => "success", "feedbacks" => $feedbacks]);
        break;

    case 'messages':
        $result = $conn->query("SELECT name, email, message, created_at FROM contacts ORDER BY created_at DESC");
        $messages = [];
        while ($row = $result->fetch_assoc()) $messages[] = $row;
        echo json_encode(["status" => "success", "messages" => $messages]);
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Unknown section"]);
}

