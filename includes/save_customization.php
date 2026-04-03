<?php
// includes/save_customization.php

require_once 'bootstrap.php';

if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Неверный метод']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['customizations'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Нет данных']);
    exit;
}

$user_id = $_SESSION['user_id'];
$customizations = $data['customizations'];

// Проверяем права доступа
$user = new User($mysqli);
$current_user = $user->getUserById($user_id);

// Проверяем, что пользователь имеет доступ к выбранным кастомизациям
$allowed_customizations = validateCustomizations($customizations, $current_user['subscription_tier']);

// Добавляем дату обновления
$full_customizations = [
    'active' => $allowed_customizations,
    'updated_at' => date('Y-m-d H:i:s')
];

// Сохраняем в базу данных
try {
    $customizations_json = json_encode($full_customizations);
    
    // Сохраняем в базу
    $stmt = $mysqli->prepare("UPDATE users SET customizations = ? WHERE id = ?");
    $stmt->bind_param("si", $customizations_json, $user_id);
    
    if ($stmt->execute()) {
        // Обновляем сессию
        $_SESSION['user']['customizations'] = $full_customizations;
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'message' => 'Кастомизация сохранена',
            'customizations' => $full_customizations
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка: ' . $e->getMessage()]);
}

function validateCustomizations($customizations, $subscription_tier) {
    $allowed = [];
    
    // Структура разрешений: 'item_id' => 'required_tier'
    // Уровень 'free' доступен всем, 'premium' - премиум и про, 'pro' - только про.
    
    $rules = [
        'background' => [
            'default' => 'free',
            'cosmic' => 'premium',
            'nebula' => 'pro',
            'galaxy' => 'pro'
        ],
        'frame' => [
            'default' => 'free',
            'gold' => 'premium',
            'neon' => 'premium',
            'fire' => 'pro'
        ],
        'effect' => [
            'none' => 'free',
            'particles' => 'pro',
            'glow' => 'pro'
        ]
    ];

    foreach ($customizations as $type => $value) {
        if (!isset($rules[$type][$value])) {
            $allowed[$type] = 'default'; // Если прислали ерунду
            continue;
        }

        $required_level = $rules[$type][$value];
        
        // Проверка прав
        $has_access = false;
        if ($required_level == 'free') $has_access = true;
        elseif ($required_level == 'premium' && in_array($subscription_tier, ['premium', 'pro'])) $has_access = true;
        elseif ($required_level == 'pro' && $subscription_tier == 'pro') $has_access = true;

        if ($has_access) {
            $allowed[$type] = $value;
        } else {
            // Если пытался хакнуть и сохранить PRO фичу на Free аккаунте
            $allowed[$type] = ($type == 'effect') ? 'none' : 'default'; 
        }
    }
    
    return $allowed;
}

// В файле includes/save_customization.php, обновите функцию validateCustomizations:
function validateCustomizations($customizations, $subscription_tier) {
    $allowed = [];
    
    $rules = [
        'background' => [
            'default' => 'free',
            'cosmic' => 'premium',
            'nebula' => 'pro',
            'galaxy' => 'pro'
        ],
        'frame' => [
            'default' => 'free',
            'gold' => 'premium',
            'neon' => 'premium',
            'fire' => 'pro'
        ],
        'effect' => [
            'none' => 'free',
            'particles' => 'pro',
            'snow' => 'pro',
            'sparks' => 'pro',
            'glow' => 'premium'
        ],
        'banner_style' => [
            'default' => 'free',
            'gradient' => 'premium',
            'pattern' => 'pro',
            'animated' => 'pro'
        ]
    ];

    foreach ($customizations as $type => $value) {
        if (!isset($rules[$type][$value])) {
            $allowed[$type] = 'default'; // Если прислали ерунду
            continue;
        }

        $required_level = $rules[$type][$value];
        
        // Проверка прав
        $has_access = false;
        if ($required_level == 'free') $has_access = true;
        elseif ($required_level == 'premium' && in_array($subscription_tier, ['premium', 'pro'])) $has_access = true;
        elseif ($required_level == 'pro' && $subscription_tier == 'pro') $has_access = true;

        if ($has_access) {
            $allowed[$type] = $value;
        } else {
            // Если пытался хакнуть и сохранить PRO фичу на Free аккаунте
            $allowed[$type] = ($type == 'effect') ? 'none' : 'default'; 
        }
    }
    
    return $allowed;
}