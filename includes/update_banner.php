<?php
// includes/update_banner.php

// Включаем отладку
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Метод не разрешен']);
    exit;
}

// Проверяем наличие файла
if (!isset($_FILES['banner']) || $_FILES['banner']['error'] !== UPLOAD_ERR_OK) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Файл не выбран или ошибка загрузки']);
    exit;
}

$user_id = $_SESSION['user_id'];
$file = $_FILES['banner'];

// Проверяем размер файла (максимум 5MB)
$max_size = 5 * 1024 * 1024; // 5MB
if ($file['size'] > $max_size) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Файл слишком большой. Максимальный размер: 5MB']);
    exit;
}

// Проверяем тип файла
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime_type, $allowed_types)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Недопустимый формат файла. Разрешены: JPEG, PNG, GIF, WebP']);
    exit;
}

// Создаем директорию если не существует
$upload_dir = dirname(__DIR__) . '/uploads/banners/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Генерируем уникальное имя файла
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'banner_' . $user_id . '_' . time() . '.' . $extension;
$filepath = $upload_dir . $filename;

// Перемещаем файл
if (move_uploaded_file($file['tmp_name'], $filepath)) {

    // ✅ путь для БД — от корня сайта
    $db_path = '../uploads/banners/' . $filename;

    $stmt = $mysqli->prepare("UPDATE users SET banner = ? WHERE id = ?");
    $stmt->bind_param('si', $db_path, $user_id);

    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Баннер успешно обновлен',
            'display_path' => $db_path
        ]);
    } else {
        unlink($filepath);
        echo json_encode([
            'success' => false,
            'message' => 'Ошибка базы данных: ' . $stmt->error
        ]);
    }
}
 else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении файла']);
}
exit;