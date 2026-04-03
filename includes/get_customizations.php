<?php
// includes/get_customizations.php

require_once 'bootstrap.php';

if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $mysqli->prepare("SELECT customizations FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $customizations = !empty($row['customizations']) ? json_decode($row['customizations'], true) : [
            'active' => [
                'background' => 'default',
                'avatar' => 'default', 
                'effect' => 'none'
            ]
        ];
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'customizations' => $customizations
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка: ' . $e->getMessage()]);
}