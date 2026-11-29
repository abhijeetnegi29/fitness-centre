<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$trainer  = trim($data['trainer'] ?? '');
$rating   = intval($data['rating'] ?? 0);
$feedback = trim($data['feedback'] ?? '');

if (!$trainer || $rating < 1 || $rating > 5) {
    echo json_encode(["status" => "error", "message" => "Invalid feedback data"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO feedbacks (trainer, rating, feedback) VALUES (?, ?, ?)");
$stmt->bind_param("sis", $trainer, $rating, $feedback);

if ($stmt->execute()) {
    // Return updated average for this trainer
    $avg_stmt = $conn->prepare("SELECT AVG(rating) as avg, COUNT(*) as total FROM feedbacks WHERE trainer = ?");
    $avg_stmt->bind_param("s", $trainer);
    $avg_stmt->execute();
    $avg_result = $avg_stmt->get_result()->fetch_assoc();

    echo json_encode([
        "status"  => "success",
        "avg"     => round($avg_result['avg'], 1),
        "total"   => $avg_result['total']
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to save feedback"]);
}
