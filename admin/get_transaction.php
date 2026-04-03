<?php
// admin/get_transaction.php

require_once '../includes/bootstrap.php';
requireAdmin();

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'No ID provided']);
    exit;
}

$stmt = $mysqli->prepare("
    SELECT t.*, 
           b.username as buyer_username,
           s.username as seller_username,
           a.title as artwork_title
    FROM transactions t
    LEFT JOIN users b ON t.buyer_id = b.id
    LEFT JOIN users s ON t.seller_id = s.id
    LEFT JOIN artworks a ON t.artwork_id = a.id
    WHERE t.id = ?
");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();

if ($transaction) {
    header('Content-Type: application/json');
    echo json_encode($transaction);
} else {
    echo json_encode(['error' => 'Transaction not found']);
}