<?php
// includes/update_avatar.php

session_start();

// Включаем отладку
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Устанавливаем заголовок JSON
header('Content-Type: application/json');

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit;
}

// Проверка метода
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неправильный метод запроса']);
    exit;
}

// Проверка загруженного файла
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Ошибка загрузки файла. Код ошибки: ' . $_FILES['avatar']['error']]);
    exit;
}

$file = $_FILES['avatar'];
$userId = $_SESSION['user_id'];

// Простая проверка типа файла
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($fileExtension, $allowedExtensions)) {
    echo json_encode(['success' => false, 'message' => 'Неподдерживаемый формат изображения. Допустимые: jpg, jpeg, png, gif, webp']);
    exit;
}

// Проверка размера (3MB)
if ($file['size'] > 3 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Файл слишком большой. Максимальный размер: 3MB']);
    exit;
}

// Создаем папку для аватар, если ее нет
$uploadDir = dirname(__DIR__) . '/uploads/avatars/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Генерируем уникальное имя файла
$fileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
$filePath = $uploadDir . $fileName;

// Перемещаем файл
if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении файла']);
    exit;
}

try {
    // Подключаемся к базе данных
    require_once __DIR__ . '/db.php';
    
    // Проверяем, существует ли подключение
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
        throw new Exception('Ошибка подключения к базе данных');
    }
    
    // Получаем старую аватарку
    $stmt = $mysqli->prepare("SELECT avatar FROM users WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Ошибка подготовки запроса: ' . $mysqli->error);
    }
    
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Удаляем старую аватарку, если она существует и это не дефолтная
    if (!empty($user['avatar'])) {
        $oldPath = dirname(__DIR__) . '/' . $user['avatar'];
        if (file_exists($oldPath)) {
            // Проверяем, не является ли это дефолтной аватаркой
            $oldFilename = basename($oldPath);
            if (strpos($oldFilename, 'default') === false) {
                unlink($oldPath);
            }
        }
    }
    
    // Обновляем путь к аватарке в базе данных
    $relativePath = '../uploads/avatars/' . $fileName;
    $stmt = $mysqli->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    
    if (!$stmt) {
        throw new Exception('Ошибка подготовки запроса обновления: ' . $mysqli->error);
    }
    
    $stmt->bind_param("si", $relativePath, $userId);
    
    if ($stmt->execute()) {
        // Обновляем аватарку в сессии
        $_SESSION['avatar'] = $relativePath;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Аватарка успешно обновлена',
            'avatar_url' => $relativePath
        ]);
    } else {
        throw new Exception('Ошибка при обновлении базы данных: ' . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    // Удаляем загруженный файл при ошибке
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}