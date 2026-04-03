<?php
// admin/get_user.php

require_once '../includes/bootstrap.php';
requireAdmin();

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'No ID provided']);
    exit;
}

$stmt = $mysqli->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user) {
    header('Content-Type: application/json');
    echo json_encode($user);
} else {
    echo json_encode(['error' => 'User not found']);
}