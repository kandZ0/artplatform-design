<?php
// dashboard/remove_banner.php

require_once '../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = new User($mysqli);
    $current_user = getCurrentUser();
    
    if (!empty($current_user['banner']) && !isDefaultFile($current_user['banner'])) {
        // Удаляем файл
        deleteOldFile($current_user['banner']);
        
        // Обновляем базу данных
        $result = $user->updateProfile($_SESSION['user_id'], ['banner' => null]);
        
        if ($result['success']) {
            echo json_encode(['success' => true, 'message' => 'Баннер удален']);
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Баннер не найден']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
}
exit();